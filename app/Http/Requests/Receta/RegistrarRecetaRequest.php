<?php

namespace App\Http\Requests\Receta;

use Illuminate\Foundation\Http\FormRequest;

class RegistrarRecetaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_consulta' => ['required', 'integer', 'exists:consulta,id_consulta'],
            'fch_receta' => ['nullable', 'date'],
            'ind_receta' => ['required', 'string', 'max:2000'],
            'detalles' => ['required', 'array', 'min:1', 'max:20'],
            'detalles.*.id_medicamento' => ['required', 'integer', 'exists:medicamento,id_medicamento'],
            'detalles.*.dos_med_receta_detalle' => ['required', 'string', 'max:180'],
            'detalles.*.fre_med_receta_detalle' => ['required', 'string', 'max:180'],
            'detalles.*.dur_med_receta_detalle' => ['required', 'string', 'max:180'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_consulta.required' => 'La consulta asociada es obligatoria.',
            'id_consulta.exists' => 'La consulta seleccionada no existe.',
            'ind_receta.required' => 'Las indicaciones generales de la receta son obligatorias.',
            'detalles.required' => 'Debe prescribir al menos un medicamento en la receta.',
            'detalles.min' => 'Debe prescribir al menos un medicamento en la receta.',
            'detalles.*.id_medicamento.required' => 'Cada ítem debe especificar un medicamento.',
            'detalles.*.id_medicamento.exists' => 'Uno de los medicamentos seleccionados no existe.',
            'detalles.*.dos_med_receta_detalle.required' => 'La dosis es obligatoria para cada medicamento.',
            'detalles.*.fre_med_receta_detalle.required' => 'La frecuencia es obligatoria para cada medicamento.',
            'detalles.*.dur_med_receta_detalle.required' => 'La duración es obligatoria para cada medicamento.',
        ];
    }
}
