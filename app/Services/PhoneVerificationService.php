<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * One-time SMS codes that prove a customer owns a Pakistani mobile number.
 *
 * Codes are random, 6 digits, stored only as a hash, expire after 5 minutes,
 * allow 5 wrong tries, and are replaced whenever a new code is sent.
 * An "owner" is either a customer account (user:ID) or a visitor's browser session (session:ID).
 */
class PhoneVerificationService
{
    public const CODE_LENGTH = 6;
    public const EXPIRES_MINUTES = 5;
    public const MAX_ATTEMPTS = 5;
    public const RESEND_COOLDOWN_SECONDS = 60;
    public const MAX_SENDS_PER_HOUR = 5;
    public const SESSION_VERIFIED_MINUTES = 60;

    private const SESSION_KEY = 'verified_phones';

    public const FORMAT_MESSAGE = 'Enter a valid Pakistani mobile number, like 03001234567 or +923001234567.';

    public function __construct(private SmsService $sms)
    {
    }

    // PHONE_VERIFICATION in .env. While off, nobody is asked for an SMS code.
    public static function enabled(): bool
    {
        return (bool) config('services.sms.phone_verification', false);
    }

    /**
     * Pakistani mobile numbers in any common format become +923XXXXXXXXX. Anything else gives null.
     */
    public static function normalize(?string $phone): ?string
    {
        $digits = preg_replace('/[\s\-().]/', '', (string) $phone);

        if (!preg_match('/^(?:\+92|0092|92|0)(3\d{9})$/', $digits, $match)) {
            return null;
        }

        return '+92' . $match[1];
    }

