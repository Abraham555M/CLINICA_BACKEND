<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auditoria\ListarAuditoriasRequest;
use App\Http\Resources\AuditoriaResource;
use App\Models\Auditoria;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

class AuditoriaController extends Controller
{
    public function listar(ListarAuditoriasRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $query = Auditoria::with('usuario:id_usuario,nom_usuario,ape_usuario,ema_usuario');

        if (! empty($datos['buscar'])) {
            $buscar = trim($datos['buscar']);
            $query->where(function (Builder $q) use ($buscar) {
                $q->where('auditable_id', 'like', '%'.$buscar.'%')
                    ->orWhere('dir_ip', 'like', '%'.$buscar.'%')
                    ->orWhereHas('usuario', function (Builder $usuario) use ($buscar) {
                        $usuario->where('nom_usuario', 'like', '%'.$buscar.'%')
                            ->orWhere('ape_usuario', 'like', '%'.$buscar.'%')
                            ->orWhere('ema_usuario', 'like', '%'.$buscar.'%');
                    });
                if (ctype_digit($buscar)) {
                    $q->orWhere('id_auditoria', $buscar);
                }
            });
        }
        foreach (['evento' => 'tip_evento', 'modelo' => 'auditable_type'] as $filtro => $columna) {
            if (! empty($datos[$filtro])) {
                $query->where($columna, $datos[$filtro]);
            }
        }
        if (! empty($datos['fecha_desde'])) {
            $query->whereDate('created_at', '>=', $datos['fecha_desde']);
        }
        if (! empty($datos['fecha_hasta'])) {
            $query->whereDate('created_at', '<=', $datos['fecha_hasta']);
        }

        $paginas = $query->select([
            'id_auditoria', 'id_usuario', 'tip_evento', 'auditable_type', 'auditable_id',
            'dir_ip', 'created_at', 'contexto',
        ])->orderByDesc('created_at')->orderByDesc('id_auditoria')->paginate($request->integer('per_page', 20));

        return $this->successResponse([
            'registros' => AuditoriaResource::collection($paginas->getCollection()),
            'meta' => [
                'current_page' => $paginas->currentPage(), 'last_page' => $paginas->lastPage(),
                'per_page' => $paginas->perPage(), 'total' => $paginas->total(),
                'from' => $paginas->firstItem(), 'to' => $paginas->lastItem(),
            ],
            'filtros' => ['eventos' => config('auditoria.eventos'), 'modelos' => config('auditoria.modelos')],
        ], 'Historial de auditoría obtenido correctamente.');
    }

    public function mostrar(Auditoria $auditoria): JsonResponse
    {
        $auditoria->load('usuario:id_usuario,nom_usuario,ape_usuario,ema_usuario');

        return $this->successResponse(new AuditoriaResource($auditoria), 'Detalle de auditoría obtenido correctamente.');
    }
}
