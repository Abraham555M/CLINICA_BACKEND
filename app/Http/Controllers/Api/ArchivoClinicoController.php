<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ArchivoClinico\ActualizarArchivoClinicoRequest;
use App\Http\Requests\ArchivoClinico\ListarArchivosPacienteRequest;
use App\Http\Requests\ArchivoClinico\SubirArchivoClinicoRequest;
use App\Http\Resources\ArchivoClinicoResource;
use App\Models\ArchivoClinico;
use App\Models\Consulta;
use App\Models\Paciente;
use App\Services\AuditoriaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ArchivoClinicoController extends Controller
{
    public function listarPorConsulta(int $id_consulta): JsonResponse
    {
        $consulta = Consulta::with('reserva.paciente')->findOrFail($id_consulta);

        Gate::authorize('viewForConsulta', [ArchivoClinico::class, $consulta]);

        $archivos = ArchivoClinico::with([
            'consulta.reserva.doctor.usuario',
        ])
            ->where('id_consulta', $consulta->id_consulta)
            ->orderByDesc('fch_crg_archivo')
            ->orderByDesc('id_archivo_clinico')
            ->get();

        return $this->successResponse(
            ArchivoClinicoResource::collection($archivos),
            'Archivos clínicos de la consulta obtenidos correctamente.'
        );
    }

    public function listarPorPaciente(ListarArchivosPacienteRequest $request, int $id_paciente): JsonResponse
    {
        $paciente = Paciente::findOrFail($id_paciente);

        Gate::authorize('viewForPaciente', [ArchivoClinico::class, $paciente]);

        $filtros = $request->validated();

        $query = ArchivoClinico::with([
            'consulta.reserva.doctor.usuario',
        ])
            ->porPaciente($paciente->id_paciente);

        if (! empty($filtros['tip_archivo'])) {
            $query->where('tip_archivo', $filtros['tip_archivo']);
        }

        if (! empty($filtros['id_consulta'])) {
            $query->where('id_consulta', (int) $filtros['id_consulta']);
        }

        if (! empty($filtros['fecha_desde'])) {
            $query->whereDate('fch_crg_archivo', '>=', $filtros['fecha_desde']);
        }

        if (! empty($filtros['fecha_hasta'])) {
            $query->whereDate('fch_crg_archivo', '<=', $filtros['fecha_hasta']);
        }

        $archivos = $query
            ->orderByDesc('fch_crg_archivo')
            ->orderByDesc('id_archivo_clinico')
            ->paginate($request->integer('per_page', 20));

        return $this->paginatedResponse(
            $archivos,
            ArchivoClinicoResource::class,
            'Archivos clínicos del paciente obtenidos correctamente.'
        );
    }

    public function obtenerArchivo(int $id_archivo_clinico): JsonResponse
    {
        $archivo = ArchivoClinico::with([
            'consulta.reserva.paciente',
            'consulta.reserva.doctor.usuario',
        ])->findOrFail($id_archivo_clinico);

        Gate::authorize('view', $archivo);

        return $this->successResponse(
            new ArchivoClinicoResource($archivo),
            'Detalle del archivo clínico obtenido correctamente.'
        );
    }

    public function descargarArchivo(int $id_archivo_clinico)
    {
        $archivo = ArchivoClinico::with('consulta.reserva.paciente')->findOrFail($id_archivo_clinico);

        Gate::authorize('view', $archivo);

        $ruta = $archivo->url_archivo;
        abort_unless(
            $ruta
            && preg_match('#^archivos-clinicos/consulta-\d+/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp|pdf)$#i', $ruta)
            && Storage::disk('local')->exists($ruta),
            404,
            'El archivo clínico solicitado no se encuentra disponible.'
        );

        $ext = pathinfo($ruta, PATHINFO_EXTENSION);
        $baseNombre = Str::slug(pathinfo($archivo->nom_archivo, PATHINFO_FILENAME)) ?: 'archivo-clinico-'.$archivo->id_archivo_clinico;
        $nombreDescarga = $baseNombre.'.'.$ext;

        return Storage::disk('local')->download($ruta, $nombreDescarga);
    }

    public function subirArchivo(SubirArchivoClinicoRequest $request): JsonResponse
    {
        $data = $request->validated();
        $file = $request->file('archivo');
        $rutaGuardada = null;

        try {
            $archivo = DB::transaction(function () use ($data, $file, &$rutaGuardada) {
                $consulta = Consulta::with('reserva')->whereKey($data['id_consulta'])->lockForUpdate()->firstOrFail();

                if ($consulta->estaAnulada()) {
                    throw ValidationException::withMessages([
                        'id_consulta' => 'No se pueden adjuntar archivos a una consulta anulada.',
                    ]);
                }

                Gate::authorize('manageForConsulta', [ArchivoClinico::class, $consulta]);

                $directorio = 'archivos-clinicos/consulta-'.$consulta->id_consulta;
                $rutaGuardada = $file->store($directorio, 'local');
                abort_unless($rutaGuardada, 500, 'No se pudo almacenar el archivo clínico.');

                $nombreVisible = ! empty($data['nom_archivo'])
                    ? trim($data['nom_archivo'])
                    : Str::limit(trim($file->getClientOriginalName()), 180, '');

                $registro = ArchivoClinico::create([
                    'id_consulta' => $consulta->id_consulta,
                    'nom_archivo' => $nombreVisible,
                    'url_archivo' => $rutaGuardada,
                    'tip_archivo' => $data['tip_archivo'],
                    'des_archivo' => isset($data['des_archivo']) ? trim($data['des_archivo']) : null,
                    'tam_archivo' => $file->getSize(),
                    'mime_archivo' => $file->getClientMimeType(),
                    'fch_crg_archivo' => now()->toDateString(),
                ]);

                app(AuditoriaService::class)->registrar(
                    $registro,
                    'SUBIR_ARCHIVO_CLINICO',
                    nuevo: [
                        'nom_archivo' => $registro->nom_archivo,
                        'tip_archivo' => $data['tip_archivo'],
                        'tam_archivo' => $registro->tam_archivo,
                    ]
                );

                return $registro;
            }, 3);
        } catch (\Throwable $e) {
            if ($rutaGuardada && Storage::disk('local')->exists($rutaGuardada)) {
                Storage::disk('local')->delete($rutaGuardada);
            }
            throw $e;
        }

        $archivo->load([
            'consulta.reserva.doctor.usuario',
        ]);

        return $this->successResponse(
            new ArchivoClinicoResource($archivo),
            'Archivo clínico cargado con éxito.',
            201
        );
    }

    public function actualizarArchivo(ActualizarArchivoClinicoRequest $request, int $id_archivo_clinico): JsonResponse
    {
        $data = $request->validated();

        $archivo = DB::transaction(function () use ($id_archivo_clinico, $data) {
            $archivo = ArchivoClinico::with('consulta.reserva')
                ->whereKey($id_archivo_clinico)
                ->lockForUpdate()
                ->firstOrFail();

            $consulta = $archivo->consulta;

            if (! $consulta || $consulta->estaAnulada()) {
                throw ValidationException::withMessages([
                    'id_consulta' => 'No se pueden modificar archivos de una consulta anulada.',
                ]);
            }

            Gate::authorize('manageForConsulta', [ArchivoClinico::class, $consulta]);

            $payload = [];
            if (array_key_exists('nom_archivo', $data)) {
                $payload['nom_archivo'] = trim($data['nom_archivo']);
            }
            if (array_key_exists('tip_archivo', $data)) {
                $payload['tip_archivo'] = $data['tip_archivo'];
            }
            if (array_key_exists('des_archivo', $data)) {
                $payload['des_archivo'] = is_string($data['des_archivo']) ? trim($data['des_archivo']) : null;
            }

            if (! empty($payload)) {
                $archivo->update($payload);
            }

            return $archivo;
        }, 3);

        $archivo->load([
            'consulta.reserva.doctor.usuario',
        ]);

        return $this->successResponse(
            new ArchivoClinicoResource($archivo),
            'Metadatos del archivo clínico actualizados con éxito.'
        );
    }

    public function eliminarArchivo(int $id_archivo_clinico): JsonResponse
    {
        DB::transaction(function () use ($id_archivo_clinico) {
            $archivo = ArchivoClinico::with('consulta.reserva')
                ->whereKey($id_archivo_clinico)
                ->lockForUpdate()
                ->firstOrFail();

            $consulta = $archivo->consulta;

            if (! $consulta || $consulta->estaAnulada()) {
                throw ValidationException::withMessages([
                    'id_consulta' => 'No se pueden eliminar archivos de una consulta anulada.',
                ]);
            }

            Gate::authorize('manageForConsulta', [ArchivoClinico::class, $consulta]);

            $archivo->delete();
        }, 3);

        return $this->successResponse(null, 'Archivo clínico eliminado correctamente.');
    }
}