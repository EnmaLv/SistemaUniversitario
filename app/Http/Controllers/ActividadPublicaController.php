<?php

namespace App\Http\Controllers;

use App\Models\Bienestar\ActividadBienestar;
use App\Models\Bienestar\BloqueActividadBienestar;
use App\Models\Bienestar\InscripcionActividadBienestar;
use App\Models\Bienestar\PreinscripcionExternaActividad;
use App\Models\Perfil;
use App\Models\salud\Publicacion;
use App\Support\Auditoria\Bitacora;
use App\Support\Cuentas\Cedula;
use App\Support\Deportes\ServicioInscripcion;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ActividadPublicaController extends Controller
{
    public static function datosLanding(): array
    {
        $actividadesPublicas = collect();
        $anunciosPublicos = collect();

        try {
            if (Schema::hasTable('actividad_bienestar') && Schema::hasTable('bloque_actividad_bienestar')) {
                $hoy = Carbon::today()->toDateString();
                $personaId = Auth::check() ? Auth::user()?->per_id : null;

                $actividadesPublicas = ActividadBienestar::query()
                    ->todasLasSedes()
                    ->publicadasHomepage()
                    ->where('fecha_fin_acb', '>=', $hoy)
                    ->with([
                        'modulo',
                        'tipoActividad',
                        'sede',
                        'programa',
                        'lapso',
                        'bloques' => fn ($q) => $q->todasLasSedes()
                            ->where('estado_bab', BloqueActividadBienestar::ESTADO_ACTIVO)
                            ->where('status_id', 1)
                            ->with(['detalleDeporte.actividadDeportiva', 'detalleDeporte.espacioDeportivo'])
                            ->withCount(['inscripcionesVigentes as inscritos_count'])
                            ->orderBy('hora_inicio_bab'),
                    ])
                    ->orderBy('fecha_inicio_acb')
                    ->orderByDesc('id_acb')
                    ->limit(12)
                    ->get()
                    ->filter(fn (ActividadBienestar $act) => $act->bloques->isNotEmpty())
                    ->values();

                if ($personaId && $actividadesPublicas->isNotEmpty() && Schema::hasTable('inscripcion_actividad_bienestar')) {
                    $bloquesIds = $actividadesPublicas->flatMap(fn ($a) => $a->bloques->pluck('id_bab'))->all();
                    $inscritas = DB::table('inscripcion_actividad_bienestar')
                        ->whereIn('bab_id', $bloquesIds ?: [0])
                        ->where('per_id', $personaId)
                        ->where('estado_iab', '!=', InscripcionActividadBienestar::ESTADO_RETIRADO)
                        ->whereNull('deleted_at')
                        ->pluck('bab_id')
                        ->flip();

                    foreach ($actividadesPublicas as $act) {
                        foreach ($act->bloques as $bloque) {
                            $bloque->setAttribute('usuario_ya_inscrito', $inscritas->has($bloque->id_bab));
                        }
                    }
                }
            }

            if (Schema::hasTable('publicaciones')) {
                $consultaAnuncios = Publicacion::query()
                    ->activas()
                    ->with('psicologo.persona')
                    ->where('alcance', 'todos');

                if (Schema::hasColumn('publicaciones', 'publicar_homepage')) {
                    $consultaAnuncios->where('publicar_homepage', 1);
                }

                $anunciosPublicos = $consultaAnuncios
                    ->latest('created_at')
                    ->limit(6)
                    ->get();
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return [
            'actividadesPublicas' => $actividadesPublicas,
            'anunciosPublicos'    => $anunciosPublicos,
        ];
    }

    public function show(int $actividadId)
    {
        $actividad = $this->cargarActividad($actividadId);

        $persona = Auth::check() ? Auth::user()?->persona : null;
        $bloquesInscritos = [];

        if ($persona) {
            $bloquesInscritos = InscripcionActividadBienestar::query()
                ->todasLasSedes()
                ->whereIn('bab_id', $actividad->bloques->pluck('id_bab')->all() ?: [0])
                ->where('per_id', $persona->id_per)
                ->where('estado_iab', '!=', InscripcionActividadBienestar::ESTADO_RETIRADO)
                ->pluck('bab_id')
                ->flip()
                ->all();
        }

        return view('actividades_publicas.show', compact('actividad', 'persona', 'bloquesInscritos'));
    }

    public function accesoUptp(int $actividadId)
    {
        return redirect()->route('actividades.publicas.show', ['actividad' => $actividadId, 'modo' => 'uptp']);
    }

    public function inscribirEstudianteAutenticado(Request $request, int $actividadId)
    {
        $usuario = Auth::user();
        $persona = $usuario?->persona;

        if (! $persona || (int) $persona->status_id !== 1) {
            return back()->with('error', 'Tu cuenta no tiene una ficha de persona activa vinculada para inscribirte.');
        }

        $actividad = $this->cargarActividad($actividadId, false);

        if ($actividad->esTorneo()) {
            return back()->with('error', 'En los torneos la participación se registra por equipos a través de la Coordinación de Deportes.');
        }

        if (! $actividad->con_inscripcion_acb || ! $actividad->estaActiva()) {
            return back()->with('error', 'Esta actividad no admite inscripciones en este momento.');
        }

        $validado = $request->validate([
            'bab_id' => ['required', 'integer'],
            'origen' => ['nullable', 'string', Rule::in([InscripcionActividadBienestar::ORIGEN_INTRANET, InscripcionActividadBienestar::ORIGEN_HOMEPAGE_LOGIN])],
        ], [
            'bab_id.required' => 'Selecciona el horario o bloque en el que deseas inscribirte.',
        ]);

        $bloque = $actividad->bloques->firstWhere('id_bab', (int) $validado['bab_id']);

        if (! $bloque) {
            throw ValidationException::withMessages(['bab_id' => 'El bloque seleccionado no pertenece a esta actividad o no está activo.']);
        }

        if ($actividad->alcance_acb === ActividadBienestar::ALCANCE_PROGRAMA_SECCION && $actividad->prg_id !== null) {
            $pertenecePnf = DB::table('persona_programa')
                ->where('per_id', $persona->id_per)
                ->where('prg_id', $actividad->prg_id)
                ->whereNull('deleted_at')
                ->exists();

            if (! $pertenecePnf) {
                throw ValidationException::withMessages(['bab_id' => 'Esta actividad está dirigida exclusivamente al PNF ' . ($actividad->programa?->nombre_prg ?? 'indicado') . '.']);
            }
        }

        $origen = $validado['origen'] ?? InscripcionActividadBienestar::ORIGEN_HOMEPAGE_LOGIN;

        ServicioInscripcion::inscribirPersona($bloque, $persona, null, $origen);

        return back()->with('success', '¡Inscripción confirmada! Quedaste anotado(a) en "' . $actividad->nombre_acb . '".');
    }

    public function preinscribirExterno(Request $request, int $actividadId)
    {
        $actividad = $this->cargarActividad($actividadId);

        if ($actividad->esTorneo() || ! $actividad->con_inscripcion_acb || $actividad->alcance_acb === ActividadBienestar::ALCANCE_INTERNO) {
            return back()->with('error', 'Esta actividad no admite preinscripciones externas.');
        }

        if ($actividad->fecha_fin_acb->lt(Carbon::today())) {
            return back()->with('error', 'El período de preinscripción para esta actividad ya finalizó.');
        }

        $validado = $request->validate([
            'bab_id'                      => ['nullable', 'integer'],
            'nacionalidad_pea'            => ['required', 'string', Rule::in(['V', 'E'])],
            'cedula_pea'                  => ['required', 'string', 'max:15'],
            'nombres_pea'                 => ['required', 'string', 'min:2', 'max:150'],
            'apellidos_pea'               => ['required', 'string', 'min:2', 'max:150'],
            'genero_pea'                  => ['required', 'string', Rule::in(['MASCULINO', 'FEMENINO', 'NO DEFINIDO'])],
            'telefono_pea'                => ['required', 'string', 'min:7', 'max:40'],
            'correo_pea'                  => ['nullable', 'email', 'max:190'],
            'institucion_procedencia_pea' => ['nullable', 'string', 'max:190'],
        ], [
            'cedula_pea.required'    => 'Escribe tu número de cédula.',
            'nombres_pea.required'   => 'Escribe tus nombres.',
            'apellidos_pea.required' => 'Escribe tus apellidos.',
            'telefono_pea.required'  => 'Escribe tu teléfono de contacto.',
            'correo_pea.email'       => 'El correo electrónico no tiene un formato válido.',
        ]);

        $cedula = Cedula::normalizar($validado['cedula_pea']);

        if ($cedula === null) {
            throw ValidationException::withMessages(['cedula_pea' => 'La cédula debe contener entre 6 y 10 dígitos numéricos.']);
        }

        $bloque = null;
        if (! empty($validado['bab_id'])) {
            $bloque = $actividad->bloques->firstWhere('id_bab', (int) $validado['bab_id']);
            if (! $bloque) {
                throw ValidationException::withMessages(['bab_id' => 'El bloque seleccionado no está disponible.']);
            }
        } elseif ($actividad->bloques->count() === 1) {
            $bloque = $actividad->bloques->first();
        } else {
            throw ValidationException::withMessages(['bab_id' => 'Selecciona el bloque u horario al que deseas preinscribirte.']);
        }

        if ($bloque->cupo_maximo_bab !== null && $bloque->cuposDisponibles() <= 0) {
            throw ValidationException::withMessages(['bab_id' => 'Este bloque ya alcanzó el límite de cupos disponibles.']);
        }

        $personaExistente = ServicioInscripcion::buscarPersona($cedula);
        if ($personaExistente) {
            $idExterno = Perfil::idPorNombre(Perfil::ESTUDIANTE_EXTERNO);
            if ($idExterno === null || (int) $personaExistente->id_perfil !== $idExterno) {
                throw ValidationException::withMessages([
                    'cedula_pea' => 'Esta cédula ya pertenece a un miembro de la comunidad UPTP. Inicia sesión para inscribirte directamente.',
                ]);
            }
        }

        $duplicada = PreinscripcionExternaActividad::query()
            ->todasLasSedes()
            ->where('acb_id', $actividad->id_acb)
            ->where('cedula_pea', $cedula)
            ->where('estado_pea', '!=', PreinscripcionExternaActividad::ESTADO_DESCARTADA)
            ->exists();

        if ($duplicada) {
            throw ValidationException::withMessages([
                'cedula_pea' => 'Ya existe una preinscripción registrada con esta cédula para esta actividad.',
            ]);
        }

        $ip = (string) $request->ip();
        $recientesIp = PreinscripcionExternaActividad::query()
            ->todasLasSedes()
            ->where('ip_origen_pea', $ip)
            ->where('created_at', '>=', now()->subHour())
            ->count();

        if ($recientesIp >= 5) {
            throw ValidationException::withMessages([
                'cedula_pea' => 'Se superó el límite temporal de preinscripciones desde esta conexión. Intenta nuevamente más tarde.',
            ]);
        }

        $preinscripcion = PreinscripcionExternaActividad::create([
            'acb_id'                      => $actividad->id_acb,
            'bab_id'                      => $bloque->id_bab,
            'nacionalidad_pea'            => $validado['nacionalidad_pea'],
            'cedula_pea'                  => $cedula,
            'nombres_pea'                 => mb_strtoupper(trim($validado['nombres_pea']), 'UTF-8'),
            'apellidos_pea'               => mb_strtoupper(trim($validado['apellidos_pea']), 'UTF-8'),
            'genero_pea'                  => $validado['genero_pea'],
            'telefono_pea'                => trim($validado['telefono_pea']),
            'correo_pea'                  => ! empty($validado['correo_pea']) ? mb_strtolower(trim($validado['correo_pea'])) : null,
            'institucion_procedencia_pea' => ! empty($validado['institucion_procedencia_pea']) ? trim($validado['institucion_procedencia_pea']) : null,
            'estado_pea'                  => PreinscripcionExternaActividad::ESTADO_PENDIENTE,
            'ip_origen_pea'               => $ip,
            'status_id'                   => 1,
        ]);

        Bitacora::registrar(
            accion: 'preinscripcion_externa_publica',
            modulo: $actividad->modulo?->key_mod ?? 'bienestar',
            tablaAfectada: 'preinscripcion_externa_actividad',
            registroId: $preinscripcion->id_pea,
            datosModificados: [
                'acb_id' => $actividad->id_acb,
                'bab_id' => $bloque->id_bab,
            ],
            observacion: 'Preinscripción externa enviada desde el Homepage.',
        );

        return back()->with('success', '¡Preinscripción recibida! La coordinación revisará tus datos para confirmar tu cupo en "' . $actividad->nombre_acb . '".');
    }

    public function imagenPublicacion(int $id)
    {
        if (! Schema::hasTable('publicaciones')) {
            abort(404);
        }

        $consulta = Publicacion::query()
            ->activas()
            ->where('id', $id)
            ->where('alcance', 'todos');

        if (Schema::hasColumn('publicaciones', 'publicar_homepage')) {
            $consulta->where('publicar_homepage', 1);
        }

        $publicacion = $consulta->first();

        if (! $publicacion || empty($publicacion->media_path)) {
            abort(404);
        }

        $base = realpath(storage_path('app/public/publicaciones'));
        $ruta = $base ? realpath($base . DIRECTORY_SEPARATOR . basename((string) $publicacion->media_path)) : false;

        if (! $ruta || ! str_starts_with($ruta, $base . DIRECTORY_SEPARATOR) || ! is_file($ruta)) {
            abort(404);
        }

        return response()->file($ruta, [
            'Content-Type'           => mime_content_type($ruta),
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function cargarActividad(int $actividadId, bool $soloPublicada = true): ActividadBienestar
    {
        $consulta = ActividadBienestar::query()
            ->todasLasSedes()
            ->where('status_id', 1)
            ->with([
                'modulo',
                'tipoActividad',
                'sede',
                'programa',
                'lapso',
                'bloques' => fn ($q) => $q->todasLasSedes()
                    ->where('estado_bab', BloqueActividadBienestar::ESTADO_ACTIVO)
                    ->where('status_id', 1)
                    ->with(['detalleDeporte.actividadDeportiva', 'detalleDeporte.espacioDeportivo'])
                    ->withCount(['inscripcionesVigentes as inscritos_count'])
                    ->orderBy('hora_inicio_bab'),
            ]);

        if ($soloPublicada) {
            $consulta->where('publicar_homepage_acb', true);
        }

        return $consulta->findOrFail($actividadId);
    }
}
