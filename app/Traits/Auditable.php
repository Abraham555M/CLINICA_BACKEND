<?php

namespace App\Traits;

use App\Models\Auditoria;
use App\Observers\AuditoriaObserver;
use App\Services\AuditoriaService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait Auditable
{
    public static function bootAuditable(): void
    {
        // Registrar sin instanciar el modelo durante su propio boot (Laravel 13).
        foreach (['created', 'updated', 'deleting', 'deleted', 'restoring', 'restored'] as $evento) {
            static::registerModelEvent($evento, function (Model $modelo) use ($evento) {
                app(AuditoriaObserver::class)->{$evento}($modelo);
            });
        }
    }

    public function auditExcludedAttributes(): array
    {
        return array_merge($this->getHidden(), $this->auditExclude ?? []);
    }

    public function filterAuditableAttributes(array $attributes): array
    {
        return app(AuditoriaService::class)->filtrar($this, $attributes);
    }

    public function auditorias(): MorphMany
    {
        return $this->morphMany(Auditoria::class, 'auditable', 'auditable_type', 'auditable_id')
            ->orderBy('id_auditoria', 'desc');
    }
}
