<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Models\BusGpsLog;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function () {
    BusGpsLog::withTrashed()->where('created_at', '<', now()->subDays(30))->forceDelete();
})->daily();

Schedule::command('deportes:marcar-vencidos')->hourly()->withoutOverlapping();

Artisan::command('tasa:actualizar', function () {
    $tasa = \App\Support\Inventario\ServicioTasaDolar::forzarActualizacion();
    if ($tasa) {
        $this->info('Tasa oficial actualizada: ' . $tasa->promedio_tca . ' Bs (' . $tasa->fecha_vigencia_tca . ')');
    } else {
        $this->warn('No se pudo obtener la tasa del dólar en este momento.');
    }
})->purpose('Actualiza la tasa oficial del dólar y recalcula los precios en bolívares');

Schedule::command('tasa:actualizar')->dailyAt('07:00')->withoutOverlapping();
