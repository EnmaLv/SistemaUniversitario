<?php

namespace App\Http\Controllers\salud;

use App\Http\Controllers\Controller;
use App\Models\Pnf;
use App\Models\Sede;
use App\Models\Usuario;
use App\Models\salud\Cita;
use App\Models\salud\Notification;
use App\Models\salud\Publicacion;
use App\Support\Cuentas\Cedula;
use App\Support\Sedes\SedeActiva;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class TallerPsicologiaController extends Controller
{
    private function puedeGestionar(Usuario $user): bool
    {
        return $user->esPsicologo()
            || $user->esSuperAdmin()
            || $user->tieneRol(['Administrador', 'Secretaria de Bienestar']);
    }

    private function modIdPsicologia(): ?int
    {
        $id = DB::table('modulo')
            ->whereRaw('LOWER(key_mod) = ?', ['psicologia'])
            ->whereNull('deleted_at')
            ->value('id_mod');

        return $id ? (int) $id : null;
    }

    private function tiposTallerPsicologia(?int $modId)
    {
        if (! Schema::hasTable('tipo_actividad_bienestar') || ! $modId) {
            return collect();
        }

        return DB::table('tipo_actividad_bienestar')
            ->where('mod_id', $modId)
            ->where('status_id', 1)
            ->whereNull('deleted_at')
            ->orderBy('id_tab')
            ->get();
    }

    private function obtenerSnapshotPersona(int $perId): array
    {
        $persona = DB::table('persona')
            ->where('id_per', $perId)
            ->first(['id_per', 'semestre_per', 'sed_id', 'nombres_per', 'apellidos_per', 'cedula_per']);

        $prgId = DB::table('persona_programa')
            ->where('per_id', $perId)
            ->where('status_id', 1)
            ->whereNull('deleted_at')
            ->orderByDesc('id_pep')
            ->value('prg_id');

        return [
            'persona' => $persona,
            'prg_id' => $prgId ? (int) $prgId : null,
            'semestre_aab' => $persona && ! empty($persona->semestre_per) ? (string) $persona->semestre_per : null,
        ];
    }

    private function obtenerTallerConBloque(int $acbId, ?int $modId = null): ?object
    {
        $query = DB::table('actividad_bienestar as acb')
            ->leftJoin('tipo_actividad_bienestar as tab', 'tab.id_tab', '=', 'acb.tab_id')
            ->leftJoin('lapso_academico as laa', 'laa.id_laa', '=', 'acb.laa_id')
            ->leftJoin('sede as sed', 'sed.id_sed', '=', 'acb.sed_id')
            ->leftJoin('programa as prg', 'prg.id_prg', '=', 'acb.prg_id')
            ->leftJoin('user as u', 'u.id_use', '=', 'acb.use_id')
            ->leftJoin('persona as per', 'per.id_per', '=', 'u.per_id')
            ->where('acb.id_acb', $acbId)
            ->whereNull('acb.deleted_at')
            ->select(
                'acb.*',
                'tab.nombre_tab',
                'laa.codigo_laa',
                'sed.nombre_sed',
                'prg.nombre_prg',
                'per.nombres_per as psi_nombres',
                'per.apellidos_per as psi_apellidos'
            );

        if ($modId) {
            $query->where('acb.mod_id', $modId);
        }

        $taller = $query->first();
        if (! $taller) {
            return null;
        }

        $taller->bloque = DB::table('bloque_actividad_bienestar')
            ->where('acb_id', $taller->id_acb)
            ->whereNull('deleted_at')
            ->orderBy('id_bab')
            ->first();

        $taller->publicacion = DB::table('publicaciones')
            ->where('acb_id', $taller->id_acb)
            ->where('estatus', 1)
            ->first();

        return $taller;
    }

    private function sincronizarPublicacionTaller(Usuario $user, int $acbId, array $data, bool $crearPublicacion): void
    {
        $publicacionExistente = DB::table('publicaciones')->where('acb_id', $acbId)->where('estatus', 1)->first();

        if (! $crearPublicacion || ($data['alcance_acb'] ?? 'interno') === 'interno') {
            if ($publicacionExistente) {
                DB::table('publicaciones')->where('id', $publicacionExistente->id)->update(['estatus' => 0, 'updated_at' => now()]);
            }
            return;
        }

        $titulo = $data['nombre_acb'];
        $contenidoParts = array_filter([
            $data['descripcion_acb'] ?? null,
            'Fecha: ' . Carbon::parse($data['fecha_inicio_acb'])->format('d/m/Y') . ' · Horario: ' . Carbon::parse($data['hora_inicio_bab'])->format('g:i A') . ' - ' . Carbon::parse($data['hora_fin_bab'])->format('g:i A'),
            ! empty($data['lugar_acb']) ? 'Lugar: ' . $data['lugar_acb'] : null,
        ]);
        $contenido = implode("\n", $contenidoParts);

        $payload = [
            'titulo' => $titulo,
            'contenido' => $contenido,
            'alcance' => $data['alcance_acb'] === 'programa_seccion' ? 'programa_seccion' : 'todos',
            'prg_id' => $data['alcance_acb'] === 'programa_seccion' ? ($data['prg_id'] ?? null) : null,
            'seccion_pub' => $data['alcance_acb'] === 'programa_seccion' ? ($data['seccion_acb'] ?? null) : null,
            'publicar_homepage' => ! empty($data['publicar_homepage_acb']),
            'acb_id' => $acbId,
            'updated_at' => now(),
        ];

        if ($publicacionExistente) {
            DB::table('publicaciones')->where('id', $publicacionExistente->id)->update($payload);
            return;
        }

        Publicacion::create(array_merge($payload, [
            'psicologo_id' => $user->id_use,
            'tipo' => 'texto',
            'estatus' => 1,
        ]));

        $destinatarioIds = [];
        if ($payload['alcance'] === 'programa_seccion' && ! empty($payload['prg_id'])) {
            $destinatarioIds = DB::table('user as u')
                ->join('persona_programa as pp', 'pp.per_id', '=', 'u.per_id')
                ->where('pp.prg_id', $payload['prg_id'])
                ->where('pp.status_id', 1)
                ->whereNull('pp.deleted_at')
                ->where('u.status_id', 1)
                ->whereNull('u.deleted_at')
                ->distinct()
                ->pluck('u.id_use')
                ->all();
        } else {
            $destinatarioIds = Usuario::whereHas('roles', fn ($q) => $q->where('slug_rol', 'paciente'))
                ->where('status_id', 1)
                ->pluck('id_use')
                ->all();
        }

        $notificaciones = [];
        foreach (array_unique($destinatarioIds) as $destId) {
            $notificaciones[] = [
                'id' => Str::uuid()->toString(),
                'type' => 'App\\Notifications\\NuevoAvisoNotification',
                'notifiable_type' => Usuario::class,
                'notifiable_id' => $destId,
                'data' => json_encode([
                    'type_id' => 'nuevo_taller_psicologia',
                    'body' => "Nuevo taller de Psicología disponible: {$titulo}.",
                    'url' => route('admin.psicologia.maestros.publicaciones.mural'),
                ]),
                'read_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if (! empty($notificaciones)) {
            foreach (array_chunk($notificaciones, 200) as $lote) {
                Notification::insert($lote);
            }
        }
    }

    public function index(Request $request)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(! $user, 403);

        $modId = $this->modIdPsicologia();
        $esGestor = $this->puedeGestionar($user);
        $lapsoActivo = Cita::lapsoActivo();

        $talleres = collect();
        $tipos = collect();

        if ($modId && Schema::hasTable('actividad_bienestar')) {
            $query = DB::table('actividad_bienestar as acb')
                ->leftJoin('tipo_actividad_bienestar as tab', 'tab.id_tab', '=', 'acb.tab_id')
                ->leftJoin('lapso_academico as laa', 'laa.id_laa', '=', 'acb.laa_id')
                ->leftJoin('sede as sed', 'sed.id_sed', '=', 'acb.sed_id')
                ->leftJoin('programa as prg', 'prg.id_prg', '=', 'acb.prg_id')
                ->where('acb.mod_id', $modId)
                ->where('acb.status_id', 1)
                ->whereNull('acb.deleted_at')
                ->select(
                    'acb.*',
                    'tab.nombre_tab',
                    'laa.codigo_laa',
                    'sed.nombre_sed',
                    'prg.nombre_prg'
                );

            if (! $esGestor) {
                $prgIds = $user->per_id
                    ? DB::table('persona_programa')
                        ->where('per_id', $user->per_id)
                        ->where('status_id', 1)
                        ->whereNull('deleted_at')
                        ->pluck('prg_id')
                        ->all()
                    : [];

                $query->where(function ($q) use ($prgIds) {
                    $q->where('acb.alcance_acb', 'todos');
                    if (! empty($prgIds)) {
                        $q->orWhere(function ($sub) use ($prgIds) {
                            $sub->where('acb.alcance_acb', 'programa_seccion')
                                ->whereIn('acb.prg_id', $prgIds);
                        });
                    }
                });
            }

            if ($request->filled('tab_id')) {
                $query->where('acb.tab_id', (int) $request->input('tab_id'));
            }
            if ($request->filled('alcance_acb')) {
                $query->where('acb.alcance_acb', $request->input('alcance_acb'));
            }
            if ($request->filled('laa_id')) {
                $query->where('acb.laa_id', (int) $request->input('laa_id'));
            }
            if ($request->filled('buscar')) {
                $term = '%' . mb_strtolower(trim((string) $request->input('buscar')), 'UTF-8') . '%';
                $query->whereRaw('LOWER(acb.nombre_acb) LIKE ?', [$term]);
            }

            $talleres = $query->orderByDesc('acb.fecha_inicio_acb')->paginate(12)->withQueryString();

            $acbIds = $talleres->pluck('id_acb')->all();
            $bloques = ! empty($acbIds)
                ? DB::table('bloque_actividad_bienestar')->whereIn('acb_id', $acbIds)->whereNull('deleted_at')->get()->keyBy('acb_id')
                : collect();

            $babIds = $bloques->pluck('id_bab')->all();
            $conteoInscritos = ! empty($babIds)
                ? DB::table('inscripcion_actividad_bienestar')
                    ->whereIn('bab_id', $babIds)
                    ->where('estado_iab', 'inscrito')
                    ->whereNull('deleted_at')
                    ->select('bab_id', DB::raw('COUNT(*) as total'))
                    ->groupBy('bab_id')
                    ->pluck('total', 'bab_id')
                : collect();

            $misPreinscritos = ($user->per_id && ! empty($babIds))
                ? DB::table('inscripcion_actividad_bienestar')
                    ->whereIn('bab_id', $babIds)
                    ->where('per_id', $user->per_id)
                    ->where('estado_iab', 'inscrito')
                    ->whereNull('deleted_at')
                    ->pluck('bab_id')
                    ->all()
                : [];

            $talleres->getCollection()->transform(function ($t) use ($bloques, $conteoInscritos, $misPreinscritos) {
                $t->bloque = $bloques->get($t->id_acb);
                $t->total_preregistrados = $t->bloque ? (int) ($conteoInscritos->get($t->bloque->id_bab) ?? 0) : 0;
                $t->ya_preregistrado = $t->bloque && in_array($t->bloque->id_bab, $misPreinscritos);
                return $t;
            });

            $tipos = $this->tiposTallerPsicologia($modId);
        }

        $lapsos = DB::table('lapso_academico')
            ->where('status_id', 1)
            ->whereNull('deleted_at')
            ->orderByDesc('es_actual_laa')
            ->orderByDesc('fecha_inicio_laa')
            ->get();

        return view('admin.psicologia.maestros.talleres.index', compact(
            'talleres',
            'tipos',
            'lapsos',
            'lapsoActivo',
            'esGestor'
        ));
    }

    public function create()
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(! $user || ! $this->puedeGestionar($user), 403);

        $modId = $this->modIdPsicologia();
        $tipos = $this->tiposTallerPsicologia($modId);
        $programas = Pnf::where('status_id', 1)->orderBy('nombre_prg')->get();
        $sedes = Sede::where('status_id', 1)->orderBy('nombre_sed')->get();
        $lapsoActivo = Cita::lapsoActivo();
        $sedeActivaId = SedeActiva::idParaCrear() ?? optional($user->persona)->sed_id;

        return view('admin.psicologia.maestros.talleres.create', compact(
            'tipos',
            'programas',
            'sedes',
            'lapsoActivo',
            'sedeActivaId'
        ));
    }

    public function store(Request $request)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(! $user || ! $this->puedeGestionar($user), 403);

        $modId = $this->modIdPsicologia();
        if (! $modId) {
            return back()->with('error', 'No se encontró el módulo Psicología configurado.');
        }

        $validated = $request->validate([
            'tab_id' => 'nullable|integer|exists:tipo_actividad_bienestar,id_tab',
            'nombre_acb' => 'required|string|max:255',
            'descripcion_acb' => 'nullable|string|max:3000',
            'lugar_acb' => 'required|string|max:255',
            'sed_id' => 'required|integer|exists:sede,id_sed',
            'tipo_acb' => 'required|in:esporadica,recurrente',
            'fecha_inicio_acb' => 'required|date',
            'fecha_fin_acb' => 'nullable|date|after_or_equal:fecha_inicio_acb',
            'hora_inicio_bab' => 'required|date_format:H:i',
            'hora_fin_bab' => 'required|date_format:H:i|after:hora_inicio_bab',
            'cupo_maximo_bab' => 'nullable|integer|min:1|max:5000',
            'alcance_acb' => 'required|in:todos,programa_seccion,interno',
            'prg_id' => 'nullable|required_if:alcance_acb,programa_seccion|integer|exists:programa,id_prg',
            'seccion_acb' => 'nullable|string|max:50',
            'publicar_homepage_acb' => 'nullable|boolean',
            'con_inscripcion_acb' => 'nullable|boolean',
            'crear_publicacion' => 'nullable|boolean',
        ]);

        $lapsoActivo = Cita::lapsoActivo();
        $fechaFin = $validated['fecha_fin_acb'] ?: $validated['fecha_inicio_acb'];
        $alcance = $validated['alcance_acb'];
        $publicarHomepage = $alcance !== 'interno' && $request->boolean('publicar_homepage_acb');
        $conInscripcion = $alcance === 'interno' ? $request->boolean('con_inscripcion_acb', false) : $request->boolean('con_inscripcion_acb', true);

        $diasMap = [0 => 'domingo', 1 => 'lunes', 2 => 'martes', 3 => 'miercoles', 4 => 'jueves', 5 => 'viernes', 6 => 'sabado'];
        $diaSemana = $diasMap[Carbon::parse($validated['fecha_inicio_acb'])->dayOfWeek] ?? 'lunes';

        $acbId = DB::transaction(function () use ($user, $modId, $validated, $lapsoActivo, $fechaFin, $alcance, $publicarHomepage, $conInscripcion, $diaSemana, $request) {
            $acbId = DB::table('actividad_bienestar')->insertGetId([
                'mod_id' => $modId,
                'tab_id' => $validated['tab_id'] ?? null,
                'laa_id' => $lapsoActivo->id_laa ?? null,
                'sed_id' => (int) $validated['sed_id'],
                'use_id' => $user->id_use,
                'nombre_acb' => trim($validated['nombre_acb']),
                'descripcion_acb' => $validated['descripcion_acb'] ?? null,
                'lugar_acb' => trim($validated['lugar_acb']),
                'tipo_acb' => $validated['tipo_acb'],
                'fecha_inicio_acb' => $validated['fecha_inicio_acb'],
                'fecha_fin_acb' => $fechaFin,
                'dias_semana_acb' => $validated['tipo_acb'] === 'recurrente' ? $diaSemana : null,
                'con_inscripcion_acb' => $conInscripcion,
                'publicar_homepage_acb' => $publicarHomepage,
                'alcance_acb' => $alcance,
                'prg_id' => $alcance === 'programa_seccion' ? (int) $validated['prg_id'] : null,
                'seccion_acb' => $alcance === 'programa_seccion' ? (trim((string) ($validated['seccion_acb'] ?? '')) ?: null) : null,
                'status_id' => 1,
                'created_id' => $user->id_use,
                'updated_id' => $user->id_use,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_acb');

            DB::table('bloque_actividad_bienestar')->insertGetId([
                'acb_id' => $acbId,
                'dia_semana_bab' => $diaSemana,
                'fecha_especifica_bab' => $validated['tipo_acb'] === 'esporadica' ? $validated['fecha_inicio_acb'] : null,
                'hora_inicio_bab' => $validated['hora_inicio_bab'],
                'hora_fin_bab' => $validated['hora_fin_bab'],
                'cupo_maximo_bab' => $validated['cupo_maximo_bab'] ?? null,
                'estado_bab' => 'activo',
                'use_id' => $user->id_use,
                'status_id' => 1,
                'created_id' => $user->id_use,
                'updated_id' => $user->id_use,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_bab');

            $debePublicar = $alcance !== 'interno' && ($request->has('crear_publicacion') ? $request->boolean('crear_publicacion') : true);
            $this->sincronizarPublicacionTaller($user, $acbId, array_merge($validated, [
                'publicar_homepage_acb' => $publicarHomepage,
            ]), $debePublicar);

            return $acbId;
        });

        return redirect()->route('admin.psicologia.maestros.talleres.show', $acbId)
            ->with('success', 'Taller / actividad de psicología registrado correctamente.');
    }

    public function show($id)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(! $user, 403);

        $modId = $this->modIdPsicologia();
        $taller = $this->obtenerTallerConBloque((int) $id, $modId);
        abort_if(! $taller, 404);

        $esGestor = $this->puedeGestionar($user);
        $yaPreregistrado = false;
        $preinscritos = collect();
        $preinscripcionesExternas = collect();
        $asistencias = collect();

        if ($taller->bloque) {
            if ($user->per_id) {
                $yaPreregistrado = DB::table('inscripcion_actividad_bienestar')
                    ->where('bab_id', $taller->bloque->id_bab)
                    ->where('per_id', $user->per_id)
                    ->where('estado_iab', 'inscrito')
                    ->whereNull('deleted_at')
                    ->exists();
            }

            if ($esGestor) {
                $preinscritos = DB::table('inscripcion_actividad_bienestar as iab')
                    ->join('persona as per', 'per.id_per', '=', 'iab.per_id')
                    ->leftJoin('persona_programa as pp', function ($join) {
                        $join->on('pp.per_id', '=', 'per.id_per')->where('pp.status_id', 1)->whereNull('pp.deleted_at');
                    })
                    ->leftJoin('programa as prg', 'prg.id_prg', '=', 'pp.prg_id')
                    ->where('iab.bab_id', $taller->bloque->id_bab)
                    ->where('iab.estado_iab', 'inscrito')
                    ->whereNull('iab.deleted_at')
                    ->select('iab.*', 'per.nombres_per', 'per.segundo_nombre_per', 'per.apellidos_per', 'per.segundo_apellido_per', 'per.cedula_per', 'per.semestre_per', 'prg.nombre_prg')
                    ->orderBy('per.apellidos_per')
                    ->get();

                if (Schema::hasTable('preinscripcion_externa_actividad')) {
                    $preinscripcionesExternas = \App\Models\Bienestar\PreinscripcionExternaActividad::query()
                        ->todasLasSedes()
                        ->where('acb_id', $taller->id_acb)
                        ->orderByRaw("CASE estado_pea WHEN 'pendiente' THEN 0 WHEN 'confirmada' THEN 1 ELSE 2 END")
                        ->orderByDesc('id_pea')
                        ->get();
                }

                $asistencias = DB::table('asistencia_actividad_bienestar as aab')
                    ->join('sesion_actividad_bienestar as sab', 'sab.id_sab', '=', 'aab.sab_id')
                    ->join('persona as per', 'per.id_per', '=', 'aab.per_id')
                    ->leftJoin('programa as prg', 'prg.id_prg', '=', 'aab.prg_id')
                    ->where('sab.bab_id', $taller->bloque->id_bab)
                    ->whereNull('aab.deleted_at')
                    ->select('aab.*', 'sab.fecha_sab', 'per.nombres_per', 'per.segundo_nombre_per', 'per.apellidos_per', 'per.segundo_apellido_per', 'per.cedula_per', 'prg.nombre_prg')
                    ->orderByDesc('sab.fecha_sab')
                    ->orderBy('per.apellidos_per')
                    ->get();
            }
        }

        return view('admin.psicologia.maestros.talleres.show', compact(
            'taller',
            'esGestor',
            'yaPreregistrado',
            'preinscritos',
            'preinscripcionesExternas',
            'asistencias'
        ));
    }

    public function confirmarPreinscripcionExterna($id, $peaId)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(! $user || ! $this->puedeGestionar($user), 403);

        $modId = $this->modIdPsicologia();
        $taller = $this->obtenerTallerConBloque((int) $id, $modId);
        abort_if(! $taller, 404);

        $preinscripcion = \App\Models\Bienestar\PreinscripcionExternaActividad::query()
            ->todasLasSedes()
            ->where('acb_id', $taller->id_acb)
            ->findOrFail((int) $peaId);

        \App\Support\Deportes\ServicioInscripcion::confirmarPreinscripcion($preinscripcion);

        return redirect()->route('admin.psicologia.maestros.talleres.show', $taller->id_acb)
            ->with('success', 'Preinscripción externa confirmada e inscrita correctamente.');
    }

    public function descartarPreinscripcionExterna($id, $peaId)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(! $user || ! $this->puedeGestionar($user), 403);

        $modId = $this->modIdPsicologia();
        $taller = $this->obtenerTallerConBloque((int) $id, $modId);
        abort_if(! $taller, 404);

        $preinscripcion = \App\Models\Bienestar\PreinscripcionExternaActividad::query()
            ->todasLasSedes()
            ->where('acb_id', $taller->id_acb)
            ->findOrFail((int) $peaId);

        \App\Support\Deportes\ServicioInscripcion::descartarPreinscripcion($preinscripcion);

        return redirect()->route('admin.psicologia.maestros.talleres.show', $taller->id_acb)
            ->with('success', 'Preinscripción externa descartada.');
    }

    public function edit($id)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(! $user || ! $this->puedeGestionar($user), 403);

        $modId = $this->modIdPsicologia();
        $taller = $this->obtenerTallerConBloque((int) $id, $modId);
        abort_if(! $taller, 404);

        $tipos = $this->tiposTallerPsicologia($modId);
        $programas = Pnf::where('status_id', 1)->orderBy('nombre_prg')->get();
        $sedes = Sede::where('status_id', 1)->orderBy('nombre_sed')->get();

        return view('admin.psicologia.maestros.talleres.edit', compact('taller', 'tipos', 'programas', 'sedes'));
    }

    public function update(Request $request, $id)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(! $user || ! $this->puedeGestionar($user), 403);

        $modId = $this->modIdPsicologia();
        $taller = $this->obtenerTallerConBloque((int) $id, $modId);
        abort_if(! $taller, 404);

        $validated = $request->validate([
            'tab_id' => 'nullable|integer|exists:tipo_actividad_bienestar,id_tab',
            'nombre_acb' => 'required|string|max:255',
            'descripcion_acb' => 'nullable|string|max:3000',
            'lugar_acb' => 'required|string|max:255',
            'sed_id' => 'required|integer|exists:sede,id_sed',
            'tipo_acb' => 'required|in:esporadica,recurrente',
            'fecha_inicio_acb' => 'required|date',
            'fecha_fin_acb' => 'nullable|date|after_or_equal:fecha_inicio_acb',
            'hora_inicio_bab' => 'required|date_format:H:i',
            'hora_fin_bab' => 'required|date_format:H:i|after:hora_inicio_bab',
            'cupo_maximo_bab' => 'nullable|integer|min:1|max:5000',
            'alcance_acb' => 'required|in:todos,programa_seccion,interno',
            'prg_id' => 'nullable|required_if:alcance_acb,programa_seccion|integer|exists:programa,id_prg',
            'seccion_acb' => 'nullable|string|max:50',
            'publicar_homepage_acb' => 'nullable|boolean',
            'con_inscripcion_acb' => 'nullable|boolean',
            'crear_publicacion' => 'nullable|boolean',
        ]);

        $fechaFin = $validated['fecha_fin_acb'] ?: $validated['fecha_inicio_acb'];
        $alcance = $validated['alcance_acb'];
        $publicarHomepage = $alcance !== 'interno' && $request->boolean('publicar_homepage_acb');
        $conInscripcion = $request->boolean('con_inscripcion_acb');

        $diasMap = [0 => 'domingo', 1 => 'lunes', 2 => 'martes', 3 => 'miercoles', 4 => 'jueves', 5 => 'viernes', 6 => 'sabado'];
        $diaSemana = $diasMap[Carbon::parse($validated['fecha_inicio_acb'])->dayOfWeek] ?? 'lunes';

        DB::transaction(function () use ($user, $taller, $validated, $fechaFin, $alcance, $publicarHomepage, $conInscripcion, $diaSemana, $request) {
            DB::table('actividad_bienestar')->where('id_acb', $taller->id_acb)->update([
                'tab_id' => $validated['tab_id'] ?? null,
                'sed_id' => (int) $validated['sed_id'],
                'nombre_acb' => trim($validated['nombre_acb']),
                'descripcion_acb' => $validated['descripcion_acb'] ?? null,
                'lugar_acb' => trim($validated['lugar_acb']),
                'tipo_acb' => $validated['tipo_acb'],
                'fecha_inicio_acb' => $validated['fecha_inicio_acb'],
                'fecha_fin_acb' => $fechaFin,
                'dias_semana_acb' => $validated['tipo_acb'] === 'recurrente' ? $diaSemana : null,
                'con_inscripcion_acb' => $conInscripcion,
                'publicar_homepage_acb' => $publicarHomepage,
                'alcance_acb' => $alcance,
                'prg_id' => $alcance === 'programa_seccion' ? (int) $validated['prg_id'] : null,
                'seccion_acb' => $alcance === 'programa_seccion' ? (trim((string) ($validated['seccion_acb'] ?? '')) ?: null) : null,
                'updated_id' => $user->id_use,
                'updated_at' => now(),
            ]);

            if ($taller->bloque) {
                DB::table('bloque_actividad_bienestar')->where('id_bab', $taller->bloque->id_bab)->update([
                    'dia_semana_bab' => $diaSemana,
                    'fecha_especifica_bab' => $validated['tipo_acb'] === 'esporadica' ? $validated['fecha_inicio_acb'] : null,
                    'hora_inicio_bab' => $validated['hora_inicio_bab'],
                    'hora_fin_bab' => $validated['hora_fin_bab'],
                    'cupo_maximo_bab' => $validated['cupo_maximo_bab'] ?? null,
                    'updated_id' => $user->id_use,
                    'updated_at' => now(),
                ]);
            }

            $this->sincronizarPublicacionTaller($user, $taller->id_acb, array_merge($validated, [
                'publicar_homepage_acb' => $publicarHomepage,
            ]), $alcance !== 'interno' && $request->boolean('crear_publicacion'));
        });

        return redirect()->route('admin.psicologia.maestros.talleres.show', $taller->id_acb)
            ->with('success', 'Taller actualizado correctamente.');
    }

    public function destroy($id)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(! $user || ! $this->puedeGestionar($user), 403);

        $modId = $this->modIdPsicologia();
        $taller = $this->obtenerTallerConBloque((int) $id, $modId);
        abort_if(! $taller, 404);

        DB::transaction(function () use ($user, $taller) {
            DB::table('actividad_bienestar')->where('id_acb', $taller->id_acb)->update([
                'status_id' => 0,
                'deleted_at' => now(),
                'updated_id' => $user->id_use,
                'updated_at' => now(),
            ]);
            DB::table('publicaciones')->where('acb_id', $taller->id_acb)->update(['estatus' => 0, 'updated_at' => now()]);
        });

        return redirect()->route('admin.psicologia.maestros.talleres.index')
            ->with('success', 'Taller eliminado correctamente.');
    }

    public function preRegistrar($id)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(! $user, 403);

        $modId = $this->modIdPsicologia();
        $taller = $this->obtenerTallerConBloque((int) $id, $modId);
        abort_if(! $taller || ! $taller->bloque, 404);

        if (! $taller->con_inscripcion_acb || $taller->alcance_acb === 'interno') {
            return back()->with('error', 'Este taller no admite pre-registro en línea.');
        }

        if (! $user->per_id) {
            return back()->with('error', 'Tu usuario no tiene ficha de persona asociada para completar el pre-registro.');
        }

        $babId = $taller->bloque->id_bab;
        $existente = DB::table('inscripcion_actividad_bienestar')
            ->where('bab_id', $babId)
            ->where('per_id', $user->per_id)
            ->first();

        if ($existente && $existente->estado_iab === 'inscrito' && $existente->deleted_at === null) {
            return back()->with('success', 'Ya estás pre-registrado en este taller.');
        }

        if ($taller->bloque->cupo_maximo_bab) {
            $inscritos = DB::table('inscripcion_actividad_bienestar')
                ->where('bab_id', $babId)
                ->where('estado_iab', 'inscrito')
                ->whereNull('deleted_at')
                ->count();
            if ($inscritos >= (int) $taller->bloque->cupo_maximo_bab) {
                return back()->with('error', 'Los cupos disponibles para este taller se encuentran completos.');
            }
        }

        if ($existente) {
            DB::table('inscripcion_actividad_bienestar')->where('id_iab', $existente->id_iab)->update([
                'fecha_registro_iab' => now()->toDateString(),
                'origen_iab' => 'intranet',
                'estado_iab' => 'inscrito',
                'status_id' => 1,
                'deleted_at' => null,
                'updated_id' => $user->id_use,
                'updated_at' => now(),
            ]);
        } else {
            DB::table('inscripcion_actividad_bienestar')->insertGetId([
                'bab_id' => $babId,
                'per_id' => $user->per_id,
                'fecha_registro_iab' => now()->toDateString(),
                'origen_iab' => 'intranet',
                'estado_iab' => 'inscrito',
                'use_id' => $user->id_use,
                'status_id' => 1,
                'created_id' => $user->id_use,
                'updated_id' => $user->id_use,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_iab');
        }

        return back()->with('success', '¡Pre-registro realizado exitosamente!');
    }

    private function obtenerOCrearSesion(int $babId, string $fechaSab, int $userId): object
    {
        $sesion = DB::table('sesion_actividad_bienestar')
            ->where('bab_id', $babId)
            ->whereDate('fecha_sab', $fechaSab)
            ->first();

        if ($sesion) {
            if ($sesion->deleted_at !== null) {
                DB::table('sesion_actividad_bienestar')->where('id_sab', $sesion->id_sab)->update([
                    'deleted_at' => null,
                    'status_id' => 1,
                    'updated_id' => $userId,
                    'updated_at' => now(),
                ]);
                $sesion = DB::table('sesion_actividad_bienestar')->where('id_sab', $sesion->id_sab)->first();
            }
            return $sesion;
        }

        $sabId = DB::table('sesion_actividad_bienestar')->insertGetId([
            'bab_id' => $babId,
            'fecha_sab' => $fechaSab,
            'cerrada_sab' => false,
            'status_id' => 1,
            'created_id' => $userId,
            'updated_id' => $userId,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_sab');

        return DB::table('sesion_actividad_bienestar')->where('id_sab', $sabId)->first();
    }

    public function asistencia(Request $request, $id)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(! $user || ! $this->puedeGestionar($user), 403);

        $modId = $this->modIdPsicologia();
        $taller = $this->obtenerTallerConBloque((int) $id, $modId);
        abort_if(! $taller || ! $taller->bloque, 404);

        $fechaSab = $request->input('fecha_sab')
            ?: ($taller->fecha_inicio_acb ? Carbon::parse($taller->fecha_inicio_acb)->toDateString() : now()->toDateString());

        $sesion = $this->obtenerOCrearSesion((int) $taller->bloque->id_bab, $fechaSab, $user->id_use);

        $asistenciasRaw = DB::table('asistencia_actividad_bienestar as aab')
            ->join('persona as per', 'per.id_per', '=', 'aab.per_id')
            ->leftJoin('programa as prg', 'prg.id_prg', '=', 'aab.prg_id')
            ->where('aab.sab_id', $sesion->id_sab)
            ->whereNull('aab.deleted_at')
            ->select('aab.*', 'per.nombres_per', 'per.apellidos_per', 'per.cedula_per', 'prg.nombre_prg')
            ->orderBy('per.apellidos_per')
            ->get();

        $asistenciaPorPersona = $asistenciasRaw->keyBy('per_id');

        $preinscritos = DB::table('inscripcion_actividad_bienestar as iab')
            ->join('persona as per', 'per.id_per', '=', 'iab.per_id')
            ->leftJoin('persona_programa as pp', function ($join) {
                $join->on('pp.per_id', '=', 'per.id_per')->where('pp.status_id', 1)->whereNull('pp.deleted_at');
            })
            ->leftJoin('programa as prg', 'prg.id_prg', '=', 'pp.prg_id')
            ->where('iab.bab_id', $taller->bloque->id_bab)
            ->where('iab.estado_iab', 'inscrito')
            ->whereNull('iab.deleted_at')
            ->select('iab.*', 'per.nombres_per', 'per.apellidos_per', 'per.cedula_per', 'per.semestre_per', 'prg.nombre_prg')
            ->orderBy('per.apellidos_per')
            ->get()
            ->map(function ($item) use ($asistenciaPorPersona) {
                $reg = $asistenciaPorPersona->get($item->per_id);
                $item->estado_asistencia = $reg ? $reg->estado_aab : null;
                return $item;
            });

        $asistentesEspontaneos = $asistenciasRaw->filter(fn ($a) => empty($a->iab_id))->values();

        return view('admin.psicologia.maestros.talleres.asistencia', compact(
            'taller',
            'sesion',
            'fechaSab',
            'preinscritos',
            'asistentesEspontaneos'
        ));
    }

    public function confirmarPreinscrito(Request $request, $id)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(! $user || ! $this->puedeGestionar($user), 403);

        $modId = $this->modIdPsicologia();
        $taller = $this->obtenerTallerConBloque((int) $id, $modId);
        abort_if(! $taller || ! $taller->bloque, 404);

        $validated = $request->validate([
            'per_id' => 'required|integer|exists:persona,id_per',
            'iab_id' => 'nullable|integer|exists:inscripcion_actividad_bienestar,id_iab',
            'fecha_sab' => 'required|date',
            'estado_aab' => 'required|in:presente,ausente',
        ]);

        $sesion = $this->obtenerOCrearSesion((int) $taller->bloque->id_bab, $validated['fecha_sab'], $user->id_use);
        $snap = $this->obtenerSnapshotPersona((int) $validated['per_id']);

        $existente = DB::table('asistencia_actividad_bienestar')
            ->where('sab_id', $sesion->id_sab)
            ->where('per_id', (int) $validated['per_id'])
            ->first();

        if ($existente) {
            DB::table('asistencia_actividad_bienestar')->where('id_aab', $existente->id_aab)->update([
                'iab_id' => $validated['iab_id'] ?? $existente->iab_id,
                'prg_id' => $snap['prg_id'],
                'semestre_aab' => $snap['semestre_aab'],
                'estado_aab' => $validated['estado_aab'],
                'status_id' => 1,
                'deleted_at' => null,
                'updated_id' => $user->id_use,
                'updated_at' => now(),
            ]);
        } else {
            DB::table('asistencia_actividad_bienestar')->insertGetId([
                'sab_id' => $sesion->id_sab,
                'per_id' => (int) $validated['per_id'],
                'iab_id' => $validated['iab_id'] ?? null,
                'prg_id' => $snap['prg_id'],
                'semestre_aab' => $snap['semestre_aab'],
                'estado_aab' => $validated['estado_aab'],
                'status_id' => 1,
                'created_id' => $user->id_use,
                'updated_id' => $user->id_use,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_aab');
        }

        return back()->with('success', 'Asistencia actualizada correctamente.');
    }

    public function buscarPorCedula(Request $request)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(! $user || ! $this->puedeGestionar($user), 403);

        $q = trim((string) $request->input('cedula', ''));
        $digits = preg_replace('/\D+/', '', $q);
        if (strlen($digits) < 3) {
            return response()->json(['personas' => []]);
        }

        $personas = DB::table('persona as per')
            ->leftJoin('sede as sed', 'sed.id_sed', '=', 'per.sed_id')
            ->where('per.status_id', 1)
            ->whereNull('per.deleted_at')
            ->whereRaw("LOWER(COALESCE(per.cedula_per, '')) LIKE ?", ["{$digits}%"])
            ->orderBy('per.apellidos_per')
            ->limit(10)
            ->get([
                'per.id_per',
                'per.cedula_per',
                'per.nombres_per',
                'per.apellidos_per',
                'per.semestre_per',
                'sed.nombre_sed',
            ]);

        $perIds = $personas->pluck('id_per')->all();
        $pnfsPorPersona = ! empty($perIds)
            ? DB::table('persona_programa as pp')
                ->join('programa as prg', 'prg.id_prg', '=', 'pp.prg_id')
                ->whereIn('pp.per_id', $perIds)
                ->where('pp.status_id', 1)
                ->whereNull('pp.deleted_at')
                ->orderByDesc('pp.id_pep')
                ->get(['pp.per_id', 'prg.id_prg', 'prg.nombre_prg'])
                ->keyBy('per_id')
            : collect();

        $resultado = $personas->map(function ($p) use ($pnfsPorPersona) {
            $pnf = $pnfsPorPersona->get($p->id_per);
            return [
                'id_per' => $p->id_per,
                'cedula' => $p->cedula_per,
                'nombre_completo' => trim($p->nombres_per . ' ' . $p->apellidos_per),
                'semestre' => $p->semestre_per ?: '-',
                'pnf' => $pnf ? $pnf->nombre_prg : 'Sin PNF',
                'sede' => $p->nombre_sed ?: 'Sin sede',
            ];
        });

        return response()->json(['personas' => $resultado]);
    }

    public function registrarAsistenciaCedula(Request $request, $id)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(! $user || ! $this->puedeGestionar($user), 403);

        $modId = $this->modIdPsicologia();
        $taller = $this->obtenerTallerConBloque((int) $id, $modId);
        abort_if(! $taller || ! $taller->bloque, 404);

        $validated = $request->validate([
            'per_id' => 'nullable|integer|exists:persona,id_per',
            'cedula' => 'nullable|string|max:20',
            'fecha_sab' => 'required|date',
        ]);

        $perId = $validated['per_id'] ?? null;
        if (! $perId && ! empty($validated['cedula'])) {
            $cedulaNorm = Cedula::normalizar($validated['cedula']);
            $perId = DB::table('persona')
                ->whereRaw('LOWER(cedula_per) = ?', [mb_strtolower((string) ($cedulaNorm ?: trim($validated['cedula'])), 'UTF-8')])
                ->whereNull('deleted_at')
                ->value('id_per');
        }

        if (! $perId) {
            return back()->with('error', 'No se encontró ninguna persona registrada con esa cédula.');
        }

        $sesion = $this->obtenerOCrearSesion((int) $taller->bloque->id_bab, $validated['fecha_sab'], $user->id_use);
        $snap = $this->obtenerSnapshotPersona((int) $perId);

        $inscripcionId = DB::table('inscripcion_actividad_bienestar')
            ->where('bab_id', $taller->bloque->id_bab)
            ->where('per_id', $perId)
            ->where('estado_iab', 'inscrito')
            ->whereNull('deleted_at')
            ->value('id_iab');

        $existente = DB::table('asistencia_actividad_bienestar')
            ->where('sab_id', $sesion->id_sab)
            ->where('per_id', $perId)
            ->first();

        if ($existente) {
            DB::table('asistencia_actividad_bienestar')->where('id_aab', $existente->id_aab)->update([
                'iab_id' => $inscripcionId ?? $existente->iab_id,
                'prg_id' => $snap['prg_id'],
                'semestre_aab' => $snap['semestre_aab'],
                'estado_aab' => 'presente',
                'status_id' => 1,
                'deleted_at' => null,
                'updated_id' => $user->id_use,
                'updated_at' => now(),
            ]);
        } else {
            DB::table('asistencia_actividad_bienestar')->insertGetId([
                'sab_id' => $sesion->id_sab,
                'per_id' => $perId,
                'iab_id' => $inscripcionId ?: null,
                'prg_id' => $snap['prg_id'],
                'semestre_aab' => $snap['semestre_aab'],
                'estado_aab' => 'presente',
                'status_id' => 1,
                'created_id' => $user->id_use,
                'updated_id' => $user->id_use,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_aab');
        }

        $nombre = trim((optional($snap['persona'])->nombres_per ?? '') . ' ' . (optional($snap['persona'])->apellidos_per ?? ''));

        return back()->with('success', "Asistencia registrada para {$nombre} (PNF y semestre guardados).");
    }

    private function construirDatosReporte(Request $request): array
    {
        $modId = $this->modIdPsicologia();

        $asistencias = collect();
        $talleresLista = collect();

        if ($modId && Schema::hasTable('asistencia_actividad_bienestar')) {
            $talleresLista = DB::table('actividad_bienestar')
                ->where('mod_id', $modId)
                ->where('status_id', 1)
                ->whereNull('deleted_at')
                ->orderByDesc('fecha_inicio_acb')
                ->get(['id_acb', 'nombre_acb', 'fecha_inicio_acb']);

            $query = DB::table('asistencia_actividad_bienestar as aab')
                ->join('sesion_actividad_bienestar as sab', 'sab.id_sab', '=', 'aab.sab_id')
                ->join('bloque_actividad_bienestar as bab', 'bab.id_bab', '=', 'sab.bab_id')
                ->join('actividad_bienestar as acb', 'acb.id_acb', '=', 'bab.acb_id')
                ->join('persona as per', 'per.id_per', '=', 'aab.per_id')
                ->leftJoin('programa as prg', 'prg.id_prg', '=', 'aab.prg_id')
                ->leftJoin('sede as sed', 'sed.id_sed', '=', 'acb.sed_id')
                ->leftJoin('lapso_academico as laa', 'laa.id_laa', '=', 'acb.laa_id')
                ->where('acb.mod_id', $modId)
                ->where('aab.estado_aab', 'presente')
                ->whereNull('aab.deleted_at')
                ->whereNull('acb.deleted_at')
                ->select(
                    'aab.id_aab',
                    'aab.semestre_aab',
                    'aab.iab_id',
                    'sab.fecha_sab',
                    'acb.id_acb',
                    'acb.nombre_acb',
                    'per.nombres_per',
                    'per.apellidos_per',
                    'per.cedula_per',
                    'prg.nombre_prg',
                    'sed.nombre_sed',
                    'laa.codigo_laa'
                );

            if ($request->filled('acb_id')) {
                $query->where('acb.id_acb', (int) $request->input('acb_id'));
            }
            if ($request->filled('laa_id')) {
                $query->where('acb.laa_id', (int) $request->input('laa_id'));
            }
            if ($request->filled('sed_id')) {
                $query->where('acb.sed_id', (int) $request->input('sed_id'));
            }
            if ($request->filled('prg_id')) {
                $query->where('aab.prg_id', (int) $request->input('prg_id'));
            }
            if ($request->filled('semestre_aab')) {
                $query->whereRaw('LOWER(COALESCE(aab.semestre_aab, \'\')) = ?', [mb_strtolower(trim((string) $request->input('semestre_aab')), 'UTF-8')]);
            }

            $asistencias = $query->orderByDesc('sab.fecha_sab')->orderBy('per.apellidos_per')->get();
        }

        $resumen = [
            'total_asistencias' => $asistencias->count(),
            'preregistrados_asistentes' => $asistencias->whereNotNull('iab_id')->count(),
            'espontaneos' => $asistencias->whereNull('iab_id')->count(),
            'por_pnf' => $asistencias->groupBy(fn ($a) => $a->nombre_prg ?: 'Sin PNF')->map->count()->sortDesc(),
            'por_semestre' => $asistencias->groupBy(fn ($a) => $a->semestre_aab ?: 'No indicado')->map->count()->sortDesc(),
            'por_sede' => $asistencias->groupBy(fn ($a) => $a->nombre_sed ?: 'Sin sede')->map->count()->sortDesc(),
            'por_lapso' => $asistencias->groupBy(fn ($a) => $a->codigo_laa ?: 'Sin lapso')->map->count()->sortDesc(),
        ];

        $lapsos = DB::table('lapso_academico')
            ->where('status_id', 1)
            ->whereNull('deleted_at')
            ->orderByDesc('es_actual_laa')
            ->orderByDesc('fecha_inicio_laa')
            ->get();
        $programas = Pnf::where('status_id', 1)->orderBy('nombre_prg')->get();
        $sedes = Sede::where('status_id', 1)->orderBy('nombre_sed')->get();

        return compact('asistencias', 'resumen', 'talleresLista', 'lapsos', 'programas', 'sedes');
    }

    public function reporte(Request $request)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(! $user || ! $this->puedeGestionar($user), 403);

        $datos = $this->construirDatosReporte($request);

        return view('admin.psicologia.maestros.talleres.reporte', $datos);
    }

    public function reportePdf(Request $request)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(! $user || ! $this->puedeGestionar($user), 403);

        ini_set('memory_limit', '512M');
        $datos = $this->construirDatosReporte($request);

        $pdf = Pdf::loadView('admin.psicologia.maestros.talleres.reporte_pdf', $datos)
            ->setPaper('a4', 'landscape');
        \App\Services\FormatoDocumentoService::prepararPdf($pdf, 'psicologia_talleres');

        return $pdf->stream('Estadisticas_Asistencia_Talleres_Psicologia_' . now()->format('Ymd_His') . '.pdf');
    }
}
