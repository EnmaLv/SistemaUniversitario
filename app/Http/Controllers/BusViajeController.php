<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\BusViajeApiController;
use App\Models\BusRuta;
use App\Models\BusVehiculo;
use App\Models\BusViaje;
use App\Models\Usuario;
use App\Services\Transporte\TrazadoRutaService;
use App\Support\Auditoria\Bitacora;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BusViajeController extends Controller
{
    public function index(Request $request)
    {
        $query = BusViaje::with([
            'vehiculo.modelo.busMarca',
            'ruta',
            'conductor.persona'
        ])->withCount('pasajerosRegistrados');

        if ($request->filled('estado') && $request->estado !== 'todos') {
            $query->where('estado_viaje_vjt', $request->estado);
        }

        if ($request->filled('buscar')) {
            $buscar = $request->buscar;
            $query->where(function ($q) use ($buscar) {
                $q->whereHas('vehiculo', function ($v) use ($buscar) {
                    $v->where('placa_vtr', 'like', "%{$buscar}%");
                })
                    ->orWhereHas('ruta', function ($r) use ($buscar) {
                        $r->where('nombre_rtr', 'like', "%{$buscar}%");
                    })
                    ->orWhereHas('conductor.persona', function ($p) use ($buscar) {
                        $p->where('nombres_per', 'like', "%{$buscar}%")
                            ->orWhere('apellidos_per', 'like', "%{$buscar}%");
                    });
            });
        }

        $viajes = $query->orderBy('created_at', 'desc')
            ->paginate(10)
            ->appends($request->all());

        return view('admin.transporte.maestros.bus_viajes.index', compact('viajes'));
    }

    public function create()
    {
        $viajesActivos = BusViaje::whereIn('estado_viaje_vjt', ['programado', 'en_curso'])
            ->get(['vtr_id', 'conductor_use_id']);

        $vehiculosOcupados = $viajesActivos->pluck('vtr_id')->filter()->unique()->values();
        $conductoresOcupados = $viajesActivos->pluck('conductor_use_id')->filter()->unique()->values();

        $vehiculos = BusVehiculo::activos()
            ->with('modelo')
            ->where('estado_operativo_vtr', 'disponible')
            ->whereNotIn('id_vtr', $vehiculosOcupados)
            ->get();

        $rutas = BusRuta::activos()->with(['horarios', 'paradas'])->get();

        $conductores = Usuario::with('persona')
            ->whereNotIn('id_use', $conductoresOcupados)
            ->get();

        $turnoSugerido = BusViaje::calcularTurnoActual();

        return view('admin.transporte.maestros.bus_viajes.create',
            compact('vehiculos', 'rutas', 'conductores', 'turnoSugerido'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'vehiculo_id'  => ['required', 'exists:vehiculo_transporte,id_vtr'],
            'bus_ruta_id'  => ['required', 'exists:ruta_transporte,id_rtr'],
            'conductor_id' => ['required', 'exists:user,id_use'],
            'turno'        => ['required', Rule::in(['mañana', 'tarde', 'noche'])],
        ], [
            'vehiculo_id.required'  => 'Debe seleccionar un autobús.',
            'bus_ruta_id.required'  => 'Debe seleccionar una ruta de transporte.',
            'conductor_id.required' => 'Debe asignar un conductor al viaje.',
            'turno.required'        => 'Debe especificar el turno del viaje.',
        ]);

        $vehiculo = BusVehiculo::find($request->vehiculo_id);
        if (! $vehiculo || $vehiculo->estado_operativo_vtr !== 'disponible') {
            $estadoLabel = $vehiculo ? str_replace('_', ' ', $vehiculo->estado_operativo_vtr) : 'no disponible';
            return redirect()->back()
                ->withInput()
                ->with('error', "El vehículo seleccionado no está disponible para viajes (estado actual: {$estadoLabel}).");
        }

        $conflicto = BusViaje::whereIn('estado_viaje_vjt', ['programado', 'en_curso'])
            ->where(function ($q) use ($request) {
                $q->where('vtr_id', $request->vehiculo_id)
                    ->orWhere('conductor_use_id', $request->conductor_id);
            })
            ->get(['vtr_id', 'conductor_use_id']);

        if ($conflicto->contains('vtr_id', (int) $request->vehiculo_id)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'El vehículo seleccionado ya cuenta con un viaje activo o programado.');
        }

        if ($conflicto->contains('conductor_use_id', (int) $request->conductor_id)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'El conductor seleccionado ya tiene un viaje activo o programado asignado.');
        }

        $viaje = BusViaje::create([
            'vtr_id'              => $request->vehiculo_id,
            'rtr_id'              => $request->bus_ruta_id,
            'conductor_use_id'    => $request->conductor_id,
            'turno_vjt'           => $request->turno,
            'estado_viaje_vjt'    => 'programado',
            'km_inicio_vjt'       => 0,
            'km_fin_vjt'          => 0,
            'distancia_km_vjt'    => 0,
            'litros_gastados_vjt' => 0,
            'total_pasajeros_vjt' => 0,
            'hubo_desvio_vjt'     => false,
        ]);

        $viaje->update([
            'firebase_id_vjt' => 'viaje_' . $viaje->id_vjt,
        ]);

        return redirect()->route('admin.transporte.maestros.bus_viajes.index')
            ->with('success', 'El viaje ha sido programado y asignado exitosamente.');
    }

    public function edit(BusViaje $busViaje)
    {
        $viajesActivos = BusViaje::where('id_vjt', '!=', $busViaje->id_vjt)
            ->whereIn('estado_viaje_vjt', ['programado', 'en_curso'])
            ->get(['vtr_id', 'conductor_use_id']);

        $vehiculosOcupados = $viajesActivos->pluck('vtr_id')->filter()->unique()->values();
        $conductoresOcupados = $viajesActivos->pluck('conductor_use_id')->filter()->unique()->values();

        $vehiculos = BusVehiculo::activos()
            ->with('modelo')
            ->where(fn ($q) => $q->where('estado_operativo_vtr', 'disponible')->orWhere('id_vtr', $busViaje->vtr_id))
            ->whereNotIn('id_vtr', $vehiculosOcupados)
            ->get();

        $rutas = BusRuta::activos()->with(['horarios', 'paradas'])->get();

        $conductores = Usuario::with('persona')
            ->whereNotIn('id_use', $conductoresOcupados)
            ->get();

        return view('admin.transporte.maestros.bus_viajes.edit',
            compact('busViaje', 'vehiculos', 'rutas', 'conductores'));
    }

    public function update(Request $request, BusViaje $busViaje)
    {
        $request->validate([
            'vehiculo_id'  => ['required', 'exists:vehiculo_transporte,id_vtr'],
            'bus_ruta_id'  => ['required', 'exists:ruta_transporte,id_rtr'],
            'conductor_id' => ['required', 'exists:user,id_use'],
            'turno'        => ['required', Rule::in(['mañana', 'tarde', 'noche'])],
        ], [
            'vehiculo_id.required'  => 'Debe seleccionar un autobús.',
            'bus_ruta_id.required'  => 'Debe seleccionar una ruta de transporte.',
            'conductor_id.required' => 'Debe asignar un conductor al viaje.',
            'turno.required'        => 'Debe especificar el turno del viaje.',
        ]);

        $vehiculo = BusVehiculo::find($request->vehiculo_id);
        $esMismoVehiculoEnCurso = $vehiculo
            && (int) $vehiculo->id_vtr === (int) $busViaje->vtr_id
            && $vehiculo->estado_operativo_vtr === 'en_ruta'
            && $busViaje->estado_viaje_vjt === 'en_curso';

        if (! $vehiculo || ($vehiculo->estado_operativo_vtr !== 'disponible' && ! $esMismoVehiculoEnCurso)) {
            $estadoLabel = $vehiculo ? str_replace('_', ' ', $vehiculo->estado_operativo_vtr) : 'no disponible';
            return redirect()->back()
                ->withInput()
                ->with('error', "El vehículo seleccionado no está disponible para viajes (estado actual: {$estadoLabel}).");
        }

        $conflicto = BusViaje::where('id_vjt', '!=', $busViaje->id_vjt)
            ->whereIn('estado_viaje_vjt', ['programado', 'en_curso'])
            ->where(function ($q) use ($request) {
                $q->where('vtr_id', $request->vehiculo_id)
                    ->orWhere('conductor_use_id', $request->conductor_id);
            })
            ->get(['vtr_id', 'conductor_use_id']);

        if ($conflicto->contains('vtr_id', (int) $request->vehiculo_id)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'El vehículo seleccionado ya cuenta con otro viaje activo o programado.');
        }

        if ($conflicto->contains('conductor_use_id', (int) $request->conductor_id)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'El conductor seleccionado ya tiene otro viaje activo o programado asignado.');
        }

        $busViaje->update([
            'vtr_id'           => $request->vehiculo_id,
            'rtr_id'           => $request->bus_ruta_id,
            'conductor_use_id' => $request->conductor_id,
            'turno_vjt'        => $request->turno,
        ]);

        return redirect()->route('admin.transporte.maestros.bus_viajes.index')
            ->with('success', 'El viaje se ha actualizado exitosamente.');
    }

    public function posicion(BusViaje $busViaje)
    {
        return app(\App\Http\Controllers\Api\BusViajeApiController::class)->obtenerPosicion($busViaje);
    }

    public function show(BusViaje $busViaje)
    {
        $busViaje->load([
            'vehiculo',
            'ruta.paradas' => function ($query) {
                $query->orderBy('ruta_parada_transporte.orden_rpt', 'asc');
            },
            'conductor.persona'
        ]);

        $trazado = app(TrazadoRutaService::class);
        $rutaId = (int) $busViaje->rtr_id;
        $trazadoReferencia = $trazado->puntosVigentes($rutaId);
        $versionReferencia = $trazado->versionVigente($rutaId);
        $tramosDesvio = $trazado->tramosDesvio((int) $busViaje->id_vjt);

        return view('admin.transporte.maestros.bus_viajes.show', compact(
            'busViaje',
            'trazadoReferencia',
            'versionReferencia',
            'tramosDesvio'
        ));
    }

    public function marcarReferencia(BusViaje $busViaje, TrazadoRutaService $trazado)
    {
        if ($busViaje->estado_viaje_vjt !== 'finalizado') {
            return redirect()->route('admin.transporte.maestros.bus_viajes.show', $busViaje)
                ->with('error', 'Solo el recorrido de un viaje finalizado puede marcarse como referencia.');
        }

        try {
            $resultado = $trazado->marcarComoReferencia($busViaje);
        } catch (\RuntimeException $e) {
            return redirect()->route('admin.transporte.maestros.bus_viajes.show', $busViaje)
                ->with('error', $e->getMessage());
        }

        Bitacora::registrar(
            accion: 'trazado_referencia_marcado',
            modulo: 'transporte',
            tablaAfectada: 'ruta_transporte',
            registroId: (int) $busViaje->rtr_id,
            datosAnteriores: ['version_vigente' => $resultado['version_anterior']],
            datosModificados: [
                'version_vigente' => $resultado['version'],
                'vjt_id'          => (int) $busViaje->id_vjt,
                'puntos'          => $resultado['puntos'],
            ],
        );

        return redirect()->route('admin.transporte.maestros.bus_viajes.show', $busViaje)
            ->with('success', "El recorrido del viaje es ahora la referencia de la ruta (versión {$resultado['version']}).");
    }

    public function destroy(BusViaje $busViaje)
    {
        if ($busViaje->estado_viaje_vjt === 'en_curso') {
            return redirect()->route('admin.transporte.maestros.bus_viajes.index')
                ->with('error', 'No se puede eliminar un viaje que está en curso. Cancélalo primero.');
        }

        DB::transaction(function () use ($busViaje) {
            if ($busViaje->vehiculo) {
                $busViaje->vehiculo->update(['estado_operativo_vtr' => 'disponible']);
            }
            $busViaje->delete();
        });

        BusViajeApiController::eliminarBusDeFirebase((string) $busViaje->id_vjt);

        return redirect()->route('admin.transporte.maestros.bus_viajes.index')
            ->with('success', 'El viaje ha sido eliminado correctamente.');
    }

    public function cancelar(Request $request, BusViaje $busViaje)
    {
        $request->validate([
            'motivo_cancelacion' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'motivo_cancelacion.required' => 'Debe ingresar una razón para cancelar el viaje.',
            'motivo_cancelacion.min'      => 'La razón debe contener al menos 5 caracteres.',
        ]);

        if (! in_array($busViaje->estado_viaje_vjt, ['programado', 'en_curso'], true)) {
            return redirect()->route('admin.transporte.maestros.bus_viajes.index')
                ->with('error', "No se puede cancelar el viaje porque su estado es '{$busViaje->estado_viaje_vjt}'.");
        }

        $motivo = trim((string) $request->motivo_cancelacion);

        DB::transaction(function () use ($busViaje, $motivo) {
            $estadoAnterior = $busViaje->estado_viaje_vjt;

            $busViaje->update([
                'estado_viaje_vjt'       => 'cancelado',
                'motivo_cancelacion_vjt' => $motivo,
                'fecha_fin_vjt'          => now(),
            ]);

            if ($busViaje->vehiculo) {
                $busViaje->vehiculo->update(['estado_operativo_vtr' => 'disponible']);
            }

            Bitacora::registrar(
                accion: 'viaje_cancelado',
                modulo: 'transporte',
                tablaAfectada: 'viaje_transporte',
                registroId: (int) $busViaje->id_vjt,
                datosAnteriores: ['estado_viaje_vjt' => $estadoAnterior],
                datosModificados: [
                    'estado_viaje_vjt'       => 'cancelado',
                    'motivo_cancelacion_vjt' => $motivo,
                ],
            );
        });

        BusViajeApiController::eliminarBusDeFirebase((string) $busViaje->id_vjt);

        return redirect()->route('admin.transporte.maestros.bus_viajes.index')
            ->with('success', 'El viaje ha sido cancelado exitosamente.');
    }

    public function gpsLogs(BusViaje $busViaje)
    {
        $logs = $busViaje->gpsLogs()
            ->orderBy('id_lgt')
            ->get(['lat_lgt', 'lng_lgt', 'velocidad_lgt', 'heading_lgt', 'es_desvio_lgt', 'created_at'])
            ->map(fn ($log) => [
                'lat'        => $log->lat_lgt,
                'lng'        => $log->lng_lgt,
                'velocidad'  => $log->velocidad_lgt,
                'heading'    => $log->heading_lgt,
                'desvio'     => (bool) $log->es_desvio_lgt,
                'created_at' => $log->created_at,
            ]);

        return response()->json([
            'success' => true,
            'data'    => $logs,
        ]);
    }
}
