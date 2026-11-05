<?php

namespace App\Http\Requests\Reserva;

use App\Models\Reserva;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class CancelarReservaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mtv_can_reserva' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }    

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $reserva = Reserva::findOrFail($this->route('id_reserva'));

            try {
                $reserva->validarModificacion($this->user());
            } catch (ValidationException $exception) {
                foreach ($exception->errors() as $campo => $mensajes) {
                    foreach ($mensajes as $mensaje) {
                        $validator->errors()->add($campo, $mensaje);
                    }
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'mtv_can_reserva.required' => 'El motivo de cancelación es obligatorio.',
            'mtv_can_reserva.string' => 'El motivo de cancelación debe ser texto.',
            'mtv_can_reserva.min' => 'El motivo de cancelación debe tener al menos 5 caracteres.',
            'mtv_can_reserva.max' => 'El motivo de cancelación no puede exceder los 255 caracteres.',
        ];
    }
}