<?php

namespace App\Http\Controllers\beca;

use App\Http\Controllers\Controller;
use App\Http\Requests\beca\GuardarSolicitudRequest;
use App\Models\Becas\BecaPregunta;
use App\Models\Becas\SolicitudBeca;
use App\Models\Becas\JornadaBeca;
use App\Models\Becas\Beneficio;
use App\Models\Becas\JornadaCriterio;
use App\Models\Becas\Lapso;
use App\Models\Persona;
use App\Models\Usuario;
use App\Services\becas\SolicitudBecasService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class SolicitudBecaController extends Controller
{
    protected SolicitudBecasService $solicitudService;

    public function __construct(SolicitudBecasService $solicitudService)
    {
        $this->solicitudService = $solicitudService;
    }

    public function index(Request $request)
    {
        $solicitudes = $this->solicitudService->listarSolicitudes($request->all());
        $beneficios = Beneficio::where('status_id', 1)->get();

        $jornadasActivas = JornadaBeca::where('status_id', 1)->with('beneficio')->get();
        $pendientesRenovacion = collect();

        if ($jornadasActivas->isNotEmpty()) {
            $beneficioIds = $jornadasActivas->pluck('bes_id')->unique()->all();
            $jornadaIds = $jornadasActivas->pluck('id_jnb')->all();

            $aprobados = SolicitudBeca::whereIn('bes_id', $beneficioIds)
                ->where('estado_solicitud_sob', 1)
                ->get(['per_id', 'bes_id', 'laa_id'])
                ->groupBy('bes_id');

            $postulados = SolicitudBeca::whereIn('jnb_id', $jornadaIds)
                ->get(['per_id', 'jnb_id'])
                ->groupBy('jnb_id');

            $idsPorJornada = [];
            $todosIds = [];

            foreach ($jornadasActivas as $jornada) {
                $aprobadosBeneficio = ($aprobados->get($jornada->bes_id) ?? collect())
                    ->where('laa_id', '!=', $jornada->laa_id)
                    ->pluck('per_id')
                    ->unique();
                $postuladosJornada = ($postulados->get($jornada->id_jnb) ?? collect())
                    ->pluck('per_id')
                    ->unique();

                $ids = $aprobadosBeneficio->diff($postuladosJornada)->values();
                if ($ids->isNotEmpty()) {
                    $idsPorJornada[$jornada->id_jnb] = $ids;
                    foreach ($ids as $idPer) {
                        $todosIds[$idPer] = true;
                    }
                }
            }

            if ($todosIds !== []) {
                $personasPorId = Persona::deSedeActiva()
                    ->estudiantes()
                    ->whereIn('id_per', array_keys($todosIds))
                    ->get()
                    ->keyBy('id_per');

                foreach ($jornadasActivas as $jornada) {
                    if (! isset($idsPorJornada[$jornada->id_jnb])) {
                        continue;
                    }
                    $personas = $idsPorJornada[$jornada->id_jnb]
                        ->map(fn ($idPer) => $personasPorId->get($idPer))
                        ->filter()
                        ->values();

                    if ($personas->isNotEmpty()) {
                        $pendientesRenovacion->put($jornada->id_jnb, [
                            'jornada'  => $jornada,
                            'personas' => $personas,
                        ]);
                    }
                }
            }
        }

        return view('admin.becas.solicitudes.index', compact('solicitudes', 'beneficios', 'pendientesRenovacion'));
    }

    public function create()
    {
        $hoy = now()->toDateString();

        $jornadas = JornadaBeca::where('status_id', 1)
            ->whereDate('fecha_inicio_solicitud_jnb', '<=', $hoy)
            ->whereDate('fecha_fin_solicitud_jnb', '>=', $hoy)
            ->whereHas('lapso', function ($q) {
                $q->where('es_actual_laa', 1);
            })
            ->with(['beneficio', 'lapso'])
            ->get();

        $estudiantes = Persona::deSedeActiva()->estudiantes()
            ->orderBy('nombres_per')
            ->orderBy('apellidos_per')
            ->get();

        $formularios = $this->construirFormularios($jornadas);

        return view('admin.becas.solicitudes.create',
            compact('jornadas', 'estudiantes', 'formularios'));
    }

    public function solicitarEstudiante()
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();

        if (! $usuario?->persona?->esEstudiante()) {
            return response()->view('admin.becas.solicitudes.create_estudiante', ['soloEstudiantes' => true], 403);
        }

        $hoy = now()->toDateString();

        $jornadas = JornadaBeca::where('status_id', 1)
            ->whereDate('fecha_inicio_solicitud_jnb', '<=', $hoy)
            ->whereDate('fecha_fin_solicitud_jnb', '>=', $hoy)
            ->whereHas('lapso', function ($q) {
                $q->where('es_actual_laa', 1);
            })
            ->with(['beneficio', 'lapso'])
            ->get();

        $formularios = $this->construirFormularios($jornadas);

        return view('admin.becas.solicitudes.create_estudiante',
            compact('jornadas', 'formularios'));
    }

    private function construirFormularios($jornadas): array
    {
        $beneficioIds = $jornadas->pluck('bes_id')->unique()->all();

        $preguntas = BecaPregunta::whereIn('bes_id', $beneficioIds)
            ->where('status_id', 1)
            ->with('opciones')
            ->orderBy('bes_id')
            ->orderBy('orden_pgb')
            ->get()
            ->groupBy('bes_id');

        $criteriosPorJornada = JornadaCriterio::whereIn('jnb_id', $jornadas->pluck('id_jnb'))
            ->get()
            ->groupBy('jnb_id');

        $formularios = [];

        foreach ($jornadas as $jornada) {
            $preguntasBeneficio = $preguntas[$jornada->bes_id] ?? collect();
            $criterios = $criteriosPorJornada[$jornada->id_jnb] ?? collect();

            $criteriosMap = $criterios->keyBy('pgb_id');

            $formularios[$jornada->id_jnb] = [
                'beneficio_id' => $jornada->bes_id,
                'lapso_id'     => $jornada->laa_id,
                'preguntas'    => $preguntasBeneficio->map(function ($p) use ($criteriosMap) {
                    $c = $criteriosMap[$p->id_pgb] ?? null;

                    return [
                        'id'             => $p->id_pgb,
                        'codigo'         => $p->codigo_pgb,
                        'etiqueta'       => $p->etiqueta_pgb,
                        'placeholder'    => $p->placeholder_pgb,
                        'tipo'           => $p->tipo_campo_pgb,
                        'obligatoria'    => (bool) $p->obligatoria_pgb,
                        'valor_min'      => $p->valor_min_pgb,
                        'valor_max'      => $p->valor_max_pgb,
                        'min_length'     => $p->min_length_pgb,
                        'max_length'     => $p->max_length_pgb,
                        'regex'          => $p->regex_pgb,
                        'opciones'       => $p->opciones->map(fn ($o) => [
                            'etiqueta' => $o->etiqueta_opb,
                            'valor'    => $o->valor_opb,
                        ])->values()->all(),
                        'criterio'       => $c ? [
                            'operador'        => $c->operador_cjb,
                            'valor_esperado'  => $c->valor_esperado_cjb,
                            'es_eliminatoria' => (bool) $c->es_eliminatoria_cjb,
                        ] : null,
                    ];
                })->values()->all(),
            ];
        }

        return $formularios;
    }

    public function store(GuardarSolicitudRequest $request)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        try {
            $datos = $request->validated();
            if (!$user->puedeAlguna(['solicitud', 'solicitudes_becas'], 'crear')) {
                $datos['per_id'] = $user->per_id;
            }

            $this->solicitudService->crearSolicitud($datos);
            
            if(!$user || $user->tieneRol(['paciente', 'becario', 'estudiante'])){
                return redirect()
                ->route('home')
                ->with('success', 'Solicitud de beca registrada exitosamente.');
            }
            return redirect()
                ->route('admin.becas.solicitudes.index')
                ->with('success', 'Solicitud de beca registrada exitosamente.');
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Error al registrar la solicitud: ' . \App\Support\Seguridad\MensajeError::de($e));
        }
    }

    public function renovar(Request $request)
    {
        $request->validate([
            'jornada_id' => 'required|exists:jornada_beneficio,id_jnb',
            'archivo_notas' => 'required|file|mimes:pdf|max:2048',
        ]);

        /** @var Usuario $user */
        $user = Auth::user();
        if (!$user || !$user->per_id) {
            return redirect()->back()->with('error', 'No se pudo identificar al estudiante.');
        }

        if (! $user->persona?->esEstudiante()) {
            return redirect()->back()->with('error', SolicitudBecasService::MENSAJE_SOLO_ESTUDIANTES);
        }

        try {
            $this->solicitudService->renovarSolicitudSimplificada(
                $user->per_id,
                $request->input('jornada_id'),
                $request->file('archivo_notas')
            );
            
            return redirect()
                ->route('home')
                ->with('success', '¡Renovación de beca registrada exitosamente!');
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', 'Error al renovar la beca: ' . \App\Support\Seguridad\MensajeError::de($e));
        }
    }

    public function show(int $id)
    {
        $solicitud = SolicitudBeca::with([
            'persona.personaPnf.pnf',
            'beneficio',
            'jornada',
            'lapso',
            'verificador.persona',
            'respuestas.pregunta.opciones',
            'documento',
        ])->findOrFail($id);

        return view('admin.becas.solicitudes.show', compact('solicitud'));
    }

    public function descargarDocumento(int $id)
    {
        $solicitud = SolicitudBeca::with('documento')->findOrFail($id);

        /** @var Usuario $usuario */
        $usuario = Auth::user();
        $esPropia = (int) $solicitud->per_id === (int) $usuario->per_id;
        $puedeGestionar = $usuario->puedeAlguna(['solicitud', 'solicitudes_becas'], 'exportar')
            || $usuario->puedeAlguna(['solicitud', 'solicitudes_becas'], 'ver');

        abort_unless($esPropia || $puedeGestionar, 403, 'No tienes permiso para ver este documento.');

        $documento = $solicitud->documento;
        abort_unless($documento && $documento->ruta_archivo_dsb && Storage::disk('local')->exists($documento->ruta_archivo_dsb), 404);

        return Storage::disk('local')->response(
            $documento->ruta_archivo_dsb,
            basename($documento->ruta_archivo_dsb),
            ['X-Content-Type-Options' => 'nosniff']
        );
    }

    public function verificar(Request $request, int $id)
    {
        $request->validate([
            'estado' => 'required|in:1,2',
            'comentario_verificador' => 'required_if:estado,2|nullable|string|max:1000',
        ], [
            'comentario_verificador.required_if' => 'Debe ingresar la razón o comentario en caso de rechazo.',
        ]);

        try {
            $verificadorId = Auth::user()->id_use;
            $this->solicitudService->verificarSolicitud(
                $id, 
                intval($request->estado), 
                $request->comentario_verificador, 
                $verificadorId
            );

            $mensaje = intval($request->estado) === 1 ? 'aprobada' : 'rechazada';

            return redirect()
                ->route('admin.becas.solicitudes.index')
                ->with('success', "La solicitud de beca ha sido {$mensaje} correctamente.");
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', 'Error al procesar la solicitud: ' . \App\Support\Seguridad\MensajeError::de($e));
        }
    }
}
