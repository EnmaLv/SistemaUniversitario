<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BusParada;
use App\Support\Transporte\FormatoApiTransporte;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class BusParadaApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $estado = $request->has('estado')
            ? ($request->boolean('estado') ? 1 : 2)
            : 1;

        $paradas = Cache::remember("api.transporte.paradas.{$estado}", 300, function () use ($estado) {
            return BusParada::orderBy('nombre_ptr')
                ->where('status_id', $estado)
                ->get(['id_ptr', 'nombre_ptr', 'lat_ptr', 'lng_ptr', 'direccion_ptr'])
                ->map(fn ($parada) => FormatoApiTransporte::paradaBasica($parada))
                ->values()
                ->all();
        });

        return response()->json([
            'success' => true,
            'data'    => $paradas,
        ]);
    }
}
