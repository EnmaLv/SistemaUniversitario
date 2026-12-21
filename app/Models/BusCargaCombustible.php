<?php

namespace App\Models;

use App\Traits\PerteneceASedePorRelacion;
use App\Traits\RegistraAutoria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class BusCargaCombustible extends Model
{
    use PerteneceASedePorRelacion;
    use RegistraAutoria;
    use SoftDeletes;

    public const COLUMNAS_FORMULARIO = [
        'bus_vehiculo_id'         => 'vtr_id',
        'bus_tipo_combustible_id' => 'tcb_id',
        'fecha'                   => 'fecha_ccb',
        'litros'                  => 'litros_ccb',
        'precio_litros'           => 'precio_litro_ccb',
        'km_al_cargar'            => 'km_al_cargar_ccb',
        'observaciones'           => 'observaciones_ccb',
    ];

    protected $relacionSede = 'vehiculo';

    protected $table = 'carga_combustible';

    protected $primaryKey = 'id_ccb';

    protected $fillable = [
        'vtr_id',
        'tcb_id',
        'fecha_ccb',
        'litros_ccb',
        'precio_litro_ccb',
        'total_ccb',
        'km_al_cargar_ccb',
        'observaciones_ccb',
        'status_id',
    ];

    protected $casts = [
        'fecha_ccb'        => 'date',
        'litros_ccb'       => 'decimal:2',
        'precio_litro_ccb' => 'decimal:2',
        'total_ccb'        => 'decimal:2',
        'km_al_cargar_ccb' => 'decimal:2',
    ];

    public function vehiculo()
    {
        return $this->belongsTo(BusVehiculo::class, 'vtr_id', 'id_vtr');
    }

    public function tipoCombustible()
    {
        return $this->belongsTo(BusTipoCombustible::class, 'tcb_id', 'id_tcb');
    }

    public static function columnasDesdeFormulario(array $datos): array
    {
        $columnas = [];

        foreach (self::COLUMNAS_FORMULARIO as $campo => $columna) {
            if (array_key_exists($campo, $datos)) {
                $columnas[$columna] = $datos[$campo];
            }
        }

        if (isset($columnas['litros_ccb'], $columnas['precio_litro_ccb'])) {
            $columnas['total_ccb'] = round((float) $columnas['litros_ccb'] * (float) $columnas['precio_litro_ccb'], 2);
        }

        return $columnas;
    }

    /**
     * Simula el nivel de combustible teniendo en cuenta el traslado ida/vuelta
     * a la estación de servicio según el delta de odómetro (km_al_llegar - km_actual)
     * y el consumo urbano del vehículo.
     */
    public static function calcularSimulacionTanque(
        BusVehiculo $vehiculo,
        float $litros,
        float $kmAlLlegar,
        ?float $nivelBase = null,
        ?float $kmBase = null
    ): array {
        $capacidad = (float) ($vehiculo->capacidad_tanque_litros_vtr ?? 0);
        $nivelActual = $nivelBase ?? (float) ($vehiculo->nivel_combustible_actual_vtr ?? 0);
        $kmActual = $kmBase ?? (float) ($vehiculo->km_actual_vtr ?? 0);

        $consumoPorKm = (float) ($vehiculo->consumo_urbano_vtr > 0
            ? $vehiculo->consumo_urbano_vtr
            : ($vehiculo->consumo_carretera_vtr ?? 0));

        $distanciaTraslado = max(0.0, $kmAlLlegar - $kmActual);
        $consumoTraslado = round($distanciaTraslado * $consumoPorKm, 2);
        $consumoIda = $consumoTraslado / 2.0;
        $consumoVuelta = $consumoTraslado / 2.0;

        $nivelEnBomba = max(0.0, $nivelActual - $consumoIda);
        $maxLitrosCargables = max(0.0, round($capacidad - $nivelEnBomba, 2));
        $nivelTrasCarga = min($capacidad, $nivelEnBomba + $litros);
        $nivelFinal = max(0.0, round($nivelTrasCarga - $consumoVuelta, 2));

        return [
            'capacidad'            => round($capacidad, 2),
            'nivel_actual'         => round($nivelActual, 2),
            'distancia_traslado'   => round($distanciaTraslado, 2),
            'consumo_por_km'       => $consumoPorKm,
            'consumo_traslado'     => $consumoTraslado,
            'consumo_ida'          => round($consumoIda, 2),
            'consumo_vuelta'       => round($consumoVuelta, 2),
            'nivel_en_bomba'       => round($nivelEnBomba, 2),
            'max_litros_cargables' => $maxLitrosCargables,
            'nivel_final'          => $nivelFinal,
        ];
    }

    public static function listarCargas($buscar = null, $vehiculoId = null)
    {
        return self::query()
            ->with(['vehiculo', 'tipoCombustible'])
            ->when($buscar, fn ($q) => $q->where(fn ($sub) => $sub
                ->whereHas('vehiculo', fn ($q2) => $q2->where('placa_vtr', 'like', "%{$buscar}%"))
                ->orWhereHas('tipoCombustible', fn ($q2) => $q2->where('nombre_tcb', 'like', "%{$buscar}%"))
                ->orWhere('observaciones_ccb', 'like', "%{$buscar}%")))
            ->when($vehiculoId, fn ($q) => $q->where('vtr_id', $vehiculoId))
            ->orderBy('fecha_ccb', 'desc')
            ->orderBy('id_ccb', 'desc')
            ->paginate(10)
            ->withQueryString();
    }

    public static function crearCarga(array $datos): self
    {
        $columnas = self::columnasDesdeFormulario($datos);

        return DB::transaction(function () use ($columnas) {
            $carga = self::create($columnas);

            $vehiculo = BusVehiculo::todasLasSedes()
                ->whereKey($carga->vtr_id)
                ->lockForUpdate()
                ->first();

            if ($vehiculo) {
                $sim = self::calcularSimulacionTanque(
                    $vehiculo,
                    (float) $carga->litros_ccb,
                    (float) $carga->km_al_cargar_ccb
                );

                $vehiculo->update([
                    'nivel_combustible_actual_vtr' => $sim['nivel_final'],
                    'km_actual_vtr'                => max((float) $vehiculo->km_actual_vtr, (float) $carga->km_al_cargar_ccb),
                ]);
            }

            return $carga;
        });
    }

    public static function actualizarCarga(self $carga, array $datos): self
    {
        $litrosAnteriores = (float) $carga->litros_ccb;
        $vehiculoAnteriorId = (int) $carga->vtr_id;
        $columnas = self::columnasDesdeFormulario($datos);

        return DB::transaction(function () use ($carga, $columnas, $litrosAnteriores, $vehiculoAnteriorId) {
            $carga->update($columnas);
            $vehiculoNuevoId = (int) $carga->vtr_id;

            if ($vehiculoAnteriorId !== $vehiculoNuevoId) {
                $vehiculoAnt = BusVehiculo::todasLasSedes()->whereKey($vehiculoAnteriorId)->lockForUpdate()->first();
                if ($vehiculoAnt) {
                    $nivelAnt = max(0, (float) $vehiculoAnt->nivel_combustible_actual_vtr - $litrosAnteriores);
                    $vehiculoAnt->update(['nivel_combustible_actual_vtr' => round($nivelAnt, 2)]);
                }

                $vehiculoNuevo = BusVehiculo::todasLasSedes()->whereKey($vehiculoNuevoId)->lockForUpdate()->first();
                if ($vehiculoNuevo) {
                    $sim = self::calcularSimulacionTanque(
                        $vehiculoNuevo,
                        (float) $carga->litros_ccb,
                        (float) $carga->km_al_cargar_ccb
                    );
                    $vehiculoNuevo->update([
                        'nivel_combustible_actual_vtr' => $sim['nivel_final'],
                        'km_actual_vtr'                => max((float) $vehiculoNuevo->km_actual_vtr, (float) $carga->km_al_cargar_ccb),
                    ]);
                }
            } else {
                $vehiculo = BusVehiculo::todasLasSedes()->whereKey($vehiculoNuevoId)->lockForUpdate()->first();
                if ($vehiculo) {
                    $diferenciaLitros = (float) $columnas['litros_ccb'] - $litrosAnteriores;
                    $nuevoNivel = (float) $vehiculo->nivel_combustible_actual_vtr + $diferenciaLitros;
                    $nuevoNivel = max(0, min($nuevoNivel, (float) $vehiculo->capacidad_tanque_litros_vtr));

                    $vehiculo->update([
                        'nivel_combustible_actual_vtr' => round($nuevoNivel, 2),
                        'km_actual_vtr'                => max((float) $vehiculo->km_actual_vtr, (float) $carga->km_al_cargar_ccb),
                    ]);
                }
            }

            return $carga;
        });
    }

    public static function eliminarCarga(self $carga): void
    {
        DB::transaction(function () use ($carga) {
            $vehiculo = BusVehiculo::todasLasSedes()
                ->whereKey($carga->vtr_id)
                ->lockForUpdate()
                ->first();

            $litros = (float) $carga->litros_ccb;
            $carga->delete();

            if ($vehiculo) {
                $nuevoNivel = max(0, round((float) $vehiculo->nivel_combustible_actual_vtr - $litros, 2));
                $vehiculo->update(['nivel_combustible_actual_vtr' => $nuevoNivel]);
            }
        });
    }
}
