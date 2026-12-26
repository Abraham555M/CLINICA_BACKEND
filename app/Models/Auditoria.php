<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Auditoria extends Model
{
    use HasFactory;

    protected $table = 'auditoria';

    protected $primaryKey = 'id_auditoria';

    public $timestamps = false;

    protected $fillable = [
        'id_usuario',
        'tip_evento',
        'auditable_type',
        'auditable_id',
        'val_anterior',
        'val_nuevo',
        'contexto',
        'dir_ip',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'val_anterior' => 'array',
            'val_nuevo'    => 'array',
            'contexto'     => 'array',
            'created_at'   => 'datetime',
        ];
    }

    /**
     * Usuario que realizó la acción.
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_usuario', 'id_usuario');
    }

    /**
     * Modelo polimórfico auditado 
     */
    public function auditable(): MorphTo
    {
        return $this->morphTo(null, 'auditable_type', 'auditable_id');
    }
}

