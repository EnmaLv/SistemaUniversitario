<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BusModelo;
use App\Models\BusVehiculo;
use App\Support\Transporte\FormatoApiTransporte;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BusModeloApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = BusModelo::with('busMarca')->orderBy('nombre_mov');

        if ($request->filled('marca_id')) {
            $query->where('mav_id', $request->integer('marca_id'));
        }

        if ($request->filled('estado')) {
            $query->where('status_id', $request->boolean('estado') ? 1 : 2);
        }

        $modelos = $query->get()->map(fn ($modelo) => FormatoApiTransporte::modelo($modelo))->values();

        return response()->json(['success' => true, 'data' => $modelos]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->normalizarNombre($request);

        $validated = $request->validate([
            'marca_id' => 'required|integer|exists:marca_vehiculo,id_mav,deleted_at,NULL',
            'nombre'   => 'required|string|max:100',
        ]);

        if ($this->existeModeloEnMarca((int) $validated['marca_id'], $validated['nombre'])) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe ese modelo para esta marca.',
            ], 422);
        }

        try {
            $modelo = BusModelo::create([
                'mav_id'     => $validated['marca_id'],
                'nombre_mov' => $validated['nombre'],
                'status_id'  => 1,
            ]);
        } catch (QueryException $e) {
            if ($this->esErrorUnico($e)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ya existe ese modelo para esta marca.',
                ], 422);
            }
            throw $e;
        }

        return response()->json([
            'success' => true,
            'message' => 'Modelo creado correctamente.',
            'data'    => FormatoApiTransporte::modelo($modelo->refresh()->load('busMarca')),
        ], 201);
    }

    public function show(BusModelo $modelo): JsonResponse
    {
        return response()->json(['success' => true, 'data' => FormatoApiTransporte::modelo($modelo->load('busMarca'))]);
    }

    public function update(Request $request, BusModelo $modelo): JsonResponse
    {
        $this->normalizarNombre($request);

        $validated = $request->validate([
            'marca_id' => 'required|integer|exists:marca_vehiculo,id_mav,deleted_at,NULL',
            'nombre'   => 'required|string|max:100',
        ]);

        if ($this->existeModeloEnMarca((int) $validated['marca_id'], $validated['nombre'], $modelo->id_mov)) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe ese modelo para esta marca.',
            ], 422);
        }

        try {
            $modelo->update([
                'mav_id'     => $validated['marca_id'],
                'nombre_mov' => $validated['nombre'],
            ]);
        } catch (QueryException $e) {
            if ($this->esErrorUnico($e)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ya existe ese modelo para esta marca.',
                ], 422);
            }
            throw $e;
        }

        return response()->json([
            'success' => true,
            'message' => 'Modelo actualizado.',
            'data'    => FormatoApiTransporte::modelo($modelo->fresh()->load('busMarca')),
        ]);
    }

    public function toggle(BusModelo $modelo): JsonResponse
    {
        $activar = (int) $modelo->status_id !== 1;

        if (! $activar && BusVehiculo::todasLasSedes()->where('mov_id', $modelo->id_mov)->where('status_id', 1)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede inactivar: tiene vehículos activos asociados.',
            ], 422);
        }

        $modelo->update(['status_id' => $activar ? 1 : 2]);

        return response()->json([
            'success' => true,
            'message' => $activar ? 'Modelo activado.' : 'Modelo desactivado.',
            'data'    => FormatoApiTransporte::modelo($modelo->fresh()->load('busMarca')),
        ]);
    }

    public function destroy(BusModelo $modelo): JsonResponse
    {
        $eliminado = DB::transaction(function () use ($modelo) {
            $tieneVehiculos = BusVehiculo::todasLasSedes()
                ->where('mov_id', $modelo->id_mov)
                ->lockForUpdate()
                ->exists();

            if ($tieneVehiculos) {
                return false;
            }

            $modelo->delete();

            return true;
        });

        if (! $eliminado) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede eliminar: tiene vehículos asociados.',
            ], 422);
        }

        return response()->json(['success' => true, 'message' => 'Modelo eliminado.']);
    }

    private function normalizarNombre(Request $request): void
    {
        if (is_string($request->input('nombre'))) {
            $request->merge(['nombre' => ucfirst(trim($request->input('nombre')))]);
        }
    }

    private function existeModeloEnMarca(int $marcaId, string $nombre, ?int $excludeId = null): bool
    {
        return BusModelo::where('mav_id', $marcaId)
            ->whereRaw('LOWER(nombre_mov) = ?', [mb_strtolower($nombre)])
            ->when($excludeId !== null, fn ($q) => $q->where('id_mov', '!=', $excludeId))
            ->exists();
    }

    private function esErrorUnico(QueryException $e): bool
    {
        $state = $e->errorInfo[0] ?? '';

        return $state === '23505' || $state === '23000';
    }
}
