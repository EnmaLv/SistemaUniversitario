<?php

namespace App\Http\Controllers;

use App\Models\BusVehiculo;
use App\Models\BusModelo;
use App\Models\BusMarca;
use App\Models\BusTipoCombustible;
use App\Models\Sede;
use Illuminate\Http\Request;

class BusVehiculoController extends Controller
{
    private function prepararEntrada(Request $request): void
    {
        $limpiarTexto = static function ($valor, bool $mayusculas = false): ?string {
            if (! is_string($valor)) {
                return $valor === null ? null : (string) $valor;
            }
            $limpio = trim($valor);
            if ($limpio === '') {
                return null;
            }

            return $mayusculas ? mb_strtoupper($limpio) : $limpio;
        };

        $tieneAA = $request->boolean('tiene_aire_acondicionado');
        $recargoAA = $request->input('recargo_consumo_aa_pct');
        $pesoPasajero = $request->input('peso_promedio_pasajero_kg');

        $request->merge([
            'placa'                     => $limpiarTexto($request->input('placa'), true) ?? '',
            'numero_unidad'             => $limpiarTexto($request->input('numero_unidad'), true),
            'serial_carroceria'         => $limpiarTexto($request->input('serial_carroceria'), true),
            'serial_motor'              => $limpiarTexto($request->input('serial_motor'), true),
            'medida_cauchos'            => $limpiarTexto($request->input('medida_cauchos'), true),
            'cilindrada_litros'         => $request->filled('cilindrada_litros') ? $request->input('cilindrada_litros') : null,
            'presion_cauchos_psi'       => $request->filled('presion_cauchos_psi') ? $request->input('presion_cauchos_psi') : null,
            'tiene_aire_acondicionado'  => $tieneAA,
            'recargo_consumo_aa_pct'    => $tieneAA ? ($recargoAA === '' || $recargoAA === null ? 0 : $recargoAA) : 0,
            'peso_promedio_pasajero_kg' => ($pesoPasajero === '' || $pesoPasajero === null) ? 70 : $pesoPasajero,
            'sed_id'                    => $request->filled('sed_id') ? $request->input('sed_id') : null,
        ]);
    }

    private function rules(?int $excludeId = null): array
    {
        $tipos = implode(',', array_keys(BusVehiculo::TIPOS_VEHICULO));
        $transmisiones = implode(',', array_keys(BusVehiculo::TRANSMISIONES));

        return [
            'placa'                      => 'required|string|max:20|unique:vehiculo_transporte,placa_vtr,' . ($excludeId ?? 'NULL') . ',id_vtr',
            'numero_unidad'              => 'nullable|string|max:30',
            'serial_carroceria'          => 'nullable|string|max:60|unique:vehiculo_transporte,serial_carroceria_vtr,' . ($excludeId ?? 'NULL') . ',id_vtr',
            'serial_motor'               => 'nullable|string|max:60|unique:vehiculo_transporte,serial_motor_vtr,' . ($excludeId ?? 'NULL') . ',id_vtr',
            'tipo_vehiculo'              => 'required|in:' . $tipos,
            'modelo_id'                  => 'required|exists:modelo_vehiculo,id_mov',
            'anio'                       => 'required|integer|min:1990|max:' . date('Y'),
            'color'                      => 'required|string|max:50',
            'cantidad_pasajeros'         => 'required|integer|min:1|max:150',
            'peso_promedio_pasajero_kg'  => 'nullable|numeric|min:30|max:150',
            'peso'                       => 'required|numeric|min:500|max:50000',
            'tipo_combustible_id'        => 'required|exists:tipo_combustible,id_tcb',
            'transmision'                => 'required|in:' . $transmisiones,
            'cantidad_cilindros'         => 'required|integer|min:1|max:16',
            'cilindrada_litros'          => 'nullable|numeric|min:0.5|max:25',
            'tiene_aire_acondicionado'   => 'boolean',
            'recargo_consumo_aa_pct'     => 'nullable|numeric|min:0|max:100',
            'cantidad_ejes'              => 'required|integer|min:2|max:6',
            'cantidad_cauchos'           => 'required|integer|min:4|max:24',
            'medida_cauchos'             => 'nullable|string|max:60',
            'presion_cauchos_psi'        => 'nullable|integer|min:20|max:160',
            'capacidad_tanque_litros'    => 'required|numeric|min:1|max:1000',
            'nivel_combustible_actual'   => 'required|numeric|min:0|lte:capacidad_tanque_litros',
            'consumo_urbano'             => 'required|numeric|min:0.001|max:5',
            'consumo_carretera'          => 'required|numeric|min:0.001|max:5',
            'consumo_relenti'            => 'required|numeric|min:0.001|max:50',
            'km_actual'                  => 'required|numeric|min:0|max:9999999',
            'km_proximo_mantenimiento'   => 'required|numeric|min:0|max:9999999',
            'estado'                     => 'required|in:disponible,en_ruta,mantenimiento,inactivo',
            'sed_id'                     => 'nullable|exists:sede,id_sed',
        ];
    }

