<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sede;
use App\Support\Sedes\SedeActiva;
use Illuminate\Http\JsonResponse;

class SedeApiController extends Controller
{
    public function index(): JsonResponse
    {
        $query = Sede::query()
            ->where('status_id', Sede::STATUS_ACTIVO)
            ->orderBy('nombre_sed', 'asc');

        $sedeId = SedeActiva::id();
        if ($sedeId !== null) {
            $query->where('id_sed', $sedeId);
        }

        $sedes = $query
            ->get(['id_sed', 'nombre_sed'])
            ->map(fn (Sede $sede) => [
                'id'     => (int) $sede->id_sed,
                'nombre' => $sede->nombre_sed,
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data'    => $sedes,
        ]);
    }
}
