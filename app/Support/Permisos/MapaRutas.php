<?php

namespace App\Support\Permisos;

use App\Models\Vista;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class MapaRutas
{
    protected static ?array $patronesCache = null;

    public static function patrones(): array
    {
        if (static::$patronesCache !== null) {
            return static::$patronesCache;
        }

        $clave = 'permisos.mapa_rutas_v' . VersionPermisos::actual();

        return static::$patronesCache = Cache::remember($clave, 600, function (): array {
            $mapa = [];
            foreach (config('menu_routes', []) as $vista => $patrones) {
                $mapa[$vista] = (array) $patrones;
            }

            foreach (Vista::where('status_id', 1)->pluck('key_vis') as $claveVista) {
                if (! isset($mapa[$claveVista])) {
                    $mapa[$claveVista] = [$claveVista];
                }
            }

            return $mapa;
        });
    }

    public static function patronesDe(string $vista): array
    {
        return static::patrones()[$vista] ?? [$vista];
    }

    public static function vistasDeRuta(?string $nombreRuta, string $path): array
    {
        $path = ltrim($path, '/');
        $vistas = [];

        foreach (static::patrones() as $vista => $patrones) {
            foreach ($patrones as $patron) {
                if (Str::is($patron, $path) || ($nombreRuta && Str::is($patron, $nombreRuta))) {
                    $vistas[] = $vista;
                    break;
                }
            }
        }

        return $vistas;
    }

    public static function esLibre(?string $nombreRuta, string $path): bool
    {
        $path = ltrim($path, '/');

        return in_array($path, config('permisos.rutas_libres.paths', []), true)
            || ($nombreRuta && in_array($nombreRuta, config('permisos.rutas_libres.nombres', []), true));
    }

    public static function limpiar(): void
    {
        static::$patronesCache = null;
        Cache::forget('permisos.mapa_rutas_v' . VersionPermisos::actual());
    }
}
