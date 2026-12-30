<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminHasTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Skip 2FA in development
        if (app()->isLocal()) {
            return $next($request);
        }

        if ($user?->isAdmin() && ! $user->hasEnabledTwoFactorAuthentication()) {
            return redirect()
                ->route('admin.security.show')
                ->with('error', 'Aktifkan autentikasi dua faktor terlebih dahulu.');
        }

        return $next($request);
    }
}
