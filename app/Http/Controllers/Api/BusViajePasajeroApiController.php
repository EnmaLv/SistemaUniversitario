<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BusViaje;
use App\Models\Persona;
use App\Models\Usuario;
use App\Models\ViajePasajero;
use App\Services\Transporte\TrazadoRutaService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BusViajePasajeroApiController extends Controller
{
    private const MAX_PROXIMIDAD_METROS = 150.0;

    public function registrar(Request $request, BusViaje $viaje): JsonResponse
    {
        if ($viaje->estado_viaje_vjt !== 'en_curso') {
            return response()->json([
                'success' => false,
                'message' => 'Este viaje no está en curso, no se puede registrar asistencia.',
            ], 422);
        }

        $validated = $request->validate([
            'cedula'        => ['nullable', 'string', 'max:20'],
            'bus_parada_id' => ['nullable', 'integer', 'exists:parada_transporte,id_ptr,deleted_at,NULL'],
            'metodo'        => ['required', 'in:proximidad,manual'],
            'lat'           => ['nullable', 'numeric', 'between:-90,90'],
            'lng'           => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        /** @var Usuario $usuario */
        $usuario = $request->user();

        if ($validated['metodo'] === 'manual') {
            $puedeRegistrarManual = ((int) $viaje->conductor_use_id === (int) $usuario->id_use)
                || $usuario->esSuperAdmin();

            if (! $puedeRegistrarManual) {
                return response()->json([
                    'success' => false,
                    'message' => 'Solo el conductor del viaje puede registrar pasajeros manualmente.',
                ], 403);
            }

            $cedula = trim((string) ($validated['cedula'] ?? ''));
            if ($cedula === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Debe escanear el carnet del estudiante.',
                ], 422);
            }

            $persona = Persona::where('cedula_per', $cedula)
                ->where('status_id', 1)
                ->first();

            if (! $persona) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se encontró un registro para esta cédula.',
                ], 404);
            }
        } else {
            $persona = $usuario->persona ?? null;

            if (! $persona) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tu usuario no tiene un perfil de persona asociado.',
                ], 422);
            }
        }

        if (! empty($validated['bus_parada_id'])) {
            $paradaEnRuta = DB::table('ruta_parada_transporte')
                ->where('rtr_id', $viaje->rtr_id)
                ->where('ptr_id', (int) $validated['bus_parada_id'])
                ->whereNull('deleted_at')
                ->exists();

            if (! $paradaEnRuta) {
                return response()->json([
                    'success' => false,
                    'message' => 'La parada indicada no pertenece a la ruta de este viaje.',
                ], 422);
            }
        }

        try {
            $resultado = DB::transaction(function () use ($viaje, $persona, $validated) {
                $viajeBloqueado = BusViaje::todasLasSedes()
                    ->whereKey($viaje->getKey())
                    ->with('vehiculo')
                    ->lockForUpdate()
                    ->first();

                if (! $viajeBloqueado || $viajeBloqueado->estado_viaje_vjt !== 'en_curso') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Este viaje no está en curso, no se puede registrar asistencia.',
                    ], 422);
                }

                if (
                    $validated['metodo'] === 'proximidad'
                    && isset($validated['lat'], $validated['lng'])
                    && $viajeBloqueado->ultima_lat_vjt !== null
                    && $viajeBloqueado->ultima_lng_vjt !== null
                ) {
                    $dist = app(TrazadoRutaService::class)->distanciaMetros(
                        (float) $validated['lat'],
                        (float) $validated['lng'],
                        (float) $viajeBloqueado->ultima_lat_vjt,
                        (float) $viajeBloqueado->ultima_lng_vjt
                    );

                    if ($dist > self::MAX_PROXIMIDAD_METROS) {
                        return response()->json([
                            'success' => false,
                            'message' => 'No te encuentras lo suficientemente cerca del autobús.',
                        ], 422);
                    }
                }

                $registroExistente = ViajePasajero::withTrashed()
                    ->where('vjt_id', $viajeBloqueado->id_vjt)
                    ->where('per_id', $persona->id_per)
                    ->lockForUpdate()
                    ->first();

                if ($registroExistente && ! $registroExistente->trashed()) {
                    return response()->json([
                        'success' => false,
                        'message' => "{$persona->nombres_per} ya está registrado en este viaje.",
                        'code'    => 'YA_REGISTRADO',
                    ], 409);
                }

                $capacidad = (int) ($viajeBloqueado->vehiculo->capacidad_pasajeros_vtr ?? 0);
                if ($capacidad > 0 && (int) $viajeBloqueado->total_pasajeros_vjt >= $capacidad) {
                    return response()->json([
                        'success' => false,
                        'message' => 'El autobús ha alcanzado su capacidad máxima de pasajeros.',
                    ], 422);
                }

                if ($registroExistente && $registroExistente->trashed()) {
                    $registroExistente->restore();
                    $registroExistente->update([
                        'ptr_id'           => $validated['bus_parada_id'] ?? null,
                        'escaneado_at_pvt' => now(),
                    ]);
                } else {
                    ViajePasajero::create([
                        'vjt_id'           => $viajeBloqueado->id_vjt,
                        'per_id'           => $persona->id_per,
                        'ptr_id'           => $validated['bus_parada_id'] ?? null,
                        'escaneado_at_pvt' => now(),
                    ]);
                }

                $viajeBloqueado->increment('total_pasajeros_vjt');
                $totalActual = (int) $viajeBloqueado->fresh()->total_pasajeros_vjt;

                return response()->json([
                    'success' => true,
                    'message' => "{$persona->nombres_per} {$persona->apellidos_per} registrado exitosamente.",
                    'data'    => [
                        'persona_id'      => $persona->id_per,
                        'nombre'          => "{$persona->nombres_per} {$persona->apellidos_per}",
                        'pasajeros_total' => $totalActual,
                    ],
                ]);
            });

            return $resultado;
        } catch (QueryException $e) {
            if (in_array((string) $e->getCode(), ['23000', '23505'], true)) {
                return response()->json([
                    'success' => false,
                    'message' => "{$persona->nombres_per} ya está registrado en este viaje.",
                    'code'    => 'YA_REGISTRADO',
                ], 409);
            }
            throw $e;
        }
    }
}
