<?php

namespace App\Http\Requests\Pago;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListarPagosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'fecha_desde' => ['nullable', 'date_format:Y-m-d'],
            'fecha_hasta' => ['nullable', 'date_format:Y-m-d', ...($this->filled('fecha_desde') ? ['after_or_equal:fecha_desde'] : [])],
            'est_pago' => ['nullable', 'integer', 'between:1,4'],
            'met_pago' => ['nullable', Rule::in(['YAPE', 'PLIN', 'TRANSFERENCIA', 'SALDO_FAVOR', 'TARJETA', 'EFECTIVO'])],
            'id_reserva' => ['nullable', 'integer', 'exists:reserva,id_reserva'],
            'id_paciente' => ['nullable', 'integer', 'exists:paciente,id_paciente'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
