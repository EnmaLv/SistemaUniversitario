<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\ExchangeRates;
use App\Models\Rol;
use App\Models\Usuario;
use App\Models\Becas\JornadaBeca;
use App\Models\Becas\SolicitudBeca;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\Salud\PsicologiaHomeService;
use App\Services\Salud\SaludHomeService;
use App\Services\Transporte\TransporteHomeService;
use App\Services\Comedor\ComedorHomeService;
use App\Services\becas\BecasHomeService;
use App\Models\salud\Cita;

class HomeController extends Controller
{
    protected $psicologiaService;
    protected $saludService;
    protected $transporteService;
    protected $comedorService;
    protected $becasService;

    public function __construct(
        PsicologiaHomeService $psicologiaService,
        SaludHomeService $saludService,
        TransporteHomeService $transporteService,
        ComedorHomeService $comedorService,
        BecasHomeService $becasService
    ) {
        $this->middleware('auth');
        $this->psicologiaService = $psicologiaService;
        $this->saludService      = $saludService;
        $this->transporteService = $transporteService;
        $this->comedorService    = $comedorService;
        $this->becasService      = $becasService;
    }

    public function index()
    {
        /** @var Usuario $user */
        $user = Auth::user();
        if (! $user instanceof Usuario) {
            $user = Usuario::query()->findOrFail(Auth::id());
            Auth::guard()->setUser($user);
        }
        $user->loadMissing(['persona', 'roles']);
        $userId = $user->id_use;

        (new \App\AdminLTE\Filters\ModuleFilter())->asegurarSesion($userId);

        $roleName = $this->resolveRoleName($user);

        if ($roleName && strtolower($roleName) === 'obrero') {
            return redirect()->route('admin.movimientos.registro_comida.index');
        }

        $moduloActivo = session('modulo_activo');

        // Carga perezosa: solo consultar los datos del módulo activo en pantalla
        $psicologiaData      = [];
        $psicologiaAdminData = null;
        $saludData           = null;
        $transporteData      = null;
        $comedorData         = null;
        $becasData           = null;
        $administracionData  = null;
        $deportesData        = null;
        $visibleModules      = [];
        $jornadasActivas     = collect();
        $jornadasRenovables  = collect();
        $ultimaTasa          = null;
        $resumenGeneral      = null;

        $sedeCacheKey = (string) (\App\Support\Sedes\SedeActiva::id() ?? 'all');

        switch ($moduloActivo) {
            case 'comedor':
                if (! $user->tieneRol('paciente')) {
                    $comedorData = \Illuminate\Support\Facades\Cache::remember("home.comedor.s{$sedeCacheKey}", 45, fn () => $this->comedorService->getDashboardData());
                }
                break;

            case 'salud':
                $saludData = \Illuminate\Support\Facades\Cache::remember("home.salud.s{$sedeCacheKey}", 45, fn () => $this->saludService->getDashboardData());
                break;

            case 'transporte':
                if (! $user->tieneRol('paciente')) {
                    $transporteData = \Illuminate\Support\Facades\Cache::remember("home.transporte.s{$sedeCacheKey}", 45, fn () => $this->transporteService->getDashboardData());
                }
                break;

            case 'psicologia':
                if ($user->tieneRol(['administrador', 'secretaria de bienestar'])) {
                    $psicologiaAdminData = \Illuminate\Support\Facades\Cache::remember("home.psico_admin.s{$sedeCacheKey}", 45, fn () => $this->construirPsicologiaAdminData());
                } else {
                    $psicologiaData = $this->psicologiaService->getPacienteData();
                }
                break;

            case 'beca':
                if ($user->tieneRol(['paciente', 'becario', 'estudiante'])) {
                    $hoy             = Carbon::now();
                    $jornadasActivas = JornadaBeca::where('status_id', 1)
                        ->whereDate('fecha_inicio_solicitud_jnb', '<=', $hoy)
                        ->whereDate('fecha_fin_solicitud_jnb', '>=', $hoy)
                        ->with(['beneficio', 'lapso'])
                        ->get();
                    $jornadasRenovables = $this->obtenerJornadasRenovables($user, $jornadasActivas);
                } else {
                    $becasData = \Illuminate\Support\Facades\Cache::remember("home.becas.s{$sedeCacheKey}", 45, fn () => $this->becasService->getDashboardData());
                }
                break;

            case 'administracion':
                if (! $user->tieneRol('paciente')) {
                    $administracionData = ['secciones' => $this->construirResumenAdministracion()];
                    $visibleModules     = $this->construirModulosVisibles($roleName, $user);
                    $ultimaTasa         = \Illuminate\Support\Facades\Cache::remember('home.ultima_tasa', 300, fn () => ExchangeRates::latest()->first());
                }
                break;

            case 'deporte':
                $deportesData = \Illuminate\Support\Facades\Cache::remember("home.deporte.s{$sedeCacheKey}", 45, fn () => app(\App\Services\Deporte\DeporteHomeService::class)->datos());
                break;

            default:
                $resumenGeneral = $this->construirResumenGeneral();
                break;
        }

        return view('home', array_merge([
            'variacion_dolar'     => $ultimaTasa?->variacion_tca,
            'tasa_actual'         => $ultimaTasa?->promedio_tca,
            'visibleModules'      => $visibleModules,
            'saludData'           => $saludData,
            'resumenGeneral'      => $resumenGeneral,
            'transporteData'      => $transporteData,
            'comedorData'         => $comedorData,
            'becasData'           => $becasData,
            'jornadasActivas'     => $jornadasActivas,
            'jornadasRenovables'  => $jornadasRenovables,
            'psicologiaAdminData' => $psicologiaAdminData,
            'administracionData'  => $administracionData,
            'deportesData'        => $deportesData,
        ], $psicologiaData));
    }

