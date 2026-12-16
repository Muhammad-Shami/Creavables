<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Remembers the browsers a customer has signed in from (via a long-lived cookie)
 * and sends a login alert email when a sign-in comes from a new device.
 */
class LoginDeviceTracker
{
    public const COOKIE = 'craveable_device';
    private const COOKIE_MINUTES = 60 * 24 * 365 * 2;

    public function __construct(private EmailNotifications $emails)
    {
    }

    /**
     * Call after a successful login.
     */
    public function handleLogin(User $user, Request $request): void
    {
        try {
            $deviceId = (string) $request->cookie(self::COOKIE);
            $hash = $deviceId !== '' ? hash('sha256', $deviceId) : null;

            $known = $hash && DB::table('user_devices')
                ->where('user_id', $user->user_id)
                ->where('device_hash', $hash)
                ->exists();

            if ($known) {
                DB::table('user_devices')
                    ->where('user_id', $user->user_id)
                    ->where('device_hash', $hash)
                    ->update(['ip_address' => $request->ip(), 'last_used_at' => now()]);
                return;
            }

            $hadDevicesBefore = DB::table('user_devices')->where('user_id', $user->user_id)->exists();

            $this->remember($user, $request);

            if ($hadDevicesBefore) {
                $this->emails->loginAlert($user, [
                    'browser' => $this->describe((string) $request->userAgent()),
                    'ip' => $request->ip(),
                    'time' => now()->format('d M Y, h:i A'),
                ]);
            }
        } catch (Throwable $e) {
            Log::warning('Login device check failed', ['user_id' => $user->user_id, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Stores the current browser as a known device (used on login and registration).
     */
    public function remember(User $user, Request $request): void
    {
        try {
            $deviceId = (string) $request->cookie(self::COOKIE);
            if ($deviceId === '') {
                $deviceId = Str::random(40);
            }

            DB::table('user_devices')->updateOrInsert(
                ['user_id' => $user->user_id, 'device_hash' => hash('sha256', $deviceId)],
                [
                    'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
                    'ip_address' => $request->ip(),
                    'last_used_at' => now(),
                    'created_at' => now(),
                ]
            );

            Cookie::queue(self::COOKIE, $deviceId, self::COOKIE_MINUTES);
        } catch (Throwable $e) {
            Log::warning('Could not remember login device', ['user_id' => $user->user_id, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Turns a user agent string into something readable like "Chrome on Windows".
     */
    public function describe(string $userAgent): string
    {
        $browser = match (true) {
            str_contains($userAgent, 'Edg/') => 'Microsoft Edge',
            str_contains($userAgent, 'OPR/') || str_contains($userAgent, 'Opera') => 'Opera',
            str_contains($userAgent, 'Chrome/') => 'Chrome',
            str_contains($userAgent, 'Firefox/') => 'Firefox',
            str_contains($userAgent, 'Safari/') => 'Safari',
            default => 'Unknown browser',
        };

        $os = match (true) {
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iPad') => 'iOS',
            str_contains($userAgent, 'Mac OS') => 'macOS',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => 'an unknown device',
        };

        return "{$browser} on {$os}";
    }
}
