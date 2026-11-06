<?php

namespace App\Http\Requests\Pago;

use Illuminate\Foundation\Http\FormRequest;

class RechazarPagoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->esPersonalAdministrativo() ?? false;
    }

    protected function failedAuthorization()
    {
        abort(403, 'No tiene permiso para revisar pagos. Esta acción es exclusiva para personal administrativo (Administrador o Recepcionista).');
    }

    public function rules(): array
    {
        return [
            'obs_rev_pago' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'obs_rev_pago.required' => 'El motivo del rechazo es obligatorio.',
            'obs_rev_pago.min' => 'La observación debe tener al menos 5 caracteres.',
            'obs_rev_pago.max' => 'La observación no puede exceder los 255 caracteres.',
        ];
    }
}
