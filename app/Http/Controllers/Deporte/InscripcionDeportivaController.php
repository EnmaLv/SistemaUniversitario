<?php

namespace App\Http\Controllers\Deporte;

use App\Http\Controllers\Controller;
use App\Models\Bienestar\ActividadBienestar;
use App\Models\Bienestar\PreinscripcionExternaActividad;
use App\Models\Deporte\DeporteCalendario;
use App\Models\Deporte\DeporteHorario;
use App\Models\Deporte\InscripcionDeportiva;
use App\Support\Cuentas\Cedula;
use App\Support\Deportes\ServicioInscripcion;
use Carbon\Carbon;
use Illuminate\Http\Request;

class InscripcionDeportivaController extends Controller
{
    public function index(Request $request)
    {
        $actividades = DeporteCalendario::query()
            ->actividades()
            ->with([
                'programa',
                'horarios' => fn ($q) => $q->vigentes()
                    ->with(['actividad', 'espacio', 'detalleDeporte'])
                    ->withCount(['inscripcionesVigentes as inscritos_count'])
                    ->orderBy('hora_inicio_bab'),
            ])
            ->where('status_id', 1)
            ->where('con_inscripcion_acb', true)
            ->where('fecha_fin_acb', '>=', Carbon::today()->subDays(30)->toDateString())
            ->orderBy('fecha_inicio_acb')
            ->get()
            ->filter(fn ($actividad) => $actividad->horarios->isNotEmpty())
            ->values();

        $bloque = null;
        $inscripciones = collect();
        $bloqueId = $request->integer('bab_id') ?: $request->integer('hde_id');

        if ($bloqueId) {
            $bloque = DeporteHorario::query()
                ->with(['calendario.programa', 'actividad', 'espacio', 'detalleDeporte', 'torneos'])
                ->find($bloqueId);
        }

        if ($bloque && ! $bloque->esDeTorneo()) {
            $inscripciones = $bloque->inscripciones()
                ->with(['persona.perfil', 'registradoPor.persona'])
                ->orderByRaw("CASE WHEN estado_iab = 'retirado' THEN 1 ELSE 0 END")
                ->orderBy('fecha_registro_iab')
                ->orderBy('id_iab')
                ->get();
        }

        $modDeporteId = ActividadBienestar::moduloIdPorClave('deporte');

        $preinscripciones = PreinscripcionExternaActividad::query()
            ->with([
                'actividadBienestar' => fn ($q) => $q->todasLasSedes(),
                'bloque.detalleDeporte.actividadDeportiva',
                'personaGenerada',
            ])
            ->whereHas('actividadBienestar', fn ($q) => $q
                ->where('status_id', 1)
                ->when($modDeporteId !== null, fn ($m) => $m->where('mod_id', $modDeporteId)))
            ->when($bloque, fn ($q) => $q
                ->where('acb_id', $bloque->acb_id)
                ->where(fn ($sub) => $sub->where('bab_id', $bloque->id_bab)->orWhereNull('bab_id')))
            ->orderByRaw("CASE WHEN estado_pea = 'pendiente' THEN 0 WHEN estado_pea = 'confirmada' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')
            ->get();

        return view('admin.deportes.inscripciones.index', compact('actividades', 'bloque', 'inscripciones', 'preinscripciones'));
    }

    public function buscarPersona(Request $request)
    {
        $cedula = (string) $request->query('cedula', '');

        if (Cedula::normalizar($cedula) === null) {
            return response()->json(['encontrada' => false, 'mensaje' => 'La cédula no es válida. Escríbela solo con números.'], 422);
        }

        $persona = ServicioInscripcion::buscarPersona($cedula);

        if (! $persona) {
            return response()->json(['encontrada' => false, 'mensaje' => 'No hay ninguna persona registrada con esa cédula.'], 404);
        }

        $persona->loadMissing(['perfil', 'sede']);

        return response()->json([
            'encontrada' => true,
            'persona'    => [
                'cedula' => $persona->cedula_per,
                'nombre' => ServicioInscripcion::nombre($persona),
                'perfil' => $persona->perfil?->nombre_perfil,
                'sede'   => $persona->sede?->nombre_sed,
                'activa' => (int) $persona->status_id === 1,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validado = $request->validate([
            'cedula'            => ['required', 'string', 'max:20'],
            'hde_id'            => ['nullable', 'integer', 'required_without:bab_id'],
            'bab_id'            => ['nullable', 'integer', 'required_without:hde_id'],
            'observaciones_ide' => ['nullable', 'string', 'max:1000'],
        ], [
            'cedula.required'         => 'Escribe la cédula de la persona que quieres inscribir.',
            'hde_id.required_without' => 'Primero elige la actividad y el bloque donde se inscribe.',
            'bab_id.required_without' => 'Primero elige la actividad y el bloque donde se inscribe.',
        ]);

        $bloqueId = (int) ($validado['bab_id'] ?? $validado['hde_id']);
        $bloque = DeporteHorario::query()->findOrFail($bloqueId);
        $inscripcion = ServicioInscripcion::inscribir($bloque, $validado['cedula'], $validado['observaciones_ide'] ?? null);
        $inscripcion->load('persona');

        return redirect()->route('admin.deportes.inscripciones.index', ['hde_id' => $bloque->id_bab])
            ->with('success', ServicioInscripcion::nombre($inscripcion->persona) . ' quedó inscrito(a).');
    }

    public function destroy(InscripcionDeportiva $inscripcion)
    {
        if (! $inscripcion->estaVigente()) {
            return back()->with('error', 'La inscripción ya estaba retirada.');
        }

        ServicioInscripcion::retirar($inscripcion);

        return redirect()->route('admin.deportes.inscripciones.index', ['hde_id' => $inscripcion->bab_id])
            ->with('success', 'Inscripción retirada. El cupo quedó libre.');
    }

    public function confirmarPreinscripcion(PreinscripcionExternaActividad $preinscripcion)
    {
        $inscripcion = ServicioInscripcion::confirmarPreinscripcion($preinscripcion);

        return redirect()->route('admin.deportes.inscripciones.index', ['hde_id' => $inscripcion->bab_id])
            ->with('success', $preinscripcion->nombreCompleto() . ' fue confirmado(a) e inscrito(a) en la actividad.');
    }

    public function descartarPreinscripcion(PreinscripcionExternaActividad $preinscripcion)
    {
        ServicioInscripcion::descartarPreinscripcion($preinscripcion);

        $params = $preinscripcion->bab_id ? ['hde_id' => $preinscripcion->bab_id] : [];

        return redirect()->route('admin.deportes.inscripciones.index', $params)
            ->with('success', 'Preinscripción externa de ' . $preinscripcion->nombreCompleto() . ' descartada.');
    }
}
