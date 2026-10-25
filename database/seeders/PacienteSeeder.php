<?php

namespace Database\Seeders;

use App\Models\Genero;
use App\Models\Paciente;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PacienteSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RolSeeder::class, GeneroSeeder::class]);

        DB::transaction(function () {
            $rol = Rol::firstOrCreate(['nom_rol' => 'Paciente']);
            $genero = Genero::firstOrCreate(['nom_genero' => 'Masculino']);

            // Identidad ficticia para pruebas; la contraseña se guarda como hash.
            $usuario = User::firstOrCreate(['ema_usuario' => 'paciente@example.com'], [
                'nom_usuario' => 'Diego',
                'ape_usuario' => 'Ramírez López',
                'doc_usuario' => '90000002',
                'pas_usuario' => Hash::make('Paciente123!'),
                'est_usuario' => User::ESTADO_ACTIVO,
                'id_rol' => $rol->id_rol,
                'id_genero' => $genero->id_genero,
            ]);

            Paciente::firstOrCreate(['id_usuario' => $usuario->id_usuario], [
                'tel_paciente' => '999000002',
                'fch_nac_paciente' => '1995-04-15',
                'sld_fav_paciente' => 0,
                'id_usuario_responsable' => $usuario->id_usuario,
            ]);
        });
    }
}