    public function becasEstadisticas(Request $request)
    {
        $data = $this->becasService->getDashboardData([
            'start_date'     => $request->query('start_date'),
            'end_date'       => $request->query('end_date'),
            'beneficio_id'   => $request->query('beneficio_id'),
            'jornada_id'     => $request->query('jornada_id'),
            'estado'         => $request->query('estado'),
            'tipo_solicitud' => $request->query('tipo_solicitud'),
            'lapso_id'       => $request->query('lapso_id'),
        ]);

        $formato     = $request->query('format', 'json');
        $fechaInicio = $data['fechaInicio'] ?? $request->query('start_date', Carbon::now()->subDays(30)->toDateString());
        $fechaFin    = $data['fechaFin'] ?? $request->query('end_date', Carbon::now()->toDateString());
        $periodo     = $request->query('periodo', 'mensual');

        if ($formato === 'pdf') {
            return app(\App\Services\EstadisticasModuloExportService::class)->pdf(
                'Becas',
                'Análisis de solicitudes, beneficios y asignaciones estudiantiles',
                $data['resumen'],
                $fechaInicio,
                $fechaFin,
                $periodo
            );
        }

        if ($formato === 'word') {
            return app(\App\Services\EstadisticasModuloExportService::class)->word(
                'Becas',
                $data['resumen'],
                $fechaInicio,
                $fechaFin,
                $periodo
            );
        }

        return response()->json(['resumen' => $data['resumen']]);
    }

