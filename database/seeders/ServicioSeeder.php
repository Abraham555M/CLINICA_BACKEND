<?php

namespace Database\Seeders;

use App\Models\Servicio;
use App\Models\TipoServicio;
use Illuminate\Database\Seeder;

class ServicioSeeder extends Seeder
{
    public function run(): void
    {
        // Procedimientos reales; precios en soles y duraciones de ejemplo para pruebas.
        $servicios = [
            ['Consulta odontológica integral', 'Evaluación bucal y elaboración del plan de tratamiento.', 30, 50, 'Odontología General'],
            ['Profilaxis dental', 'Limpieza profesional para retirar placa y manchas superficiales.', 45, 100, 'Odontología General'],
            ['Destartraje dental', 'Remoción del cálculo dental mediante instrumental ultrasónico y manual.', 60, 150, 'Odontología General'],
            ['Restauración con resina', 'Restauración directa de una pieza dental con resina compuesta.', 45, 120, 'Odontología General'],
            ['Evaluación de ortodoncia', 'Evaluación de la oclusión y alternativas de tratamiento ortodóntico.', 45, 80, 'Ortodoncia'],
            ['Control de ortodoncia', 'Revisión y ajuste periódico de aparatología ortodóntica.', 30, 100, 'Ortodoncia'],
            ['Endodoncia unirradicular', 'Tratamiento de conducto de una pieza dental con una raíz.', 90, 350, 'Endodoncia'],
            ['Consulta odontopediátrica', 'Evaluación odontológica y orientación preventiva para niños.', 30, 60, 'Odontopediatría'],
            ['Aplicación de barniz de flúor', 'Aplicación tópica de barniz fluorado como medida preventiva.', 30, 60, 'Odontopediatría'],
            ['Sellante de fosas y fisuras', 'Sellado preventivo de fosas y fisuras de una pieza dental.', 30, 50, 'Odontopediatría'],
            ['Corona de porcelana sobre metal', 'Sesión de preparación dental para una corona de porcelana sobre metal.', 90, 700, 'Rehabilitación Oral'],
            ['Extracción dental simple', 'Extracción de una pieza erupcionada sin abordaje quirúrgico complejo.', 45, 150, 'Cirugía BUCAL'],
            ['Extracción quirúrgica de tercer molar', 'Extracción quirúrgica de una muela del juicio según evaluación previa.', 90, 450, 'Cirugía BUCAL'],
            ['Blanqueamiento dental en consultorio', 'Sesión de blanqueamiento profesional bajo supervisión odontológica.', 90, 500, 'Estética Dental'],
        ];

        foreach ($servicios as [$nombre, $descripcion, $duracion, $precio, $categoria]) {
            $tipo = TipoServicio::firstOrCreate(
                ['nom_tipo_servicio' => $categoria],
                ['est_tipo_servicio' => 1],
            );

            Servicio::withTrashed()->firstOrCreate(
                ['nom_servicio' => $nombre, 'id_tipo_servicio' => $tipo->id_tipo_servicio],
                [
                    'des_servicio' => $descripcion,
                    'dur_min_servicio' => $duracion,
                    'prc_servicio' => $precio,
                    'est_servicio' => 1,
                ],
            );
        }
    }
}
