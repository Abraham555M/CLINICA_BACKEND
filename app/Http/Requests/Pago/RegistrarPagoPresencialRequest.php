<?php

namespace App\Http\Requests\Pago;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegistrarPagoPresencialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->esPersonalAdministrativo() ?? false;
    }

    public function rules(): array
    {
        return [
            'id_reserva' => ['required', 'integer', 'exists:reserva,id_reserva'],
            'met_pago' => ['required', Rule::in(['EFECTIVO', 'TARJETA', 'YAPE', 'PLIN', 'TRANSFERENCIA'])],
            'mnt_pago' => ['required', 'numeric', 'min:0.01'],
            'num_ope_pago' => ['nullable', 'string', 'max:100'],
            'obs_rev_pago' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_reserva.required' => 'La reserva es obligatoria.',
            'id_reserva.exists' => 'La reserva seleccionada no existe.',
            'met_pago.required' => 'El método de pago es obligatorio.',
            'met_pago.in' => 'El método de pago presencial no es válido.',
            'mnt_pago.required' => 'El monto del pago es obligatorio.',
            'mnt_pago.numeric' => 'El monto debe ser un valor numérico.',
            'mnt_pago.min' => 'El monto debe ser mayor a 0.',
            'num_ope_pago.max' => 'El número de operación no puede exceder los 100 caracteres.',
            'obs_rev_pago.max' => 'La observación no puede exceder los 255 caracteres.',
        ];
    }
}
