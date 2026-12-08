<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Enforce server-side menu/action permission check.
     * Supports pipe-separated OR syntax: `permission:menu.a.view|menu.b.view`.
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        $allowedCodes = [];
        foreach ($permissions as $group) {
            foreach (explode('|', $group) as $code) {
                $trimmed = trim($code);
                if ($trimmed !== '') {
                    $allowedCodes[] = $trimmed;
                }
            }
        }

        if ($allowedCodes !== [] && ! $user->hasAnyPermission($allowedCodes)) {
            if ($request->expectsJson() && ! $request->header('X-Inertia')) {
                return response()->json([
                    'message' => 'Anda tidak memiliki hak akses untuk membuka halaman atau tindakan ini.',
                ], 403);
            }

            return Inertia::render('errors/forbidden', [
                'message' => 'Anda tidak memiliki hak akses untuk membuka halaman atau melakukan tindakan ini.',
                'requiredPermissions' => $allowedCodes,
            ])->toResponse($request)->setStatusCode(403);
        }

        return $next($request);
    }
}
