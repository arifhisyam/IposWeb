<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->is_active) {
            Auth::guard('web')->logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson() && ! $request->header('X-Inertia')) {
                return response()->json([
                    'message' => 'Akun Anda tidak aktif. Hubungi administrator atau super admin.',
                ], 403);
            }

            return redirect()
                ->route('login')
                ->withErrors([
                    'username' => 'Akun Anda tidak aktif. Hubungi administrator atau super admin.',
                ]);
        }

        return $next($request);
    }
}
