<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $usuario = $request->user();

        if (! $usuario) {
            return response()->json([
                'success' => false,
                'message' => 'No autenticado.',
                'errors'  => null,
            ], 401);
        }

        if (! $usuario->isActivo()) {
            return response()->json([
                'success' => false,
                'message' => 'Su cuenta de usuario no está activa o se encuentra suspendida.',
                'errors'  => null,
            ], 403);
        }

        // El Administrador tiene acceso total a los endpoints protegidos por rol
        if ($usuario->esAdmin()) {
            return $next($request);
        }

        if (empty($roles)) {
            return $next($request);
        }

        if (! $usuario->tieneRol(...$roles)) {
            return response()->json([
                'success' => false,
                'message' => 'No tiene los permisos necesarios para realizar esta acción.',
                'errors'  => null,
            ], 403);
        }

        return $next($request);
    }
}
