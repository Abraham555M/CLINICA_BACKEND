<?php

namespace App\Http\Requests\Pago;

use Illuminate\Foundation\Http\FormRequest;

class ResumenCajaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->esPersonalAdministrativo() ?? false;
    }

    public function rules(): array
    {
        return [
            'fecha' => ['nullable', 'date_format:Y-m-d'],
            'fecha_hasta' => ['nullable', 'date_format:Y-m-d', ...($this->filled('fecha') ? ['after_or_equal:fecha'] : [])],
            'id_usuario_revisor' => ['nullable', 'integer', 'exists:usuario,id_usuario'],
        ];
    }

    public function messages(): array
    {
        return [
            'fecha.date_format' => 'La fecha debe tener el formato YYYY-MM-DD.',
            'fecha_hasta.date_format' => 'La fecha final debe tener el formato YYYY-MM-DD.',
            'fecha_hasta.after_or_equal' => 'La fecha final debe ser igual o posterior a la fecha inicial.',
            'id_usuario_revisor.exists' => 'El cajero o revisor especificado no existe.',
        ];
    }
}
