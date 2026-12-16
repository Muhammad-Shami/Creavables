<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\EmailNotifications;
use App\Services\LoginDeviceTracker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CustomerAuthController extends Controller
{
    /**
     * Display the customer login view.
     */
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return Auth::user()->isAdmin()
                ? redirect()->route('admin.dashboard')
                : redirect()->route('my-account');
        }

        return view('pages.login', [
            'pageTitle' => 'Login',
        ]);
    }

    /**
     * Handle a customer login request.
     */
    public function login(Request $request, LoginDeviceTracker $devices): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $throttleKey = 'customer_login|'
            . Str::lower(trim($request->input('email')))
            . '|'
            . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->with('error', "Too many login attempts. Please try again in {$seconds} seconds.");
        }

        $user = User::where(
            'email',
            Str::lower(trim($request->input('email')))
        )->first();

        if (!$user || !Hash::check($request->input('password'), $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->with('error', 'The provided credentials do not match our records.');
        }

        if (!$user->isCustomer()) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('email'))
                ->with('error', 'This account has administrator privileges. Please sign in via the Admin Login portal.');
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user, $request->boolean('remember'));

        $request->session()->regenerate();

        $devices->handleLogin($user, $request);

        return redirect()->intended(route('my-account'))
            ->with('success', "Welcome back, {$user->name}!");
    }

    /**
     * Display the customer registration view.
     */
    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return Auth::user()->isAdmin()
                ? redirect()->route('admin.dashboard')
                : redirect()->route('my-account');
        }

        return view('pages.register', [
            'pageTitle' => 'Register',
        ]);
    }

    /**
     * Handle a customer registration request.
     */
    public function register(Request $request, EmailNotifications $emails, LoginDeviceTracker $devices): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.unique' => 'An account with this email address already exists. Please login instead.',
            'password.confirmed' => 'The password confirmation does not match.',
            'password.min' => 'The password must be at least 8 characters long.',
        ]);

        $user = User::create([
            'name' => trim($request->input('name')),
            'email' => Str::lower(trim($request->input('email'))),
            'phone' => $request->input('phone')
                ? trim($request->input('phone'))
                : null,
            'password' => Hash::make($request->input('password')),
            'role' => 'customer',
        ]);

        Auth::login($user);

        $request->session()->regenerate();

        $devices->remember($user, $request);
        $emails->welcome($user);
        $emails->adminNewCustomer($user);

        return redirect()->route('my-account')
            ->with('success', "Welcome to Craveable, {$user->name}! Your account has been created successfully.");
    }

    /**
     * Log the customer out of the application.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'You have been logged out successfully.');
    }
}
