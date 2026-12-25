<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Consulta\ActualizarConsultaRequest;
use App\Http\Requests\Consulta\AnularConsultaRequest;
use App\Http\Requests\Consulta\FinalizarConsultaRequest;
use App\Http\Requests\Consulta\HistoriaClinicaRequest;
use App\Http\Requests\Consulta\ListarConsultasRequest;
use App\Http\Requests\Consulta\RegistrarConsultaRequest;
use App\Http\Resources\AntecedenteResource;
use App\Http\Resources\ConsultaResource;
use App\Models\AntecedenteMedico;
use App\Models\Consulta;
use App\Models\OdontrogramaRegistro;
use App\Models\Paciente;
use App\Models\Reserva;
use App\Services\AuditoriaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ConsultaController extends Controller
{
    public function listarConsultas(ListarConsultasRequest $request): JsonResponse
    {
        $consultas = Consulta::filtrar($request->validated())
            ->orderByDesc('fch_consulta')
            ->orderByDesc('id_consulta')
            ->paginate($request->integer('per_page', 20));

        return $this->paginatedResponse(
            $consultas,
            ConsultaResource::class,
            'Lista de consultas clínicas obtenida correctamente.'
        );
    }

    public function misConsultasDoctor(ListarConsultasRequest $request): JsonResponse
    {
        $doctor = $request->user()->doctor;

        if (! $doctor) {
            return $this->errorResponse('El usuario autenticado no cuenta con un perfil de doctor asociado.', 404);
        }

        $filtros = $request->validated();
        unset($filtros['id_doctor']);

        $consultas = Consulta::delDoctor($doctor->id_doctor)
            ->filtrar($filtros)
            ->orderByDesc('fch_consulta')
            ->orderByDesc('id_consulta')
            ->paginate($request->integer('per_page', 20));

        return $this->paginatedResponse(
            $consultas,
            ConsultaResource::class,
            'Consultas del doctor obtenidas correctamente.'
        );
    }

    public function misConsultas(ListarConsultasRequest $request): JsonResponse
    {
        $filtros = $request->validated();
        unset($filtros['incluir_anuladas'], $filtros['est_consulta']);

        $consultas = Consulta::delUsuario($request->user()->id_usuario)
            ->filtrar($filtros)
            ->orderByDesc('fch_consulta')
            ->orderByDesc('id_consulta')
            ->paginate($request->integer('per_page', 20));

        return $this->paginatedResponse(
            $consultas,
            ConsultaResource::class,
            'Consultas del paciente y sus dependientes obtenidas correctamente.'
        );
    }

    public function obtenerConsulta(int $id_consulta): JsonResponse
    {
        $consulta = Consulta::with([
            'reserva.paciente.usuario',
            'reserva.doctor.usuario',
            'reserva.servicio',
            'antecedentesMedico.tipoAntecedente',
            'procedimientoConsultas.servicio',
            'procedimientoConsultas.piezaDental',
            'odontogramaRegistros.piezaDental',
            'odontogramaRegistros.condicionDental',
            'receta.recetaDetalles.medicamento',
            'archivos',
        ])->findOrFail($id_consulta);

        Gate::authorize('view', $consulta);

        return $this->successResponse(
            new ConsultaResource($consulta),
            'Detalle de consulta clínica obtenido correctamente.'
        );
    }

    public function obtenerPorReserva(Request $request, int $id_reserva): JsonResponse
    {
        $reserva = Reserva::with(['paciente'])->findOrFail($id_reserva);
        $usuario = $request->user();

        if (! $usuario->esAdmin() && ! $usuario->esDoctor() && ! ($reserva->paciente?->perteneceA($usuario) ?? false)) {
            abort(403, 'No tiene permisos para consultar la atención clínica de esta reserva.');
        }

        $consulta = Consulta::with([
            'reserva.paciente.usuario',
            'reserva.doctor.usuario',
            'reserva.servicio',
            'antecedentesMedico.tipoAntecedente',
            'procedimientoConsultas.servicio',
            'procedimientoConsultas.piezaDental',
            'odontogramaRegistros.piezaDental',
            'odontogramaRegistros.condicionDental',
            'receta.recetaDetalles.medicamento',
            'archivos',
        ])
            ->where('id_reserva', $reserva->id_reserva)
            ->activas()
            ->latest('id_consulta')
            ->first();

        if (! $consulta) {
            return $this->successResponse(
                null,
                'La reserva aún no cuenta con una consulta clínica registrada.'
            );
        }

        return $this->successResponse(
            new ConsultaResource($consulta),
            'Consulta clínica asociada a la reserva obtenida correctamente.'
        );
    }

    public function registrarConsulta(RegistrarConsultaRequest $request): JsonResponse
    {
        $data = $request->validated();
        $finalizar = (bool) ($data['finalizar'] ?? false);

        $consulta = DB::transaction(function () use ($data, $finalizar) {
            $reserva = Reserva::whereKey($data['id_reserva'])->lockForUpdate()->firstOrFail();

            Gate::authorize('createForReserva', [Consulta::class, $reserva]);

            if (! in_array($reserva->est_reserva, [Reserva::ESTADO_CONFIRMADA, Reserva::ESTADO_ATENDIDA], true)) {
                throw ValidationException::withMessages([
                    'id_reserva' => 'Solo se puede registrar una consulta clínica para reservas confirmadas o atendidas.',
                ]);
            }

            if ($reserva->consultas()->activas()->exists()) {
                throw ValidationException::withMessages([
                    'id_reserva' => 'Esta reserva ya cuenta con una consulta clínica activa registrada.',
                ]);
            }

            $consulta = Consulta::create([
                'id_reserva' => $reserva->id_reserva,
                'fch_consulta' => $data['fch_consulta'] ?? now()->toDateString(),
                'mot_consulta' => trim($data['mot_consulta']),
                'dig_consulta' => isset($data['dig_consulta']) ? trim($data['dig_consulta']) : null,
                'tra_consulta' => isset($data['tra_consulta']) ? trim($data['tra_consulta']) : null,
                'obs_consulta' => isset($data['obs_consulta']) ? trim($data['obs_consulta']) : null,
                'est_consulta' => $finalizar ? Consulta::ESTADO_FINALIZADA : Consulta::ESTADO_EN_CURSO,
            ]);

            if ($finalizar && $reserva->est_reserva === Reserva::ESTADO_CONFIRMADA) {
                $reserva->update(['est_reserva' => Reserva::ESTADO_ATENDIDA]);
                $reserva->notificarPaciente('Su consulta médica ha sido completada con éxito. ¡Gracias por atenderse con nosotros!');
            }

            return $consulta;
        }, 3);

        $consulta->load([
            'reserva.paciente.usuario',
            'reserva.doctor.usuario',
            'reserva.servicio',
            'antecedentesMedico.tipoAntecedente',
            'procedimientoConsultas.servicio',
            'procedimientoConsultas.piezaDental',
            'odontogramaRegistros.piezaDental',
            'odontogramaRegistros.condicionDental',
            'receta.recetaDetalles.medicamento',
            'archivos',
        ]);

        return $this->successResponse(
            new ConsultaResource($consulta),
            $finalizar
                ? 'Consulta clínica registrada y finalizada con éxito.'
                : 'Consulta clínica iniciada con éxito.',
            201
        );
    }

    public function actualizarConsulta(ActualizarConsultaRequest $request, int $id_consulta): JsonResponse
    {
        $data = $request->validated();

        $consulta = DB::transaction(function () use ($id_consulta, $data) {
            $consulta = Consulta::with('reserva')->whereKey($id_consulta)->lockForUpdate()->firstOrFail();

            if ($consulta->estaAnulada()) {
                throw ValidationException::withMessages([
                    'est_consulta' => 'No se puede modificar una consulta clínica anulada.',
                ]);
            }

            Gate::authorize('update', $consulta);

            $payload = [];
            foreach (['fch_consulta', 'mot_consulta', 'dig_consulta', 'tra_consulta', 'obs_consulta'] as $campo) {
                if (array_key_exists($campo, $data)) {
                    $payload[$campo] = is_string($data[$campo]) ? trim($data[$campo]) : $data[$campo];
                }
            }

            if (! empty($payload)) {
                $consulta->update($payload);
            }

            return $consulta;
        }, 3);

        $consulta->load([
            'reserva.paciente.usuario',
            'reserva.doctor.usuario',
            'reserva.servicio',
            'antecedentesMedico.tipoAntecedente',
            'procedimientoConsultas.servicio',
            'procedimientoConsultas.piezaDental',
            'odontogramaRegistros.piezaDental',
            'odontogramaRegistros.condicionDental',
            'receta.recetaDetalles.medicamento',
            'archivos',
        ]);

        return $this->successResponse(
            new ConsultaResource($consulta),
            'Consulta clínica actualizada con éxito.'
        );
    }

    public function finalizarConsulta(FinalizarConsultaRequest $request, int $id_consulta): JsonResponse
    {
        $data = $request->validated();

        $consulta = DB::transaction(function () use ($id_consulta, $data) {
            $consulta = Consulta::with('reserva')->whereKey($id_consulta)->lockForUpdate()->firstOrFail();

            Gate::authorize('finalize', $consulta);

            if ($consulta->estaAnulada()) {
                throw ValidationException::withMessages([
                    'est_consulta' => 'No se puede finalizar una consulta clínica anulada.',
                ]);
            }

            if ($consulta->estaFinalizada()) {
                throw ValidationException::withMessages([
                    'est_consulta' => 'La consulta clínica ya se encuentra finalizada.',
                ]);
            }

            $motivo = array_key_exists('mot_consulta', $data) ? trim((string) $data['mot_consulta']) : trim((string) $consulta->mot_consulta);
            $diagnostico = array_key_exists('dig_consulta', $data) ? trim((string) $data['dig_consulta']) : trim((string) $consulta->dig_consulta);
            $tratamiento = array_key_exists('tra_consulta', $data) ? trim((string) $data['tra_consulta']) : trim((string) $consulta->tra_consulta);
            $observaciones = array_key_exists('obs_consulta', $data)
                ? (is_string($data['obs_consulta']) ? trim($data['obs_consulta']) : null)
                : $consulta->obs_consulta;

            $errores = [];
            if ($motivo === '') {
                $errores['mot_consulta'] = 'El motivo de la consulta es obligatorio para finalizar.';
            }
            if ($diagnostico === '') {
                $errores['dig_consulta'] = 'El diagnóstico es obligatorio para finalizar la consulta.';
            }
            if ($tratamiento === '') {
                $errores['tra_consulta'] = 'El plan de tratamiento es obligatorio para finalizar la consulta.';
            }

            if (! empty($errores)) {
                throw ValidationException::withMessages($errores);
            }

            $consulta->update([
                'mot_consulta' => $motivo,
                'dig_consulta' => $diagnostico,
                'tra_consulta' => $tratamiento,
                'obs_consulta' => $observaciones,
                'est_consulta' => Consulta::ESTADO_FINALIZADA,
            ]);

            $reserva = Reserva::whereKey($consulta->id_reserva)->lockForUpdate()->first();
            if ($reserva && $reserva->est_reserva === Reserva::ESTADO_CONFIRMADA) {
                $reserva->update(['est_reserva' => Reserva::ESTADO_ATENDIDA]);
                $reserva->notificarPaciente('Su consulta médica ha sido completada con éxito. ¡Gracias por atenderse con nosotros!');
            }

            return $consulta;
        }, 3);

        $consulta->load([
            'reserva.paciente.usuario',
            'reserva.doctor.usuario',
            'reserva.servicio',
            'antecedentesMedico.tipoAntecedente',
            'procedimientoConsultas.servicio',
            'procedimientoConsultas.piezaDental',
            'odontogramaRegistros.piezaDental',
            'odontogramaRegistros.condicionDental',
            'receta.recetaDetalles.medicamento',
            'archivos',
        ]);

        return $this->successResponse(
            new ConsultaResource($consulta),
            'Consulta clínica finalizada con éxito.'
        );
    }

    public function anularConsulta(AnularConsultaRequest $request, int $id_consulta): JsonResponse
    {
        $data = $request->validated();

        $consulta = DB::transaction(function () use ($id_consulta, $data) {
            $consulta = Consulta::with('reserva')->whereKey($id_consulta)->lockForUpdate()->firstOrFail();

            if ($consulta->estaAnulada()) {
                throw ValidationException::withMessages([
                    'est_consulta' => 'La consulta clínica ya se encuentra anulada.',
                ]);
            }

            Gate::authorize('anular', $consulta);

            $consulta->update([
                'est_consulta' => Consulta::ESTADO_ANULADA,
            ]);

            app(AuditoriaService::class)->registrar(
                $consulta,
                'ANULAR_CONSULTA',
                contexto: ['motivo_anulacion' => trim($data['motivo_anulacion'])]
            );

            return $consulta;
        }, 3);

        $consulta->load([
            'reserva.paciente.usuario',
            'reserva.doctor.usuario',
            'reserva.servicio',
            'antecedentesMedico.tipoAntecedente',
            'procedimientoConsultas.servicio',
            'procedimientoConsultas.piezaDental',
            'odontogramaRegistros.piezaDental',
            'odontogramaRegistros.condicionDental',
            'receta.recetaDetalles.medicamento',
            'archivos',
        ]);

        return $this->successResponse(
            new ConsultaResource($consulta),
            'Consulta clínica anulada correctamente.'
        );
    }
    
    /*

    public function historiaClinicaPaciente(HistoriaClinicaRequest $request, int $id_paciente): JsonResponse
    {
        $paciente = Paciente::with(['usuario.genero', 'usuarioResponsable'])->findOrFail($id_paciente);

        Gate::authorize('viewHistoriaClinica', [Consulta::class, $paciente]);

        $historia = $this->construirHistoriaClinica($paciente, $request->validated(), $request->user());

        return $this->successResponse(
            Arr::except($historia, ['consultas_modelos', 'antecedentes_modelos']),
            'Historia clínica del paciente obtenida con éxito.'
        );
    }

    public function miHistoriaClinica(HistoriaClinicaRequest $request): JsonResponse
    {
        $usuario = $request->user();
        $idPacienteSolicitado = $request->query('id_paciente');

        if ($idPacienteSolicitado !== null) {
            $paciente = Paciente::with(['usuario.genero', 'usuarioResponsable'])
                ->findOrFail((int) $idPacienteSolicitado);
        } else {
            $paciente = $usuario->paciente?->load(['usuario.genero', 'usuarioResponsable']);
            if (! $paciente) {
                return $this->errorResponse('El usuario autenticado no cuenta con un perfil de paciente asociado.', 404);
            }
        }

        Gate::authorize('viewHistoriaClinica', [Consulta::class, $paciente]);

        $historia = $this->construirHistoriaClinica($paciente, $request->validated(), $usuario);

        return $this->successResponse(
            Arr::except($historia, ['consultas_modelos', 'antecedentes_modelos']),
            'Tu historia clínica ha sido obtenida con éxito.'
        );
    }

    public function descargarHistoriaClinicaPdf(HistoriaClinicaRequest $request, int $id_paciente)
    {
        $paciente = Paciente::with(['usuario.genero', 'usuarioResponsable'])->findOrFail($id_paciente);

        Gate::authorize('viewHistoriaClinica', [Consulta::class, $paciente]);

        $historia = $this->construirHistoriaClinica($paciente, $request->validated(), $request->user());

        $pdf = Pdf::loadView('pdf.historia_clinica', [
            'paciente' => $paciente,
            'historia' => $historia,
            'consultas' => $historia['consultas_modelos'],
            'antecedentes' => $historia['antecedentes_modelos'],
        ])->setPaper('a4', 'portrait');

        $nombreArchivo = 'historia-clinica-paciente-'.str_pad((string) $paciente->id_paciente, 6, '0', STR_PAD_LEFT).'.pdf';

        return $pdf->download($nombreArchivo);
    }

    /**
     * Construye el expediente consolidado de la historia clínica del paciente.
     
    private function construirHistoriaClinica(Paciente $paciente, array $filtros, $usuario): array
    {
        $puedeVerAnuladas = ($usuario->esAdmin() || $usuario->esDoctor()) && ! empty($filtros['incluir_anuladas']);

        $queryConsultas = Consulta::with([
            'reserva.paciente.usuario',
            'reserva.doctor.usuario',
            'reserva.servicio',
            'antecedentesMedico.tipoAntecedente',
            'procedimientoConsultas.servicio',
            'procedimientoConsultas.piezaDental',
            'odontogramaRegistros.piezaDental',
            'odontogramaRegistros.condicionDental',
            'receta.recetaDetalles.medicamento',
            'archivos',
        ])
            ->whereHas('reserva', fn ($q) => $q->where('id_paciente', $paciente->id_paciente));

        if (! $puedeVerAnuladas) {
            $queryConsultas->activas();
        }

        if (! empty($filtros['fecha_desde'])) {
            $queryConsultas->whereDate('fch_consulta', '>=', $filtros['fecha_desde']);
        }

        if (! empty($filtros['fecha_hasta'])) {
            $queryConsultas->whereDate('fch_consulta', '<=', $filtros['fecha_hasta']);
        }

        if (! empty($filtros['id_doctor'])) {
            $queryConsultas->whereHas('reserva', fn ($q) => $q->where('id_doctor', (int) $filtros['id_doctor']));
        }

        $consultas = $queryConsultas
            ->orderByDesc('fch_consulta')
            ->orderByDesc('id_consulta')
            ->get();

        $antecedentes = AntecedenteMedico::with(['tipoAntecedente', 'consulta'])
            ->where('id_paciente', $paciente->id_paciente)
            ->where('est_antecedente', 1)
            ->orderBy('id_tipo_antecedente')
            ->orderByDesc('id_antecedente')
            ->get();

        // Último estado registrado por pieza dental en el odontograma (solo activos y de consultas activas)
        $odontogramaActual = OdontrogramaRegistro::with(['piezaDental', 'condicionDental', 'doctor.usuario'])
            ->where('id_paciente', $paciente->id_paciente)
            ->activos()
            ->whereHas('consulta', fn ($q) => $q->activas())
            ->orderByDesc('fch_registro_odontograma')
            ->orderByDesc('id_odontograma_registro')
            ->get()
            ->unique('id_pieza_dental')
            ->values()
            ->map(fn ($reg) => [
                'id_odontograma_registro' => $reg->id_odontograma_registro,
                'fch_registro_odontograma' => $reg->fch_registro_odontograma?->format('Y-m-d H:i:s') ?? (string) $reg->fch_registro_odontograma,
                'obs_registro_odontograma' => $reg->obs_registro_odontograma,
                'cara_dental' => $reg->cara_dental,
                'id_pieza_dental' => $reg->id_pieza_dental,
                'num_pieza_dental' => $reg->piezaDental?->num_pieza_dental,
                'nom_pieza_dental' => $reg->piezaDental?->nom_pieza_dental,
                'id_condicion_dental' => $reg->id_condicion_dental,
                'nom_condicion_dental' => $reg->condicionDental?->nom_condicion_dental,
                'cod_col_condicion_dental' => $reg->condicionDental?->cod_col_condicion_dental,
                'doctor' => $reg->doctor ? trim(($reg->doctor->usuario?->nom_usuario ?? '').' '.($reg->doctor->usuario?->ape_usuario ?? '')) : null,
            ]);

        $consultasActivas = $consultas->filter(fn (Consulta $c) => ! $c->estaAnulada());

        return [
            'paciente' => [
                'id_paciente' => $paciente->id_paciente,
                'nombre_completo' => trim(($paciente->usuario?->nom_usuario ?? '').' '.($paciente->usuario?->ape_usuario ?? '')),
                'nom_usuario' => $paciente->usuario?->nom_usuario,
                'ape_usuario' => $paciente->usuario?->ape_usuario,
                'doc_usuario' => $paciente->usuario?->doc_usuario,
                'ema_usuario' => $paciente->usuario?->ema_usuario,
                'genero' => $paciente->usuario?->genero?->nom_genero,
                'tel_paciente' => $paciente->tel_paciente,
                'fch_nac_paciente' => $paciente->fch_nac_paciente?->format('Y-m-d'),
                'edad' => $paciente->fch_nac_paciente?->age,
                'es_dependiente' => (int) $paciente->id_usuario_responsable !== (int) $paciente->id_usuario,
                'responsable' => (int) $paciente->id_usuario_responsable !== (int) $paciente->id_usuario && $paciente->usuarioResponsable
                    ? trim($paciente->usuarioResponsable->nom_usuario.' '.$paciente->usuarioResponsable->ape_usuario)
                    : null,
            ],
            'resumen' => [
                'total_consultas' => $consultasActivas->count(),
                'consultas_finalizadas' => $consultasActivas->filter(fn (Consulta $c) => $c->estaFinalizada())->count(),
                'consultas_en_curso' => $consultasActivas->filter(fn (Consulta $c) => $c->estaEnCurso())->count(),
                'ultima_consulta' => $consultasActivas->first()?->fch_consulta?->format('Y-m-d'),
                'total_antecedentes_activos' => $antecedentes->count(),
                'total_procedimientos' => $consultasActivas->sum(fn (Consulta $c) => $c->procedimientoConsultas
                    ->where('est_procedimiento', '!=', \App\Models\ProcedimientoConsulta::ESTADO_ANULADO)
                    ->count()),
                'total_recetas' => $consultasActivas->filter(fn (Consulta $c) => $c->receta !== null)->count(),
                'total_archivos' => $consultasActivas->sum(fn (Consulta $c) => $c->archivos->count()),
            ],
            'antecedentes_medicos' => AntecedenteResource::collection($antecedentes),
            'odontograma_actual' => $odontogramaActual,
            'consultas' => ConsultaResource::collection($consultas),
            // Usados internamente para renderizar el PDF (no serializar si se filtra en respuesta JSON)
            'consultas_modelos' => $consultas,
            'antecedentes_modelos' => $antecedentes,
        ];
    }
    */
}
