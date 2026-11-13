<?php

namespace App\Policies;

use App\Models\HorarioAtencion;
use App\Models\User;

class HorarioPolicy
{
    /**
     * El Administrador tiene acceso total a horarios.
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->esAdmin()) {
            return true;
        }

        return null;
    }

    /**
     * Determina si el usuario puede modificar o eliminar este horario de atención.
     */
    public function update(User $user, HorarioAtencion $horario): bool
    {
        if ($user->esPersonalAdministrativo()) {
            return true;
        }

        return $user->esDoctor() && (int) $horario->id_doctor === (int) $user->doctor?->id_doctor;
    }

    /**
     * Determina si el usuario puede registrar o configurar horarios para un doctor específico.
     */
    public function manageForDoctor(User $user, int $idDoctor): bool
    {
        if ($user->esPersonalAdministrativo()) {
            return true;
        }

        return $user->esDoctor() && (int) $idDoctor === (int) $user->doctor?->id_doctor;
    }
}
