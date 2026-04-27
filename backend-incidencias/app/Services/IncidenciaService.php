<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Servicio de backend para recoger las incidencias de MantisBT y Redmine, e incrementar las estadísticas.
 */
class IncidenciaService
{
    /**
     * Conecta con MantisBT y Redmine y recoge las incidencias de las mismas.
     */
    public function sincronizarAhora()
    {
        $incidenciasAntiguas = Cache::get('incidencias_globales', []);
        $idsAntiguos = collect($incidenciasAntiguas)->pluck('id_original')->toArray();

        $incidenciasUnificadas = [];
        $limiteDias = 60;
        $fechaCorte = Carbon::now()->subDays($limiteDias);
        $estadosFinalizados = ['Resuelta', 'Cerrada', 'Resolved', 'Closed'];

        //Obtenemos los datos de MantisBT
        $mantisResponse = Http::withHeaders([
            'Authorization' => env('MANTIS_API_TOKEN')
        ])->get(env('MANTIS_URL') . '/api/rest/issues');

        if ($mantisResponse->successful()) {
            $mantisData = $mantisResponse->json()['issues'] ?? [];
            foreach ($mantisData as $issue) {
                $fechaActualizacion = Carbon::parse($issue['updated_at']);
                $estado = $issue['status']['name'] ?? 'N/A';

                if (in_array($estado, $estadosFinalizados) && $fechaActualizacion->lt($fechaCorte)) {
                    continue;
                }

                $incidenciasUnificadas[] = [
                    'origen' => 'MantisBT',
                    'id_original' => $issue['id'],
                    'titulo' => $issue['summary'],
                    'estado' => $issue['status']['name'] ?? 'N/A',
                    'prioridad' => $issue['priority']['name'] ?? 'Normal',
                    'actualizado' => $issue['updated_at'] ?? null,
                    'asignado' => $issue['handler']['real_name'] ?? ($issue['handler']['name'] ?? 'Sin asignar'),
                    'descripcion' => $issue['description'] ?? 'Sin descripción proporcionada.',
                    'fecha_fin' => $issue['due_date'] ?? 'No especificada',
                    'tiempo_empleado' => 0, 
                    'enlace' => env('MANTIS_URL') . '/view.php?id=' . $issue['id'],
                    'actualizado' => $fechaActualizacion->toDateTimeString(),
                ];
            }
        }

        //Obtenemos los datos de Redmine
        $redmineResponse = Http::withHeaders([
            'X-Redmine-API-Key' => env('REDMINE_API_KEY')
        ])->get(env('REDMINE_URL') . '/issues.json');

        if ($redmineResponse->successful()) {
            $redmineData = $redmineResponse->json()['issues'] ?? [];
            foreach ($redmineData as $issue) {
                $fechaActualizacion = Carbon::parse($issue['updated_on']);
                $estado = $issue['status']['name'] ?? 'N/A';

                if (in_array($estado, $estadosFinalizados) && $fechaActualizacion->lt($fechaCorte)) {
                    continue;
                }

                $incidenciasUnificadas[] = [
                    'origen' => 'Redmine',
                    'id_original' => $issue['id'],
                    'titulo' => $issue['subject'],
                    'estado' => $issue['status']['name'] ?? 'N/A',
                    'prioridad' => $issue['priority']['name'] ?? 'Normal',
                    'actualizado' => $issue['updated_on'] ?? null,
                    'asignado' => $issue['assigned_to']['name'] ?? 'Sin asignar',
                    'descripcion' => $issue['description'] ?? 'Sin descripción proporcionada.',
                    'fecha_fin' => $issue['due_date'] ?? 'No especificada',
                    'tiempo_empleado' => $issue['spent_hours'] ?? 0,
                    'enlace' => env('REDMINE_URL') . '/issues/' . $issue['id'],
                    'actualizado' => $fechaActualizacion->toDateTimeString(),
                ];
            }
        }

        //Guarda en Caché por 10 minutos (600 segundos)
        Cache::put('incidencias_globales', $incidenciasUnificadas, 600);

        //Calcula las estadísticas de los últimos 10 min
        $nuevas = 0;
        $cerradasRecien = 0;
        $urgentesAhora = 0;

        foreach ($incidenciasUnificadas as $inc) {
            if (!in_array($inc['id_original'], $idsAntiguos)) {
                $nuevas++;
                $this->incrementarGlobal('total_creadas');
            }
            
            if ($inc['prioridad'] === 'Urgent' || $inc['prioridad'] === 'Alta') {
                $urgentesAhora++;
            }

            $antigua = collect($incidenciasAntiguas)->firstWhere('id_original', $inc['id_original']);
            if ($antigua && $antigua['estado'] !== 'Cerrada' && $inc['estado'] === 'Cerrada') {
                $cerradasRecien++;
                $this->incrementarGlobal('total_cerradas');
            }
        }

        //Guarda los stats de los últimos 10 min en caché
        Cache::put('stats_10min', ['nuevas' => $nuevas, 'urgentes' => $urgentesAhora, 'cerradas' => $cerradasRecien], 700);

        return $incidenciasUnificadas;
    }

    /**
     * Incrementa las estadísticas globales.
     */
    private function incrementarGlobal($clave)
    {
        $existe = DB::table('stats')->where('clave', $clave)->exists();

        if ($existe) {
            DB::table('stats')->where('clave', $clave)->increment('valor');
        } else {
            DB::table('stats')->insert([
                'clave' => $clave,
                'valor' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}