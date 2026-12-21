<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BusVehiculo;
use App\Models\BusViaje;
use App\Models\Usuario;
use App\Support\Sedes\SedeActiva;
use App\Support\Transporte\FormatoApiTransporte;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BusVehiculoApiController extends Controller
{
    private const RELACIONES = ['modelo.busMarca', 'tipoCombustible', 'sede'];

    private function prepararEntrada(Request $request): void
    {
        if (is_string($request->input('placa'))) {
            $request->merge(['placa' => strtoupper(trim($request->input('placa')))]);
        }

        if ($request->filled('sede_id') && ! $request->filled('sed_id')) {
            $request->merge(['sed_id' => $request->input('sede_id')]);
        }

        $usuario = $request->user();
        if (! SedeActiva::puedeElegir($usuario instanceof Usuario ? $usuario : null)) {
            $sedeUsuario = SedeActiva::id();
            if ($sedeUsuario !== null) {
                $request->merge(['sed_id' => $sedeUsuario]);
            }
        }
    }

    private function rules(?int $excludeId = null): array
    {
        $tipos = implode(',', array_keys(BusVehiculo::TIPOS_VEHICULO));
        $transmisiones = implode(',', array_keys(BusVehiculo::TRANSMISIONES));

        return [
            'placa'                     => 'required|string|max:20|unique:vehiculo_transporte,placa_vtr,' . ($excludeId ?? 'NULL') . ',id_vtr,deleted_at,NULL',
            'numero_unidad'             => 'nullable|string|max:30',
            'serial_carroceria'         => 'nullable|string|max:60|unique:vehiculo_transporte,serial_carroceria_vtr,' . ($excludeId ?? 'NULL') . ',id_vtr,deleted_at,NULL',
            'serial_motor'              => 'nullable|string|max:60|unique:vehiculo_transporte,serial_motor_vtr,' . ($excludeId ?? 'NULL') . ',id_vtr,deleted_at,NULL',
            'tipo_vehiculo'             => 'nullable|in:' . $tipos,
            'modelo_id'                 => 'required|exists:modelo_vehiculo,id_mov,deleted_at,NULL',
            'anio'                      => 'required|integer|min:1950|max:' . ((int) date('Y') + 1),
            'color'                     => 'required|string|max:50',
            'peso'                      => 'nullable|numeric|min:0|max:100000',
            'cantidad_pasajeros'        => 'required|integer|min:1|max:150',
            'peso_promedio_pasajero_kg' => 'nullable|numeric|min:30|max:150',
            'tipo_combustible_id'       => 'required|exists:tipo_combustible,id_tcb,deleted_at,NULL',
            'transmision'               => 'nullable|in:' . $transmisiones,
            'cantidad_cilindros'        => 'required|integer|min:1|max:16',
            'cilindrada_litros'         => 'nullable|numeric|min:0.5|max:25',
            'tiene_aire_acondicionado'  => 'nullable|boolean',
            'recargo_consumo_aa_pct'    => 'nullable|numeric|min:0|max:100',
            'cantidad_ejes'             => 'nullable|integer|min:2|max:6',
            'cantidad_cauchos'          => 'nullable|integer|min:4|max:24',
            'medida_cauchos'            => 'nullable|string|max:60',
            'presion_cauchos_psi'       => 'nullable|integer|min:20|max:160',
            'capacidad_tanque_litros'   => 'required|numeric|min:1|max:2000',
            'consumo_litros_km'         => 'required|numeric|min:0.001|max:5',
            'km_actual'                 => 'required|numeric|min:0|max:9999999',
            'km_proximo_mantenimiento'  => 'nullable|numeric|min:0|max:9999999|gte:km_actual',
            'sed_id'                    => 'required|exists:sede,id_sed',
            'estado'                    => 'required|in:disponible,en_ruta,mantenimiento,inactivo',
        ];
    }

    private function columnas(array $validated, bool $esCreacion = false): array
    {
        $columnas = [
            'placa_vtr'                   => $validated['placa'],
            'mov_id'                      => $validated['modelo_id'],
            'anio_vtr'                    => $validated['anio'],
            'color_vtr'                   => trim((string) $validated['color']),
            'capacidad_pasajeros_vtr'     => $validated['cantidad_pasajeros'],
            'tcb_id'                      => $validated['tipo_combustible_id'],
            'cantidad_cilindros_vtr'      => $validated['cantidad_cilindros'],
            'capacidad_tanque_litros_vtr' => $validated['capacidad_tanque_litros'],
            'consumo_urbano_vtr'          => $validated['consumo_litros_km'],
            'km_actual_vtr'               => $validated['km_actual'],
            'sed_id'                      => $validated['sed_id'],
            'estado_operativo_vtr'        => $validated['estado'],
            'status_id'                   => $validated['estado'] === 'inactivo' ? 2 : 1,
        ];

        $opcionales = [
            'numero_unidad'             => 'numero_unidad_vtr',
            'serial_carroceria'         => 'serial_carroceria_vtr',
            'serial_motor'              => 'serial_motor_vtr',
            'tipo_vehiculo'             => 'tipo_vehiculo_vtr',
            'transmision'               => 'transmision_vtr',
            'cilindrada_litros'         => 'cilindrada_litros_vtr',
            'tiene_aire_acondicionado'  => 'tiene_aire_acondicionado_vtr',
            'recargo_consumo_aa_pct'    => 'recargo_consumo_aa_pct_vtr',
            'cantidad_ejes'             => 'cantidad_ejes_vtr',
            'cantidad_cauchos'          => 'cantidad_cauchos_vtr',
            'medida_cauchos'            => 'medida_cauchos_vtr',
            'presion_cauchos_psi'       => 'presion_cauchos_psi_vtr',
            'peso_promedio_pasajero_kg' => 'peso_promedio_pasajero_kg_vtr',
        ];

        foreach ($opcionales as $campo => $col) {
            if (array_key_exists($campo, $validated) && $validated[$campo] !== null && $validated[$campo] !== '') {
                $columnas[$col] = is_string($validated[$campo]) ? trim($validated[$campo]) : $validated[$campo];
            }
        }

        if (array_key_exists('peso', $validated) && $validated['peso'] !== null) {
            $columnas['peso_vtr'] = $validated['peso'];
        } elseif ($esCreacion) {
            $columnas['peso_vtr'] = 0;
        }

        if (array_key_exists('km_proximo_mantenimiento', $validated) && $validated['km_proximo_mantenimiento'] !== null) {
            $columnas['km_proximo_mantenimiento_vtr'] = $validated['km_proximo_mantenimiento'];
        } elseif ($esCreacion) {
            $columnas['km_proximo_mantenimiento_vtr'] = $validated['km_actual'];
        }

        return $columnas;
    }

    public function index(Request $request): JsonResponse
    {
        $buscar = trim((string) $request->buscar);
        $perPage = min(max($request->integer('per_page', 10), 1), 100);

        $query = BusVehiculo::query()->with(self::RELACIONES);

        if ($request->filled('activo')) {
            $query->where('status_id', $request->boolean('activo') ? 1 : 2);
        } elseif ($request->filled('estado')) {
            $query->where('estado_operativo_vtr', $request->string('estado')->toString());
        }

        if ($buscar !== '') {
            $escaped = addcslashes(mb_strtolower($buscar), '\\%_');
            $patron = "%{$escaped}%";
            $query->where(fn ($s) => $s->whereRaw('LOWER(placa_vtr) LIKE ?', [$patron])
                ->orWhereRaw('LOWER(color_vtr) LIKE ?', [$patron])
                ->orWhereRaw('LOWER(numero_unidad_vtr) LIKE ?', [$patron])
                ->orWhereRaw('LOWER(serial_carroceria_vtr) LIKE ?', [$patron])
                ->orWhereRaw('LOWER(serial_motor_vtr) LIKE ?', [$patron])
                ->orWhereRaw('LOWER(medida_cauchos_vtr) LIKE ?', [$patron]));
        }

        $vehiculos = $query
            ->orderBy('placa_vtr')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn ($vehiculo) => FormatoApiTransporte::vehiculo($vehiculo));

        return response()->json([
            'success' => true,
            'data'    => $vehiculos,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->prepararEntrada($request);
        $validated = $request->validate($this->rules());

        if ($this->existePlaca($validated['placa'])) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe un vehículo registrado con esa placa.',
            ], 422);
        }

        try {
            $vehiculo = BusVehiculo::create($this->columnas($validated, true));
        } catch (QueryException $e) {
            if ($this->esErrorUnico($e)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ya existe un vehículo registrado con esa placa.',
                ], 422);
            }
            throw $e;
        }

        $vehiculo->refresh()->load(self::RELACIONES);

        return response()->json([
            'success' => true,
            'message' => 'Vehículo registrado correctamente.',
            'data'    => FormatoApiTransporte::vehiculo($vehiculo, true),
        ], 201);
    }

    public function show(BusVehiculo $vehiculo): JsonResponse
    {
        $vehiculo->load(self::RELACIONES);

        return response()->json([
            'success' => true,
            'data'    => FormatoApiTransporte::vehiculo($vehiculo, true),
        ]);
    }

    public function update(Request $request, BusVehiculo $vehiculo): JsonResponse
    {
        $this->prepararEntrada($request);
        $validated = $request->validate($this->rules($vehiculo->id_vtr));

        if ($this->existePlaca($validated['placa'], $vehiculo->id_vtr)) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe un vehículo registrado con esa placa.',
            ], 422);
        }

        if ($vehiculo->estado_operativo_vtr === 'en_ruta' && $validated['estado'] !== 'en_ruta') {
            return response()->json([
                'success' => false,
                'message' => 'No se puede cambiar el estado operativo mientras el vehículo se encuentra En Ruta.',
            ], 422);
        }

        if ($validated['estado'] === 'inactivo' && $this->tieneViajesPendientes($vehiculo->id_vtr)) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede inactivar el vehículo: tiene viajes programados o en curso.',
            ], 422);
        }

        try {
            $vehiculo->update($this->columnas($validated));
        } catch (QueryException $e) {
            if ($this->esErrorUnico($e)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ya existe un vehículo registrado con esa placa.',
                ], 422);
            }
            throw $e;
        }

        return response()->json([
            'success' => true,
            'message' => 'Vehículo actualizado correctamente.',
            'data'    => FormatoApiTransporte::vehiculo($vehiculo->fresh()->load(self::RELACIONES), true),
        ]);
    }

    public function toggle(BusVehiculo $vehiculo): JsonResponse
    {
        $resultado = DB::transaction(function () use ($vehiculo) {
            $bloqueado = BusVehiculo::lockForUpdate()->findOrFail($vehiculo->id_vtr);
            $activar = (int) $bloqueado->status_id !== 1;

            if (! $activar && ($bloqueado->estado_operativo_vtr === 'en_ruta' || $this->tieneViajesPendientes($bloqueado->id_vtr))) {
                return null;
            }

            $bloqueado->update([
                'status_id'            => $activar ? 1 : 2,
                'estado_operativo_vtr' => $activar ? 'disponible' : 'inactivo',
            ]);

            return [$activar, $bloqueado->fresh()->load(self::RELACIONES)];
        });

        if ($resultado === null) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede inactivar el vehículo: tiene viajes programados o en curso.',
            ], 422);
        }

        [$activar, $actualizado] = $resultado;

        return response()->json([
            'success' => true,
            'message' => $activar ? 'Vehículo activado correctamente.' : 'Vehículo inactivado correctamente.',
            'data'    => FormatoApiTransporte::vehiculo($actualizado, true),
        ]);
    }

    public function destroy(BusVehiculo $vehiculo): JsonResponse
    {
        $eliminado = DB::transaction(function () use ($vehiculo) {
            $bloqueado = BusVehiculo::lockForUpdate()->findOrFail($vehiculo->id_vtr);

            if ($bloqueado->estado_operativo_vtr === 'en_ruta' || $this->tieneViajesPendientes($bloqueado->id_vtr)) {
                return false;
            }

            $bloqueado->delete();

            return true;
        });

        if (! $eliminado) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede eliminar el vehículo: tiene viajes programados o en curso.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Vehículo eliminado del sistema permanentemente.',
        ]);
    }

    private function tieneViajesPendientes(int $vehiculoId): bool
    {
        return BusViaje::todasLasSedes()
            ->where('vtr_id', $vehiculoId)
            ->whereIn('estado_viaje_vjt', ['programado', 'en_curso'])
            ->exists();
    }

    private function existePlaca(string $placa, ?int $excludeId = null): bool
    {
        return BusVehiculo::todasLasSedes()
            ->whereRaw('LOWER(placa_vtr) = ?', [mb_strtolower($placa)])
            ->when($excludeId !== null, fn ($q) => $q->where('id_vtr', '!=', $excludeId))
            ->exists();
    }

    private function esErrorUnico(QueryException $e): bool
    {
        $state = $e->errorInfo[0] ?? '';

        return $state === '23505' || $state === '23000';
    }
}
