<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs on every authenticated request: disabled/locked accounts are signed out, API tokens expire after an idle
 * period, and users with an expired password are sent to change it (NFFRQ006, NFFRQ010, NFFRQ012).
 */
class EnforceAccountPolicy
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }
        if (! $user->is_active || $user->isLocked()) {
            return $this->reject($request, 'Your account is disabled or locked.');
        }

        $token = $user->currentAccessToken();
        if ($token && method_exists($token, 'getAttribute') && $token->getAttribute('last_used_at')) {
            $idle = (int) Setting::get('auth.api_idle_minutes', 720);
            if ($token->last_used_at->lt(now()->subMinutes($idle))) {
                $token->delete();

                return $this->reject($request, 'Session expired. Please sign in again.');
            }
        }

        if (! $user->last_activity_at || $user->last_activity_at->lt(now()->subMinute())) {
            $user->forceFill(['last_activity_at' => now()])->saveQuietly();
        }

        if ($user->passwordExpired() && ! $request->routeIs('password.change*', 'logout', 'api.auth.*')) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Password expired. Change your password to continue.', 'code' => 'password_expired'], 403);
            }

            return redirect()->route('password.change')->with('warning', 'Your password has expired. Please set a new one.');
        }

        if (! $request->expectsJson() && ! $user->hasTwoFactor() && Setting::get('auth.two_factor_required', false)
            && ! $request->routeIs('security*', 'password.change*', 'logout')) {
            return redirect()->route('security')->with('warning', 'Two-factor sign-in is required. Please set it up to continue.');
        }

        return $next($request);
    }

    private function reject(Request $request, string $message): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 401);
        }
        Auth::guard('web')->logout();
        $request->session()->invalidate();

        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
