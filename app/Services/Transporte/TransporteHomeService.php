<?php

namespace App\Services\Transporte;

use App\Models\BusCargaCombustible;
use App\Models\BusMantenimiento;
use App\Models\BusRuta;
use App\Models\BusVehiculo;
use App\Models\BusViaje;
use App\Models\Usuario;
use Carbon\Carbon;

class TransporteHomeService
{
    /**
     * Devuelve todos los datos iniciales del panel estadístico de Transporte.
     */
    public function getDashboardData(array $filtros = []): array
    {
        $fechaInicio = $filtros['start_date'] ?? Carbon::now()->subDays(30)->toDateString();
        $fechaFin    = $filtros['end_date']   ?? Carbon::now()->toDateString();

        $viajes  = $this->consultar($filtros, $fechaInicio, $fechaFin);
        $resumen = $this->calcularResumen($viajes, $fechaInicio, $fechaFin, $filtros['vehiculo_id'] ?? null);

        return [
            'fechaInicio' => $fechaInicio,
            'fechaFin'    => $fechaFin,
            'vehiculoId'  => $filtros['vehiculo_id'] ?? null,
            'viajes'      => $viajes,
            'resumen'     => $resumen,
            'vehiculos'   => BusVehiculo::activos()->orderBy('placa_vtr')->get(['id_vtr', 'placa_vtr']),
            'rutas'       => BusRuta::activos()->orderBy('nombre_rtr')->get(['id_rtr', 'nombre_rtr']),
            'conductores' => $this->conductoresElegibles(),
        ];
    }

    /**
     * Query armada con filtros dinámicos.
     */
    protected function consultar(array $f, string $inicio, string $fin)
    {
        $query = BusViaje::with([
            'vehiculo.modelo',
            'ruta',
            'conductor.persona',
        ])
            ->whereBetween('fecha_inicio_vjt', [$inicio . ' 00:00:00', $fin . ' 23:59:59']);

        if (!empty($f['vehiculo_id'])) {
            $query->where('vtr_id', $f['vehiculo_id']);
        }
        if (!empty($f['ruta_id'])) {
            $query->where('rtr_id', $f['ruta_id']);
        }
        if (!empty($f['conductor_id'])) {
            $query->where('conductor_use_id', $f['conductor_id']);
        }
        if (!empty($f['turno'])) {
            $query->where('turno_vjt', $f['turno']);
        }
        if (!empty($f['estado'])) {
            $query->where('estado_viaje_vjt', $f['estado']);
        }

        return $query->orderBy('fecha_inicio_vjt', 'desc')->get();
    }

    /**
     * Conductores disponibles para el filtro.
     */
    protected function conductoresElegibles()
    {
        return Usuario::with('persona:id_per,nombres_per,apellidos_per')
            ->whereHas('roles', function ($q) {
                $q->whereIn('nombre_rol', ['conductor', 'chofer']);
            })
            ->get()
            ->map(function ($u) {
                $u->nombre_completo = trim(
                    ($u->persona->nombres_per ?? '') . ' ' . ($u->persona->apellidos_per ?? '')
                ) ?: ('Usuario #' . $u->id_use);
                return $u;
            });
    }

