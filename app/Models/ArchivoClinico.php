<?php

namespace App\Models;

use App\Enums\TipoArchivoClinico;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ArchivoClinico extends Model
{
    use Auditable, SoftDeletes;

    protected $table = 'archivo_clinico';

    protected $primaryKey = 'id_archivo_clinico';

    protected $fillable = [
        'nom_archivo',
        'url_archivo',
        'tip_archivo',
        'des_archivo',
        'tam_archivo',
        'mime_archivo',
        'fch_crg_archivo',
        'id_consulta',
    ];

    protected $casts = [
        'tip_archivo' => TipoArchivoClinico::class,
        'fch_crg_archivo' => 'date',
        'tam_archivo' => 'integer',
    ];

    public function consulta()
    {
        return $this->belongsTo(Consulta::class, 'id_consulta', 'id_consulta');
    }

    public function scopePorPaciente(Builder $query, int $idPaciente): Builder
    {
        return $query->whereHas('consulta', function (Builder $q) use ($idPaciente) {
            $q->activas()->whereHas('reserva', fn (Builder $r) => $r->where('id_paciente', $idPaciente));
        });
    }

    public function puedeSerVistoPor(User $usuario): bool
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