    public function comedorEstadisticas(Request $request)
    {
        $data = $this->comedorService->getDashboardData([
            'start_date' => $request->query('start_date'),
            'end_date'   => $request->query('end_date'),
            'pnf_id'     => $request->query('pnf_id'),
        ]);

        $formato     = $request->query('format', 'json');
        $fechaInicio = $data['fechaInicio'] ?? $request->query('start_date', Carbon::now()->subDays(30)->toDateString());
        $fechaFin    = $data['fechaFin'] ?? $request->query('end_date', Carbon::now()->toDateString());
        $periodo     = $request->query('periodo', 'mensual');

        if ($formato === 'pdf') {
            return app(\App\Services\EstadisticasModuloExportService::class)->pdf(
                'Comedor',
                'Análisis de servicios, porciones, recetas e inventario del comedor',
                $data['resumen'],
                $fechaInicio,
                $fechaFin,
                $periodo
            );
        }

        if ($formato === 'word') {
            return app(\App\Services\EstadisticasModuloExportService::class)->word(
                'Comedor',
                $data['resumen'],
                $fechaInicio,
                $fechaFin,
                $periodo
            );
        }

        return response()->json(['resumen' => $data['resumen']]);
    }

    public function transporteEstadisticas(Request $request)
    {
        $data = $this->transporteService->getDashboardData([
            'start_date'   => $request->query('start_date'),
            'end_date'     => $request->query('end_date'),
            'vehiculo_id'  => $request->query('vehiculo_id'),
            'ruta_id'      => $request->query('ruta_id'),
            'conductor_id' => $request->query('conductor_id'),
            'turno'        => $request->query('turno'),
            'estado'       => $request->query('estado'),
        ]);

        $formato     = $request->query('format', 'json');
        $fechaInicio = $data['fechaInicio'] ?? $request->query('start_date', Carbon::now()->subDays(30)->toDateString());
        $fechaFin    = $data['fechaFin'] ?? $request->query('end_date', Carbon::now()->toDateString());
        $periodo     = $request->query('periodo', 'mensual');

        if ($formato === 'pdf') {
            return app(\App\Services\EstadisticasModuloExportService::class)->pdf(
                'Transporte',
                'Análisis de viajes, rutas, vehículos y traslados estudiantiles',
                $data['resumen'],
                $fechaInicio,
                $fechaFin,
                $periodo
            );
        }

        if ($formato === 'word') {
            return app(\App\Services\EstadisticasModuloExportService::class)->word(
                'Transporte',
                $data['resumen'],
                $fechaInicio,
                $fechaFin,
                $periodo
            );
        }

        return response()->json(['resumen' => $data['resumen']]);
    }

    protected function construirPsicologiaAdminData(): array
    {
        $fechaInicio = Carbon::now()->subDays(30)->toDateString();
        $fechaFin    = Carbon::now()->toDateString();

        return [
            'fechaInicio'  => $fechaInicio,
            'fechaFin'     => $fechaFin,
            'avances'      => DB::table('avance_sesion')
                ->whereNull('deleted_at')
                ->orderBy('nombre_avs', 'asc')
                ->get(),
            'estadosAnimo' => DB::table('estado_animo')
                ->whereNull('deleted_at')
                ->orderBy('valor_esa', 'asc')
                ->get(),
        ];
    }

