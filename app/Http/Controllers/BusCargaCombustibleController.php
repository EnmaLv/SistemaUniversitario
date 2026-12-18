<?php

namespace App\Http\Controllers;

use App\Models\BusCargaCombustible;
use App\Models\BusTipoCombustible;
use App\Models\BusVehiculo;
use Illuminate\Http\Request;

class BusCargaCombustibleController extends Controller
{
    private function rules(?int $excludeId = null): array
    {
        return [
            'bus_vehiculo_id'         => 'required|exists:vehiculo_transporte,id_vtr',
            'bus_tipo_combustible_id' => 'required|exists:tipo_combustible,id_tcb',
            'fecha'                   => 'required|date|before_or_equal:today',
            'litros'                  => 'required|numeric|min:0.01|max:1000',
            'precio_litros'           => 'required|numeric|min:0.01|max:999999',
            'km_al_cargar'            => 'required|numeric|min:0|max:9999999',
            'observaciones'           => 'nullable|string|max:2000',
        ];
    }

    private function validarReglasNegocio(array $validated, ?BusCargaCombustible $existente = null): ?array
    {
        $errores = [];
        $vehiculo = BusVehiculo::find($validated['bus_vehiculo_id']);

        if (! $vehiculo) {
            return ['bus_vehiculo_id' => 'El vehículo seleccionado no es válido.'];
        }

        $kmActual = (float) ($vehiculo->km_actual_vtr ?? 0);
        $kmAlLlegar = (float) $validated['km_al_cargar'];
        $litros = (float) $validated['litros'];
        $mismoVehiculo = $existente && (int) $existente->vtr_id === (int) $vehiculo->id_vtr;

        $minKm = ($mismoVehiculo && $existente->km_al_cargar_ccb !== null)
            ? min($kmActual, (float) $existente->km_al_cargar_ccb)
            : $kmActual;

        if ($kmAlLlegar < $minKm) {
            $errores['km_al_cargar'] = 'El KM al llegar no puede ser menor al kilometraje actual del vehículo (' . number_format($minKm, 2, '.', '') . ' km).';
        }

        if ($mismoVehiculo) {
            $capacidad = (float) ($vehiculo->capacidad_tanque_litros_vtr ?? 0);
            $nivelSinEstaCarga = max(0.0, (float) ($vehiculo->nivel_combustible_actual_vtr ?? 0) - (float) $existente->litros_ccb);
            $maxCargable = max(0.0, round($capacidad - $nivelSinEstaCarga, 2));
        } else {
            $sim = BusCargaCombustible::calcularSimulacionTanque($vehiculo, $litros, $kmAlLlegar);
            $maxCargable = $sim['max_litros_cargables'];
        }

        if ($litros > $maxCargable + 0.001) {
            $errores['litros'] = 'Los litros cargados (' . number_format($litros, 2, '.', '') . ' L) superan el espacio disponible en el tanque (máximo ' . number_format($maxCargable, 2, '.', '') . ' L).';
        }

        return $errores === [] ? null : $errores;
    }

    public function index(Request $request)
    {
        $cargas    = BusCargaCombustible::listarCargas($request->buscar, $request->input('vehiculo_id'));
        $vehiculos = BusVehiculo::activos()->with('modelo')->orderBy('placa_vtr')->get();
        return view('admin.transporte.maestros.bus_carga_combustibles.index', compact('cargas', 'vehiculos'));
    }

    public function create()
    {
        $vehiculos = BusVehiculo::activos()->with('modelo')->orderBy('placa_vtr')->get();
        $tipos     = BusTipoCombustible::activos()->orderBy('nombre_tcb')->get();
        return view('admin.transporte.maestros.bus_carga_combustibles.create', compact('vehiculos', 'tipos'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());
        if ($errores = $this->validarReglasNegocio($validated)) {
            return redirect()->back()->withErrors($errores)->withInput();
        }

        BusCargaCombustible::crearCarga($validated);

        return redirect()
            ->route('admin.transporte.maestros.bus_carga_combustibles.index')
            ->with('success', 'Carga de combustible registrada correctamente.');
    }

    public function edit(BusCargaCombustible $busCargaCombustible)
    {
        $vehiculos = BusVehiculo::activos()->with('modelo')->orderBy('placa_vtr')->get();
        $tipos     = BusTipoCombustible::activos()->orderBy('nombre_tcb')->get();
        return view('admin.transporte.maestros.bus_carga_combustibles.edit',
            compact('busCargaCombustible', 'vehiculos', 'tipos'));
    }

    public function update(Request $request, BusCargaCombustible $busCargaCombustible)
    {
        $validated = $request->validate($this->rules($busCargaCombustible->id_ccb));
        if ($errores = $this->validarReglasNegocio($validated, $busCargaCombustible)) {
            return redirect()->back()->withErrors($errores)->withInput();
        }

        BusCargaCombustible::actualizarCarga($busCargaCombustible, $validated);

        return redirect()
            ->route('admin.transporte.maestros.bus_carga_combustibles.index')
            ->with('success', 'Carga de combustible actualizada correctamente.');
    }

    public function destroy(BusCargaCombustible $busCargaCombustible)
    {
        BusCargaCombustible::eliminarCarga($busCargaCombustible);
        return redirect()
            ->route('admin.transporte.maestros.bus_carga_combustibles.index')
            ->with('success', 'Registro de carga eliminado correctamente.');
    }
}
