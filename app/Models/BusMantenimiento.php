<?php

namespace App\Models;

use App\Traits\ConvierteAMayusculasNoEloquent;
use App\Traits\PerteneceASedePorRelacion;
use App\Traits\RegistraAutoria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BusMantenimiento extends Model
{
    use ConvierteAMayusculasNoEloquent;
    use PerteneceASedePorRelacion;
    use RegistraAutoria;
    use SoftDeletes;

    public const COLUMNAS_FORMULARIO = [
        'bus_vehiculo_id' => 'vtr_id',
        'tipo'            => 'tipo_mnv',
        'titulo'          => 'titulo_mnv',
        'descripcion'     => 'descripcion_mnv',
        'costo'           => 'costo_mnv',
        'fecha'           => 'fecha_mnv',
        'km_al_servicio'  => 'km_al_servicio_mnv',
        'km_al_llegar'    => 'km_al_llegar_mnv',
        'proximo_km'      => 'proximo_km_mnv',
        'proxima_fecha'   => 'proxima_fecha_mnv',
        'estado'          => 'estado_mnv',
    ];

    protected $relacionSede = 'vehiculo';

    protected $table = 'mantenimiento_vehiculo';

    protected $primaryKey = 'id_mnv';

    protected $fillable = [
        'vtr_id',
        'tipo_mnv',
        'titulo_mnv',
        'descripcion_mnv',
        'costo_mnv',
        'fecha_mnv',
        'km_al_servicio_mnv',
        'km_al_llegar_mnv',
        'proximo_km_mnv',
        'proxima_fecha_mnv',
        'estado_mnv',
        'use_id',
        'status_id',
    ];

    protected $casts = [
        'fecha_mnv'         => 'date',
        'proxima_fecha_mnv' => 'date',
    ];

    public function vehiculo()
    {
        return $this->belongsTo(BusVehiculo::class, 'vtr_id', 'id_vtr');
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'use_id', 'id_use');
    }

    public function getDescripcionMnvAttribute($value): string
    {
        return $value ?? 'Ninguna';
    }

    public static function columnasDesdeFormulario(array $datos): array
    {
        $columnas = [];

        foreach (self::COLUMNAS_FORMULARIO as $campo => $columna) {
            if (array_key_exists($campo, $datos)) {
                $columnas[$columna] = $datos[$campo];
            }
        }

        return $columnas;
    }

    public static function listarMantenimientos($buscar = null, $estado = null)
    {
        return self::query()
            ->with(['vehiculo'])
            ->when($buscar, fn ($q) => $q->where(fn ($sub) => $sub
                ->where('titulo_mnv', 'like', "%{$buscar}%")
                ->orWhereHas('vehiculo', fn ($q2) => $q2->where('placa_vtr', 'like', "%{$buscar}%"))))
            ->when($estado !== null && $estado !== '', fn ($q) => $q->where('estado_mnv', $estado))
            ->orderBy('fecha_mnv', 'desc')
            ->paginate(10)
            ->withQueryString();
    }

    public static function crearMantenimiento(array $datos, int $usuarioId): self
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($datos, $usuarioId) {
            $mantenimiento = self::create(array_merge(self::columnasDesdeFormulario($datos), ['use_id' => $usuarioId]));
            self::sincronizarVehiculo((int) $mantenimiento->vtr_id, $datos);

            return $mantenimiento;
        });
    }

    public static function actualizarMantenimiento(self $mantenimiento, array $datos): self
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($mantenimiento, $datos) {
            $vehiculoAnteriorId = (int) $mantenimiento->vtr_id;
            $mantenimiento->update(self::columnasDesdeFormulario($datos));
            $vehiculoNuevoId = (int) $mantenimiento->vtr_id;

            self::sincronizarVehiculo($vehiculoNuevoId, $datos);

            if ($vehiculoAnteriorId !== $vehiculoNuevoId) {
                self::sincronizarEstadoVehiculo($vehiculoAnteriorId);
            }

            return $mantenimiento;
        });
    }

    public static function eliminarMantenimiento(self $mantenimiento): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($mantenimiento) {
            $vehiculoId = (int) $mantenimiento->vtr_id;
            $mantenimiento->delete();
            self::sincronizarEstadoVehiculo($vehiculoId);
        });
    }

    public static function sincronizarVehiculo(int $vehiculoId, array $datos = []): void
    {
        $vehiculo = BusVehiculo::todasLasSedes()->whereKey($vehiculoId)->lockForUpdate()->first();
        if (! $vehiculo) {
            return;
        }

        $actualizaciones = [];

        $kmActual = (float) ($vehiculo->km_actual_vtr ?? 0);
        $kmLlegar = isset($datos['km_al_llegar']) && $datos['km_al_llegar'] !== '' && $datos['km_al_llegar'] !== null
            ? (float) $datos['km_al_llegar']
            : null;
        $kmServicio = isset($datos['km_al_servicio']) && $datos['km_al_servicio'] !== '' && $datos['km_al_servicio'] !== null
            ? (float) $datos['km_al_servicio']
            : null;

        $kmMayorReportado = max($kmLlegar ?? 0, $kmServicio ?? 0);
        if ($kmMayorReportado > $kmActual) {
            $actualizaciones['km_actual_vtr'] = $kmMayorReportado;
        }

        if (isset($datos['proximo_km']) && $datos['proximo_km'] !== '' && $datos['proximo_km'] !== null) {
            $actualizaciones['km_proximo_mantenimiento_vtr'] = (float) $datos['proximo_km'];
        }

        $tieneEnProceso = self::todasLasSedes()
            ->where('vtr_id', $vehiculoId)
            ->where('estado_mnv', 'en_proceso')
            ->exists();

        if ($tieneEnProceso) {
            if ($vehiculo->estado_operativo_vtr !== 'mantenimiento') {
                $actualizaciones['estado_operativo_vtr'] = 'mantenimiento';
            }
        } elseif ($vehiculo->estado_operativo_vtr === 'mantenimiento') {
            $actualizaciones['estado_operativo_vtr'] = 'disponible';
        }

        if ($actualizaciones !== []) {
            $vehiculo->update($actualizaciones);
        }
    }

    public static function sincronizarEstadoVehiculo(int $vehiculoId): void
    {
        self::sincronizarVehiculo($vehiculoId, []);
    }

    public function getEstadoBadgeAttribute(): string
    {
        return match ($this->estado_mnv) {
            'pendiente'  => '<span class="rd-badge rd-badge-warning">Pendiente</span>',
            'en_proceso' => '<span class="rd-badge rd-badge-info">En Proceso</span>',
            'completado' => '<span class="rd-badge rd-badge-success">Completado</span>',
            default      => '<span class="rd-badge">-</span>',
        };
    }
}
