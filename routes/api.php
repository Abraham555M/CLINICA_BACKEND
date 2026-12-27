<?php

use App\Http\Controllers\Api\AntecedenteMedicoController;
use App\Http\Controllers\Api\ArchivoClinicoController;
use App\Http\Controllers\Api\AuditoriaController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ConfiguracionController;
use App\Http\Controllers\Api\ConsultaController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DoctorController;
use App\Http\Controllers\Api\HorarioBloqueadoController;
use App\Http\Controllers\Api\HorarioController;
use App\Http\Controllers\Api\MedicamentoController;
use App\Http\Controllers\Api\OdontogramaController;
use App\Http\Controllers\Api\PacienteController;
use App\Http\Controllers\Api\PagoController;
use App\Http\Controllers\Api\ProcedimientoConsultaController;
use App\Http\Controllers\Api\RecetaController;
use App\Http\Controllers\Api\ReservaController;
use App\Http\Controllers\Api\RolPermisoController;
use App\Http\Controllers\Api\ServicioController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Autenticación
|--------------------------------------------------------------------------
*/
Route::prefix('/auth')->group(function () {
    Route::post("/login", [AuthController::class, 'login'])->middleware('throttle:auth-login');
    Route::post("/registro-paciente", [AuthController::class, 'registroPaciente'])->middleware('throttle:auth-registro');
    Route::post("/reenviar-activacion", [AuthController::class, 'reenviarActivacion'])->middleware('throttle:auth-correo');
    Route::post("/establecer-password", [AuthController::class, 'establecerPassword'])->middleware('throttle:auth-password-token');
    Route::post("/recuperar-password", [AuthController::class, 'recuperarPassword'])->middleware('throttle:auth-correo');
    Route::post("/restablecer-password", [AuthController::class, 'restablecerPassword'])->middleware('throttle:auth-password-token');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get("/me", [AuthController::class, 'me']);
        Route::put("/mi-perfil", [AuthController::class, 'actualizarMiPerfil']);
        Route::put("/cambiar-password", [AuthController::class, 'cambiarPassword'])->middleware('throttle:auth-cambiar-password');
        Route::post("/logout", [AuthController::class, 'logout']);
    });
});

/*
|--------------------------------------------------------------------------
| Catálogos y Configuración General (Públicos)
|--------------------------------------------------------------------------
*/
Route::prefix('/configuracion')->group(function () {
    Route::get("/select-rol", [ConfiguracionController::class, 'selectRol']);
    Route::get("/select-genero", [ConfiguracionController::class, 'selectGenero']);
    Route::get("/select-tipo-antecedente", [ConfiguracionController::class, 'selectTipoAntecedente']);
    Route::get("/select-presentacion-medicamento", [ConfiguracionController::class, 'selectPresentacionMedicamento']);
    Route::get("/select-tipo-servicio", [ConfiguracionController::class, 'selectTipoServicio']);
    Route::get("/select-unidad-medida", [ConfiguracionController::class, 'selectUnidadMedida']);
    Route::get("/select-pieza-dental", [ConfiguracionController::class, 'selectPiezaDental']);
    Route::get("/select-condicion-dental", [ConfiguracionController::class, 'selectCondicionDental']);
    Route::get("/select-tipo-archivo-clinico", [ConfiguracionController::class, 'selectTipoArchivoClinico']);
});

/*
|--------------------------------------------------------------------------
| Servicios Médicos
|--------------------------------------------------------------------------
*/
Route::prefix('/servicio')->group(function () {
    // Catálogo público para reserva y visualización
    Route::get("/select-servicios", [ServicioController::class, 'selectServicios']);
    Route::get("/listar-servicios", [ServicioController::class, 'listarServicios']);
    Route::get("/obtener-servicio/{id_servicio}", [ServicioController::class, 'obtenerServicio']);

    // Mantenimiento exclusivo para Administradores
    Route::middleware(['auth:sanctum', 'role:Administrador'])->group(function () {
        Route::post("/registrar-servicio", [ServicioController::class, 'registrarServicio']);
        Route::put("/actualizar-servicio/{id_servicio}", [ServicioController::class, 'actualizarServicio']);
        Route::delete("/eliminar-servicio/{id_servicio}", [ServicioController::class, 'eliminarServicio']);
    });
});

