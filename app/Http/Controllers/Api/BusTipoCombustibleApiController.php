<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BusTipoCombustible;
use App\Models\BusVehiculo;
use App\Support\Transporte\FormatoApiTransporte;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BusTipoCombustibleApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = BusTipoCombustible::orderBy('nombre_tcb');

        if ($request->has('estado')) {
            $query->where('status_id', $request->boolean('estado') ? 1 : 2);
        }

        return response()->json([
            'success' => true,
            'data'    => $query->get()->map(fn ($tipo) => FormatoApiTransporte::tipoCombustible($tipo))->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->normalizarNombre($request);

        $validated = $request->validate([
            'nombre'      => 'required|string|max:100|unique:tipo_combustible,nombre_tcb,NULL,id_tcb,deleted_at,NULL',
            'descripcion' => 'nullable|string|max:255',
        ]);

        if ($this->existeNombre($validated['nombre'])) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe un tipo de combustible con ese nombre.',
            ], 422);
        }

        try {
            $tipo = BusTipoCombustible::create([
                'nombre_tcb'      => $validated['nombre'],
                'descripcion_tcb' => $validated['descripcion'] ?? null,
                'status_id'       => 1,
            ]);
        } catch (QueryException $e) {
            if ($this->esErrorUnico($e)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ya existe un tipo de combustible con ese nombre.',
                ], 422);
            }
            throw $e;
        }

        return response()->json([
            'success' => true,
            'message' => 'Tipo de combustible creado correctamente.',
            'data'    => FormatoApiTransporte::tipoCombustible($tipo->refresh()),
        ], 201);
    }

    public function show(BusTipoCombustible $combustible): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => FormatoApiTransporte::tipoCombustible($combustible),
        ]);
    }

    public function update(Request $request, BusTipoCombustible $combustible): JsonResponse
    {
        $this->normalizarNombre($request);

        $validated = $request->validate([
            'nombre'      => "required|string|max:100|unique:tipo_combustible,nombre_tcb,{$combustible->id_tcb},id_tcb,deleted_at,NULL",
            'descripcion' => 'nullable|string|max:255',
        ]);

        if ($this->existeNombre($validated['nombre'], $combustible->id_tcb)) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe un tipo de combustible con ese nombre.',
            ], 422);
        }

        try {
            $combustible->update([
                'nombre_tcb'      => $validated['nombre'],
                'descripcion_tcb' => $validated['descripcion'] ?? null,
            ]);
        } catch (QueryException $e) {
            if ($this->esErrorUnico($e)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ya existe un tipo de combustible con ese nombre.',
                ], 422);
            }
            throw $e;
        }

        return response()->json([
            'success' => true,
            'message' => 'Tipo de combustible actualizado correctamente.',
            'data'    => FormatoApiTransporte::tipoCombustible($combustible->fresh()),
        ]);
    }

    public function toggle(BusTipoCombustible $combustible): JsonResponse
    {
        $activar = (int) $combustible->status_id !== 1;

        if (! $activar && BusVehiculo::todasLasSedes()->where('tcb_id', $combustible->id_tcb)->where('status_id', 1)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede inactivar: tiene vehículos activos asociados.',
            ], 422);
        }

        $combustible->update(['status_id' => $activar ? 1 : 2]);

        return response()->json([
            'success' => true,
            'message' => $activar ? 'Tipo de combustible activado.' : 'Tipo de combustible desactivado.',
            'data'    => FormatoApiTransporte::tipoCombustible($combustible->fresh()),
        ]);
    }

    public function destroy(BusTipoCombustible $combustible): JsonResponse
    {
        $eliminado = DB::transaction(function () use ($combustible) {
            $tieneVehiculos = BusVehiculo::todasLasSedes()
                ->where('tcb_id', $combustible->id_tcb)
                ->lockForUpdate()
                ->exists();

            if ($tieneVehiculos) {
                return false;
            }

            $combustible->delete();

            return true;
        });

        if (! $eliminado) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede eliminar: tiene vehículos asociados.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Tipo de combustible eliminado.',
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
        return BusTipoCombustible::whereRaw('LOWER(nombre_tcb) = ?', [mb_strtolower($nombre)])
            ->when($excludeId !== null, fn ($q) => $q->where('id_tcb', '!=', $excludeId))
            ->exists();
    }

    private function esErrorUnico(QueryException $e): bool
    {
        $state = $e->errorInfo[0] ?? '';

        return $state === '23505' || $state === '23000';
    }
}
