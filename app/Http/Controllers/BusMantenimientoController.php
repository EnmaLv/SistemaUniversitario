<?php

namespace App\Http\Controllers;

use App\Models\BusMantenimiento;
use App\Models\BusVehiculo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BusMantenimientoController extends Controller
{
    private function prepararEntrada(Request $request): void
    {
        $categoria = $request->input('categoria_servicio', 'general');
        $cambioCauchos = $request->boolean('cambio_cauchos') || $categoria === 'cauchos';

        $medida = is_string($request->input('medida_caucho_colocado'))
            ? trim($request->input('medida_caucho_colocado'))
            : null;
        $posicion = is_string($request->input('posicion_cauchos'))
            ? trim($request->input('posicion_cauchos'))
            : null;

        $request->merge([
            'categoria_servicio'         => $categoria,
            'cambio_cauchos'             => $cambioCauchos,
            'cantidad_cauchos_cambiados' => $cambioCauchos && $request->filled('cantidad_cauchos_cambiados')
                ? $request->input('cantidad_cauchos_cambiados')
                : null,
            'medida_caucho_colocado'     => $cambioCauchos && $medida !== '' && $medida !== null
                ? mb_strtoupper($medida)
                : null,
            'posicion_cauchos'           => $cambioCauchos && $posicion !== '' && $posicion !== null
                ? $posicion
                : null,
        ]);
    }

    private function rules(Request $request, ?int $excludeId = null): array
    {
        $categorias = implode(',', array_keys(BusMantenimiento::CATEGORIAS_SERVICIO));
        $requiereCauchos = $request->boolean('cambio_cauchos') || $request->input('categoria_servicio') === 'cauchos';
        $reglaCauchoReq = $requiereCauchos ? 'required' : 'nullable';

        return [
            'bus_vehiculo_id'            => 'required|exists:vehiculo_transporte,id_vtr',
            'tipo'                       => 'required|in:preventivo,correctivo',
            'categoria_servicio'         => 'required|in:' . $categorias,
            'cambio_cauchos'             => 'boolean',
            'cantidad_cauchos_cambiados' => $reglaCauchoReq . '|integer|min:1|max:24',
            'medida_caucho_colocado'     => $reglaCauchoReq . '|string|max:60',
            'posicion_cauchos'           => $reglaCauchoReq . '|string|max:190',
            'titulo'                     => 'required|string|max:150',
            'descripcion'                => 'nullable|string|max:2000',
            'costo'                      => 'nullable|numeric|min:0|max:9999999',
            'fecha'                      => 'required|date',
            'km_al_servicio'             => 'nullable|numeric|min:0|max:9999999',
            'km_al_llegar'               => 'nullable|numeric|min:0|max:9999999',
            'proximo_km'                 => 'nullable|numeric|min:0|max:9999999',
            'proxima_fecha'              => 'nullable|date|after:fecha',
            'estado'                     => 'required|in:pendiente,en_proceso,completado',
        ];
    }

    private function validarReglasNegocio(Request $request, array $validated, ?BusMantenimiento $existente = null): ?array
    {
        $errores = [];
        $vehiculo = BusVehiculo::find($validated['bus_vehiculo_id']);

        if (! $vehiculo) {
            return ['bus_vehiculo_id' => 'El vehículo seleccionado no es válido.'];
        }

        $kmActual = (float) ($vehiculo->km_actual_vtr ?? 0);
        $mismoVehiculo = $existente && (int) $existente->vtr_id === (int) $vehiculo->id_vtr;

        $kmServicio = isset($validated['km_al_servicio']) && $validated['km_al_servicio'] !== null
            ? (float) $validated['km_al_servicio']
            : null;
        $kmLlegar = isset($validated['km_al_llegar']) && $validated['km_al_llegar'] !== null
            ? (float) $validated['km_al_llegar']
            : null;
        $proximoKm = isset($validated['proximo_km']) && $validated['proximo_km'] !== null
            ? (float) $validated['proximo_km']
            : null;

        $minKmServicio = ($mismoVehiculo && $existente->km_al_servicio_mnv !== null)
            ? min($kmActual, (float) $existente->km_al_servicio_mnv)
            : $kmActual;

        if ($kmServicio !== null && $kmServicio < $minKmServicio) {
            $errores['km_al_servicio'] = 'El KM al momento del servicio no puede ser menor al kilometraje actual del vehículo (' . number_format($minKmServicio, 2, '.', '') . ' km).';
        }

        $minKmLlegar = ($mismoVehiculo && $existente->km_al_llegar_mnv !== null)
            ? min($kmActual, (float) $existente->km_al_llegar_mnv)
            : $kmActual;
        if ($kmServicio !== null) {
            $minKmLlegar = max($minKmLlegar, $kmServicio);
        }

        if ($kmLlegar !== null && $kmLlegar < $minKmLlegar) {
            $errores['km_al_llegar'] = $kmServicio !== null && $kmLlegar < $kmServicio
                ? 'El KM al llegar no puede ser menor al KM al momento del servicio (' . number_format($kmServicio, 2, '.', '') . ' km).'
                : 'El KM al llegar no puede ser menor al kilometraje actual del vehículo (' . number_format($minKmLlegar, 2, '.', '') . ' km).';
        }

        $kmReferencia = max($kmActual, $kmServicio ?? 0, $kmLlegar ?? 0);
        if ($proximoKm !== null && $proximoKm <= $kmReferencia) {
            $errores['proximo_km'] = 'El próximo KM de mantenimiento debe ser mayor al kilometraje actual (' . number_format($kmReferencia, 2, '.', '') . ' km).';
        }

        if ($validated['estado'] === 'en_proceso' && $vehiculo->estado_operativo_vtr === 'en_ruta') {
            $errores['estado'] = 'No se puede pasar el mantenimiento a "En Proceso" porque el vehículo se encuentra actualmente en ruta.';
        }

        return $errores === [] ? null : $errores;
    }

    public function index(Request $request)
    {
        $mantenimientos = BusMantenimiento::listarMantenimientos(
            $request->buscar,
            $request->input('estado'),
            $request->input('categoria_servicio')
        );
        return view('admin.transporte.maestros.bus_mantenimientos.index', compact('mantenimientos'));
    }

    public function create()
    {
        $vehiculos = BusVehiculo::activos()->with('modelo')->orderBy('placa_vtr')->get();
        return view('admin.transporte.maestros.bus_mantenimientos.create', compact('vehiculos'));
    }

    public function store(Request $request)
    {
        $this->prepararEntrada($request);
        $validated = $request->validate($this->rules($request));
        if ($errores = $this->validarReglasNegocio($request, $validated)) {
            return redirect()->back()->withErrors($errores)->withInput();
        }

        BusMantenimiento::crearMantenimiento($validated, Auth::id());
        return redirect()
            ->route('admin.transporte.maestros.bus_mantenimientos.index')
            ->with('success', 'Mantenimiento registrado correctamente.');
    }

    public function edit(BusMantenimiento $busMantenimiento)
    {
        $vehiculos = BusVehiculo::activos()->with('modelo')->orderBy('placa_vtr')->get();
        return view('admin.transporte.maestros.bus_mantenimientos.edit',
            compact('busMantenimiento', 'vehiculos'));
    }

    public function update(Request $request, BusMantenimiento $busMantenimiento)
    {
        $this->prepararEntrada($request);
        $validated = $request->validate($this->rules($request, $busMantenimiento->id_mnv));
        if ($errores = $this->validarReglasNegocio($request, $validated, $busMantenimiento)) {
            return redirect()->back()->withErrors($errores)->withInput();
        }

        BusMantenimiento::actualizarMantenimiento($busMantenimiento, $validated);
        return redirect()
            ->route('admin.transporte.maestros.bus_mantenimientos.index')
            ->with('success', 'Mantenimiento actualizado correctamente.');
    }

    public function destroy(BusMantenimiento $busMantenimiento)
    {
        BusMantenimiento::eliminarMantenimiento($busMantenimiento);
        return redirect()
            ->route('admin.transporte.maestros.bus_mantenimientos.index')
            ->with('success', 'Mantenimiento eliminado correctamente.');
    }

    public function cambiarEstado(Request $request, BusMantenimiento $busMantenimiento)
    {
        $validated = $request->validate([
            'estado' => 'required|in:en_proceso,completado',
        ]);

        $nuevoEstado = $validated['estado'];
        $vehiculo = BusVehiculo::find($busMantenimiento->vtr_id);

        if ($nuevoEstado === 'en_proceso' && $vehiculo && $vehiculo->estado_operativo_vtr === 'en_ruta') {
            return redirect()
                ->route('admin.transporte.maestros.bus_mantenimientos.index')
                ->with('error', 'No se puede iniciar el mantenimiento porque el vehículo se encuentra actualmente en ruta.');
        }

        BusMantenimiento::actualizarMantenimiento($busMantenimiento, [
            'bus_vehiculo_id' => $busMantenimiento->vtr_id,
            'estado'          => $nuevoEstado,
        ]);

        $mensaje = $nuevoEstado === 'en_proceso'
            ? 'Mantenimiento iniciado (En Proceso). El vehículo quedó en mantenimiento.'
            : 'Mantenimiento completado correctamente.';

        return redirect()
            ->route('admin.transporte.maestros.bus_mantenimientos.index')
            ->with('success', $mensaje);
    }
}