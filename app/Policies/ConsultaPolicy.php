<?php

namespace App\Policies;

use App\Models\Consulta;
use App\Models\Paciente;
use App\Models\Reserva;
use App\Models\User;

class ConsultaPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->esAdmin()) {
            return true;
        }

        return null;
    }

    /**
     * Determina si el usuario puede ver una consulta clínica.
     */
    public function view(User $user, Consulta $consulta): bool
    {
        return $consulta->puedeSerVistaPor($user);
    }

    /**
     * Determina si el usuario puede iniciar/registrar una consulta para una reserva.
     */
    public function createForReserva(User $user, Reserva $reserva): bool
    {
        return $user->esDoctor()
            && (int) $reserva->id_doctor === (int) $user->doctor?->id_doctor;
    }

    /**
     * Determina si el usuario puede actualizar una consulta.
     * Los doctores solo pueden editar sus propias consultas mientras estén en curso.
     */
    public function update(User $user, Consulta $consulta): bool
    {
        return $user->esDoctor()
            && (int) $consulta->reserva?->id_doctor === (int) $user->doctor?->id_doctor
            && $consulta->estaEnCurso();
    }

    /**
     * Determina si el usuario puede finalizar una consulta.
     */
    public function finalize(User $user, Consulta $consulta): bool
    {
        return $user->esDoctor()
            && (int) $consulta->reserva?->id_doctor === (int) $user->doctor?->id_doctor;
    }

    /**
     * Determina si el usuario puede anular una consulta.
     * Un doctor solo puede anular su consulta si aún está en curso; una consulta finalizada solo puede ser anulada por un Administrador.
     */
    public function anular(User $user, Consulta $consulta): bool
    {
        return $user->esDoctor()
            && (int) $consulta->reserva?->id_doctor === (int) $user->doctor?->id_doctor
            && $consulta->estaEnCurso();
    }

    /**
     * Determina si el usuario puede ver la historia clínica de un paciente.
     */
    public function viewHistoriaClinica(User $user, Paciente $paciente): bool
    {
        if (! $user->isActivo()) {
            return false;
        }

        if ($user->esDoctor()) {
            return true;
        }

        return $paciente->perteneceA($user);
    }
}
