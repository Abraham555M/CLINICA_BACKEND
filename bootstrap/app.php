<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

use App\Http\Middleware\CheckRole;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Auth\AccessDeniedException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prependToGroup('api', ForceJsonResponse::class);
        $middleware->alias([
            'role' => CheckRole::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (UnauthorizedException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'No cuenta con los permisos necesarios para realizar esta acción.',
                    'errors'  => null,
                ], 403);
            }
        });

        $exceptions->render(function (AccessDeniedHttpException|AccessDeniedException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage() ?: 'No tiene permisos para acceder o modificar este recurso.',
                    'errors'  => null,
                ], 403);
            }
        });

        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Los datos proporcionados no son válidos.',
                    'errors'  => $e->errors()
                ], 422);
            }
        });

        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->is('api/*')) {
                $headers = $e->getHeaders();
                $retryAfter = isset($headers['Retry-After']) ? (int) $headers['Retry-After'] : null;

                $tiempo = $retryAfter && $retryAfter >= 60
                    ? ceil($retryAfter / 60) . ' minuto(s)'
                    : ($retryAfter ? "{$retryAfter} segundo(s)" : 'unos momentos');

                return response()->json([
                    'success' => false,
                    'message' => "Demasiados intentos. Por favor, intenta nuevamente en {$tiempo}.",
                    'errors'  => null,
                ], 429, $headers);
            }
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                $previous = $e->getPrevious();
                if ($previous instanceof ModelNotFoundException) {
                    $modelName = class_basename($previous->getModel());
                    return response()->json([
                        'success' => false,
                        'message' => "El registro de {$modelName} solicitado no existe o fue eliminado.",
                        'errors'  => null
                    ], 404);
                }

                return response()->json([
                    'success' => false,
                    'message' => 'El recurso o ruta solicitada no fue encontrada.',
                    'errors'  => null
                ], 404);
            }
        });
    })->create();
