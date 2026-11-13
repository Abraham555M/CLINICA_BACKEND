<?php

namespace App\Policies;

use App\Models\Reserva;
use App\Models\User;

class ReservaPolicy
{
    /**
     * El Administrador tiene acceso total a cualquier acción en reservas.
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->esAdmin()) {
            return true;
        }

        return null;
    }

    /**
     * Determina si el usuario puede ver la información de la reserva.
     */
    public function view(User $user, Reserva $reserva): bool
    {
        return $reserva->puedeSerVistaPor($user);
    }

    /**
     * Determina si el usuario puede reprogramar la reserva.
     */
    public function update(User $user, Reserva $reserva): bool
    {
        if ($user->esPersonalAdministrativo()) {
            return true;
        }

        // Paciente titular o dependiente a su cargo
        if ($reserva->paciente?->perteneceA($user)) {
            return true;
        }

        return false;
    }

    /**
     * Determina si el usuario puede cancelar la reserva.
     */
    public function cancel(User $user, Reserva $reserva): bool
    {
        if ($user->esPersonalAdministrativo()) {
            return true;
        }

        if ($user->esDoctor() && (int) $reserva->id_doctor === (int) $user->doctor?->id_doctor) {
            return true;
        }

        if ($reserva->paciente?->perteneceA($user)) {
            return true;
        }

        return false;
    }

    /**
     * Determina si el usuario puede marcar no asistencia.
     */
    public function marcarNoAsistencia(User $user, Reserva $reserva): bool
    {
        return $reserva->puedeMarcarNoAsistencia($user);
    }

    /**
     * Determina si el usuario puede marcar la reserva como atendida.
     */
    public function marcarAtendida(User $user, Reserva $reserva): bool
    {
        return $reserva->puedeMarcarAtendida($user);
    }

    /**
     * Determina si el usuario puede actualizar el comprobante de pago de la reserva.
     */
    public function actualizarComprobante(User $user, Reserva $reserva): bool
    {
        return $reserva->puedeActualizarComprobante($user);
    }
}
