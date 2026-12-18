<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\BrevoMailer;
use App\Services\EmailNotifications;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Customers prove they own their email address with a signed, expiring, one-time link.
 */
class EmailVerificationController extends Controller
{
    // Who is waiting to be verified in this browser.
    private const SESSION_KEY = 'email_verification_user';
    private const EXPIRES_MINUTES = 60;
    private const COOLDOWN_SECONDS = 60;

    // Rules for a real-looking, unused email address (used at registration and when changing it).
    public static function emailRules(): array
    {
        return ['required', 'string', 'email:rfc,filter', 'max:150', 'unique:users,email', function (string $attribute, mixed $value, \Closure $fail) {
            $domain = Str::afterLast((string) $value, '@');
            // Skipped in tests, which run without internet.
            if (!app()->runningUnitTests() && !checkdnsrr($domain, 'MX') && !checkdnsrr($domain, 'A')) {
                $fail('This email domain does not exist. Please check the spelling.');
            }
        }];
    }

    public static function isRequired(User $user): bool
    {
        // The column is missing until the database update has been run.
        return $user->isCustomer()
            && array_key_exists('email_verified_at', $user->getAttributes())
            && $user->email_verified_at === null;
    }

    // Emails a link (at most one a minute) and shows the "check your email" page.
    public static function start(User $user, Request $request, string $message = 'Please verify your email address before accessing your account.'): RedirectResponse
    {
        $request->session()->put(self::SESSION_KEY, $user->user_id);
        $page = redirect()->route('verification.notice')->with('info', $message);
        $key = self::cooldownKey($user);

        if (RateLimiter::tooManyAttempts($key, 1)) {
            return $page;
        }

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(self::EXPIRES_MINUTES), [
            'id' => $user->user_id,
            'hash' => sha1($user->email),
        ]);

        if (!app(EmailNotifications::class)->verifyEmail($user, $url, null, self::EXPIRES_MINUTES)) {
            return $page->with('error', 'We could not send the email just now. Please try again shortly.');
        }

        RateLimiter::hit($key, self::COOLDOWN_SECONDS);

        return $page->with('success', 'We sent a verification link to ' . $user->email . '. Please check your inbox and spam folder.');
    }

    public function notice(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (!$user || !self::isRequired($user)) {
            return redirect()->route('login');
        }

        return view('pages.verify-email', [
            'pageTitle' => 'Verify Your Email',
            'email' => $user->email,
            'problem' => app(BrevoMailer::class)->deliveryProblem($user->email),
            'wait' => RateLimiter::tooManyAttempts(self::cooldownKey($user), 1) ? RateLimiter::availableIn(self::cooldownKey($user)) : 0,
        ]);
    }

    // For a mistyped address: change it and send the link there instead.
    public function changeEmail(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (!$user || !self::isRequired($user)) {
            return redirect()->route('login');
        }

        $request->validate(['email' => self::emailRules()], [
            'email.unique' => 'An account with this email address already exists.',
        ]);

        $user->forceFill(['email' => Str::lower(trim($request->input('email')))])->save();
        RateLimiter::clear(self::cooldownKey($user));

        return self::start($user->fresh(), $request, 'Your email address was updated.');
    }

    // The link in the email.
    public function verify(Request $request, int $id, string $hash): RedirectResponse
    {
        $user = User::find($id);

        if (!$request->hasValidSignature() || !$user || !hash_equals(sha1($user->email), $hash)) {
            $pending = $this->pendingUser($request);

            return redirect()->route($pending ? 'verification.notice' : 'login')
                ->with('error', 'This verification link is invalid or has expired. ' . ($pending ? 'Send yourself a new one below.' : 'Sign in to get a new one.'));
        }

        $signedIn = Auth::id() === $user->user_id;
        $next = redirect()->route($signedIn ? 'my-account' : 'login');

        if ($user->email_verified_at !== null) {
            return $next->with('info', 'This link has already been used. Your email is verified.');
        }

        $user->forceFill(['email_verified_at' => now()])->save();
        $request->session()->forget(self::SESSION_KEY);

        return $next->with('success', 'Your email has been verified successfully.' . ($signedIn ? '' : ' Please sign in.'));
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (!$user || !self::isRequired($user)) {
            return redirect()->route('login');
        }

        $seconds = RateLimiter::availableIn(self::cooldownKey($user));
        if (RateLimiter::tooManyAttempts(self::cooldownKey($user), 1)) {
            return redirect()->route('verification.notice')
                ->with('error', "Please wait {$seconds} seconds before requesting another email.");
        }

        return self::start($user, $request);
    }

    private static function cooldownKey(User $user): string
    {
        return 'verify_email|' . $user->user_id;
    }

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get(self::SESSION_KEY);

        return $id ? User::find($id) : null;
    }
}
