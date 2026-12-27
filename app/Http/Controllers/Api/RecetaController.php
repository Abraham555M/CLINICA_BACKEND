<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Receta\ActualizarRecetaRequest;
use App\Http\Requests\Receta\AnularRecetaRequest;
use App\Http\Requests\Receta\ListarRecetasRequest;
use App\Http\Requests\Receta\RegistrarRecetaRequest;
use App\Http\Resources\RecetaResource;
use App\Models\Consulta;
use App\Models\Medicamento;
use App\Models\Paciente;
use App\Models\Receta;
use App\Services\AuditoriaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RecetaController extends Controller
{
    public function misRecetas(ListarRecetasRequest $request): JsonResponse
    {
        $filtros = $request->validated();

        $query = Receta::with([
            'recetaDetalles.medicamento.presentacion',
            'recetaDetalles.medicamento.unidad_medida',
            'consulta.reserva.paciente.usuario',
            'consulta.reserva.doctor.usuario',
        ])
            ->delUsuario($request->user()->id_usuario)
            ->activas();

        if (! empty($filtros['id_paciente'])) {
            $query->whereHas('consulta.reserva', fn ($q) => $q->where('id_paciente', (int) $filtros['id_paciente']));
        }

        if (! empty($filtros['fecha_desde'])) {
            $query->whereDate('fch_receta', '>=', $filtros['fecha_desde']);
        }

        if (! empty($filtros['fecha_hasta'])) {
            $query->whereDate('fch_receta', '<=', $filtros['fecha_hasta']);
        }

        $recetas = $query
            ->orderByDesc('fch_receta')
            ->orderByDesc('id_receta')
            ->paginate($request->integer('per_page', 20));

        return $this->paginatedResponse(
            $recetas,
            RecetaResource::class,
            'Recetas médicas del paciente y sus dependientes obtenidas correctamente.'
        );
    }

    public function listarPorPaciente(ListarRecetasRequest $request, int $id_paciente): JsonResponse
    {
        $paciente = Paciente::findOrFail($id_paciente);

        Gate::authorize('viewForPaciente', [Receta::class, $paciente]);

        $filtros = $request->validated();
        $usuario = $request->user();
        $incluirAnuladas = ($usuario->esAdmin() || $usuario->esDoctor()) && ! empty($filtros['incluir_anuladas']);

        $query = Receta::with([
            'recetaDetalles.medicamento.presentacion',
            'recetaDetalles.medicamento.unidad_medida',
            'consulta.reserva.paciente.usuario',
            'consulta.reserva.doctor.usuario',
        ])->porPaciente($paciente->id_paciente);

        if (! $incluirAnuladas) {
            $query->activas();
        }

        if (! empty($filtros['fecha_desde'])) {
            $query->whereDate('fch_receta', '>=', $filtros['fecha_desde']);
        }

        if (! empty($filtros['fecha_hasta'])) {
            $query->whereDate('fch_receta', '<=', $filtros['fecha_hasta']);
        }

        $recetas = $query
            ->orderByDesc('fch_receta')
            ->orderByDesc('id_receta')
            ->paginate($request->integer('per_page', 20));

        return $this->paginatedResponse(
            $recetas,
            RecetaResource::class,
            'Historial de recetas médicas del paciente obtenido correctamente.'
        );
    }

    public function obtenerPorConsulta(int $id_consulta): JsonResponse
    {
        $consulta = Consulta::with('reserva.paciente')->findOrFail($id_consulta);

        Gate::authorize('viewForConsulta', [Receta::class, $consulta]);

        $receta = Receta::with([
            'recetaDetalles.medicamento.presentacion',
            'recetaDetalles.medicamento.unidad_medida',
            'consulta.reserva.paciente.usuario',
            'consulta.reserva.doctor.usuario',
        ])
            ->where('id_consulta', $consulta->id_consulta)
            ->activas()
            ->latest('id_receta')
            ->first();

        if (! $receta) {
            return $this->successResponse(
                null,
                'La consulta aún no cuenta con una receta médica activa.'
            );
        }

        return $this->successResponse(
            new RecetaResource($receta),
            'Receta médica de la consulta obtenida correctamente.'
        );
    }

    public function obtenerReceta(int $id_receta): JsonResponse
    {
        $receta = Receta::with([
            'recetaDetalles.medicamento.presentacion',
            'recetaDetalles.medicamento.unidad_medida',
            'consulta.reserva.paciente.usuario',
            'consulta.reserva.doctor.usuario',
        ])->findOrFail($id_receta);

        Gate::authorize('view', $receta);

        return $this->successResponse(
            new RecetaResource($receta),
            'Detalle de la receta médica obtenido correctamente.'
        );
    }

    public function registrarReceta(RegistrarRecetaRequest $request): JsonResponse
    {
        $data = $request->validated();

        $receta = DB::transaction(function () use ($data) {
            $consulta = Consulta::with('reserva')->whereKey($data['id_consulta'])->lockForUpdate()->firstOrFail();

            if ($consulta->estaAnulada()) {
                throw ValidationException::withMessages([
                    'id_consulta' => 'No se pueden emitir recetas para una consulta anulada.',
                ]);
            }

            Gate::authorize('manageForConsulta', [Receta::class, $consulta]);

            if ($consulta->recetas()->activas()->exists()) {
                throw ValidationException::withMessages([
                    'id_consulta' => 'Esta consulta ya cuenta con una receta médica activa. Edítela o anúlela antes de emitir una nueva.',
                ]);
            }

            $this->validarMedicamentosActivos($data['detalles']);

            $receta = Receta::create([
                'id_consulta' => $consulta->id_consulta,
                'fch_receta' => $data['fch_receta'] ?? now()->toDateString(),
                'ind_receta' => trim($data['ind_receta']),
                'est_receta' => Receta::ESTADO_ACTIVA,
            ]);

            foreach ($data['detalles'] as $item) {
                $receta->recetaDetalles()->create([
                    'id_medicamento' => (int) $item['id_medicamento'],
                    'dos_med_receta_detalle' => trim($item['dos_med_receta_detalle']),
                    'fre_med_receta_detalle' => trim($item['fre_med_receta_detalle']),
                    'dur_med_receta_detalle' => trim($item['dur_med_receta_detalle']),
                ]);
            }

            return $receta;
        }, 3);

        $receta->load([
            'recetaDetalles.medicamento.presentacion',
            'recetaDetalles.medicamento.unidad_medida',
            'consulta.reserva.paciente.usuario',
            'consulta.reserva.doctor.usuario',
        ]);

        return $this->successResponse(
            new RecetaResource($receta),
            'Receta médica emitida con éxito.',
            201
        );
    }

    public function actualizarReceta(ActualizarRecetaRequest $request, int $id_receta): JsonResponse
    {
        $data = $request->validated();

        $receta = DB::transaction(function () use ($id_receta, $data) {
            $receta = Receta::with('consulta.reserva')->whereKey($id_receta)->lockForUpdate()->firstOrFail();
            $consulta = $receta->consulta;

            if (! $consulta || $consulta->estaAnulada()) {
                throw ValidationException::withMessages([
                    'id_consulta' => 'No se puede modificar una receta de una consulta anulada.',
                ]);
            }

            if ($receta->estaAnulada()) {
                throw ValidationException::withMessages([
                    'est_receta' => 'No se puede modificar una receta médica anulada.',
                ]);
            }

            Gate::authorize('manageForConsulta', [Receta::class, $consulta]);

            $payload = [];
            if (array_key_exists('fch_receta', $data)) {
                $payload['fch_receta'] = $data['fch_receta'];
            }
            if (array_key_exists('ind_receta', $data)) {
                $payload['ind_receta'] = trim($data['ind_receta']);
            }
            if (! empty($payload)) {
                $receta->update($payload);
            }

            if (array_key_exists('detalles', $data)) {
                $this->validarMedicamentosActivos($data['detalles']);

                $receta->recetaDetalles()->delete();

                foreach ($data['detalles'] as $item) {
                    $receta->recetaDetalles()->create([
                        'id_medicamento' => (int) $item['id_medicamento'],
                        'dos_med_receta_detalle' => trim($item['dos_med_receta_detalle']),
                        'fre_med_receta_detalle' => trim($item['fre_med_receta_detalle']),
                        'dur_med_receta_detalle' => trim($item['dur_med_receta_detalle']),
                    ]);
                }
            }

            return $receta;
        }, 3);

        $receta->load([
            'recetaDetalles.medicamento.presentacion',
            'recetaDetalles.medicamento.unidad_medida',
            'consulta.reserva.paciente.usuario',
            'consulta.reserva.doctor.usuario',
        ]);

        return $this->successResponse(
            new RecetaResource($receta),
            'Receta médica actualizada con éxito.'
        );
    }

    public function anularReceta(AnularRecetaRequest $request, int $id_receta): JsonResponse
    {
        $data = $request->validated();

        $receta = DB::transaction(function () use ($id_receta, $data) {
            $receta = Receta::with('consulta.reserva')->whereKey($id_receta)->lockForUpdate()->firstOrFail();
            $consulta = $receta->consulta;

            if (! $consulta || $consulta->estaAnulada()) {
                throw ValidationException::withMessages([
                    'id_consulta' => 'La consulta asociada ya se encuentra anulada.',
                ]);
            }

            if ($receta->estaAnulada()) {
                throw ValidationException::withMessages([
                    'est_receta' => 'La receta médica ya se encuentra anulada.',
                ]);
            }

            Gate::authorize('manageForConsulta', [Receta::class, $consulta]);

            $receta->update([
                'est_receta' => Receta::ESTADO_ANULADA,
            ]);

            app(AuditoriaService::class)->registrar(
                $receta,
                'ANULAR_RECETA',
                contexto: ['motivo_anulacion' => trim($data['motivo_anulacion'])]
            );

            return $receta;
        }, 3);

        $receta->load([
            'recetaDetalles.medicamento.presentacion',
            'recetaDetalles.medicamento.unidad_medida',
            'consulta.reserva.paciente.usuario',
            'consulta.reserva.doctor.usuario',
        ]);

        return $this->successResponse(
            new RecetaResource($receta),
            'Receta médica anulada correctamente.'
        );
    }

    public function descargarPdf(int $id_receta)
    {
        $receta = Receta::with([
            'recetaDetalles.medicamento.presentacion',
            'recetaDetalles.medicamento.unidad_medida',
            'consulta.reserva.paciente.usuario',
            'consulta.reserva.doctor.usuario',
        ])->findOrFail($id_receta);

        Gate::authorize('view', $receta);

        if ($receta->estaAnulada()) {
            throw ValidationException::withMessages([
                'est_receta' => 'Solo se puede descargar el PDF de recetas médicas activas.',
            ]);
        }

        $pdf = Pdf::loadView('pdf.receta_medica', compact('receta'))
            ->setPaper('a4', 'portrait');

        $nombreArchivo = 'receta-medica-'.str_pad((string) $receta->id_receta, 6, '0', STR_PAD_LEFT).'.pdf';

        return $pdf->download($nombreArchivo);
    }

    private function validarMedicamentosActivos(array $detalles): void
    {
        $ids = collect($detalles)->pluck('id_medicamento')->unique()->values();
        $medicamentos = Medicamento::whereIn('id_medicamento', $ids)->get()->keyBy('id_medicamento');

        foreach ($detalles as $index => $item) {
            $med = $medicamentos->get((int) $item['id_medicamento']);
            if (! $med || ! $med->est_medicamento) {
                throw ValidationException::withMessages([
                    "detalles.{$index}.id_medicamento" => 'El medicamento seleccionado se encuentra inactivo o no disponible.',
                ]);
            }
        }
    }
}
