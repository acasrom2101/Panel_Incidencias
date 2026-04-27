<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use App\Services\IncidenciaService;

/**
 * Controlador para las operaciones realcionadas con las incidencias.
 */
class IncidenciaController extends Controller
{
    protected $incidenciaService;

    /**
     * Constructor
     */
    public function __construct(IncidenciaService $service)
    {
        $this->incidenciaService = $service;
    }

    /**
     * Permite crear y registrar una nueva incidencia
     */
    public function store(Request $request)
    {
        $request->validate([
            'origen' => 'required|string|in:MantisBT,Redmine',
            'titulo' => 'required|string',
            'descripcion' => 'required|string',
            'prioridad' => 'required|string',
            'categoria' => 'required|string',
            'visibilidad' => 'required|string|in:publica,privada'
        ]);

        $exito = false;

        if ($request->origen === 'MantisBT') {
            //Formato para la API de MantisBT
            $response = Http::withHeaders(['Authorization' => env('MANTIS_API_TOKEN')])
                ->post(env('MANTIS_URL') . '/api/rest/issues', [
                    'summary' => $request->titulo,
                    'description' => $request->descripcion,
                    'project' => ['id' => 1],
                    'category' => ['name' => 'General'],
                    'priority' => ['name' => $this->traducirPrioridadMantis($request->prioridad)],
                    'view_state' => ['name' => $request->visibilidad === 'privada' ? 'private' : 'public']
                ]);
            $exito = $response->successful();
        } else {
            //Formato para la API de Redmine
            $response = Http::withHeaders(['X-Redmine-API-Key' => env('REDMINE_API_KEY')])
                ->post(env('REDMINE_URL') . '/issues.json', [
                    'issue' => [
                        'project_id' => 1,
                        'subject' => $request->titulo,
                        'description' => $request->descripcion,
                        'priority_id' => $this->traducirPrioridadRedmine($request->prioridad),
                        'is_private' => $request->visibilidad === 'privada'
                    ]
                ]);
            $exito = $response->successful();
        }

        if ($exito) {
            $this->incidenciaService->sincronizarAhora(); //Una vez se haya creado la incidencia, recargamos las incidencias en la caché
            return response()->json(['mensaje' => 'Incidencia creada con éxito en ' . $request->origen], 201);
        }

        return response()->json([
            'mensaje' => 'Error al crear en la API externa',
            'detalle_api_externa' => $response->body()
        ], $response->status());
    }

    /**
     * Permite marcar una incidencia como resuelta
     */
    public function resolver(Request $request, $id)
    {
        $request->validate(['origen' => 'required|string|in:MantisBT,Redmine']);
        $exito = false;

        if ($request->origen === 'MantisBT') {
            $response = Http::withHeaders(['Authorization' => env('MANTIS_API_TOKEN')])
                ->patch(env('MANTIS_URL') . '/api/rest/issues/' . $id, [
                    'status' => ['name' => 'resolved']
                ]);
            $exito = $response->successful();
        } else {
            $response = Http::withHeaders(['X-Redmine-API-Key' => env('REDMINE_API_KEY')])
                ->put(env('REDMINE_URL') . '/issues/' . $id . '.json', [
                    'issue' => ['status_id' => 3]
                ]);
            $exito = $response->successful();
        }

        if ($exito) {
            $this->incidenciaService->sincronizarAhora(); //Una vez se haya cerrado la incidencia, recargamos las incidencias en la caché
            return response()->json(['mensaje' => 'Incidencia marcada como resuelta'], 200);
        }

        return response()->json(['mensaje' => 'Error al actualizar estado'], 500);
    }

    /**
     * Permite editar una incidencia en MantisBT y Redmine usando los datos de Angular
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'origen' => 'required|string|in:MantisBT,Redmine',
            'titulo' => 'required|string',
            'descripcion' => 'required|string',
            'estado' => 'required|string',
            'prioridad' => 'required|string',
            'categoria' => 'required|string',
            'visibilidad' => 'required|string|in:publica,privada'
        ]);

        $exito = false;

        if ($request->origen === 'MantisBT') {
            //MantisBT usa PATCH
            $response = Http::withHeaders(['Authorization' => env('MANTIS_API_TOKEN')])
                ->patch(env('MANTIS_URL') . '/api/rest/issues/' . $id, [
                    'summary' => $request->titulo,
                    'description' => $request->descripcion,
                    'status' => ['name' => $this->traducirEstadoMantis($request->estado)],
                    'priority' => ['name' => $this->traducirPrioridadMantis($request->prioridad)],
                    'category' => ['name' => $request->categoria],
                    'view_state' => ['name' => $request->visibilidad === 'privada' ? 'private' : 'public']
                ]);
            $exito = $response->successful();
        } else {
            //Redmine usa PUT
            $response = Http::withHeaders(['X-Redmine-API-Key' => env('REDMINE_API_KEY')])
                ->put(env('REDMINE_URL') . '/issues/' . $id . '.json', [
                    'issue' => [
                        'subject' => $request->titulo,
                        'description' => $request->descripcion,
                        'status_id' => $this->traducirEstadoRedmine($request->estado),
                        'priority_id' => $this->traducirPrioridadRedmine($request->prioridad),
                        'is_private' => $request->visibilidad === 'privada'
                    ]
                ]);
            $exito = $response->successful();
        }

        if ($exito) {
            $this->incidenciaService->sincronizarAhora(); //Forzamos recarga
            return response()->json(['mensaje' => 'Incidencia actualizada correctamente'], 200);
        }

        return response()->json([
            'mensaje' => 'Error al actualizar en la API externa',
            'detalle_api_externa' => $response->body()
        ], $response->status());
    }

    /**
     * Función diccionario para obtener las prioridades de MantisBT
     */
    private function traducirPrioridadMantis($prioridad) {
        $mapa = ['Baja' => 'low', 'Normal' => 'normal', 'Alta' => 'high', 'Urgente' => 'urgent'];
        return $mapa[$prioridad] ?? 'normal';
    }

    /**
     * Función diccionario para obtener las prioridades de Redmine
     */
    private function traducirPrioridadRedmine($prioridad) {
        //IDs por defecto en Redmine: 1=Baja, 2=Normal, 3=Alta, 4=Urgente, 5=Inmediata
        $mapa = ['Baja' => 1, 'Normal' => 2, 'Alta' => 3, 'Urgente' => 4];
        return $mapa[$prioridad] ?? 2;
    }

    /**
     * Función diccionario para obtener los estados de MantisBT
     */
    private function traducirEstadoMantis($estado) {
        //Mantis suele usar: new, feedback, acknowledged, confirmed, assigned, resolved, closed
        $mapa = ['Nueva' => 'new', 'Asignada' => 'assigned', 'Resuelta' => 'resolved', 'Cerrada' => 'closed'];
        return $mapa[$estado] ?? 'new';
    }

    /**
     * Función diccionario para obtener los estados de Redmine
     */
    private function traducirEstadoRedmine($estado) {
        //IDs por defecto en Redmine: 1=Nueva, 2=En curso, 3=Resuelta, 4=Feedback, 5=Cerrada
        $mapa = ['Nueva' => 1, 'Asignada' => 2, 'Resuelta' => 3, 'Cerrada' => 5];
        return $mapa[$estado] ?? 1;
    }
}