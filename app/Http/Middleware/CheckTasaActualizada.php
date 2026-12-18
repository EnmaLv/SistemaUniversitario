<?php

namespace App\Http\Middleware;

use App\Support\Inventario\ServicioTasaDolar;
use Closure;

class CheckTasaActualizada
{
    public function handle($request, Closure $next)
    {
        if (! auth()->check()) {
            return $next($request);
        }

        if (
            $request->routeIs('productos.actualizar.tasa') ||
            $request->routeIs('tasa.ignorar') ||
            $request->routeIs('logout') ||
            $request->routeIs('login') ||
            $request->routeIs('register') ||
            $request->routeIs('password.*')
        ) {
            return $next($request);
        }

        ServicioTasaDolar::asegurarActualizadaHoy();
        session()->forget(['tasa_pendiente', 'tasa_obligatoria']);

        return $next($request);
    }
}
