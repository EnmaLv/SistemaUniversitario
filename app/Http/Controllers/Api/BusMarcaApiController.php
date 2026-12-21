<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BusMarca;
use App\Models\BusModelo;
use App\Support\Transporte\FormatoApiTransporte;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BusMarcaApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = BusMarca::orderBy('nombre_mav');

        if ($request->has('estado')) {
            $query->where('status_id', $request->boolean('estado') ? 1 : 2);
        }

        $marcas = $query->get()->map(fn ($marca) => FormatoApiTransporte::marca($marca))->values();

        return response()->json([
            'success' => true,
            'data'    => $marcas,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->normalizarNombre($request);

        $validated = $request->validate([
            'nombre' => 'required|string|max:100|unique:marca_vehiculo,nombre_mav,NULL,id_mav,deleted_at,NULL',
        ]);

        if ($this->existeNombre($validated['nombre'])) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe una marca con ese nombre.',
            ], 422);
        }

        try {
            $marca = BusMarca::create([
                'nombre_mav' => $validated['nombre'],
                'status_id'  => 1,
            ]);
        } catch (QueryException $e) {
            if ($this->esErrorUnico($e)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ya existe una marca con ese nombre.',
                ], 422);
            }
            throw $e;
        }

        return response()->json([
            'success' => true,
            'message' => 'Marca creada correctamente.',
            'data'    => FormatoApiTransporte::marca($marca->refresh()),
        ], 201);
    }

    public function show(BusMarca $marca): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => FormatoApiTransporte::marca($marca),
        ]);
    }

    public function update(Request $request, BusMarca $marca): JsonResponse
    {
        $this->normalizarNombre($request);

        $validated = $request->validate([
            'nombre' => "required|string|max:100|unique:marca_vehiculo,nombre_mav,{$marca->id_mav},id_mav,deleted_at,NULL",
        ]);

        if ($this->existeNombre($validated['nombre'], $marca->id_mav)) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe una marca con ese nombre.',
            ], 422);
        }

        try {
            $marca->update([
                'nombre_mav' => $validated['nombre'],
            ]);
        } catch (QueryException $e) {
            if ($this->esErrorUnico($e)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ya existe una marca con ese nombre.',
                ], 422);
            }
            throw $e;
        }

        return response()->json([
            'success' => true,
            'message' => 'Marca actualizada correctamente.',
            'data'    => FormatoApiTransporte::marca($marca->fresh()),
        ]);
    }

    public function toggle(BusMarca $marca): JsonResponse
    {
        $activar = (int) $marca->status_id !== 1;

        if (! $activar && BusModelo::where('mav_id', $marca->id_mav)->where('status_id', 1)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede inactivar: esta marca tiene modelos activos asociados.',
            ], 422);
        }

        $marca->update(['status_id' => $activar ? 1 : 2]);

        return response()->json([
            'success' => true,
            'message' => $activar ? 'Marca activada.' : 'Marca desactivada.',
            'data'    => FormatoApiTransporte::marca($marca->fresh()),
        ]);
    }

    private function normalizarNombre(Request $request): void
    {
        if (is_string($request->input('nombre'))) {
            $request->merge(['nombre' => ucfirst(trim($request->input('nombre')))]);
        }
    }

    private function existeNombre(string $nombre, ?int $excludeId = null): bool
    {
        return BusMarca::whereRaw('LOWER(nombre_mav) = ?', [mb_strtolower($nombre)])
            ->when($excludeId !== null, fn ($q) => $q->where('id_mav', '!=', $excludeId))
            ->exists();
    }

    private function esErrorUnico(QueryException $e): bool
    {
        $state = $e->errorInfo[0] ?? '';

        return $state === '23505' || $state === '23000';
    }
}
