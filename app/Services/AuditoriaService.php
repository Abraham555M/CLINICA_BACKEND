<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Model;

class AuditoriaService
{
    /** No se persisten credenciales, ni siquiera cuando no están en $hidden. */
    private const SECRETOS = [
        'pas_usuario', 'password', 'password_confirmation', 'current_password',
        'remember_token', 'token', 'access_token', 'refresh_token', 'plaintexttoken',
        'authorization', 'cookie', 'secret', 'client_secret',
    ];

    public function filtrar(Model $modelo, array $valores): array
    {
        $excluidos = method_exists($modelo, 'auditExcludedAttributes')
            ? $modelo->auditExcludedAttributes()
            : $modelo->getHidden();

        return $this->sinSecretos(array_diff_key($valores, array_flip($excluidos)));
    }

    private function sinSecretos(array $valores): array
    {
        foreach ($valores as $campo => $valor) {
            if (in_array(strtolower((string) $campo), self::SECRETOS, true)) {
                unset($valores[$campo]);
            } elseif (is_array($valor)) {
                $valores[$campo] = $this->sinSecretos($valor);
            }
        }

        return $valores;
    }

    public function registrar(
        Model $modelo,
        string $evento,
        ?array $anterior = null,
        ?array $nuevo = null,
        array $contexto = [],
        ?User $actor = null,
    ): void {
        try {
            $actor ??= auth()->user();
            $request = request();
            $esHttp = $request->route() !== null;
            $contexto = array_merge([
                'origen' => $esHttp ? 'http' : 'consola',
                // Conservar la identidad aun si después se elimina al usuario.
                'actor_id' => $actor?->getKey(),
                'metodo' => $esHttp ? $request->method() : null,
                'ruta' => $esHttp ? $request->route()->uri() : null,
            ], $contexto);

            $conexion = $modelo->getConnection();
            $conexion->transaction(function () use ($modelo, $evento, $anterior, $nuevo, $contexto, $actor, $request, $esHttp, $conexion) {
                $auditoria = new Auditoria;
                $auditoria->setConnection($conexion->getName());
                $auditoria->fill([
                    'id_usuario' => $actor?->getKey(),
                    'tip_evento' => $evento,
                    'auditable_type' => $modelo->getMorphClass(),
                    'auditable_id' => $modelo->getKey(),
                    'val_anterior' => $anterior === null ? null : $this->filtrar($modelo, $anterior),
                    'val_nuevo' => $nuevo === null ? null : $this->filtrar($modelo, $nuevo),
                    'contexto' => $this->sinSecretos($contexto),
                    'dir_ip' => $esHttp ? $request->ip() : null,
                    'user_agent' => $esHttp ? $request->userAgent() : null,
                    'created_at' => now(),
                ])->save();
            });
        } catch (\Throwable $e) {
            // Mantener el comportamiento previo: reportar sin interrumpir el flujo.
            report($e);
        }
    }

    /** Audita el resultado real de attach/sync, omitiendo asignaciones idénticas. */
    public function relacion(Model $modelo, string $relacion, Closure $operacion): mixed
    {
        $ids = fn () => $modelo->{$relacion}()->get()->modelKeys();
        $normalizar = function (array $valores): array {
            $valores = array_map('strval', $valores);
            sort($valores, SORT_STRING);

            return $valores;
        };
        $antes = $normalizar($ids());
        $resultado = $operacion();
        $despues = $normalizar($ids());

        if ($antes !== $despues) {
            $this->registrar($modelo, 'ACTUALIZAR', [$relacion => $antes], [$relacion => $despues], ['relacion' => $relacion]);
        }

        return $resultado;
    }
}
