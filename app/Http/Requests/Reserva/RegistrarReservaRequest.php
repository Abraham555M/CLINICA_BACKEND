<?php

namespace App\Http\Requests\Reserva;

use App\Models\Reserva;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RegistrarReservaRequest extends IniciarReservaRequest
{
    public function rules(): array
    {
        return [
            'id_retencion' => ['required', 'uuid'],
            'fch_reserva' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'hor_reserva' => ['required', 'date_format:H:i'],
            'id_paciente' => ['required', 'integer', 'exists:paciente,id_paciente'],
            'id_doctor' => ['required', 'integer', Rule::exists('doctor', 'id_doctor')->whereNull('deleted_at')],
            'id_servicio' => ['required', 'integer', Rule::exists('servicio', 'id_servicio')->where('est_servicio', 1)->whereNull('deleted_at')],
            'mnt_pago' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999.99'],
            'met_pago' => ['required', Rule::in(['YAPE', 'PLIN', 'TRANSFERENCIA', 'SALDO_FAVOR', 'TARJETA', 'EFECTIVO'])],
            'url_com_pago' => ['required_if:met_pago,YAPE,PLIN,TRANSFERENCIA', 'nullable', 'string', 'max:255'],
            'num_ope_pago' => ['required_if:met_pago,YAPE,PLIN,TRANSFERENCIA', 'nullable', 'string', 'max:100'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            try {
                Reserva::validarDisponibilidad($this->only([
                    'fch_reserva', 'hor_reserva', 'id_paciente', 'id_doctor', 'id_servicio',
                ]), null, false, $this->input('id_retencion'));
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
        return array_merge(parent::messages(), [
            'id_paciente.required' => 'Debe indicar el paciente de la reserva porque el usuario autenticado no tiene un perfil de paciente.',
            'id_retencion.required' => 'El identificador de retención temporal es obligatorio.',
            'id_retencion.uuid' => 'El identificador de retención debe ser un UUID válido.',
            'mnt_pago.required' => 'El monto del pago es obligatorio.',
            'mnt_pago.numeric' => 'El monto del pago debe ser un valor numérico.',
            'mnt_pago.decimal' => 'El monto del pago debe tener hasta 2 decimales.',
            'mnt_pago.gt' => 'El monto del pago debe ser mayor a 0.',
            'mnt_pago.max' => 'El monto del pago excede el límite permitido.',
            'met_pago.required' => 'El método de pago es obligatorio.',
            'met_pago.in' => 'El método de pago seleccionado no es válido.',
            'url_com_pago.required_if' => 'El comprobante de pago es obligatorio para pagos por Yape, Plin o Transferencia.',
            'url_com_pago.string' => 'La ruta del comprobante debe ser una cadena de texto.',
            'url_com_pago.max' => 'La ruta del comprobante no puede exceder los 255 caracteres.',
            'num_ope_pago.required_if' => 'El número de operación es obligatorio para pagos por Yape, Plin o Transferencia.',
            'num_ope_pago.string' => 'El número de operación debe ser una cadena de texto.',
            'num_ope_pago.max' => 'El número de operación no puede exceder los 100 caracteres.',
        ]);
    }
}
