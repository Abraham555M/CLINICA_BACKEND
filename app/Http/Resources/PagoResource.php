<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PagoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_pago' => $this->id_pago,
            'id_reserva' => $this->id_reserva,
            'mnt_pago' => $this->mnt_pago,
            'mnt_esperado_pago' => $this->mnt_esperado_pago,
            'met_pago' => $this->met_pago,
            'url_com_pago' => $this->url_com_pago,
            'num_ope_pago' => $this->num_ope_pago,
            'pas_pago' => $this->pas_pago,
            'id_txn_pago' => $this->id_txn_pago,
            'est_pago' => $this->est_pago,
            'fch_rev_pago' => $this->fch_rev_pago,
            'obs_rev_pago' => $this->obs_rev_pago,
            'id_usuario_revisor' => $this->id_usuario_revisor,           
            'reserva' => $this->whenLoaded('reserva', fn () => new ReservaResource($this->reserva)),
            'usuario_revisor' => $this->whenLoaded('usuarioRevisor', function () {
                if (! $this->usuarioRevisor) {
                    return null;
                }

                return [
                    'id_usuario' => $this->usuarioRevisor->id_usuario,
                    'nom_usuario' => $this->usuarioRevisor->nom_usuario,
                    'ape_usuario' => $this->usuarioRevisor->ape_usuario,
                ];
            }),
        ];
    }
}
