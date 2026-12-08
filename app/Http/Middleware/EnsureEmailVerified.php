<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Accounts created on/after the enforcement date must verify their email before using the app.
 * Older accounts are only reminded (see the verify alert), never blocked.
 */
class EnsureEmailVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->mustVerifyEmailNow() && ! $request->routeIs('verification.*', 'logout', 'account.*')) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'Verifikasi email Anda terlebih dahulu.'], 403)
                : redirect()->route('verification.notice');
        }

        return $next($request);
    }
}
