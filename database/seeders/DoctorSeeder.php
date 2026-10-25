<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\Genero;
use App\Models\Rol;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DoctorSeeder extends Seeder
{
    public function run(): void
    {
        // Asegura un catálogo disponible también al ejecutar este seeder por separado.
        $this->call([RolSeeder::class, GeneroSeeder::class, ServicioSeeder::class]);

        DB::transaction(function () {
            $rol = Rol::firstOrCreate(['nom_rol' => 'Doctor']);
            $genero = Genero::firstOrCreate(['nom_genero' => 'Femenino']);

            // Identidad y colegiatura ficticias para pruebas.
            $usuario = User::firstOrCreate(['ema_usuario' => 'doctor@example.com'], [
                'nom_usuario' => 'Valeria',
                'ape_usuario' => 'Torres Medina',
                'doc_usuario' => '90000001',
                'pas_usuario' => Hash::make('Doctor123!'),
                'est_usuario' => User::ESTADO_ACTIVO,
                'id_rol' => $rol->id_rol,
                'id_genero' => $genero->id_genero,
            ]);

            $doctor = Doctor::withTrashed()->firstOrCreate(['id_usuario' => $usuario->id_usuario], [
                'cop_num_doctor' => '99999',
                'bio_doctor' => 'Odontóloga general de prueba para consultas, prevención y restauraciones dentales.',
            ]);

            $servicios = Servicio::whereIn('nom_servicio', [
                'Consulta odontológica integral',
                'Profilaxis dental',
                'Destartraje dental',
                'Restauración con resina',
            ])->pluck('id_servicio');

            $doctor->servicios()->syncWithoutDetaching($servicios);

            // Si existían horarios corridos antiguos (09:00 a 18:00), eliminarlos para dar paso a turnos con refrigerio
            $doctor->horariosAtencion()
                ->where('hor_ini_horario_atencion', '09:00')
                ->where('hor_fin_horario_atencion', '18:00')
                ->delete();

            // Configurar Lunes a Sábado con horario de refrigerio (13:00 - 14:00)
            foreach (range(1, 6) as $dia) {
                // Turno Mañana (09:00 a 13:00)
                $doctor->horariosAtencion()->firstOrCreate([
                    'dia_sem_horario_atencion' => $dia,
                    'hor_ini_horario_atencion' => '09:00',
                    'hor_fin_horario_atencion' => '13:00',
                ], ['est_horario_atencion' => 1]);

                // Turno Tarde (14:00 a 18:00) - Refrigerio de 13:00 a 14:00
                $doctor->horariosAtencion()->firstOrCreate([
                    'dia_sem_horario_atencion' => $dia,
                    'hor_ini_horario_atencion' => '14:00',
                    'hor_fin_horario_atencion' => '18:00',
                ], ['est_horario_atencion' => 1]);
            }
        });
    }
}
