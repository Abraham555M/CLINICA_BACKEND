<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditoriaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolPermisoController extends Controller
{
    /**
     * Roles del sistema base que no pueden ser eliminados ni renombrados.
     */
    protected const ROLES_PROTEGIDOS = [
        'Administrador',
        'Doctor',
        'Recepcionista',
        'Paciente',
    ];

    /**
     * Listar todos los roles con sus permisos asociados y conteo de usuarios.
     */
    public function listarRoles(): JsonResponse
    {
        $roles = Role::with('permissions:id,name')
            ->withCount('users')
            ->orderBy('id')
            ->get()
            ->map(function ($rol) {
                return [
                    'id'               => $rol->id,
                    'nombre'           => $rol->name,
                    'es_protegido'     => in_array($rol->name, self::ROLES_PROTEGIDOS, true),
                    'total_usuarios'   => $rol->users_count,
                    'total_permisos'   => $rol->permissions->count(),
                    'permisos'         => $rol->permissions->pluck('name'),
                    'fecha_creacion'   => $rol->created_at?->toIso8601String(),
                ];
            });

        return $this->successResponse($roles, 'Roles obtenidos con éxito.');
    }

    /**
     * Obtener el detalle de un rol por su ID con sus permisos asignados.
     */
    public function obtenerRol(int $id): JsonResponse
    {
        $rol = Role::with('permissions:id,name')->findOrFail($id);

        return $this->successResponse([
            'id'             => $rol->id,
            'nombre'         => $rol->name,
            'es_protegido'   => in_array($rol->name, self::ROLES_PROTEGIDOS, true),
            'permisos'       => $rol->permissions->pluck('name'),
        ], 'Detalle de rol obtenido con éxito.');
    }

    /**
     * Crear un nuevo rol dinámico y asignarle permisos.
     */
    public function crearRol(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nombre'     => ['required', 'string', 'max:50', 'unique:roles,name'],
            'permisos'   => ['nullable', 'array'],
            'permisos.*' => ['string', 'exists:permissions,name'],
        ]);

        $rol = DB::transaction(function () use ($validated) {
            $nuevoRol = Role::create([
                'name'       => trim($validated['nombre']),
                'guard_name' => 'web',
            ]);

            if (! empty($validated['permisos'])) {
                app(AuditoriaService::class)->relacion($nuevoRol, 'permissions',
                    fn () => $nuevoRol->syncPermissions($validated['permisos']));
            }

            return $nuevoRol;
        });

        $rol->load('permissions:id,name');

        return $this->successResponse([
            'id'             => $rol->id,
            'nombre'         => $rol->name,
            'es_protegido'   => false,
            'permisos'       => $rol->permissions->pluck('name'),
        ], 'Rol creado exitosamente.', 201);
    }

    /**
     * Actualizar un rol existente (nombre y permisos).
     */
    public function actualizarRol(Request $request, int $id): JsonResponse
    {
        $rol = Role::findOrFail($id);
        $esProtegido = in_array($rol->name, self::ROLES_PROTEGIDOS, true);

        $rules = [
            'permisos'   => ['nullable', 'array'],
            'permisos.*' => ['string', 'exists:permissions,name'],
        ];

        // Solo se permite renombrar roles personalizados, no los base
        if (! $esProtegido && $request->has('nombre')) {
            $rules['nombre'] = ['required', 'string', 'max:50', Rule::unique('roles', 'name')->ignore($rol->id)];
        }

        $validated = $request->validate($rules);

        DB::transaction(function () use ($rol, $validated, $esProtegido) {
            if (! $esProtegido && isset($validated['nombre'])) {
                $rol->name = trim($validated['nombre']);
                $rol->save();
            }

            if (isset($validated['permisos'])) {
                app(AuditoriaService::class)->relacion($rol, 'permissions',
                    fn () => $rol->syncPermissions($validated['permisos']));
            }
        });

        $rol->load('permissions:id,name');

        return $this->successResponse([
            'id'             => $rol->id,
            'nombre'         => $rol->name,
            'es_protegido'   => $esProtegido,
            'permisos'       => $rol->permissions->pluck('name'),
        ], 'Rol actualizado exitosamente.');
    }

    /**
     * Eliminar un rol personalizado (no protegido y sin usuarios asociados).
     */
    public function eliminarRol(int $id): JsonResponse
    {
        $rol = Role::withCount('users')->findOrFail($id);

        if (in_array($rol->name, self::ROLES_PROTEGIDOS, true)) {
            return $this->errorResponse('Los roles base del sistema no pueden ser eliminados.', 400);
        }

        if ($rol->users_count > 0) {
            return $this->errorResponse("No se puede eliminar el rol '{$rol->name}' porque tiene {$rol->users_count} usuario(s) asignado(s).", 409);
        }

        $rol->delete();

        return $this->successResponse(null, 'Rol eliminado exitosamente.');
    }

    /**
     * Listar todos los permisos disponibles agrupados por módulo.
     * Ideal para renderizar checkboxes en el frontend.
     */
    public function listarPermisos(): JsonResponse
    {
        $permisos = Permission::orderBy('name')->get(['id', 'name']);

        $modulos = [];
        foreach ($permisos as $p) {
            $partes = explode('.', $p->name);
            $modulo = ucfirst($partes[0] ?? 'General');

            $modulos[$modulo][] = [
                'id'     => $p->id,
                'codigo' => $p->name,
                'nombre' => str_replace(['-', '_', '.'], ' ', ucfirst($partes[1] ?? $p->name)),
            ];
        }

        return $this->successResponse($modulos, 'Catálogo de permisos agrupados por módulo obtenido con éxito.');
    }

    /**
     * Asignar roles a un usuario específico.
     */
    public function asignarRolUsuario(Request $request, int $id_usuario): JsonResponse
    {
        $request->validate([
            'roles'   => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        $usuario = User::findOrFail($id_usuario);
        DB::transaction(function () use ($usuario, $request) {
            app(AuditoriaService::class)->relacion($usuario, 'roles', function () use ($usuario, $request) {
                $usuario->syncRoles($request->roles);

                // Actualizar id_rol legacy si coincide con un rol base.
                $rolPrincipal = $usuario->roles()->first();
                if ($rolPrincipal) {
                    $idLegacy = match ($rolPrincipal->name) {
                        'Administrador' => 1,
                        'Doctor' => 2,
                        'Recepcionista' => 3,
                        'Paciente' => 4,
                        default => null,
                    };
                    if ($idLegacy) {
                        $usuario->update(['id_rol' => $idLegacy]);
                    }
                }
            });
        });

        return $this->successResponse([
            'id_usuario'      => $usuario->id_usuario,
            'nombre_completo' => trim("{$usuario->nom_usuario} {$usuario->ape_usuario}"),
            'roles'           => $usuario->getRoleNames(),
        ], 'Roles asignados al usuario con éxito.');
    }
}
