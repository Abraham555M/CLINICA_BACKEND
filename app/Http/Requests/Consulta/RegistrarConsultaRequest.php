<?php

namespace App\Http\Requests\Consulta;

use Illuminate\Foundation\Http\FormRequest;

class RegistrarConsultaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_reserva' => ['required', 'integer', 'exists:reserva,id_reserva'],
            'fch_consulta' => ['nullable', 'date'],
            'mot_consulta' => ['required', 'string', 'max:2000'],
            'dig_consulta' => ['nullable', 'required_if:finalizar,true', 'required_if:finalizar,1', 'string', 'max:4000'],
            'tra_consulta' => ['nullable', 'required_if:finalizar,true', 'required_if:finalizar,1', 'string', 'max:4000'],
            'obs_consulta' => ['nullable', 'string', 'max:4000'],
            'finalizar' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_reserva.required' => 'La reserva asociada es obligatoria.',
            'id_reserva.exists' => 'La reserva seleccionada no existe.',
            'mot_consulta.required' => 'El motivo de la consulta es obligatorio.',
            'dig_consulta.required_if' => 'El diagnóstico es obligatorio para finalizar la consulta.',
            'tra_consulta.required_if' => 'El plan de tratamiento es obligatorio para finalizar la consulta.',
        ];
    }
}
