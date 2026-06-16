<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPasswordExpiry
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && !$request->routeIs('password.expired') && !$request->routeIs('password.update_expired')) {
            $expiryDays = 90; // Could be from config
            $passwordChangedAt = $user->password_changed_at;
            
            $isExpired = $passwordChangedAt && $passwordChangedAt->diffInDays(now()) >= $expiryDays;
            
            if ($user->force_password_change || $isExpired) {
                return redirect()->route('password.expired');
            }
        }

        return $next($request);
    }
}
