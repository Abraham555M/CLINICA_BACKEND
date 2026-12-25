<?php

namespace App\Http\Resources;

use App\Models\Consulta;
use App\Models\Reserva;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConsultaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_consulta' => $this->id_consulta,
            'id_reserva' => $this->id_reserva,
            'fch_consulta' => $this->fch_consulta?->format('Y-m-d'),
            'mot_consulta' => $this->mot_consulta,
            'dig_consulta' => $this->dig_consulta,
            'tra_consulta' => $this->tra_consulta,
            'obs_consulta' => $this->obs_consulta,
            'est_consulta' => (int) $this->est_consulta,
            'nom_estado_consulta' => Consulta::getNombreEstado((int) $this->est_consulta),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'reserva' => $this->whenLoaded('reserva', function () {
                if (! $this->reserva) {
                    return null;
                }

                return [
                    'id_reserva' => $this->reserva->id_reserva,
                    'fch_reserva' => $this->reserva->fch_reserva?->format('Y-m-d'),
                    'hor_reserva' => $this->reserva->hor_reserva,
                    'est_reserva' => $this->reserva->est_reserva,
                    'nom_estado_reserva' => Reserva::getNombreEstado($this->reserva->est_reserva),
                    'paciente' => $this->reserva->relationLoaded('paciente') && $this->reserva->paciente ? [
                        'id_paciente' => $this->reserva->paciente->id_paciente,
                        'nom_paciente' => $this->reserva->paciente->usuario?->nom_usuario,
                        'ape_paciente' => $this->reserva->paciente->usuario?->ape_usuario,
                        'doc_paciente' => $this->reserva->paciente->usuario?->doc_usuario,
                        'tel_paciente' => $this->reserva->paciente->tel_paciente,
                    ] : null,
                    'doctor' => $this->reserva->relationLoaded('doctor') && $this->reserva->doctor ? [
                        'id_doctor' => $this->reserva->doctor->id_doctor,
                        'nom_doctor' => $this->reserva->doctor->usuario?->nom_usuario,
                        'ape_doctor' => $this->reserva->doctor->usuario?->ape_usuario,
                        'cop_num_doctor' => $this->reserva->doctor->cop_num_doctor,
                    ] : null,
                    'servicio' => $this->reserva->relationLoaded('servicio') && $this->reserva->servicio ? [
                        'id_servicio' => $this->reserva->servicio->id_servicio,
                        'nom_servicio' => $this->reserva->servicio->nom_servicio,
                        'prc_servicio' => $this->reserva->servicio->prc_servicio,
                        'dur_min_servicio' => $this->reserva->servicio->dur_min_servicio,
                    ] : null,
                ];
            }),
            'resumen' => $this->when(
                isset($this->procedimiento_consultas_count)
                || isset($this->archivos_count)
                || isset($this->odontograma_registros_count)
                || isset($this->antecedentes_medico_count)
                || isset($this->receta_exists),
                fn () => [
                    'total_procedimientos' => (int) ($this->procedimiento_consultas_count ?? 0),
                    'total_archivos' => (int) ($this->archivos_count ?? 0),
                    'total_odontograma' => (int) ($this->odontograma_registros_count ?? 0),
                    'total_antecedentes' => (int) ($this->antecedentes_medico_count ?? 0),
                    'tiene_receta' => (bool) ($this->receta_exists ?? false),
                ]
            ),
            'antecedentes_medicos' => $this->whenLoaded('antecedentesMedico', fn () => AntecedenteResource::collection($this->antecedentesMedico)),
            'procedimientos' => $this->whenLoaded('procedimientoConsultas', function () {
                return $this->procedimientoConsultas
                    ->filter(fn ($proc) => (int) $proc->est_procedimiento !== \App\Models\ProcedimientoConsulta::ESTADO_ANULADO)
                    ->values()
                    ->map(fn ($proc) => [
                        'id_procedimiento' => $proc->id_procedimiento,
                        'id_servicio' => $proc->id_servicio,
                        'nom_servicio' => $proc->servicio?->nom_servicio,
                        'id_pieza_dental' => $proc->id_pieza_dental,
                        'num_pieza_dental' => $proc->piezaDental?->num_pieza_dental,
                        'nom_pieza_dental' => $proc->piezaDental?->nom_pieza_dental,
                        'prc_apl_procedimiento' => (float) $proc->prc_apl_procedimiento,
                        'obs_procedimiento' => $proc->obs_procedimiento,
                        'est_procedimiento' => (int) $proc->est_procedimiento,
                        'nom_estado_procedimiento' => \App\Models\ProcedimientoConsulta::getNombreEstado((int) $proc->est_procedimiento),
                    ]);
            }),
            'odontograma' => $this->whenLoaded('odontogramaRegistros', function () {
                return $this->odontogramaRegistros
                    ->filter(fn ($reg) => (int) ($reg->est_registro_odontograma ?? 1) !== \App\Models\OdontrogramaRegistro::ESTADO_ANULADO)
                    ->values()
                    ->map(fn ($reg) => [
                        'id_odontograma_registro' => $reg->id_odontograma_registro,
                        'fch_registro_odontograma' => $reg->fch_registro_odontograma?->format('Y-m-d H:i:s') ?? (string) $reg->fch_registro_odontograma,
                        'obs_registro_odontograma' => $reg->obs_registro_odontograma,
                        'cara_dental' => $reg->cara_dental,
                        'id_pieza_dental' => $reg->id_pieza_dental,
                        'num_pieza_dental' => $reg->piezaDental?->num_pieza_dental,
                        'nom_pieza_dental' => $reg->piezaDental?->nom_pieza_dental,
                        'id_condicion_dental' => $reg->id_condicion_dental,
                        'nom_condicion_dental' => $reg->condicionDental?->nom_condicion_dental,
                        'cod_col_condicion_dental' => $reg->condicionDental?->cod_col_condicion_dental,
                    ]);
            }),
            'receta' => $this->whenLoaded('receta', function () {
                if (! $this->receta) {
                    return null;
                }

                return [
                    'id_receta' => $this->receta->id_receta,
                    'fch_receta' => $this->receta->fch_receta?->format('Y-m-d'),
                    'ind_receta' => $this->receta->ind_receta,
                    'est_receta' => (bool) $this->receta->est_receta,
                    'detalles' => $this->receta->relationLoaded('recetaDetalles')
                        ? $this->receta->recetaDetalles->map(fn ($det) => [
                            'id_receta_detalle' => $det->id_receta_detalle,
                            'id_medicamento' => $det->id_medicamento,
                            'nom_medicamento' => $det->medicamento?->nom_medicamento,
                            'dos_med_receta_detalle' => $det->dos_med_receta_detalle,
                            'fre_med_receta_detalle' => $det->fre_med_receta_detalle,
                            'dur_med_receta_detalle' => $det->dur_med_receta_detalle,
                        ])
                        : [],
                ];
            }),
            'archivos' => $this->whenLoaded('archivos', function () {
                return $this->archivos->map(fn ($arch) => [
                    'id_archivo_clinico' => $arch->id_archivo_clinico,
                    'nom_archivo' => $arch->nom_archivo,
                    'tip_archivo' => $arch->tip_archivo instanceof \BackedEnum ? $arch->tip_archivo->value : $arch->tip_archivo,
                    'fch_crg_archivo' => $arch->fch_crg_archivo?->format('Y-m-d'),
                ]);
            }),
        ];
    }
}
