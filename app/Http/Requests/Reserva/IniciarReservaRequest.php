<?php

namespace App\Http\Requests\Reserva;

use App\Models\Paciente;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IniciarReservaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $usuario = $this->user();
        if (! $usuario || ! $usuario->isActivo()) {
            return false;
        }
        if ($usuario->esPersonalAdministrativo()) {
            return true;
        }
        if ((int) $usuario->id_rol !== 4) {
            return false;
        }
        // Los valores inválidos se dejan a las reglas de validación.
        $idPaciente = filter_var($this->input('id_paciente'), FILTER_VALIDATE_INT);

        return ! $idPaciente || (Paciente::find($idPaciente)?->perteneceA($usuario) ?? false);
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('id_paciente')) {
            $this->merge(['id_paciente' => $this->user()?->paciente?->id_paciente]);
        }
    }

    public function rules(): array
    {
        return [
            'fch_reserva' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'hor_reserva' => ['required', 'date_format:H:i'],
            'id_paciente' => ['required', 'integer', 'exists:paciente,id_paciente'],
            'id_doctor' => ['required', 'integer', Rule::exists('doctor', 'id_doctor')->whereNull('deleted_at')],
            'id_servicio' => ['required', 'integer', Rule::exists('servicio', 'id_servicio')->whereNull('deleted_at')],
        ];
    }

    public function messages(): array
    {
        return [
            'fch_reserva.required' => 'La fecha de la reserva es obligatoria.',
            'fch_reserva.date_format' => 'La fecha debe tener el formato YYYY-MM-DD.',
            'fch_reserva.after_or_equal' => 'La fecha de la reserva debe ser hoy o una fecha futura.',
            'hor_reserva.required' => 'La hora de la reserva es obligatoria.',
            'hor_reserva.date_format' => 'La hora debe tener el formato HH:mm.',
            'id_paciente.required' => 'Debe indicar el paciente de la reserva.',
            'id_paciente.integer' => 'El paciente debe ser un valor numérico.',
            'id_paciente.exists' => 'El paciente seleccionado no existe.',
            'id_doctor.required' => 'El doctor es obligatorio.',
            'id_doctor.integer' => 'El doctor debe ser un valor numérico.',
            'id_doctor.exists' => 'El doctor seleccionado no existe o no se encuentra activo.',
            'id_servicio.required' => 'El servicio es obligatorio.',
            'id_servicio.integer' => 'El servicio debe ser un valor numérico.',
            'id_servicio.exists' => 'El servicio seleccionado no existe o no se encuentra activo.',
        ];
    }
}