/*
|--------------------------------------------------------------------------
| Medicamentos
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->prefix('/medicamento')->group(function () {
    // Consulta para personal de salud y administrativo
    Route::middleware('role:Administrador,Recepcionista,Doctor')->group(function () {
        Route::get("/listar-medicamentos", [MedicamentoController::class, 'listarMedicamentos']);
        Route::get("/select-medicamentos", [MedicamentoController::class, 'selectMedicamentos']);
    });

    // Mantenimiento administrativo
    Route::middleware('role:Administrador')->group(function () {
        Route::post("/registrar-medicamento", [MedicamentoController::class, 'registrarMedicamento']);
        Route::put("/actualizar-medicamento/{id_medicamento}", [MedicamentoController::class, 'actualizarMedicamento']);
        Route::delete("/eliminar-medicamento/{id_medicamento}", [MedicamentoController::class, 'eliminarMedicamento']);
    });
});

/*
|--------------------------------------------------------------------------
| Doctores
|--------------------------------------------------------------------------
*/
Route::prefix('/doctor')->group(function () {
    // Consultas públicas necesarias para el flujo de reservas
    Route::get("/listar-doctores", [DoctorController::class, 'listarDoctores']);
    Route::get("/select-doctores", [DoctorController::class, 'selectDoctores']);
    Route::get("/obtener-doctor/{id_doctor}", [DoctorController::class, 'obtenerDoctorPorId']);

    Route::middleware('auth:sanctum')->group(function () {
        // Perfil propio del doctor
        Route::middleware('role:Doctor')->group(function () {
            Route::get("/obtener-mi-perfil", [DoctorController::class, 'obtenerMiPerfil']);
        });

        // Mantenimiento de personal médico
        Route::middleware('role:Administrador')->group(function () {
            Route::post("/registrar-doctor", [DoctorController::class, 'registrarDoctor']);
            Route::put("/actualizar-doctor/{id_doctor}", [DoctorController::class, 'actualizarDoctor']);
            Route::delete("/eliminar-doctor/{id_doctor}", [DoctorController::class, 'eliminarDoctor']);
        });
    });
});

/*
|--------------------------------------------------------------------------
| Pacientes
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->prefix('/paciente')->group(function () {
    // Gestión administrativa y médica de pacientes
    Route::middleware('role:Administrador,Recepcionista,Doctor')->group(function () {
        Route::get("/listar-pacientes", [PacienteController::class, 'listarPacientes']);
        Route::get("/select-pacientes", [PacienteController::class, 'selectPacientes']);
        Route::post("/registrar-paciente", [PacienteController::class, 'registrarPaciente']);
        Route::get("/obtener-paciente/{id_paciente}", [PacienteController::class, 'obtenerPacientePorId']);
        Route::put("/actualizar-paciente/{id_paciente}", [PacienteController::class, 'actualizarPaciente']);
    });

    // Portal del paciente (perfil y dependientes a su cargo)
    Route::middleware('role:Paciente')->group(function () {
        Route::get("/obtener-mi-perfil", [PacienteController::class, 'obtenerMiPerfil']);
        Route::put("/actualizar-mi-perfil", [PacienteController::class, 'actualizarMiPerfil']);
        Route::get("/mis-dependientes", [PacienteController::class, 'misDependientes']);
        Route::post("/registrar-dependiente", [PacienteController::class, 'registrarDependiente']);
        Route::put("/actualizar-dependiente/{id_paciente}", [PacienteController::class, 'actualizarDependiente']);
        Route::patch("/desvincular-dependiente/{id_paciente}", [PacienteController::class, 'desvincularDependiente']);
    });
});

/*
|--------------------------------------------------------------------------
| Horarios de Atención
|--------------------------------------------------------------------------
*/
Route::prefix('/horario')->group(function () {
    // Consultas públicas para el buscador de citas
    Route::get("/disponibilidad", [HorarioController::class, 'obtenerDisponibilidad']);
    Route::get("/listar-horarios-por-doctor/{id_doctor}", [HorarioController::class, 'listarHorarioPorDoctor']);
    Route::get("/dias-laborables/{id_doctor}", [HorarioController::class, 'diasLaborablesDoctor']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get("/listar-horarios", [HorarioController::class, 'listarHorarios'])->middleware('role:Administrador,Doctor,Recepcionista');
        Route::get("/obtener-horario/{id_horario}", [HorarioController::class, 'obtenerHorarioPorID'])->middleware('role:Administrador,Doctor,Recepcionista');
        Route::get("/mis-horarios", [HorarioController::class, 'misHorarios'])->middleware('role:Doctor');

        // Configuración de horarios (Administrador o el Doctor correspondiente)
        Route::middleware('role:Administrador,Doctor')->group(function () {
            Route::post("/registrar-horario", [HorarioController::class, 'registrarHorarioDoctor']);
            Route::put("/actualizar-horario/{id_horario_atencion}", [HorarioController::class, 'actualizarHorarioDoctor']);
            Route::patch("/cambiar-estado/{id_horario}", [HorarioController::class, 'cambiarEstadoHorario']);
            Route::delete("/eliminar-horario-doctor/{id_horario}", [HorarioController::class, 'eliminarHorario']);
            Route::post("/registrar-semana", [HorarioController::class, 'registrarSemanaDoctor']);
            Route::post("/configurar-semana", [HorarioController::class, 'registrarSemanaDoctor']);
        });
    });
});