    public function psicologiaEstadisticasGenerales(Request $request)
    {
        $user = Auth::user();

        if (!$user || !$user->tieneRol(['administrador', 'secretaria de bienestar'])) {
            abort(403, 'Solo administradores pueden acceder a las estadísticas generales.');
        }

        $fechaInicio = $request->input('start_date', Carbon::now()->subDays(30)->toDateString());
        $fechaFin    = $request->input('end_date', Carbon::now()->toDateString());

        $estado          = $request->input('estado');
        $avanceId        = $request->input('avance_id');
        $estadoAnimoId   = $request->input('esa_id');
        $prioridad       = $request->input('prioridad');
        $perfilAcademico = $request->input('perfil_academico');
        $pnf             = $request->input('pnf');

        // null → agrega TODOS los psicólogos
        $citas = Cita::obtenerEstadisticas(
            null, $fechaInicio, $fechaFin,
            $estado, $avanceId, $estadoAnimoId,
            $prioridad, $perfilAcademico, $pnf,
            true
        );

        $resumen = Cita::obtenerResumenEstadistico($citas, $fechaInicio, $fechaFin, null);
        $resumen['por_estado'] = $citas->groupBy('estado_cita_cps')->map->count()->toArray();
        unset($resumen['avances_pacientes'], $resumen['prioridades_pacientes'], $resumen['estados_animo_pacientes']);

        $porPsicologo = Cita::obtenerEstadisticasPorPsicologo($fechaInicio, $fechaFin);
        $resumen['total_psicologos_activos'] = count($porPsicologo);

        $formato = $request->query('format', 'json');
        $periodo = $request->query('periodo', 'mensual');

        if ($formato === 'pdf') {
            return app(\App\Services\EstadisticasModuloExportService::class)->pdf(
                'Psicología',
                'Análisis general de citas, atenciones y seguimiento psicológico',
                $resumen,
                $fechaInicio,
                $fechaFin,
                $periodo
            );
        }

        if ($formato === 'word') {
            return app(\App\Services\EstadisticasModuloExportService::class)->word(
                'Psicología',
                $resumen,
                $fechaInicio,
                $fechaFin,
                $periodo
            );
        }

        return response()->json([
            'resumen'       => $resumen,
            'por_psicologo' => $porPsicologo,
            'fechaInicio'   => $fechaInicio,
            'fechaFin'      => $fechaFin,
        ]);
    }

    protected function construirResumenAdministracion(): array
    {
        return [
            [
                'titulo'      => 'Catálogos maestros',
                'icon'        => 'fa-database',
                'descripcion' => 'Datos base que alimentan todos los módulos del sistema.',
                'funcionalidades' => [
                    'Sedes donde opera la institución',
                    'Categorías y tipos de producto',
                    'Catálogo general de productos',
                    'Proveedores que abastecen al sistema',
                    'Programas nacionales de formación (PNF)',
                    'Envases primarios para medicamentos',
                ],
            ],
            [
                'titulo'      => 'Operaciones',
                'icon'        => 'fa-arrow-right-arrow-left',
                'descripcion' => 'Registros de actividad diaria que alimentan el inventario.',
                'funcionalidades' => [
                    'Compras: registro y seguimiento del ciclo completo',
                    'Movimientos: entradas y salidas del inventario',
                    'Lotes: control de vencimientos y trazabilidad',
                    'Registro diario del comedor',
                    'Inventario disponible por sede',
                    'Historial completo de operaciones',
                ],
            ],
            [
                'titulo'      => 'Configuración del sistema',
                'icon'        => 'fa-sliders',
                'descripcion' => 'Usuarios, roles, permisos y ajustes generales de la plataforma.',
                'funcionalidades' => [
                    'Gestión de usuarios y sus datos',
                    'Roles con permisos por módulo',
                    'Permisos granulares por acción',
                    'Configuración general del sistema',
                    'Gestor de archivos cargados',
                    'Clave maestra de administración',
                ],
            ],
            [
                'titulo'      => 'Salud del sistema',
                'icon'        => 'fa-heart-pulse',
                'descripcion' => 'Catálogos auxiliares y datos de referencia transversal.',
                'funcionalidades' => [
                    'PNF y perfiles institucionales',
                    'Tipos de producto y categorías médicas',
                    'Consultorios y horarios de atención',
                    'Enfermedades y estados de ánimo',
                    'Estados, municipios y localidades',
                    'Prioridades y avances clínicos',
                ],
            ],
        ];
    }

    protected function resolveRoleName($user): ?string
    {
        if (! $user || ! method_exists($user, 'roles')) {
            return null;
        }

        $roles = $user->roles;
        $privilegedRole = $roles->first(function ($role) {
            return in_array(mb_strtolower($role->nombre_rol ?? ''), ['administrador', 'secretaria de bienestar'], true);
        });

        return $privilegedRole?->nombre_rol ?? $roles->first()?->nombre_rol;
    }

