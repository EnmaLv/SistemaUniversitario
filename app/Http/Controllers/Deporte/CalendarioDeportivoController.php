<?php

namespace App\Http\Controllers\Deporte;

use App\Http\Controllers\Controller;
use App\Models\Bienestar\TipoActividadBienestar;
use App\Models\Deporte\DeporteActividad;
use App\Models\Deporte\DeporteCalendario;
use App\Models\Deporte\DeporteEspacio;
use App\Models\Deporte\DeporteHorario;
use App\Models\Deporte\SesionAsistencia;
use App\Models\Pnf;
use App\Support\Deportes\SedesDeporte;
use App\Support\Deportes\ServicioActividades;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CalendarioDeportivoController extends Controller
{
    public function index(Request $request)
    {
        $buscar = trim((string) $request->input('q', ''));
        $estado = (string) $request->input('estado', '1');
        $tipo = (string) $request->input('tipo', '');

        $actividades = DeporteCalendario::query()
            ->actividades()
            ->with([
                'sede',
                'programa',
                'lapso',
                'tipoActividad',
                'horarios' => fn ($q) => $q
                    ->where('estado_bab', '!=', DeporteHorario::ESTADO_CANCELADO)
                    ->with(['actividad', 'espacio', 'detalleDeporte']),
            ])
            ->when($buscar !== '', fn ($q) => $q->where(fn ($s) => $s
                ->whereRaw('LOWER(nombre_acb) LIKE ?', ['%' . mb_strtolower($buscar) . '%'])
                ->orWhereRaw('LOWER(seccion_acb) LIKE ?', ['%' . mb_strtolower($buscar) . '%'])))
            ->when(in_array($estado, ['1', '2'], true), fn ($q) => $q->where('status_id', (int) $estado))
            ->when(in_array($tipo, [DeporteCalendario::TIPO_ESPORADICA, DeporteCalendario::TIPO_RECURRENTE], true), fn ($q) => $q->where('tipo_acb', $tipo))
            ->orderByDesc('fecha_inicio_acb')
            ->orderByDesc('id_acb')
            ->paginate(10)
            ->withQueryString();

        return view('admin.deportes.calendarios.index', compact('actividades', 'buscar', 'estado', 'tipo'));
    }

    public function create()
    {
        return view('admin.deportes.calendarios.form', $this->datosFormulario(null));
    }

    public function store(Request $request)
    {
        $actividad = ServicioActividades::guardar(
            $this->validar($request),
            ServicioActividades::bloquesDesdeFormulario($request->input('bloques', []))
        );

        return redirect()->route('admin.deportes.calendarios.show', $actividad->id_acb)
            ->with('success', 'Actividad registrada. Ya aparece en los horarios y, el día del evento, en la lista de asistencia.');
    }

    public function show(DeporteCalendario $calendario)
    {
        if ($calendario->esTorneo()) {
            $torneo = $calendario->horarios()->with('torneos')->get()->pluck('torneos')->flatten()->first();

            if ($torneo) {
                return redirect()->route('admin.deportes.torneos.show', $torneo->id_tde);
            }
        }

        $calendario->load(['sede', 'programa', 'lapso', 'tipoActividad', 'coordinador.persona']);

        $bloques = $calendario->horarios()
            ->with(['actividad', 'espacio', 'detalleDeporte'])
            ->withCount(['inscripcionesVigentes as inscritos_count'])
            ->orderBy('hora_inicio_bab')
            ->orderBy('id_bab')
            ->get();

        $hoy = Carbon::today();
        $pasadas = array_reverse($calendario->fechasEntre($calendario->fecha_inicio_acb, $hoy));
        $proximas = $calendario->fechasEntre($hoy->copy()->addDay(), $calendario->fechaFinEfectiva());

        $sesiones = SesionAsistencia::query()
            ->whereIn('bab_id', $bloques->pluck('id_bab')->all() ?: [0])
            ->withCount(['asistencias as presentes_count' => fn ($q) => $q->where('estado_aab', 'presente')])
            ->get()
            ->keyBy(fn ($sesion) => $sesion->bab_id . '|' . $sesion->fecha_sab->toDateString());

        return view('admin.deportes.calendarios.show', [
            'actividad'   => $calendario,
            'bloques'     => $bloques,
            'pasadas'     => array_slice($pasadas, 0, 10),
            'proximas'    => array_slice($proximas, 0, 6),
            'totalFechas' => count($calendario->fechas()),
            'sesiones'    => $sesiones,
        ]);
    }

    public function edit(DeporteCalendario $calendario)
    {
        abort_if($calendario->esTorneo(), 404);

        return view('admin.deportes.calendarios.form', $this->datosFormulario($calendario));
    }

    public function update(Request $request, DeporteCalendario $calendario)
    {
        abort_if($calendario->esTorneo(), 404);

        ServicioActividades::guardar(
            $this->validar($request, $calendario),
            ServicioActividades::bloquesDesdeFormulario($request->input('bloques', [])),
            $calendario
        );

        return redirect()->route('admin.deportes.calendarios.show', $calendario->id_acb)->with('success', 'Actividad actualizada correctamente.');
    }

    public function destroy(Request $request, DeporteCalendario $calendario)
    {
        if ($calendario->esTorneo()) {
            return back()->with('error', 'Los torneos se cancelan desde su propia pantalla, cambiando su estado.');
        }

        ServicioActividades::cancelar($calendario, $request->input('motivo'));

        return redirect()->route('admin.deportes.calendarios.index')->with('success', 'Actividad cancelada. Sus espacios quedaron libres y se conserva su historial.');
    }

    public function activar(DeporteCalendario $calendario)
    {
        if ($calendario->esTorneo()) {
            return back()->with('error', 'Los torneos se reactivan desde su propia pantalla.');
        }

        ServicioActividades::activar($calendario);

        return redirect()->route('admin.deportes.calendarios.index')->with('success', 'Actividad activada nuevamente.');
    }

    public function cartelPdf(DeporteCalendario $calendario)
    {
        $calendario->load(['sede', 'programa']);

        $bloques = $calendario->horarios()
            ->with(['actividad', 'espacio', 'detalleDeporte'])
            ->where('estado_bab', '!=', DeporteHorario::ESTADO_CANCELADO)
            ->withCount(['inscripcionesVigentes as inscritos_count'])
            ->orderBy('hora_inicio_bab')
            ->get();

        abort_if($bloques->isEmpty(), 404);

        $torneo = $calendario->esTorneo() ? $bloques->first()->torneos()->latest('id_tde')->first() : null;

        $pdf = Pdf::loadView('admin.deportes.carteles.pdf', [
            'actividad' => $calendario,
            'bloques'   => $bloques,
            'torneo'    => $torneo,
        ]);
        \App\Services\FormatoDocumentoService::prepararPdf($pdf, 'deportes_cartel');

        return $pdf->stream('cartel_actividad_' . $calendario->id_acb . '.pdf');
    }

    private function datosFormulario(?DeporteCalendario $actividad): array
    {
        $bloques = $actividad
            ? $actividad->horarios()
                ->with('detalleDeporte')
                ->where('estado_bab', '!=', DeporteHorario::ESTADO_CANCELADO)
                ->orderBy('hora_inicio_bab')
                ->orderBy('id_bab')
                ->get()
            : collect();

        $disciplinas = DeporteActividad::query()
            ->where(fn ($q) => $q->where('status_id', 1)->orWhereIn('id_acd', $bloques->pluck('acd_id')->filter()->all() ?: [0]))
            ->orderBy('nombre_acd')
            ->get(['id_acd', 'nombre_acd']);

        $espacios = DeporteEspacio::query()
            ->with('sede')
            ->where(fn ($q) => $q->where('status_id', 1)->orWhereIn('id_epd', $bloques->pluck('epd_id')->filter()->all() ?: [0]))
            ->orderBy('nombre_epd')
            ->get(['id_epd', 'nombre_epd', 'sed_id']);

        $programas = Pnf::query()->where('status_id', 1)->orderBy('nombre_prg')->get(['id_prg', 'nombre_prg']);
        $lapsos = ServicioActividades::lapsosActivos();
        $lapsoActivo = ServicioActividades::lapsoActivo();
        $tiposActividad = TipoActividadBienestar::deModulo('deporte')->where('codigo_tab', '!=', 'torneo')->values();

        $bloquesIniciales = old('bloques', $bloques->map(fn (DeporteHorario $bloque) => [
            'id'          => $bloque->id_bab,
            'acd_id'      => $bloque->acd_id,
            'epd_id'      => $bloque->epd_id,
            'hora_inicio' => $bloque->horaInicio(),
            'hora_fin'    => $bloque->horaFin(),
            'cupo'        => $bloque->cupo_maximo_bab,
        ])->values()->all());

        if ($bloquesIniciales === []) {
            $bloquesIniciales = [['id' => null, 'acd_id' => '', 'epd_id' => '', 'hora_inicio' => '', 'hora_fin' => '', 'cupo' => '']];
        }

        return [
            'actividad'        => $actividad,
            'disciplinas'      => $disciplinas,
            'espacios'         => $espacios,
            'programas'        => $programas,
            'lapsos'           => $lapsos,
            'lapsoActivo'      => $lapsoActivo,
            'tiposActividad'   => $tiposActividad,
            'alcances'         => DeporteCalendario::ALCANCES,
            'sedes'            => SedesDeporte::opciones(),
            'bloquesIniciales' => array_values($bloquesIniciales),
        ];
    }

    private function validar(Request $request, ?DeporteCalendario $actividad = null): array
    {
        $validado = $request->validate([
            'nombre_cld'            => ['required', 'string', 'max:255'],
            'descripcion_cld'       => ['nullable', 'string', 'max:2000'],
            'tipo_cld'              => ['required', Rule::in([DeporteCalendario::TIPO_ESPORADICA, DeporteCalendario::TIPO_RECURRENTE])],
            'tab_id'                => ['nullable', 'integer', Rule::exists('tipo_actividad_bienestar', 'id_tab')->whereNull('deleted_at')],
            'laa_id'                => ['nullable', 'integer', Rule::exists('lapso_academico', 'id_laa')->where('status_id', 1)->whereNull('deleted_at')],
            'fecha'                 => ['nullable', 'date'],
            'fecha_inicio_cld'      => ['nullable', 'date'],
            'fecha_fin_cld'         => ['nullable', 'date'],
            'dias'                  => ['nullable', 'array'],
            'dias.*'                => ['string', Rule::in(DeporteCalendario::DIAS)],
            'seccion_cld'           => ['nullable', 'string', 'max:50'],
            'prg_id'                => ['nullable', 'integer', Rule::exists('programa', 'id_prg')->whereNull('deleted_at')],
            'con_inscripcion_cld'   => ['nullable', 'boolean'],
            'publicar_homepage_acb' => ['nullable', 'boolean'],
            'alcance_acb'           => ['nullable', 'string', Rule::in(array_keys(DeporteCalendario::ALCANCES))],
            'sed_id'                => ['nullable', 'integer'],
            'bloques'               => ['required', 'array', 'min:1'],
        ], [
            'nombre_cld.required' => 'Escribe el nombre de la actividad.',
            'tipo_cld.required'   => 'Elige si la actividad ocurre una sola vez o se repite cada semana.',
            'bloques.required'    => 'Agrega al menos un bloque: disciplina, espacio y hora.',
            'prg_id.exists'       => 'El PNF elegido no es válido.',
            'laa_id.exists'       => 'El lapso académico elegido no es válido o no está activo.',
        ]);

        $validado['con_inscripcion_cld'] = $request->boolean('con_inscripcion_cld');
        $validado['publicar_homepage_acb'] = $request->boolean('publicar_homepage_acb');
        $validado['sed_id'] = SedesDeporte::resolver($validado['sed_id'] ?? $actividad?->sed_id);

        return $validado;
    }
}
