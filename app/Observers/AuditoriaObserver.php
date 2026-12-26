<?php

namespace App\Observers;

use App\Services\AuditoriaService;
use Illuminate\Database\Eloquent\Model;
use WeakMap;

class AuditoriaObserver
{
    private WeakMap $eliminaciones;

    private WeakMap $restauraciones;

    public function __construct(private AuditoriaService $auditoria)
    {
        $this->eliminaciones = new WeakMap;
        $this->restauraciones = new WeakMap;
    }

    public function created(Model $modelo): void
    {
        $this->auditoria->registrar($modelo, 'CREAR', null, $modelo->attributesToArray());
    }

    public function updated(Model $modelo): void
    {
        $cambios = $modelo->getChanges();
        if (isset($this->restauraciones[$modelo])
            && array_key_exists($modelo->getDeletedAtColumn(), $cambios)
            && $modelo->getAttribute($modelo->getDeletedAtColumn()) === null) {
            return;
        }
        unset($this->restauraciones[$modelo]);
        unset($cambios[$modelo->getUpdatedAtColumn()]);
        $nuevos = $this->auditoria->filtrar($modelo, $cambios);
        // Una contraseña nueva deja evidencia, pero nunca su valor ni su hash.
        $contexto = array_key_exists('pas_usuario', $cambios) ? ['credencial_modificada' => true] : [];
        if ($nuevos === [] && $contexto === []) {
            return;
        }

        $original = clone $modelo;
        $original->setRawAttributes($modelo->getRawOriginal());
        $anteriores = array_intersect_key($original->attributesToArray(), $nuevos);
        $nuevos = array_intersect_key($modelo->attributesToArray(), $nuevos);
        $this->auditoria->registrar($modelo, 'ACTUALIZAR', $anteriores, $nuevos, $contexto);
    }

    public function deleting(Model $modelo): void
    {
        $this->eliminaciones[$modelo] = $modelo->attributesToArray();
    }

    public function deleted(Model $modelo): void
    {
        $definitivo = method_exists($modelo, 'isForceDeleting') && $modelo->isForceDeleting();
        $this->auditoria->registrar($modelo, $definitivo ? 'ELIMINAR_DEFINITIVO' : 'ELIMINAR',
            $this->eliminaciones[$modelo] ?? $modelo->attributesToArray());
        unset($this->eliminaciones[$modelo]);
    }

    public function restoring(Model $modelo): void
    {
        $this->restauraciones[$modelo] = $modelo->attributesToArray();
    }

    public function restored(Model $modelo): void
    {
        $this->auditoria->registrar($modelo, 'RESTAURAR',
            $this->restauraciones[$modelo] ?? null, $modelo->attributesToArray());
        unset($this->restauraciones[$modelo]);
    }
}
