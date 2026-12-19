<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * A customer account is fully active only after its phone number is verified.
 */
class EnsurePhoneIsVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (!$user || !$user->needsPhoneVerification()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, 'Please verify your phone number first.');
        }

        if ($request->isMethod('GET')) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return redirect()->route('phone.verify.notice')
            ->with('info', 'Please verify your phone number to activate your account.');
    }
}
