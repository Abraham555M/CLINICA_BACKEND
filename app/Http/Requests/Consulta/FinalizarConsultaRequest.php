<?php

namespace App\Http\Requests\Consulta;

use Illuminate\Foundation\Http\FormRequest;

class FinalizarConsultaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mot_consulta' => ['sometimes', 'required', 'string', 'max:2000'],
            'dig_consulta' => ['sometimes', 'nullable', 'string', 'max:4000'],
            'tra_consulta' => ['sometimes', 'nullable', 'string', 'max:4000'],
            'obs_consulta' => ['sometimes', 'nullable', 'string', 'max:4000'],
        ];
    }
}
