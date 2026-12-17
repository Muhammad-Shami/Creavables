<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Auth\EmailVerificationController;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs on every web request, so an unverified customer cannot stay signed in through
 * an old session or "Remember me" cookie, whichever address they open.
 */
class EnsureCustomerIsVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (!$user || $request->routeIs('verification.*', 'logout') || !EmailVerificationController::isRequired($user)) {
            return $next($request);
        }

        Auth::logout();

        if ($request->expectsJson()) {
            abort(403, 'Please verify your email address before accessing your account.');
        }

        return EmailVerificationController::start($user, $request);
    }
}
