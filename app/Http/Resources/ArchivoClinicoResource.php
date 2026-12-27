<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ArchivoClinicoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_archivo_clinico' => $this->id_archivo_clinico,
            'id_consulta' => $this->id_consulta,
            'nom_archivo' => $this->nom_archivo,
            'tip_archivo' => $this->tip_archivo instanceof \BackedEnum ? $this->tip_archivo->value : $this->tip_archivo,
            'des_archivo' => $this->des_archivo,
            'tam_archivo' => $this->tam_archivo,
            'mime_archivo' => $this->mime_archivo,
            'fch_crg_archivo' => $this->fch_crg_archivo?->format('Y-m-d'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'consulta' => $this->whenLoaded('consulta', function () {
                if (! $this->consulta) {
                    return null;
                }

                return [
                    'id_consulta' => $this->consulta->id_consulta,
                    'fch_consulta' => $this->consulta->fch_consulta?->format('Y-m-d'),
                    'mot_consulta' => $this->consulta->mot_consulta,
                    'doctor' => $this->consulta->relationLoaded('reserva') && $this->consulta->reserva?->relationLoaded('doctor') && $this->consulta->reserva->doctor
                        ? [
                            'id_doctor' => $this->consulta->reserva->doctor->id_doctor,
                            'nom_doctor' => $this->consulta->reserva->doctor->usuario?->nom_usuario,
                            'ape_doctor' => $this->consulta->reserva->doctor->usuario?->ape_usuario,
                        ]
                        : null,
                ];
            }),
        ];
    }
}
