<?php

namespace App\Policies;

use App\Models\Pago;
use App\Models\User;

class PagoPolicy
{
    /**
     * El Administrador tiene acceso total a cualquier acción en pagos.
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->esAdmin()) {
            return true;
        }

        return null;
    }

    /**
     * Determina si el usuario puede ver el pago y su comprobante/recibo.
     */
    public function view(User $user, Pago $pago): bool
    {
        if ($user->esPersonalAdministrativo()) {
            return true;
        }

        if ($pago->reserva) {
            return $pago->reserva->puedeSerVistaPor($user);
        }

        return false;
    }

    /**
     * Determina si el usuario puede aprobar, rechazar o gestionar pagos.
     */
    public function manage(User $user, ?Pago $pago = null): bool
    {
        return $user->esPersonalAdministrativo();
    }

    /**
     * Determina si el usuario puede actualizar o subsanar el comprobante.
     */
    public function updateComprobante(User $user, Pago $pago): bool
    {
        if ($user->esPersonalAdministrativo()) {
            return true;
        }

        return $pago->reserva?->paciente?->perteneceA($user) ?? false;
    }
}
