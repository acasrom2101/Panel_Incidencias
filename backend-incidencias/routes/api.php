<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Cache;
use App\Http\Controllers\IncidenciaController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/incidencias', function () {
    if (!Cache::has('incidencias_globales')) {
        return response()->json([
            'mensaje' => 'Sincronizando datos, por favor espere y recargue.',
            'data' => []
        ], 202); 
    }

    //Obtiene los datos seguros
    $incidencias = Cache::get('incidencias_globales');

    return response()->json([
        'mensaje' => 'Éxito',
        'data' => $incidencias
    ], 200);
});

Route::post('/incidencias', [IncidenciaController::class, 'store']);
Route::put('/incidencias/{id}/resolver', [IncidenciaController::class, 'resolver']);
Route::put('/incidencias/{id}', [IncidenciaController::class, 'update']);

Route::get('/stats', function () {
    return response()->json([
        'diez_minutos' => Cache::get('stats_10min', ['nuevas' => 0, 'urgentes' => 0, 'cerradas' => 0]),
        'globales' => [
            'total_creadas' => DB::table('stats')->where('clave', 'total_creadas')->value('valor') ?? 0,
            'total_cerradas' => DB::table('stats')->where('clave', 'total_cerradas')->value('valor') ?? 0,
            // ...
        ]
    ]);
});