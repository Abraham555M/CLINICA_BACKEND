<?php

namespace App\Http\Requests\Consulta;

use App\Models\Consulta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListarConsultasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'fecha_desde' => ['nullable', 'date'],
            'fecha_hasta' => ['nullable', 'date', 'after_or_equal:fecha_desde'],
            'id_paciente' => ['nullable', 'integer', 'exists:paciente,id_paciente'],
            'id_doctor' => ['nullable', 'integer', 'exists:doctor,id_doctor'],
            'id_reserva' => ['nullable', 'integer', 'exists:reserva,id_reserva'],
            'est_consulta' => ['nullable', 'integer', Rule::in([
                Consulta::ESTADO_ANULADA,
                Consulta::ESTADO_EN_CURSO,
                Consulta::ESTADO_FINALIZADA,
            ])],
            'incluir_anuladas' => ['nullable', 'boolean'],
            'buscar' => ['nullable', 'string', 'max:120'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'fecha_hasta.after_or_equal' => 'La fecha final debe ser igual o posterior a la fecha inicial.',
            'id_paciente.exists' => 'El paciente especificado no existe.',
            'id_doctor.exists' => 'El doctor especificado no existe.',
            'id_reserva.exists' => 'La reserva especificada no existe.',
            'est_consulta.in' => 'El estado de consulta no es válido.',
            'per_page.max' => 'No se pueden solicitar más de 100 registros por página.',
        ];
    }
}
