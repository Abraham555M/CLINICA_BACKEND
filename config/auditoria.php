<?php

use App\Models\AntecedenteMedico;
use App\Models\ArchivoClinico;
use App\Models\CondicionDental;
use App\Models\Consulta;
use App\Models\Doctor;
use App\Models\Especialidad;
use App\Models\EspecialidadDoctor;
use App\Models\Genero;
use App\Models\HorarioAtencion;
use App\Models\HorarioBloqueado;
use App\Models\Medicamento;
use App\Models\Notificacion;
use App\Models\OdontrogramaRegistro;
use App\Models\Paciente;
use App\Models\Pago;
use App\Models\PiezaDental;
use App\Models\PresentacionMedicamento;
use App\Models\ProcedimientoConsulta;
use App\Models\Receta;
use App\Models\RecetaDetalle;
use App\Models\Reserva;
use App\Models\RetencionReserva;
use App\Models\Rol;
use App\Models\Servicio;
use App\Models\ServicioDoctor;
use App\Models\TipoAntecedente;
use App\Models\TipoNotificacion;
use App\Models\TipoServicio;
use App\Models\UnidadMedida;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return [
    'eventos' => [
        'CREAR' => 'Creación',
        'ACTUALIZAR' => 'Actualización',
        'ELIMINAR' => 'Eliminación',
        'ELIMINAR_DEFINITIVO' => 'Eliminación definitiva',
        'RESTAURAR' => 'Restauración',
        'LOGIN' => 'Inicio de sesión',
        'LOGIN_FALLIDO' => 'Acceso fallido',
        'LOGOUT' => 'Cierre de sesión',
        'RECUPERAR_PASSWORD' => 'Recuperación de contraseña',
        'REENVIAR_ACTIVACION' => 'Reenvío de activación',
        'SUBIR_COMPROBANTE' => 'Carga de comprobante',
        'ANULAR_CONSULTA' => 'Anulación de consulta',
        'ANULAR_PROCEDIMIENTO' => 'Anulación de procedimiento',
        'ANULAR_ODONTOGRAMA' => 'Anulación de registro de odontograma',
        'ANULAR_RECETA' => 'Anulación de receta médica',
        'SUBIR_ARCHIVO_CLINICO' => 'Carga de archivo clínico',
    ],
    'modelos' => [
        User::class => 'Usuarios',
        Paciente::class => 'Pacientes',
        Doctor::class => 'Doctores',
        Reserva::class => 'Reservas',
        RetencionReserva::class => 'Retenciones de reserva',
        Pago::class => 'Pagos',
        Servicio::class => 'Servicios',
        Medicamento::class => 'Medicamentos',
        HorarioAtencion::class => 'Horarios de atención',
        HorarioBloqueado::class => 'Bloqueos de horario',
        AntecedenteMedico::class => 'Antecedentes médicos',
        Consulta::class => 'Consultas médicas',
        ArchivoClinico::class => 'Archivos clínicos',
        Receta::class => 'Recetas',
        RecetaDetalle::class => 'Detalle de recetas',
        PiezaDental::class => 'Piezas dentales',
        OdontrogramaRegistro::class => 'Odontogramas',
        CondicionDental::class => 'Condiciones dentales',
        Especialidad::class => 'Especialidades',
        EspecialidadDoctor::class => 'Especialidades de doctores',
        ServicioDoctor::class => 'Servicios de doctores',
        Genero::class => 'Géneros',
        Rol::class => 'Roles base',
        TipoAntecedente::class => 'Tipos de antecedente',
        TipoServicio::class => 'Tipos de servicio',
        PresentacionMedicamento::class => 'Presentaciones de medicamentos',
        UnidadMedida::class => 'Unidades de medida',
        Notificacion::class => 'Notificaciones',
        TipoNotificacion::class => 'Tipos de notificación',
        Role::class => 'Roles y seguridad',
        Permission::class => 'Permisos',
    ],
];
