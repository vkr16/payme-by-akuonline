<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out (and blocks) accounts an admin has disabled, even if their session is still alive.
 */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Akunmu dinonaktifkan.'], 403);
            }

            return redirect()->route('login')->with('error', 'Akunmu dinonaktifkan sementara. Silakan hubungi admin.');
        }

        return $next($request);
    }
}
