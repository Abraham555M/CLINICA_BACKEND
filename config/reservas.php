<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Tiempo de retención temporal del formulario (minutos)
    |--------------------------------------------------------------------------
    | Minutos de vigencia del bloqueo temporal de un horario mientras el paciente
    | completa los datos del formulario (/iniciar-reserva). Si el plazo expira
    | sin registrar la reserva, el horario se libera automáticamente.
    |
    */
    'formulario_minutos' => 10,

    /*
    |--------------------------------------------------------------------------
    | Plazo para subsanación de comprobante rechazado (horas)
    |--------------------------------------------------------------------------
    | Horas adicionales otorgadas al paciente para corregir o adjuntar un nuevo
    | comprobante cuando administración rechaza u observa el voucher enviado
    | (estado: Pendiente de subsanación). Está acotado a no superar el inicio de la cita.
    |
    */
    'subsanacion_horas' => max(1, (int) env('RESERVA_SUBSANACION_HORAS', 2)),

    /*
    |--------------------------------------------------------------------------
    | Plazo para realizar el pago de la reserva (horas)
    |--------------------------------------------------------------------------
    | Tiempo máximo en horas que tiene el paciente tras registrar la reserva
    | para adjuntar su comprobante de pago antes de que expire automáticamente.
    | El plazo original nunca se extiende al corregir comprobante o reprogramar.
    |
    */
    'plazo_pago_horas' => max(1, (int) env('RESERVA_PLAZO_PAGO_HORAS', 2)),

    /*
    |--------------------------------------------------------------------------
    | Límite de citas futuras por paciente
    |--------------------------------------------------------------------------
    | Cantidad máxima de citas activas/confirmadas a futuro que puede tener un
    | mismo paciente en simultáneo, evitando el acaparamiento indebido de citas.
    |
    */
    'max_citas_futuras' => max(1, (int) env('RESERVA_MAX_CITAS_FUTURAS', 3)),

    /*
    |--------------------------------------------------------------------------
    | Límite de citas pendientes por paciente
    |--------------------------------------------------------------------------
    | Cantidad máxima de reservas pendientes de pago o en subsanación que un
    | paciente puede tener abiertas a la vez, impidiendo apartar múltiples cupos
    | sin haber completado el pago.
    |
    */
    'max_citas_pendientes' => max(1, (int) env('RESERVA_MAX_CITAS_PENDIENTES', 1)),

];

