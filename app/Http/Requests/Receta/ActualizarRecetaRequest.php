<?php

namespace App\Http\Requests\Receta;

use Illuminate\Foundation\Http\FormRequest;

class ActualizarRecetaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'fch_receta' => ['sometimes', 'date'],
            'ind_receta' => ['sometimes', 'required', 'string', 'max:2000'],
            'detalles' => ['sometimes', 'required', 'array', 'min:1', 'max:20'],
            'detalles.*.id_medicamento' => ['required_with:detalles', 'integer', 'exists:medicamento,id_medicamento'],
            'detalles.*.dos_med_receta_detalle' => ['required_with:detalles', 'string', 'max:180'],
            'detalles.*.fre_med_receta_detalle' => ['required_with:detalles', 'string', 'max:180'],
            'detalles.*.dur_med_receta_detalle' => ['required_with:detalles', 'string', 'max:180'],
        ];
    }

    public function messages(): array
    {
        return [
            'ind_receta.required' => 'Las indicaciones generales no pueden quedar vacías.',
            'detalles.min' => 'La receta debe incluir al menos un medicamento.',
            'detalles.*.id_medicamento.exists' => 'Uno de los medicamentos seleccionados no existe.',
        ];
    }
}
