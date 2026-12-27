<?php

namespace App\Policies;

use App\Models\ArchivoClinico;
use App\Models\Consulta;
use App\Models\Paciente;
use App\Models\User;

class ArchivoClinicoPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->esAdmin()) {
            return true;
        }

        return null;
    }

    public function view(User $user, ArchivoClinico $archivo): bool
    {
        return $archivo->puedeSerVistoPor($user);
    }

    public function viewForConsulta(User $user, Consulta $consulta): bool
    {
        return $consulta->puedeSerVistaPor($user);
    }

    public function viewForPaciente(User $user, Paciente $paciente): bool
    {
        if (! $user->isActivo()) {
            return false;
        }

        if ($user->esDoctor()) {
            return true;
        }

        return $paciente->perteneceA($user);
    }

    /**
     * Un doctor solo puede subir, editar o eliminar archivos de sus propias consultas mientras están en curso.
     */
    public function manageForConsulta(User $user, Consulta $consulta): bool
    {
        return $user->esDoctor()
            && (int) $consulta->reserva?->id_doctor === (int) $user->doctor?->id_doctor
            && $consulta->estaEnCurso();
    }
}
