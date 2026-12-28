<?php

namespace App\Http\Middleware;

use App\AdminLTE\Filters\ModuleFilter;
use App\Models\Usuario;
use App\Support\Auditoria\FiltroPeticiones;
use Closure;
use Illuminate\Http\Request;

class SincronizarModuloActivo
{
    private const MAPA_MODULO_FORMATO = [
        'administracion' => 'administracion',
        'comedor'        => 'comedor',
        'salud'          => 'salud',
        'psicologia'     => 'psicologia',
        'deportes'       => 'deporte',
        'deporte'        => 'deporte',
        'becas'          => 'beca',
        'beca'           => 'beca',
        'transporte'     => 'transporte',
    ];

    public function handle(Request $request, Closure $next)
    {
        if (! $request->isMethod('GET') || $request->expectsJson() || $request->ajax()) {
            return $next($request);
        }

        $usuario = $request->user();
        if (! $usuario instanceof Usuario || ! $request->hasSession()) {
            return $next($request);
        }

        $ruta = $request->route()?->getName();
        $path = trim($request->path(), '/');

        // Rutas neutrales donde el usuario elige módulo o usa funciones transversales
        if (
            $path === ''
            || $path === 'home'
            || str_starts_with($path, 'admin/modulos')
            || str_starts_with($path, 'mensajes')
            || str_starts_with($path, 'profile')
            || str_starts_with($path, 'livewire/')
            || $ruta === 'admin.modulos.seleccionar'
            || $ruta === 'admin.modulos.cambiar'
        ) {
            return $next($request);
        }

        (new ModuleFilter())->asegurarSesion($usuario->id_use ?? $usuario->id);
        $permitidos = session('modulos_permitidos', []);
        if (empty($permitidos)) {
            return $next($request);
        }

        $candidatos = $this->inferirModulos($request, $path);
        if (empty($candidatos)) {
            return $next($request);
        }

        $validos = array_values(array_intersect($candidatos, $permitidos));
        if (empty($validos)) {
            return $next($request);
        }

        $actual = session('modulo_activo');
        if (! $actual || ! in_array($actual, $validos, true)) {
            session(['modulo_activo' => $validos[0]]);
        }

        return $next($request);
    }

    private function inferirModulos(Request $request, string $path): array
    {
        // 1. Formatos de documentos por módulo explícito
        if (preg_match('#^admin/formatos-documentos/modulo/([a-z0-9_-]+)#i', $path, $m)) {
            $key = self::MAPA_MODULO_FORMATO[strtolower($m[1])] ?? null;
            return $key ? [$key] : [];
        }

        // 2. Prefijos directos por módulo
        if (str_starts_with($path, 'admin/psicologia')) {
            return ['psicologia'];
        }
        if (str_starts_with($path, 'admin/salud') || str_starts_with($path, 'admin/enfermedades') || str_starts_with($path, 'admin/consultas')) {
            return ['salud'];
        }
        if (str_starts_with($path, 'admin/deportes')) {
            return ['deporte'];
        }
        if (str_starts_with($path, 'admin/becas')) {
            return ['beca'];
        }
        if (str_starts_with($path, 'admin/transporte') || str_starts_with($path, 'admin/viajes') || str_starts_with($path, 'admin/bus-viajes')) {
            return ['transporte'];
        }
        if (
            str_starts_with($path, 'admin/comedor')
            || str_starts_with($path, 'admin/admin/comedor')
            || str_starts_with($path, 'admin/maestros/recetas')
            || str_starts_with($path, 'admin/maestros/receta_ingredientes')
            || str_starts_with($path, 'admin/movimientos/registro_comida')
            || str_starts_with($path, 'admin/movimientos/registro_diario')
        ) {
            return ['comedor'];
        }

        // Rutas compartidas entre Comedor y Administración (preserva el módulo si ya está activo)
        if (
            str_starts_with($path, 'admin/movimientos/lotes')
            || str_starts_with($path, 'admin/maestros/productos')
            || str_starts_with($path, 'admin/maestros/categorias')
        ) {
            return ['comedor', 'administracion'];
        }

        if (
            str_starts_with($path, 'admin/configuracion')
            || str_starts_with($path, 'admin/movimientos/compras')
            || str_starts_with($path, 'admin/movimientos/historial_movimientos')
            || str_starts_with($path, 'admin/movimientos/sedes_lotes')
            || str_starts_with($path, 'admin/maestros/')
            || str_starts_with($path, 'admin/estado')
            || str_starts_with($path, 'admin/municipio')
            || str_starts_with($path, 'admin/localidad')
        ) {
            return ['administracion'];
        }

        // 3. Respaldo automático usando el mapa de permisos del sistema
        return array_values(array_filter(FiltroPeticiones::modulosInferidos($request)));
    }
}
