<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pago\ActualizarComprobanteRequest;
use App\Http\Requests\Pago\AprobarPagoRequest;
use App\Http\Requests\Pago\ListarPagosRequest;
use App\Http\Requests\Pago\RechazarPagoRequest;
use App\Http\Requests\Pago\RegistrarPagoPresencialRequest;
use App\Http\Requests\Pago\ResumenCajaRequest;
use App\Http\Requests\Pago\SubirComprobanteRequest;
use App\Http\Resources\PagoResource;
use App\Http\Resources\ReservaResource;
use App\Models\Pago;
use App\Models\Reserva;
use App\Models\RetencionReserva;
use App\Services\AuditoriaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PagoController extends Controller
{
    public function subirComprobante(SubirComprobanteRequest $request)
    {
        $data = $request->validated();
        if (isset($data['id_retencion'])) {
            $retencion = RetencionReserva::findOrFail($data['id_retencion']);
            abort_unless((int) $retencion->id_usuario === (int) $request->user()->id_usuario, 403);
            if (now()->gte($retencion->vence_en)) {
                throw ValidationException::withMessages(['id_retencion' => 'El plazo del formulario venció.']);
            }
        } else {
            $pago = Pago::with('reserva.paciente')->findOrFail($data['id_pago']);
            $reserva = $pago->reserva;
            abort_unless($reserva && $reserva->puedeActualizarComprobante($request->user()), 403);
            if ($reserva->est_reserva !== Reserva::ESTADO_PENDIENTE_SUBSANACION || $reserva->plazoVencido()) {
                throw ValidationException::withMessages(['est_reserva' => 'La reserva no admite corrección de comprobante.']);
            }
        }
        $ruta = $request->file('comprobante')->store('comprobantes', 'local');
        abort_unless($ruta, 500, 'No se pudo guardar el comprobante.');

        app(AuditoriaService::class)->registrar($retencion ?? $pago, 'SUBIR_COMPROBANTE', nuevo: ['comprobante' => $ruta]);

        return $this->successResponse(['url_com_pago' => $ruta], 'Comprobante cargado. Envíe esta ruta al registrar o corregir el pago.', 201);
    }

    public function descargarComprobante(Request $request, $id_pago)
    {
        $pago = Pago::with('reserva.paciente')->findOrFail($id_pago);
        Gate::authorize('view', $pago);
        $ruta = $pago->url_com_pago;
        abort_unless($ruta && preg_match('#^comprobantes/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|pdf)$#i', $ruta)
            && Storage::disk('local')->exists($ruta), 404);

        return Storage::disk('local')->download($ruta);
    }

    public function listarPagos(ListarPagosRequest $request)
    {
        $pagos = Pago::filtrar($request->validated())
            ->orderByDesc('created_at')
            ->orderByDesc('id_pago')
            ->paginate($request->integer('per_page', 20));

        return $this->paginatedResponse($pagos, PagoResource::class, 'Lista de pagos obtenida correctamente.');
    }

    public function obtenerPago($id_pago)
    {
        $pago = Pago::with(['reserva.paciente.usuario', 'reserva.doctor.usuario', 'reserva.servicio', 'usuarioRevisor'])
            ->findOrFail($id_pago);
        Gate::authorize('view', $pago);

        return $this->successResponse(new PagoResource($pago), 'Detalle del pago obtenido correctamente.');
    }

    public function misPagos(ListarPagosRequest $request)
    {
        $pagos = Pago::delUsuario($request->user()->id_usuario)
            ->filtrar($request->validated())
            ->orderByDesc('created_at')
            ->orderByDesc('id_pago')
            ->paginate($request->integer('per_page', 20));

        return $this->paginatedResponse($pagos, PagoResource::class, 'Pagos del paciente y sus dependientes obtenidos correctamente.');
    }

    public function aprobarPago(AprobarPagoRequest $request, $id_pago)
    {
        $data = $request->validated();
        $usuario = $request->user();

        $reserva = DB::transaction(function () use ($id_pago, $data, $usuario) {
            // Bloquear primero la reserva y después el pago, igual que al cancelar.
            $referencia = Pago::findOrFail($id_pago);
            $reserva = Reserva::whereKey($referencia->id_reserva)->lockForUpdate()->firstOrFail();
            $pago = $reserva->pagos()->whereKey($id_pago)->lockForUpdate()->firstOrFail();

            $reserva->validarPendienteVigente();

            if ($pago->est_pago !== Pago::ESTADO_PENDIENTE_REVISION) {
                throw ValidationException::withMessages([
                    'est_pago' => 'Solo se pueden aprobar pagos pendientes de revisión.',
                ]);
            }

            $montoEsperado = $pago->mnt_esperado_pago ?? $reserva->servicio?->prc_servicio;

            if ($montoEsperado === null || Pago::montoEnCentimos($pago->mnt_pago) !== Pago::montoEnCentimos($montoEsperado)) {
                throw ValidationException::withMessages([
                    'mnt_pago' => 'El monto del pago no coincide con la tarifa esperada.',
                ]);
            }

            $pago->update([
                'est_pago' => Pago::ESTADO_APROBADO,
                'fch_rev_pago' => now(),
                'id_usuario_revisor' => $usuario->id_usuario,
                'obs_rev_pago' => $data['obs_rev_pago'] ?? null,
            ]);

            $reserva->update([
                'est_reserva' => Reserva::ESTADO_CONFIRMADA,
                'fch_con_reserva' => now(),
            ]);
            $reserva->notificarPaciente('Pago aprobado. Su reserva está confirmada.');

            return $reserva;
        }, 3);

        $reserva->load(['paciente.usuario', 'doctor.usuario', 'servicio', 'pago']);
        $reserva->enviarCorreoConfirmacion();

        return $this->successResponse(
            new ReservaResource($reserva),
            'Pago aprobado y reserva confirmada.'
        );
    }

    public function solicitarCorreccion(RechazarPagoRequest $request, $id_pago)
    {
        return $this->resolverRechazo($request, $id_pago, false);
    }

    public function rechazarPago(RechazarPagoRequest $request, $id_pago)
    {
        return $this->resolverRechazo($request, $id_pago, true);
    }

    private function resolverRechazo(RechazarPagoRequest $request, $id_pago, bool $definitivo)
    {
        $data = $request->validated();
        $usuario = $request->user();
        $reserva = DB::transaction(function () use ($id_pago, $data, $usuario, $definitivo) {
            $referencia = Pago::findOrFail($id_pago);
            $reserva = Reserva::whereKey($referencia->id_reserva)->lockForUpdate()->firstOrFail();
            $pago = $reserva->pagos()->whereKey($id_pago)->lockForUpdate()->firstOrFail();
            if ($definitivo && $reserva->est_reserva === Reserva::ESTADO_PENDIENTE_SUBSANACION) {
                if ($reserva->plazoVencido()) {
                    throw ValidationException::withMessages(['fch_lim_reserva' => 'El plazo de subsanación venció.']);
                }
            } else {
                $reserva->validarPendienteVigente();
            }
            if ($pago->est_pago !== Pago::ESTADO_PENDIENTE_REVISION
                && ! ($definitivo && $reserva->est_reserva === Reserva::ESTADO_PENDIENTE_SUBSANACION
                    && $pago->est_pago === Pago::ESTADO_RECHAZADO)) {
                throw ValidationException::withMessages(['est_pago' => 'El pago no admite esta revisión.']);
            }
            if (! $definitivo && ! in_array($pago->met_pago, ['YAPE', 'PLIN', 'TRANSFERENCIA'], true)) {
                throw ValidationException::withMessages(['met_pago' => 'Este pago no admite corrección de comprobante.']);
            }
            $pago->update([
                'est_pago' => Pago::ESTADO_RECHAZADO,
                'fch_rev_pago' => now(),
                'id_usuario_revisor' => $usuario->id_usuario,
                'obs_rev_pago' => $data['obs_rev_pago'],
            ]);
            if ($definitivo) {
                $reserva->update([
                    'est_reserva' => Reserva::ESTADO_CANCELADA,
                    'fch_can_reserva' => now(), 'mtv_can_reserva' => $data['obs_rev_pago'],
                    'cnl_por_reserva' => 'ADMIN',
                ]);
            } else {
                $reserva->update([
                    'est_reserva' => Reserva::ESTADO_PENDIENTE_SUBSANACION,
                    'fch_lim_reserva' => now()->addHours(config('reservas.subsanacion_horas'))->min($reserva->inicioCita()),
                ]);
            }

            $reserva->notificarPaciente(($definitivo ? 'Reserva cancelada por rechazo definitivo: ' : 'Debe corregir el comprobante: ').$data['obs_rev_pago']);

            return $reserva;
        }, 3);
        $reserva->load(['paciente.usuario', 'doctor.usuario', 'servicio', 'pago']);

        return $this->successResponse(new ReservaResource($reserva), $definitivo
            ? 'Pago rechazado definitivamente. Reserva cancelada y horario liberado.'
            : 'Se solicitó corregir el comprobante. El horario se conserva hasta el plazo indicado.');
    }

    public function actualizarComprobante(ActualizarComprobanteRequest $request, $id_pago)
    {
        $data = $request->validated();

        $reserva = DB::transaction(function () use ($id_pago, $data) {
            $referencia = Pago::findOrFail($id_pago);
            $reserva = Reserva::whereKey($referencia->id_reserva)->lockForUpdate()->firstOrFail();
            $pago = $reserva->pagos()->whereKey($id_pago)->lockForUpdate()->firstOrFail();

            abort_unless($reserva->puedeActualizarComprobante(request()->user()), 403);
            if ($reserva->est_reserva !== Reserva::ESTADO_PENDIENTE_SUBSANACION || $reserva->plazoVencido()) {
                throw ValidationException::withMessages(['est_reserva' => 'Solo puede corregir reservas pendientes de subsanación dentro del plazo.']);
            }

            if ($pago->est_pago !== Pago::ESTADO_RECHAZADO) {
                throw ValidationException::withMessages([
                    'est_pago' => 'Solo puede corregir un comprobante rechazado.',
                ]);
            }

            if (! in_array($pago->met_pago, ['YAPE', 'PLIN', 'TRANSFERENCIA'], true)) {
                throw ValidationException::withMessages([
                    'met_pago' => 'Este pago no admite corrección de comprobante.',
                ]);
            }

            $pago->update([
                'met_pago' => $data['met_pago'],
                'url_com_pago' => $data['url_com_pago'],
                'num_ope_pago' => $data['num_ope_pago'],
                'pas_pago' => 'MANUAL',
                'id_txn_pago' => null,
                'est_pago' => Pago::ESTADO_PENDIENTE_REVISION,
                'fch_rev_pago' => null,
                'id_usuario_revisor' => null,
                'obs_rev_pago' => null,
            ]);

            $reserva->update(['est_reserva' => Reserva::ESTADO_PENDIENTE, 'fch_lim_reserva' => $reserva->inicioCita()]);

            return $reserva;
        }, 3);

        $reserva->load(['paciente.usuario', 'doctor.usuario', 'servicio', 'pago']);

        return $this->successResponse(
            new ReservaResource($reserva),
            'Comprobante actualizado y enviado a revisión.'
        );
    }

    // Registrar pago de forma manual
    public function registrarPago(RegistrarPagoPresencialRequest $request)
    {
        $data = $request->validated();
        $usuario = $request->user();

        $reserva = DB::transaction(function () use ($data, $usuario) {
            $reserva = Reserva::whereKey($data['id_reserva'])->lockForUpdate()->firstOrFail();

            if (in_array($reserva->est_reserva, [
                Reserva::ESTADO_CONFIRMADA,
                Reserva::ESTADO_ATENDIDA,
                Reserva::ESTADO_CANCELADA,
                Reserva::ESTADO_NO_ASISTIO,
                Reserva::ESTADO_EXPIRADA,
            ], true)) {
                throw ValidationException::withMessages([
                    'id_reserva' => 'La reserva se encuentra en un estado que no admite pagos ('.Reserva::getNombreEstado($reserva->est_reserva).').',
                ]);
            }

            if ($reserva->inicioCita()->isPast()) {
                throw ValidationException::withMessages([
                    'id_reserva' => 'No se puede registrar pagos para citas cuya fecha y hora ya pasaron.',
                ]);
            }

            $montoEsperado = $reserva->servicio?->prc_servicio;
            if ($montoEsperado === null || Pago::montoEnCentimos($data['mnt_pago']) !== Pago::montoEnCentimos($montoEsperado)) {
                throw ValidationException::withMessages([
                    'mnt_pago' => 'El monto del pago no coincide con la tarifa del servicio.',
                ]);
            }

            $pagoExistente = $reserva->pagos()->lockForUpdate()->first();
            if ($pagoExistente && $pagoExistente->est_pago === Pago::ESTADO_APROBADO) {
                throw ValidationException::withMessages([
                    'id_reserva' => 'La reserva ya cuenta con un pago aprobado.',
                ]);
            }

            $datosPago = [
                'mnt_pago' => $data['mnt_pago'],
                'mnt_esperado_pago' => $montoEsperado,
                'met_pago' => $data['met_pago'],
                'num_ope_pago' => $data['num_ope_pago'] ?? null,
                'pas_pago' => 'MANUAL',
                'est_pago' => Pago::ESTADO_APROBADO,
                'fch_rev_pago' => now(),
                'id_usuario_revisor' => $usuario->id_usuario,
                'obs_rev_pago' => $data['obs_rev_pago'] ?? 'Pago presencial registrado en recepción.',
            ];

            if ($pagoExistente) {
                $pagoExistente->update($datosPago);
            } else {
                $reserva->pagos()->create($datosPago);
            }

            $reserva->update([
                'est_reserva' => Reserva::ESTADO_CONFIRMADA,
                'fch_con_reserva' => now(),
            ]);

            $reserva->notificarPaciente('Pago presencial registrado con éxito. Su reserva está confirmada.');

            return $reserva;
        }, 3);

        $reserva->load(['paciente.usuario', 'doctor.usuario', 'servicio', 'pago']);
        $reserva->enviarCorreoConfirmacion();

        return $this->successResponse(
            new ReservaResource($reserva),
            'Pago presencial registrado y reserva confirmada.',
            201
        );
    }

    public function resumenDiario(ResumenCajaRequest $request)
    {
        $data = $request->validated();
        $fechaInicio = $data['fecha'] ?? now()->toDateString();
        $fechaFin = $data['fecha_hasta'] ?? $fechaInicio;
        $idRevisor = $data['id_usuario_revisor'] ?? null;

        $queryPagos = Pago::with(['reserva.paciente.usuario', 'reserva.servicio', 'usuarioRevisor'])
            ->whereBetween(DB::raw('DATE(fch_rev_pago)'), [$fechaInicio, $fechaFin]);

        if ($idRevisor) {
            $queryPagos->where('id_usuario_revisor', $idRevisor);
        }

        $pagos = $queryPagos->get();
        $pagosAprobados = $pagos->where('est_pago', Pago::ESTADO_APROBADO);
        $pagosRechazados = $pagos->where('est_pago', Pago::ESTADO_RECHAZADO);

        $metodos = ['EFECTIVO', 'TARJETA', 'YAPE', 'PLIN', 'TRANSFERENCIA', 'SALDO_FAVOR'];
        $desgloseMetodos = [];

        foreach ($metodos as $metodo) {
            $coleccion = $pagosAprobados->where('met_pago', $metodo);
            $desgloseMetodos[$metodo] = [
                'cantidad' => $coleccion->count(),
                'monto_total' => round((float) $coleccion->sum('mnt_pago'), 2),
            ];
        }

        $totalRecaudado = round((float) $pagosAprobados->sum('mnt_pago'), 2);
        $totalEfectivoCaja = round((float) $pagosAprobados->where('met_pago', 'EFECTIVO')->sum('mnt_pago'), 2);
        $totalDigital = round((float) $pagosAprobados->whereIn('met_pago', ['TARJETA', 'YAPE', 'PLIN', 'TRANSFERENCIA'])->sum('mnt_pago'), 2);

        return $this->successResponse([
            'filtros' => [
                'fecha_desde' => $fechaInicio,
                'fecha_hasta' => $fechaFin,
                'id_usuario_revisor' => $idRevisor,
            ],
            'kpis' => [
                'total_recaudado' => $totalRecaudado,
                'total_efectivo_caja' => $totalEfectivoCaja,
                'total_digital' => $totalDigital,
                'cantidad_aprobados' => $pagosAprobados->count(),
                'cantidad_rechazados' => $pagosRechazados->count(),
            ],
            'desglose_por_metodo' => $desgloseMetodos,
            'transacciones' => PagoResource::collection($pagosAprobados->values()),
        ], 'Resumen de caja diaria obtenido correctamente.');
    }

    public function descargarReciboPdf(Request $request, $id_pago)
    {
        $pago = Pago::with([
            'reserva.paciente.usuario',
            'reserva.doctor.usuario',
            'reserva.servicio',
            'usuarioRevisor',
        ])->findOrFail($id_pago);

        Gate::authorize('view', $pago);

        if ($pago->est_pago !== Pago::ESTADO_APROBADO) {
            throw ValidationException::withMessages([
                'est_pago' => 'Solo se pueden emitir recibos de pagos aprobados.',
            ]);
        }

        $pdf = Pdf::loadView('pdf.recibo_pago', compact('pago'))
            ->setPaper('a4', 'portrait');

        $nombreArchivo = 'recibo-pago-'.str_pad($pago->id_pago, 6, '0', STR_PAD_LEFT).'.pdf';

        return $pdf->download($nombreArchivo);
    }
}
