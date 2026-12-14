<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BusVehiculo;
use App\Models\BusViaje;
use App\Models\Usuario;
use App\Services\Transporte\CalculoCombustibleService;
use App\Services\Transporte\TrazadoRutaService;
use App\Support\Auditoria\Bitacora;
use App\Support\Transporte\FormatoApiTransporte;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BusViajeApiController extends Controller
{
    protected CalculoCombustibleService $calculoCombustible;

    protected TrazadoRutaService $trazado;

    public function __construct(CalculoCombustibleService $calculoCombustible, TrazadoRutaService $trazado)
    {
        $this->calculoCombustible = $calculoCombustible;
        $this->trazado = $trazado;
    }

    private function esRolOperativo(Usuario $usuario): bool
    {
        if ($usuario->esSuperAdmin() || $usuario->puede('bus_viajes', 'editar')) {
            return true;
        }

        return $usuario->tieneRol([
            'conductor',
            'Conductor',
            'jefe-transporte',
            'Jefe de Transporte',
            'administrador',
            'Administrador',
        ]);
    }

    private function puedeOperarViaje(Usuario $usuario, BusViaje $viaje): bool
    {
        if ($usuario->esSuperAdmin()) {
            return true;
        }

        return (int) $viaje->conductor_use_id === (int) $usuario->id_use
            && $this->esRolOperativo($usuario);
    }

    public static function eliminarBusDeFirebase(string $viajeId): void
    {
        try {
            $projectId = env('FIREBASE_PROJECT_ID', 'movibus-uptp');
            $url = "https://firestore.googleapis.com/v1/projects/{$projectId}/databases/(default)/documents/buses_activos/{$viajeId}";

            $response = Http::timeout(3)->delete($url);

            if ($response->failed() && $response->status() !== 404) {
                Log::warning("No se pudo eliminar bus {$viajeId} de Firestore (HTTP {$response->status()}).");
            }
        } catch (\Throwable $e) {
            Log::warning("Error eliminando bus {$viajeId} de Firestore: {$e->getMessage()}");
        }
    }

    public function registrarGps(Request $request, BusViaje $viaje): JsonResponse
    {
        /** @var Usuario $usuario */
        $usuario = $request->user();

        if (! $this->puedeOperarViaje($usuario, $viaje)) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para registrar GPS en este viaje.',
            ], 403);
        }

        if ($viaje->estado_viaje_vjt !== 'en_curso') {
            return response()->json([
                'success' => false,
                'code'    => 'VIAJE_NO_ACTIVO',
                'message' => 'El viaje no está en curso; no se aceptan puntos GPS.',
            ], 422);
        }

        $validated = $request->validate([
            'local_id'  => ['required', 'uuid'],
            'lat'       => ['required', 'numeric', 'between:-90,90'],
            'lng'       => ['required', 'numeric', 'between:-180,180'],
            'velocidad' => ['nullable', 'numeric', 'between:0,200'],
            'heading'   => ['nullable', 'numeric', 'between:-360,360'],
            'timestamp' => ['required', 'date'],
        ]);

        if ($this->trazado->procesarPunto($viaje, $validated)) {
            return response()->json([
                'success'   => true,
                'duplicate' => true,
            ]);
        }

        return response()->json([
            'success' => true,
        ]);
    }

    public function obtenerPosicion(BusViaje $viaje): JsonResponse
    {
        $usuario = request()->user();
        $esStaff = $usuario instanceof Usuario && (
            $usuario->esSuperAdmin()
            || (int) $viaje->conductor_use_id === (int) $usuario->id_use
            || $usuario->puede('bus_viajes', 'ver')
        );

        if (! $esStaff && $viaje->estado_viaje_vjt !== 'en_curso') {
            return response()->json([
                'success' => false,
                'message' => 'Solo se puede consultar la posición de viajes en curso.',
            ], 403);
        }

        $ultimoLog = $viaje->gpsLogs()
            ->latest('id_lgt')
            ->first();

        $recepcion = $viaje->ultima_recepcion_en_vjt;
        $usarViaje = $viaje->ultima_lat_vjt !== null && $viaje->ultima_lng_vjt !== null && $recepcion !== null
            && (! $ultimoLog || ! $ultimoLog->created_at || $recepcion->greaterThanOrEqualTo($ultimoLog->created_at));

        if ($usarViaje) {
            $latitud = (float) $viaje->ultima_lat_vjt;
            $longitud = (float) $viaje->ultima_lng_vjt;
            $velocidad = (float) ($viaje->ultima_velocidad_vjt ?? 0);
            $fecha = $recepcion;
        } else {
            $latitud = $ultimoLog ? (float) $ultimoLog->lat_lgt : null;
            $longitud = $ultimoLog ? (float) $ultimoLog->lng_lgt : null;
            $velocidad = $ultimoLog ? (float) $ultimoLog->velocidad_lgt : 0;
            $fecha = $ultimoLog?->created_at;
        }

        $respuesta = [
            'success'          => true,
            'latitud'          => $latitud,
            'longitud'         => $longitud,
            'velocidad'        => $velocidad,
            'pasajeros'        => (int) $viaje->total_pasajeros_vjt,
            'estado'           => $viaje->estado_viaje_vjt,
            'fecha_registro'   => $fecha?->toISOString(),
            'actualizado_hace' => $fecha ? $fecha->diffForHumans() : 'Sin registros',
        ];

        if ($esStaff) {
            $respuesta['distancia_km'] = FormatoApiTransporte::decimal($viaje->getAttributes()['distancia_km_vjt'] ?? null, 2);
            $respuesta['litros_gastados'] = FormatoApiTransporte::decimal($viaje->getAttributes()['litros_gastados_vjt'] ?? null, 2);
        }

        return response()->json($respuesta);
    }

    public function miViajeActivo(Request $request): JsonResponse
    {
        /** @var Usuario $usuario */
        $usuario = $request->user();

        if (! $this->esRolOperativo($usuario)) {
            return response()->json([
                'success' => true,
                'message' => 'No tienes ningún viaje activo o programado en este momento.',
                'data'    => null,
            ]);
        }

        $viaje = BusViaje::todasLasSedes()
            ->where('conductor_use_id', $usuario->id_use)
            ->whereIn('estado_viaje_vjt', ['programado', 'en_curso'])
            ->orderByRaw("CASE WHEN estado_viaje_vjt = 'en_curso' THEN 0 ELSE 1 END")
            ->orderBy('id_vjt', 'asc')
            ->with([
                'vehiculo.tipoCombustible',
                'busRuta.paradas' => fn ($q) => $q->orderBy('ruta_parada_transporte.orden_rpt', 'asc'),
            ])
            ->first();

        if (! $viaje) {
            return response()->json([
                'success' => true,
                'message' => 'No tienes ningún viaje activo o programado en este momento.',
                'data'    => null,
            ]);
        }

        return response()->json([
            'success' => true,
            'data'    => FormatoApiTransporte::viaje($viaje),
        ]);
    }

    public function iniciar(Request $request, BusViaje $viaje): JsonResponse
    {
        /** @var Usuario $usuario */
        $usuario = $request->user();

        if (! $this->puedeOperarViaje($usuario, $viaje)) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para iniciar este viaje.',
            ], 403);
        }

        $validated = $request->validate([
            'pasajeros' => ['nullable', 'integer', 'min:0'],
        ]);

        return DB::transaction(function () use ($viaje, $validated) {
            $viajeBloqueado = BusViaje::todasLasSedes()
                ->whereKey($viaje->getKey())
                ->lockForUpdate()
                ->first();

            if (! $viajeBloqueado) {
                return response()->json([
                    'success' => false,
                    'message' => 'El viaje no existe.',
                ], 404);
            }

            if ($viajeBloqueado->estado_viaje_vjt !== 'programado') {
                return response()->json([
                    'success' => false,
                    'message' => "No se puede iniciar el viaje porque su estado es '{$viajeBloqueado->estado_viaje_vjt}'.",
                ], 422);
            }

            $otroEnCurso = BusViaje::todasLasSedes()
                ->where('id_vjt', '!=', $viajeBloqueado->id_vjt)
                ->where('estado_viaje_vjt', 'en_curso')
                ->where(function ($q) use ($viajeBloqueado) {
                    $q->where('vtr_id', $viajeBloqueado->vtr_id);
                    if ($viajeBloqueado->conductor_use_id !== null) {
                        $q->orWhere('conductor_use_id', $viajeBloqueado->conductor_use_id);
                    }
                })
                ->exists();

            if ($otroEnCurso) {
                return response()->json([
                    'success' => false,
                    'message' => 'El conductor o vehículo ya tiene otro viaje en curso.',
                ], 409);
            }

            $vehiculo = BusVehiculo::todasLasSedes()
                ->whereKey($viajeBloqueado->vtr_id)
                ->lockForUpdate()
                ->first();

            if (! $vehiculo) {
                return response()->json([
                    'success' => false,
                    'message' => 'El viaje no tiene un vehículo asociado.',
                ], 422);
            }

            if (in_array($vehiculo->estado_operativo_vtr, ['mantenimiento', 'inactivo'], true)) {
                return response()->json([
                    'success' => false,
                    'message' => "No se puede iniciar el viaje porque el vehículo se encuentra en estado '{$vehiculo->estado_operativo_vtr}'.",
                ], 422);
            }

            $kmInicio = (float) ($vehiculo->km_actual_vtr ?? 0);

            $viajeBloqueado->update([
                'estado_viaje_vjt'    => 'en_curso',
                'fecha_inicio_vjt'    => now(),
                'km_inicio_vjt'       => $kmInicio,
                'total_pasajeros_vjt' => $validated['pasajeros'] ?? $viajeBloqueado->total_pasajeros_vjt,
            ]);

            $vehiculo->update([
                'estado_operativo_vtr' => 'en_ruta',
            ]);

            $viajeActualizado = BusViaje::todasLasSedes()
                ->with([
                    'vehiculo' => fn ($q) => $q->withoutGlobalScope('sede'),
                    'busRuta'  => fn ($q) => $q->withoutGlobalScope('sede')->with('paradas'),
                ])
                ->find($viajeBloqueado->id_vjt);

            return response()->json([
                'success' => true,
                'message' => 'El viaje ha iniciado correctamente.',
                'data'    => FormatoApiTransporte::viaje($viajeActualizado),
            ]);
        });
    }

    public function finalizar(Request $request, BusViaje $viaje): JsonResponse
    {
        /** @var Usuario $usuario */
        $usuario = $request->user();

        if (! $this->puedeOperarViaje($usuario, $viaje)) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para finalizar este viaje.',
            ], 403);
        }

        $resultadoTx = DB::transaction(function () use ($viaje) {
            $viajeBloqueado = BusViaje::todasLasSedes()
                ->whereKey($viaje->getKey())
                ->lockForUpdate()
                ->first();

            if (! $viajeBloqueado) {
                return ['response' => response()->json([
                    'success' => false,
                    'message' => 'El viaje no existe.',
                ], 404)];
            }

            if ($viajeBloqueado->estado_viaje_vjt === 'finalizado') {
                return ['response' => response()->json([
                    'success'   => true,
                    'duplicate' => true,
                    'message'   => 'El viaje ya estaba finalizado.',
                    'data'      => FormatoApiTransporte::viaje($viajeBloqueado),
                ])];
            }

            if ($viajeBloqueado->estado_viaje_vjt !== 'en_curso') {
                return ['response' => response()->json([
                    'success' => false,
                    'message' => 'Solo se pueden finalizar viajes que estén en curso.',
                ], 422)];
            }

            $vehiculo = BusVehiculo::todasLasSedes()
                ->whereKey($viajeBloqueado->vtr_id)
                ->lockForUpdate()
                ->first();

            if (! $vehiculo) {
                return ['response' => response()->json([
                    'success' => false,
                    'message' => 'El viaje no tiene un vehículo asociado.',
                ], 422)];
            }

            $viajeBloqueado->setRelation('vehiculo', $vehiculo);
            $viajeBloqueado->loadMissing('busRuta.paradas');

            $resultado = $this->calculoCombustible->calcularParaViaje($viajeBloqueado);

            $this->calculoCombustible->aplicarYGuardar(
                $viajeBloqueado,
                $resultado
            );

            $viajeBloqueado->update([
                'estado_viaje_vjt' => 'finalizado',
                'fecha_fin_vjt'    => now(),
            ]);

            $vehiculo->update([
                'estado_operativo_vtr' => 'disponible',
            ]);

            return [
                'viaje'     => $viajeBloqueado,
                'resultado' => $resultado,
            ];
        });

        if (isset($resultadoTx['response'])) {
            return $resultadoTx['response'];
        }

        /** @var BusViaje $viajeFinalizado */
        $viajeFinalizado = $resultadoTx['viaje'];
        $resultado = $resultadoTx['resultado'];

        try {
            $this->trazado->generarReferenciaSiFalta($viajeFinalizado);
        } catch (\Throwable $e) {
            Log::error("Error generando el trazado de referencia del viaje {$viajeFinalizado->id_vjt}: {$e->getMessage()}");
        }

        self::eliminarBusDeFirebase((string) $viajeFinalizado->id_vjt);

        $viajeFresco = BusViaje::todasLasSedes()
            ->with([
                'vehiculo' => fn ($q) => $q->withoutGlobalScope('sede'),
                'busRuta'  => fn ($q) => $q->withoutGlobalScope('sede')->with('paradas'),
            ])
            ->find($viajeFinalizado->id_vjt);

        return response()->json([
            'success' => true,
            'message' => 'Viaje finalizado y combustible calculado.',
            'data'    => array_merge($resultado, [
                'viaje'    => FormatoApiTransporte::viaje($viajeFresco),
                'vehiculo' => FormatoApiTransporte::vehiculo($viajeFresco->vehiculo),
            ]),
        ]);
    }

    public function cancelar(Request $request, BusViaje $viaje): JsonResponse
    {
        /** @var Usuario $usuario */
        $usuario = $request->user();

        if (! $this->puedeOperarViaje($usuario, $viaje)) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para cancelar este viaje.',
            ], 403);
        }

        $validated = $request->validate([
            'motivo_cancelacion' => [
                'required',
                'string',
                'min:5',
                'max:500',
            ],
        ]);

        $motivo = trim($validated['motivo_cancelacion']);

        $respuestaTx = DB::transaction(function () use ($viaje, $motivo) {
            $viajeBloqueado = BusViaje::todasLasSedes()
                ->whereKey($viaje->getKey())
                ->lockForUpdate()
                ->first();

            if (! $viajeBloqueado) {
                return ['response' => response()->json([
                    'success' => false,
                    'message' => 'El viaje no existe.',
                ], 404)];
            }

            if (! in_array($viajeBloqueado->estado_viaje_vjt, ['programado', 'en_curso'], true)) {
                return ['response' => response()->json([
                    'success' => false,
                    'message' => "No se puede cancelar el viaje porque su estado es '{$viajeBloqueado->estado_viaje_vjt}'.",
                ], 422)];
            }

            $estadoAnterior = $viajeBloqueado->estado_viaje_vjt;

            $viajeBloqueado->update([
                'estado_viaje_vjt'       => 'cancelado',
                'motivo_cancelacion_vjt' => $motivo,
                'fecha_fin_vjt'          => now(),
            ]);

            if ($viajeBloqueado->vtr_id) {
                $vehiculo = BusVehiculo::todasLasSedes()
                    ->whereKey($viajeBloqueado->vtr_id)
                    ->lockForUpdate()
                    ->first();

                if ($vehiculo) {
                    $vehiculo->update(['estado_operativo_vtr' => 'disponible']);
                }
            }

            Bitacora::registrar(
                accion: 'viaje_cancelado',
                modulo: 'transporte',
                tablaAfectada: 'viaje_transporte',
                registroId: (int) $viajeBloqueado->id_vjt,
                datosAnteriores: ['estado_viaje_vjt' => $estadoAnterior],
                datosModificados: [
                    'estado_viaje_vjt'       => 'cancelado',
                    'motivo_cancelacion_vjt' => $motivo,
                ],
            );

            return ['viaje' => $viajeBloqueado];
        });

        if (isset($respuestaTx['response'])) {
            return $respuestaTx['response'];
        }

        /** @var BusViaje $viajeCancelado */
        $viajeCancelado = $respuestaTx['viaje'];
        self::eliminarBusDeFirebase((string) $viajeCancelado->id_vjt);

        $viajeFresco = BusViaje::todasLasSedes()->find($viajeCancelado->id_vjt);

        return response()->json([
            'success' => true,
            'message' => 'El viaje ha sido cancelado exitosamente.',
            'data'    => FormatoApiTransporte::viaje($viajeFresco),
        ]);
    }

    public function historial(Request $request): JsonResponse
    {
        $viajes = BusViaje::todasLasSedes()
            ->where('conductor_use_id', $request->user()->id_use)
            ->where('estado_viaje_vjt', 'finalizado')
            ->with([
                'vehiculo',
                'busRuta',
            ])
            ->orderBy('updated_at', 'desc')
            ->paginate(15)
            ->through(fn ($viaje) => FormatoApiTransporte::viaje($viaje));

        return response()->json([
            'success' => true,
            'data'    => $viajes,
        ]);
    }

    public function cartelera(): JsonResponse
    {
        $viajes = BusViaje::todasLasSedes()
            ->whereIn('estado_viaje_vjt', ['en_curso', 'programado'])
            ->with([
                'vehiculo',
                'busRuta',
                'conductor.persona',
            ])
            ->orderByRaw("CASE WHEN estado_viaje_vjt = 'en_curso' THEN 0 ELSE 1 END")
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(fn ($viaje) => FormatoApiTransporte::viaje($viaje))
            ->values();

        return response()->json([
            'success' => true,
            'data'    => $viajes,
        ]);
    }
}
