<?php

namespace App\Support\Permisos;

use App\Models\Modulo;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\Vista;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class SincronizadorPermisos
{
    public static function sincronizar(array $clavesExtra = []): array
    {
        $catalogo     = static::catalogoVistas($clavesExtra);
        $rutas        = static::rutasRegistradas();
        $creadas      = 0;
        $permisosNew  = 0;

        DB::transaction(function () use ($catalogo, $rutas, &$creadas, &$permisosNew) {
            $vistasExistentes = Vista::withTrashed()->get()->keyBy('key_vis');
            $permisosExistentes = Permiso::withTrashed()->get()->keyBy(fn ($p) => $p->vis_id . ':' . $p->accion_pmi);

            foreach ($catalogo as $clave => $datos) {
                $vista = $vistasExistentes->get($clave) ?? new Vista(['key_vis' => $clave]);

                if (! $vista->exists) {
                    $creadas++;
                }

                $vista->nombre_vis = $datos['nombre'];
                $vista->orden_vis  = $datos['orden'];
                if ($datos['modulo_id'] !== null || ! $vista->exists) {
                    $vista->mod_id = $datos['modulo_id'];
                }
                if (! $vista->exists || $vista->isDirty()) {
                    $vista->save();
                }

                foreach (static::accionesDeVista($clave, $rutas) as $accion) {
                    $llavePermiso = $vista->id_vis . ':' . $accion;
                    $permiso = $permisosExistentes->get($llavePermiso) ?? new Permiso([
                        'vis_id'     => $vista->id_vis,
                        'accion_pmi' => $accion,
                    ]);

                    if (! $permiso->exists) {
                        $permisosNew++;
                    }

                    $permiso->nombre_pmi   = "{$clave}.{$accion}";
                    $permiso->etiqueta_pmi = ResolutorAccion::etiqueta($accion) . ' · ' . $vista->nombre_vis;
                    $permiso->mod_id       = $vista->mod_id;
                    if (! $permiso->exists || $permiso->isDirty()) {
                        $permiso->save();
                    }
                }
            }

            static::otorgarTodoASuperAdmins();
        });

        VersionPermisos::invalidar();

        return ['vistas_nuevas' => $creadas, 'permisos_nuevos' => $permisosNew];
    }

    public static function otorgarTodoASuperAdmins(): void
    {
        $todos = Permiso::pluck('id_pmi')->all();
        if (empty($todos)) {
            return;
        }

        $superAdmins = array_map('mb_strtolower', config('permisos.roles_superadmin', []));
        if (empty($superAdmins)) {
            return;
        }

        Rol::query()
            ->where(function ($q) use ($superAdmins) {
                $q->whereIn(DB::raw('LOWER(nombre_rol)'), $superAdmins)
                    ->orWhereIn(DB::raw('LOWER(slug_rol)'), $superAdmins);
            })
            ->get()
            ->each(fn ($rol) => $rol->permisos()->syncWithoutDetaching($todos));
    }

    protected static function catalogoVistas(array $clavesExtra): array
    {
        $grupoModulo = config('permisos.grupo_modulo', []);
        $modulos     = Modulo::pluck('id_mod', 'key_mod')->all();
        $obsoletas   = config('permisos.claves_obsoletas', []);
        $vistas      = [];
        $orden       = 0;

        foreach (config('menu_permissions', []) as $grupo => $definicion) {
            $moduloKey = $grupoModulo[$grupo] ?? null;
            foreach ($definicion['items'] ?? [] as $clave => $etiqueta) {
                if (isset($vistas[$clave])) {
                    continue;
                }
                $vistas[$clave] = [
                    'nombre'    => $etiqueta,
                    'modulo_id' => $moduloKey ? ($modulos[$moduloKey] ?? null) : null,
                    'orden'     => $orden++,
                ];
            }
        }

        foreach (array_keys(config('menu_routes', [])) as $clave) {
            if (! isset($vistas[$clave])) {
                $vistas[$clave] = [
                    'nombre'    => Str::headline($clave),
                    'modulo_id' => null,
                    'orden'     => $orden++,
                ];
            }
        }

        foreach ($clavesExtra as $clave) {
            if (! is_string($clave) || $clave === '' || isset($vistas[$clave]) || in_array($clave, $obsoletas, true)) {
                continue;
            }
            $vistas[$clave] = [
                'nombre'    => $clave,
                'modulo_id' => null,
                'orden'     => $orden++,
            ];
        }

        return $vistas;
    }

    protected static function rutasRegistradas(): Collection
    {
        return collect(Route::getRoutes()->getRoutes())
            ->map(fn ($ruta) => [
                'nombre' => $ruta->getName(),
                'uri'    => $ruta->uri(),
                'metodo' => collect($ruta->methods())->first(fn ($m) => $m !== 'HEAD') ?? 'GET',
            ])
            ->filter(fn ($ruta) => ! empty($ruta['nombre']))
            ->values();
    }

    protected static function accionesDeVista(string $clave, Collection $rutas): array
    {
        if ($rutas->isEmpty()) {
            return ResolutorAccion::acciones();
        }

        $patrones = (array) (config('menu_routes', [])[$clave] ?? [$clave]);
        $acciones = ['ver'];

        foreach ($rutas as $ruta) {
            if (Str::is($patrones, $ruta['nombre']) || Str::is($patrones, $ruta['uri'])) {
                $acciones[] = ResolutorAccion::desdeRuta($ruta['nombre'], $ruta['metodo']);
            }
        }

        return array_values(array_intersect(ResolutorAccion::acciones(), array_unique($acciones)));
    }
}
