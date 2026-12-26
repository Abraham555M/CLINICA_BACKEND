<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class RetencionReserva extends Model
{
    use Auditable, HasUuids;

    protected $table = 'retencion_reserva';

    protected $primaryKey = 'id_retencion';

    protected $fillable = [
        'id_usuario', 
        'id_paciente', 
        'id_doctor', 
        'id_servicio', 
        'fch_reserva', 
        'hor_reserva', 
        'vence_en'
    ];

    protected $casts = [
        'vence_en' => 'datetime', 
        'fch_reserva' => 'date'
    ];

    public function servicio()
    {
        return $this->belongsTo(Servicio::class, 'id_servicio', 'id_servicio');
    }
}
