<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReservaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_reserva' => $this->id_reserva,
            'fch_reserva' => is_object($this->fch_reserva) ? $this->fch_reserva->format('Y-m-d') : $this->fch_reserva,
            'hor_reserva' => $this->hor_reserva,
            'est_reserva' => $this->est_reserva,
            'nom_estado_reserva' => \App\Models\Reserva::getNombreEstado($this->est_reserva),
            'fch_lim_reserva' => $this->resource->limitePago()->toIso8601String(),
            'fch_lim_reserva_formato' => $this->resource->limitePago()->format('Y-m-d H:i:s'),
            'fch_con_reserva' => $this->fch_con_reserva,
            'fch_can_reserva' => $this->fch_can_reserva,
            'mtv_can_reserva' => $this->mtv_can_reserva,
            'cnl_por_reserva' => $this->cnl_por_reserva,
            'paciente' => $this->whenLoaded('paciente', function () {
                if (! $this->paciente) {
                    return null;
                }

                return [
                    'id_paciente' => $this->paciente->id_paciente,
                    'nom_paciente' => $this->paciente->usuario?->nom_usuario,
                    'ape_paciente' => $this->paciente->usuario?->ape_usuario,
                    'doc_paciente' => $this->paciente->usuario?->doc_usuario,
                    'tel_paciente' => $this->paciente->tel_paciente,
                ];
            }),
            'doctor' => $this->whenLoaded('doctor', function () {
                if (! $this->doctor) {
                    return null;
                }

                return [
                    'id_doctor' => $this->doctor->id_doctor,
                    'nom_doctor' => $this->doctor->usuario?->nom_usuario,
                    'ape_doctor' => $this->doctor->usuario?->ape_usuario,
                    'cop_num_doctor' => $this->doctor->cop_num_doctor,
                ];
            }),
            'servicio' => $this->whenLoaded('servicio', function () {
                if (! $this->servicio) {
                    return null;
                }

                return [
                    'id_servicio' => $this->servicio->id_servicio,
                    'nom_servicio' => $this->servicio->nom_servicio,
                    'prc_servicio' => $this->servicio->prc_servicio,
                    'dur_min_servicio' => $this->servicio->dur_min_servicio,
                ];
            }),
            'pago' => $this->whenLoaded('pago', function () {
                if (! $this->pago) {
                    return null;
                }

                return [
                    'id_pago' => $this->pago->id_pago,
                    'mnt_pago' => $this->pago->mnt_pago,
                    'met_pago' => $this->pago->met_pago,
                    'num_ope_pago' => $this->pago->num_ope_pago,
                    'est_pago' => $this->pago->est_pago,
                    'nom_estado_pago' => \App\Models\Pago::getNombreEstado($this->pago->est_pago),
                    'obs_rev_pago' => $this->pago->obs_rev_pago,
                ];
            }),
        ];
    }
}
