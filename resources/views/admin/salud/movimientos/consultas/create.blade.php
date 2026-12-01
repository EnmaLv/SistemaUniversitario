<x-app-layout>
    @php
        $esEdicion = $consulta->exists;
        $usuarioActual = auth()->user();
        $esDoctor = $esDoctor ?? ($usuarioActual->esDoctorSalud() && !$usuarioActual->esAdminSalud());
        $esEnfermera = $esEnfermera ?? ($usuarioActual->esEnfermeraSalud() && !$usuarioActual->esAdminSalud());
        $tiposAtencionEnfermera =
            $tiposAtencionEnfermera ??
            collect(\App\Models\salud\Consulta::TIPOS_ENFERMERA)
                ->mapWithKeys(
                    fn($tipo) => [$tipo => \App\Models\salud\Consulta::ETIQUETAS_TIPO_ATENCION[$tipo] ?? $tipo],
                )
                ->all();

        $tipoAtencionInicial = (string) old(
            'tipo_atencion',
            $esEdicion
                ? $consulta->tipoAtencion()
                : ($esEnfermera
                    ? \App\Models\salud\Consulta::TIPO_ENFERMERIA
                    : \App\Models\salud\Consulta::TIPO_CONSULTA),
        );

        $esResponsableFijo = $esDoctor || $esEnfermera;
        $medicoIdInicial = $esResponsableFijo
            ? (string) $usuarioActual->per_id
            : (string) old('medico_id', $consulta->medico_per_id ?? '');

        $registroEnfermera = $esEnfermera
            ? collect($medicos)->first(fn($m) => (string) $m->per_id === (string) $usuarioActual->per_id)
            : null;
        $tieneConsultorioEnfermera = !empty($registroEnfermera?->consultorio_id);
        $mostrarSelectConsultorio = $esEnfermera && !$tieneConsultorioEnfermera;
        $consultorioIdInicial = (string) old(
            'consultorio_id',
            $consulta->csr_id ??
                ($mostrarSelectConsultorio && collect($consultorios)->count() === 1
                    ? collect($consultorios)->first()->id_csr
                    : ''),
        );

        // ── Paciente ────────────────────────────────────────────
        $pacienteNombreInicial = old('paciente_nombre');
        if (!$pacienteNombreInicial && $consulta->paciente) {
            $pacienteNombreInicial = trim(
                ($consulta->paciente->cedula_per ?? '') .
                    ' ' .
                    ($consulta->paciente->nombres_per ?? '') .
                    ' ' .
                    ($consulta->paciente->apellidos_per ?? ''),
            );
        }

        // ── Fecha ───────────────────────────────────────────────
        $fechaValue = old('fecha');
        if (!$fechaValue) {
            $fechaValue = $consulta->fecha_cme
                ? \Carbon\Carbon::parse($consulta->fecha_cme)->format('Y-m-d')
                : now()->format('Y-m-d');
        }
        $fechaRegistro = $esEdicion ? $consulta->fechaRegistro() : now()->toDateString();

        // ── Enfermedades seleccionadas ──────────────────────────
        if (!isset($enfermedadesSeleccionadas)) {
            $enfermedadesSeleccionadas = collect();
            if (old('enfermedades')) {
                $oldIds = (array) old('enfermedades');
                $lista = $enfermedades ?? ($todasEnfermedades ?? collect());
                $enfermedadesSeleccionadas = collect($lista)
                    ->whereIn('id_efm', $oldIds)
                    ->map(
                        fn($enf) => [
                            'id' => $enf->id_efm,
                            'nombre' => $enf->nombre_efm,
                            'codigo' => $enf->codigo_efm ?? '',
                        ],
                    )
                    ->values();

                if ($enfermedadesSeleccionadas->isEmpty()) {
                    $enfermedadesSeleccionadas = collect($oldIds)->map(
                        fn($id) => [
                            'id' => $id,
                            'nombre' => 'Enfermedad #' . $id,
                        ],
                    );
                }
            } elseif ($consulta->enfermedades) {
                $enfermedadesSeleccionadas = $consulta->enfermedades->map(
                    fn($enf) => [
                        'id' => $enf->id_efm,
                        'nombre' => $enf->nombre_efm ?? 'Sin nombre',
                        'codigo' => $enf->codigo_efm ?? '',
                    ],
                );
            }
        }

        // ── Configuración para Alpine ───────────────────────────
        $configForm = [
            'tipoAtencion' => $tipoAtencionInicial,
            'pacienteId' => (string) old('per_id', $consulta->paciente_per_id ?? ''),
            'pacienteNombre' => (string) $pacienteNombreInicial,
            'medicoId' => $medicoIdInicial,
            'consultorioId' => $consultorioIdInicial,
            'requiereSelectConsultorio' => $mostrarSelectConsultorio,
            'motivo' => (string) old('motivo', $consulta->motivo_cme ?? ''),
            'motivoEmergencia' => (string) old('motivo_emergencia', $consulta->motivo_emergencia_cme ?? ''),
            'fecha' => (string) $fechaValue,
            'fechaRegistro' => $fechaRegistro,
            'motivoTardio' => (string) old('motivo_registro_tardio', $consulta->motivo_registro_tardio_cme ?? ''),
            'diagnostico' => (string) old('diagnostico', $consulta->diagnostico_cme ?? ''),
            'enfermedades' => collect($enfermedadesSeleccionadas)->values(),
            'medicos' => collect($medicos)
                ->map(
                    fn($m) => [
                        'id' => (string) $m->per_id,
                        'nombre' => $m->nombre_completo,
                        'consultorio_id' => (string) ($m->consultorio_id ?? ''),
                        'consultorio_nombre' => $m->consultorio_nombre ?? '',
                    ],
                )
                ->values(),
            'rutas' => [
                'personas' => route('admin.salud.movimientos.consultas.buscar-personas'),
                'enfermedades' => route('admin.salud.movimientos.consultas.buscar-enfermedades'),
            ],
        ];
    @endphp

    @include('admin.salud.movimientos.consultas.partials.ui')

    <div class="pt-5 pb-24 min-h-[calc(100vh-4rem)]">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            <form x-data="consultaForm(@js($configForm))"
                action="{{ $esEdicion ? route('admin.salud.movimientos.consultas.update', $consulta) : route('admin.salud.movimientos.consultas.store') }}"
                method="POST" class="rd-prevent-double-submit">
                @csrf
                @if ($esEdicion)
                    @method('PUT')
                @endif

                {{-- BARRA SUPERIOR: Volver + Progreso del Formulario  --}}
                <div class="flex items-center justify-between gap-3 mb-3">
                    <a href="{{ route('admin.salud.movimientos.consultas.index') }}"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200 transition-colors">
                        <i class="fas fa-arrow-left text-[10px]" aria-hidden="true"></i>
                        <span>Consultas</span>
                    </a>

                    {{-- Progreso desplegable --}}
                    <div x-data="{ abierto: false }" class="relative inline-block">
                        <button type="button" @click="abierto = !abierto"
                            class="cx-card !py-1.5 !px-3.5 flex items-center gap-2.5 shadow-sm hover:shadow transition-shadow !rounded-full text-sm"
                            :aria-expanded="abierto" aria-label="Ver progreso del formulario">
                            <span
                                class="relative inline-flex items-center justify-center w-6 h-6 rounded-full text-[11px] font-bold tabular-nums"
                                :class="completos === checklist.length ?
                                    'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' :
                                    'bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300'"
                                x-text="`${completos}/${checklist.length}`"></span>
                            <span class="text-sm font-semibold cx-text"
                                x-text="completos === checklist.length ? '¡Listo para continuar!' : 'Progreso'"></span>
                            <i class="fas text-[10px] cx-faint" :class="abierto ? 'fa-chevron-up' : 'fa-chevron-down'"
                                aria-hidden="true"></i>
                        </button>

                        {{-- Panel desplegable del progreso --}}
                        <div x-show="abierto" @click.outside="abierto = false" x-cloak
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 -translate-y-2"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 translate-y-0"
                            x-transition:leave-end="opacity-0 -translate-y-2"
                            class="absolute right-0 top-full mt-2 cx-card p-4 w-72 z-50 shadow-xl">
                            <div class="flex items-baseline justify-between mb-2">
                                <h3 class="text-sm font-semibold cx-text">Para continuar</h3>
                                <span class="text-xs font-semibold tabular-nums"
                                    :class="completos === checklist.length ? 'text-emerald-600 dark:text-emerald-400' :
                                        'cx-muted'"
                                    x-text="`${completos} de ${checklist.length}`"></span>
                            </div>

                            <div class="h-1 rounded-full bg-gray-200 dark:bg-gray-800 overflow-hidden mb-3">
                                <div class="h-full rounded-full transition-[width] duration-300"
                                    :class="completos === checklist.length ? 'bg-emerald-500' : 'bg-sky-600'"
                                    :style="`width: ${(completos / checklist.length) * 100}%`"></div>
                            </div>

                            <ul class="space-y-2">
                                <template x-for="item in checklist" :key="item.label">
                                    <li class="flex items-center gap-2 text-sm">
                                        <span
                                            class="w-4 h-4 rounded-full flex items-center justify-center shrink-0 border"
                                            :class="item.ok ? 'bg-emerald-500 border-emerald-500 text-white' :
                                                'border-gray-300 dark:border-gray-600'">
                                            <i x-show="item.ok" class="fas fa-check text-[8px]" aria-hidden="true"></i>
                                        </span>
                                        <span :class="item.ok ? 'cx-muted line-through decoration-1' : 'cx-text'"
                                            x-text="item.label"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </div>
                {{-- Encabezado principal --}}
                <x-consulta-encabezado
                    :titulo="$esEdicion ? ($esEnfermera ? 'Editar atención' : 'Editar consulta') : ($esEnfermera ? 'Nueva atención' : 'Nueva consulta')"
                    :descripcion="$esEnfermera
                        ? 'Elige la modalidad y registra la atención de enfermería o emergencia.'
                        : 'Registra la atención para continuar con la receta.'"
                    :step="1" :consulta="$consulta" :solo-enfermera="$esEnfermera" />

                {{-- Campos ocultos --}}
                <input type="hidden" name="per_id" id="per_id" :value="pacienteId">
                <input type="hidden" name="paciente_nombre" id="paciente_nombre" :value="pacienteNombre">
                @if (!$mostrarSelectConsultorio)
                    <input type="hidden" name="consultorio_id" id="consultorio_id" :value="consultorioId">
                @endif
                @if (!$esEnfermera)
                    <input type="hidden" name="tipo_atencion" :value="tipoAtencion">
                @endif

                <div class="cx-card">

                    {{-- ── Modalidad (solo visible para Enfermero/a) ── --}}
                    @if ($esEnfermera)
                        <section class="p-4 sm:p-5 border-b border-gray-200 dark:border-gray-800"
                            aria-labelledby="sec-modalidad">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
                                <div>
                                    <h2 id="sec-modalidad" class="cx-title">Modalidad de atención</h2>
                                    <p class="text-xs cx-muted mt-0.5">
                                        Selecciona si es una atención directa de enfermería o una emergencia con salida de inventario.
                                    </p>
                                </div>
                                <span class="cx-badge shrink-0"
                                    :class="esEmergencia ? 'cx-badge-rose' : 'cx-badge-emerald'">
                                    <i class="fas" :class="esEmergencia ? 'fa-kit-medical' : 'fa-user-nurse'"
                                        aria-hidden="true"></i>
                                    <span x-text="esEmergencia ? 'Emergencia / Urgencia' : 'Atención de enfermería'"></span>
                                </span>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-start">
                                <div>
                                    <label for="tipo_atencion" class="cx-label">
                                        Tipo de atención<span class="cx-req" aria-hidden="true">*</span>
                                    </label>
                                    <select name="tipo_atencion" id="tipo_atencion" x-model="tipoAtencion" required
                                        class="cx-input @error('tipo_atencion') is-invalid @enderror">
                                        @foreach ($tiposAtencionEnfermera as $valor => $etiqueta)
                                            <option value="{{ $valor }}">{{ $etiqueta }}</option>
                                        @endforeach
                                    </select>
                                    @error('tipo_atencion')
                                        <p class="cx-error"><i class="fas fa-circle-exclamation mt-0.5"
                                                aria-hidden="true"></i>{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="p-3 rounded-xl border text-xs leading-relaxed"
                                    :class="esEmergencia
                                        ? 'border-rose-200 dark:border-rose-900 bg-rose-50/70 dark:bg-rose-950/25 text-rose-800 dark:text-rose-200'
                                        : 'border-emerald-200 dark:border-emerald-900 bg-emerald-50/70 dark:bg-emerald-950/25 text-emerald-800 dark:text-emerald-200'">
                                    <template x-if="esEnfermeria">
                                        <p>
                                            <strong class="font-bold">Atención de enfermería:</strong>
                                            se registra y queda marcada como <strong>Completa</strong> de inmediato (no pasa por recetación ni dispensación).
                                        </p>
                                    </template>
                                    <template x-if="esEmergencia">
                                        <p>
                                            <strong class="font-bold">Emergencia / Urgencia:</strong>
                                            exige fundamentar la emergencia y pasa directo a <strong>Dispensación</strong> para entregar insumos/medicamentos del inventario (FIFO) sin receta médica.
                                        </p>
                                    </template>
                                </div>
                            </div>
                        </section>
                    @endif

                    {{-- ── Paciente y médico ── --}}
                    <section class="p-4 sm:p-5" aria-labelledby="sec-atencion">
                        <h2 id="sec-atencion" class="cx-title">¿A quién se atiende?</h2>
                        <p class="text-xs cx-muted mt-0.5 mb-3">
                            {{ $esEnfermera ? 'Busca al paciente y confirma el responsable y consultorio.' : 'Busca al paciente y elige el médico tratante.' }}
                        </p>

                        <div class="grid grid-cols-1 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)] gap-3">

                            {{-- Paciente --}}
                            <div>
                                <label for="paciente_buscar" class="cx-label">
                                    Paciente<span class="cx-req" aria-hidden="true">*</span>
                                </label>

                                <div x-show="pacienteId" x-cloak
                                    class="flex items-center gap-2.5 p-2 rounded-lg border border-sky-200 dark:border-sky-900 bg-sky-50/70 dark:bg-sky-950/30">
                                    <span
                                        class="w-8 h-8 rounded-full bg-sky-600 text-white flex items-center justify-center text-xs font-bold shrink-0"
                                        x-text="iniciales(pacienteNombre)" aria-hidden="true"></span>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-semibold cx-text truncate leading-tight"
                                            x-text="pacienteNombre"></p>
                                        <p class="text-[11px] cx-muted leading-tight">Paciente seleccionado</p>
                                    </div>
                                    <button type="button" @click="cambiarPaciente()"
                                        class="cx-btn cx-btn-ghost !py-1 !px-2.5 !text-[11px]">
                                        Cambiar
                                    </button>
                                </div>

                                <div x-show="!pacienteId" class="relative" @click.outside="pacienteAbierto = false">
                                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-[11px] cx-faint pointer-events-none"
                                        aria-hidden="true"></i>
                                    <input type="text" id="paciente_buscar" x-ref="pacienteInput" autocomplete="off"
                                        role="combobox" aria-autocomplete="list" aria-controls="paciente_resultados"
                                        :aria-expanded="pacienteAbierto" x-model="pacienteQuery"
                                        @input="buscarPaciente()"
                                        @focus="pacienteResultados.length && (pacienteAbierto = true)"
                                        @keydown="tecla($event, 'paciente')" placeholder="Nombre, apellido o cédula"
                                        class="cx-input !pl-8 @error('per_id') is-invalid @enderror">

                                    <span x-show="pacienteCargando" x-cloak
                                        class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] cx-faint">
                                        <i class="fas fa-circle-notch fa-spin" aria-hidden="true"></i>
                                        <span class="sr-only">Buscando</span>
                                    </span>

                                    <div id="paciente_resultados" x-show="pacienteAbierto" x-cloak
                                        class="cx-dropdown" role="listbox">
                                        <template x-for="(item, i) in pacienteResultados"
                                            :key="item.per_id ?? item.id">
                                            <button type="button" class="cx-option" role="option"
                                                :data-activo="i === pacienteActivo"
                                                :aria-selected="i === pacienteActivo" @mouseenter="pacienteActivo = i"
                                                @click="elegirPaciente(item)">
                                                <span class="font-medium truncate"
                                                    x-text="(item.nombre || '').trim()"></span>
                                            </button>
                                        </template>
                                        <p x-show="!pacienteCargando && !pacienteError && pacienteResultados.length === 0"
                                            class="px-3 py-2 text-[11px] cx-muted">
                                            No hay pacientes que coincidan con "<span x-text="pacienteQuery"></span>".
                                        </p>
                                        <p x-show="pacienteError" class="px-3 py-2 text-[11px] text-rose-600">
                                            No se pudo buscar. Revisa la conexión e intenta de nuevo.
                                        </p>
                                    </div>
                                </div>
                                <p x-show="!pacienteId && pacienteQuery.trim().length === 1" x-cloak class="cx-hint">
                                    Escribe al menos 2 caracteres.
                                </p>

                                @error('per_id')
                                    <p class="cx-error"><i class="fas fa-circle-exclamation mt-0.5"
                                            aria-hidden="true"></i>{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Médico / Responsable --}}
                            <div>
                                <label for="medico_id" class="cx-label">
                                    {{ $esEnfermera ? 'Enfermero(a) responsable' : 'Médico tratante' }}<span class="cx-req"
                                        aria-hidden="true">*</span>
                                </label>

                                @if ($esDoctor || $esEnfermera)
                                    <input type="hidden" name="medico_id" id="medico_id" :value="medicoId">
                                    <div
                                        class="flex items-center gap-2.5 p-2 rounded-lg border border-gray-200 dark:border-gray-800 cx-soft">
                                        <span
                                            class="w-8 h-8 rounded-full bg-sky-600/15 text-sky-700 dark:text-sky-300 flex items-center justify-center text-xs font-bold shrink-0"
                                            aria-hidden="true">
                                            <i class="fas {{ $esEnfermera ? 'fa-user-nurse' : 'fa-user-doctor' }}"></i>
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-sm font-semibold cx-text truncate leading-tight">
                                                {{ $usuarioActual->nombre_completo }}
                                            </p>
                                            <p class="text-[11px] cx-muted leading-tight"
                                                x-text="consultorioNombre ? `Consultorio: ${consultorioNombre}` : '{{ $esEnfermera ? 'Responsable asignado automáticamente' : 'Médico asignado automáticamente' }}'">
                                            </p>
                                        </div>
                                    </div>

                                    @if ($mostrarSelectConsultorio)
                                        <div class="mt-3">
                                            <label for="consultorio_id" class="cx-label">
                                                Consultorio<span class="cx-req" aria-hidden="true">*</span>
                                            </label>
                                            <select name="consultorio_id" id="consultorio_id" x-model="consultorioId"
                                                required class="cx-input @error('consultorio_id') is-invalid @enderror">
                                                <option value="" disabled>Selecciona un consultorio</option>
                                                @foreach ($consultorios as $consultorio)
                                                    <option value="{{ $consultorio->id_csr }}"
                                                        @selected((string) $consultorioIdInicial === (string) $consultorio->id_csr)>
                                                        {{ $consultorio->nombre_csr }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endif
                                @else
                                    <select name="medico_id" id="medico_id" x-model="medicoId"
                                        @change="sincronizarConsultorio()"
                                        class="cx-input @error('medico_id') is-invalid @enderror">
                                        <option value="" disabled>Selecciona un médico</option>
                                        @foreach ($medicos as $medico)
                                            <option value="{{ $medico->per_id }}"
                                                {{ old('medico_id', $consulta->medico_per_id ?? null) == $medico->per_id ? 'selected' : '' }}>
                                                {{ $medico->nombre_completo }} ({{ $medico->nombre_rol }})
                                            </option>
                                        @endforeach
                                    </select>
                                @endif

                                @error('medico_id')
                                    <p class="cx-error"><i class="fas fa-circle-exclamation mt-0.5"
                                            aria-hidden="true"></i>{{ $message }}</p>
                                @enderror
                                @error('consultorio_id')
                                    <p class="cx-error"><i class="fas fa-circle-exclamation mt-0.5"
                                            aria-hidden="true"></i>{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </section>

                    <section class="cx-divider p-4 sm:p-5" aria-labelledby="sec-fecha">
                        <h2 id="sec-fecha" class="cx-title">¿Cuándo se atendió?</h2>
                        <p class="text-xs cx-muted mt-0.5 mb-3">
                            Fecha real de la atención. Se registra el
                            {{ \Carbon\Carbon::parse($fechaRegistro)->format('d/m/Y') }}.
                        </p>

                        <div class="grid grid-cols-1 md:grid-cols-[minmax(0,1fr)_minmax(0,2fr)] gap-3">
                            <div>
                                <label for="fecha" class="cx-label">
                                    Fecha de atención<span class="cx-req" aria-hidden="true">*</span>
                                </label>
                                <input type="date" id="fecha" name="fecha" x-model="fecha" required
                                    max="{{ now()->toDateString() }}"
                                    class="cx-input @error('fecha') is-invalid @enderror">
                                <p x-show="esTardio" x-cloak
                                    class="cx-hint !opacity-100 text-amber-600 dark:text-amber-400">
                                    <i class="fas fa-clock-rotate-left text-[10px] mr-1" aria-hidden="true"></i>
                                    Distinta a la fecha de registro: indica el motivo.
                                </p>
                                @error('fecha')
                                    <p class="cx-error"><i class="fas fa-circle-exclamation mt-0.5"
                                            aria-hidden="true"></i>{{ $message }}</p>
                                @enderror
                            </div>

                            <div x-show="esTardio" x-cloak>
                                <label for="motivo_registro_tardio" class="cx-label">
                                    Motivo del registro tardío<span class="cx-req" aria-hidden="true">*</span>
                                </label>
                                <textarea id="motivo_registro_tardio" name="motivo_registro_tardio" rows="2" maxlength="1000"
                                    x-model="motivoTardio" :required="esTardio" :disabled="!esTardio"
                                    placeholder="Ej.: la atención se hizo en jornada sin conexión y se cargó al día siguiente"
                                    class="cx-input @error('motivo_registro_tardio') is-invalid @enderror"></textarea>
                                @error('motivo_registro_tardio')
                                    <p class="cx-error"><i class="fas fa-circle-exclamation mt-0.5"
                                            aria-hidden="true"></i>{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </section>

                    {{-- ── Motivo + Evaluación ── --}}
                    <div class="cx-divider grid grid-cols-1 lg:grid-cols-2">

                        {{-- Motivo --}}
                        <section class="p-4 sm:p-5 lg:border-r lg:border-gray-200 dark:lg:border-gray-800"
                            aria-labelledby="sec-motivo">
                            <h2 id="sec-motivo" class="cx-title">¿Por qué consulta?</h2>
                            <p class="text-xs cx-muted mt-0.5 mb-3">Motivo del paciente y antecedentes.</p>

                            <div class="space-y-3">
                                <div>
                                    <div class="flex items-baseline justify-between gap-3">
                                        <label for="motivo" class="cx-label">
                                            Motivo<span class="cx-req" aria-hidden="true">*</span>
                                        </label>
                                        <span class="text-[10px] tabular-nums cx-faint"
                                            x-text="`${motivo.length}/1000`"></span>
                                    </div>
                                    <textarea id="motivo" name="motivo" rows="2" maxlength="1000" x-model="motivo"
                                        placeholder="Ej.: dolor de cabeza y fiebre desde hace 2 días"
                                        class="cx-input @error('motivo') is-invalid @enderror"></textarea>
                                    @error('motivo')
                                        <p class="cx-error"><i class="fas fa-circle-exclamation mt-0.5"
                                                aria-hidden="true"></i>{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- Motivo / Fundamentación de Emergencia --}}
                                <div x-show="esEmergencia" x-cloak
                                    class="p-3.5 rounded-xl border border-rose-200 dark:border-rose-900 bg-rose-50/50 dark:bg-rose-950/20">
                                    <div class="flex items-baseline justify-between gap-3">
                                        <label for="motivo_emergencia" class="cx-label !text-rose-800 dark:!text-rose-200">
                                            Motivo / fundamentación de emergencia<span class="cx-req"
                                                aria-hidden="true">*</span>
                                        </label>
                                        <span class="text-[10px] tabular-nums cx-faint"
                                            x-text="`${motivoEmergencia.length}/2000`"></span>
                                    </div>
                                    <textarea id="motivo_emergencia" name="motivo_emergencia" rows="3" maxlength="2000"
                                        x-model="motivoEmergencia" :required="esEmergencia" :disabled="!esEmergencia"
                                        placeholder="Ej.: crisis hipertensiva / herida abierta que requiere atención y salida inmediata de insumos"
                                        class="cx-input @error('motivo_emergencia') is-invalid @enderror"></textarea>
                                    <p class="cx-hint">Obligatorio para justificar la atención de emergencia y la entrega directa en farmacia.</p>
                                    @error('motivo_emergencia')
                                        <p class="cx-error"><i class="fas fa-circle-exclamation mt-0.5"
                                                aria-hidden="true"></i>{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="observaciones" class="cx-label">
                                        Observaciones<span class="cx-opt">(opcional)</span>
                                    </label>
                                    <textarea id="observaciones" name="observaciones" rows="2" maxlength="2000"
                                        placeholder="Ej.: alérgico a la penicilina, hipertenso"
                                        class="cx-input @error('observaciones') is-invalid @enderror">{{ old('observaciones', $consulta->observaciones_cme ?? '') }}</textarea>
                                    <p class="cx-hint">Alergias o datos que el farmaceuta deba conocer.</p>
                                    @error('observaciones')
                                        <p class="cx-error"><i class="fas fa-circle-exclamation mt-0.5"
                                                aria-hidden="true"></i>{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </section>

                        {{-- Evaluación --}}
                        <section class="p-4 sm:p-5" aria-labelledby="sec-evaluacion">
                            <h2 id="sec-evaluacion" class="cx-title"
                                x-text="esConsulta ? '¿Qué tiene?' : 'Evaluación adicional'">¿Qué tiene?</h2>
                            <p class="text-xs cx-muted mt-0.5 mb-3"
                                x-text="esConsulta ? 'Diagnóstico y enfermedades para estadísticas.' : 'Campos opcionales en atenciones de enfermería y emergencias.'">
                                Diagnóstico y enfermedades para estadísticas.
                            </p>

                            <div class="space-y-3">
                                <div>
                                    <div class="flex items-baseline justify-between gap-3">
                                        <label for="diagnostico" class="cx-label">
                                            <span x-text="esConsulta ? 'Diagnóstico clínico' : 'Evaluación / diagnóstico'">Diagnóstico clínico</span><span x-show="esConsulta" class="cx-req" aria-hidden="true">*</span><span x-show="!esConsulta" x-cloak class="cx-opt">(opcional)</span>
                                        </label>
                                        <span class="text-[10px] tabular-nums cx-faint"
                                            x-text="`${diagnostico.length}/2000`"></span>
                                    </div>
                                    <textarea id="diagnostico" name="diagnostico" rows="3" maxlength="2000" x-model="diagnostico"
                                        :placeholder="esConsulta ? 'Descripción del diagnóstico médico' : 'Notas clínicas o valoración de enfermería (opcional)'"
                                        class="cx-input @error('diagnostico') is-invalid @enderror"></textarea>
                                    @error('diagnostico')
                                        <p class="cx-error"><i class="fas fa-circle-exclamation mt-0.5"
                                                aria-hidden="true"></i>{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- Enfermedades --}}
                                <div>
                                    <label for="enfermedad_buscar" class="cx-label">
                                        Enfermedades asociadas<span x-show="esConsulta" class="cx-req" aria-hidden="true">*</span><span x-show="!esConsulta" x-cloak class="cx-opt">(opcional)</span>
                                    </label>

                                    <div class="relative" @click.outside="enfAbierto = false">
                                        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-[11px] cx-faint pointer-events-none"
                                            aria-hidden="true"></i>
                                        <input type="text" id="enfermedad_buscar" autocomplete="off"
                                            role="combobox" aria-autocomplete="list"
                                            aria-controls="enfermedad_resultados" :aria-expanded="enfAbierto"
                                            x-model="enfQuery" @input="buscarEnfermedades()"
                                            @focus="enfResultados.length && (enfAbierto = true)"
                                            @keydown="tecla($event, 'enf')" placeholder="Buscar por nombre o código"
                                            class="cx-input !pl-8 @error('enfermedades') is-invalid @enderror">

                                        <span x-show="enfCargando" x-cloak
                                            class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] cx-faint">
                                            <i class="fas fa-circle-notch fa-spin" aria-hidden="true"></i>
                                        </span>

                                        <div id="enfermedad_resultados" x-show="enfAbierto" x-cloak
                                            class="cx-dropdown" role="listbox">
                                            <template x-for="(item, i) in enfResultados" :key="item.id">
                                                <button type="button" class="cx-option" role="option"
                                                    :data-activo="i === enfActivo" :aria-selected="i === enfActivo"
                                                    @mouseenter="enfActivo = i" @click="elegirEnfermedad(item)">
                                                    <span class="font-medium truncate" x-text="item.nombre"></span>
                                                    <span class="text-[11px] cx-faint shrink-0"
                                                        x-text="item.codigo || ''"></span>
                                                </button>
                                            </template>
                                            <p x-show="!enfCargando && !enfError && enfResultados.length === 0"
                                                class="px-3 py-2 text-[11px] cx-muted">
                                                Sin resultados nuevos para "<span x-text="enfQuery"></span>".
                                            </p>
                                            <p x-show="enfError" class="px-3 py-2 text-[11px] text-rose-600">
                                                No se pudo buscar. Revisa la conexión e intenta de nuevo.
                                            </p>
                                        </div>
                                    </div>
                                    <p x-show="enfQuery.trim().length === 1" x-cloak class="cx-hint">Escribe al menos
                                        2 caracteres.</p>

                                    {{-- Seleccionadas --}}
                                    <ul class="flex flex-wrap gap-1.5 mt-2" x-show="seleccionadas.length" x-cloak
                                        aria-label="Enfermedades seleccionadas">
                                        <template x-for="item in seleccionadas" :key="item.id">
                                            <li
                                                class="inline-flex items-center gap-1.5 pl-2.5 pr-1 py-0.5 rounded-md text-[11px] font-semibold border border-sky-200 dark:border-sky-900 bg-sky-50 dark:bg-sky-950/40 text-sky-800 dark:text-sky-200">
                                                <span x-text="item.nombre"></span>
                                                <span x-show="item.codigo" class="font-medium opacity-60"
                                                    x-text="item.codigo"></span>
                                                <button type="button" @click="quitarEnfermedad(item.id)"
                                                    class="w-5 h-5 rounded flex items-center justify-center hover:bg-rose-100 hover:text-rose-600 dark:hover:bg-rose-950/50 transition-colors"
                                                    :aria-label="`Quitar ${item.nombre}`">
                                                    <i class="fas fa-times text-[9px]" aria-hidden="true"></i>
                                                </button>
                                                <input type="hidden" name="enfermedades[]" :value="item.id">
                                            </li>
                                        </template>
                                    </ul>
                                    <p x-show="esConsulta && !seleccionadas.length" class="cx-hint">Agrega al menos una.</p>

                                    @error('enfermedades')
                                        <p class="cx-error"><i class="fas fa-circle-exclamation mt-0.5"
                                                aria-hidden="true"></i>{{ $message }}</p>
                                    @enderror
                                    @error('enfermedades.*')
                                        <p class="cx-error"><i class="fas fa-circle-exclamation mt-0.5"
                                                aria-hidden="true"></i>{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </section>
                    </div>
                </div>

                {{-- ═══════════════ ACCIONES ═══════════════ --}}
                <div
                    class="cx-actionbar px-4 py-3 sm:px-5 mt-4 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3">
                    <a href="{{ route('admin.salud.movimientos.consultas.index') }}" class="cx-btn cx-btn-ghost">
                        Cancelar
                    </a>
                    <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                        <p class="hidden md:block text-xs cx-muted" x-show="completos < checklist.length">
                            Faltan <span x-text="checklist.length - completos"></span> datos obligatorios.
                        </p>
                        @canRoute($esEdicion ? 'admin.salud.movimientos.consultas.update' :
                        'admin.salud.movimientos.consultas.store')
                        <button type="submit" class="rd-submit-btn cx-btn cx-btn-primary"
                            :class="{ 'cx-btn-emerald': esEnfermeria }">
                            <span x-text="textoBotonSubmit">
                                {{ $esEdicion ? 'Guardar cambios y continuar' : 'Guardar y continuar a la receta' }}
                            </span>
                            <i class="fas text-xs" :class="esEnfermeria ? 'fa-check' : 'fa-arrow-right'" aria-hidden="true"></i>
                        </button>
                        @endcanRoute
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        function consultaForm(cfg) {
            const esMismo = (a, b) => String(a) === String(b);

            return {
                // Paciente
                pacienteId: cfg.pacienteId || '',
                pacienteNombre: cfg.pacienteNombre || '',
                pacienteQuery: '',
                pacienteResultados: [],
                pacienteAbierto: false,
                pacienteCargando: false,
                pacienteError: false,
                pacienteActivo: -1,

                // Modalidad
                tipoAtencion: cfg.tipoAtencion || 'consulta',
                requiereSelectConsultorio: !!cfg.requiereSelectConsultorio,

                // Médico / consultorio
                medicos: cfg.medicos || [],
                medicoId: cfg.medicoId || '',
                consultorioId: cfg.consultorioId || '',

                // Clínico
                motivo: cfg.motivo || '',
                motivoEmergencia: cfg.motivoEmergencia || '',
                fecha: cfg.fecha || '',
                fechaRegistro: cfg.fechaRegistro || '',
                motivoTardio: cfg.motivoTardio || '',
                diagnostico: cfg.diagnostico || '',

                // Enfermedades
                seleccionadas: Array.isArray(cfg.enfermedades) ? cfg.enfermedades : Object.values(cfg.enfermedades || {}),
                enfQuery: '',
                enfResultados: [],
                enfAbierto: false,
                enfCargando: false,
                enfError: false,
                enfActivo: -1,

                _timerPaciente: null,
                _timerEnf: null,

                init() {
                    if (!this.consultorioId) {
                        this.sincronizarConsultorio();
                    }
                },

                // ── Derivados ──────────────────────────────────
                get esConsulta() {
                    return this.tipoAtencion === 'consulta';
                },

                get esEnfermeria() {
                    return this.tipoAtencion === 'enfermeria';
                },

                get esEmergencia() {
                    return this.tipoAtencion === 'emergencia';
                },

                get textoBotonSubmit() {
                    const esEdicion = @json($esEdicion);
                    if (this.esEnfermeria) {
                        return esEdicion ? 'Guardar cambios y finalizar' : 'Guardar y finalizar atención';
                    }
                    if (this.esEmergencia) {
                        return esEdicion ? 'Guardar cambios y dispensar' : 'Guardar y pasar a dispensación';
                    }
                    return esEdicion ? 'Guardar cambios y continuar' : 'Guardar y continuar a la receta';
                },

                get medicoActual() {
                    return this.medicos.find(m => esMismo(m.id, this.medicoId)) || null;
                },

                get consultorioNombre() {
                    return this.medicoActual ? this.medicoActual.consultorio_nombre : '';
                },

                get esTardio() {
                    return !!this.fecha && this.fecha !== this.fechaRegistro;
                },

                get checklist() {
                    const tardio = this.esTardio ? [{
                        label: 'Motivo del registro tardío',
                        ok: this.motivoTardio.trim().length >= 5
                    }] : [];

                    const consultorioItem = this.requiereSelectConsultorio ? [{
                        label: 'Consultorio',
                        ok: !!this.consultorioId
                    }] : [];

                    const emergenciaItem = this.esEmergencia ? [{
                        label: 'Motivo de emergencia',
                        ok: this.motivoEmergencia.trim().length >= 3
                    }] : [];

                    const clinicosConsulta = this.esConsulta ? [
                        {
                            label: 'Diagnóstico clínico',
                            ok: this.diagnostico.trim().length >= 3
                        },
                        {
                            label: 'Al menos una enfermedad',
                            ok: this.seleccionadas.length > 0
                        },
                    ] : [];

                    return [{
                            label: 'Paciente',
                            ok: !!this.pacienteId
                        },
                        {
                            label: 'Fecha de atención',
                            ok: !!this.fecha && this.fecha <= '{{ now()->toDateString() }}'
                        },
                        ...tardio,
                        {
                            label: this.esConsulta ? 'Médico tratante' : 'Responsable',
                            ok: !!this.medicoId
                        },
                        ...consultorioItem,
                        {
                            label: this.esConsulta ? 'Motivo de la consulta' : 'Motivo de la atención',
                            ok: this.motivo.trim().length >= 3
                        },
                        ...emergenciaItem,
                        ...clinicosConsulta,
                    ];
                },

                get completos() {
                    return this.checklist.filter(i => i.ok).length;
                },

                iniciales(nombre) {
                    const partes = (nombre || '').trim().split(/\s+/).filter(p => !/\d/.test(p));
                    return ((partes[0] || '')[0] || '') + ((partes[1] || '')[0] || '') || '?';
                },

                sincronizarConsultorio() {
                    this.consultorioId = this.medicoActual ? this.medicoActual.consultorio_id : '';
                },

                // ── Paciente ───────────────────────────────────
                buscarPaciente() {
                    clearTimeout(this._timerPaciente);
                    const q = this.pacienteQuery.trim();

                    if (q.length < 2) {
                        this.pacienteResultados = [];
                        this.pacienteAbierto = false;
                        return;
                    }

                    this._timerPaciente = setTimeout(async () => {
                        this.pacienteCargando = true;
                        this.pacienteError = false;
                        try {
                            const res = await fetch(`${cfg.rutas.personas}?q=${encodeURIComponent(q)}`, {
                                headers: {
                                    'Accept': 'application/json'
                                }
                            });
                            if (!res.ok) throw new Error(res.status);
                            this.pacienteResultados = await res.json();
                            this.pacienteActivo = this.pacienteResultados.length ? 0 : -1;
                        } catch (e) {
                            console.error('Error al buscar pacientes:', e);
                            this.pacienteResultados = [];
                            this.pacienteError = true;
                        } finally {
                            this.pacienteCargando = false;
                            this.pacienteAbierto = true;
                        }
                    }, 300);
                },

                elegirPaciente(item) {
                    this.pacienteId = String(item.per_id ?? item.id);
                    this.pacienteNombre = (item.nombre || '').trim();
                    this.pacienteQuery = '';
                    this.pacienteResultados = [];
                    this.pacienteAbierto = false;
                },

                cambiarPaciente() {
                    this.pacienteId = '';
                    this.pacienteNombre = '';
                    this.$nextTick(() => this.$refs.pacienteInput?.focus());
                },

                // ── Enfermedades ───────────────────────────────
                buscarEnfermedades() {
                    clearTimeout(this._timerEnf);
                    const q = this.enfQuery.trim();

                    if (q.length < 2) {
                        this.enfResultados = [];
                        this.enfAbierto = false;
                        return;
                    }

                    this._timerEnf = setTimeout(async () => {
                        this.enfCargando = true;
                        this.enfError = false;
                        try {
                            const res = await fetch(`${cfg.rutas.enfermedades}?q=${encodeURIComponent(q)}`, {
                                headers: {
                                    'Accept': 'application/json'
                                }
                            });
                            if (!res.ok) throw new Error(res.status);
                            const data = await res.json();
                            this.enfResultados = data.filter(e => !this.seleccionadas.some(s => esMismo(s.id, e
                                .id)));
                            this.enfActivo = this.enfResultados.length ? 0 : -1;
                        } catch (e) {
                            console.error('Error al buscar enfermedades:', e);
                            this.enfResultados = [];
                            this.enfError = true;
                        } finally {
                            this.enfCargando = false;
                            this.enfAbierto = true;
                        }
                    }, 300);
                },

                elegirEnfermedad(item) {
                    if (!this.seleccionadas.some(s => esMismo(s.id, item.id))) {
                        this.seleccionadas.push(item);
                    }
                    this.enfQuery = '';
                    this.enfResultados = [];
                    this.enfAbierto = false;
                },

                quitarEnfermedad(id) {
                    this.seleccionadas = this.seleccionadas.filter(s => !esMismo(s.id, id));
                },

                // ── Teclado ────────────────────────────────────
                tecla(e, tipo) {
                    const lista = tipo === 'paciente' ? this.pacienteResultados : this.enfResultados;
                    const abierto = tipo === 'paciente' ? this.pacienteAbierto : this.enfAbierto;
                    const activo = tipo === 'paciente' ? 'pacienteActivo' : 'enfActivo';

                    if (e.key === 'Enter') e.preventDefault();

                    if (!abierto || !lista.length) return;

                    if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        this[activo] = (this[activo] + 1) % lista.length;
                    } else if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        this[activo] = (this[activo] - 1 + lista.length) % lista.length;
                    } else if (e.key === 'Enter' && this[activo] >= 0) {
                        tipo === 'paciente' ?
                            this.elegirPaciente(lista[this[activo]]) :
                            this.elegirEnfermedad(lista[this[activo]]);
                    } else if (e.key === 'Escape') {
                        tipo === 'paciente' ? (this.pacienteAbierto = false) : (this.enfAbierto = false);
                    }
                },
            };
        }
    </script>
</x-app-layout>
