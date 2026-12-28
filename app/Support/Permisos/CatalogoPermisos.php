<?php

namespace App\Support\Permisos;

use App\Models\Vista;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class CatalogoPermisos
{
    public static function agrupado(): Collection
    {
        $clave = 'permisos.catalogo_agrupado_v' . VersionPermisos::actual();

        return Cache::remember($clave, 600, function (): Collection {
            return Vista::with([
                    'modulo',
                    'permisos' => fn ($q) => $q->where('status_id', 1),
                ])
                ->where('status_id', 1)
                ->orderBy('orden_vis')
                ->orderBy('nombre_vis')
                ->get()
                ->filter(fn ($vista) => $vista->permisos->isNotEmpty())
                ->groupBy(fn ($vista) => $vista->modulo->nombre_mod ?? 'General')
                ->sortKeys();
        });
    }
}
