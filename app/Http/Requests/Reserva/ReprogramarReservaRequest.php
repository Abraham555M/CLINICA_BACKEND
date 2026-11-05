<?php

namespace App\Http\Requests\Reserva;

use App\Models\Reserva;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReprogramarReservaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'fch_reserva' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'hor_reserva' => ['required', 'date_format:H:i'],
            'id_doctor' => ['nullable', 'integer', Rule::exists('doctor', 'id_doctor')->whereNull('deleted_at')],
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
                Reserva::validarDisponibilidad([
                    'fch_reserva' => $this->fch_reserva,
                    'hor_reserva' => $this->hor_reserva,
                    'id_doctor' => $this->id_doctor ?? $reserva->id_doctor,
                    'id_paciente' => $reserva->id_paciente,
                    'id_servicio' => $reserva->id_servicio,
                ], $reserva->id_reserva);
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
            'fch_reserva.required' => 'La fecha de la reserva es obligatoria.',
            'fch_reserva.date_format' => 'La fecha debe tener el formato YYYY-MM-DD (ejemplo: 2026-11-10).',
            'fch_reserva.after_or_equal' => 'La fecha de la reserva debe ser hoy o una fecha futura.',
            'hor_reserva.required' => 'La hora de la reserva es obligatoria.',
            'hor_reserva.date_format' => 'La hora debe tener el formato HH:mm (ejemplo: 10:30).',
            'id_doctor.integer' => 'El doctor debe ser un valor numérico.',
            'id_doctor.exists' => 'El doctor seleccionado no existe o no se encuentra activo.',
        ];
    }
}