    protected function construirModulosVisibles(?string $roleName, ?Usuario $user = null): array
    {
        $rol = null;
        if ($roleName) {
            if ($user && $user->relationLoaded('roles')) {
                $rol = $user->roles->firstWhere('nombre_rol', $roleName);
            } else {
                $rol = Rol::where('nombre_rol', $roleName)->first();
            }
        }
        $menuPermissions = $rol?->menu_permissions ?? [];
        $isAdministrator = $roleName && strtolower($roleName) === 'administrador';
        $isSecretaria    = $roleName && strtolower($roleName) === 'secretaria de bienestar';

        $menuConfig = config('adminlte.menu');

        $findKeyForUrl = function ($items, $targetUrl) use (&$findKeyForUrl) {
            foreach ($items as $item) {
                if (isset($item['url']) && trim($item['url'], '/') === trim($targetUrl, '/')) {
                    return $item['key'] ?? null;
                }
                if (isset($item['submenu']) && is_array($item['submenu'])) {
                    $found = $findKeyForUrl($item['submenu'], $targetUrl);
                    if ($found !== null) return $found;
                }
            }
            return null;
        };

        $modules = [
            'envases_primarios' => 'admin/salud/maestros/envases_primarios',
            'sedes'             => 'admin/maestros/sedes',
            'categorias'        => 'admin/maestros/categorias',
            'productos'         => 'admin/maestros/productos',
            'proveedores'       => 'admin/maestros/proveedores',
            'compras'           => 'admin/movimientos/compras',
            'comidas'           => 'admin/maestros/recetas',
            'por_vencer'        => 'admin/movimientos/lotes',
            'registro_comida'   => 'admin/movimientos/registro_comida',
            'bus_marcas'            => 'admin/transporte/maestros/bus_marcas',
            'bus_modelos'           => 'admin/transporte/maestros/bus_modelos',
            'bus_tipo_combustibles' => 'admin/transporte/maestros/bus_tipo_combustibles',
            'bus_vehiculos'     => 'admin/transporte/maestros/bus_vehiculos',
            'bus_rutas'         => 'admin/transporte/maestros/bus_rutas',
            'bus_paradas'       => 'admin/transporte/maestros/bus_paradas',
            'bus_mantenimientos' => 'admin/transporte/maestros/bus_mantenimientos',
            'bus_viajes'        => 'admin/transporte/maestros/bus_viajes',
            'bus_carga_combustibles' => 'admin/transporte/maestros/bus_carga_combustibles',
            'jornada_becas'     => 'admin/becas/jornada',
            'beneficios'        => null,
        ];

        $visibleModules = [];
        foreach ($modules as $key => $url) {
            $menuKey = $url ? $findKeyForUrl($menuConfig, $url) : null;
            $visible = $isAdministrator
                || $isSecretaria
                || ($menuKey && in_array($menuKey, $menuPermissions));
            $visibleModules[$key] = $visible;
        }

        return $visibleModules;
    }

    protected function obtenerJornadasRenovables($user, $jornadasActivas)
    {
        $renovables = collect();

        if (! $user || ! $user->per_id || $jornadasActivas->isEmpty()) {
            return $renovables;
        }

        $beneficioIds = $jornadasActivas->pluck('bes_id')->filter()->unique()->values()->all();
        $jornadaIds = $jornadasActivas->pluck('id_jnb')->filter()->unique()->values()->all();

        $aprobadasPrevias = empty($beneficioIds)
            ? collect()
            : SolicitudBeca::where('per_id', $user->per_id)
                ->where('estado_solicitud_sob', 1)
                ->whereIn('bes_id', $beneficioIds)
                ->get(['bes_id', 'laa_id'])
                ->groupBy('bes_id');

        $postuladasActuales = empty($jornadaIds)
            ? collect()
            : SolicitudBeca::where('per_id', $user->per_id)
                ->whereIn('jnb_id', $jornadaIds)
                ->pluck('jnb_id')
                ->flip();

        foreach ($jornadasActivas as $jornada) {
            if ($postuladasActuales->has($jornada->id_jnb)) {
                continue;
            }

            $aprobadoAnterior = ($aprobadasPrevias->get($jornada->bes_id) ?? collect())
                ->contains(fn ($sol) => (int) $sol->laa_id !== (int) $jornada->laa_id);

            if ($aprobadoAnterior) {
                $renovables->push($jornada);
            }
        }

        return $renovables;
    }

