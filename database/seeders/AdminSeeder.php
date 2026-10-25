<?php

namespace Database\Seeders;

use App\Models\Genero;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RolSeeder::class, GeneroSeeder::class]);

        DB::transaction(function () {
            $rolAdmin = Rol::firstOrCreate(['nom_rol' => 'Administrador']);
            $rolRecepcion = Rol::firstOrCreate(['nom_rol' => 'Recepcionista']);
            $genero = Genero::firstOrCreate(['nom_genero' => 'Masculino']);

            // 1. Usuario Administrador (Rol 1)
            User::firstOrCreate(['ema_usuario' => 'admin@example.com'], [
                'nom_usuario' => 'Administrador',
                'ape_usuario' => 'Principal',
                'doc_usuario' => '00000001',
                'pas_usuario' => Hash::make('Admin123!'),
                'est_usuario' => User::ESTADO_ACTIVO,
                'id_rol' => $rolAdmin->id_rol,
                'id_genero' => $genero->id_genero,
            ]);

            // 2. Usuario Recepcionista (Rol 3)
            User::firstOrCreate(['ema_usuario' => 'recepcion@example.com'], [
                'nom_usuario' => 'Recepcionista',
                'ape_usuario' => 'Clínica',
                'doc_usuario' => '00000002',
                'pas_usuario' => Hash::make('Recepcion123!'),
                'est_usuario' => User::ESTADO_ACTIVO,
                'id_rol' => $rolRecepcion->id_rol,
                'id_genero' => $genero->id_genero,
            ]);
        });
    }
}
