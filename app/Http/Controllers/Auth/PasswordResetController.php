<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function showForgot(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('my-account');
        }

        return view('pages.forgot-password', ['pageTitle' => 'Forgot Password']);
    }

    /**
     * Sends the reset link. The same message is shown whether or not the
     * email exists, so nobody can use this form to discover accounts.
     */
    public function sendLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $email = Str::lower(trim($request->input('email')));
        $throttleKey = 'forgot_password|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return back()->withInput()->with('error', 'Too many requests. Please try again in ' . RateLimiter::availableIn($throttleKey) . ' seconds.');
        }
        RateLimiter::hit($throttleKey, 300);

        $user = User::where('email', $email)->first();

        if ($user && $user->isCustomer()) {
            Password::broker()->sendResetLink(['email' => $email]);
        }

        return back()->with('success', 'If an account exists for ' . $email . ', a password reset link has been sent. Please check your inbox (and spam folder).');
    }

    public function showReset(Request $request, string $token): View
    {
        return view('pages.reset-password', [
            'pageTitle' => 'Reset Password',
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.confirmed' => 'The password confirmation does not match.',
            'password.min' => 'The password must be at least 8 characters long.',
        ]);

        $status = Password::broker()->reset(
            [
                'email' => Str::lower(trim($request->input('email'))),
                'password' => $request->input('password'),
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $request->input('token'),
            ],
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('success', 'Your password has been reset. You can now log in with your new password.');
        }

        return back()
            ->withInput($request->only('email'))
            ->with('error', 'This reset link is invalid or has expired. Please request a new one.');
    }
}