/*
|--------------------------------------------------------------------------
| Horarios Bloqueados (Vacaciones, Permisos, Descansos)
|--------------------------------------------------------------------------
*/
Route::prefix('/horario-bloqueado')->group(function () {
    Route::get("/listar-por-doctor/{id_doctor}", [HorarioBloqueadoController::class, 'listarBloqueosPorDoctor']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get("/mis-horarios-bloqueados", [HorarioBloqueadoController::class, 'misHorariosBloqueados'])->middleware('role:Doctor');
        Route::middleware('role:Administrador,Doctor')->group(function () {
            Route::post("/registrar-bloqueo-horario", [HorarioBloqueadoController::class, 'registrarBloqueoHorario']);
            Route::delete("/eliminar-bloqueo/{id_bloqueo}", [HorarioBloqueadoController::class, 'eliminarHorarioBloqueo']);
        });
    });
});

/*
|--------------------------------------------------------------------------
| Antecedentes Médicos
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->prefix('/antecedente')->group(function () {
    Route::get("/mis-antecedentes", [AntecedenteMedicoController::class, 'misAntecedentes'])->middleware('role:Paciente');
    Route::get("/listar-por-paciente/{id_paciente}", [AntecedenteMedicoController::class, 'listarPorPaciente']);
    Route::get("/obtener-antecedente/{id_antecedente}", [AntecedenteMedicoController::class, 'obtenerAntecedente']);

    // Registro y edición exclusivo para personal clínico
    Route::middleware('role:Administrador,Doctor')->group(function () {
        Route::post("/registrar-antecedente", [AntecedenteMedicoController::class, 'registrarAntecedente']);
        Route::put("/actualizar-antecedente/{id_antecedente}", [AntecedenteMedicoController::class, 'actualizarAntecedente']);
        Route::delete("/eliminar-antecedente/{id_antecedente}", [AntecedenteMedicoController::class, 'eliminarAntecedente']);
    });
});

/*
|--------------------------------------------------------------------------
| Reservas y Citas Médicas
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->prefix('/reserva')->group(function () {
    // Listado general para recepción y administración
    Route::get("/listar-reservas", [ReservaController::class, 'listarReservas'])
        ->middleware('role:Administrador,Recepcionista');

    // Agenda exclusiva del doctor
    Route::get('/mis-reservas-doctor', [ReservaController::class, 'misReservasDoctor'])
        ->middleware('role:Doctor');

    // Citas del paciente logueado y sus dependientes
    Route::get("/mis-reservas", [ReservaController::class, 'misReservas'])
        ->middleware('role:Paciente');

    // Registro y retención temporal de cita
    Route::post('/iniciar-reserva', [ReservaController::class, 'iniciarReserva']);
    Route::delete('/liberar-retencion/{id_retencion}', [ReservaController::class, 'liberarRetencion'])->whereUuid('id_retencion');
    Route::post("/registrar-reserva", [ReservaController::class, 'registrarReserva']);

    // Detalle, reprogramación y cancelación (protegidos internamente por ReservaPolicy)
    Route::get('/obtener-reserva/{id_reserva}', [ReservaController::class, 'obtenerReserva'])->whereNumber('id_reserva');
    Route::put("/reprogramar-reserva/{id_reserva}", [ReservaController::class, 'reprogramarReserva'])->whereNumber('id_reserva');
    Route::patch("/cancelar-reserva/{id_reserva}", [ReservaController::class, 'cancelarReserva'])->whereNumber('id_reserva');

    // Control asistencial de citas
    Route::middleware('role:Administrador,Recepcionista,Doctor')->group(function () {
        Route::patch('/marcar-no-asistencia/{id_reserva}', [ReservaController::class, 'marcarNoAsistencia'])
            ->whereNumber('id_reserva')->name('reserva.marcar-no-asistencia');
        Route::patch('/marcar-atendida/{id_reserva}', [ReservaController::class, 'marcarAtendida'])
            ->whereNumber('id_reserva')->name('reserva.marcar-atendida');
    });
});

/*
|--------------------------------------------------------------------------
| Consultas Médicas e Historia Clínica
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->prefix('/consulta')->group(function () {
    // Listado general administrativo
    Route::get('/listar-consultas', [ConsultaController::class, 'listarConsultas'])
        ->middleware('role:Administrador');

    // Consultas del doctor autenticado
    Route::get('/mis-consultas-doctor', [ConsultaController::class, 'misConsultasDoctor'])
        ->middleware('role:Doctor');

    // Consultas e historia clínica del paciente autenticado (y sus dependientes)
    Route::middleware('role:Paciente')->group(function () {
        Route::get('/mis-consultas', [ConsultaController::class, 'misConsultas']);
        Route::get('/mi-historia-clinica', [ConsultaController::class, 'miHistoriaClinica']);
    });

    // Registro y ciclo clínico (Doctor de la reserva o Administrador, validado en ConsultaPolicy)
    Route::middleware('role:Administrador,Doctor')->group(function () {
        Route::post('/registrar-consulta', [ConsultaController::class, 'registrarConsulta']);
        Route::put('/actualizar-consulta/{id_consulta}', [ConsultaController::class, 'actualizarConsulta'])
            ->whereNumber('id_consulta');
        Route::patch('/finalizar-consulta/{id_consulta}', [ConsultaController::class, 'finalizarConsulta'])
            ->whereNumber('id_consulta');
        Route::patch('/anular-consulta/{id_consulta}', [ConsultaController::class, 'anularConsulta'])
            ->whereNumber('id_consulta');
    });

    // Detalle clínico e historia clínica consolidada (Protegidos por ConsultaPolicy)
    Route::get('/obtener-consulta/{id_consulta}', [ConsultaController::class, 'obtenerConsulta'])
        ->whereNumber('id_consulta');
    Route::get('/por-reserva/{id_reserva}', [ConsultaController::class, 'obtenerPorReserva'])
        ->whereNumber('id_reserva');
    Route::get('/historia-clinica/{id_paciente}', [ConsultaController::class, 'historiaClinicaPaciente'])
        ->whereNumber('id_paciente');
    Route::get('/historia-clinica/{id_paciente}/pdf', [ConsultaController::class, 'descargarHistoriaClinicaPdf'])
        ->whereNumber('id_paciente')->name('consulta.historia-clinica-pdf');
});

/*
|--------------------------------------------------------------------------
| Recetas Médicas
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->prefix('/receta')->group(function () {
    // Recetas del paciente autenticado y sus dependientes
    Route::get('/mis-recetas', [RecetaController::class, 'misRecetas'])
        ->middleware('role:Paciente');

    // Lectura y PDF protegidos por RecetaPolicy (Admin, Doctor o Paciente dueño/responsable)
    Route::get('/por-paciente/{id_paciente}', [RecetaController::class, 'listarPorPaciente'])
        ->whereNumber('id_paciente');
    Route::get('/por-consulta/{id_consulta}', [RecetaController::class, 'obtenerPorConsulta'])
        ->whereNumber('id_consulta');
    Route::get('/obtener-receta/{id_receta}', [RecetaController::class, 'obtenerReceta'])
        ->whereNumber('id_receta');
    Route::get('/descargar-pdf/{id_receta}', [RecetaController::class, 'descargarPdf'])
        ->whereNumber('id_receta')->name('receta.descargar-pdf');

    // Emisión y mantenimiento clínico (Doctor de la consulta en curso o Administrador)
    Route::middleware('role:Administrador,Doctor')->group(function () {
        Route::post('/registrar-receta', [RecetaController::class, 'registrarReceta']);
        Route::put('/actualizar-receta/{id_receta}', [RecetaController::class, 'actualizarReceta'])
            ->whereNumber('id_receta');
        Route::patch('/anular-receta/{id_receta}', [RecetaController::class, 'anularReceta'])
            ->whereNumber('id_receta');
    });
});

/*
|--------------------------------------------------------------------------
| Archivos Clínicos
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->prefix('/archivo-clinico')->group(function () {
    // Lectura y descarga privada protegidas por ArchivoClinicoPolicy
    Route::get('/por-consulta/{id_consulta}', [ArchivoClinicoController::class, 'listarPorConsulta'])
        ->whereNumber('id_consulta');
    Route::get('/por-paciente/{id_paciente}', [ArchivoClinicoController::class, 'listarPorPaciente'])
        ->whereNumber('id_paciente');
    Route::get('/obtener-archivo/{id_archivo_clinico}', [ArchivoClinicoController::class, 'obtenerArchivo'])
        ->whereNumber('id_archivo_clinico');
    Route::get('/descargar/{id_archivo_clinico}', [ArchivoClinicoController::class, 'descargarArchivo'])
        ->whereNumber('id_archivo_clinico')->name('archivo-clinico.descargar');

    // Carga, edición de metadatos y eliminación lógica (Doctor de la consulta en curso o Administrador)
    Route::middleware('role:Administrador,Doctor')->group(function () {
        Route::post('/subir-archivo', [ArchivoClinicoController::class, 'subirArchivo']);
        Route::put('/actualizar/{id_archivo_clinico}', [ArchivoClinicoController::class, 'actualizarArchivo'])
            ->whereNumber('id_archivo_clinico');
        Route::delete('/eliminar/{id_archivo_clinico}', [ArchivoClinicoController::class, 'eliminarArchivo'])
            ->whereNumber('id_archivo_clinico');
    });
});

/*
|--------------------------------------------------------------------------
| Pagos y Caja
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->prefix('/pago')->group(function () {
    // Gestión administrativa de caja y validación de comprobantes
    Route::middleware('role:Administrador,Recepcionista')->group(function () {
        Route::get('/listar-pagos', [PagoController::class, 'listarPagos']);
        Route::patch('/aprobar-pago/{id_pago}', [PagoController::class, 'aprobarPago'])->whereNumber('id_pago')->name('pago.aprobar');
        Route::patch('/rechazar-pago/{id_pago}', [PagoController::class, 'rechazarPago'])->whereNumber('id_pago')->name('pago.rechazar');
        Route::patch('/solicitar-correccion/{id_pago}', [PagoController::class, 'solicitarCorreccion'])->whereNumber('id_pago');
        Route::post('/registrar-pago', [PagoController::class, 'registrarPago'])->name('pago.registrar-presencial');
        Route::get('/resumen-caja-diaria', [PagoController::class, 'resumenDiario'])->name('pago.resumen-caja');
    });

    // Historial de pagos del paciente
    Route::get('/mis-pagos', [PagoController::class, 'misPagos'])->middleware('role:Paciente');

    // Subida y actualización de comprobantes (Paciente o Administración)
    Route::post('/subir-comprobante', [PagoController::class, 'subirComprobante']);
    Route::put('/actualizar-comprobante/{id_pago}', [PagoController::class, 'actualizarComprobante'])->whereNumber('id_pago');

    // Detalle y descarga de recibos/comprobantes (Protegidos por PagoPolicy)
    Route::get('/obtener-pago/{id_pago}', [PagoController::class, 'obtenerPago'])->whereNumber('id_pago');
    Route::get('/descargar-comprobante/{id_pago}', [PagoController::class, 'descargarComprobante'])->whereNumber('id_pago');
    Route::get('/descargar-recibo/{id_pago}', [PagoController::class, 'descargarReciboPdf'])->whereNumber('id_pago')->name('pago.descargar-recibo');
});

/*
|--------------------------------------------------------------------------
| Dashboard
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->prefix('/dashboard')->group(function () {
    Route::get('/resumen', [DashboardController::class, 'resumen']);
    Route::get('/admin', [DashboardController::class, 'dashboardAdmin'])->middleware('role:Administrador');
    Route::get('/doctor', [DashboardController::class, 'dashboardDoctor'])->middleware('role:Doctor');
    Route::get('/recepcionista', [DashboardController::class, 'dashboardRecepcionista'])->middleware('role:Administrador,Recepcionista');
    Route::get('/paciente', [DashboardController::class, 'dashboardPaciente'])->middleware('role:Paciente');
});

/*
|--------------------------------------------------------------------------
| Gestión Dinámica de Roles y Permisos (Administración)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'role:Administrador'])->prefix('/seguridad')->group(function () {
    Route::get('/roles', [RolPermisoController::class, 'listarRoles']);
    Route::post('/roles', [RolPermisoController::class, 'crearRol']);
    Route::get('/roles/{id}', [RolPermisoController::class, 'obtenerRol'])->whereNumber('id');
    Route::put('/roles/{id}', [RolPermisoController::class, 'actualizarRol'])->whereNumber('id');
    Route::delete('/roles/{id}', [RolPermisoController::class, 'eliminarRol'])->whereNumber('id');
    Route::get('/permisos', [RolPermisoController::class, 'listarPermisos']);
    Route::post('/usuarios/{id_usuario}/asignar-roles', [RolPermisoController::class, 'asignarRolUsuario'])->whereNumber('id_usuario');
});

/*
|--------------------------------------------------------------------------
| Auditoria
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'role:Administrador'])->prefix('/auditoria')->group(function () {
    Route::get('/', [AuditoriaController::class, 'listar'])->name('auditoria.listar');
    Route::get('/{auditoria}', [AuditoriaController::class, 'mostrar'])->whereNumber('auditoria')->name('auditoria.mostrar');
});