    public function index(Request $request)
    {
        $vehiculos = BusVehiculo::listarVehiculos($request->buscar, $request->estado, $request->input('activo', 1));
        return view('admin.transporte.maestros.bus_vehiculos.index', compact('vehiculos'));
    }

    public function create()
    {
        $modelos = BusModelo::activos()->with('busMarca')->orderBy('nombre_mov')->get();
        $marcas  = BusMarca::activos()->orderBy('nombre_mav')->get();
        $tipos   = BusTipoCombustible::activos()->orderBy('nombre_tcb')->get();
        $sedes   = Sede::where('status_id', 1)->orderBy('nombre_sed')->get();
        return view('admin.transporte.maestros.bus_vehiculos.create', compact('modelos', 'marcas', 'tipos', 'sedes'));
    }

    public function store(Request $request)
    {
        $this->prepararEntrada($request);
        $validated = $request->validate($this->rules());
        BusVehiculo::crearVehiculo($validated);
        return redirect()
            ->route('admin.transporte.maestros.bus_vehiculos.index')
            ->with('success', 'Vehículo registrado correctamente.');
    }

    public function edit(BusVehiculo $busVehiculo)
    {
        $modelos = BusModelo::activos()->with('busMarca')->orderBy('nombre_mov')->get();
        $marcas  = BusMarca::activos()->orderBy('nombre_mav')->get();
        $tipos   = BusTipoCombustible::activos()->orderBy('nombre_tcb')->get();
        $sedes   = Sede::where('status_id', 1)->orderBy('nombre_sed')->get();
        return view('admin.transporte.maestros.bus_vehiculos.edit', compact('busVehiculo', 'modelos', 'marcas', 'tipos', 'sedes'));
    }

    public function update(Request $request, BusVehiculo $busVehiculo)
    {
        $this->prepararEntrada($request);
        $validated = $request->validate($this->rules($busVehiculo->id_vtr));
        BusVehiculo::actualizarVehiculo($busVehiculo, $validated);
        return redirect()
            ->route('admin.transporte.maestros.bus_vehiculos.index')
            ->with('success', 'Vehículo actualizado correctamente.');
    }

    public function destroy(BusVehiculo $busVehiculo)
    {
        $busVehiculo->update(['status_id' => BusVehiculo::STATUS_INACTIVO, 'estado_operativo_vtr' => 'inactivo']);
        return redirect()
            ->route('admin.transporte.maestros.bus_vehiculos.index')
            ->with('success', 'Vehículo inactivado correctamente.');
    }

    public function activar(BusVehiculo $busVehiculo)
    {
        $busVehiculo->update(['status_id' => BusVehiculo::STATUS_ACTIVO, 'estado_operativo_vtr' => 'disponible']);
        return redirect()
            ->route('admin.transporte.maestros.bus_vehiculos.index')
            ->with('success', 'Vehículo activado correctamente.');
    }

    public function verificarPlaca(Request $request)
    {
        $query = BusVehiculo::todasLasSedes()->withTrashed()->where('placa_vtr', strtoupper(trim($request->placa)));
        if ($request->exclude) {
            $query->where('id_vtr', '!=', $request->exclude);
        }
        return response()->json(['existe' => $query->exists()]);
    }
}