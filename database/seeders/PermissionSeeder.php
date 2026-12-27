<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Limpiar la caché de permisos de Spatie
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 2. Definición de permisos por módulo
        $permisos = [
            // Módulo: Citas / Reservas
            'citas.listar',
            'citas.agenda',
            'citas.mis-citas',
            'citas.crear',
            'citas.reprogramar',
            'citas.cancelar',
            'citas.marcar-atendida',
            'citas.marcar-no-asistencia',

            // Módulo: Pagos y Caja
            'pagos.listar',
            'pagos.aprobar',
            'pagos.rechazar',
            'pagos.caja-diaria',
            'pagos.registrar-presencial',
            'pagos.mis-pagos',

            // Módulo: Horarios
            'horarios.gestionar',
            'horarios.bloquear',
            'horarios.mis-horarios',

            // Módulo: Pacientes
            'pacientes.listar',
            'pacientes.gestionar',
            'pacientes.mi-perfil',

            // Módulo: Doctores
            'doctores.listar',
            'doctores.gestionar',
            'doctores.mi-perfil',

            // Módulo: Servicios
            'servicios.gestionar',

            // Módulo: Medicamentos
            'medicamentos.listar',
            'medicamentos.gestionar',

            // Módulo: Antecedentes Médicos
            'antecedentes.gestionar',
            'antecedentes.mis-antecedentes',

            // Módulo: Consultas e Historia Clínica
            'consultas.listar',
            'consultas.gestionar',
            'consultas.mis-consultas',
            'consultas.historia-clinica',

            // Módulo: Recetas Médicas
            'recetas.ver',
            'recetas.gestionar',

            // Módulo: Archivos Clínicos
            'archivos-clinicos.ver',
            'archivos-clinicos.gestionar',

            // Módulo: Roles y Seguridad
            'roles.gestionar',
        ];

        foreach ($permisos as $permiso) {
            Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']);
        }

        // 3. Crear roles estándar
        $rolAdmin = Role::firstOrCreate(['name' => 'Administrador', 'guard_name' => 'web']);
        $rolDoctor = Role::firstOrCreate(['name' => 'Doctor', 'guard_name' => 'web']);
        $rolRecepcionista = Role::firstOrCreate(['name' => 'Recepcionista', 'guard_name' => 'web']);
        $rolPaciente = Role::firstOrCreate(['name' => 'Paciente', 'guard_name' => 'web']);

        // 4. Asignar permisos a cada rol
        // Administrador: Todos los permisos
        $rolAdmin->syncPermissions(Permission::all());

        // Doctor
        $rolDoctor->syncPermissions([
            'citas.agenda',
            'citas.marcar-atendida',
            'citas.marcar-no-asistencia',
            'citas.cancelar',
            'horarios.gestionar',
            'horarios.bloquear',
            'horarios.mis-horarios',
            'doctores.mi-perfil',
            'doctores.listar',
            'pacientes.listar',
            'medicamentos.listar',
            'antecedentes.gestionar',
            'consultas.gestionar',
            'consultas.historia-clinica',            
            'recetas.ver',
            'recetas.gestionar',
            'archivos-clinicos.ver',
            'archivos-clinicos.gestionar'
        ]);

        // Recepcionista
        $rolRecepcionista->syncPermissions([
            'citas.listar',
            'citas.crear',
            'citas.reprogramar',
            'citas.cancelar',
            'citas.marcar-no-asistencia',
            'pagos.listar',
            'pagos.aprobar',
            'pagos.rechazar',
            'pagos.caja-diaria',
            'pagos.registrar-presencial',
            'pacientes.listar',
            'pacientes.gestionar',
            'doctores.listar',
            'medicamentos.listar'
        ]);

        // Paciente
        $rolPaciente->syncPermissions([
            'citas.mis-citas',
            'citas.crear',
            'citas.reprogramar',
            'citas.cancelar',
            'pagos.mis-pagos',
            'pacientes.mi-perfil',
            'doctores.listar',
            'antecedentes.mis-antecedentes',
            'consultas.mis-consultas',
            'consultas.historia-clinica',
            'recetas.ver',
            'archivos-clinicos.ver'
        ]);

        // 5. Sincronizar todos los usuarios existentes según su id_rol actual
        $usuarios = User::all();
        foreach ($usuarios as $usuario) {
            $nombreRol = match ((int) $usuario->id_rol) {
                1 => 'Administrador',
                2 => 'Doctor',
                3 => 'Recepcionista',
                4 => 'Paciente',
                default => null,
            };

            if ($nombreRol) {
                $usuario->syncRoles([$nombreRol]);
            }
        }
    }
}
