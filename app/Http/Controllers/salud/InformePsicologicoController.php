<?php

namespace App\Http\Controllers\salud;

use App\Http\Controllers\Controller;
use App\Mail\InformePsicologicoMail;
use App\Models\Usuario;
use App\Models\salud\Cita;
use App\Models\salud\InformePsicologico;
use App\Models\salud\OrientacionCambioPnf;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class InformePsicologicoController extends Controller
{
    private function esBienestarOAdmin(Usuario $user): bool
    {
        return $user->esSuperAdmin()
            || $user->tieneRol(['Administrador', 'Secretaria de Bienestar']);
    }

    private function construirDatosPdf(InformePsicologico $informe): array
    {
        $pacientePersona = optional($informe->paciente)->persona;
        $psicologoPersona = optional($informe->psicologo)->persona;

        $pnfActual = null;
        if ($pacientePersona && $pacientePersona->id_per) {
            $pnfActual = DB::table('persona_programa as pp')
                ->join('programa as prg', 'prg.id_prg', '=', 'pp.prg_id')
                ->where('pp.per_id', $pacientePersona->id_per)
                ->where('pp.status_id', 1)
                ->whereNull('pp.deleted_at')
                ->orderByDesc('pp.id_pep')
                ->select('prg.*')
                ->first();
        }

        $sedeNombre = optional(optional($pacientePersona)->sede)->nombre_sed ?? 'Sede Principal';

        return compact('informe', 'pacientePersona', 'psicologoPersona', 'pnfActual', 'sedeNombre');
    }

    public function index(Request $request)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(!$user, 403);

        $esPsicologo = $user->esPsicologo();
        $esBienestar = $this->esBienestarOAdmin($user);

        if (! $esPsicologo && $esBienestar && ! $request->boolean('todos')) {
            return redirect()->route('admin.psicologia.maestros.informes.bienestar');
        }

        $query = InformePsicologico::with([
            'paciente.persona.sede',
            'psicologo.persona',
            'lapso',
            'orientacionCambioPnf.programaDestino',
            'cita',
        ])->where('status_id', 1);

        if ($esPsicologo && ! $user->esSuperAdmin()) {
            $query->where('psicologo_use_id', $user->id_use);
        } elseif (! $esPsicologo && ! $esBienestar) {
            $query->where('paciente_use_id', $user->id_use);
        }

        if ($request->filled('estado_ips')) {
            $query->where('estado_ips', $request->input('estado_ips'));
        }

        if ($request->filled('tipo_informe_ips')) {
            $query->where('tipo_informe_ips', $request->input('tipo_informe_ips'));
        }

        $informes = $query->latest('created_at')->paginate(12)->withQueryString();

        $citasPaciente = collect();
        $psicologosDisponibles = collect();
        if (! $esPsicologo && ! $esBienestar) {
            $citasPaciente = Cita::with('psicologo.persona')
                ->where('paciente_use_id', $user->id_use)
                ->whereIn('estado_cita_cps', ['realizada', 'confirmada'])
                ->latest('fecha_cps')
                ->get();
            $psicologosDisponibles = $user->obtenerPsicologosDisponibles();
        }

        return view('admin.psicologia.maestros.informes.index', compact(
            'informes',
            'esPsicologo',
            'esBienestar',
            'citasPaciente',
            'psicologosDisponibles'
        ));
    }

    public function bienestar(Request $request)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(!$user || (! $this->esBienestarOAdmin($user) && ! $user->esPsicologo()), 403);

        $query = InformePsicologico::with([
            'paciente.persona.sede',
            'psicologo.persona',
            'lapso',
            'orientacionCambioPnf.programaDestino',
        ])
            ->where('status_id', 1)
            ->where('estado_ips', 'emitido')
            ->where('enviado_bienestar_ips', true);

        if ($request->filled('tipo_informe_ips')) {
            $query->where('tipo_informe_ips', $request->input('tipo_informe_ips'));
        }

        if ($request->filled('buscar')) {
            $term = mb_strtolower(trim((string) $request->input('buscar')), 'UTF-8');
            $query->whereHas('paciente.persona', function ($q) use ($term) {
                $q->whereRaw("LOWER(COALESCE(nombres_per, '')) LIKE ?", ["%{$term}%"])
                    ->orWhereRaw("LOWER(COALESCE(apellidos_per, '')) LIKE ?", ["%{$term}%"])
                    ->orWhereRaw("LOWER(COALESCE(cedula_per, '')) LIKE ?", ["{$term}%"]);
            });
        }

        $informes = $query->latest('created_at')->paginate(12)->withQueryString();

        $pacientes = Usuario::with('persona')
            ->whereHas('roles', fn ($q) => $q->where('slug_rol', 'paciente'))
            ->where('status_id', 1)
            ->orderByDesc('id_use')
            ->take(100)
            ->get();

        $psicologos = Usuario::with('persona')
            ->whereHas('roles', fn ($q) => $q->where('slug_rol', 'psicologo'))
            ->where('status_id', 1)
            ->get();

        return view('admin.psicologia.maestros.informes.bienestar', compact('informes', 'pacientes', 'psicologos'));
    }

    public function solicitar(Request $request)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(!$user, 403);

        $esBienestar = $this->esBienestarOAdmin($user);
        $lapsoActivo = Cita::lapsoActivo();

        if ($esBienestar && $request->filled('paciente_use_id')) {
            $validated = $request->validate([
                'paciente_use_id' => 'required|integer|exists:user,id_use',
                'psicologo_use_id' => 'required|integer|exists:user,id_use',
                'tipo_informe_ips' => 'required|in:resumen_atencion,cambio_pnf,institucional',
                'motivo_referencia_ips' => 'required|string|max:1000',
            ]);

            $pacienteId = (int) $validated['paciente_use_id'];
            $psicologoId = (int) $validated['psicologo_use_id'];
            $cpsId = null;
            $ocpId = null;
            $solicitadoPor = 'universidad';
            $tipo = $validated['tipo_informe_ips'];
        } else {
            $validated = $request->validate([
                'cps_id' => 'nullable|integer|exists:cita_psicologica,id_cps',
                'psicologo_use_id' => 'nullable|integer|exists:user,id_use',
                'tipo_informe_ips' => 'nullable|in:resumen_atencion,cambio_pnf',
                'motivo_referencia_ips' => 'required|string|max:1000',
            ]);

            $pacienteId = (int) $user->id_use;
            $cpsId = $validated['cps_id'] ?? null;
            $psicologoId = $validated['psicologo_use_id'] ?? null;
            $ocpId = null;

            if ($cpsId) {
                $cita = Cita::where('id_cps', $cpsId)->where('paciente_use_id', $pacienteId)->firstOrFail();
                $psicologoId = $cita->psicologo_use_id;
                $ocpId = $cita->ocp_id;
            } elseif (! $psicologoId) {
                $ultimaCita = Cita::where('paciente_use_id', $pacienteId)->latest('created_at')->first();
                $psicologoId = $ultimaCita?->psicologo_use_id;
            }

            if (! $psicologoId) {
                return back()->with('error', 'Debes seleccionar una cita o un psicólogo para solicitar el informe.');
            }

            $solicitadoPor = 'paciente';
            $tipo = $validated['tipo_informe_ips'] ?? ($ocpId ? 'cambio_pnf' : 'resumen_atencion');
        }

        $informe = InformePsicologico::create([
            'codigo_ips' => InformePsicologico::generarCodigo(),
            'paciente_use_id' => $pacienteId,
            'psicologo_use_id' => $psicologoId,
            'cps_id' => $cpsId,
            'ocp_id' => $ocpId,
            'laa_id' => $lapsoActivo->id_laa ?? null,
            'tipo_informe_ips' => $tipo,
            'solicitado_por_ips' => $solicitadoPor,
            'motivo_referencia_ips' => trim($validated['motivo_referencia_ips']),
            'resumen_emitible_ips' => 'Solicitud recibida; pendiente de redacción por el psicólogo tratante.',
            'estado_ips' => 'solicitado',
            'enviado_bienestar_ips' => false,
        ]);

        try {
            DB::table('notifications')->insert([
                'id' => Str::uuid()->toString(),
                'type' => 'solicitud_informe_psicologico',
                'notifiable_type' => Usuario::class,
                'notifiable_id' => $psicologoId,
                'data' => json_encode([
                    'type_id' => 'solicitud_informe',
                    'body' => "Nueva solicitud de informe psicológico ({$informe->codigo_ips}).",
                    'url' => route('admin.psicologia.maestros.informes.show', $informe->id_ips),
                ]),
                'read_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            \App\Models\salud\Notification::olvidarCacheUsuario($psicologoId);
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', "Solicitud de informe {$informe->codigo_ips} enviada correctamente.");
    }

    public function create(Request $request)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(!$user || (! $user->esPsicologo() && ! $user->esSuperAdmin()), 403);

        $pacienteId = $request->query('paciente_use_id');
        $cpsId = $request->query('cps_id');
        $ocpId = $request->query('ocp_id');
        $tipoDefault = $request->query('tipo_informe_ips', $ocpId ? 'cambio_pnf' : 'resumen_atencion');

        $referenciaPrefill = $cpsId ? InformePsicologico::extraerReferenciaSeguraCita((int) $cpsId) : ['motivo_consulta' => '', 'resumen_sesion' => ''];

        if (! $cpsId && $ocpId) {
            $ultimaCitaOcp = Cita::where('ocp_id', (int) $ocpId)
                ->whereIn('estado_cita_cps', ['realizada', 'confirmada'])
                ->latest('fecha_cps')
                ->first();
            if ($ultimaCitaOcp) {
                $cpsId = $ultimaCitaOcp->id_cps;
                $referenciaPrefill = InformePsicologico::extraerReferenciaSeguraCita((int) $cpsId);
            }
        }

        $pacientesIds = Cita::where('psicologo_use_id', $user->id_use)
            ->pluck('paciente_use_id')
            ->unique()
            ->filter()
            ->all();

        $pacientes = Usuario::with('persona')
            ->when(! empty($pacientesIds), fn ($q) => $q->whereIn('id_use', $pacientesIds))
            ->whereHas('roles', fn ($q) => $q->where('slug_rol', 'paciente'))
            ->get();

        $citas = Cita::with('paciente.persona')
            ->where('psicologo_use_id', $user->id_use)
            ->whereIn('estado_cita_cps', ['realizada', 'confirmada'])
            ->when($pacienteId, fn ($q) => $q->where('paciente_use_id', (int) $pacienteId))
            ->latest('fecha_cps')
            ->take(60)
            ->get();

        $ocp = $ocpId ? OrientacionCambioPnf::with(['programaOrigen', 'programaDestino'])->find((int) $ocpId) : null;
        $lapsoActivo = Cita::lapsoActivo();

        return view('admin.psicologia.maestros.informes.create', compact(
            'pacientes',
            'citas',
            'pacienteId',
            'cpsId',
            'ocpId',
            'ocp',
            'tipoDefault',
            'referenciaPrefill',
            'lapsoActivo'
        ));
    }

    public function referenciaCita($cpsId)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(!$user || (! $user->esPsicologo() && ! $user->esSuperAdmin()), 403);

        $cita = Cita::findOrFail((int) $cpsId);
        if ($user->esPsicologo() && ! $user->esSuperAdmin() && (int) $cita->psicologo_use_id !== (int) $user->id_use) {
            abort(403);
        }

        return response()->json(InformePsicologico::extraerReferenciaSeguraCita((int) $cpsId));
    }

    public function store(Request $request)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(!$user || (! $user->esPsicologo() && ! $user->esSuperAdmin()), 403);

        $validated = $request->validate([
            'paciente_use_id' => 'required|integer|exists:user,id_use',
            'cps_id' => 'nullable|integer|exists:cita_psicologica,id_cps',
            'ocp_id' => 'nullable|integer|exists:orientacion_cambio_pnf,id_ocp',
            'tipo_informe_ips' => 'required|in:resumen_atencion,cambio_pnf,institucional',
            'solicitado_por_ips' => 'required|in:paciente,universidad,cambio_pnf',
            'motivo_referencia_ips' => 'nullable|string|max:2000',
            'resumen_emitible_ips' => 'required|string|max:5000',
            'recomendaciones_ips' => 'nullable|string|max:3000',
            'enviado_bienestar_ips' => 'nullable|boolean',
        ]);

        $lapsoActivo = Cita::lapsoActivo();

        $informe = InformePsicologico::create([
            'codigo_ips' => InformePsicologico::generarCodigo(),
            'paciente_use_id' => $validated['paciente_use_id'],
            'psicologo_use_id' => $user->id_use,
            'cps_id' => $validated['cps_id'] ?? null,
            'ocp_id' => $validated['ocp_id'] ?? null,
            'laa_id' => $lapsoActivo->id_laa ?? null,
            'tipo_informe_ips' => $validated['tipo_informe_ips'],
            'solicitado_por_ips' => $validated['solicitado_por_ips'],
            'motivo_referencia_ips' => $validated['motivo_referencia_ips'] ?? null,
            'resumen_emitible_ips' => trim($validated['resumen_emitible_ips']),
            'recomendaciones_ips' => $validated['recomendaciones_ips'] ?? null,
            'estado_ips' => 'emitido',
            'enviado_bienestar_ips' => $request->has('enviado_bienestar_ips') ? $request->boolean('enviado_bienestar_ips') : true,
        ]);

        if (! empty($informe->ocp_id)) {
            OrientacionCambioPnf::where('id_ocp', $informe->ocp_id)
                ->whereIn('estado_ocp', ['pendiente', 'en_evaluacion'])
                ->update(['estado_ocp' => 'informe_emitido']);
        }

        return redirect()
            ->route('admin.psicologia.maestros.informes.show', $informe->id_ips)
            ->with('success', "Informe {$informe->codigo_ips} emitido correctamente.");
    }

    public function show($id)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(!$user, 403);

        $informe = InformePsicologico::with([
            'paciente.persona.sede',
            'psicologo.persona',
            'lapso',
            'orientacionCambioPnf.programaOrigen',
            'orientacionCambioPnf.programaDestino',
            'cita',
        ])->findOrFail((int) $id);

        $esPsicologoDueno = $user->esPsicologo() && (int) $informe->psicologo_use_id === (int) $user->id_use;
        $esBienestar = $this->esBienestarOAdmin($user) && $informe->estado_ips === 'emitido' && $informe->enviado_bienestar_ips;
        $esPaciente = (int) $informe->paciente_use_id === (int) $user->id_use;

        abort_unless($esPsicologoDueno || $user->esSuperAdmin() || $esBienestar || $esPaciente, 403);

        $datos = $this->construirDatosPdf($informe);
        $correoCoordinacionPnf = optional($datos['pnfActual'])->correo_coordinacion_prg
            ?? optional(optional($informe->orientacionCambioPnf)->programaDestino)->correo_coordinacion_prg
            ?? '';

        $correoBienestarDefault = config('mail.bienestar_address') ?: (env('BIENESTAR_EMAIL') ?: config('mail.from.address'));
        $referenciaSegura = ($esPsicologoDueno || $user->esSuperAdmin()) && $informe->cps_id
            ? InformePsicologico::extraerReferenciaSeguraCita((int) $informe->cps_id)
            : null;

        return view('admin.psicologia.maestros.informes.show', array_merge($datos, compact(
            'esPsicologoDueno',
            'esBienestar',
            'esPaciente',
            'correoCoordinacionPnf',
            'correoBienestarDefault',
            'referenciaSegura'
        )));
    }

    public function update(Request $request, $id)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(!$user || ! $user->esPsicologo(), 403);

        $informe = InformePsicologico::findOrFail((int) $id);
        abort_unless((int) $informe->psicologo_use_id === (int) $user->id_use, 403);

        $validated = $request->validate([
            'motivo_referencia_ips' => 'nullable|string|max:2000',
            'resumen_emitible_ips' => 'required|string|max:5000',
            'recomendaciones_ips' => 'nullable|string|max:3000',
            'enviado_bienestar_ips' => 'nullable|boolean',
        ]);

        $informe->update([
            'motivo_referencia_ips' => $validated['motivo_referencia_ips'] ?? $informe->motivo_referencia_ips,
            'resumen_emitible_ips' => trim($validated['resumen_emitible_ips']),
            'recomendaciones_ips' => $validated['recomendaciones_ips'] ?? null,
            'estado_ips' => 'emitido',
            'enviado_bienestar_ips' => $request->has('enviado_bienestar_ips') ? $request->boolean('enviado_bienestar_ips') : true,
        ]);

        if (! empty($informe->ocp_id)) {
            OrientacionCambioPnf::where('id_ocp', $informe->ocp_id)
                ->whereIn('estado_ocp', ['pendiente', 'en_evaluacion'])
                ->update(['estado_ocp' => 'informe_emitido']);
        }

        return back()->with('success', 'Informe psicológico emitido y actualizado correctamente.');
    }

    public function pdf($id)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(!$user, 403);

        $informe = InformePsicologico::with([
            'paciente.persona.sede',
            'psicologo.persona',
            'lapso',
            'orientacionCambioPnf.programaOrigen',
            'orientacionCambioPnf.programaDestino',
        ])->findOrFail((int) $id);

        $esPsicologoDueno = $user->esPsicologo() && (int) $informe->psicologo_use_id === (int) $user->id_use;
        $esBienestar = $this->esBienestarOAdmin($user) && $informe->estado_ips === 'emitido' && $informe->enviado_bienestar_ips;
        $esPaciente = (int) $informe->paciente_use_id === (int) $user->id_use && $informe->estado_ips === 'emitido';

        abort_unless($esPsicologoDueno || $user->esSuperAdmin() || $esBienestar || $esPaciente, 403);
        abort_if($informe->estado_ips !== 'emitido', 400, 'El informe aún no ha sido emitido.');

        ini_set('memory_limit', '512M');
        $datos = $this->construirDatosPdf($informe);

        $pdf = Pdf::loadView('admin.psicologia.maestros.informes.pdf', $datos)
            ->setPaper('a4', 'portrait');
        \App\Services\FormatoDocumentoService::prepararPdf($pdf, 'psicologia_informe');

        return $pdf->stream("Informe_Psicologico_{$informe->codigo_ips}.pdf");
    }

    public function enviarCorreo(Request $request, $id)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(!$user || (! $user->esPsicologo() && ! $user->esSuperAdmin()), 403);

        $informe = InformePsicologico::with([
            'paciente.persona.sede',
            'psicologo.persona',
            'lapso',
            'orientacionCambioPnf.programaOrigen',
            'orientacionCambioPnf.programaDestino',
        ])->findOrFail((int) $id);

        abort_unless($user->esSuperAdmin() || (int) $informe->psicologo_use_id === (int) $user->id_use, 403);
        abort_if($informe->estado_ips !== 'emitido', 400, 'Primero debes emitir el informe antes de enviarlo por correo.');

        $validated = $request->validate([
            'correo_destino' => 'required|email|max:255',
        ]);

        ini_set('memory_limit', '512M');
        $datos = $this->construirDatosPdf($informe);
        $pdf = Pdf::loadView('admin.psicologia.maestros.informes.pdf', $datos)
            ->setPaper('a4', 'portrait');
        \App\Services\FormatoDocumentoService::prepararPdf($pdf, 'psicologia_informe');
        $pdfContent = $pdf->output();

        $correo = trim($validated['correo_destino']);

        try {
            Mail::to($correo)->send(new InformePsicologicoMail($informe, $pdfContent));
            $informe->update([
                'correo_destino_ips' => $correo,
                'enviado_correo_en_ips' => now(),
                'enviado_bienestar_ips' => true,
            ]);
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'No se pudo enviar el correo: ' . \App\Support\Seguridad\MensajeError::de($e));
        }

        return back()->with('success', "Informe {$informe->codigo_ips} enviado por correo electrónico a {$correo}.");
    }
}
