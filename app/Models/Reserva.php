<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Notifications\ReservaConfirmadaNotification;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class Reserva extends Model
{
    use Auditable, SoftDeletes;

    public const ESTADO_PENDIENTE = 1;

    public const ESTADO_CONFIRMADA = 2;

    public const ESTADO_ATENDIDA = 3;

    public const ESTADO_CANCELADA = 4;

    public const ESTADO_NO_ASISTIO = 5;

    public const ESTADO_EXPIRADA = 6;

    public const ESTADO_PENDIENTE_SUBSANACION = 7;

    protected $table = 'reserva';

    protected $primaryKey = 'id_reserva';

    protected $fillable = [
        'fch_reserva',
        'fch_lim_reserva',
        'hor_reserva',
        'fch_con_reserva',
        'fch_can_reserva',
        'mtv_can_reserva',
        'cnl_por_reserva',
        'est_reserva',
        'id_paciente',
        'id_doctor',
        'id_servicio',
    ];

    protected $casts = [
        'est_reserva' => 'integer',
        'fch_lim_reserva' => 'datetime',
        'fch_reserva' => 'date',
        'fch_con_reserva' => 'datetime',
        'fch_can_reserva' => 'datetime',
    ];

    public function paciente()
    {
        return $this->belongsTo(Paciente::class, 'id_paciente', 'id_paciente');
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class, 'id_doctor', 'id_doctor');
    }

    public function servicio()
    {
        return $this->belongsTo(Servicio::class, 'id_servicio', 'id_servicio');
    }

    public function consultas()
    {
        return $this->hasMany(Consulta::class, 'id_reserva', 'id_reserva');
    }

    public function consultaActiva()
    {
        return $this->hasOne(Consulta::class, 'id_reserva', 'id_reserva')
            ->where('est_consulta', '!=', Consulta::ESTADO_ANULADA)
            ->latestOfMany('id_consulta');
    }

    public function pago()
    {
        return $this->hasOne(Pago::class, 'id_reserva', 'id_reserva');
    }

    public function pagos()
    {
        return $this->hasMany(Pago::class, 'id_reserva', 'id_reserva');
    }

    public static function getNombreEstado(?int $estado): string
    {
        return match ($estado) {
            self::ESTADO_PENDIENTE => 'Pendiente',
            self::ESTADO_CONFIRMADA => 'Confirmada',
            self::ESTADO_ATENDIDA => 'Atendida',
            self::ESTADO_CANCELADA => 'Cancelada',
            self::ESTADO_NO_ASISTIO => 'No AsistiÃ³',
            self::ESTADO_EXPIRADA => 'Expirada',
            self::ESTADO_PENDIENTE_SUBSANACION => 'Pendiente de subsanaciÃ³n',
            default => 'Desconocido',
        };
    }

    public function scopeFiltrar(Builder $query, array $filtros): Builder
    {
        $query->with(['paciente.usuario', 'doctor.usuario', 'servicio', 'pago']);

        if (! empty($filtros['fecha_desde'])) {
            $query->whereDate('fch_reserva', '>=', $filtros['fecha_desde']);
        }
        if (! empty($filtros['fecha_hasta'])) {
            $query->whereDate('fch_reserva', '<=', $filtros['fecha_hasta']);
        }
        if (isset($filtros['est_reserva'])) {
            $query->where('est_reserva', $filtros['est_reserva']);
        }

        return $query;
    }

    public function scopeDelUsuario(Builder $query, int $idUsuario): Builder
    {
        return $query->whereHas('paciente', function (Builder $q) use ($idUsuario) {
            $q->where('id_usuario', $idUsuario)
                ->orWhere('id_usuario_responsable', $idUsuario);
        });
    }

    // Reglas compartidas de la reserva.
    public function puedeSerVistaPor(User $usuario): bool
    {
        if (! $usuario->isActivo()) {
            return false;
        }
        if ($usuario->esPersonalAdministrativo()) {
            return true;
        }
        if ($this->paciente?->perteneceA($usuario)) {
            return true;
        }

        return (int) $usuario->id_rol === 2
            && $usuario->doctor !== null
            && (int) $this->id_doctor === (int) $usuario->doctor->id_doctor;
    }

    public function puedeActualizarComprobante(User $usuario): bool
    {
        return $usuario->esPersonalAdministrativo()
            || ($this->paciente?->perteneceA($usuario) ?? false);
    }

    public function puedeMarcarNoAsistencia(User $usuario): bool
    {
        return $usuario->esPersonalAdministrativo()
            || ($usuario->isActivo() && (int) $usuario->id_rol === 2
                && $usuario->doctor !== null
                && (int) $this->id_doctor === (int) $usuario->doctor->id_doctor);
    }

    public function puedeMarcarAtendida(User $usuario): bool
    {
        return $usuario->esPersonalAdministrativo()
            || ($usuario->isActivo() && (int) $usuario->id_rol === 2
                && $usuario->doctor !== null
                && (int) $this->id_doctor === (int) $usuario->doctor->id_doctor);
    }

    public function limitePago(): Carbon
    {
        return ($this->fch_lim_reserva?->copy()
            ?? $this->created_at->copy()->addHours(config('reservas.plazo_pago_horas')))
            ->min($this->inicioCita());
    }

    public function inicioCita(): Carbon
    {
        return Carbon::parse($this->fch_reserva->format('Y-m-d').' '.$this->hor_reserva);
    }

    public function validarPendienteVigente(): void
    {
        if ($this->est_reserva !== Reserva::ESTADO_PENDIENTE) {
            throw ValidationException::withMessages(['est_reserva' => 'La reserva debe estar pendiente.']);
        }
        if (now()->gte($this->limitePago())) {
            throw ValidationException::withMessages(['fch_lim_reserva' => 'El plazo de pago de la reserva venciÃ³.']);
        }
    }

    public function validarModificacion(User $usuario): void
    {
        if (! in_array($this->est_reserva, [Reserva::ESTADO_PENDIENTE, Reserva::ESTADO_CONFIRMADA, Reserva::ESTADO_PENDIENTE_SUBSANACION], true)) {
            throw ValidationException::withMessages(['est_reserva' => 'Solo puede modificar reservas pendientes, confirmadas o pendientes de subsanaciÃ³n.']);
        }
        if ($this->plazoVencido()) {
            throw ValidationException::withMessages(['fch_lim_reserva' => 'El plazo de la reserva venciÃ³.']);
        }
        if ((int) $usuario->id_rol === 4) {
            if (now()->addHours(24)->gt($this->inicioCita())) {
                throw ValidationException::withMessages(['anticipacion' => 'Debe modificar su cita con al menos 24 horas de anticipaciÃ³n.']);
            }
        }
    }

    public static function validarDisponibilidad(array $data, ?int $excluir = null, bool $bloquear = false, ?string $excluirRetencion = null): void
    {
        $doctor = Doctor::with('usuario')->findOrFail($data['id_doctor']);
        $paciente = Paciente::with('usuario')->findOrFail($data['id_paciente']);
        $servicio = Servicio::findOrFail($data['id_servicio']);
        if (! ($doctor->usuario?->isActivo() ?? false)) {
            throw ValidationException::withMessages(['id_doctor' => 'El doctor no estÃ¡ activo.']);
        }
        if (! ($paciente->usuario?->isActivo() ?? false)) {
            throw ValidationException::withMessages(['id_paciente' => 'El paciente no estÃ¡ activo.']);
        }
        if (! $servicio->est_servicio) {
            throw ValidationException::withMessages(['id_servicio' => 'El servicio no estÃ¡ activo.']);
        }
        if (! $doctor->servicios()->where('servicio.id_servicio', $servicio->id_servicio)->exists()) {
            throw ValidationException::withMessages(['id_servicio' => 'El doctor no ofrece el servicio seleccionado.']);
        }

        $esAdmin = auth()->check() && auth()->user()->esPersonalAdministrativo();

        if (! $esAdmin) {
            // 1. Límite de reservas pendientes de revisión de pago
            $maxPendientes = config('reservas.max_citas_pendientes', 1);
            $pendientesActuales = self::where('id_paciente', $paciente->id_paciente)
                ->whereIn('est_reserva', [self::ESTADO_PENDIENTE, self::ESTADO_PENDIENTE_SUBSANACION])
                ->when($excluir, fn ($q) => $q->where('id_reserva', '!=', $excluir))
                ->where(function ($q) {
                    $q->where('fch_lim_reserva', '>', now())
                        ->orWhereNull('fch_lim_reserva');
                })
                ->count();

            if ($pendientesActuales >= $maxPendientes) {
                throw ValidationException::withMessages([
                    'id_paciente' => 'El paciente ya cuenta con una reserva pendiente de revisión de pago. Espere a que sea validada antes de solicitar otra cita.',
                ]);
            }

            // 2. Límite de citas futuras activas (Anti-acaparamiento)
            $maxFuturas = config('reservas.max_citas_futuras', 3);
            $futurasActuales = self::where('id_paciente', $paciente->id_paciente)
                ->whereIn('est_reserva', [self::ESTADO_PENDIENTE, self::ESTADO_CONFIRMADA, self::ESTADO_PENDIENTE_SUBSANACION])
                ->when($excluir, fn ($q) => $q->where('id_reserva', '!=', $excluir))
                ->where(function ($q) {
                    $q->whereDate('fch_reserva', '>', today())
                        ->orWhere(function ($sub) {
                            $sub->whereDate('fch_reserva', today())
                                ->where('hor_reserva', '>', now()->format('H:i'));
                        });
                })
                ->count();

            if ($futurasActuales >= $maxFuturas) {
                throw ValidationException::withMessages([
                    'id_paciente' => "El paciente ha alcanzado el límite máximo de citas futuras activas permitidas ({$maxFuturas}).",
                ]);
            }
        }

        $inicio = Carbon::parse($data['fch_reserva'].' '.$data['hor_reserva']);
        $fin = $inicio->copy()->addMinutes($servicio->dur_min_servicio);
        if ($inicio->lte(now())) {
            throw ValidationException::withMessages(['hor_reserva' => 'Debe seleccionar una fecha y hora futuras.']);
        }
        if ($servicio->dur_min_servicio <= 0 || ! $inicio->isSameDay($fin)) {
            throw ValidationException::withMessages(['hor_reserva' => 'DuraciÃ³n del servicio invÃ¡lida para este horario.']);
        }
        $horarios = HorarioAtencion::where('id_doctor', $doctor->id_doctor)
            ->where('dia_sem_horario_atencion', $inicio->dayOfWeekIso)->where('est_horario_atencion', 1)->get();
        $cabeEnHorario = $horarios->contains(function ($horario) use ($data, $inicio, $fin) {
            $inicioTurno = Carbon::parse($data['fch_reserva'].' '.$horario->hor_ini_horario_atencion);
            $finTurno = Carbon::parse($data['fch_reserva'].' '.$horario->hor_fin_horario_atencion);

            return $inicioTurno->lte($inicio) && $finTurno->gte($fin);
        });

        if (! $cabeEnHorario) {
            throw ValidationException::withMessages(['hor_reserva' => 'La cita completa debe estar dentro del horario de atenciÃ³n del doctor.']);
        }
        $bloqueos = HorarioBloqueado::where('id_doctor', $doctor->id_doctor)
            ->whereDate('fch_blq_horario_bloqueado', $data['fch_reserva'])->get();
        foreach ($bloqueos as $bloqueo) {
            $inicioBloqueo = Carbon::parse($data['fch_reserva'].' '.$bloqueo->hor_ini_horario_bloqueado);
            $finBloqueo = Carbon::parse($data['fch_reserva'].' '.$bloqueo->hor_fin_horario_bloqueado);

            if ($inicio->lt($finBloqueo) && $fin->gt($inicioBloqueo)) {
                throw ValidationException::withMessages(['hor_reserva' => 'El doctor tiene un bloqueo que se cruza con esta cita.']);
            }
        }
        $reservas = Reserva::with('servicio')->whereDate('fch_reserva', $data['fch_reserva'])
            ->whereNotIn('est_reserva', [Reserva::ESTADO_CANCELADA, Reserva::ESTADO_EXPIRADA])
            ->when($excluir, fn ($q) => $q->where('id_reserva', '!=', $excluir))
            ->where(fn ($q) => $q->where('id_doctor', $doctor->id_doctor)->orWhere('id_paciente', $paciente->id_paciente))
            // Lectura actual de InnoDB, aun si reprogramar iniciÃ³ una instantÃ¡nea antes de esperar el bloqueo.
            ->when($bloquear, fn ($query) => $query->lockForUpdate())->get();
        foreach ($reservas as $reserva) {
            if ($reserva->plazoVencido() && ! $reserva->pagos()->where('est_pago', Pago::ESTADO_APROBADO)->exists()) {
                continue;
            }
            if ((int) $reserva->id_paciente === (int) $paciente->id_paciente) {
                throw ValidationException::withMessages([
                    'fch_reserva' => 'El paciente ya tiene una reserva para este dÃ­a. Solo se permite una reserva por paciente al dÃ­a.',
                ]);
            }
            $otroInicio = $reserva->inicioCita();
            $otroFin = $otroInicio->copy()->addMinutes($reserva->servicio?->dur_min_servicio ?? 30);
            if ($inicio->lt($otroFin) && $fin->gt($otroInicio)) {
                throw ValidationException::withMessages(['hor_reserva' => 'El doctor o el paciente ya tiene una cita que se cruza con este horario.']);
            }
        }
        $retenciones = RetencionReserva::with('servicio')->whereDate('fch_reserva', $data['fch_reserva'])
            ->where('vence_en', '>', now())
            ->when($excluirRetencion, fn ($q) => $q->where('id_retencion', '!=', $excluirRetencion))
            ->where(fn ($q) => $q->where('id_doctor', $doctor->id_doctor)->orWhere('id_paciente', $paciente->id_paciente))
            ->when($bloquear, fn ($q) => $q->lockForUpdate())->get();
        foreach ($retenciones as $retencion) {
            if ((int) $retencion->id_paciente === (int) $paciente->id_paciente) {
                throw ValidationException::withMessages(['fch_reserva' => 'El paciente ya tiene un formulario de reserva en curso para este dÃ­a.']);
            }
            $otroInicio = Carbon::parse($data['fch_reserva'].' '.$retencion->hor_reserva);
            $otroFin = $otroInicio->copy()->addMinutes($retencion->servicio?->dur_min_servicio ?? 30);
            if ($inicio->lt($otroFin) && $fin->gt($otroInicio)) {
                throw ValidationException::withMessages(['hor_reserva' => 'Otro paciente estÃ¡ completando su reserva para este horario.']);
            }
        }
    }

    public function plazoVencido(): bool
    {
        return in_array($this->est_reserva, [self::ESTADO_PENDIENTE, self::ESTADO_PENDIENTE_SUBSANACION], true)
            && now()->gte($this->limitePago());
    }

    public function notificarPaciente(string $mensaje): void
    {
        $paciente = $this->paciente;
        $idUsuario = $paciente?->id_usuario_responsable ?? $paciente?->id_usuario;
        if (! $idUsuario) {
            return;
        }
        $tipo = TipoNotificacion::firstOrCreate(['nom_tipo_notificacion' => 'Aviso de Pago'], ['est_tipo_notificacion' => 1]);
        Notificacion::create([
            'id_usuario' => $idUsuario, 'id_tipo_notificacion' => $tipo->id_tipo_notificacion,
            'est_lei_notificacion' => 1,
            'dat_notificacion' => json_encode([
                'id_reserva' => $this->id_reserva, 'est_reserva' => $this->est_reserva,
                'mensaje' => $mensaje, 'vence_en' => $this->limitePago()->toIso8601String(),
            ], JSON_UNESCAPED_UNICODE),
        ]);
    }

    public function enviarCorreoConfirmacion(): void
    {
        $this->loadMissing([
            'paciente.usuario',
            'paciente.usuarioResponsable',
            'doctor.usuario',
            'servicio',
            'pago',
        ]);

        $paciente = $this->paciente;
        if (! $paciente) {
            return;
        }

        // Si es dependiente con titular, el correo se envía al titular responsable; de lo contrario, al usuario paciente
        $destinatario = ($paciente->id_usuario_responsable && (int) $paciente->id_usuario_responsable !== (int) $paciente->id_usuario)
            ? ($paciente->usuarioResponsable ?? $paciente->usuario)
            : $paciente->usuario;

        if (! $destinatario) {
            return;
        }

        try {
            $destinatario->notify(new ReservaConfirmadaNotification($this));
        } catch (\Throwable $e) {
            Log::error("Error al enviar correo de confirmación de reserva #{$this->id_reserva}: {$e->getMessage()}", [
                'id_reserva' => $this->id_reserva,
                'exception' => $e,
            ]);
        }
    }
}