    /**
     * Toda la lógica de cálculo del resumen.
     */
    protected function calcularResumen($viajes, $fechaInicio, $fechaFin, $vehiculoId = null): array
    {
        $resumen = [
            'total_viajes'              => $viajes->count(),
            'total_pasajeros'           => 0,
            'total_km'                  => 0,
            'total_litros'              => 0,
            'total_costo_combustible'   => 0,
            'total_costo_mantenimiento' => 0,
            'km_promedio_viaje'         => 0,
            'pasajeros_promedio'        => 0,
            'eficiencia_km_l'           => 0,
            'costo_por_km'              => 0,
            'costo_por_pasajero'        => 0,
            'viajes_con_desvio'         => 0,
            'por_estado' => [
                'finalizado' => 0,
                'en_curso'   => 0,
                'programado' => 0,
                'cancelado'  => 0,
            ],
            'por_turno' => [
                'mañana' => 0,
                'tarde'  => 0,
                'noche'  => 0,
            ],
            'mantenimientos' => [
                'pendiente'  => 0,
                'en_proceso' => 0,
                'completado' => 0,
            ],
            'distribucion_horas'    => [],
            'flujo_semanal'         => [],
            'pasajeros_por_dia'     => [],
            'rutas'                 => [],
            'vehiculos'             => [],
            'conductores'           => [],
        ];

        $horasBloques    = [];
        $flujoSemanal    = [];
        $pasajerosPorDia = [];
        $rutasSet        = [];
        $vehiculosSet    = [];
        $conductoresSet  = [];

        foreach ($viajes as $v) {
            // Estado y turno
            if (isset($resumen['por_estado'][$v->estado_viaje_vjt])) {
                $resumen['por_estado'][$v->estado_viaje_vjt]++;
            }
            if (isset($resumen['por_turno'][$v->turno_vjt])) {
                $resumen['por_turno'][$v->turno_vjt]++;
            }

            // Totales
            $resumen['total_km']        += (float) $v->distancia_km_vjt;
            $resumen['total_litros']    += (float) $v->litros_gastados_vjt;
            $resumen['total_pasajeros'] += (int) $v->total_pasajeros_vjt;

            if ($v->hubo_desvio_vjt) {
                $resumen['viajes_con_desvio']++;
            }

            // Agrupaciones temporales
            if ($v->fecha_inicio_vjt) {
                $fecha = Carbon::parse($v->fecha_inicio_vjt);

                $semanaKey = $fecha->format('W-Y');
                $flujoSemanal[$semanaKey] = ($flujoSemanal[$semanaKey] ?? 0) + 1;

                $bloque = $fecha->format('h:00 A');
                $horasBloques[$bloque] = ($horasBloques[$bloque] ?? 0) + 1;

                $diaKey = $fecha->format('Y-m-d');
                $pasajerosPorDia[$diaKey] = ($pasajerosPorDia[$diaKey] ?? 0) + (int) $v->total_pasajeros_vjt;
            }

            // Agrupaciones por ruta / vehículo / conductor
            $nombreRuta = $v->ruta->nombre_rtr ?? 'Sin ruta';
            $rutasSet[$nombreRuta] = ($rutasSet[$nombreRuta] ?? 0) + (int) $v->total_pasajeros_vjt;

            $placa = $v->vehiculo->placa_vtr ?? 'Sin placa';
            $vehiculosSet[$placa] = ($vehiculosSet[$placa] ?? 0) + (float) $v->distancia_km_vjt;

            if ($v->conductor && $v->conductor->persona) {
                $nombreCond = trim(
                    ($v->conductor->persona->nombres_per ?? '') . ' ' .
                    ($v->conductor->persona->apellidos_per ?? '')
                ) ?: ('Conductor #' . $v->conductor_use_id);
                $conductoresSet[$nombreCond] = ($conductoresSet[$nombreCond] ?? 0) + 1;
            }
        }

        // Costo de combustible en el período (desde carga_combustible)
        $resumen['total_costo_combustible'] = (float) BusCargaCombustible::query()
            ->whereBetween('fecha_ccb', [$fechaInicio, $fechaFin])
            ->when($vehiculoId, fn ($q) => $q->where('vtr_id', $vehiculoId))
            ->sum('total_ccb');

        // Promedios y ratios
        if ($resumen['total_viajes'] > 0) {
            $resumen['km_promedio_viaje']  = round($resumen['total_km'] / $resumen['total_viajes'], 2);
            $resumen['pasajeros_promedio'] = round($resumen['total_pasajeros'] / $resumen['total_viajes'], 2);
        }
        if ($resumen['total_litros'] > 0) {
            $resumen['eficiencia_km_l'] = round($resumen['total_km'] / $resumen['total_litros'], 2);
        }
        if ($resumen['total_km'] > 0) {
            $resumen['costo_por_km'] = round($resumen['total_costo_combustible'] / $resumen['total_km'], 2);
        }
        if ($resumen['total_pasajeros'] > 0) {
            $resumen['costo_por_pasajero'] = round(
                $resumen['total_costo_combustible'] / $resumen['total_pasajeros'], 2
            );
        }

        // Hora pico
        arsort($horasBloques);
        $resumen['hora_pico'] = !empty($horasBloques) ? array_key_first($horasBloques) : 'N/A';
        $resumen['distribucion_horas'] = $horasBloques;

        // Flujo semanal ordenado
        ksort($flujoSemanal);
        $resumen['flujo_semanal'] = $flujoSemanal;

        // Pasajeros por día ordenado
        ksort($pasajerosPorDia);
        $resumen['pasajeros_por_dia'] = $pasajerosPorDia;

        // Agrupaciones ordenadas
        arsort($rutasSet);
        arsort($vehiculosSet);
        arsort($conductoresSet);
        $resumen['rutas']       = $rutasSet;
        $resumen['vehiculos']   = $vehiculosSet;
        $resumen['conductores'] = $conductoresSet;

        // Mantenimientos (consolidado en 1 sola consulta agregada PostgreSQL)
        $statsMant = BusMantenimiento::query()
            ->selectRaw("
                COUNT(*) FILTER (WHERE estado_mnv = 'pendiente') AS pendiente,
                COUNT(*) FILTER (WHERE estado_mnv = 'en_proceso') AS en_proceso,
                COUNT(*) FILTER (WHERE estado_mnv = 'completado') AS completado,
                COALESCE(SUM(costo_mnv), 0) AS total_costo
            ")
            ->first();

        $resumen['mantenimientos']['pendiente']  = (int) ($statsMant->pendiente ?? 0);
        $resumen['mantenimientos']['en_proceso'] = (int) ($statsMant->en_proceso ?? 0);
        $resumen['mantenimientos']['completado'] = (int) ($statsMant->completado ?? 0);
        $resumen['total_costo_mantenimiento']    = (float) ($statsMant->total_costo ?? 0);

        // Promedio semanal
        $semanas = 1;
        if ($fechaInicio && $fechaFin) {
            $semanas = max(1, Carbon::parse($fechaInicio)->diffInDays(Carbon::parse($fechaFin))) / 7;
        }
        $resumen['promedio_semanal'] = round($resumen['total_viajes'] / max(0.1, $semanas), 1);

        // Comparativa vs período anterior
        $resumen['comparativa_viajes'] = 0;
        if ($fechaInicio && $fechaFin) {
            $inicio     = Carbon::parse($fechaInicio);
            $fin        = Carbon::parse($fechaFin);
            $dias       = $inicio->diffInDays($fin);
            $prevFin    = $inicio->copy()->subDay();
            $prevInicio = $prevFin->copy()->subDays($dias);

            $prev = BusViaje::whereBetween('fecha_inicio_vjt', [
                $prevInicio->toDateString() . ' 00:00:00',
                $prevFin->toDateString() . ' 23:59:59',
            ])->count();

            if ($prev > 0) {
                $resumen['comparativa_viajes'] = round(
                    (($resumen['total_viajes'] - $prev) / $prev) * 100, 1
                );
            } elseif ($resumen['total_viajes'] > 0) {
                $resumen['comparativa_viajes'] = 100;
            }
        }

        return $resumen;
    }
}