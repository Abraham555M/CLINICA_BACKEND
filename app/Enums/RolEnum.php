<?php

namespace App\Enums;

enum RolEnum: int
{
    case ADMINISTRADOR = 1;
    case DOCTOR = 2;
    case RECEPCIONISTA = 3;
    case PACIENTE = 4;

    /**
     * Nombre descriptivo del rol tal como está en la base de datos.
     */
    public function nombre(): string
    {
        return match ($this) {
            self::ADMINISTRADOR => 'Administrador',
            self::DOCTOR => 'Doctor',
            self::RECEPCIONISTA => 'Recepcionista',
            self::PACIENTE => 'Paciente',
        };
    }

    /**
     * Obtiene el enum a partir del nombre o alias.
     */
    public static function tryFromNombre(string $nombre): ?self
    {
        return match (mb_strtolower(trim($nombre))) {
            'administrador', 'admin' => self::ADMINISTRADOR,
            'doctor', 'médico', 'medico' => self::DOCTOR,
            'recepcionista', 'recepción', 'recepcion' => self::RECEPCIONISTA,
            'paciente' => self::PACIENTE,
            default => null,
        };
    }
}
