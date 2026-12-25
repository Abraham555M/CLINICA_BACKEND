<?php

namespace App\Http\Requests\Consulta;

use Illuminate\Foundation\Http\FormRequest;

class AnularConsultaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'motivo_anulacion' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'motivo_anulacion.required' => 'Debe indicar un motivo para anular la consulta.',
            'motivo_anulacion.min' => 'El motivo de anulación debe tener al menos 5 caracteres.',
        ];
    }
}
