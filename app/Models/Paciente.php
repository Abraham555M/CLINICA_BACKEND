<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class Paciente extends Model
{
    use Auditable;

    protected $table = 'paciente';
    
    protected $primaryKey = 'id_paciente';

    protected $fillable = [
        'tel_paciente',
        'fch_nac_paciente',
        'sld_fav_paciente',
        'id_usuario',
        'id_usuario_responsable'
    ];

    protected $casts = [
        'fch_nac_paciente' => 'date',
        'sld_fav_paciente' => 'decimal:2',
    ];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'id_usuario', 'id_usuario');
    }

    public function usuarioResponsable()
    {
        return $this->belongsTo(User::class, 'id_usuario_responsable', 'id_usuario');
    }

    public function antecedentes()
    {
        return $this->hasMany(AntecedenteMedico::class, 'id_paciente', 'id_paciente');
    }

    public function reservas()
    {
        return $this->hasMany(Reserva::class, 'id_paciente', 'id_paciente');
    }

    public function consultas()
    {
        return $this->hasManyThrough(
            Consulta::class,
            Reserva::class,
            'id_paciente',
            'id_reserva',
            'id_paciente',
            'id_reserva'
        );
    }

    public function odontogramaRegistros()
    {
        return $this->hasMany(OdontrogramaRegistro::class, 'id_paciente', 'id_paciente');
    }

    public function perteneceA(User $usuario): bool
    {
        return $usuario->isActivo() && (int) $usuario->id_rol === 4
            && ((int) $this->id_usuario === (int) $usuario->id_usuario
                || (int) $this->id_usuario_responsable === (int) $usuario->id_usuario);
    }
}
