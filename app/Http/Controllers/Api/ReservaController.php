<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reserva\CancelarReservaRequest;
use App\Http\Requests\Reserva\IniciarReservaRequest;
use App\Http\Requests\Reserva\ListarReservasRequest;
use App\Http\Requests\Reserva\RegistrarReservaRequest;
use App\Http\Requests\Reserva\ReprogramarReservaRequest;
use App\Http\Resources\ReservaResource;
use App\Models\Doctor;
use App\Models\Paciente;
use App\Models\Pago;
use App\Models\Reserva;
use App\Models\RetencionReserva;
use App\Models\Servicio;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReservaController extends Controller
{
    /**
     * Elimina la retención creada por el paciente
     * Ejemplo: Si el paciente comenzó con el registro de la cita, pero se equivocó
     * al selecciona atras o cancelar lo debe limpiar
     */
    public function liberarRetencion(Request $request, string $id_retencion)
    {
        DB::transaction(function () use ($request, $id_retencion) {
            $retencion = RetencionReserva::find($id_retencion);
            if (! $retencion) {
                return;
            }
            abort_unless($request->user()->isActivo()
                && (int) $retencion->id_usuario === (int) $request->user()->id_usuario, 403);
            Doctor::whereKey($retencion->id_doctor)->lockForUpdate()->firstOrFail();
            Paciente::whereKey($retencion->id_paciente)->lockForUpdate()->firstOrFail();
            $retencion->delete();
        }, 3);

        return $this->successResponse(null, 'Retención liberada. Puede seleccionar otro horario.');
    }

    /**
     * Crea la retención de reserva (reserva temporal)
     * Para evitar que el mismo paciente seleccione el mismo horario
     */
    public function iniciarReserva(IniciarReservaRequest $request)
    {
        $data = $request->validated();
        $retencion = DB::transaction(function () use ($data, $request) {
            Doctor::whereKey($data['id_doctor'])->lockForUpdate()->firstOrFail();
            Paciente::whereKey($data['id_paciente'])->lockForUpdate()->firstOrFail();
            // Reintentar la misma selección devuelve el plazo original, nunca lo renueva.
            $existente = RetencionReserva::where('id_usuario', $request->user()->id_usuario)
                ->where('id_paciente', $data['id_paciente'])->where('id_doctor', $data['id_doctor'])
                ->where('id_servicio', $data['id_servicio'])->whereDate('fch_reserva', $data['fch_reserva'])
                ->where('hor_reserva', $data['hor_reserva'])->where('vence_en', '>', now())->lockForUpdate()->first();
            Reserva::validarDisponibilidad($data, null, true, $existente?->id_retencion);

            return $existente ?? RetencionReserva::create($data + [
                'id_usuario' => $request->user()->id_usuario,
                'vence_en' => now()->addMinutes(config('reservas.formulario_minutos'))
                    ->min(Carbon::parse($data['fch_reserva'].' '.$data['hor_reserva'])),
            ]);
        }, 3);

        return $this->successResponse([
            'id_retencion' => $retencion->id_retencion,
            'vence_en' => $retencion->vence_en->toIso8601String(),
            'vence_en_formato' => $retencion->vence_en->format('Y-m-d H:i:s'),
            'segundos_restantes' => max(0, (int) now()->diffInSeconds($retencion->vence_en, false)),
        ], 'Horario retenido temporalmente. Complete el formulario antes del vencimiento.', 201);
    }

    public function listarReservas(ListarReservasRequest $request)
    {
        $reservas = Reserva::filtrar($request->validated())
            ->orderBy('fch_reserva', 'desc')
            ->orderBy('hor_reserva', 'desc')
            ->orderBy('id_reserva')
            ->paginate($request->integer('per_page', 20));

        return $this->paginatedResponse($reservas, ReservaResource::class, 'Lista de reservas obtenida correctamente.');
    }

    /**
     * Si no envia $id_paciente se toma del sanctum que se tiene
     * Si se manda el $id_paciente, puede ser emitido por recepción o registrando por un dependiente
     */
    public function registrarReserva(RegistrarReservaRequest $request)
    {
        $data = $request->validated();
        $reserva = DB::transaction(function () use ($data) {
            // El doctor y paciente existen aun cuando su agenda estÃ¡ vacÃ­a.
            Doctor::whereKey($data['id_doctor'])->lockForUpdate()->firstOrFail();
            $paciente = Paciente::whereKey($data['id_paciente'])->lockForUpdate()->firstOrFail();
            $retencion = RetencionReserva::whereKey($data['id_retencion'])->lockForUpdate()->first();
            if (! $retencion || now()->gte($retencion->vence_en)
                || (int) $retencion->id_usuario !== (int) request()->user()->id_usuario
                || (int) $retencion->id_paciente !== (int) $data['id_paciente']
                || (int) $retencion->id_doctor !== (int) $data['id_doctor']
                || (int) $retencion->id_servicio !== (int) $data['id_servicio']
                || $retencion->fch_reserva->format('Y-m-d') !== $data['fch_reserva']
                || substr($retencion->hor_reserva, 0, 5) !== $data['hor_reserva']) {
                throw ValidationException::withMessages(['id_retencion' => 'La retenciÃ³n venciÃ³ o no corresponde a esta reserva. Seleccione nuevamente el horario.']);
            }
            $servicio = Servicio::findOrFail($data['id_servicio']);
            Reserva::validarDisponibilidad($data, null, true, $retencion->id_retencion);
            if (Pago::montoEnCentimos($data['mnt_pago']) !== Pago::montoEnCentimos($servicio->prc_servicio)) {
                throw ValidationException::withMessages(['mnt_pago' => 'El monto debe coincidir con la tarifa del servicio.']);
            }

            $reserva = Reserva::create([
                'fch_reserva' => $data['fch_reserva'],
                'hor_reserva' => $data['hor_reserva'],
                'id_paciente' => $data['id_paciente'],
                'id_doctor' => $data['id_doctor'],
                'id_servicio' => $data['id_servicio'],
                'est_reserva' => Reserva::ESTADO_PENDIENTE,
                // El plazo del formulario terminÃ³. La revisiÃ³n conserva el horario hasta la cita.
                'fch_lim_reserva' => Carbon::parse($data['fch_reserva'].' '.$data['hor_reserva']),
            ]);
            $saldo = $data['met_pago'] === 'SALDO_FAVOR';
            if ($saldo) {
                if (Pago::montoEnCentimos($paciente->sld_fav_paciente) < Pago::montoEnCentimos($servicio->prc_servicio)) {
                    throw ValidationException::withMessages(['met_pago' => 'El paciente no cuenta con saldo a favor suficiente.']);
                }
                $paciente->decrement('sld_fav_paciente', $servicio->prc_servicio);
            }
            $reserva->pago()->create([
                'mnt_pago' => $servicio->prc_servicio,
                'mnt_esperado_pago' => $servicio->prc_servicio,
                'met_pago' => $data['met_pago'],
                'url_com_pago' => $data['url_com_pago'] ?? null,
                'num_ope_pago' => $data['num_ope_pago'] ?? null,
                'pas_pago' => $saldo ? 'SISTEMA' : 'MANUAL',
                'est_pago' => $saldo ? Pago::ESTADO_APROBADO : Pago::ESTADO_PENDIENTE_REVISION,
                'fch_rev_pago' => $saldo ? now() : null,
            ]);
            if ($saldo) {
                $reserva->update(['est_reserva' => Reserva::ESTADO_CONFIRMADA, 'fch_con_reserva' => now()]);
                $reserva->notificarPaciente('Pago realizado con saldo a favor. Su reserva está confirmada.');
            }
            $retencion->delete();

            return $reserva;
        }, 3);
        $reserva->load(['paciente.usuario', 'doctor.usuario', 'servicio', 'pago']);

        if ($reserva->est_reserva === Reserva::ESTADO_CONFIRMADA) {
            $reserva->enviarCorreoConfirmacion();
        }

        return $this->successResponse(
            new ReservaResource($reserva),
            $reserva->est_reserva === Reserva::ESTADO_CONFIRMADA
                ? 'Reserva confirmada con saldo a favor.'
                : 'Reserva registrada. Pago pendiente de revisiÃ³n.',
            201
        );
    }

    public function obtenerReserva($id_reserva)
    {
        $reserva = Reserva::findOrFail($id_reserva);
        Gate::authorize('view', $reserva);
        $reserva->load(['paciente.usuario', 'doctor.usuario', 'servicio', 'pago']);

        return $this->successResponse(
            new ReservaResource($reserva),
            'Detalle de reserva obtenido correctamente.'
        );
    }

    public function misReservas(ListarReservasRequest $request)
    {
        $reservas = Reserva::delUsuario($request->user()->id_usuario)
            ->filtrar($request->validated())
            ->orderBy('fch_reserva', 'desc')
            ->orderBy('hor_reserva', 'desc')
            ->orderBy('id_reserva')
            ->paginate($request->integer('per_page', 20));

        return $this->paginatedResponse($reservas, ReservaResource::class, 'Reservas del paciente y sus dependientes.');
    }

    public function misReservasDoctor(ListarReservasRequest $request)
    {
        $doctor = $request->user()->doctor;
        if (! $doctor) {
            return $this->errorResponse('El usuario no cuenta con un perfil de doctor.', 404);
        }

        $reservas = Reserva::where('id_doctor', $doctor->id_doctor)
            ->filtrar($request->validated())
            ->orderBy('fch_reserva', 'asc')
            ->orderBy('hor_reserva', 'asc')
            ->orderBy('id_reserva')
            ->paginate($request->integer('per_page', 20));

        return $this->paginatedResponse($reservas, ReservaResource::class, 'Agenda del doctor obtenida correctamente.');
    }

    public function reprogramarReserva(ReprogramarReservaRequest $request, $id_reserva)
    {
        $data = $request->validated();
        $usuario = $request->user();

        $reserva = DB::transaction(function () use ($id_reserva, $data, $usuario) {
            $actual = Reserva::findOrFail($id_reserva);
            Gate::authorize('update', $actual);
            $doctorId = $data['id_doctor'] ?? $actual->id_doctor;
            Doctor::whereIn('id_doctor', [$actual->id_doctor, $doctorId])->orderBy('id_doctor')->lockForUpdate()->get();
            $reserva = Reserva::whereKey($id_reserva)->lockForUpdate()->firstOrFail();
            if (! isset($data['id_doctor']) && (int) $actual->id_doctor !== (int) $reserva->id_doctor) {
                throw ValidationException::withMessages(['id_doctor' => 'El doctor de la reserva cambiÃ³ durante la operaciÃ³n. Actualice la reserva e intente nuevamente.']);
            }
            $reserva->validarModificacion($usuario);
            Paciente::whereKey($reserva->id_paciente)->lockForUpdate()->firstOrFail();
            if ($data['fch_reserva'] === $reserva->fch_reserva->format('Y-m-d')
                && $data['hor_reserva'] === substr($reserva->hor_reserva, 0, 5)
                && (int) $doctorId === (int) $reserva->id_doctor) {
                throw ValidationException::withMessages(['fch_reserva' => 'Debe seleccionar otra fecha, hora o doctor.']);
            }
            Reserva::validarDisponibilidad([
                'fch_reserva' => $data['fch_reserva'],
                'hor_reserva' => $data['hor_reserva'],
                'id_doctor' => $doctorId,
                'id_paciente' => $reserva->id_paciente,
                'id_servicio' => $reserva->id_servicio,
            ], $id_reserva, true);
            $update = ['fch_reserva' => $data['fch_reserva'], 'hor_reserva' => $data['hor_reserva'], 'id_doctor' => $doctorId];
            if (in_array($reserva->est_reserva, [Reserva::ESTADO_PENDIENTE, Reserva::ESTADO_PENDIENTE_SUBSANACION], true)) {
                $update['fch_lim_reserva'] = $reserva->limitePago()
                    ->min(Carbon::parse($data['fch_reserva'].' '.$data['hor_reserva']));
            }
            $reserva->update($update);

            return $reserva;
        }, 3);
        $reserva->load(['paciente.usuario', 'doctor.usuario', 'servicio', 'pago']);

        return $this->successResponse(
            new ReservaResource($reserva),
            'Reserva reprogramada correctamente.'
        );
    }

    public function cancelarReserva(CancelarReservaRequest $request, $id_reserva)
    {
        $data = $request->validated();
        $usuario = $request->user();

        $reserva = DB::transaction(function () use ($id_reserva, $data, $usuario) {
            $reserva = Reserva::whereKey($id_reserva)->lockForUpdate()->firstOrFail();
            Gate::authorize('cancel', $reserva);
            $reserva->validarModificacion($usuario);
            $pago = $reserva->pago()->lockForUpdate()->first();
            $reserva->update([
                'est_reserva' => Reserva::ESTADO_CANCELADA, 'fch_can_reserva' => now(),
                'mtv_can_reserva' => $data['mtv_can_reserva'],
                'cnl_por_reserva' => match ((int) $usuario->id_rol) {
                    4 => 'PACIENTE', 2 => 'DOCTOR', default => 'ADMIN'
                },
            ]);
            if ($pago?->est_pago === Pago::ESTADO_APROBADO) {
                $paciente = Paciente::whereKey($reserva->id_paciente)->lockForUpdate()->firstOrFail();
                $paciente->increment('sld_fav_paciente', $pago->mnt_pago);
                $pago->update(['est_pago' => Pago::ESTADO_CONVERTIDO_EN_CREDITO,
                    'obs_rev_pago' => 'Monto acreditado por cancelaciÃ³n de la reserva #'.$id_reserva]);
            } elseif ($pago?->est_pago === Pago::ESTADO_PENDIENTE_REVISION) {
                $pago->update(['est_pago' => Pago::ESTADO_RECHAZADO,
                    'obs_rev_pago' => 'Pago anulado por cancelaciÃ³n de la reserva.']);
            }

            return $reserva;
        }, 3);
        $mensaje = 'Reserva cancelada correctamente.';
        if ($reserva->pago?->est_pago === Pago::ESTADO_CONVERTIDO_EN_CREDITO) {
            $mensaje .= ' El monto pagado fue acreditado al saldo a favor del paciente.';
        }

        $reserva->load(['paciente.usuario', 'doctor.usuario', 'servicio', 'pago']);

        return $this->successResponse(
            new ReservaResource($reserva),
            $mensaje
        );
    }

    public function marcarNoAsistencia($id_reserva)
    {
        $reserva = DB::transaction(function () use ($id_reserva) {
            $reserva = Reserva::whereKey($id_reserva)->lockForUpdate()->firstOrFail();
            Gate::authorize('marcarNoAsistencia', $reserva);
            if ($reserva->est_reserva !== Reserva::ESTADO_CONFIRMADA) {
                throw ValidationException::withMessages(['est_reserva' => 'Solo puede marcar no asistencia en reservas confirmadas.']);
            }
            $fin = $reserva->inicioCita()->addMinutes($reserva->servicio?->dur_min_servicio ?? 30);
            if (now()->lt($fin)) {
                throw ValidationException::withMessages(['fch_reserva' => 'Debe esperar hasta el fin del horario de la cita.']);
            }
            if ($reserva->consultas()->where('est_consulta', '!=', \App\Models\Consulta::ESTADO_ANULADA)->exists()) {
                throw ValidationException::withMessages(['est_reserva' => 'La reserva ya tiene una consulta clÃ­nica registrada.']);
            }
            $reserva->update(['est_reserva' => Reserva::ESTADO_NO_ASISTIO]);

            return $reserva;
        }, 3);
        $reserva->load(['paciente.usuario', 'doctor.usuario', 'servicio', 'pago']);

        return $this->successResponse(
            new ReservaResource($reserva),
            'No asistencia registrada correctamente.'
        );
    }

    public function marcarAtendida($id_reserva)
    {
        $reserva = DB::transaction(function () use ($id_reserva) {
            $reserva = Reserva::whereKey($id_reserva)->lockForUpdate()->firstOrFail();
            Gate::authorize('marcarAtendida', $reserva);

            if ($reserva->est_reserva !== Reserva::ESTADO_CONFIRMADA) {
                throw ValidationException::withMessages([
                    'est_reserva' => 'Solo se pueden marcar como atendidas las reservas confirmadas.',
                ]);
            }

            $inicioPermitido = $reserva->inicioCita()->subMinutes(15);
            if (now()->lt($inicioPermitido)) {
                throw ValidationException::withMessages([
                    'fch_reserva' => 'No se puede marcar como atendida antes del horario programado de la cita.',
                ]);
            }

            $reserva->update(['est_reserva' => Reserva::ESTADO_ATENDIDA]);
            $reserva->notificarPaciente('Su cita médica ha sido completada con éxito. ¡Gracias por atenderse con nosotros!');

            return $reserva;
        }, 3);

        $reserva->load(['paciente.usuario', 'doctor.usuario', 'servicio', 'pago']);

        return $this->successResponse(
            new ReservaResource($reserva),
            'Cita médica marcada como atendida correctamente.'
        );
    }
}
