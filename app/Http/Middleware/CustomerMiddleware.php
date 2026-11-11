<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CustomerMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect()->guest(route('login'))
                ->with('error', 'Please log in to access your account.');
        }

        if (!Auth::user()->isCustomer()) {
            // If an admin tries to access customer-only dashboard
            return redirect()->route('admin.dashboard')
                ->with('info', 'You are currently logged in with an administrator account.');
        }

        return $next($request);
    }
}
