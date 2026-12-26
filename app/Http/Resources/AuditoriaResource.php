<?php

namespace App\Http\Resources;

use App\Services\AuditoriaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuditoriaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $detalle = $request->routeIs('auditoria.mostrar');
        $contexto = $this->contexto ?? [];

        return [
            'id_auditoria' => $this->id_auditoria,
            'tip_evento' => $this->tip_evento,
            'evento' => config('auditoria.eventos')[$this->tip_evento] ?? $this->tip_evento,
            'auditable_type' => $this->auditable_type,
            'auditable_id' => $this->auditable_id === null ? null : (string) $this->auditable_id,
            'modulo' => config('auditoria.modelos')[$this->auditable_type] ?? class_basename($this->auditable_type),
            'actor_id' => $this->id_usuario ?? ($contexto['actor_id'] ?? null),
            'usuario' => $this->whenLoaded('usuario', fn () => [
                'id_usuario' => $this->usuario->id_usuario,
                'nombre' => trim($this->usuario->nom_usuario.' '.$this->usuario->ape_usuario),
                'correo' => $this->usuario->ema_usuario,
            ]),
            'origen' => $contexto['origen'] ?? null,
            'dir_ip' => $this->dir_ip,
            'created_at' => $this->created_at?->toIso8601String(),
            // El listado no descarga instantáneas clínicas; solo se solicitan al abrir el detalle.
            'val_anterior' => $this->when($detalle, fn () => $this->filtrar($this->val_anterior)),
            'val_nuevo' => $this->when($detalle, fn () => $this->filtrar($this->val_nuevo)),
            'contexto' => $this->when($detalle, fn () => $this->filtrar($this->contexto)),
            'user_agent' => $this->when($detalle, fn () => $this->user_agent),
        ];
    }

    private function filtrar(?array $valores): ?array
    {
        // Proteger también registros históricos anteriores al filtro de escritura.
        return $valores === null ? null : app(AuditoriaService::class)->filtrar($this->resource, $valores);
    }
}
