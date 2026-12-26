<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class Rol extends Model
{
    use Auditable;

    protected $table = 'rol';
    
    protected $primaryKey = 'id_rol';

    protected $fillable = [
        'nom_rol'
    ];

    public function usuarios()
    {
        return $this->hasMany(User::class, 'id_rol', 'id_rol');
    }
}
