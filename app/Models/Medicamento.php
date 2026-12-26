<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Medicamento extends Model
{
    use Auditable, SoftDeletes;

    protected $table = 'medicamento';
    
    protected $primaryKey = 'id_medicamento';

    protected $fillable = [
        'nom_medicamento',
        'con_medicamento',
        'est_medicamento',
        'id_presentacion',
        'id_unidad_medida'
    ];

    protected $casts = [
        'est_medicamento' => 'boolean'
    ];

    public function presentacion()
    {
        return $this->belongsTo(PresentacionMedicamento::class, 'id_presentacion', 'id_presentacion');
    }

    public function unidad_medida()
    {
        return $this->belongsTo(UnidadMedida::class, 'id_unidad_medida', 'id_unidad_medida');
    }

    public function recetaDetalles()
    {
        return $this->hasMany(RecetaDetalle::class, 'id_medicamento', 'id_medicamento');
    }

    /**
     * Metodos complementarios al controlador 
     */
    public function tieneRecetaMedica(){
        return $this->recetaDetalles()
                    ->exists();
    }

    public function puedeEliminarse(): bool
    {
        return !$this->tieneRecetaMedica();
    }
}