    // Validation rule that rejects anything that is not a Pakistani mobile number.
    public static function rule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            if (self::normalize(is_string($value) ? $value : null) === null) {
                $fail(self::FORMAT_MESSAGE);
            }
        };
    }

    // 03001234567 for display.
    public static function display(?string $phone): string
    {
        $normalized = self::normalize($phone);

        return $normalized ? '0' . substr($normalized, 3) : (string) $phone;
    }

    // Is this number already the verified number of another account?
    public static function usedByAnotherAccount(string $phone, ?int $exceptUserId = null): bool
    {
        return User::query()
            ->where('phone', $phone)
            ->whereNotNull('phone_verified_at')
            ->when($exceptUserId, fn ($query) => $query->where('user_id', '!=', $exceptUserId))
            ->exists();
    }

    public static function accountOwner(User $user): string
    {
        return 'user:' . $user->user_id;
    }

    // A random key kept in the visitor's session (stays the same when the session id is rotated).
    public static function sessionOwner(Request $request): string
    {
        $key = $request->session()->get('phone_owner_key');
        if (!$key) {
            $key = \Illuminate\Support\Str::random(40);
            $request->session()->put('phone_owner_key', $key);
        }

        return 'session:' . $key;
    }

    /**
     * Sends a fresh code. Returns ['ok' => bool, 'message' => string].
     */
    public function send(string $owner, string $phone): array
    {
        $cooldownKey = $this->cooldownKey($owner, $phone);
        if (RateLimiter::tooManyAttempts($cooldownKey, 1)) {
            return [
                'ok' => false,
                'message' => 'Please wait ' . RateLimiter::availableIn($cooldownKey) . ' seconds before requesting a new code.',
            ];
        }

        // Protects the number from SMS flooding, whoever is asking.
        $hourlyKey = 'phone_otp_hourly|' . $phone;
        if (RateLimiter::tooManyAttempts($hourlyKey, self::MAX_SENDS_PER_HOUR)) {
            return [
                'ok' => false,
                'message' => 'Too many codes were requested for this number. Please try again in ' . ceil(RateLimiter::availableIn($hourlyKey) / 60) . ' minutes.',
            ];
        }

        $code = str_pad((string) random_int(0, 10 ** self::CODE_LENGTH - 1), self::CODE_LENGTH, '0', STR_PAD_LEFT);

        // Only the newest code for this owner can be used.
        DB::table('phone_otps')->where('owner', $owner)->whereNull('consumed_at')->delete();

        $otpId = DB::table('phone_otps')->insertGetId([
            'owner' => $owner,
            'phone' => $phone,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::EXPIRES_MINUTES),
            'created_at' => now(),
        ], 'otp_id');

        $sent = $this->sms->send($phone, "Your Craveable verification code is {$code}. It expires in " . self::EXPIRES_MINUTES . ' minutes. Do not share it with anyone.');

        if (!$sent) {
            DB::table('phone_otps')->where('otp_id', $otpId)->delete();

            return ['ok' => false, 'message' => 'We could not send the SMS right now. Please check the number and try again in a moment.'];
        }

        RateLimiter::hit($cooldownKey, self::RESEND_COOLDOWN_SECONDS);
        RateLimiter::hit($hourlyKey, 3600);

        return ['ok' => true, 'message' => 'We sent a ' . self::CODE_LENGTH . '-digit code to ' . self::display($phone) . '. It expires in ' . self::EXPIRES_MINUTES . ' minutes.'];
    }

    /**
     * Checks a code. Returns ['ok' => bool, 'message' => string].
     */
    public function verify(string $owner, string $phone, string $code): array
    {
        $otp = DB::table('phone_otps')
            ->where('owner', $owner)
            ->where('phone', $phone)
            ->whereNull('consumed_at')
            ->orderByDesc('otp_id')
            ->first();

        if (!$otp) {
            return ['ok' => false, 'message' => 'No active code for this number. Please request a new code.'];
        }

        if (now()->greaterThan($otp->expires_at)) {
            DB::table('phone_otps')->where('otp_id', $otp->otp_id)->delete();
            return ['ok' => false, 'message' => 'This code has expired. Please request a new code.'];
        }

        if ($otp->attempts >= self::MAX_ATTEMPTS) {
            DB::table('phone_otps')->where('otp_id', $otp->otp_id)->delete();
            return ['ok' => false, 'message' => 'Too many incorrect attempts. Please request a new code.'];
        }

        if (!preg_match('/^\d{' . self::CODE_LENGTH . '}$/', $code) || !Hash::check($code, $otp->code_hash)) {
            $attempts = $otp->attempts + 1;
            DB::table('phone_otps')->where('otp_id', $otp->otp_id)->update(['attempts' => $attempts]);
            $left = self::MAX_ATTEMPTS - $attempts;

            if ($left <= 0) {
                DB::table('phone_otps')->where('otp_id', $otp->otp_id)->delete();
                return ['ok' => false, 'message' => 'Too many incorrect attempts. Please request a new code.'];
            }

            return ['ok' => false, 'message' => "Incorrect code. You have {$left} " . ($left === 1 ? 'try' : 'tries') . ' left.'];
        }

        // Single use: a code that worked can never be used again.
        $consumed = DB::table('phone_otps')
            ->where('otp_id', $otp->otp_id)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        if (!$consumed) {
            return ['ok' => false, 'message' => 'This code has already been used. Please request a new code.'];
        }

        return ['ok' => true, 'message' => 'Your phone number has been verified.'];
    }

    public function cooldownSeconds(string $owner, ?string $phone): int
    {
        if (!$phone) {
            return 0;
        }

        $key = $this->cooldownKey($owner, $phone);

        return RateLimiter::tooManyAttempts($key, 1) ? RateLimiter::availableIn($key) : 0;
    }

    public function hasActiveCode(string $owner, ?string $phone): bool
    {
        return $phone !== null && DB::table('phone_otps')
            ->where('owner', $owner)
            ->where('phone', $phone)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->exists();
    }

    // Remembers, for this browser session only, that the visitor proved they own a number.
    public function rememberForSession(Request $request, string $phone): void
    {
        $verified = (array) $request->session()->get(self::SESSION_KEY, []);
        $verified[$phone] = now()->addMinutes(self::SESSION_VERIFIED_MINUTES)->timestamp;
        $request->session()->put(self::SESSION_KEY, $verified);
    }

    /**
     * May the current visitor place an order with this number?
     * A signed-in customer's own verified number counts, and so does a number verified in this session.
     */
    public function isVerifiedForVisitor(Request $request, ?string $phone): bool
    {
        $phone = self::normalize($phone);
        if (!$phone) {
            return false;
        }

        if (!self::enabled()) {
            return true;
        }

        $user = Auth::user();
        if ($user && $user->isCustomer() && $user->phone_verified_at && self::normalize($user->phone) === $phone) {
            return true;
        }

        $expiresAt = (array) $request->session()->get(self::SESSION_KEY, []);

        return isset($expiresAt[$phone]) && $expiresAt[$phone] > now()->timestamp;
    }

    public function sessionVerifiedPhone(Request $request): ?string
    {
        $verified = array_filter(
            (array) $request->session()->get(self::SESSION_KEY, []),
            fn ($expires) => $expires > now()->timestamp
        );

        return $verified ? array_key_last($verified) : null;
    }

    private function cooldownKey(string $owner, string $phone): string
    {
        return 'phone_otp_cooldown|' . $owner . '|' . $phone;
    }
}
