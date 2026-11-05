<?php

namespace App\Notifications;

use App\Models\Reserva;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReservaConfirmadaNotification extends Notification
{
    use Queueable;

    public Reserva $reserva;

    /**
     * Create a new notification instance.
     */
    public function __construct(Reserva $reserva)
    {
        $this->reserva = $reserva;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $reserva = $this->reserva;
        $paciente = $reserva->paciente;
        $usuarioPaciente = $paciente?->usuario;
        $doctor = $reserva->doctor;
        $usuarioDoctor = $doctor?->usuario;
        $servicio = $reserva->servicio;
        $pago = $reserva->pago;

        $nombreDestinatario = trim(($notifiable->nom_usuario ?? '') . ' ' . ($notifiable->ape_usuario ?? ''));
        $nombrePaciente = trim(($usuarioPaciente?->nom_usuario ?? '') . ' ' . ($usuarioPaciente?->ape_usuario ?? ''));
        $nombreDoctor = trim(($usuarioDoctor?->nom_usuario ?? '') . ' ' . ($usuarioDoctor?->ape_usuario ?? ''));

        $fechaTexto = is_object($reserva->fch_reserva)
            ? $reserva->fch_reserva->format('d/m/Y')
            : Carbon::parse($reserva->fch_reserva)->format('d/m/Y');

        $horaTexto = $reserva->hor_reserva
            ? Carbon::parse($reserva->hor_reserva)->format('h:i A')
            : 'Por confirmar';

        $monto = $pago?->mnt_pago ?? $servicio?->prc_servicio ?? '0.00';
        $metodo = $pago?->met_pago ?? 'N/A';

        $frontendUrl = rtrim(env('FRONTEND_URL', 'http://localhost:5173'), '/');
        $urlMisReservas = "{$frontendUrl}/mis-citas";

        $mail = (new MailMessage)
            ->subject("Confirmación de Cita Médica #{$reserva->id_reserva} - Clínica")
            ->greeting("¡Hola, {$nombreDestinatario}!")
            ->line('Nos complace informarle que su reserva médica ha sido confirmada con éxito tras la aprobación del pago.')
            ->line('A continuación le detallamos la información de su cita:');

        if ($nombrePaciente && $nombrePaciente !== $nombreDestinatario) {
            $mail->line("**Paciente a atender:** {$nombrePaciente}");
        }

        $mail->line("**Código de Reserva:** #{$reserva->id_reserva}")
            ->line("**Servicio / Especialidad:** " . ($servicio?->nom_servicio ?? 'Consulta médica'))
            ->line("**Especialista:** Dr(a). {$nombreDoctor}" . ($doctor?->cop_num_doctor ? " (COP: {$doctor->cop_num_doctor})" : ''))
            ->line("**Fecha de la Cita:** {$fechaTexto}")
            ->line("**Hora:** {$horaTexto}" . ($servicio?->dur_min_servicio ? " ({$servicio->dur_min_servicio} minutos estimados)" : ''))
            ->line("**Monto Pagado:** S/ " . number_format((float) $monto, 2))
            ->line("**Método de Pago:** {$metodo}" . ($pago?->num_ope_pago ? " (N° Operación: {$pago->num_ope_pago})" : ''))
            ->line("**Estado:** Confirmada")
            ->action('Ver mis Reservas', $urlMisReservas)
            ->line('**Recomendaciones para el día de su cita:**')
            ->line('• Por favor acérquese con 10 minutos de anticipación.')
            ->line('• Presente su documento de identidad en el módulo de recepción.')
            ->line('• Si necesita reprogramar o cancelar su cita, hágalo con al menos 24 horas de antelación.')
            ->salutation('Atentamente, el equipo de la Clínica');

        return $mail;
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'tipo' => 'reserva_confirmada',
            'id_reserva' => $this->reserva->id_reserva,
            'mensaje' => 'Se confirmó la reserva con éxito.',
        ];
    }
}
