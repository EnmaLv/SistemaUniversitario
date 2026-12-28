<?php

namespace App\Http\Controllers\salud;

use App\Http\Controllers\Controller;
use App\Models\Pnf;
use App\Models\Sede;
use App\Models\Usuario;
use App\Models\salud\Cita;
use App\Models\salud\OrientacionCambioPnf;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrientacionCambioPnfController extends Controller
{
    private function puedeVerTodos(Usuario $user): bool
    {
        return $user->esPsicologo()
            || $user->esSuperAdmin()
            || $user->tieneRol(['Administrador', 'Secretaria de Bienestar']);
    }

    private function puedeReportes(Usuario $user): bool
    {
        return $user->esSuperAdmin()
            || $user->esPsicologo()
            || $user->tieneRol(['Administrador', 'Secretaria de Bienestar']);
    }

    public function index(Request $request)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(!$user, 403);

        $lapsoActivo = Cita::lapsoActivo();
        $esStaff = $this->puedeVerTodos($user);

        $query = OrientacionCambioPnf::with([
            'estudiante.persona.sede',
            'psicologo.persona',
            'lapso',
            'programaOrigen',
            'programaDestino',
            'citas',
            'informes',
        ])->where('status_id', 1);

        if (! $esStaff) {
            $query->where('estudiante_use_id', $user->id_use);
        } elseif ($user->esPsicologo() && ! $user->esSuperAdmin()) {
            $query->where(function ($q) use ($user) {
                $q->where('psicologo_use_id', $user->id_use)
                    ->orWhereNull('psicologo_use_id');
            });
        }

        if ($request->filled('estado_ocp')) {
            $query->where('estado_ocp', $request->input('estado_ocp'));
        }

        if ($request->filled('laa_id')) {
            $query->where('laa_id', (int) $request->input('laa_id'));
        }

        if ($request->filled('buscar')) {
            $term = mb_strtolower(trim((string) $request->input('buscar')), 'UTF-8');
            $query->whereHas('estudiante.persona', function ($q) use ($term) {
                $q->whereRaw("LOWER(COALESCE(nombres_per, '')) LIKE ?", ["%{$term}%"])
                    ->orWhereRaw("LOWER(COALESCE(apellidos_per, '')) LIKE ?", ["%{$term}%"])
                    ->orWhereRaw("LOWER(COALESCE(cedula_per, '')) LIKE ?", ["{$term}%"]);
            });
        }

        $casos = $query->latest('created_at')->paginate(12)->withQueryString();
        $tieneCitaActiva = $esStaff ? false : Cita::tieneCitaActiva($user->id_use);
        $tieneExposicionPendiente = ! $esStaff && OrientacionCambioPnf::where('estudiante_use_id', $user->id_use)
            ->where('requiere_exposicion_motivos_ocp', true)
            ->where('exposicion_consignada_ocp', false)
            ->where('status_id', 1)
            ->exists();

        $lapsos = DB::table('lapso_academico')
            ->where('status_id', 1)
            ->whereNull('deleted_at')
            ->orderByDesc('es_actual_laa')
            ->orderByDesc('fecha_inicio_laa')
            ->get();

        return view('admin.psicologia.maestros.cambio_pnf.index', compact(
            'casos',
            'esStaff',
            'lapsoActivo',
            'lapsos',
            'tieneCitaActiva',
            'tieneExposicionPendiente'
        ));
    }

    public function create(Request $request)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(!$user || ! $user->tieneRol('paciente'), 403, 'Solo los estudiantes/pacientes pueden iniciar su solicitud de orientación vocacional desde este formulario.');

        $tieneCitaActiva = Cita::tieneCitaActiva($user->id_use);
        $lapsoActivo = Cita::lapsoActivo();
        $ventanaAgenda = Cita::rangoVentanaAgenda($lapsoActivo);
        $psicologos = $tieneCitaActiva ? collect() : $user->obtenerPsicologosDisponibles();

        $ocpExistente = null;
        if ($request->filled('ocp_id')) {
            $ocpExistente = OrientacionCambioPnf::with(['programaOrigen', 'programaDestino'])
                ->where('id_ocp', (int) $request->query('ocp_id'))
                ->where('estudiante_use_id', $user->id_use)
                ->firstOrFail();
        }

        $prgOrigen = null;
        if ($user->per_id) {
            $prgOrigenId = DB::table('persona_programa')
                ->where('per_id', $user->per_id)
                ->where('status_id', 1)
                ->whereNull('deleted_at')
                ->orderByDesc('id_pep')
                ->value('prg_id');
            if ($prgOrigenId) {
                $prgOrigen = Pnf::find($prgOrigenId);
            }
        }

        $programas = Pnf::where('status_id', 1)->orderBy('nombre_prg')->get();

        return view('admin.psicologia.maestros.cambio_pnf.create', compact(
            'tieneCitaActiva',
            'lapsoActivo',
            'ventanaAgenda',
            'psicologos',
            'programas',
            'prgOrigen',
            'ocpExistente'
        ));
    }

    public function store(Request $request)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(!$user || ! $user->tieneRol('paciente'), 403);

        $esSeguimiento = $request->filled('ocp_id');

        $rules = [
            'ocp_id' => 'nullable|integer|exists:orientacion_cambio_pnf,id_ocp',
            'psicologo_id' => 'required|exists:user,id_use',
            'fecha_solicitada' => 'required|date_format:Y-m-d|after_or_equal:today',
            'bloque' => 'required|string|max:255',
            'hora_solicitada' => 'nullable|string|max:30',
        ];

        if (! $esSeguimiento) {
            $rules['prg_destino_id'] = 'required|integer|exists:programa,id_prg';
            $rules['motivo_estudiante_ocp'] = 'required|string|max:1000';
        }

        $validated = $request->validate($rules);

        $psicologo = Usuario::find($validated['psicologo_id']);
        if (! $psicologo || ! $psicologo->esPsicologo() || (int) $psicologo->id_use === (int) $user->id_use) {
            return back()->withErrors(['psicologo_id' => 'Selecciona un psicólogo disponible en tu sede.'])->withInput();
        }

        $lapsoActivo = Cita::lapsoActivo();
        [$dentroLapso, $msgLapso] = Cita::fechaDentroDeLapsoActivo($validated['fecha_solicitada'], $lapsoActivo);
        if (! $dentroLapso) {
            return back()->withErrors(['fecha_solicitada' => $msgLapso])->withInput();
        }

        $prgOrigenId = $user->per_id
            ? DB::table('persona_programa')
                ->where('per_id', $user->per_id)
                ->where('status_id', 1)
                ->whereNull('deleted_at')
                ->orderByDesc('id_pep')
                ->value('prg_id')
            : null;

        if (! $esSeguimiento && $prgOrigenId && (int) $prgOrigenId === (int) $validated['prg_destino_id']) {
            return back()->withErrors(['prg_destino_id' => 'El PNF destino debe ser diferente a tu PNF actual.'])->withInput();
        }

        try {
            $ocp = DB::transaction(function () use ($user, $psicologo, $lapsoActivo, $prgOrigenId, $validated, $esSeguimiento) {
                if ($esSeguimiento) {
                    $ocp = OrientacionCambioPnf::where('id_ocp', (int) $validated['ocp_id'])
                        ->where('estudiante_use_id', $user->id_use)
                        ->firstOrFail();

                    $ocp->update([
                        'psicologo_use_id' => $psicologo->id_use,
                        'laa_id' => $ocp->laa_id ?? ($lapsoActivo->id_laa ?? null),
                    ]);
                } else {
                    $ocp = OrientacionCambioPnf::create([
                        'estudiante_use_id' => $user->id_use,
                        'psicologo_use_id' => $psicologo->id_use,
                        'laa_id' => $lapsoActivo->id_laa ?? null,
                        'prg_origen_id' => $prgOrigenId,
                        'prg_destino_id' => $validated['prg_destino_id'],
                        'motivo_estudiante_ocp' => trim($validated['motivo_estudiante_ocp']),
                        'estado_ocp' => 'pendiente',
                        'requiere_exposicion_motivos_ocp' => false,
                        'exposicion_consignada_ocp' => false,
                    ]);
                }

                [$okCita, $msgCita, $cita] = Cita::crear($user, [
                    'psicologo_id' => $psicologo->id_use,
                    'fecha_solicitada' => $validated['fecha_solicitada'],
                    'bloque' => $validated['bloque'],
                    'hora_solicitada' => $validated['hora_solicitada'] ?? null,
                    'motivo' => Str::limit('Cambio PNF: ' . $ocp->motivo_estudiante_ocp, 100),
                    'prioridad' => 'alta',
                    'tipo_cita_cps' => 'cambio_pnf',
                    'ocp_id' => $ocp->id_ocp,
                    'laa_id' => $lapsoActivo->id_laa ?? null,
                    'exige_exposicion_motivos_cps' => (bool) ($ocp->requiere_exposicion_motivos_ocp && ! $ocp->exposicion_consignada_ocp),
                ]);

                if (! $okCita) {
                    throw new \RuntimeException($msgCita);
                }

                return $ocp;
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return redirect()
            ->route('admin.psicologia.maestros.cambio_pnf.show', $ocp->id_ocp)
            ->with('success', 'Solicitud de Cambio de PNF y cita de orientación vocacional registradas correctamente.');
    }

    public function show($id)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(!$user, 403);

        $caso = OrientacionCambioPnf::with([
            'estudiante.persona.sede',
            'estudiante.persona.personaPnf.pnf',
            'psicologo.persona',
            'lapso',
            'programaOrigen',
            'programaDestino',
            'citas.psicologo.persona',
            'informes.psicologo.persona',
        ])->findOrFail($id);

        $esOwner = (int) $caso->estudiante_use_id === (int) $user->id_use;
        abort_unless($esOwner || $this->puedeVerTodos($user), 403);

        $tieneCitaActiva = Cita::tieneCitaActiva($caso->estudiante_use_id);

        return view('admin.psicologia.maestros.cambio_pnf.show', compact('caso', 'tieneCitaActiva'));
    }

    public function updateEvaluacion(Request $request, $id)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(!$user || (! $user->esPsicologo() && ! $user->esSuperAdmin()), 403);

        $caso = OrientacionCambioPnf::findOrFail($id);

        $validated = $request->validate([
            'estado_ocp' => 'required|in:pendiente,en_evaluacion,informe_emitido,completado',
            'recomendacion_final_ocp' => 'nullable|in:favorable,no_favorable,en_seguimiento',
            'exposicion_consignada_ocp' => 'nullable|boolean',
            'observacion_exposicion_ocp' => 'nullable|string|max:2000',
        ]);

        $consignada = $request->boolean('exposicion_consignada_ocp');

        $caso->update([
            'psicologo_use_id' => $caso->psicologo_use_id ?? $user->id_use,
            'estado_ocp' => $validated['estado_ocp'],
            'recomendacion_final_ocp' => $validated['recomendacion_final_ocp'] ?? $caso->recomendacion_final_ocp,
            'exposicion_consignada_ocp' => $consignada,
            'observacion_exposicion_ocp' => $validated['observacion_exposicion_ocp'] ?? $caso->observacion_exposicion_ocp,
        ]);

        if ($consignada) {
            Cita::where('ocp_id', $caso->id_ocp)
                ->whereIn('estado_cita_cps', ['pendiente', 'confirmada'])
                ->update(['exige_exposicion_motivos_cps' => false]);
        }

        return back()->with('success', 'Evaluación vocacional de Cambio de PNF actualizada correctamente.');
    }

    private function construirDatosReporte(Request $request): array
    {
        $query = OrientacionCambioPnf::with([
            'estudiante.persona.sede',
            'psicologo.persona',
            'lapso',
            'programaOrigen',
            'programaDestino',
            'citas',
        ])->where('status_id', 1);

        if ($request->filled('laa_id')) {
            $query->where('laa_id', (int) $request->input('laa_id'));
        }
        if ($request->filled('prg_origen_id')) {
            $query->where('prg_origen_id', (int) $request->input('prg_origen_id'));
        }
        if ($request->filled('prg_destino_id')) {
            $query->where('prg_destino_id', (int) $request->input('prg_destino_id'));
        }
        if ($request->filled('estado_ocp')) {
            $query->where('estado_ocp', $request->input('estado_ocp'));
        }
        if ($request->filled('sed_id')) {
            $sedId = (int) $request->input('sed_id');
            $query->whereHas('estudiante.persona', fn ($q) => $q->where('sed_id', $sedId));
        }

        $casos = $query->latest('created_at')->get();

        $resumen = [
            'total' => $casos->count(),
            'pendientes' => $casos->where('estado_ocp', 'pendiente')->count(),
            'en_evaluacion' => $casos->where('estado_ocp', 'en_evaluacion')->count(),
            'informe_emitido' => $casos->where('estado_ocp', 'informe_emitido')->count(),
            'completados' => $casos->where('estado_ocp', 'completado')->count(),
            'con_exposicion' => $casos->where('requiere_exposicion_motivos_ocp', true)->count(),
            'exposicion_consignada' => $casos->where('exposicion_consignada_ocp', true)->count(),
            'por_destino' => $casos->groupBy(fn ($c) => $c->programaDestino->nombre_prg ?? 'No especificado')
                ->map->count()
                ->sortDesc(),
            'por_transicion' => $casos->groupBy(function ($c) {
                $origen = $c->programaOrigen->nombre_prg ?? 'Sin PNF origen';
                $destino = $c->programaDestino->nombre_prg ?? 'No especificado';
                return "{$origen} -> {$destino}";
            })->map->count()->sortDesc(),
            'por_sede' => $casos->groupBy(fn ($c) => $c->estudiante->persona->sede->nombre_sed ?? 'Sin sede')
                ->map->count()
                ->sortDesc(),
            'por_recomendacion' => $casos->groupBy(fn ($c) => $c->recomendacion_final_ocp ?: 'sin_dictamen')
                ->map->count(),
        ];

        $lapsos = DB::table('lapso_academico')
            ->where('status_id', 1)
            ->whereNull('deleted_at')
            ->orderByDesc('es_actual_laa')
            ->orderByDesc('fecha_inicio_laa')
            ->get();
        $programas = Pnf::where('status_id', 1)->orderBy('nombre_prg')->get();
        $sedes = Sede::where('status_id', 1)->orderBy('nombre_sed')->get();

        return compact('casos', 'resumen', 'lapsos', 'programas', 'sedes');
    }

    public function reporte(Request $request)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(!$user || ! $this->puedeReportes($user), 403);

        $datos = $this->construirDatosReporte($request);

        return view('admin.psicologia.maestros.cambio_pnf.reporte', $datos);
    }

    public function reportePdf(Request $request)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(!$user || ! $this->puedeReportes($user), 403);

        ini_set('memory_limit', '512M');
        $datos = $this->construirDatosReporte($request);
        $filtros = $request->only(['laa_id', 'sed_id', 'prg_origen_id', 'prg_destino_id', 'estado_ocp']);

        $pdf = Pdf::loadView('admin.psicologia.maestros.cambio_pnf.reporte_pdf', array_merge($datos, compact('filtros')))
            ->setPaper('a4', 'landscape');
        \App\Services\FormatoDocumentoService::prepararPdf($pdf, 'psicologia_cambio_pnf');

        return $pdf->stream('Reporte_Cambio_PNF_' . now()->format('Ymd_His') . '.pdf');
    }
}
