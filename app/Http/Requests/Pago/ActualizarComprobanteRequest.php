<?php

namespace App\Http\Requests\Pago;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarComprobanteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'met_pago' => ['required', Rule::in(['YAPE', 'PLIN', 'TRANSFERENCIA'])],
            'url_com_pago' => ['required', 'string', 'max:255'],
            'num_ope_pago' => ['required', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'met_pago.required' => 'El método de pago es obligatorio.',
            'met_pago.in' => 'El método de pago para subsanación debe ser YAPE, PLIN o TRANSFERENCIA.',
            'url_com_pago.required' => 'La ruta del comprobante corregido es obligatoria.',
            'url_com_pago.string' => 'La ruta del comprobante debe ser texto.',
            'url_com_pago.max' => 'La ruta del comprobante no puede exceder los 255 caracteres.',
            'num_ope_pago.required' => 'El número de operación es obligatorio.',
            'num_ope_pago.string' => 'El número de operación debe ser texto.',
            'num_ope_pago.max' => 'El número de operación no puede exceder los 100 caracteres.',
        ];
    }
}
