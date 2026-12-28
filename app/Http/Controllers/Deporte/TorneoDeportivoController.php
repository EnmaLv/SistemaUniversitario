<?php

namespace App\Http\Controllers\Deporte;

use App\Http\Controllers\Controller;
use App\Models\Bienestar\PersonaUniversidadExterna;
use App\Models\Deporte\DeporteActividad;
use App\Models\Deporte\DeporteCalendario;
use App\Models\Deporte\DeporteEspacio;
use App\Models\Deporte\DeporteHorario;
use App\Models\Deporte\EquipoTorneo;
use App\Models\Deporte\IntegranteEquipo;
use App\Models\Deporte\TorneoDeportivo;
use App\Models\Pnf;
use App\Models\Universidad;
use App\Support\Auditoria\Bitacora;
use App\Support\Deportes\ImportadorDelegacionTorneo;
use App\Support\Deportes\SedesDeporte;
use App\Support\Deportes\ServicioActividades;
use App\Support\Deportes\ServicioInscripcion;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class TorneoDeportivoController extends Controller
{
    public function index(Request $request)
    {
        $buscar = trim((string) $request->input('q', ''));
        $estado = (string) $request->input('estado', '');

        $torneos = TorneoDeportivo::query()
            ->with(['horario.actividad', 'horario.espacio', 'horario.calendario.lapso', 'horario.detalleDeporte'])
            ->withCount('equipos')
            ->when($buscar !== '', fn ($q) => $q->whereRaw('LOWER(nombre_tde) LIKE ?', ['%' . mb_strtolower($buscar) . '%']))
            ->when(array_key_exists($estado, TorneoDeportivo::ESTADOS), fn ($q) => $q->where('estado_tde', $estado))
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        $participantes = DB::table('integrante_equipo_deporte as i')
            ->join('equipo_torneo_deportivo as e', 'e.id_etd', '=', 'i.etd_id')
            ->whereIn('e.tde_id', $torneos->pluck('id_tde')->all() ?: [0])
            ->whereNull('i.deleted_at')
            ->whereNull('e.deleted_at')
            ->groupBy('e.tde_id')
            ->selectRaw('e.tde_id, COUNT(*) AS total')
            ->pluck('total', 'tde_id');

        return view('admin.deportes.torneos.index', compact('torneos', 'buscar', 'estado', 'participantes'));
    }

    public function create()
    {
        return view('admin.deportes.torneos.form', $this->datosFormulario(null));
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);

        $torneo = DB::transaction(function () use ($datos) {
            $actividad = ServicioActividades::guardar($this->cabecera($datos), [$this->bloque($datos)]);

            return TorneoDeportivo::create([
                'nombre_tde'      => $datos['nombre_tde'],
                'descripcion_tde' => $datos['descripcion_tde'] ?? null,
                'modalidad_tde'   => $datos['modalidad_tde'] ?? null,
                'estado_tde'      => TorneoDeportivo::ESTADO_ABIERTO,
                'bab_id'          => $actividad->horarios->first()->id_bab,
                'use_id'          => Auth::id(),
                'status_id'       => 1,
            ]);
        });

        return redirect()->route('admin.deportes.torneos.show', $torneo->id_tde)->with('success', 'Torneo registrado. Ahora agrega los equipos y sus integrantes por cédula o importa delegaciones externas.');
    }

    public function show(TorneoDeportivo $torneo)
    {
        $torneo->load([
            'horario.actividad',
            'horario.espacio',
            'horario.detalleDeporte',
            'horario.calendario.sede',
            'horario.calendario.lapso',
            'coordinador.persona',
            'equipos' => fn ($q) => $q->orderBy('nombre_equipo_etd'),
            'equipos.programa',
            'equipos.universidad',
            'equipos.integrantes.persona',
        ]);

        $programas = Pnf::query()->where('status_id', 1)->orderBy('nombre_prg')->get(['id_prg', 'nombre_prg']);
        $universidades = Universidad::query()->where('status_id', 1)->orderBy('nombre_uni')->get(['id_uni', 'nombre_uni', 'siglas_uni']);
        $participantes = $torneo->equipos->sum(fn ($equipo) => $equipo->integrantes->count());

        $idsPersonas = $torneo->equipos
            ->flatMap(fn ($eq) => $eq->integrantes->pluck('per_id'))
            ->unique()
            ->values()
            ->all();

        $externosPorPersona = $idsPersonas !== []
            ? PersonaUniversidadExterna::query()
                ->with('universidad')
                ->whereIn('per_id', $idsPersonas)
                ->get()
                ->keyBy('per_id')
            : collect();

        $sesionAbiertaHoy = $torneo->horario
            ? \App\Models\Deporte\SesionAsistencia::query()->todasLasSedes()
                ->where('bab_id', $torneo->horario->id_bab)
                ->where('cerrada_sab', false)
                ->orderByDesc('fecha_sab')
                ->first()
            : null;

        return view('admin.deportes.torneos.show', compact('torneo', 'programas', 'universidades', 'participantes', 'externosPorPersona', 'sesionAbiertaHoy'));
    }

    public function edit(TorneoDeportivo $torneo)
    {
        if (! $torneo->estaVigente()) {
            return redirect()->route('admin.deportes.torneos.show', $torneo->id_tde)->with('error', 'No se puede editar un torneo finalizado o cancelado.');
        }

        return view('admin.deportes.torneos.form', $this->datosFormulario($torneo));
    }

    public function update(Request $request, TorneoDeportivo $torneo)
    {
        if (! $torneo->estaVigente()) {
            return back()->with('error', 'No se puede editar un torneo finalizado o cancelado.');
        }

        $torneo->load('horario.calendario');
        $bloque = $torneo->horario;
        $actividad = $bloque?->calendario;

        abort_unless($bloque && $actividad && $actividad->esTorneo(), 404);

        $datos = $this->validar($request, $actividad);

        DB::transaction(function () use ($datos, $torneo, $bloque, $actividad) {
            ServicioActividades::guardar($this->cabecera($datos), [$this->bloque($datos, $bloque->id_bab)], $actividad);

            $torneo->update([
                'nombre_tde'      => $datos['nombre_tde'],
                'descripcion_tde' => $datos['descripcion_tde'] ?? null,
                'modalidad_tde'   => $datos['modalidad_tde'] ?? null,
            ]);
        });

        return redirect()->route('admin.deportes.torneos.show', $torneo->id_tde)->with('success', 'Torneo actualizado correctamente.');
    }

    public function updateEstado(Request $request, TorneoDeportivo $torneo)
    {
        $validado = $request->validate([
            'estado_tde' => ['required', Rule::in(array_keys(TorneoDeportivo::ESTADOS))],
        ]);

        if (! $torneo->estaVigente()) {
            return back()->with('error', 'El torneo ya está ' . mb_strtolower($torneo->estadoLegible()) . ' y no puede cambiar de estado.');
        }

        $anterior = $torneo->estado_tde;

        DB::transaction(function () use ($torneo, $validado) {
            $torneo->update(['estado_tde' => $validado['estado_tde']]);

            $estadoBloque = match ($validado['estado_tde']) {
                TorneoDeportivo::ESTADO_CANCELADO  => DeporteHorario::ESTADO_CANCELADO,
                TorneoDeportivo::ESTADO_FINALIZADO => DeporteHorario::ESTADO_COMPLETADO,
                default                            => DeporteHorario::ESTADO_ACTIVO,
            };

            DeporteHorario::query()->whereKey($torneo->bab_id)->first()?->update([
                'estado_bab'             => $estadoBloque,
                'motivo_cancelacion_bab' => $estadoBloque === DeporteHorario::ESTADO_CANCELADO ? 'Torneo cancelado.' : null,
            ]);
        });

        Bitacora::registrar(
            accion: 'cambio_estado_torneo',
            modulo: 'deporte',
            tablaAfectada: 'torneo_deportivo',
            registroId: $torneo->id_tde,
            datosAnteriores: ['estado_tde' => $anterior],
            datosModificados: ['estado_tde' => $validado['estado_tde']],
        );

        return back()->with('success', 'Estado del torneo actualizado a "' . $torneo->estadoLegible() . '".');
    }

    public function cartelPdf(TorneoDeportivo $torneo)
    {
        $torneo->load(['horario.actividad', 'horario.espacio', 'horario.detalleDeporte', 'horario.calendario.sede', 'equipos']);

        abort_unless($torneo->horario && $torneo->horario->calendario, 404);

        $pdf = Pdf::loadView('admin.deportes.carteles.pdf', [
            'actividad' => $torneo->horario->calendario,
            'bloques'   => collect([$torneo->horario]),
            'torneo'    => $torneo,
        ]);
        \App\Services\FormatoDocumentoService::prepararPdf($pdf, 'deportes_cartel');

        return $pdf->stream('cartel_torneo_' . $torneo->id_tde . '.pdf');
    }

    public function storeEquipo(Request $request, TorneoDeportivo $torneo)
    {
        if (! $torneo->estaVigente()) {
            return back()->with('error', 'El torneo ya terminó o fue cancelado: no admite equipos nuevos.');
        }

        $validado = $request->validate([
            'nombre_equipo_etd' => ['required', 'string', 'max:150'],
            'prg_id'            => ['nullable', 'integer', Rule::exists('programa', 'id_prg')->whereNull('deleted_at')],
        ], [
            'nombre_equipo_etd.required' => 'Escribe el nombre del equipo.',
            'prg_id.exists'              => 'El PNF elegido no es válido.',
        ]);

        $nombre = trim($validado['nombre_equipo_etd']);

        if ($torneo->equipos()->whereRaw('LOWER(nombre_equipo_etd) = ?', [mb_strtolower($nombre)])->exists()) {
            throw ValidationException::withMessages(['nombre_equipo_etd' => 'Ya hay un equipo con ese nombre en el torneo.']);
        }

        if (! empty($validado['prg_id']) && $torneo->equipos()->where('prg_id', $validado['prg_id'])->exists()) {
            throw ValidationException::withMessages(['prg_id' => 'Ese PNF ya tiene un equipo en este torneo.']);
        }

        $torneo->equipos()->create([
            'nombre_equipo_etd' => $nombre,
            'prg_id'            => $validado['prg_id'] ?? null,
            'estado_etd'        => 'inscrito',
            'status_id'         => 1,
        ]);

        return back()->with('success', 'Equipo "' . $nombre . '" registrado. Ahora agrega sus integrantes por cédula.');
    }

    public function destroyEquipo(EquipoTorneo $equipo)
    {
        $equipo->loadMissing('torneo');

        if ($equipo->torneo && ! $equipo->torneo->estaVigente()) {
            return back()->with('error', 'El torneo ya terminó o fue cancelado: no se pueden quitar equipos.');
        }

        if (DB::table('asistencia_actividad_bienestar')->whereIn('ied_id', $equipo->integrantes()->pluck('id_ied')->all() ?: [0])->exists()) {
            return back()->with('error', 'No se puede eliminar el equipo: sus integrantes ya tienen asistencia registrada.');
        }

        DB::transaction(function () use ($equipo) {
            $equipo->integrantes()->forceDelete();
            $equipo->forceDelete();
        });

        return back()->with('success', 'Equipo eliminado del torneo.');
    }

    public function storeIntegrante(Request $request, EquipoTorneo $equipo)
    {
        $validado = $request->validate([
            'cedula' => ['required', 'string', 'max:2000'],
        ], [
            'cedula.required' => 'Escribe la cédula del integrante.',
        ]);

        $equipo->loadMissing('torneo');

        if ($equipo->torneo && ! $equipo->torneo->estaVigente()) {
            return back()->with('error', 'El torneo ya terminó o fue cancelado: no admite integrantes nuevos.');
        }

        $agregados = [];
        $problemas = [];
        $cedulas = array_values(array_unique(ServicioInscripcion::separarCedulas($validado['cedula'])));

        $variantesBusqueda = [];
        foreach ($cedulas as $cedula) {
            $norm = \App\Support\Cuentas\Cedula::normalizar($cedula);
            if ($norm !== null) {
                $variantesBusqueda[] = $norm;
                $variantesBusqueda[] = 'V' . $norm;
                $variantesBusqueda[] = 'V-' . $norm;
                $variantesBusqueda[] = 'E' . $norm;
                $variantesBusqueda[] = 'E-' . $norm;
            }
        }

        $personasPorCedula = [];
        if ($variantesBusqueda !== []) {
            $personas = \App\Models\Persona::query()
                ->whereIn('cedula_per', array_values(array_unique($variantesBusqueda)))
                ->orderBy('id_per')
                ->get();

            foreach ($personas as $p) {
                $norm = \App\Support\Cuentas\Cedula::normalizar($p->cedula_per);
                if ($norm !== null && ! isset($personasPorCedula[$norm])) {
                    $personasPorCedula[$norm] = $p;
                }
            }
        }

        $personaIds = collect($personasPorCedula)->pluck('id_per')->unique()->values()->all();

        $yaEnTorneoPorPersona = $personaIds !== []
            ? IntegranteEquipo::query()
                ->with('equipo')
                ->whereIn('per_id', $personaIds)
                ->whereHas('equipo', fn ($q) => $q->where('tde_id', $equipo->tde_id))
                ->get()
                ->keyBy('per_id')
            : collect();

        $retiradosPorPersona = $personaIds !== []
            ? IntegranteEquipo::query()
                ->onlyTrashed()
                ->where('etd_id', $equipo->id_etd)
                ->whereIn('per_id', $personaIds)
                ->get()
                ->keyBy('per_id')
            : collect();

        foreach ($cedulas as $cedula) {
            $norm = \App\Support\Cuentas\Cedula::normalizar($cedula);
            $persona = $norm !== null ? ($personasPorCedula[$norm] ?? null) : null;

            if (! $persona) {
                $problemas[] = $norm === null
                    ? 'La cédula "' . $cedula . '" no tiene un formato válido (6 a 10 dígitos).'
                    : 'No hay ninguna persona registrada con la cédula ' . $norm . '.';

                continue;
            }

            $yaEnTorneo = $yaEnTorneoPorPersona->get($persona->id_per);

            if ($yaEnTorneo) {
                $problemas[] = ServicioInscripcion::nombre($persona) . ' ya integra el equipo "' . ($yaEnTorneo->equipo?->nombre_equipo_etd ?? 'otro') . '" de este torneo.';

                continue;
            }

            $retirado = $retiradosPorPersona->get($persona->id_per);

            if ($retirado) {
                $retirado->restore();
            } else {
                $equipo->integrantes()->create([
                    'per_id'    => $persona->id_per,
                    'status_id' => 1,
                ]);
            }

            $agregados[] = ServicioInscripcion::nombre($persona);
        }

        if ($agregados === [] && $problemas !== []) {
            throw ValidationException::withMessages(['cedula' => $problemas]);
        }

        $respuesta = back()->with('success', count($agregados) === 1
            ? $agregados[0] . ' agregado(a) al equipo.'
            : count($agregados) . ' integrantes agregados al equipo.');

        return $problemas === [] ? $respuesta : $respuesta->withErrors(['cedula' => $problemas]);
    }

    public function destroyIntegrante(IntegranteEquipo $integrante)
    {
        $integrante->loadMissing('equipo.torneo');

        if ($integrante->equipo?->torneo && ! $integrante->equipo->torneo->estaVigente()) {
            return back()->with('error', 'El torneo ya terminó o fue cancelado: no se pueden quitar integrantes.');
        }

        if (DB::table('asistencia_actividad_bienestar')->where('ied_id', $integrante->id_ied)->exists()) {
            $integrante->delete();
        } else {
            $integrante->forceDelete();
        }

        return back()->with('success', 'Integrante retirado del equipo.');
    }

    public function importarDelegacion(Request $request, TorneoDeportivo $torneo, ImportadorDelegacionTorneo $importador)
    {
        if (! $torneo->estaVigente()) {
            return back()->with('error', 'El torneo ya finalizó o fue cancelado: no admite delegaciones nuevas.');
        }

        $validado = $request->validate([
            'uni_id'                   => ['nullable', 'string', 'max:20'],
            'nueva_universidad_nombre' => ['nullable', 'string', 'max:255'],
            'nueva_universidad_siglas' => ['nullable', 'string', 'max:20'],
            'nombre_equipo_etd'        => ['required', 'string', 'max:150'],
            'lider_delegacion_etd'     => ['required', 'string', 'max:190'],
            'archivo'                  => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120'],
        ], [
            'nombre_equipo_etd.required'    => 'Indica el nombre del equipo visitante.',
            'lider_delegacion_etd.required' => 'Indica el nombre del líder o profesor responsable de la delegación.',
            'archivo.required'              => 'Selecciona el archivo Excel o CSV con la delegación.',
            'archivo.mimes'                 => 'El archivo debe tener formato .xlsx, .xls o .csv.',
        ]);

        $universidad = $this->resolverUniversidad(
            $validado['uni_id'] ?? null,
            $validado['nueva_universidad_nombre'] ?? null,
            $validado['nueva_universidad_siglas'] ?? null
        );

        $rutaTemporal = $request->file('archivo')->getRealPath();
        $extension = strtolower($request->file('archivo')->getClientOriginalExtension() ?: 'xlsx');
        $destino = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'delegacion_' . uniqid('', true) . '.' . $extension;
        copy($rutaTemporal, $destino);

        try {
            $resumen = $importador->importar(
                $torneo,
                $destino,
                $universidad,
                $validado['nombre_equipo_etd'],
                $validado['lider_delegacion_etd']
            );
        } finally {
            @unlink($destino);
        }

        return redirect()
            ->route('admin.deportes.torneos.show', $torneo->id_tde)
            ->with('success', "Delegación de {$universidad->nombre_uni} importada: {$resumen['importados']} atleta(s) agregados al equipo «{$resumen['equipo']}».")
            ->with('delegacion_resumen', $resumen);
    }

    public function descargarPlantillaDelegacion(Request $request, TorneoDeportivo $torneo)
    {
        $formato = strtolower((string) $request->query('formato', 'xlsx')) === 'csv' ? 'csv' : 'xlsx';
        $spreadsheet = new Spreadsheet();
        $hoja = $spreadsheet->getActiveSheet();
        $hoja->setTitle('Delegacion');

        $encabezados = [
            'cedula',
            'nombre',
            'segundo_nombre',
            'apellido',
            'segundo_apellido',
            'genero',
            'fecha_nacimiento',
            'telefono',
            'email',
            'carrera',
        ];

        $ejemplo1 = [
            '28500111',
            'MARIA',
            'JOSE',
            'PEREIRA',
            'LOZADA',
            'FEMENINO',
            '15/05/2003',
            '04145551234',
            'maria.pereira@universidad.edu.ve',
            'Ingeniería Agroalimentaria',
        ];

        $ejemplo2 = [
            '29400222',
            'CARLOS',
            'EDUARDO',
            'MENDOZA',
            'RIVAS',
            'MASCULINO',
            '22/08/2002',
            '04245559876',
            'carlos.mendoza@universidad.edu.ve',
            'Medicina Veterinaria',
        ];

        $hoja->fromArray([$encabezados, $ejemplo1, $ejemplo2], null, 'A1');

        $nombreArchivo = 'plantilla_delegacion_torneo_' . $torneo->id_tde . '.' . $formato;

        return response()->streamDownload(function () use ($spreadsheet, $formato) {
            $writer = $formato === 'csv' ? new Csv($spreadsheet) : new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $nombreArchivo, [
            'Content-Type' => $formato === 'csv'
                ? 'text/csv; charset=UTF-8'
                : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function resolverUniversidad(?string $uniId, ?string $nombreNuevo, ?string $siglasNuevas): Universidad
    {
        if ($uniId !== null && $uniId !== '' && $uniId !== '__nueva__' && ctype_digit($uniId)) {
            $existente = Universidad::query()->where('status_id', 1)->find((int) $uniId);
            if (! $existente) {
                throw ValidationException::withMessages(['uni_id' => 'La universidad seleccionada no es válida.']);
            }

            return $existente;
        }

        $nombre = trim((string) $nombreNuevo);
        $siglas = mb_strtoupper(trim((string) $siglasNuevas), 'UTF-8');

        if ($nombre === '') {
            throw ValidationException::withMessages(['nueva_universidad_nombre' => 'Selecciona una universidad o escribe el nombre de la universidad visitante.']);
        }

        $coincidencia = Universidad::query()
            ->where('status_id', 1)
            ->where(function ($q) use ($nombre, $siglas) {
                $q->whereRaw('LOWER(nombre_uni) = ?', [mb_strtolower($nombre)]);
                if ($siglas !== '') {
                    $q->orWhereRaw('LOWER(siglas_uni) = ?', [mb_strtolower($siglas)]);
                }
            })
            ->first();

        if ($coincidencia) {
            return $coincidencia;
        }

        return Universidad::create([
            'nombre_uni' => $nombre,
            'siglas_uni' => $siglas ?: null,
            'status_id'  => 1,
        ]);
    }

    private function datosFormulario(?TorneoDeportivo $torneo): array
    {
        $bloque = $torneo?->horario()->with(['calendario', 'detalleDeporte'])->first();

        return [
            'torneo'      => $torneo,
            'bloque'      => $bloque,
            'actividad'   => $bloque?->calendario,
            'lapsos'      => ServicioActividades::lapsosActivos(),
            'lapsoActivo' => ServicioActividades::lapsoActivo(),
            'disciplinas' => DeporteActividad::query()->where(fn ($q) => $q->where('status_id', 1)->when($bloque, fn ($s) => $s->orWhere('id_acd', $bloque->acd_id)))->orderBy('nombre_acd')->get(['id_acd', 'nombre_acd']),
            'espacios'    => DeporteEspacio::query()->with('sede')->where(fn ($q) => $q->where('status_id', 1)->when($bloque, fn ($s) => $s->orWhere('id_epd', $bloque->epd_id)))->orderBy('nombre_epd')->get(['id_epd', 'nombre_epd', 'sed_id']),
            'sedes'       => SedesDeporte::opciones(),
        ];
    }

    private function validar(Request $request, ?DeporteCalendario $actividad = null): array
    {
        $validado = $request->validate([
            'nombre_tde'            => ['required', 'string', 'max:255'],
            'descripcion_tde'       => ['nullable', 'string', 'max:2000'],
            'modalidad_tde'         => ['nullable', 'string', 'max:100'],
            'laa_id'                => ['nullable', 'integer', Rule::exists('lapso_academico', 'id_laa')->where('status_id', 1)->whereNull('deleted_at')],
            'acd_id'                => ['required', 'integer'],
            'epd_id'                => ['required', 'integer'],
            'fecha_inicio_cld'      => ['required', 'date'],
            'fecha_fin_cld'         => ['required', 'date', 'after_or_equal:fecha_inicio_cld'],
            'hora_inicio'           => ['required', 'date_format:H:i'],
            'hora_fin'              => ['required', 'date_format:H:i', 'after:hora_inicio'],
            'dias'                  => ['nullable', 'array'],
            'dias.*'                => ['string', Rule::in(DeporteCalendario::DIAS)],
            'publicar_homepage_acb' => ['nullable', 'boolean'],
            'sed_id'                => ['nullable', 'integer'],
        ], [
            'nombre_tde.required'          => 'Escribe el nombre del torneo.',
            'acd_id.required'              => 'Elige la disciplina del torneo.',
            'epd_id.required'              => 'Elige el espacio donde se jugará.',
            'fecha_inicio_cld.required'    => 'Indica la fecha de inicio del torneo.',
            'fecha_fin_cld.required'       => 'Indica la fecha final del torneo.',
            'fecha_fin_cld.after_or_equal' => 'La fecha final debe ser igual o posterior a la de inicio.',
            'hora_inicio.required'         => 'Indica la hora de inicio.',
            'hora_fin.required'            => 'Indica la hora de fin.',
            'hora_fin.after'               => 'La hora de fin debe ser después de la hora de inicio.',
            'laa_id.exists'                => 'El lapso académico elegido no es válido o no está activo.',
        ]);

        $validado['nombre_tde'] = trim($validado['nombre_tde']);
        $validado['publicar_homepage_acb'] = $request->boolean('publicar_homepage_acb');
        $validado['sed_id'] = SedesDeporte::resolver($validado['sed_id'] ?? $actividad?->sed_id);

        return $validado;
    }

    private function cabecera(array $datos): array
    {
        return [
            'nombre_acb'            => $datos['nombre_tde'],
            'descripcion_acb'       => $datos['descripcion_tde'] ?? null,
            'tipo_acb'              => DeporteCalendario::TIPO_TORNEO,
            'laa_id'                => $datos['laa_id'] ?? null,
            'fecha_inicio_acb'      => $datos['fecha_inicio_cld'],
            'fecha_fin_acb'         => $datos['fecha_fin_cld'],
            'dias'                  => $datos['dias'] ?? [],
            'publicar_homepage_acb' => (bool) ($datos['publicar_homepage_acb'] ?? false),
            'alcance_acb'           => DeporteCalendario::ALCANCE_TODOS,
            'sed_id'                => $datos['sed_id'],
        ];
    }

    private function bloque(array $datos, ?int $id = null): array
    {
        return [
            'id'          => $id,
            'acd_id'      => (int) $datos['acd_id'],
            'epd_id'      => (int) $datos['epd_id'],
            'hora_inicio' => $datos['hora_inicio'],
            'hora_fin'    => $datos['hora_fin'],
            'cupo'        => null,
        ];
    }
}
