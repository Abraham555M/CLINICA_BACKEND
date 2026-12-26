<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class OdontrogramaRegistro extends Model
{
    use Auditable;

    public const ESTADO_ANULADO = 0;

    public const ESTADO_ACTIVO = 1;

    public const CARAS_VALIDAS = [
        'Oclusal',
        'Incisal',
        'Mesial',
        'Distal',
        'Vestibular',
        'Palatina',
        'Lingual',
        'Completa',
    ];

    protected $table = 'odontrograma_registro';

    protected $primaryKey = 'id_odontograma_registro';

    protected $fillable = [
        'fch_registro_odontograma',
        'obs_registro_odontograma',
        'est_registro_odontograma',
        'id_paciente',
        'id_pieza_dental',
        'id_condicion_dental',
        'cara_dental',
        'id_consulta',
        'id_doctor',
    ];

    protected $casts = [
        'fch_registro_odontograma' => 'datetime',
        'est_registro_odontograma' => 'integer',
    ];

    public static function getNombreEstado(?int $estado): string
    {
        return match ($estado) {
            self::ESTADO_ANULADO => 'Anulado',
            self::ESTADO_ACTIVO => 'Activo',
            default => 'Desconocido',
        };
    }

    public function estaAnulado(): bool
    {
        return (int) $this->est_registro_odontograma === self::ESTADO_ANULADO;
    }

    public function estaActivo(): bool
    {
        return (int) $this->est_registro_odontograma === self::ESTADO_ACTIVO;
    }

    public function paciente()
    {
        return $this->belongsTo(Paciente::class, 'id_paciente', 'id_paciente');
    }

    public function piezaDental()
    {
        return $this->belongsTo(PiezaDental::class, 'id_pieza_dental', 'id_pieza_dental');
    }

    public function condicionDental()
    {
        return $this->belongsTo(CondicionDental::class, 'id_condicion_dental', 'id_condicion_dental');
    }

    public function consulta()
    {
        return $this->belongsTo(Consulta::class, 'id_consulta', 'id_consulta');
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class, 'id_doctor', 'id_doctor');
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('est_registro_odontograma', self::ESTADO_ACTIVO);
    }

    public function puedeSerVistoPor(User $usuario): bool
    {
        if (! $usuario->isActivo()) {
            return false;
        }

        if ($usuario->esAdmin() || $usuario->esDoctor()) {
            return true;
        }

        return $this->paciente?->perteneceA($usuario) ?? false;
    }
}
