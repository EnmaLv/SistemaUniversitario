<?php

namespace App\Http\Controllers\salud;

use App\Http\Controllers\Controller;
use App\Models\salud\Cita;
use App\Models\salud\GrupoHorario;
use App\Models\salud\Horario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class GrupoHorarioController extends Controller
{
    public function index()
    {
        $userId = Auth::id();
        $grupos = GrupoHorario::obtenerConHorarios($userId);
        $tieneCitasPendientes = Horario::hasPendingCitas($userId);
        $lapsoActivo = Cita::lapsoActivo();
        $lapsosMap = DB::table('lapso_academico')
            ->whereNull('deleted_at')
            ->orderByDesc('fecha_inicio_laa')
            ->get()
            ->keyBy('id_laa');
        $lapsos = DB::table('lapso_academico')
            ->where('status_id', 1)
            ->whereNull('deleted_at')
            ->orderByDesc('es_actual_laa')
            ->orderByDesc('fecha_inicio_laa')
            ->get();

        return view('admin.psicologia.maestros.grupos_horarios.index', compact('grupos', 'tieneCitasPendientes', 'lapsoActivo', 'lapsosMap', 'lapsos'));
    }

    public function create()
    {
        if (Horario::hasPendingCitas(Auth::id())) {
            return redirect()->route('admin.psicologia.maestros.grupos_horarios.index')->with('error', 'No puedes modificar grupos de horarios mientras tengas citas pendientes o confirmadas.');
        }

        $lapsoActivo = Cita::lapsoActivo();
        $lapsos = DB::table('lapso_academico')
            ->where('status_id', 1)
            ->whereNull('deleted_at')
            ->orderByDesc('es_actual_laa')
            ->orderByDesc('fecha_inicio_laa')
            ->get();

        return view('admin.psicologia.maestros.grupos_horarios.create', compact('lapsoActivo', 'lapsos'));
    }

    public function store(Request $request)
    {
        $userId = Auth::id();

        if (Horario::hasPendingCitas($userId)) {
            return redirect()->route('admin.psicologia.maestros.grupos_horarios.index')->with('error', 'No puedes modificar grupos de horarios mientras tengas citas pendientes o confirmadas.');
        }

        $request->validate([
            'nombre' => 'required|string|max:255',
            'laa_id' => 'nullable|integer|exists:lapso_academico,id_laa',
        ]);

        if (GrupoHorario::existeNombre($userId, $request->nombre)) {
            return redirect()->route('admin.psicologia.maestros.grupos_horarios.index')
                ->with('error', 'Ya existe un grupo con ese nombre. Usa un nombre diferente.');
        }

        if (!Horario::hasBloques($userId)) {
            return redirect()->route('admin.psicologia.maestros.grupos_horarios.index')
                ->with('error', 'No puedes crear un grupo sin bloques. Agrega al menos un bloque de horario primero.');
        }

        $lapsoActivo = Cita::lapsoActivo();
        $laaId = $request->filled('laa_id') ? (int) $request->input('laa_id') : ($lapsoActivo->id_laa ?? null);

        $grupoId = GrupoHorario::crear([
            'psicologo_use_id' => $userId,
            'nombre_gha' => $request->nombre,
            'status_id' => GrupoHorario::STATUS_INACTIVE,
        ]);

        if ($grupoId && $laaId) {
            DB::table('grupo_horario_atencion')
                ->where('id_gha', $grupoId)
                ->update(['laa_id' => $laaId]);
        }

        return redirect()->route('admin.psicologia.maestros.grupos_horarios.index')
            ->with('success', 'Grupo de horario creado correctamente.');
    }

    public function show($id)
    {
        $grupoHorario = GrupoHorario::obtenerPorId($id);
        if (!$grupoHorario || (int) $grupoHorario->psicologo_use_id !== (int) Auth::id()) {
            abort(403, 'No autorizado.');
        }

        if ($grupoHorario->deleted_at !== null) {
            return redirect()->route('admin.psicologia.maestros.grupos_horarios.index')->with('error', 'Este grupo ha sido eliminado.');
        }

        $dias = Horario::diasSemana();
        $horarios = Horario::obtenerPorGrupo($grupoHorario->id_gha);

        $horariosPorDia = [];
        foreach ($dias as $dia) {
            $horariosPorDia[$dia] = $horarios->where('dia_hpr', $dia);
        }

        $tieneCitasPendientes = Horario::hasPendingCitas(Auth::id());

        return view('admin.psicologia.maestros.grupos_horarios.show', compact('grupoHorario', 'horarios', 'horariosPorDia', 'dias', 'tieneCitasPendientes'));
    }

    public function edit($id)
    {
        $grupoHorario = GrupoHorario::obtenerPorId($id);
        if (!$grupoHorario || (int) $grupoHorario->psicologo_use_id !== (int) Auth::id()) {
            abort(403, 'No autorizado.');
        }

        if ($grupoHorario->deleted_at !== null) {
            return redirect()->route('admin.psicologia.maestros.grupos_horarios.index')->with('error', 'Este grupo ha sido eliminado.');
        }

        if (Horario::hasPendingCitas(Auth::id())) {
            return redirect()->route('admin.psicologia.maestros.grupos_horarios.index')->with('error', 'No puedes modificar grupos de horarios mientras tengas citas pendientes o confirmadas.');
        }

        $lapsos = DB::table('lapso_academico')
            ->where('status_id', 1)
            ->whereNull('deleted_at')
            ->orderByDesc('es_actual_laa')
            ->orderByDesc('fecha_inicio_laa')
            ->get();

        return view('admin.psicologia.maestros.grupos_horarios.edit', compact('grupoHorario', 'lapsos'));
    }

    public function update(Request $request, $id)
    {
        $userId = Auth::id();
        $grupoHorario = GrupoHorario::obtenerPorId($id);
        if (!$grupoHorario || (int) $grupoHorario->psicologo_use_id !== (int) $userId) {
            abort(403, 'No autorizado.');
        }

        if ($grupoHorario->deleted_at !== null) {
            return redirect()->route('admin.psicologia.maestros.grupos_horarios.index')->with('error', 'Este grupo ha sido eliminado.');
        }

        if (Horario::hasPendingCitas($userId)) {
            return redirect()->route('admin.psicologia.maestros.grupos_horarios.index')->with('error', 'No puedes modificar grupos de horarios mientras tengas citas pendientes o confirmadas.');
        }

        $request->validate([
            'nombre' => 'required|string|max:255',
            'laa_id' => 'nullable|integer|exists:lapso_academico,id_laa',
        ]);

        if (GrupoHorario::existeNombre($userId, $request->nombre, $grupoHorario->id_gha)) {
            return redirect()->route('admin.psicologia.maestros.grupos_horarios.index')
                ->with('error', 'Ya existe otro grupo con ese nombre. Cambia el nombre.');
        }

        GrupoHorario::actualizar($grupoHorario->id_gha, [
            'nombre_gha' => $request->nombre,
        ]);

        if ($request->has('laa_id')) {
            DB::table('grupo_horario_atencion')
                ->where('id_gha', $grupoHorario->id_gha)
                ->update(['laa_id' => $request->filled('laa_id') ? (int) $request->input('laa_id') : null]);
        }

        return redirect()->route('admin.psicologia.maestros.grupos_horarios.index')
            ->with('success', 'Grupo de horario actualizado correctamente.');
    }

    public function destroy(Request $request, $id)
    {
        $grupoHorario = GrupoHorario::obtenerPorId($id);
        if (!$grupoHorario || (int) $grupoHorario->psicologo_use_id !== (int) Auth::id()) {
            abort(403, 'No autorizado.');
        }

        if ($grupoHorario->deleted_at !== null) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'message' => 'Este grupo ya ha sido eliminado.'], 400);
            }
            return redirect()->route('admin.psicologia.maestros.grupos_horarios.index')->with('error', 'Este grupo ya ha sido eliminado.');
        }

        if (Horario::hasPendingCitas(Auth::id())) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'message' => 'No puedes modificar grupos de horarios mientras tengas citas pendientes o confirmadas.'], 400);
            }
            return redirect()->route('admin.psicologia.maestros.grupos_horarios.index')->with('error', 'No puedes modificar grupos de horarios mientras tengas citas pendientes o confirmadas.');
        }

        GrupoHorario::eliminar($id);

        if ($request->wantsJson() || $request->ajax()) {
            session()->flash('success', 'Grupo de horario eliminado correctamente.');
            return response()->json([
                'status' => 'success',
                'message' => 'Grupo de horario eliminado correctamente.'
            ], 200);
        }

        return redirect()->route('admin.psicologia.maestros.grupos_horarios.index')
            ->with('success', 'Grupo de horario eliminado correctamente.');
    }

    public function storeFromHorarios(Request $request)
    {
        $rules = [
            'action' => 'required|in:update,create',
            'laa_id' => 'nullable|integer|exists:lapso_academico,id_laa',
        ];

        if ($request->input('action') === 'create') {
            $rules['nombre'] = 'required|string|max:255';
        } else {
            $rules['nombre'] = 'nullable|string|max:255';
        }

        $request->validate($rules);

        $userId = Auth::id();
        $action = $request->input('action');
        $nombre = $request->input('nombre');

        if (Horario::hasPendingCitas($userId)) {
            return redirect()->route('admin.psicologia.maestros.horarios.index')->with('error', 'No puedes cambiar el grupo de horarios mientras tengas citas pendientes.');
        }

        try {
            $message = GrupoHorario::crearDesdeHorarios($userId, $action, $nombre);
            $lapsoActivo = Cita::lapsoActivo();
            $laaId = $request->filled('laa_id') ? (int) $request->input('laa_id') : ($lapsoActivo->id_laa ?? null);

            if ($laaId) {
                $grupoTarget = GrupoHorario::obtenerActivoPorPsicologo($userId);
                if ($grupoTarget) {
                    DB::table('grupo_horario_atencion')
                        ->where('id_gha', $grupoTarget->id_gha)
                        ->update(['laa_id' => $laaId]);
                }
            }

            return redirect()->route('admin.psicologia.maestros.horarios.index')->with('success', $message);
        } catch (\Exception $e) {
            return redirect()->route('admin.psicologia.maestros.horarios.index')->with('error', \App\Support\Seguridad\MensajeError::de($e));
        }
    }

    public function activate(Request $request, $id)
    {
        $grupoHorario = GrupoHorario::obtenerPorId($id);
        if (!$grupoHorario || (int) $grupoHorario->psicologo_use_id !== (int) Auth::id()) {
            abort(403, 'No autorizado.');
        }

        if ($grupoHorario->deleted_at !== null) {
            if ($request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Este grupo ha sido eliminado.'
                ], 400);
            }

            return redirect()->route('admin.psicologia.maestros.grupos_horarios.index')->with('error', 'Este grupo ha sido eliminado.');
        }

        if (Horario::hasPendingCitas(Auth::id())) {
            if ($request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No puedes cambiar o activar otro grupo de horarios mientras tengas citas pendientes o confirmadas.'
                ], 400);
            }

            return redirect()->route('admin.psicologia.maestros.grupos_horarios.index')->with('error', 'No puedes cambiar o activar otro grupo de horarios mientras tengas citas pendientes o confirmadas.');
        }

        $count = DB::table('horario_profesional')
            ->where('gha_id', $id)
            ->whereNull('deleted_at')
            ->count();
        if ($count < 2) {
            if ($request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No puedes activar un grupo con menos de dos bloques de horario.'
                ], 400);
            }
            return redirect()->route('admin.psicologia.maestros.grupos_horarios.index')->with('error', 'No puedes activar un grupo con menos de dos bloques de horario.');
        }

        GrupoHorario::activate($id);

        if ($request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Grupo de horario activado correctamente.'
            ], 200);
        }

        return redirect()->route('admin.psicologia.maestros.grupos_horarios.index')
            ->with('success', 'Grupo de horario activado correctamente.');
    }

    public function deactivate(Request $request, $id)
    {
        $grupoHorario = GrupoHorario::obtenerPorId($id);
        if (!$grupoHorario || (int) $grupoHorario->psicologo_use_id !== (int) Auth::id()) {
            abort(403, 'No autorizado.');
        }

        if ($grupoHorario->deleted_at !== null) {
            if ($request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Este grupo ha sido eliminado.'
                ], 400);
            }

            return redirect()->route('admin.psicologia.maestros.grupos_horarios.index')->with('error', 'Este grupo ha sido eliminado.');
        }

        if (Horario::hasPendingCitas(Auth::id())) {
            if ($request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No puedes cambiar o desactivar el grupo de horarios mientras tengas citas pendientes o confirmadas.'
                ], 400);
            }

            return redirect()->route('admin.psicologia.maestros.grupos_horarios.index')->with('error', 'No puedes cambiar o desactivar el grupo de horarios mientras tengas citas pendientes o confirmadas.');
        }

        GrupoHorario::deactivate($id);

        if ($request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Grupo de horario desactivado correctamente.'
            ], 200);
        }

        return redirect()->route('admin.psicologia.maestros.grupos_horarios.index')
            ->with('success', 'Grupo de horario desactivado correctamente.');
    }
}
