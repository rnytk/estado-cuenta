<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            if ($user instanceof User) {
                $this->audit->log(
                    $user,
                    'auth.session_revoked',
                    'user',
                    (string) $user->getKey(),
                    "Sesión cerrada automáticamente por usuario desactivado: {$user->email}",
                    [],
                    $request,
                );
            }

            Auth::logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'Tu usuario se encuentra desactivado.',
                ], 401);
            }

            return redirect()
                ->route('login')
                ->with('auth_error', 'Tu usuario se encuentra desactivado. Contacta al administrador.');
        }

        return $next($request);
    }
}
