<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\IncidenciaService;

/**
 * Clase para ejecutar la sincronización con MantisBT y Redmine
 */
class SyncIncidencias extends Command
{
    //Al ejecutar php artisan app:sync-incidencias permite forzar la sincronización. Si no, se ejecutará cada 10 minutos con el schedule de console.php
    protected $signature = 'app:sync-incidencias';
    protected $description = 'Sincroniza manualmente las incidencias desde MantisBT y Redmine';

    /**
     * Contacta con IncidenciasService para forzar la sincronización.
     */
    public function handle(IncidenciaService $service)
    {
        $this->info('Iniciando la sincronización manual de incidencias...');

        try {
            $service->sincronizarAhora();
            $this->info('¡Sincronización completada con éxito! La caché ha sido actualizada.');
        } catch (\Exception $e) {
            $this->error('Hubo un error durante la sincronización: ' . $e->getMessage());
        }
    }
}