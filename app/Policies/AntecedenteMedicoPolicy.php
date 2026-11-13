<?php

namespace App\Policies;

use App\Models\AntecedenteMedico;
use App\Models\User;

class AntecedenteMedicoPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->esAdmin()) {
            return true;
        }

        return null;
    }

    /**
     * Determina si el usuario puede ver este antecedente médico.
     */
    public function view(User $user, AntecedenteMedico $antecedente): bool
    {
        if ($user->esPersonalAdministrativo() || $user->esDoctor()) {
            return true;
        }

        return $antecedente->paciente?->perteneceA($user) ?? false;
    }

    /**
     * Determina si el usuario puede crear o modificar antecedentes médicos.
     */
    public function manage(User $user): bool
    {
        return $user->esPersonalAdministrativo() || $user->esDoctor();
    }
}
