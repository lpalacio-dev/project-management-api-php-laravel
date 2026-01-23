<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware para verificar roles de usuario
 * Equivalente a [Authorize(Roles = "Admin")] en .NET
 */
class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // Verificar si el usuario está autenticado
        if (!auth()->check()) {
            return response()->json([
                'message' => 'No autenticado.',
            ], 401);
        }

        $user = auth()->user();

        // Verificar si el usuario tiene alguno de los roles requeridos
        if (!$user->hasAnyRole($roles)) {
            return response()->json([
                'message' => 'No tienes permisos para acceder a este recurso.',
                'required_roles' => $roles,
            ], 403);
        }

        return $next($request);
    }
}