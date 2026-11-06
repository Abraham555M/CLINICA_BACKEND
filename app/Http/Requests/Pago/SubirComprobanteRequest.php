<?php

namespace App\Http\Requests\Pago;

use Illuminate\Foundation\Http\FormRequest;

class SubirComprobanteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActivo() ?? false;
    }

    public function rules(): array
    {
        return [
            'comprobante' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'id_retencion' => ['required_without:id_pago', 'prohibits:id_pago', 'uuid'],
            'id_pago' => ['required_without:id_retencion', 'prohibits:id_retencion', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'comprobante.required' => 'El archivo de comprobante es obligatorio.',
            'comprobante.file' => 'El comprobante debe ser un archivo válido.',
            'comprobante.mimes' => 'El comprobante debe tener formato JPG, JPEG, PNG o PDF.',
            'comprobante.max' => 'El archivo del comprobante no debe superar los 5 MB.',
            'id_retencion.required_without' => 'Debe enviar el ID de retención o el ID de pago.',
            'id_retencion.prohibits' => 'No puede enviar id_retencion e id_pago al mismo tiempo.',
            'id_retencion.uuid' => 'El ID de retención debe ser un UUID válido.',
            'id_pago.required_without' => 'Debe enviar el ID de retención o el ID de pago.',
            'id_pago.prohibits' => 'No puede enviar id_pago e id_retencion al mismo tiempo.',
            'id_pago.integer' => 'El ID de pago debe ser un número entero.',
            'id_pago.min' => 'El ID de pago debe ser mayor a 0.',
        ];
    }
}
