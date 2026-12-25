<?php

namespace App\Http\Requests\Consulta;

use Illuminate\Foundation\Http\FormRequest;

class ActualizarConsultaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'fch_consulta' => ['sometimes', 'date'],
            'mot_consulta' => ['sometimes', 'required', 'string', 'max:2000'],
            'dig_consulta' => ['sometimes', 'nullable', 'string', 'max:4000'],
            'tra_consulta' => ['sometimes', 'nullable', 'string', 'max:4000'],
            'obs_consulta' => ['sometimes', 'nullable', 'string', 'max:4000'],
        ];
    }

    public function messages(): array
    {
        return [
            'mot_consulta.required' => 'El motivo de la consulta no puede quedar vacío.',
        ];
    }
}
