<?php

namespace App\Services;

use App\Models\Bienestar\ActividadBienestar;
use App\Models\Deporte\PrestamoDeportivo;
use App\Models\FamiliarComunidad;
use App\Models\PlantillaDocumento;
use App\Support\Sedes\SedeActiva;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FuentesDatosReporteService
{
    private const MAX_FILAS = 500;

    /**
     * Retorna el catálogo curado de fuentes de datos disponibles para un módulo dado.
     */
    public static function catalogoPorModulo(string $modulo): array
    {
        $fuentes = match ($modulo) {
            'comedor' => self::fuentesComedor(),
            'deportes' => self::fuentesDeportes(),
            'salud' => self::fuentesSalud(),
            'psicologia' => self::fuentesPsicologia(),
            'administracion' => self::fuentesAdministracion(),
            default => [],
        };

        $fuentes['ninguna'] = self::fuenteNinguna($modulo);

        foreach ($fuentes as $k => &$f) {
            $f['nombre'] = $f['nombre'] ?? ($f['titulo'] ?? $k);
            $f['titulo'] = $f['titulo'] ?? $f['nombre'];
        }
        unset($f);

        return $fuentes;
    }

    /**
     * Obtiene una fuente específica validando que pertenezca al módulo indicado.
     */
    public static function obtenerFuente(string $modulo, ?string $clave): ?array
    {
        if ($clave === null || $clave === '') {
            return null;
        }

        $catalogo = self::catalogoPorModulo($modulo);

        return $catalogo[$clave] ?? null;
    }

    /**
     * Genera la configuración inicial de columnas para almacenar en columnas_fuente_json_pld.
     */
    public static function configuracionColumnasInicial(array $fuente): array
    {
        $columnas = [];

        foreach ($fuente['columnas'] ?? [] as $col) {
            $columnas[] = [
                'key' => $col['clave'],
                'clave' => $col['clave'],
                'etiqueta' => $col['etiqueta'],
                'alineacion' => $col['alineacion'] ?? 'left',
                'visible' => (bool) ($col['default_visible'] ?? true),
                'sumable' => (bool) ($col['sumable'] ?? false),
                'token_suma' => $col['token_suma'] ?? null,
                'ejemplo' => $col['ejemplo'] ?? '',
            ];
        }

        return [
            'mostrar_indice' => true,
            'mostrar_totales' => true,
            'columnas' => $columnas,
        ];
    }

    /**
     * Normaliza la configuración guardada por el usuario preservando orden, visibilidad y etiquetas válidas.
     */
    public static function normalizarConfiguracionColumnas(?array $guardada, array $fuente): array
    {
        $mostrarIndice = array_key_exists('mostrar_indice', $guardada ?? [])
            ? (bool) $guardada['mostrar_indice']
            : true;
        $mostrarTotales = array_key_exists('mostrar_totales', $guardada ?? [])
            ? (bool) $guardada['mostrar_totales']
            : true;

        $definidas = [];
        foreach ($fuente['columnas'] ?? [] as $col) {
            $definidas[$col['clave']] = $col;
        }

        $resultado = [];
        $agregadas = [];

        foreach ($guardada['columnas'] ?? [] as $item) {
            if (!is_array($item)) {
                continue;
            }

            $clave = (string) ($item['clave'] ?? ($item['key'] ?? ''));
            if ($clave === '' || !isset($definidas[$clave]) || isset($agregadas[$clave])) {
                continue;
            }

            $def = $definidas[$clave];
            $etiqueta = trim((string) ($item['etiqueta'] ?? ''));
            $alineacion = (string) ($item['alineacion'] ?? '');

            $resultado[] = [
                'key' => $clave,
                'clave' => $clave,
                'etiqueta' => $etiqueta !== '' ? $etiqueta : $def['etiqueta'],
                'alineacion' => in_array($alineacion, ['left', 'center', 'right'], true)
                    ? $alineacion
                    : ($def['alineacion'] ?? 'left'),
                'visible' => array_key_exists('visible', $item)
                    ? (bool) $item['visible']
                    : (bool) ($def['default_visible'] ?? true),
                'sumable' => (bool) ($def['sumable'] ?? false),
                'token_suma' => $def['token_suma'] ?? null,
                'ejemplo' => $def['ejemplo'] ?? '',
            ];
            $agregadas[$clave] = true;
        }

        foreach ($definidas as $clave => $def) {
            if (isset($agregadas[$clave])) {
                continue;
            }

            $resultado[] = [
                'key' => $clave,
                'clave' => $clave,
                'etiqueta' => $def['etiqueta'],
                'alineacion' => $def['alineacion'] ?? 'left',
                'visible' => (bool) ($def['default_visible'] ?? true),
                'sumable' => (bool) ($def['sumable'] ?? false),
                'token_suma' => $def['token_suma'] ?? null,
                'ejemplo' => $def['ejemplo'] ?? '',
            ];
        }

        return [
            'mostrar_indice' => $mostrarIndice,
            'mostrar_totales' => $mostrarTotales,
            'columnas' => $resultado,
        ];
    }

    /**
     * Obtiene los datos listos para renderizar en PDF o Word (reales o de ejemplo para vista previa).
     */
    public static function obtenerDatosParaImpresion(
        PlantillaDocumento $plantilla,
        array $filtros = [],
        bool $usarEjemplos = false
    ): array {
        $modulo = (string) ($plantilla->modulo_pld ?: 'administracion');
        $fuenteClave = (string) ($plantilla->fuente_datos_pld ?: 'ninguna');
        $fuente = self::obtenerFuente($modulo, $fuenteClave)
            ?? self::obtenerFuente($modulo, 'ninguna');

        $config = self::normalizarConfiguracionColumnas(
            is_array($plantilla->columnas_fuente_json_pld) ? $plantilla->columnas_fuente_json_pld : null,
            $fuente
        );

        $columnasActivas = array_values(array_filter(
            $config['columnas'],
            fn (array $col) => (bool) ($col['visible'] ?? true)
        ));

        $mostrarIndice = (bool) ($config['mostrar_indice'] ?? true);
        $mostrarTotales = (bool) ($config['mostrar_totales'] ?? true);
        $claveReal = (string) ($fuente['clave'] ?? 'ninguna');
        $tieneTabla = $claveReal !== 'ninguna' && !empty($columnasActivas);

        $rangoResuelto = self::resolverRangoFechas($filtros, (bool) ($fuente['tiene_fechas'] ?? false));
        $sedeId = isset($filtros['sede_id']) && $filtros['sede_id'] !== ''
            ? (int) $filtros['sede_id']
            : SedeActiva::id();

        $sedeNombre = self::resolverNombreSede($sedeId);
        $emitidoPor = self::resolverEmisor();

        if ($usarEjemplos) {
            return self::generarDatosEjemplo(
                $fuente,
                $columnasActivas,
                $tieneTabla,
                $mostrarIndice,
                $mostrarTotales,
                $rangoResuelto['texto'],
                $sedeNombre,
                $emitidoPor
            );
        }

        $filas = [];
        $totalesNumericos = [];

        foreach ($columnasActivas as $col) {
            if (!empty($col['sumable'])) {
                $totalesNumericos[$col['clave']] = 0.0;
            }
        }

        if ($claveReal !== 'ninguna') {
            $registros = self::ejecutarConsultaFuente($claveReal, $filtros, $rangoResuelto, $sedeId);

            foreach ($registros as $registro) {
                $fila = [];
                foreach ($config['columnas'] as $col) {
                    $cClave = $col['clave'];
                    $valor = $registro[$cClave] ?? '-';
                    $fila[$cClave] = $valor;

                    if (!empty($col['sumable']) && isset($totalesNumericos[$cClave])) {
                        $rawNum = $registro['_raw_' . $cClave] ?? 0;
                        $totalesNumericos[$cClave] += (float) $rawNum;
                    }
                }
                $filas[] = $fila;
            }
        }

        $totales = [];
        foreach ($config['columnas'] as $col) {
            $cClave = $col['clave'];
            if (!empty($col['sumable'])) {
                $totales[$cClave] = self::formatearNumeroTotal(
                    $totalesNumericos[$cClave] ?? 0.0,
                    $cClave === 'total'
                );
            }
        }

        $tokensDoc = [
            'fecha_emision' => now()->format('d/m/Y'),
            'periodo_consultado' => $rangoResuelto['texto'],
            'sede_actual' => $sedeNombre,
            'emitido_por' => $emitidoPor,
            'total_registros' => (string) count($filas),
        ];

        foreach ($config['columnas'] as $col) {
            if (!empty($col['sumable']) && !empty($col['token_suma'])) {
                $tokensDoc[$col['token_suma']] = $totales[$col['clave']] ?? '0';
            }
        }

        return [
            'tieneTabla' => $tieneTabla,
            'columnasActivas' => $columnasActivas,
            'filas' => $filas,
            'totales' => $totales,
            'mostrarIndice' => $mostrarIndice,
            'mostrarTotales' => $mostrarTotales,
            'tokensDoc' => $tokensDoc,
            'fuente' => $fuente,
        ];
    }

    /**
     * Genera 3 filas de ejemplo consistentes para vista previa sin consultar la base de datos.
     */
    private static function generarDatosEjemplo(
        array $fuente,
        array $columnasActivas,
        bool $tieneTabla,
        bool $mostrarIndice,
        bool $mostrarTotales,
        string $periodoTexto,
        string $sedeNombre,
        string $emitidoPor
    ): array {
        $filas = [];
        $totalesNumericos = [];

        if ($tieneTabla) {
            for ($i = 0; $i < 3; $i++) {
                $fila = [];
                foreach ($fuente['columnas'] ?? [] as $col) {
                    $cClave = $col['clave'];
                    $ejemplo = (string) ($col['ejemplo'] ?? '-');

                    if (!empty($col['sumable'])) {
                        $baseNum = self::extraerNumeroEjemplo($ejemplo);
                        $valorNum = $i === 0 ? $baseNum : ($i === 1 ? round($baseNum * 0.75, 2) : round($baseNum * 1.15, 2));
                        if (floor($baseNum) == $baseNum && $cClave !== 'total') {
                            $valorNum = max(1, (int) round($valorNum));
                        }
                        $totalesNumericos[$cClave] = ($totalesNumericos[$cClave] ?? 0.0) + (float) $valorNum;
                        $fila[$cClave] = self::formatearNumeroTotal((float) $valorNum, $cClave === 'total');
                    } else {
                        $fila[$cClave] = $ejemplo;
                    }
                }
                $filas[] = $fila;
            }
        }

        $totales = [];
        foreach ($fuente['columnas'] ?? [] as $col) {
            if (!empty($col['sumable'])) {
                $cClave = $col['clave'];
                $totales[$cClave] = self::formatearNumeroTotal(
                    $totalesNumericos[$cClave] ?? 0.0,
                    $cClave === 'total'
                );
            }
        }

        $tokensDoc = [
            'fecha_emision' => now()->format('d/m/Y'),
            'periodo_consultado' => $periodoTexto,
            'sede_actual' => $sedeNombre,
            'emitido_por' => $emitidoPor,
            'total_registros' => $tieneTabla ? (string) count($filas) : '0',
        ];

        foreach ($fuente['tokens'] ?? [] as $tk) {
            $tokenNombre = (string) ($tk['token'] ?? '');
            if ($tokenNombre !== '' && !array_key_exists($tokenNombre, $tokensDoc)) {
                $tokensDoc[$tokenNombre] = (string) ($tk['ejemplo'] ?? '');
            }
        }

        foreach ($fuente['columnas'] ?? [] as $col) {
            if (!empty($col['sumable']) && !empty($col['token_suma'])) {
                $tokensDoc[$col['token_suma']] = $totales[$col['clave']] ?? (string) ($col['ejemplo'] ?? '0');
            }
        }

        return [
            'tieneTabla' => $tieneTabla,
            'columnasActivas' => $columnasActivas,
            'filas' => $filas,
            'totales' => $totales,
            'mostrarIndice' => $mostrarIndice,
            'mostrarTotales' => $mostrarTotales,
            'tokensDoc' => $tokensDoc,
            'fuente' => $fuente,
        ];
    }

    /**
     * Resuelve el rango de fechas aplicable a la consulta a partir de los filtros recibidos.
     */
    private static function resolverRangoFechas(array $filtros, bool $tieneFechas): array
    {
        if (!$tieneFechas) {
            return [
                'desde' => null,
                'hasta' => null,
                'texto' => 'Vigente al ' . now()->format('d/m/Y'),
            ];
        }

        $rango = (string) ($filtros['rango'] ?? 'este_mes');
        $hoy = now();

        if ($rango === 'todo') {
            return [
                'desde' => null,
                'hasta' => null,
                'texto' => 'Histórico completo',
            ];
        }

        if ($rango === 'hoy') {
            $d = $hoy->toDateString();

            return [
                'desde' => $d,
                'hasta' => $d,
                'texto' => $hoy->format('d/m/Y'),
            ];
        }

        if ($rango === 'esta_semana') {
            $ini = $hoy->copy()->startOfWeek();
            $fin = $hoy->copy()->endOfWeek();

            return [
                'desde' => $ini->toDateString(),
                'hasta' => $fin->toDateString(),
                'texto' => 'Del ' . $ini->format('d/m/Y') . ' al ' . $fin->format('d/m/Y'),
            ];
        }

        if ($rango === 'este_anio') {
            $ini = $hoy->copy()->startOfYear();
            $fin = $hoy->copy()->endOfYear();

            return [
                'desde' => $ini->toDateString(),
                'hasta' => $fin->toDateString(),
                'texto' => 'Del ' . $ini->format('d/m/Y') . ' al ' . $fin->format('d/m/Y'),
            ];
        }

        if ($rango === 'personalizado') {
            $desde = self::parsearFechaSegura($filtros['fecha_desde'] ?? null);
            $hasta = self::parsearFechaSegura($filtros['fecha_hasta'] ?? null);

            if ($desde && $hasta && $desde->gt($hasta)) {
                [$desde, $hasta] = [$hasta, $desde];
            }

            if ($desde && $hasta) {
                return [
                    'desde' => $desde->toDateString(),
                    'hasta' => $hasta->toDateString(),
                    'texto' => 'Del ' . $desde->format('d/m/Y') . ' al ' . $hasta->format('d/m/Y'),
                ];
            }

            if ($desde) {
                return [
                    'desde' => $desde->toDateString(),
                    'hasta' => null,
                    'texto' => 'Desde ' . $desde->format('d/m/Y'),
                ];
            }

            if ($hasta) {
                return [
                    'desde' => null,
                    'hasta' => $hasta->toDateString(),
                    'texto' => 'Hasta ' . $hasta->format('d/m/Y'),
                ];
            }

            return [
                'desde' => null,
                'hasta' => null,
                'texto' => 'Histórico completo',
            ];
        }

        // 'este_mes' o por defecto
        $ini = $hoy->copy()->startOfMonth();
        $fin = $hoy->copy()->endOfMonth();

        return [
            'desde' => $ini->toDateString(),
            'hasta' => $fin->toDateString(),
            'texto' => 'Del ' . $ini->format('d/m/Y') . ' al ' . $fin->format('d/m/Y'),
        ];
    }

    /**
     * Ejecuta de forma segura la consulta Query Builder correspondiente a la fuente solicitada.
     */
    private static function ejecutarConsultaFuente(
        string $clave,
        array $filtros,
        array $rango,
        ?int $sedeId
    ): array {
        $buscar = trim((string) ($filtros['buscar'] ?? ''));
        $likeBuscar = $buscar !== '' ? '%' . addcslashes(mb_strtolower($buscar, 'UTF-8'), '%_\\') . '%' : null;
        $filtroExtra = trim((string) ($filtros['filtro_extra'] ?? ''));
        $desde = $rango['desde'];
        $hasta = $rango['hasta'];

        try {
            return match ($clave) {
                'comedor_platos_servidos' => self::queryComedorPlatosServidos($desde, $hasta, $sedeId, $filtroExtra, $likeBuscar),
                'comedor_platos_resumen' => self::queryComedorPlatosResumen($desde, $hasta, $sedeId, $filtroExtra, $likeBuscar),
                'comedor_recetas_catalogo' => self::queryComedorRecetasCatalogo($likeBuscar),
                'comedor_asistencia_estudiantes' => self::queryComedorAsistenciaEstudiantes($desde, $hasta, $sedeId, $filtroExtra, $likeBuscar),
                'comedor_sobrantes' => self::queryComedorSobrantes($desde, $hasta, $sedeId, $likeBuscar),
                'deportes_actividades_torneos' => self::queryDeportesActividadesTorneos($desde, $hasta, $sedeId, $likeBuscar),
                'deportes_asistencias' => self::queryDeportesAsistencias($desde, $hasta, $sedeId, $likeBuscar),
                'deportes_prestamos' => self::queryDeportesPrestamos($desde, $hasta, $sedeId, $likeBuscar),
                'deportes_sanciones' => self::queryDeportesSanciones($desde, $hasta, $sedeId, $likeBuscar),
                'salud_consultas' => self::querySaludConsultas($desde, $hasta, $sedeId, $likeBuscar),
                'salud_dispensaciones' => self::querySaludDispensaciones($desde, $hasta, $sedeId, $likeBuscar),
                'salud_consultorios_horarios' => self::querySaludConsultoriosHorarios($sedeId, $likeBuscar),
                'psicologia_citas_atenciones' => self::queryPsicologiaCitasAtenciones($desde, $hasta, $sedeId, $filtroExtra, $likeBuscar),
                'psicologia_talleres_charlas' => self::queryPsicologiaTalleresCharlas($desde, $hasta, $sedeId, $likeBuscar),
                'psicologia_cambios_pnf' => self::queryPsicologiaCambiosPnf($desde, $hasta, $sedeId, $likeBuscar),
                'psicologia_informes_emitidos' => self::queryPsicologiaInformesEmitidos($desde, $hasta, $sedeId, $likeBuscar),
                'psicologia_familiares' => self::queryPsicologiaFamiliares($desde, $hasta, $sedeId, $likeBuscar),
                'admin_compras' => self::queryAdminCompras($desde, $hasta, $sedeId, $likeBuscar),
                'admin_inventario_general' => self::queryAdminInventarioGeneral($likeBuscar),
                'admin_lotes_vencimientos' => self::queryAdminLotesVencimientos($desde, $hasta, $sedeId, $likeBuscar),
                'admin_proveedores' => self::queryAdminProveedores($likeBuscar),
                default => [],
            };
        } catch (\Throwable $e) {
            report($e);

            return [];
        }
    }

    // =========================================================================
    // CONSULTAS MÓDULO: COMEDOR
    // =========================================================================

    private static function queryComedorPlatosServidos(?string $desde, ?string $hasta, ?int $sedeId, string $turno, ?string $likeBuscar): array
    {
        if (!Schema::hasTable('detalle_registro_comedor')) {
            return [];
        }

        $q = DB::table('detalle_registro_comedor as drc')
            ->leftJoin('receta as r', 'r.id_rct', '=', 'drc.rct_id')
            ->leftJoin('sede as s', 's.id_sed', '=', 'drc.sed_id')
            ->whereNull('drc.deleted_at')
            ->select(
                'drc.fecha_drc',
                'drc.created_at',
                'drc.tipo_comida_drc',
                'drc.cantidad_servida_drc',
                'r.nombre_rct',
                'r.descripcion_rct',
                's.nombre_sed'
            );

        self::aplicarFiltroFecha($q, 'drc.fecha_drc', $desde, $hasta);

        if ($sedeId) {
            $q->where('drc.sed_id', $sedeId);
        }

        if ($turno !== '') {
            $q->whereRaw('LOWER(drc.tipo_comida_drc) = ?', [mb_strtolower($turno, 'UTF-8')]);
        }

        if ($likeBuscar !== null) {
            $q->where(function (Builder $sub) use ($likeBuscar) {
                $sub->whereRaw("LOWER(COALESCE(r.nombre_rct, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(r.descripcion_rct, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(drc.tipo_comida_drc, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(s.nombre_sed, '')) LIKE ?", [$likeBuscar]);
            });
        }

        return $q->orderByDesc('drc.fecha_drc')
            ->orderByDesc('drc.id_drc')
            ->limit(self::MAX_FILAS)
            ->get()
            ->map(function ($row) {
                $cant = (float) ($row->cantidad_servida_drc ?? 0);

                return [
                    'fecha' => self::formatearFecha($row->fecha_drc ?? $row->created_at),
                    'turno' => $row->tipo_comida_drc ? ucfirst(mb_strtolower((string) $row->tipo_comida_drc, 'UTF-8')) : '-',
                    'plato' => $row->nombre_rct ?: 'Sin receta',
                    'descripcion' => filled($row->descripcion_rct) ? (string) $row->descripcion_rct : '-',
                    'raciones' => self::formatearNumeroTotal($cant, false),
                    '_raw_raciones' => $cant,
                    'sede' => $row->nombre_sed ?: '-',
                ];
            })
            ->all();
    }

    private static function queryComedorPlatosResumen(?string $desde, ?string $hasta, ?int $sedeId, string $turno, ?string $likeBuscar): array
    {
        if (!Schema::hasTable('detalle_registro_comedor')) {
            return [];
        }

        $q = DB::table('detalle_registro_comedor as drc')
            ->leftJoin('receta as r', 'r.id_rct', '=', 'drc.rct_id')
            ->whereNull('drc.deleted_at')
            ->selectRaw('r.id_rct, r.nombre_rct, drc.tipo_comida_drc, COUNT(*) as veces_servido, SUM(drc.cantidad_servida_drc) as total_raciones')
            ->groupBy('r.id_rct', 'r.nombre_rct', 'drc.tipo_comida_drc');

        self::aplicarFiltroFecha($q, 'drc.fecha_drc', $desde, $hasta);

        if ($sedeId) {
            $q->where('drc.sed_id', $sedeId);
        }

        if ($turno !== '') {
            $q->whereRaw('LOWER(drc.tipo_comida_drc) = ?', [mb_strtolower($turno, 'UTF-8')]);
        }

        if ($likeBuscar !== null) {
            $q->where(function (Builder $sub) use ($likeBuscar) {
                $sub->whereRaw("LOWER(COALESCE(r.nombre_rct, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(drc.tipo_comida_drc, '')) LIKE ?", [$likeBuscar]);
            });
        }

        return $q->orderByDesc('total_raciones')
            ->limit(self::MAX_FILAS)
            ->get()
            ->map(function ($row) {
                $veces = (int) ($row->veces_servido ?? 0);
                $raciones = (float) ($row->total_raciones ?? 0);

                return [
                    'plato' => $row->nombre_rct ?: 'Sin receta',
                    'turno' => $row->tipo_comida_drc ? ucfirst(mb_strtolower((string) $row->tipo_comida_drc, 'UTF-8')) : '-',
                    'veces_servido' => self::formatearNumeroTotal((float) $veces, false),
                    '_raw_veces_servido' => $veces,
                    'raciones' => self::formatearNumeroTotal($raciones, false),
                    '_raw_raciones' => $raciones,
                ];
            })
            ->all();
    }

    private static function queryComedorRecetasCatalogo(?string $likeBuscar): array
    {
        if (!Schema::hasTable('receta')) {
            return [];
        }

        $q = DB::table('receta as r')
            ->whereNull('r.deleted_at')
            ->select('r.id_rct', 'r.nombre_rct', 'r.descripcion_rct', 'r.status_id');

        if ($likeBuscar !== null) {
            $q->where(function (Builder $sub) use ($likeBuscar) {
                $sub->whereRaw("LOWER(COALESCE(r.nombre_rct, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(r.descripcion_rct, '')) LIKE ?", [$likeBuscar]);
            });
        }

        $recetas = $q->orderBy('r.nombre_rct')->limit(self::MAX_FILAS)->get();
        if ($recetas->isEmpty()) {
            return [];
        }

        $ingredientesPorReceta = [];
        if (Schema::hasTable('receta_ingrediente') && Schema::hasTable('producto') && Schema::hasTable('unidad_medida')) {
            $ids = $recetas->pluck('id_rct')->all();
            $ings = DB::table('receta_ingrediente as ri')
                ->join('producto as p', 'p.id_pdt', '=', 'ri.pdt_id')
                ->leftJoin('unidad_medida as u', 'u.id_unm', '=', 'ri.unm_id')
                ->whereIn('ri.rct_id', $ids)
                ->whereNull('ri.deleted_at')
                ->select('ri.rct_id', 'p.nombre_pdt', 'ri.cantidad_porcion_rci', 'u.abreviatura_unm', 'u.nombre_unm')
                ->orderBy('p.nombre_pdt')
                ->get();

            foreach ($ings as $ing) {
                $cant = self::formatearCantidadCompacta((float) ($ing->cantidad_porcion_rci ?? 0));
                $um = $ing->abreviatura_unm ?: ($ing->nombre_unm ?: '');
                $texto = trim($ing->nombre_pdt . ' (' . trim($cant . ' ' . $um) . ')');
                $ingredientesPorReceta[$ing->rct_id][] = $texto;
            }
        }

        return $recetas->map(function ($r) use ($ingredientesPorReceta) {
            $lista = $ingredientesPorReceta[$r->id_rct] ?? [];

            return [
                'plato' => $r->nombre_rct ?: '-',
                'descripcion' => filled($r->descripcion_rct) ? (string) $r->descripcion_rct : '-',
                'ingredientes' => !empty($lista) ? implode(', ', $lista) : 'Sin ingredientes registrados',
                'cantidad_insumos' => (string) count($lista),
                'estado' => ((int) ($r->status_id ?? 1)) === 1 ? 'Activa' : 'Inactiva',
            ];
        })->all();
    }

    private static function queryComedorAsistenciaEstudiantes(?string $desde, ?string $hasta, ?int $sedeId, string $turno, ?string $likeBuscar): array
    {
        if (!Schema::hasTable('registro_comedor') || !Schema::hasTable('persona')) {
            return [];
        }

        $q = DB::table('registro_comedor as rc')
            ->join('persona as p', 'p.id_per', '=', 'rc.per_id')
            ->leftJoin('sede as s', 's.id_sed', '=', 'rc.sed_id')
            ->whereNull('rc.deleted_at')
            ->select(
                'rc.fecha_comedor_rgc',
                'rc.hora_comedor_rgc',
                'rc.tipo_comida_rgc',
                'p.nacionalidad_per',
                'p.cedula_per',
                'p.nombres_per',
                'p.apellidos_per',
                's.nombre_sed'
            );

        self::aplicarFiltroFecha($q, 'rc.fecha_comedor_rgc', $desde, $hasta);

        if ($sedeId) {
            $q->where('rc.sed_id', $sedeId);
        }

        if ($turno !== '') {
            $q->whereRaw('LOWER(rc.tipo_comida_rgc) = ?', [mb_strtolower($turno, 'UTF-8')]);
        }

        if ($likeBuscar !== null) {
            $q->where(function (Builder $sub) use ($likeBuscar) {
                $sub->whereRaw("LOWER(COALESCE(p.nombres_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(p.apellidos_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(p.cedula_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(s.nombre_sed, '')) LIKE ?", [$likeBuscar]);
            });
        }

        return $q->orderByDesc('rc.fecha_comedor_rgc')
            ->orderByDesc('rc.id_rgc')
            ->limit(self::MAX_FILAS)
            ->get()
            ->map(fn ($row) => [
                'fecha' => self::formatearFecha($row->fecha_comedor_rgc),
                'hora' => self::formatearHora($row->hora_comedor_rgc),
                'cedula' => self::formatearCedula($row->cedula_per, $row->nacionalidad_per ?? null),
                'estudiante' => self::formatearNombrePersona($row->nombres_per, $row->apellidos_per),
                'turno' => $row->tipo_comida_rgc ? ucfirst(mb_strtolower((string) $row->tipo_comida_rgc, 'UTF-8')) : '-',
                'sede' => $row->nombre_sed ?: '-',
            ])
            ->all();
    }

    private static function queryComedorSobrantes(?string $desde, ?string $hasta, ?int $sedeId, ?string $likeBuscar): array
    {
        if (!Schema::hasTable('sobrante_comedor')) {
            return [];
        }

        $q = DB::table('sobrante_comedor as sc')
            ->leftJoin('sede as s', 's.id_sed', '=', 'sc.sed_id')
            ->whereNull('sc.deleted_at')
            ->select(
                'sc.fecha_sbc',
                'sc.cantidad_sobrante_sbc',
                'sc.motivo_sbc',
                'sc.accion_tomada_sbc',
                's.nombre_sed'
            );

        self::aplicarFiltroFecha($q, 'sc.fecha_sbc', $desde, $hasta);

        if ($sedeId) {
            $q->where('sc.sed_id', $sedeId);
        }

        if ($likeBuscar !== null) {
            $q->where(function (Builder $sub) use ($likeBuscar) {
                $sub->whereRaw("LOWER(COALESCE(sc.motivo_sbc, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(sc.accion_tomada_sbc, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(s.nombre_sed, '')) LIKE ?", [$likeBuscar]);
            });
        }

        return $q->orderByDesc('sc.fecha_sbc')
            ->orderByDesc('sc.id_sbc')
            ->limit(self::MAX_FILAS)
            ->get()
            ->map(function ($row) {
                $cant = (float) ($row->cantidad_sobrante_sbc ?? 0);

                return [
                    'fecha' => self::formatearFecha($row->fecha_sbc),
                    'sobrante' => self::formatearNumeroTotal($cant, false),
                    '_raw_sobrante' => $cant,
                    'motivo' => filled($row->motivo_sbc) ? (string) $row->motivo_sbc : '-',
                    'accion' => filled($row->accion_tomada_sbc) ? (string) $row->accion_tomada_sbc : '-',
                    'sede' => $row->nombre_sed ?: '-',
                ];
            })
            ->all();
    }

    // =========================================================================
    // CONSULTAS MÓDULO: DEPORTES
    // =========================================================================

    private static function queryDeportesActividadesTorneos(?string $desde, ?string $hasta, ?int $sedeId, ?string $likeBuscar): array
    {
        if (!Schema::hasTable('actividad_bienestar')) {
            return [];
        }

        $q = DB::table('actividad_bienestar as ab')
            ->leftJoin('tipo_actividad_bienestar as tab', 'tab.id_tab', '=', 'ab.tab_id')
            ->leftJoin('modulo as m', 'm.id_mod', '=', 'ab.mod_id')
            ->leftJoin('sede as s', 's.id_sed', '=', 'ab.sed_id')
            ->whereNull('ab.deleted_at')
            ->whereRaw("LOWER(COALESCE(m.key_mod, '')) IN ('deporte', 'deportes')")
            ->select(
                'ab.nombre_acb',
                'ab.tipo_acb',
                'ab.lugar_acb',
                'ab.fecha_inicio_acb',
                'ab.fecha_fin_acb',
                'tab.nombre_tab',
                's.nombre_sed'
            );

        self::aplicarFiltroFecha($q, 'ab.fecha_inicio_acb', $desde, $hasta);

        if ($sedeId) {
            $q->where('ab.sed_id', $sedeId);
        }

        if ($likeBuscar !== null) {
            $q->where(function (Builder $sub) use ($likeBuscar) {
                $sub->whereRaw("LOWER(COALESCE(ab.nombre_acb, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(ab.lugar_acb, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(tab.nombre_tab, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(ab.tipo_acb, '')) LIKE ?", [$likeBuscar]);
            });
        }

        return $q->orderByDesc('ab.fecha_inicio_acb')
            ->limit(self::MAX_FILAS)
            ->get()
            ->map(fn ($row) => [
                'nombre' => $row->nombre_acb ?: '-',
                'tipo' => $row->nombre_tab ?: (ActividadBienestar::TIPOS[$row->tipo_acb] ?? ucfirst((string) $row->tipo_acb)),
                'lugar' => filled($row->lugar_acb) ? (string) $row->lugar_acb : '-',
                'fecha_inicio' => self::formatearFecha($row->fecha_inicio_acb),
                'fecha_fin' => self::formatearFecha($row->fecha_fin_acb),
                'sede' => $row->nombre_sed ?: '-',
            ])
            ->all();
    }

    private static function queryDeportesAsistencias(?string $desde, ?string $hasta, ?int $sedeId, ?string $likeBuscar): array
    {
        if (
            !Schema::hasTable('asistencia_actividad_bienestar')
            || !Schema::hasTable('sesion_actividad_bienestar')
            || !Schema::hasTable('bloque_actividad_bienestar')
            || !Schema::hasTable('actividad_bienestar')
        ) {
            return [];
        }

        $q = DB::table('asistencia_actividad_bienestar as aab')
            ->join('sesion_actividad_bienestar as sab', 'sab.id_sab', '=', 'aab.sab_id')
            ->join('bloque_actividad_bienestar as bab', 'bab.id_bab', '=', 'sab.bab_id')
            ->join('actividad_bienestar as ab', 'ab.id_acb', '=', 'bab.acb_id')
            ->leftJoin('modulo as m', 'm.id_mod', '=', 'ab.mod_id')
            ->leftJoin('persona as p', 'p.id_per', '=', 'aab.per_id')
            ->whereNull('aab.deleted_at')
            ->whereNull('sab.deleted_at')
            ->whereNull('bab.deleted_at')
            ->whereNull('ab.deleted_at')
            ->whereRaw("LOWER(COALESCE(m.key_mod, '')) IN ('deporte', 'deportes')")
            ->select(
                'sab.fecha_sab',
                'ab.nombre_acb',
                'p.nacionalidad_per',
                'p.cedula_per',
                'p.nombres_per',
                'p.apellidos_per',
                'aab.estado_aab'
            );

        self::aplicarFiltroFecha($q, 'sab.fecha_sab', $desde, $hasta);

        if ($sedeId) {
            $q->where('ab.sed_id', $sedeId);
        }

        if ($likeBuscar !== null) {
            $q->where(function (Builder $sub) use ($likeBuscar) {
                $sub->whereRaw("LOWER(COALESCE(ab.nombre_acb, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(p.nombres_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(p.apellidos_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(p.cedula_per, '')) LIKE ?", [$likeBuscar]);
            });
        }

        return $q->orderByDesc('sab.fecha_sab')
            ->orderByDesc('aab.id_aab')
            ->limit(self::MAX_FILAS)
            ->get()
            ->map(fn ($row) => [
                'fecha' => self::formatearFecha($row->fecha_sab),
                'actividad' => $row->nombre_acb ?: '-',
                'cedula' => self::formatearCedula($row->cedula_per, $row->nacionalidad_per ?? null),
                'participante' => self::formatearNombrePersona($row->nombres_per, $row->apellidos_per),
                'estado' => $row->estado_aab ? ucfirst(mb_strtolower((string) $row->estado_aab, 'UTF-8')) : '-',
            ])
            ->all();
    }

    private static function queryDeportesPrestamos(?string $desde, ?string $hasta, ?int $sedeId, ?string $likeBuscar): array
    {
        if (!Schema::hasTable('prestamo_deportivo')) {
            return [];
        }

        $q = DB::table('prestamo_deportivo as prd')
            ->leftJoin('producto as prod', 'prod.id_pdt', '=', 'prd.pdt_id')
            ->leftJoin('persona as p', 'p.id_per', '=', 'prd.per_id')
            ->whereNull('prd.deleted_at')
            ->select(
                'prd.fecha_prestamo_prd',
                'prd.cantidad_prd',
                'prd.estado_prd',
                'prod.nombre_pdt',
                'p.nacionalidad_per',
                'p.cedula_per',
                'p.nombres_per',
                'p.apellidos_per'
            );

        if (Schema::hasColumn('prestamo_deportivo', 'tipo_prd')) {
            $q->where(function (Builder $sub) {
                $sub->where('prd.tipo_prd', 'deportivo')
                    ->orWhereNull('prd.tipo_prd');
            });
        }

        self::aplicarFiltroFecha($q, 'prd.fecha_prestamo_prd', $desde, $hasta, true);

        if ($sedeId) {
            $q->where('prd.sed_id', $sedeId);
        }

        if ($likeBuscar !== null) {
            $q->where(function (Builder $sub) use ($likeBuscar) {
                $sub->whereRaw("LOWER(COALESCE(p.nombres_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(p.apellidos_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(p.cedula_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(prod.nombre_pdt, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(prd.estado_prd, '')) LIKE ?", [$likeBuscar]);
            });
        }

        return $q->orderByDesc('prd.fecha_prestamo_prd')
            ->orderByDesc('prd.id_prd')
            ->limit(self::MAX_FILAS)
            ->get()
            ->map(function ($row) {
                $cant = (float) ($row->cantidad_prd ?? 0);

                return [
                    'fecha' => self::formatearFecha($row->fecha_prestamo_prd),
                    'solicitante' => self::formatearNombrePersona($row->nombres_per, $row->apellidos_per),
                    'cedula' => self::formatearCedula($row->cedula_per, $row->nacionalidad_per ?? null),
                    'implemento' => $row->nombre_pdt ?: '-',
                    'cantidad' => self::formatearNumeroTotal($cant, false),
                    '_raw_cantidad' => $cant,
                    'estado' => PrestamoDeportivo::etiquetaEstado($row->estado_prd),
                ];
            })
            ->all();
    }

    private static function queryDeportesSanciones(?string $desde, ?string $hasta, ?int $sedeId, ?string $likeBuscar): array
    {
        if (!Schema::hasTable('sancion_deportiva')) {
            return [];
        }

        $q = DB::table('sancion_deportiva as sn')
            ->leftJoin('persona as p', 'p.id_per', '=', 'sn.per_id')
            ->whereNull('sn.deleted_at')
            ->select(
                'sn.fecha_sancion_snd',
                'sn.motivo_snd',
                'sn.estado_snd',
                'p.nacionalidad_per',
                'p.cedula_per',
                'p.nombres_per',
                'p.apellidos_per'
            );

        self::aplicarFiltroFecha($q, 'sn.fecha_sancion_snd', $desde, $hasta);

        if ($sedeId) {
            $q->where('p.sed_id', $sedeId);
        }

        if ($likeBuscar !== null) {
            $q->where(function (Builder $sub) use ($likeBuscar) {
                $sub->whereRaw("LOWER(COALESCE(p.nombres_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(p.apellidos_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(p.cedula_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(sn.motivo_snd, '')) LIKE ?", [$likeBuscar]);
            });
        }

        return $q->orderByDesc('sn.fecha_sancion_snd')
            ->orderByDesc('sn.id_snd')
            ->limit(self::MAX_FILAS)
            ->get()
            ->map(fn ($row) => [
                'fecha' => self::formatearFecha($row->fecha_sancion_snd),
                'persona' => self::formatearNombrePersona($row->nombres_per, $row->apellidos_per),
                'cedula' => self::formatearCedula($row->cedula_per, $row->nacionalidad_per ?? null),
                'motivo' => filled($row->motivo_snd) ? (string) $row->motivo_snd : '-',
                'estado' => $row->estado_snd ? ucfirst(mb_strtolower((string) $row->estado_snd, 'UTF-8')) : '-',
            ])
            ->all();
    }

    // =========================================================================
    // CONSULTAS MÓDULO: SALUD
    // =========================================================================

    private static function querySaludConsultas(?string $desde, ?string $hasta, ?int $sedeId, ?string $likeBuscar): array
    {
        if (!Schema::hasTable('consulta_medica')) {
            return [];
        }

        $q = DB::table('consulta_medica as cm')
            ->leftJoin('persona as pac', 'pac.id_per', '=', 'cm.paciente_per_id')
            ->leftJoin('persona as med', 'med.id_per', '=', 'cm.medico_per_id')
            ->leftJoin('consultorio as cs', 'cs.id_csr', '=', 'cm.csr_id')
            ->whereNull('cm.deleted_at')
            ->select(
                'cm.fecha_cme',
                'cm.created_at',
                'cm.tipo_atencion_cme',
                'pac.nacionalidad_per as pac_nac',
                'pac.cedula_per as pac_ced',
                'pac.nombres_per as pac_nom',
                'pac.apellidos_per as pac_ape',
                'med.nombres_per as med_nom',
                'med.apellidos_per as med_ape',
                'cs.nombre_csr'
            );

        self::aplicarFiltroFecha($q, 'cm.fecha_cme', $desde, $hasta);

        if ($sedeId) {
            $q->where('cs.sed_id', $sedeId);
        }

        if ($likeBuscar !== null) {
            $q->where(function (Builder $sub) use ($likeBuscar) {
                $sub->whereRaw("LOWER(COALESCE(pac.nombres_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(pac.apellidos_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(pac.cedula_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(med.nombres_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(med.apellidos_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(cs.nombre_csr, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(cm.tipo_atencion_cme, '')) LIKE ?", [$likeBuscar]);
            });
        }

        return $q->orderByDesc('cm.fecha_cme')
            ->orderByDesc('cm.id_cme')
            ->limit(self::MAX_FILAS)
            ->get()
            ->map(fn ($row) => [
                'fecha' => self::formatearFecha($row->fecha_cme ?? $row->created_at),
                'paciente' => self::formatearNombrePersona($row->pac_nom, $row->pac_ape),
                'cedula' => self::formatearCedula($row->pac_ced, $row->pac_nac ?? null),
                'tipo_atencion' => $row->tipo_atencion_cme ? ucfirst(mb_strtolower((string) $row->tipo_atencion_cme, 'UTF-8')) : '-',
                'consultorio' => $row->nombre_csr ?: '-',
                'medico' => self::formatearNombrePersona($row->med_nom, $row->med_ape),
            ])
            ->all();
    }

    private static function querySaludDispensaciones(?string $desde, ?string $hasta, ?int $sedeId, ?string $likeBuscar): array
    {
        if (!Schema::hasTable('detalle_receta_medica') || !Schema::hasTable('receta_medica')) {
            return [];
        }

        $q = DB::table('detalle_receta_medica as drm')
            ->join('receta_medica as rm', 'rm.id_rme', '=', 'drm.rme_id')
            ->leftJoin('producto as prod', 'prod.id_pdt', '=', 'drm.pdt_id')
            ->leftJoin('persona as pac', 'pac.id_per', '=', 'rm.paciente_per_id')
            ->leftJoin('consulta_medica as cm', 'cm.id_cme', '=', 'rm.cme_id')
            ->leftJoin('consultorio as cs', 'cs.id_csr', '=', 'cm.csr_id')
            ->whereNull('drm.deleted_at')
            ->whereNull('rm.deleted_at')
            ->select(
                'rm.fecha_emision_rme',
                'rm.created_at',
                'rm.estado_rme',
                'pac.nombres_per',
                'pac.apellidos_per',
                'prod.nombre_pdt',
                'drm.cantidad_drm',
                'drm.cantidad_prescrita_drm',
                'drm.frecuencia_drm',
                'drm.instrucciones_drm'
            );

        self::aplicarFiltroFecha($q, 'rm.fecha_emision_rme', $desde, $hasta);

        if ($sedeId) {
            $q->where('cs.sed_id', $sedeId);
        }

        if ($likeBuscar !== null) {
            $q->where(function (Builder $sub) use ($likeBuscar) {
                $sub->whereRaw("LOWER(COALESCE(pac.nombres_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(pac.apellidos_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(prod.nombre_pdt, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(drm.frecuencia_drm, '')) LIKE ?", [$likeBuscar]);
            });
        }

        return $q->orderByDesc('rm.fecha_emision_rme')
            ->orderByDesc('drm.id_drm')
            ->limit(self::MAX_FILAS)
            ->get()
            ->map(function ($row) {
                $dispensada = (float) ($row->cantidad_drm ?? 0);
                $prescrita = (float) ($row->cantidad_prescrita_drm ?? 0);
                $cantidad = $dispensada > 0 ? $dispensada : $prescrita;

                if ($dispensada >= $prescrita && $prescrita > 0) {
                    $estado = 'Dispensado';
                } elseif ($dispensada > 0) {
                    $estado = 'Parcial';
                } elseif ((int) ($row->estado_rme ?? 1) === 2) {
                    $estado = 'Cerrado';
                } else {
                    $estado = 'Pendiente';
                }

                return [
                    'fecha' => self::formatearFecha($row->fecha_emision_rme ?? $row->created_at),
                    'paciente' => self::formatearNombrePersona($row->nombres_per, $row->apellidos_per),
                    'medicamento' => $row->nombre_pdt ?: '-',
                    'cantidad' => self::formatearNumeroTotal($cantidad, false),
                    '_raw_cantidad' => $cantidad,
                    'frecuencia' => filled($row->frecuencia_drm)
                        ? (string) $row->frecuencia_drm
                        : (filled($row->instrucciones_drm) ? (string) $row->instrucciones_drm : '-'),
                    'estado' => $estado,
                ];
            })
            ->all();
    }

    private static function querySaludConsultoriosHorarios(?int $sedeId, ?string $likeBuscar): array
    {
        if (!Schema::hasTable('horario_consultorio') || !Schema::hasTable('consultorio')) {
            return [];
        }

        $q = DB::table('horario_consultorio as hc')
            ->join('consultorio as cs', 'cs.id_csr', '=', 'hc.csr_id')
            ->whereNull('hc.deleted_at')
            ->whereNull('cs.deleted_at')
            ->select(
                'cs.nombre_csr',
                'hc.dia_hrc',
                'hc.hora_inicio_hrc',
                'hc.hora_fin_hrc',
                'hc.descripcion_hrc'
            );

        if ($sedeId) {
            $q->where('cs.sed_id', $sedeId);
        }

        if ($likeBuscar !== null) {
            $q->where(function (Builder $sub) use ($likeBuscar) {
                $sub->whereRaw("LOWER(COALESCE(cs.nombre_csr, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(hc.dia_hrc, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(hc.descripcion_hrc, '')) LIKE ?", [$likeBuscar]);
            });
        }

        return $q->orderBy('cs.nombre_csr')
            ->orderBy('hc.id_hrc')
            ->limit(self::MAX_FILAS)
            ->get()
            ->map(function ($row) {
                $ini = self::formatearHora($row->hora_inicio_hrc);
                $fin = self::formatearHora($row->hora_fin_hrc);

                return [
                    'consultorio' => $row->nombre_csr ?: '-',
                    'dia' => $row->dia_hrc ? ucfirst(mb_strtolower((string) $row->dia_hrc, 'UTF-8')) : '-',
                    'horario' => ($ini !== '-' && $fin !== '-') ? "{$ini} - {$fin}" : '-',
                    'descripcion' => filled($row->descripcion_hrc) ? (string) $row->descripcion_hrc : '-',
                ];
            })
            ->all();
    }

    // =========================================================================
    // CONSULTAS MÓDULO: PSICOLOGÍA (sin exponer jamás notas_cps privadas)
    // =========================================================================

    private static function queryPsicologiaCitasAtenciones(?string $desde, ?string $hasta, ?int $sedeId, string $estadoCita, ?string $likeBuscar): array
    {
        if (!Schema::hasTable('cita_psicologica')) {
            return [];
        }

        $q = DB::table('cita_psicologica as cp')
            ->leftJoin('user as u', 'u.id_use', '=', 'cp.paciente_use_id')
            ->leftJoin('persona as p', 'p.id_per', '=', 'u.per_id')
            ->whereNull('cp.deleted_at')
            ->select(
                'cp.fecha_cps',
                'cp.hora_cps',
                'cp.tipo_cita_cps',
                'cp.estado_cita_cps',
                'p.nacionalidad_per',
                'p.cedula_per',
                'p.nombres_per',
                'p.apellidos_per'
            );

        self::aplicarFiltroFecha($q, 'cp.fecha_cps', $desde, $hasta);

        if ($sedeId) {
            $q->where('p.sed_id', $sedeId);
        }

        if ($estadoCita !== '') {
            $q->whereRaw('LOWER(cp.estado_cita_cps) = ?', [mb_strtolower($estadoCita, 'UTF-8')]);
        }

        if ($likeBuscar !== null) {
            $q->where(function (Builder $sub) use ($likeBuscar) {
                $sub->whereRaw("LOWER(COALESCE(p.nombres_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(p.apellidos_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(p.cedula_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(cp.estado_cita_cps, '')) LIKE ?", [$likeBuscar]);
            });
        }

        return $q->orderByDesc('cp.fecha_cps')
            ->orderByDesc('cp.id_cps')
            ->limit(self::MAX_FILAS)
            ->get()
            ->map(fn ($row) => [
                'fecha' => self::formatearFecha($row->fecha_cps),
                'hora' => self::formatearHora($row->hora_cps),
                'paciente' => self::formatearNombrePersona($row->nombres_per, $row->apellidos_per),
                'cedula' => self::formatearCedula($row->cedula_per, $row->nacionalidad_per ?? null),
                'tipo' => $row->tipo_cita_cps
                    ? ucfirst(str_replace('_', ' ', mb_strtolower((string) $row->tipo_cita_cps, 'UTF-8')))
                    : 'Regular',
                'estado' => $row->estado_cita_cps
                    ? ucfirst(str_replace('_', ' ', mb_strtolower((string) $row->estado_cita_cps, 'UTF-8')))
                    : '-',
            ])
            ->all();
    }

    private static function queryPsicologiaTalleresCharlas(?string $desde, ?string $hasta, ?int $sedeId, ?string $likeBuscar): array
    {
        if (!Schema::hasTable('actividad_bienestar')) {
            return [];
        }

        $q = DB::table('actividad_bienestar as ab')
            ->leftJoin('modulo as m', 'm.id_mod', '=', 'ab.mod_id')
            ->leftJoin('programa as prg', 'prg.id_prg', '=', 'ab.prg_id')
            ->whereNull('ab.deleted_at')
            ->whereNotNull('ab.alcance_acb')
            ->whereRaw("LOWER(COALESCE(m.key_mod, '')) = 'psicologia'")
            ->select(
                'ab.nombre_acb',
                'ab.fecha_inicio_acb',
                'ab.lugar_acb',
                'ab.alcance_acb',
                'ab.seccion_acb',
                'prg.nombre_prg'
            );

        self::aplicarFiltroFecha($q, 'ab.fecha_inicio_acb', $desde, $hasta);

        if ($sedeId) {
            $q->where('ab.sed_id', $sedeId);
        }

        if ($likeBuscar !== null) {
            $q->where(function (Builder $sub) use ($likeBuscar) {
                $sub->whereRaw("LOWER(COALESCE(ab.nombre_acb, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(ab.lugar_acb, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(ab.seccion_acb, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(prg.nombre_prg, '')) LIKE ?", [$likeBuscar]);
            });
        }

        return $q->orderByDesc('ab.fecha_inicio_acb')
            ->limit(self::MAX_FILAS)
            ->get()
            ->map(function ($row) {
                $seccion = trim(($row->nombre_prg ?? '') . ' ' . ($row->seccion_acb ?? ''));

                return [
                    'nombre' => $row->nombre_acb ?: '-',
                    'fecha_inicio' => self::formatearFecha($row->fecha_inicio_acb),
                    'lugar' => filled($row->lugar_acb) ? (string) $row->lugar_acb : '-',
                    'alcance' => ActividadBienestar::ALCANCES[$row->alcance_acb] ?? ucfirst((string) $row->alcance_acb),
                    'seccion' => $seccion !== '' ? $seccion : '-',
                ];
            })
            ->all();
    }

    private static function queryPsicologiaCambiosPnf(?string $desde, ?string $hasta, ?int $sedeId, ?string $likeBuscar): array
    {
        if (!Schema::hasTable('orientacion_cambio_pnf')) {
            return [];
        }

        $q = DB::table('orientacion_cambio_pnf as ocp')
            ->leftJoin('user as u', 'u.id_use', '=', 'ocp.estudiante_use_id')
            ->leftJoin('persona as p', 'p.id_per', '=', 'u.per_id')
            ->leftJoin('programa as po', 'po.id_prg', '=', 'ocp.prg_origen_id')
            ->leftJoin('programa as pd', 'pd.id_prg', '=', 'ocp.prg_destino_id')
            ->whereNull('ocp.deleted_at')
            ->select(
                'ocp.created_at',
                'ocp.recomendacion_final_ocp',
                'ocp.estado_ocp',
                'p.nacionalidad_per',
                'p.cedula_per',
                'p.nombres_per',
                'p.apellidos_per',
                'po.nombre_prg as pnf_origen',
                'pd.nombre_prg as pnf_destino'
            );

        self::aplicarFiltroFecha($q, 'ocp.created_at', $desde, $hasta, true);

        if ($sedeId) {
            $q->where('p.sed_id', $sedeId);
        }

        if ($likeBuscar !== null) {
            $q->where(function (Builder $sub) use ($likeBuscar) {
                $sub->whereRaw("LOWER(COALESCE(p.nombres_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(p.apellidos_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(p.cedula_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(po.nombre_prg, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(pd.nombre_prg, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(ocp.estado_ocp, '')) LIKE ?", [$likeBuscar]);
            });
        }

        return $q->orderByDesc('ocp.created_at')
            ->limit(self::MAX_FILAS)
            ->get()
            ->map(fn ($row) => [
                'fecha' => self::formatearFecha($row->created_at),
                'estudiante' => self::formatearNombrePersona($row->nombres_per, $row->apellidos_per),
                'cedula' => self::formatearCedula($row->cedula_per, $row->nacionalidad_per ?? null),
                'pnf_origen' => $row->pnf_origen ?: '-',
                'pnf_destino' => $row->pnf_destino ?: '-',
                'recomendacion' => filled($row->recomendacion_final_ocp)
                    ? ucfirst(str_replace('_', ' ', mb_strtolower((string) $row->recomendacion_final_ocp, 'UTF-8')))
                    : 'Pendiente',
                'estado' => $row->estado_ocp
                    ? ucfirst(str_replace('_', ' ', mb_strtolower((string) $row->estado_ocp, 'UTF-8')))
                    : '-',
            ])
            ->all();
    }

    private static function queryPsicologiaInformesEmitidos(?string $desde, ?string $hasta, ?int $sedeId, ?string $likeBuscar): array
    {
        if (!Schema::hasTable('informe_psicologico')) {
            return [];
        }

        $q = DB::table('informe_psicologico as ip')
            ->leftJoin('user as u', 'u.id_use', '=', 'ip.paciente_use_id')
            ->leftJoin('persona as p', 'p.id_per', '=', 'u.per_id')
            ->whereNull('ip.deleted_at')
            ->select(
                'ip.codigo_ips',
                'ip.created_at',
                'ip.tipo_informe_ips',
                'ip.solicitado_por_ips',
                'p.nacionalidad_per',
                'p.cedula_per',
                'p.nombres_per',
                'p.apellidos_per'
            );

        self::aplicarFiltroFecha($q, 'ip.created_at', $desde, $hasta, true);

        if ($sedeId) {
            $q->where('p.sed_id', $sedeId);
        }

        if ($likeBuscar !== null) {
            $q->where(function (Builder $sub) use ($likeBuscar) {
                $sub->whereRaw("LOWER(COALESCE(ip.codigo_ips, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(p.nombres_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(p.apellidos_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(p.cedula_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(ip.tipo_informe_ips, '')) LIKE ?", [$likeBuscar]);
            });
        }

        return $q->orderByDesc('ip.created_at')
            ->limit(self::MAX_FILAS)
            ->get()
            ->map(fn ($row) => [
                'codigo' => $row->codigo_ips ?: '-',
                'fecha' => self::formatearFecha($row->created_at),
                'estudiante' => self::formatearNombrePersona($row->nombres_per, $row->apellidos_per),
                'cedula' => self::formatearCedula($row->cedula_per, $row->nacionalidad_per ?? null),
                'tipo' => $row->tipo_informe_ips
                    ? ucfirst(str_replace('_', ' ', mb_strtolower((string) $row->tipo_informe_ips, 'UTF-8')))
                    : '-',
                'solicitado_por' => $row->solicitado_por_ips
                    ? ucfirst(str_replace('_', ' ', mb_strtolower((string) $row->solicitado_por_ips, 'UTF-8')))
                    : '-',
            ])
            ->all();
    }

    private static function queryPsicologiaFamiliares(?string $desde, ?string $hasta, ?int $sedeId, ?string $likeBuscar): array
    {
        if (!Schema::hasTable('familiar_comunidad') || !Schema::hasTable('persona')) {
            return [];
        }

        $q = DB::table('familiar_comunidad as fc')
            ->leftJoin('persona as pf', 'pf.id_per', '=', 'fc.familiar_per_id')
            ->leftJoin('persona as pt', 'pt.id_per', '=', 'fc.titular_per_id')
            ->whereNull('fc.deleted_at')
            ->select(
                'fc.created_at',
                'fc.parentesco_fco',
                'fc.estado_autorizacion_fco',
                'pf.nacionalidad_per as fam_nac',
                'pf.cedula_per as fam_ced',
                'pf.nombres_per as fam_nom',
                'pf.apellidos_per as fam_ape',
                'pt.nacionalidad_per as tit_nac',
                'pt.cedula_per as tit_ced',
                'pt.nombres_per as tit_nom',
                'pt.apellidos_per as tit_ape'
            );

        self::aplicarFiltroFecha($q, 'fc.created_at', $desde, $hasta, true);

        if ($sedeId) {
            $q->where('pf.sed_id', $sedeId);
        }

        if ($likeBuscar !== null) {
            $q->where(function (Builder $sub) use ($likeBuscar) {
                $sub->whereRaw("LOWER(COALESCE(pf.nombres_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(pf.apellidos_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(pf.cedula_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(pt.nombres_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(pt.apellidos_per, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(fc.parentesco_fco, '')) LIKE ?", [$likeBuscar]);
            });
        }

        return $q->orderByDesc('fc.created_at')
            ->limit(self::MAX_FILAS)
            ->get()
            ->map(function ($row) {
                $titNombre = self::formatearNombrePersona($row->tit_nom, $row->tit_ape);
                $titCedula = self::formatearCedula($row->tit_ced, $row->tit_nac ?? null);
                $titular = $titCedula !== '-' ? "{$titNombre} ({$titCedula})" : $titNombre;

                return [
                    'fecha' => self::formatearFecha($row->created_at),
                    'familiar' => self::formatearNombrePersona($row->fam_nom, $row->fam_ape),
                    'cedula' => self::formatearCedula($row->fam_ced, $row->fam_nac ?? null),
                    'parentesco' => FamiliarComunidad::PARENTESCOS[$row->parentesco_fco]
                        ?? ucfirst(str_replace('_', ' ', (string) ($row->parentesco_fco ?? '-'))),
                    'titular' => $titular,
                    'estado' => FamiliarComunidad::ESTADOS[$row->estado_autorizacion_fco]
                        ?? ucfirst((string) ($row->estado_autorizacion_fco ?? '-')),
                ];
            })
            ->all();
    }

    // =========================================================================
    // CONSULTAS MÓDULO: ADMINISTRACIÓN
    // =========================================================================

    private static function queryAdminCompras(?string $desde, ?string $hasta, ?int $sedeId, ?string $likeBuscar): array
    {
        if (!Schema::hasTable('compra')) {
            return [];
        }

        $q = DB::table('compra as c')
            ->leftJoin('proveedor as pr', 'pr.id_prv', '=', 'c.prv_id')
            ->leftJoin('modulo as m', 'm.id_mod', '=', 'c.mod_id')
            ->whereNull('c.deleted_at')
            ->select(
                'c.id_cmp',
                'c.fecha_compra_cmp',
                'c.total_cmp',
                'c.estado_compra_cmp',
                'pr.empresa_prv',
                'm.nombre_mod'
            );

        self::aplicarFiltroFecha($q, 'c.fecha_compra_cmp', $desde, $hasta, true);

        if ($sedeId) {
            $q->where('c.sed_id', $sedeId);
        }

        if ($likeBuscar !== null) {
            $q->where(function (Builder $sub) use ($likeBuscar) {
                $sub->whereRaw("LOWER(COALESCE(pr.empresa_prv, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(m.nombre_mod, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(c.estado_compra_cmp, '')) LIKE ?", [$likeBuscar]);
            });
        }

        return $q->orderByDesc('c.fecha_compra_cmp')
            ->orderByDesc('c.id_cmp')
            ->limit(self::MAX_FILAS)
            ->get()
            ->map(function ($row) {
                $monto = (float) ($row->total_cmp ?? 0);

                return [
                    'id' => 'CMP-' . str_pad((string) $row->id_cmp, 4, '0', STR_PAD_LEFT),
                    'fecha' => self::formatearFecha($row->fecha_compra_cmp),
                    'proveedor' => $row->empresa_prv ?: '-',
                    'modulo' => $row->nombre_mod ?: 'General',
                    'total' => self::formatearNumeroTotal($monto, true),
                    '_raw_total' => $monto,
                    'estado' => $row->estado_compra_cmp ? ucfirst((string) $row->estado_compra_cmp) : '-',
                ];
            })
            ->all();
    }

    private static function queryAdminInventarioGeneral(?string $likeBuscar): array
    {
        if (!Schema::hasTable('producto')) {
            return [];
        }

        $q = DB::table('producto as p')
            ->leftJoin('categoria_producto as cp', 'cp.id_cap', '=', 'p.cap_id')
            ->leftJoin('unidad_medida as u', 'u.id_unm', '=', 'p.unm_id')
            ->whereNull('p.deleted_at')
            ->select(
                'p.codigo_pdt',
                'p.nombre_pdt',
                'p.stock_minimo_pdt',
                'p.stock_maximo_pdt',
                'cp.nombre_cap',
                'u.nombre_unm',
                'u.abreviatura_unm'
            );

        if ($likeBuscar !== null) {
            $q->where(function (Builder $sub) use ($likeBuscar) {
                $sub->whereRaw("LOWER(COALESCE(p.codigo_pdt, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(p.nombre_pdt, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(cp.nombre_cap, '')) LIKE ?", [$likeBuscar]);
            });
        }

        return $q->orderBy('p.nombre_pdt')
            ->limit(self::MAX_FILAS)
            ->get()
            ->map(function ($row) {
                $unidad = $row->nombre_unm
                    ? ($row->nombre_unm . (filled($row->abreviatura_unm) ? " ({$row->abreviatura_unm})" : ''))
                    : '-';

                return [
                    'codigo' => $row->codigo_pdt ?: '-',
                    'producto' => $row->nombre_pdt ?: '-',
                    'categoria' => $row->nombre_cap ?: '-',
                    'unidad' => $unidad,
                    'stock_min' => self::formatearCantidadCompacta((float) ($row->stock_minimo_pdt ?? 0)),
                    'stock_max' => self::formatearCantidadCompacta((float) ($row->stock_maximo_pdt ?? 0)),
                ];
            })
            ->all();
    }

    private static function queryAdminLotesVencimientos(?string $desde, ?string $hasta, ?int $sedeId, ?string $likeBuscar): array
    {
        if (!Schema::hasTable('lote')) {
            return [];
        }

        $q = DB::table('lote as l')
            ->leftJoin('producto as p', 'p.id_pdt', '=', 'l.pdt_id')
            ->leftJoin('proveedor as pr', 'pr.id_prv', '=', 'l.prv_id')
            ->whereNull('l.deleted_at')
            ->select(
                'l.id_lot',
                'l.codigo_lote_lot',
                'l.fecha_entrada_lot',
                'l.fecha_vencimiento_lot',
                'l.cantidad_actual_lot',
                'p.nombre_pdt',
                'pr.empresa_prv'
            );

        self::aplicarFiltroFecha($q, 'l.fecha_entrada_lot', $desde, $hasta);

        if ($sedeId && Schema::hasTable('inventario_sede_lote')) {
            $q->whereExists(function (Builder $sub) use ($sedeId) {
                $sub->select(DB::raw(1))
                    ->from('inventario_sede_lote as isl')
                    ->whereColumn('isl.lot_id', 'l.id_lot')
                    ->where('isl.sed_id', $sedeId)
                    ->whereNull('isl.deleted_at');
            });
        }

        if ($likeBuscar !== null) {
            $q->where(function (Builder $sub) use ($likeBuscar) {
                $sub->whereRaw("LOWER(COALESCE(l.codigo_lote_lot, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(p.nombre_pdt, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(pr.empresa_prv, '')) LIKE ?", [$likeBuscar]);
            });
        }

        return $q->orderByDesc('l.fecha_entrada_lot')
            ->orderByDesc('l.id_lot')
            ->limit(self::MAX_FILAS)
            ->get()
            ->map(function ($row) {
                $cant = (float) ($row->cantidad_actual_lot ?? 0);

                return [
                    'lote' => filled($row->codigo_lote_lot) ? (string) $row->codigo_lote_lot : ('LOT-' . $row->id_lot),
                    'producto' => $row->nombre_pdt ?: '-',
                    'proveedor' => $row->empresa_prv ?: '-',
                    'entrada' => self::formatearFecha($row->fecha_entrada_lot),
                    'vencimiento' => $row->fecha_vencimiento_lot ? self::formatearFecha($row->fecha_vencimiento_lot) : 'No aplica',
                    'cantidad' => self::formatearNumeroTotal($cant, false),
                    '_raw_cantidad' => $cant,
                ];
            })
            ->all();
    }

    private static function queryAdminProveedores(?string $likeBuscar): array
    {
        if (!Schema::hasTable('proveedor')) {
            return [];
        }

        $q = DB::table('proveedor as pr')
            ->whereNull('pr.deleted_at')
            ->select(
                'pr.empresa_prv',
                'pr.rif_prv',
                'pr.nombre_contacto_prv',
                'pr.telefono_prv',
                'pr.email_prv'
            );

        if ($likeBuscar !== null) {
            $q->where(function (Builder $sub) use ($likeBuscar) {
                $sub->whereRaw("LOWER(COALESCE(pr.empresa_prv, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(pr.rif_prv, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(pr.nombre_contacto_prv, '')) LIKE ?", [$likeBuscar])
                    ->orWhereRaw("LOWER(COALESCE(pr.email_prv, '')) LIKE ?", [$likeBuscar]);
            });
        }

        return $q->orderBy('pr.empresa_prv')
            ->limit(self::MAX_FILAS)
            ->get()
            ->map(fn ($row) => [
                'empresa' => $row->empresa_prv ?: '-',
                'rif' => $row->rif_prv ?: '-',
                'contacto' => $row->nombre_contacto_prv ?: '-',
                'telefono' => $row->telefono_prv ?: '-',
                'correo' => $row->email_prv ?: '-',
            ])
            ->all();
    }

    // =========================================================================
    // HELPERS DE FORMATO Y SEGURIDAD
    // =========================================================================

    private static function aplicarFiltroFecha(
        Builder $q,
        string $columna,
        ?string $desde,
        ?string $hasta,
        bool $esDatetime = false
    ): void {
        if ($desde !== null && $hasta !== null) {
            if ($esDatetime) {
                $q->whereBetween($columna, [$desde . ' 00:00:00', $hasta . ' 23:59:59']);
            } else {
                $q->whereBetween($columna, [$desde, $hasta]);
            }

            return;
        }

        if ($desde !== null) {
            $q->where($columna, '>=', $esDatetime ? ($desde . ' 00:00:00') : $desde);
        }

        if ($hasta !== null) {
            $q->where($columna, '<=', $esDatetime ? ($hasta . ' 23:59:59') : $hasta);
        }
    }

    private static function parsearFechaSegura($valor): ?Carbon
    {
        if ($valor === null || trim((string) $valor) === '') {
            return null;
        }

        try {
            return Carbon::parse((string) $valor)->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private static function formatearFecha($valor): string
    {
        if ($valor === null || $valor === '') {
            return '-';
        }

        try {
            return Carbon::parse((string) $valor)->format('d/m/Y');
        } catch (\Throwable $e) {
            return (string) $valor;
        }
    }

    private static function formatearHora($valor): string
    {
        if ($valor === null || trim((string) $valor) === '') {
            return '-';
        }

        try {
            return Carbon::parse((string) $valor)->format('h:i A');
        } catch (\Throwable $e) {
            return (string) $valor;
        }
    }

    private static function desencriptarTexto(?string $valor): string
    {
        if ($valor === null || $valor === '') {
            return '';
        }

        $texto = trim($valor);
        if (strlen($texto) > 40 && !str_contains($texto, ' ')) {
            try {
                return (string) Crypt::decryptString($texto);
            } catch (\Throwable $e) {
                try {
                    $dec = decrypt($texto);

                    return is_scalar($dec) ? (string) $dec : $texto;
                } catch (\Throwable $e2) {
                    return $texto;
                }
            }
        }

        return $texto;
    }

    private static function formatearNombrePersona(?string $nombres, ?string $apellidos): string
    {
        $n = self::desencriptarTexto($nombres);
        $a = self::desencriptarTexto($apellidos);
        $completo = trim($n . ' ' . $a);

        return $completo !== '' ? $completo : '-';
    }

    private static function formatearCedula(?string $cedula, ?string $nacionalidad = null): string
    {
        $ced = self::desencriptarTexto($cedula);
        if ($ced === '') {
            return '-';
        }

        if (preg_match('/^[VE]-/i', $ced)) {
            return mb_strtoupper($ced, 'UTF-8');
        }

        $nac = $nacionalidad ? mb_strtoupper(trim($nacionalidad), 'UTF-8') : '';

        return $nac !== '' ? "{$nac}-{$ced}" : $ced;
    }

    private static function formatearNumeroTotal(float $valor, bool $forzarDecimales = false): string
    {
        if ($forzarDecimales || abs($valor - round($valor)) > 0.0001) {
            return number_format($valor, 2, ',', '.');
        }

        return number_format($valor, 0, ',', '.');
    }

    private static function formatearCantidadCompacta(float $valor): string
    {
        if (abs($valor - round($valor)) > 0.0001) {
            return rtrim(rtrim(number_format($valor, 2, ',', '.'), '0'), ',');
        }

        return number_format($valor, 0, ',', '.');
    }

    private static function extraerNumeroEjemplo(string $ejemplo): float
    {
        $limpio = preg_replace('/[^0-9,.-]/', '', $ejemplo) ?? '0';
        if (str_contains($limpio, ',') && str_contains($limpio, '.')) {
            $limpio = str_replace('.', '', $limpio);
            $limpio = str_replace(',', '.', $limpio);
        } elseif (str_contains($limpio, ',')) {
            $limpio = str_replace(',', '.', $limpio);
        } elseif (substr_count($limpio, '.') === 1 && preg_match('/\.\d{3}$/', $limpio)) {
            $limpio = str_replace('.', '', $limpio);
        }

        return is_numeric($limpio) ? (float) $limpio : 10.0;
    }

    private static function resolverNombreSede(?int $sedeId): string
    {
        if ($sedeId) {
            try {
                if (Schema::hasTable('sede')) {
                    $nombre = DB::table('sede')->where('id_sed', $sedeId)->value('nombre_sed');
                    if (filled($nombre)) {
                        return (string) $nombre;
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        return 'Todas las sedes';
    }

    private static function resolverEmisor(): string
    {
        try {
            $user = Auth::user();
            if ($user) {
                return (string) ($user->nombre_completo ?? $user->username_use ?? 'Usuario del Sistema');
            }
        } catch (\Throwable $e) {
        }

        return 'Sistema Universitario';
    }

    // =========================================================================
    // DEFINICIONES DE CATÁLOGO POR MÓDULO
    // =========================================================================

    private static function tokensBase(bool $conFechas = true, array $extras = []): array
    {
        $base = [
            ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
            ['token' => 'sede_actual', 'etiqueta' => 'Sede universitaria', 'ejemplo' => 'Sede Central Acarigua'],
            ['token' => 'emitido_por', 'etiqueta' => 'Emitido por', 'ejemplo' => 'Coordinación del Área'],
        ];

        if ($conFechas) {
            array_splice($base, 1, 0, [
                ['token' => 'periodo_consultado', 'etiqueta' => 'Período consultado', 'ejemplo' => '01/12/2026 al 18/12/2026'],
            ]);
            $base[] = ['token' => 'total_registros', 'etiqueta' => 'Total de registros', 'ejemplo' => '24'];
        } else {
            $base[] = ['token' => 'total_registros', 'etiqueta' => 'Total de registros', 'ejemplo' => '24'];
        }

        return array_merge($base, $extras);
    }

    private static function columna(
        string $clave,
        string $etiqueta,
        string $alineacion = 'left',
        bool $sumable = false,
        ?string $tokenSuma = null,
        string $ejemplo = '',
        bool $defaultVisible = true
    ): array {
        return [
            'key' => $clave,
            'clave' => $clave,
            'etiqueta' => $etiqueta,
            'alineacion' => $alineacion,
            'sumable' => $sumable,
            'token_suma' => $tokenSuma,
            'default_visible' => $defaultVisible,
            'ejemplo' => $ejemplo,
        ];
    }

    private static function fuenteNinguna(string $modulo = 'administracion'): array
    {
        return [
            'clave' => 'ninguna',
            'modulo' => $modulo,
            'titulo' => 'Documento libre tipo Word (sin tabla automática)',
            'descripcion' => 'Formato editorial libre para redactar oficios, actas, comunicados o informes sin tabla automática.',
            'tiene_fechas' => false,
            'filtro_extra' => null,
            'columnas' => [],
            'tokens' => [
                ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ['token' => 'sede_actual', 'etiqueta' => 'Sede actual', 'ejemplo' => 'Sede Central Acarigua'],
                ['token' => 'emitido_por', 'etiqueta' => 'Emitido por', 'ejemplo' => 'Coordinación del Área'],
            ],
        ];
    }

    private static function fuentesComedor(): array
    {
        $filtroTurno = [
            'etiqueta' => 'Turno de comida',
            'opciones' => [
                'desayuno' => 'Desayuno',
                'almuerzo' => 'Almuerzo',
                'cena' => 'Cena',
            ],
        ];

        return [
            'comedor_platos_servidos' => [
                'clave' => 'comedor_platos_servidos',
                'modulo' => 'comedor',
                'titulo' => 'Platos y comidas servidas en el comedor',
                'descripcion' => 'Detalle cronológico de recetas preparadas, turnos y raciones entregadas por sede.',
                'tiene_fechas' => true,
                'filtro_extra' => $filtroTurno,
                'columnas' => [
                    self::columna('fecha', 'Fecha', 'center', false, null, '18/12/2026'),
                    self::columna('turno', 'Turno', 'center', false, null, 'Almuerzo'),
                    self::columna('plato', 'Plato / Receta', 'left', false, null, 'Pabellón Criollo'),
                    self::columna('descripcion', 'Descripción del plato', 'left', false, null, 'Carne mechada, arroz, caraotas y tajadas', false),
                    self::columna('raciones', 'Raciones servidas', 'right', true, 'total_raciones', '120'),
                    self::columna('sede', 'Sede', 'center', false, null, 'Acarigua'),
                ],
                'tokens' => self::tokensBase(true, [
                    ['token' => 'total_raciones', 'etiqueta' => 'Total raciones servidas', 'ejemplo' => '348'],
                ]),
            ],
            'comedor_platos_resumen' => [
                'clave' => 'comedor_platos_resumen',
                'modulo' => 'comedor',
                'titulo' => 'Resumen consolidado por plato servido (Agrupado)',
                'descripcion' => 'Totales acumulados por receta y turno de comida dentro del período seleccionado.',
                'tiene_fechas' => true,
                'filtro_extra' => $filtroTurno,
                'columnas' => [
                    self::columna('plato', 'Plato / Receta', 'left', false, null, 'Pabellón Criollo'),
                    self::columna('turno', 'Turno', 'center', false, null, 'Almuerzo'),
                    self::columna('veces_servido', 'Veces servido en el período', 'right', true, 'total_servicios', '14'),
                    self::columna('raciones', 'Total raciones servidas', 'right', true, 'total_raciones', '1.680'),
                ],
                'tokens' => self::tokensBase(true, [
                    ['token' => 'total_servicios', 'etiqueta' => 'Total de servicios', 'ejemplo' => '41'],
                    ['token' => 'total_raciones', 'etiqueta' => 'Total raciones servidas', 'ejemplo' => '4.872'],
                ]),
            ],
            'comedor_recetas_catalogo' => [
                'clave' => 'comedor_recetas_catalogo',
                'modulo' => 'comedor',
                'titulo' => 'Catálogo de recetas e ingredientes por porción',
                'descripcion' => 'Listado maestro de recetas registradas con su composición de insumos por ración.',
                'tiene_fechas' => false,
                'filtro_extra' => null,
                'columnas' => [
                    self::columna('plato', 'Receta / Plato', 'left', false, null, 'Arroz con Pollo'),
                    self::columna('descripcion', 'Descripción', 'left', false, null, 'Plato principal balanceado con vegetales'),
                    self::columna('ingredientes', 'Ingredientes por porción', 'left', false, null, 'Arroz (120 g), Pollo (150 g), Aliños (20 g)'),
                    self::columna('cantidad_insumos', 'N.° Insumos', 'center', false, null, '3'),
                    self::columna('estado', 'Estado', 'center', false, null, 'Activa'),
                ],
                'tokens' => self::tokensBase(false),
            ],
            'comedor_asistencia_estudiantes' => [
                'clave' => 'comedor_asistencia_estudiantes',
                'modulo' => 'comedor',
                'titulo' => 'Asistencia de estudiantes al comedor',
                'descripcion' => 'Registro nominal de ingresos y entregas de ración a estudiantes por turno.',
                'tiene_fechas' => true,
                'filtro_extra' => $filtroTurno,
                'columnas' => [
                    self::columna('fecha', 'Fecha', 'center', false, null, '18/12/2026'),
                    self::columna('hora', 'Hora', 'center', false, null, '12:15 PM'),
                    self::columna('cedula', 'Cédula', 'center', false, null, 'V-29.456.789'),
                    self::columna('estudiante', 'Estudiante', 'left', false, null, 'Carlos Eduardo Pérez'),
                    self::columna('turno', 'Turno', 'center', false, null, 'Almuerzo'),
                    self::columna('sede', 'Sede', 'center', false, null, 'Acarigua'),
                ],
                'tokens' => self::tokensBase(true),
            ],
            'comedor_sobrantes' => [
                'clave' => 'comedor_sobrantes',
                'modulo' => 'comedor',
                'titulo' => 'Control de sobrantes de comida',
                'descripcion' => 'Auditoría de raciones excedentes, motivos reportados y acciones tomadas.',
                'tiene_fechas' => true,
                'filtro_extra' => null,
                'columnas' => [
                    self::columna('fecha', 'Fecha', 'center', false, null, '18/12/2026'),
                    self::columna('sobrante', 'Raciones sobrantes', 'right', true, 'total_sobrantes', '12'),
                    self::columna('motivo', 'Motivo', 'left', false, null, 'Baja asistencia por lluvia'),
                    self::columna('accion', 'Acción tomada', 'left', false, null, 'Donación a personal de guardia'),
                    self::columna('sede', 'Sede', 'center', false, null, 'Acarigua'),
                ],
                'tokens' => self::tokensBase(true, [
                    ['token' => 'total_sobrantes', 'etiqueta' => 'Total raciones sobrantes', 'ejemplo' => '35'],
                ]),
            ],
        ];
    }

    private static function fuentesDeportes(): array
    {
        return [
            'deportes_actividades_torneos' => [
                'clave' => 'deportes_actividades_torneos',
                'modulo' => 'deportes',
                'titulo' => 'Actividades deportivas y torneos',
                'descripcion' => 'Programación de disciplinas, entrenamientos y torneos organizados por la coordinación.',
                'tiene_fechas' => true,
                'filtro_extra' => null,
                'columnas' => [
                    self::columna('nombre', 'Actividad / Torneo', 'left', false, null, 'Copa Inter-PNF de Fútbol Sala'),
                    self::columna('tipo', 'Modalidad', 'center', false, null, 'Torneo'),
                    self::columna('lugar', 'Lugar', 'left', false, null, 'Cancha Techada Central'),
                    self::columna('fecha_inicio', 'Fecha inicio', 'center', false, null, '01/12/2026'),
                    self::columna('fecha_fin', 'Fecha fin', 'center', false, null, '18/12/2026'),
                    self::columna('sede', 'Sede', 'center', false, null, 'Acarigua'),
                ],
                'tokens' => self::tokensBase(true),
            ],
            'deportes_asistencias' => [
                'clave' => 'deportes_asistencias',
                'modulo' => 'deportes',
                'titulo' => 'Registro de asistencias deportivas',
                'descripcion' => 'Control de participación de atletas y estudiantes en sesiones deportivas.',
                'tiene_fechas' => true,
                'filtro_extra' => null,
                'columnas' => [
                    self::columna('fecha', 'Fecha', 'center', false, null, '18/12/2026'),
                    self::columna('actividad', 'Actividad', 'left', false, null, 'Entrenamiento Baloncesto'),
                    self::columna('cedula', 'Cédula', 'center', false, null, 'V-28.901.345'),
                    self::columna('participante', 'Participante', 'left', false, null, 'Diego Alejandro Briceño'),
                    self::columna('estado', 'Asistencia', 'center', false, null, 'Presente'),
                ],
                'tokens' => self::tokensBase(true),
            ],
            'deportes_prestamos' => [
                'clave' => 'deportes_prestamos',
                'modulo' => 'deportes',
                'titulo' => 'Préstamos de implementos deportivos',
                'descripcion' => 'Control de entregas y devoluciones de balones, mallas y equipamiento deportivo.',
                'tiene_fechas' => true,
                'filtro_extra' => null,
                'columnas' => [
                    self::columna('fecha', 'Fecha préstamo', 'center', false, null, '18/12/2026'),
                    self::columna('solicitante', 'Solicitante', 'left', false, null, 'María Fernanda López'),
                    self::columna('cedula', 'Cédula', 'center', false, null, 'V-29.112.004'),
                    self::columna('implemento', 'Implemento', 'left', false, null, 'Balón de Fútbol Sala N° 4'),
                    self::columna('cantidad', 'Cantidad', 'right', true, 'total_implementos', '2'),
                    self::columna('estado', 'Estado', 'center', false, null, 'Devuelto'),
                ],
                'tokens' => self::tokensBase(true, [
                    ['token' => 'total_implementos', 'etiqueta' => 'Total de implementos prestados', 'ejemplo' => '6'],
                ]),
            ],
            'deportes_sanciones' => [
                'clave' => 'deportes_sanciones',
                'modulo' => 'deportes',
                'titulo' => 'Sanciones deportivas',
                'descripcion' => 'Registro disciplinario de suspensiones o incidencias por préstamos deportivos.',
                'tiene_fechas' => true,
                'filtro_extra' => null,
                'columnas' => [
                    self::columna('fecha', 'Fecha sanción', 'center', false, null, '15/12/2026'),
                    self::columna('persona', 'Estudiante / Persona', 'left', false, null, 'Luis Miguel Castillo'),
                    self::columna('cedula', 'Cédula', 'center', false, null, 'V-27.845.120'),
                    self::columna('motivo', 'Motivo', 'left', false, null, 'Retraso en devolución de balón'),
                    self::columna('estado', 'Estado', 'center', false, null, 'Activa'),
                ],
                'tokens' => self::tokensBase(true),
            ],
        ];
    }

    private static function fuentesSalud(): array
    {
        return [
            'salud_consultas' => [
                'clave' => 'salud_consultas',
                'modulo' => 'salud',
                'titulo' => 'Consultas y atenciones médicas / enfermería',
                'descripcion' => 'Relación de atenciones realizadas por consultorio, tipo de atención y profesional.',
                'tiene_fechas' => true,
                'filtro_extra' => null,
                'columnas' => [
                    self::columna('fecha', 'Fecha', 'center', false, null, '18/12/2026'),
                    self::columna('paciente', 'Paciente', 'left', false, null, 'Carlos Eduardo Pérez'),
                    self::columna('cedula', 'Cédula', 'center', false, null, 'V-29.456.789'),
                    self::columna('tipo_atencion', 'Tipo de atención', 'center', false, null, 'Consulta'),
                    self::columna('consultorio', 'Consultorio', 'left', false, null, 'Consultorio Medicina General 1'),
                    self::columna('medico', 'Profesional', 'left', false, null, 'Dra. Carmen Elena Rojas'),
                ],
                'tokens' => self::tokensBase(true),
            ],
            'salud_dispensaciones' => [
                'clave' => 'salud_dispensaciones',
                'modulo' => 'salud',
                'titulo' => 'Medicamentos recetados / dispensados',
                'descripcion' => 'Detalle de fármacos prescritos y entregados en el Servicio Médico.',
                'tiene_fechas' => true,
                'filtro_extra' => null,
                'columnas' => [
                    self::columna('fecha', 'Fecha', 'center', false, null, '18/12/2026'),
                    self::columna('paciente', 'Paciente', 'left', false, null, 'Ana Sofía Martínez'),
                    self::columna('medicamento', 'Medicamento', 'left', false, null, 'Acetaminofén 500 mg'),
                    self::columna('cantidad', 'Cantidad', 'right', true, 'total_unidades', '10'),
                    self::columna('frecuencia', 'Frecuencia / Dosis', 'left', false, null, '1 tableta cada 8 horas'),
                    self::columna('estado', 'Estado', 'center', false, null, 'Dispensado'),
                ],
                'tokens' => self::tokensBase(true, [
                    ['token' => 'total_unidades', 'etiqueta' => 'Total unidades dispensadas', 'ejemplo' => '29'],
                ]),
            ],
            'salud_consultorios_horarios' => [
                'clave' => 'salud_consultorios_horarios',
                'modulo' => 'salud',
                'titulo' => 'Consultorios y horarios médicos',
                'descripcion' => 'Grilla oficial de disponibilidad semanal por consultorio.',
                'tiene_fechas' => false,
                'filtro_extra' => null,
                'columnas' => [
                    self::columna('consultorio', 'Consultorio', 'left', false, null, 'Consultorio Medicina General'),
                    self::columna('dia', 'Día', 'center', false, null, 'Lunes'),
                    self::columna('horario', 'Horario', 'center', false, null, '08:00 AM - 12:00 PM'),
                    self::columna('descripcion', 'Observación', 'left', false, null, 'Atención integral estudiantes'),
                ],
                'tokens' => self::tokensBase(false),
            ],
        ];
    }

    private static function fuentesPsicologia(): array
    {
        return [
            'psicologia_citas_atenciones' => [
                'clave' => 'psicologia_citas_atenciones',
                'modulo' => 'psicologia',
                'titulo' => 'Citas y atenciones psicológicas',
                'descripcion' => 'Listado operativo de citas agendadas y su estado (resguarda notas clínicas privadas).',
                'tiene_fechas' => true,
                'filtro_extra' => [
                    'etiqueta' => 'Estado de cita',
                    'opciones' => [
                        'realizada' => 'Realizadas',
                        'confirmada' => 'Confirmadas',
                        'pendiente' => 'Pendientes',
                        'no_asistio' => 'No asistió',
                        'cancelada' => 'Canceladas',
                    ],
                ],
                'columnas' => [
                    self::columna('fecha', 'Fecha', 'center', false, null, '18/12/2026'),
                    self::columna('hora', 'Hora', 'center', false, null, '09:30 AM'),
                    self::columna('paciente', 'Paciente', 'left', false, null, 'Valeria Valentina Silva'),
                    self::columna('cedula', 'Cédula', 'center', false, null, 'V-29.876.543'),
                    self::columna('tipo', 'Tipo cita', 'center', false, null, 'Regular'),
                    self::columna('estado', 'Estado', 'center', false, null, 'Realizada'),
                ],
                'tokens' => self::tokensBase(true),
            ],
            'psicologia_talleres_charlas' => [
                'clave' => 'psicologia_talleres_charlas',
                'modulo' => 'psicologia',
                'titulo' => 'Talleres y charlas de psicología',
                'descripcion' => 'Actividades grupales preventivas, jornadas y charlas psicoeducativas.',
                'tiene_fechas' => true,
                'filtro_extra' => null,
                'columnas' => [
                    self::columna('nombre', 'Taller / Actividad', 'left', false, null, 'Taller de Manejo del Estrés Académico'),
                    self::columna('fecha_inicio', 'Fecha', 'center', false, null, '18/12/2026'),
                    self::columna('lugar', 'Lugar', 'left', false, null, 'Auditorio UPTP'),
                    self::columna('alcance', 'Alcance', 'center', false, null, 'Comunidad UPTP'),
                    self::columna('seccion', 'Sección', 'center', false, null, 'Informática - Sec. A'),
                ],
                'tokens' => self::tokensBase(true),
            ],
            'psicologia_cambios_pnf' => [
                'clave' => 'psicologia_cambios_pnf',
                'modulo' => 'psicologia',
                'titulo' => 'Casos de orientación / cambio de PNF',
                'descripcion' => 'Seguimiento vocacional de solicitudes de cambio de Programa Nacional de Formación.',
                'tiene_fechas' => true,
                'filtro_extra' => null,
                'columnas' => [
                    self::columna('fecha', 'Fecha', 'center', false, null, '18/12/2026'),
                    self::columna('estudiante', 'Estudiante', 'left', false, null, 'Sofía Gabriela Méndez'),
                    self::columna('cedula', 'Cédula', 'center', false, null, 'V-30.554.120'),
                    self::columna('pnf_origen', 'PNF Origen', 'left', false, null, 'Administración'),
                    self::columna('pnf_destino', 'PNF Destino', 'left', false, null, 'Informática'),
                    self::columna('recomendacion', 'Recomendación', 'center', false, null, 'Favorable'),
                    self::columna('estado', 'Estado', 'center', false, null, 'En seguimiento'),
                ],
                'tokens' => self::tokensBase(true),
            ],
            'psicologia_informes_emitidos' => [
                'clave' => 'psicologia_informes_emitidos',
                'modulo' => 'psicologia',
                'titulo' => 'Registro de informes psicológicos emitidos',
                'descripcion' => 'Índice administrativo de informes psicológicos emitidos sin exponer contenido clínico.',
                'tiene_fechas' => true,
                'filtro_extra' => null,
                'columnas' => [
                    self::columna('codigo', 'Código', 'center', false, null, 'IPS-2026-0014'),
                    self::columna('fecha', 'Fecha', 'center', false, null, '18/12/2026'),
                    self::columna('estudiante', 'Estudiante', 'left', false, null, 'Andrés Felipe Ramírez'),
                    self::columna('cedula', 'Cédula', 'center', false, null, 'V-29.334.812'),
                    self::columna('tipo', 'Tipo de informe', 'left', false, null, 'Resumen atención'),
                    self::columna('solicitado_por', 'Solicitado por', 'center', false, null, 'Bienestar Estudiantil'),
                ],
                'tokens' => self::tokensBase(true),
            ],
            'psicologia_familiares' => [
                'clave' => 'psicologia_familiares',
                'modulo' => 'psicologia',
                'titulo' => 'Familiares registrados (Comunidad Universitaria)',
                'descripcion' => 'Control de familiares vinculados a estudiantes o trabajadores universitarios.',
                'tiene_fechas' => true,
                'filtro_extra' => null,
                'columnas' => [
                    self::columna('fecha', 'Fecha registro', 'center', false, null, '18/12/2026'),
                    self::columna('familiar', 'Familiar', 'left', false, null, 'Rosa Elena Mendoza'),
                    self::columna('cedula', 'Cédula familiar', 'center', false, null, 'V-14.220.890'),
                    self::columna('parentesco', 'Parentesco', 'center', false, null, 'Madre'),
                    self::columna('titular', 'Vínculo universitario', 'left', false, null, 'Luis Mendoza (V-28.445.120)'),
                    self::columna('estado', 'Autorización', 'center', false, null, 'Autorizado'),
                ],
                'tokens' => self::tokensBase(true),
            ],
        ];
    }

    private static function fuentesAdministracion(): array
    {
        return [
            'admin_compras' => [
                'clave' => 'admin_compras',
                'modulo' => 'administracion',
                'titulo' => 'Compras y requisiciones registradas',
                'descripcion' => 'Relación de órdenes de compra, proveedores, módulos destino y montos.',
                'tiene_fechas' => true,
                'filtro_extra' => null,
                'columnas' => [
                    self::columna('id', 'N.° Compra', 'center', false, null, 'CMP-0048'),
                    self::columna('fecha', 'Fecha', 'center', false, null, '18/12/2026'),
                    self::columna('proveedor', 'Proveedor', 'left', false, null, 'Distribuidora Portuguesa C.A.'),
                    self::columna('modulo', 'Módulo', 'center', false, null, 'Comedor'),
                    self::columna('total', 'Monto Total', 'right', true, 'monto_total', '14.850,00'),
                    self::columna('estado', 'Estado', 'center', false, null, 'Completada'),
                ],
                'tokens' => self::tokensBase(true, [
                    ['token' => 'monto_total', 'etiqueta' => 'Monto total acumulado', 'ejemplo' => '43.065,00'],
                ]),
            ],
            'admin_inventario_general' => [
                'clave' => 'admin_inventario_general',
                'modulo' => 'administracion',
                'titulo' => 'Catálogo general de productos',
                'descripcion' => 'Maestro de productos clasificados por categoría, unidad de medida y umbrales de stock.',
                'tiene_fechas' => false,
                'filtro_extra' => null,
                'columnas' => [
                    self::columna('codigo', 'Código', 'center', false, null, 'PDT-0012'),
                    self::columna('producto', 'Producto', 'left', false, null, 'Harina de Maíz Precocida 1 Kg'),
                    self::columna('categoria', 'Categoría', 'left', false, null, 'Alimentos Secos'),
                    self::columna('unidad', 'Unidad', 'center', false, null, 'Kilogramo (Kg)'),
                    self::columna('stock_min', 'Stock mín.', 'right', false, null, '20'),
                    self::columna('stock_max', 'Stock máx.', 'right', false, null, '200'),
                ],
                'tokens' => self::tokensBase(false),
            ],
            'admin_lotes_vencimientos' => [
                'clave' => 'admin_lotes_vencimientos',
                'modulo' => 'administracion',
                'titulo' => 'Lotes y vencimientos de inventario',
                'descripcion' => 'Trazabilidad de lotes ingresados, fechas de caducidad y saldos actuales.',
                'tiene_fechas' => true,
                'filtro_extra' => null,
                'columnas' => [
                    self::columna('lote', 'Código lote', 'center', false, null, 'LOT-2026-089'),
                    self::columna('producto', 'Producto', 'left', false, null, 'Acetaminofén 500 mg'),
                    self::columna('proveedor', 'Proveedor', 'left', false, null, 'Droguería Nacional C.A.'),
                    self::columna('entrada', 'Entrada', 'center', false, null, '01/12/2026'),
                    self::columna('vencimiento', 'Vencimiento', 'center', false, null, '30/11/2027'),
                    self::columna('cantidad', 'Cantidad actual', 'right', true, 'total_unidades', '150'),
                ],
                'tokens' => self::tokensBase(true, [
                    ['token' => 'total_unidades', 'etiqueta' => 'Total unidades en lotes', 'ejemplo' => '435'],
                ]),
            ],
            'admin_proveedores' => [
                'clave' => 'admin_proveedores',
                'modulo' => 'administracion',
                'titulo' => 'Directorio de proveedores',
                'descripcion' => 'Agenda comercial de empresas, RIF, personas de contacto y medios de comunicación.',
                'tiene_fechas' => false,
                'filtro_extra' => null,
                'columnas' => [
                    self::columna('empresa', 'Empresa', 'left', false, null, 'Distribuidora Portuguesa C.A.'),
                    self::columna('rif', 'RIF', 'center', false, null, 'J-30456789-1'),
                    self::columna('contacto', 'Contacto', 'left', false, null, 'José Gregorio Silva'),
                    self::columna('telefono', 'Teléfono', 'center', false, null, '(0255) 622-1144'),
                    self::columna('correo', 'Correo', 'left', false, null, 'ventas@portuguesa.com'),
                ],
                'tokens' => self::tokensBase(false),
            ],
        ];
    }
}
