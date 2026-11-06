<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pago extends Model
{
    use Auditable, SoftDeletes;

    public const ESTADO_PENDIENTE_REVISION = 1;

    public const ESTADO_APROBADO = 2;

    public const ESTADO_CONVERTIDO_EN_CREDITO = 3;

    public const ESTADO_RECHAZADO = 4;

    protected $table = 'pago';

    protected $primaryKey = 'id_pago';

    protected $fillable = [        
        'mnt_pago',
        'mnt_esperado_pago',
        'id_usuario_revisor',
        'met_pago',
        'url_com_pago',
        'num_ope_pago',
        'pas_pago',
        'id_txn_pago',
        'est_pago',
        'fch_rev_pago',
        'obs_rev_pago',
        'id_reserva',
    ];

    protected $casts = [
        'mnt_pago' => 'decimal:2',
        'mnt_esperado_pago' => 'decimal:2',
        'est_pago' => 'integer',
        'fch_rev_pago' => 'datetime',
    ];

    public function reserva()
    {
        return $this->belongsTo(Reserva::class, 'id_reserva', 'id_reserva');
    }

    public function usuarioRevisor()
    {
        return $this->belongsTo(User::class, 'id_usuario_revisor', 'id_usuario');
    }

    public static function getNombreEstado(?int $estado): string
    {
        return match ($estado) {
            self::ESTADO_PENDIENTE_REVISION => 'Pendiente de Revisión',
            self::ESTADO_APROBADO => 'Aprobado',
            self::ESTADO_CONVERTIDO_EN_CREDITO => 'Convertido en Crédito',
            self::ESTADO_RECHAZADO => 'Rechazado',
            default => 'Desconocido',
        };
    }

    public static function montoEnCentimos(string|int|float $monto): int
    {
        return (int) round((float) $monto * 100);
    }

    public function scopeFiltrar(Builder $query, array $filtros): Builder
    {
        $query->with(['reserva.paciente.usuario', 'reserva.doctor.usuario', 'reserva.servicio', 'usuarioRevisor']);

        if (! empty($filtros['fecha_desde'])) {
            $query->whereDate('created_at', '>=', $filtros['fecha_desde']);
        }
        if (! empty($filtros['fecha_hasta'])) {
            $query->whereDate('created_at', '<=', $filtros['fecha_hasta']);
        }
        foreach (['est_pago', 'met_pago', 'id_reserva'] as $campo) {
            if (isset($filtros[$campo])) {
                $query->where($campo, $filtros[$campo]);
            }
        }
        if (isset($filtros['id_paciente'])) {
            $query->whereHas('reserva', fn (Builder $q) => $q->where('id_paciente', $filtros['id_paciente']));
        }

        return $query;
    }

    public function scopeDelUsuario(Builder $query, int $idUsuario): Builder
    {
        return $query->whereHas('reserva.paciente', function (Builder $q) use ($idUsuario) {
            $q->where('id_usuario', $idUsuario)
                ->orWhere('id_usuario_responsable', $idUsuario);
        });
    }
}
