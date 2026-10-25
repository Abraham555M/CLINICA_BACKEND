<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            GeneroSeeder::class,
            RolSeeder::class,
            AdminSeeder::class,
            TipoAntecedenteSeeder::class,
            TipoNotificacionSeeder::class,
            TipoServicioSeeder::class,
            ServicioSeeder::class,
            DoctorSeeder::class,
            PacienteSeeder::class,
            PresentacionMedicamentoSeeder::class,
            PiezaDentalSeeder::class,
            CondicionDentalSeeder::class,  
            UnidadMedidaSeeder::class          
        ]);
    }
}
