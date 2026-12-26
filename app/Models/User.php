<?php

namespace App\Models;

use App\Services\AuditoriaService;
use App\Traits\Auditable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['nom_usuario', 'ape_usuario', 'ema_usuario', 'doc_usuario', 'pas_usuario', 'est_usuario', 'id_rol', 'id_genero'])]
#[Hidden(['pas_usuario', 'remember_token'])]
class User extends Authenticatable
{
    use Auditable;

    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    protected $guard_name = 'web';

    protected $table = 'usuario';

    protected $primaryKey = 'id_usuario';

    // Constantes de estado del usuario
    public const ESTADO_PENDIENTE = 0; // Pendiente de activación de contraseña/correo
    public const ESTADO_ACTIVO    = 1; // Usuario activo y operativo
    public const ESTADO_INACTIVO  = 2; // Inactivado o suspendido administrativamente

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'est_usuario' => 'integer',
        ];
    }

    /**
     * Sincronizacin automǭtica del rol de Spatie con id_rol si aplica.
     */
    protected static function booted(): void
    {
        static::saved(function (User $user) {
            if ($user->id_rol) {
                $nombreRol = match ((int) $user->id_rol) {
                    \App\Enums\RolEnum::ADMINISTRADOR->value => 'Administrador',
                    \App\Enums\RolEnum::DOCTOR->value        => 'Doctor',
                    \App\Enums\RolEnum::RECEPCIONISTA->value => 'Recepcionista',
                    \App\Enums\RolEnum::PACIENTE->value      => 'Paciente',
                    default                                  => null,
                };

                if ($nombreRol) {
                    try {
                        $rol = \Spatie\Permission\Models\Role::where('name', $nombreRol)->first();
                        if ($rol && ! $user->hasRole($nombreRol)) {
                            app(AuditoriaService::class)->relacion($user, 'roles', fn () => $user->assignRole($rol));
                        }
                    } catch (\Throwable $e) {
                        // Silenciar en caso de que la tabla de permisos no estǸ migrada
                    }
                }
            }
        });
    }

    /**
     * Obtiene todos los nombres de permisos asignados al usuario.
     * Si es Administrador, devuelve todos los permisos registrados en el sistema.
     */
    public function getListaPermisos(): array
    {
        if ($this->esAdmin()) {
            return \Spatie\Permission\Models\Permission::pluck('name')->toArray();
        }

        $permisos = $this->getAllPermissions()->pluck('name')->values()->toArray();

        // Si aǧn no tena roles sincronizados en Spatie, intentar sincronizar con id_rol
        if (empty($permisos) && $this->id_rol) {
            $nombreRol = match ((int) $this->id_rol) {
                \App\Enums\RolEnum::ADMINISTRADOR->value => 'Administrador',
                \App\Enums\RolEnum::DOCTOR->value        => 'Doctor',
                \App\Enums\RolEnum::RECEPCIONISTA->value => 'Recepcionista',
                \App\Enums\RolEnum::PACIENTE->value      => 'Paciente',
                default                                  => null,
            };

            if ($nombreRol) {
                $rol = \Spatie\Permission\Models\Role::where('name', $nombreRol)->first();
                if ($rol) {
                    app(AuditoriaService::class)->relacion($this, 'roles', fn () => $this->assignRole($rol));
                    $permisos = $this->getAllPermissions()->pluck('name')->values()->toArray();
                }
            }
        }

        return $permisos;
    }

    /**
     * Functiones predefinidas.
     */
    public function isActivo(): bool
    {
        return $this->est_usuario === self::ESTADO_ACTIVO;
    }

    public function isPendiente(): bool
    {
        return $this->est_usuario === self::ESTADO_PENDIENTE;
    }

    public function isInactivo(): bool
    {
        return $this->est_usuario === self::ESTADO_INACTIVO;
    }

    public function getAuthPassword()
    {
        return $this->pas_usuario;
    }

    public function getAuthPasswordName()
    {
        return 'pas_usuario';
    }

    /**
     * Relaciones.
     */

    public function rol()
    {
        return $this->belongsTo(Rol::class, 'id_rol', 'id_rol');
    }

    public function genero()
    {
        return $this->belongsTo(Genero::class, 'id_genero', 'id_genero');
    }

    public function doctor()
    {
        return $this->hasOne(Doctor::class, 'id_usuario', 'id_usuario');
    }

    public function paciente()
    {
        return $this->hasOne(Paciente::class, 'id_usuario', 'id_usuario');
    }

    public function notificaciones()
    {
        return $this->hasMany(Notificacion::class, 'id_usuario', 'id_usuario');
    }

    /**
     * Define el correo destino para las notificaciones.
     */
    public function routeNotificationForMail($notification = null): string
    {
        // Si es un dependiente con correo generado del sistema, notificar al titular responsable
        if (str_ends_with($this->ema_usuario, '@clinica.local') && $this->paciente?->usuarioResponsable) {
            return $this->paciente->usuarioResponsable->ema_usuario;
        }

        return $this->ema_usuario;
    }

    public function esPersonalAdministrativo(): bool
    {
        return $this->isActivo() && in_array((int) $this->id_rol, [1, 3], true);
    }

    /**
     * Comprueba si el usuario tiene alguno de los roles indicados.
     */
    public function tieneRol(string|int|\App\Enums\RolEnum ...$roles): bool
    {
        if (! $this->isActivo()) {
            return false;
        }

        // 1. Verificación directa con Spatie Permission
        foreach ($roles as $rol) {
            $nombreRol = match (true) {
                $rol instanceof \App\Enums\RolEnum => $rol->nombre(),
                is_int($rol) => \App\Enums\RolEnum::tryFrom($rol)?->nombre(),
                is_string($rol) => $rol,
                default => null,
            };

            if ($nombreRol && $this->hasRole($nombreRol)) {
                return true;
            }
        }

        // 2. Compatibilidad retroactiva con id_rol tradicional
        foreach ($roles as $rol) {
            if ($rol instanceof \App\Enums\RolEnum && (int) $this->id_rol === $rol->value) {
                return true;
            }
            if (is_int($rol) && (int) $this->id_rol === $rol) {
                return true;
            }
            if (is_string($rol)) {
                $enum = \App\Enums\RolEnum::tryFromNombre($rol);
                if ($enum && (int) $this->id_rol === $enum->value) {
                    return true;
                }
                if ($this->rol && strcasecmp($this->rol->nom_rol, $rol) === 0) {
                    return true;
                }
            }
        }

        return false;
    }

    public function esAdmin(): bool
    {
        return $this->isActivo() && (int) $this->id_rol === \App\Enums\RolEnum::ADMINISTRADOR->value;
    }

    public function esDoctor(): bool
    {
        return $this->isActivo() && (int) $this->id_rol === \App\Enums\RolEnum::DOCTOR->value;
    }

    public function esRecepcionista(): bool
    {
        return $this->isActivo() && (int) $this->id_rol === \App\Enums\RolEnum::RECEPCIONISTA->value;
    }

    public function esPaciente(): bool
    {
        return $this->isActivo() && (int) $this->id_rol === \App\Enums\RolEnum::PACIENTE->value;
    }
}
