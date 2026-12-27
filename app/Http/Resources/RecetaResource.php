<?php

namespace App\Http\Resources;

use App\Models\Receta;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RecetaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_receta' => $this->id_receta,
            'id_consulta' => $this->id_consulta,
            'fch_receta' => $this->fch_receta?->format('Y-m-d'),
            'ind_receta' => $this->ind_receta,
            'est_receta' => (int) $this->est_receta,
            'nom_estado_receta' => Receta::getNombreEstado((int) $this->est_receta),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'detalles' => $this->whenLoaded('recetaDetalles', function () {
                return $this->recetaDetalles->map(fn ($det) => [
                    'id_receta_detalle' => $det->id_receta_detalle,
                    'id_medicamento' => $det->id_medicamento,
                    'dos_med_receta_detalle' => $det->dos_med_receta_detalle,
                    'fre_med_receta_detalle' => $det->fre_med_receta_detalle,
                    'dur_med_receta_detalle' => $det->dur_med_receta_detalle,
                    'medicamento' => $det->relationLoaded('medicamento') && $det->medicamento ? [
                        'id_medicamento' => $det->medicamento->id_medicamento,
                        'nom_medicamento' => $det->medicamento->nom_medicamento,
                        'con_medicamento' => $det->medicamento->con_medicamento,
                        'presentacion' => $det->medicamento->relationLoaded('presentacion')
                            ? $det->medicamento->presentacion?->nom_presentacion
                            : null,
                        'unidad_medida' => $det->medicamento->relationLoaded('unidad_medida')
                            ? $det->medicamento->unidad_medida?->abr_unidad_medida
                            : null,
                    ] : null,
                ]);
            }),
            'consulta' => $this->whenLoaded('consulta', function () {
                if (! $this->consulta) {
                    return null;
                }

                return [
                    'id_consulta' => $this->consulta->id_consulta,
                    'fch_consulta' => $this->consulta->fch_consulta?->format('Y-m-d'),
                    'mot_consulta' => $this->consulta->mot_consulta,
                    'dig_consulta' => $this->consulta->dig_consulta,
                    'paciente' => $this->consulta->relationLoaded('reserva') && $this->consulta->reserva?->relationLoaded('paciente') && $this->consulta->reserva->paciente
                        ? [
                            'id_paciente' => $this->consulta->reserva->paciente->id_paciente,
                            'nom_paciente' => $this->consulta->reserva->paciente->usuario?->nom_usuario,
                            'ape_paciente' => $this->consulta->reserva->paciente->usuario?->ape_usuario,
                            'doc_paciente' => $this->consulta->reserva->paciente->usuario?->doc_usuario,
                        ]
                        : null,
                    'doctor' => $this->consulta->relationLoaded('reserva') && $this->consulta->reserva?->relationLoaded('doctor') && $this->consulta->reserva->doctor
                        ? [
                            'id_doctor' => $this->consulta->reserva->doctor->id_doctor,
                            'nom_doctor' => $this->consulta->reserva->doctor->usuario?->nom_usuario,
                            'ape_doctor' => $this->consulta->reserva->doctor->usuario?->ape_usuario,
                            'cop_num_doctor' => $this->consulta->reserva->doctor->cop_num_doctor,
                        ]
                        : null,
                ];
            }),
        ];
    }
}
