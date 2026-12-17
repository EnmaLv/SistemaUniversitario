<?php

namespace App\Http\Controllers\salud;

use App\Http\Controllers\Controller;
use App\Models\Pnf;
use App\Models\Usuario;
use App\Models\salud\Notification;
use App\Models\salud\Publicacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PublicacionController extends Controller
{
    public function index()
    {
        /** @var Usuario $user */
        $user = Auth::user();
        if (! $user || (! $user->tieneRol('psicologo') && ! $user->esSuperAdmin())) {
            return redirect()->back()->with('error', 'Acceso no autorizado.');
        }

        $publicaciones = Publicacion::byPsicologo($user->id_use);

        return view('admin.psicologia.maestros.publicaciones.index', compact('publicaciones'));
    }

    public function mural()
    {
        /** @var Usuario|null $user */
        $user = Auth::user();
        $publicaciones = Publicacion::forPacientes($user);

        return view('admin.psicologia.maestros.publicaciones.mural', compact('publicaciones'));
    }

    public function create()
    {
        /** @var Usuario $user */
        $user = Auth::user();
        if (! $user || (! $user->tieneRol('psicologo') && ! $user->esSuperAdmin())) {
            return redirect()->back()->with('error', 'Acceso no autorizado.');
        }

        $programas = Pnf::where('status_id', 1)->orderBy('nombre_prg')->get();

        return view('admin.psicologia.maestros.publicaciones.create', compact('programas'));
    }

    public function store(Request $request)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        if (! $user || (! $user->tieneRol('psicologo') && ! $user->esSuperAdmin())) {
            return redirect()->back()->with('error', 'Acceso no autorizado.');
        }

        $validated = $request->validate([
            'titulo' => 'required|string|max:255',
            'contenido' => 'nullable|string',
            'alcance' => 'required|in:todos,mis_pacientes,programa_seccion',
            'prg_id' => 'nullable|required_if:alcance,programa_seccion|integer|exists:programa,id_prg',
            'seccion_pub' => 'nullable|string|max:50',
            'publicar_homepage' => 'nullable|boolean',
            'tipo' => 'required|in:texto,color,imagen',
            'color_fondo' => 'nullable|string',
            'imagen' => 'nullable|image|max:2048',
        ]);

        $mediaPath = null;
        if ($validated['tipo'] === 'imagen' && $request->hasFile('imagen')) {
            $mediaPath = $request->file('imagen')->store('publicaciones', 'public');
        }

        $alcance = $validated['alcance'];
        $prgId = $alcance === 'programa_seccion' ? (int) $validated['prg_id'] : null;
        $seccion = $alcance === 'programa_seccion' ? trim((string) ($validated['seccion_pub'] ?? '')) ?: null : null;
        $publicarHomepage = $alcance !== 'mis_pacientes' && $request->boolean('publicar_homepage');

        Publicacion::create([
            'psicologo_id' => $user->id_use,
            'titulo' => $validated['titulo'],
            'contenido' => $validated['contenido'] ?? '',
            'alcance' => $alcance,
            'prg_id' => $prgId,
            'seccion_pub' => $seccion,
            'publicar_homepage' => $publicarHomepage,
            'tipo' => $validated['tipo'],
            'color_fondo' => $validated['tipo'] === 'color' ? ($validated['color_fondo'] ?? null) : null,
            'media_path' => $mediaPath,
        ]);

        $nombrePsi = optional($user->persona)->nombres_per ?? 'Psicólogo';
        $mensaje = "El psicólogo {$nombrePsi} ha publicado un nuevo aviso: {$validated['titulo']}";

        $destinatarioIds = [];
        if ($alcance === 'mis_pacientes') {
            $destinatarioIds = DB::table('cita_psicologica')
                ->where('psicologo_use_id', $user->id_use)
                ->whereIn('estado_cita_cps', ['confirmada', 'realizada'])
                ->whereNull('deleted_at')
                ->distinct()
                ->pluck('paciente_use_id')
                ->all();
        } elseif ($alcance === 'programa_seccion' && $prgId) {
            $destinatarioIds = DB::table('user as u')
                ->join('persona_programa as pp', 'pp.per_id', '=', 'u.per_id')
                ->where('pp.prg_id', $prgId)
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
                    'type_id' => 'nuevo_aviso',
                    'body' => $mensaje,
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

        return redirect()->route('admin.psicologia.maestros.publicaciones.index')
            ->with('success', 'Publicación creada exitosamente.');
    }

    public function edit($id)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        $publicacion = Publicacion::findById($id);

        if (! $publicacion || ((int) $publicacion->psicologo_id !== (int) $user->id_use && ! $user->esSuperAdmin())) {
            return redirect()->route('admin.psicologia.maestros.publicaciones.index')
                ->with('error', 'Acceso denegado.');
        }

        $programas = Pnf::where('status_id', 1)->orderBy('nombre_prg')->get();

        return view('admin.psicologia.maestros.publicaciones.edit', compact('publicacion', 'programas'));
    }

    public function update(Request $request, $id)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        $publicacion = Publicacion::findById($id);

        if (! $publicacion || ((int) $publicacion->psicologo_id !== (int) $user->id_use && ! $user->esSuperAdmin())) {
            return redirect()->route('admin.psicologia.maestros.publicaciones.index')
                ->with('error', 'Acceso denegado.');
        }

        $validated = $request->validate([
            'titulo' => 'required|string|max:255',
            'contenido' => 'nullable|string',
            'alcance' => 'required|in:todos,mis_pacientes,programa_seccion',
            'prg_id' => 'nullable|required_if:alcance,programa_seccion|integer|exists:programa,id_prg',
            'seccion_pub' => 'nullable|string|max:50',
            'publicar_homepage' => 'nullable|boolean',
        ]);

        $alcance = $validated['alcance'];

        Publicacion::where('id', $id)->update([
            'titulo' => $validated['titulo'],
            'contenido' => $validated['contenido'] ?? '',
            'alcance' => $alcance,
            'prg_id' => $alcance === 'programa_seccion' ? (int) $validated['prg_id'] : null,
            'seccion_pub' => $alcance === 'programa_seccion' ? (trim((string) ($validated['seccion_pub'] ?? '')) ?: null) : null,
            'publicar_homepage' => $alcance !== 'mis_pacientes' && $request->boolean('publicar_homepage'),
        ]);

        return redirect()->route('admin.psicologia.maestros.publicaciones.index')
            ->with('success', 'Publicación actualizada exitosamente.');
    }

    public function destroy($id)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        $publicacion = Publicacion::findById($id);

        if (! $publicacion || ((int) $publicacion->psicologo_id !== (int) $user->id_use && ! $user->esSuperAdmin())) {
            return redirect()->route('admin.psicologia.maestros.publicaciones.index')
                ->with('error', 'Acceso denegado.');
        }

        Publicacion::desactivar($id);

        return redirect()->route('admin.psicologia.maestros.publicaciones.index')
            ->with('success', 'Publicación eliminada.');
    }

    public function preRegistrarTaller($id)
    {
        /** @var Usuario $user */
        $user = Auth::user();
        abort_if(! $user, 403);

        $publicacion = Publicacion::findById($id);
        if (! $publicacion || empty($publicacion->acb_id)) {
            return back()->with('error', 'Esta publicación no está asociada a un taller con pre-registro.');
        }

        if (! Schema::hasTable('bloque_actividad_bienestar') || ! Schema::hasTable('inscripcion_actividad_bienestar')) {
            return back()->with('error', 'El módulo unificado de talleres no está disponible todavía.');
        }

        if (! $user->per_id) {
            return back()->with('error', 'Tu usuario no tiene ficha de persona asociada para completar el pre-registro.');
        }

        $bloque = DB::table('bloque_actividad_bienestar')
            ->where('acb_id', $publicacion->acb_id)
            ->where('estado_bab', 'activo')
            ->whereNull('deleted_at')
            ->orderBy('id_bab')
            ->first();

        if (! $bloque) {
            return back()->with('error', 'Este taller no tiene un horario activo para pre-registro.');
        }

        $existente = DB::table('inscripcion_actividad_bienestar')
            ->where('bab_id', $bloque->id_bab)
            ->where('per_id', $user->per_id)
            ->first();

        if ($existente && $existente->estado_iab === 'inscrito' && $existente->deleted_at === null) {
            return back()->with('success', 'Ya tienes tu pre-registro confirmado para este taller.');
        }

        if ($bloque->cupo_maximo_bab) {
            $inscritosActuales = DB::table('inscripcion_actividad_bienestar')
                ->where('bab_id', $bloque->id_bab)
                ->where('estado_iab', 'inscrito')
                ->whereNull('deleted_at')
                ->count();

            if ($inscritosActuales >= (int) $bloque->cupo_maximo_bab) {
                return back()->with('error', 'Lo sentimos, los cupos disponibles para este taller ya están llenos.');
            }
        }

        if ($existente) {
            DB::table('inscripcion_actividad_bienestar')
                ->where('id_iab', $existente->id_iab)
                ->update([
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
                'bab_id' => $bloque->id_bab,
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

        return back()->with('success', '¡Pre-registro realizado! Quedaste anotado para asistir al taller.');
    }
}
