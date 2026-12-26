<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $roles = $this->getRoleNames();
        if ($roles->isEmpty() && $this->relationLoaded('rol') && $this->rol) {
            $roles = collect([$this->rol->nom_rol]);
        }

        return [
            'id_usuario'  => $this->id_usuario,
            'nom_usuario' => $this->nom_usuario,
            'ape_usuario' => $this->ape_usuario,
            'ema_usuario' => $this->ema_usuario,
            'doc_usuario' => $this->doc_usuario,
            'est_usuario' => $this->est_usuario,
            'rol'         => $this->whenLoaded('rol', function () {
                return [
                    'id_rol'  => $this->rol->id_rol,
                    'nom_rol' => $this->rol->nom_rol,
                ];
            }),
            'genero'      => $this->whenLoaded('genero', function () {
                return $this->genero ? [
                    'id_genero'  => $this->genero->id_genero,
                    'nom_genero' => $this->genero->nom_genero,
                ] : null;
            }),
            'roles'       => $roles->values(),
            'permisos'    => $this->getListaPermisos(),
            'id_doctor'   => $this->doctor?->id_doctor,
            'id_paciente' => $this->paciente?->id_paciente,
            'doctor'      => $this->whenLoaded('doctor', function () {
                return $this->doctor ? [
                    'id_doctor'      => $this->doctor->id_doctor,
                    'cop_num_doctor' => $this->doctor->cop_num_doctor,
                    'bio_doctor'     => $this->doctor->bio_doctor,
                    'img_doctor'     => $this->doctor->img_doctor,
                ] : null;
            }),
            'paciente'    => $this->whenLoaded('paciente', function () {
                return $this->paciente ? [
                    'id_paciente'      => $this->paciente->id_paciente,
                    'tel_paciente'     => $this->paciente->tel_paciente,
                    'fch_nac_paciente' => $this->paciente->fch_nac_paciente?->format('Y-m-d'),
                    'sld_fav_paciente' => $this->paciente->sld_fav_paciente,
                ] : null;
            }),
            'created_at'  => $this->created_at?->toISOString(),
        ];
    }
}
