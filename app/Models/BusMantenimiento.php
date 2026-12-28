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

    public const CATEGORIAS_SERVICIO = [
        'general'           => 'General / Preventivo',
        'cauchos'           => 'Cauchos / Neumáticos',
        'motor_fluidos'     => 'Motor y Fluidos',
        'frenos_suspension' => 'Frenos y Suspensión',
        'electrico'         => 'Sistema Eléctrico',
        'carroceria'        => 'Carrocería / A/A',
    ];

    public const COLUMNAS_FORMULARIO = [
        'bus_vehiculo_id'            => 'vtr_id',
        'tipo'                       => 'tipo_mnv',
        'categoria_servicio'         => 'categoria_servicio_mnv',
        'cambio_cauchos'             => 'cambio_cauchos_mnv',
        'cantidad_cauchos_cambiados' => 'cantidad_cauchos_cambiados_mnv',
        'medida_caucho_colocado'     => 'medida_caucho_colocado_mnv',
        'posicion_cauchos'           => 'posicion_cauchos_mnv',
        'titulo'                     => 'titulo_mnv',
        'descripcion'                => 'descripcion_mnv',
        'costo'                      => 'costo_mnv',
        'fecha'                      => 'fecha_mnv',
        'km_al_servicio'             => 'km_al_servicio_mnv',
        'km_al_llegar'               => 'km_al_llegar_mnv',
        'proximo_km'                 => 'proximo_km_mnv',
        'proxima_fecha'              => 'proxima_fecha_mnv',
        'estado'                     => 'estado_mnv',
    ];

    protected $relacionSede = 'vehiculo';

    protected $table = 'mantenimiento_vehiculo';

    protected $primaryKey = 'id_mnv';

    protected $fillable = [
        'vtr_id',
        'tipo_mnv',
        'categoria_servicio_mnv',
        'cambio_cauchos_mnv',
        'cantidad_cauchos_cambiados_mnv',
        'medida_caucho_colocado_mnv',
        'posicion_cauchos_mnv',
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
        'fecha_mnv'                      => 'date',
        'proxima_fecha_mnv'              => 'date',
        'cambio_cauchos_mnv'             => 'boolean',
        'cantidad_cauchos_cambiados_mnv' => 'integer',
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
                $valor = $datos[$campo];
                if (is_string($valor)) {
                    $valor = trim($valor);
                    $valor = $valor === '' ? null : $valor;
                }
                $columnas[$columna] = $valor;
            }
        }

        if (isset($columnas['medida_caucho_colocado_mnv']) && is_string($columnas['medida_caucho_colocado_mnv'])) {
            $columnas['medida_caucho_colocado_mnv'] = mb_strtoupper($columnas['medida_caucho_colocado_mnv']);
        }

        if (array_key_exists('cambio_cauchos_mnv', $columnas)) {
            $columnas['cambio_cauchos_mnv'] = (bool) $columnas['cambio_cauchos_mnv'];
        }

        return $columnas;
    }

    public static function listarMantenimientos($buscar = null, $estado = null, $categoria = null)
    {
        $buscarLimpiado = trim((string) $buscar);

        return self::query()
            ->with(['vehiculo.modelo'])
            ->when($buscarLimpiado !== '', function ($q) use ($buscarLimpiado) {
                $escaped = addcslashes(mb_strtolower($buscarLimpiado), '\\%_');
                $patron = "%{$escaped}%";

                $q->where(fn ($sub) => $sub
                    ->whereRaw('LOWER(titulo_mnv) LIKE ?', [$patron])
                    ->orWhereRaw('LOWER(medida_caucho_colocado_mnv) LIKE ?', [$patron])
                    ->orWhereRaw('LOWER(posicion_cauchos_mnv) LIKE ?', [$patron])
                    ->orWhereHas('vehiculo', fn ($q2) => $q2
                        ->whereRaw('LOWER(placa_vtr) LIKE ?', [$patron])
                        ->orWhereRaw('LOWER(numero_unidad_vtr) LIKE ?', [$patron])));
            })
            ->when($estado !== null && $estado !== '', fn ($q) => $q->where('estado_mnv', $estado))
            ->when($categoria !== null && $categoria !== '', fn ($q) => $q->where('categoria_servicio_mnv', $categoria))
            ->orderBy('fecha_mnv', 'desc')
            ->paginate(10)
            ->withQueryString();
    }

    public static function crearMantenimiento(array $datos, int $usuarioId): self
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($datos, $usuarioId) {
            $mantenimiento = self::create(array_merge(self::columnasDesdeFormulario($datos), ['use_id' => $usuarioId]));
            self::sincronizarVehiculo((int) $mantenimiento->vtr_id, $datos, $mantenimiento);

            return $mantenimiento;
        });
    }

    public static function actualizarMantenimiento(self $mantenimiento, array $datos): self
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($mantenimiento, $datos) {
            $vehiculoAnteriorId = (int) $mantenimiento->vtr_id;
            $mantenimiento->update(self::columnasDesdeFormulario($datos));
            $vehiculoNuevoId = (int) $mantenimiento->vtr_id;

            self::sincronizarVehiculo($vehiculoNuevoId, $datos, $mantenimiento->fresh());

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

    public static function sincronizarVehiculo(int $vehiculoId, array $datos = [], ?self $mantenimiento = null): void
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

        $estado = $datos['estado'] ?? $mantenimiento?->estado_mnv;
        $categoria = $datos['categoria_servicio'] ?? $mantenimiento?->categoria_servicio_mnv;
        $cambioCauchos = (bool) ($datos['cambio_cauchos'] ?? $mantenimiento?->cambio_cauchos_mnv ?? false) || $categoria === 'cauchos';
        $medidaColocada = trim((string) ($datos['medida_caucho_colocado'] ?? $mantenimiento?->medida_caucho_colocado_mnv ?? ''));
        $cantidadCambiada = (int) ($datos['cantidad_cauchos_cambiados'] ?? $mantenimiento?->cantidad_cauchos_cambiados_mnv ?? 0);

        if ($estado === 'completado' && $cambioCauchos && $medidaColocada !== '') {
            $medidaActualVehiculo = trim((string) ($vehiculo->medida_cauchos_vtr ?? ''));
            $cantidadVehiculo = (int) ($vehiculo->cantidad_cauchos_vtr ?? 0);
            $esCambioCompleto = $cantidadVehiculo > 0 && $cantidadCambiada >= $cantidadVehiculo;

            if ($medidaActualVehiculo === '' || $esCambioCompleto) {
                $actualizaciones['medida_cauchos_vtr'] = mb_strtoupper($medidaColocada);
            }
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
