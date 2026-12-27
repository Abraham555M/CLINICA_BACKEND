<?php

namespace App\Enums;

enum TipoArchivoClinico: string
{
    case RADIOGRAFIA = 'Radiografía';
    case IMAGEN_CLINICA = 'Imagen Clínica';
    case CONSENTIMIENTO = 'Consentimiento Informado';
    case LABORATORIO = 'Examen de Laboratorio';
    case INFORME_MEDICO = 'Informe Médico';
    case OTRO = 'Otro';

    public static function valores(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
