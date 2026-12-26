<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Receta extends Model
{
    use Auditable, SoftDeletes;

    public const ESTADO_ANULADA = 0;

    public const ESTADO_ACTIVA = 1;

    protected $table = 'receta';

    protected $primaryKey = 'id_receta';

    protected $fillable = [
        'fch_receta',
        'ind_receta',
        'est_receta',
        'id_consulta',
    ];

    protected $casts = [
        'fch_receta' => 'date',
        'est_receta' => 'integer',
    ];

    public static function getNombreEstado(?int $estado): string
    {
        return match ($estado) {
            self::ESTADO_ANULADA => 'Anulada',
            self::ESTADO_ACTIVA => 'Activa',
            default => 'Desconocido',
        };
    }

    public function estaActiva(): bool
    {
        return (int) $this->est_receta === self::ESTADO_ACTIVA;
    }

    public function estaAnulada(): bool
    {
        return (int) $this->est_receta === self::ESTADO_ANULADA;
    }

    public function consulta()
    {
        return $this->belongsTo(Consulta::class, 'id_consulta', 'id_consulta');
    }

    public function recetaDetalles()
    {
        return $this->hasMany(RecetaDetalle::class, 'id_receta', 'id_receta');
    }

    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('est_receta', self::ESTADO_ACTIVA);
    }

    public function scopePorPaciente(Builder $query, int $idPaciente): Builder
    {
        return $query->whereHas('consulta', function (Builder $q) use ($idPaciente) {
            $q->activas()->whereHas('reserva', fn (Builder $r) => $r->where('id_paciente', $idPaciente));
        });
    }

    public function scopeDelUsuario(Builder $query, int $idUsuario): Builder
    {
        return $query->whereHas('consulta', function (Builder $q) use ($idUsuario) {
            $q->activas()->whereHas('reserva.paciente', function (Builder $p) use ($idUsuario) {
                $p->where('id_usuario', $idUsuario)
                    ->orWhere('id_usuario_responsable', $idUsuario);
            });
        });
    }

    public function puedeSerVistaPor(User $usuario): bool
    {
        if (! $usuario->isActivo()) {
            return false;
        }

        if ($usuario->esAdmin() || $usuario->esDoctor()) {
            return true;
        }

        return $this->consulta?->reserva?->paciente?->perteneceA($usuario) ?? false;
    }
}