    protected function construirResumenGeneral(): array
    {
        $permitidos = is_array(session('modulos_permitidos')) ? session('modulos_permitidos') : [];
        $esAdmin    = (bool) (session('es_admin', false) ?? false);
        $puedeVer   = fn($key) => $esAdmin || in_array($key, $permitidos, true);

        $catalogo = [
            'comedor' => [
                'nombre'      => 'Comedor',
                'icon'        => 'fa-utensils',
                'descripcion' => 'Gestión integral del servicio de alimentación universitario: control de inventario, recetas, compras y registro diario de comidas.',
                'funcionalidades' => [
                    'Registro diario de comidas servidas',
                    'Control de inventario y lotes',
                    'Recetas, platos y productos',
                    'Compras y proveedores',
                    'Alertas por vencimiento y stock mínimo',
                ],
            ],
            'salud' => [
                'nombre'      => 'Salud',
                'icon'        => 'fa-heartbeat',
                'descripcion' => 'Atención médica a la comunidad universitaria: consultas, emisión de recetas y dispensación de medicamentos.',
                'funcionalidades' => [
                    'Registro de consultas médicas',
                    'Emisión de recetas',
                    'Dispensación de medicamentos',
                    'Gestión de consultorios y horarios',
                    'Reportes y estadísticas de atención',
                ],
            ],
            'psicologia' => [
                'nombre'      => 'Psicología',
                'icon'        => 'fa-brain',
                'descripcion' => 'Acompañamiento psicológico a estudiantes y personal, con agenda de citas y seguimiento clínico de cada paciente.',
                'funcionalidades' => [
                    'Solicitud y agenda de citas',
                    'Historias clínicas',
                    'Seguimiento de pacientes',
                    'Gestión de horarios del psicólogo',
                    'Reportes y estadísticas',
                ],
            ],
            'beca' => [
                'nombre'      => 'Becas',
                'icon'        => 'fa-graduation-cap',
                'descripcion' => 'Administración de programas de becas, jornadas de postulación y beneficios para los estudiantes de la universidad.',
                'funcionalidades' => [
                    'Jornadas de postulación',
                    'Verificación de solicitudes',
                    'Gestión de beneficios',
                    'Seguimiento de becarios',
                    'Historial de asignaciones',
                ],
            ],
            'transporte' => [
                'nombre'      => 'Transporte',
                'icon'        => 'fa-bus',
                'descripcion' => 'Control de la flota vehicular universitaria: rutas, viajes, combustible y mantenimiento de las unidades.',
                'funcionalidades' => [
                    'Gestión de vehículos y marcas',
                    'Rutas y paradas',
                    'Registro de viajes',
                    'Control de carga de combustible',
                    'Mantenimiento de unidades',
                ],
            ],
            'administracion' => [
                'nombre'      => 'Administración',
                'icon'        => 'fa-cog',
                'descripcion' => 'Configuración general del sistema: catálogos maestros, usuarios, roles y permisos de la plataforma.',
                'funcionalidades' => [
                    'Gestión de sedes y categorías',
                    'Administración de usuarios',
                    'Roles y permisos',
                    'Configuración del sistema',
                    'Catálogos maestros',
                ],
            ],
        ];

        $visibles = [];
        foreach ($catalogo as $key => $info) {
            if ($puedeVer($key)) {
                $visibles[$key] = $info;
            }
        }

        return [
            'modulos'      => $visibles,
            'totalModulos' => count($visibles),
        ];
    }
}
