<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Consulta extends Model
{
    use Auditable;

    public const ESTADO_ANULADA = 0;

    public const ESTADO_EN_CURSO = 1;

    public const ESTADO_FINALIZADA = 2;

    protected $table = 'consulta';

    protected $primaryKey = 'id_consulta';

    protected $fillable = [
        'fch_consulta',
        'mot_consulta',
        'dig_consulta',
        'tra_consulta',
        'obs_consulta',
        'est_consulta',
        'id_reserva',
    ];

    protected $casts = [
        'fch_consulta' => 'date',
        'est_consulta' => 'integer',
    ];

    public static function getNombreEstado(?int $estado): string
    {
        return match ($estado) {
            self::ESTADO_ANULADA => 'Anulada',
            self::ESTADO_EN_CURSO => 'En curso',
            self::ESTADO_FINALIZADA => 'Finalizada',
            default => 'Desconocido',
        };
    }

    public function estaAnulada(): bool
    {
        return (int) $this->est_consulta === self::ESTADO_ANULADA;
    }

    public function estaEnCurso(): bool
    {
        return (int) $this->est_consulta === self::ESTADO_EN_CURSO;
    }

    public function estaFinalizada(): bool
    {
        return (int) $this->est_consulta === self::ESTADO_FINALIZADA;
    }

    public function reserva()
    {
        return $this->belongsTo(Reserva::class, 'id_reserva', 'id_reserva');
    }

    public function archivos()
    {
        return $this->hasMany(ArchivoClinico::class, 'id_consulta', 'id_consulta');
    }

    public function antecedentesMedico()
    {
        return $this->hasMany(AntecedenteMedico::class, 'id_consulta', 'id_consulta');
    }

    public function procedimientoConsultas()
    {
        return $this->hasMany(ProcedimientoConsulta::class, 'id_consulta', 'id_consulta');
    }

    public function odontogramaRegistros()
    {
        return $this->hasMany(OdontrogramaRegistro::class, 'id_consulta', 'id_consulta');
    }

    public function receta()
    {
        return $this->hasOne(Receta::class, 'id_consulta', 'id_consulta')
            ->where('est_receta', Receta::ESTADO_ACTIVA)
            ->latestOfMany('id_receta');
    }

    public function recetas()
    {
        return $this->hasMany(Receta::class, 'id_consulta', 'id_consulta');
    }

    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('est_consulta', '!=', self::ESTADO_ANULADA);
    }

    public function scopeDelUsuario(Builder $query, int $idUsuario): Builder
    {
        return $query->whereHas('reserva.paciente', function (Builder $q) use ($idUsuario) {
            $q->where('id_usuario', $idUsuario)
                ->orWhere('id_usuario_responsable', $idUsuario);
        });
    }

    public function scopeDelDoctor(Builder $query, int $idDoctor): Builder
    {
        return $query->whereHas('reserva', fn (Builder $q) => $q->where('id_doctor', $idDoctor));
    }

    public function scopeFiltrar(Builder $query, array $filtros): Builder
    {
        $query->with([
            'reserva.paciente.usuario',
            'reserva.doctor.usuario',
            'reserva.servicio',
        ])->withCount([
            'procedimientoConsultas',
            'archivos',
            'odontogramaRegistros',
            'antecedentesMedico',
        ])->withExists('receta');

        if (isset($filtros['est_consulta'])) {
            $query->where('est_consulta', (int) $filtros['est_consulta']);
        } elseif (empty($filtros['incluir_anuladas'])) {
            $query->where('est_consulta', '!=', self::ESTADO_ANULADA);
        }

        if (! empty($filtros['fecha_desde'])) {
            $query->whereDate('fch_consulta', '>=', $filtros['fecha_desde']);
        }

        if (! empty($filtros['fecha_hasta'])) {
            $query->whereDate('fch_consulta', '<=', $filtros['fecha_hasta']);
        }

        if (! empty($filtros['id_reserva'])) {
            $query->where('id_reserva', (int) $filtros['id_reserva']);
        }

        if (! empty($filtros['id_paciente'])) {
            $query->whereHas('reserva', fn (Builder $q) => $q->where('id_paciente', (int) $filtros['id_paciente']));
        }

        if (! empty($filtros['id_doctor'])) {
            $query->whereHas('reserva', fn (Builder $q) => $q->where('id_doctor', (int) $filtros['id_doctor']));
        }

        if (! empty($filtros['buscar'])) {
            $termino = '%'.trim((string) $filtros['buscar']).'%';
            $query->where(function (Builder $q) use ($termino) {
                $q->where('mot_consulta', 'like', $termino)
                    ->orWhere('dig_consulta', 'like', $termino)
                    ->orWhere('tra_consulta', 'like', $termino)
                    ->orWhereHas('reserva.paciente.usuario', function (Builder $u) use ($termino) {
                        $u->where('nom_usuario', 'like', $termino)
                            ->orWhere('ape_usuario', 'like', $termino)
                            ->orWhere('doc_usuario', 'like', $termino);
                    });
            });
        }

        return $query;
    }

    public function puedeSerVistaPor(User $usuario): bool
    {
        if (! $usuario->isActivo()) {
            return false;
        }

        if ($usuario->esAdmin() || $usuario->esDoctor()) {
            return true;
        }

        return $this->reserva?->paciente?->perteneceA($usuario) ?? false;
    }
}
