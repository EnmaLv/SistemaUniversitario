<x-app-layout>
    @php
        $nombresModulo = [
            'administracion' => 'Administración',
            'comedor'        => 'Comedor',
            'salud'          => 'Salud',
            'deportes'       => 'Deportes',
            'psicologia'     => 'Psicología',
            'becas'          => 'Becas y Beneficios',
            'transporte'     => 'Transporte Universitario',
        ];
        $nombreModulo = $nombresModulo[$modulo] ?? ucfirst($modulo);
        $esPsicologiaModulo = $modulo === 'psicologia';
        $esAdmin = auth()->user() && (auth()->user()->esSuperAdmin() || auth()->user()->tieneRol(['Administrador', 'administrador']));

        $rutaStore = $esPsicologiaModulo
            ? route('admin.psicologia.maestros.formatos_documentos.store')
            : route('admin.formatos_documentos.store', $modulo);

        $fuentesLista = array_values(is_array($fuentesModulo ?? null) ? $fuentesModulo : []);
        $fuentesPorClave = collect($fuentesLista)->keyBy('clave');

        $plantillasPersonalizadas = $plantillas->filter(fn ($p) => (bool) ($p->es_personalizada_pld ?? false))->values();
        $plantillasOficiales = $plantillas->filter(fn ($p) => ! (bool) ($p->es_personalizada_pld ?? false))->values();

        $abrirModalCrearInicial = $errors->hasAny(['nombre_pld', 'fuente_datos_pld', 'orientacion_pld', 'descripcion_pld']);
        $fuenteInicialCrear = old('fuente_datos_pld', $fuentesLista[0]['clave'] ?? 'ninguna');
    @endphp

    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]"
        x-data="gestorFormatosIndex(@js([
            'fuentes' => $fuentesLista,
            'abrirModalNuevo' => $abrirModalCrearInicial,
            'fuenteCrear' => $fuenteInicialCrear,
            'orientacionCrear' => old('orientacion_pld', 'portrait'),
        ]))"
        @keydown.escape.window="cerrarModales()">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            @if ($errors->any())
                <div class="mb-5 p-4 rounded-2xl border border-red-300 bg-red-50 text-red-900 dark:bg-red-950/40 dark:border-red-900 dark:text-red-200">
                    <p class="text-sm font-bold mb-1">Revisa los datos ingresados:</p>
                    <ul class="list-disc list-inside text-xs space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Encabezado (CERO iconos dentro de h1) --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Formatos de Impresión · {{ $nombreModulo }}
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Crea nuevos reportes y formatos PDF/Word desde cero, configura columnas y personaliza cada documento oficial del módulo.
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-2.5 w-full md:w-auto shrink-0">
                    @if ($esAdmin && ! $esPsicologiaModulo)
                        <a href="{{ route('admin.configuracion.formato_impresion.index') }}"
                            class="w-full sm:w-auto min-h-[42px] inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border text-xs sm:text-sm font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                            style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);">
                            <i class="fas fa-sliders text-red-800 dark:text-red-300"></i>
                            <span>Cintillo y márgenes globales</span>
                        </a>
                    @endif

                    <button type="button" @click="abrirModalNuevo()"
                        class="w-full sm:w-auto min-h-[42px] inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs sm:text-sm font-bold shadow-md active:scale-95 transition-all">
                        <i class="fas fa-plus"></i>
                        <span>+ Nuevo formato desde cero</span>
                    </button>
                </div>
            </div>

            {{-- Nota informativa del formato institucional --}}
            <div class="rounded-2xl border p-4 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm"
                style="background-color: var(--bg-card); border-color: var(--border-color);">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-red-50 dark:bg-red-950/40 text-red-800 dark:text-red-300 flex items-center justify-center shrink-0 mt-0.5">
                        <i class="fas fa-stamp text-base"></i>
                    </div>
                    <div>
                        <p class="text-sm font-bold" style="color: var(--text-main);">
                            Cintillo, pie de página y márgenes institucionales
                        </p>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            El encabezado oficial, pie de página y márgenes de la hoja se aplican automáticamente a todos los formatos oficiales y personalizados del módulo.
                        </p>
                    </div>
                </div>

                @if ($formatoGlobal)
                    <div class="flex flex-wrap items-center gap-2 shrink-0 text-[11px] font-semibold">
                        <span class="px-2.5 py-1 rounded-lg border text-gray-600 dark:text-gray-300" style="border-color: var(--border-color);">
                            Papel: {{ strtoupper($formatoGlobal->tamano_papel_fig ?? 'letter') === 'A4' ? 'A4' : 'Carta' }}
                        </span>
                        <span class="px-2.5 py-1 rounded-lg border text-gray-600 dark:text-gray-300" style="border-color: var(--border-color);">
                            Encabezado: {{ ($formatoGlobal->modo_encabezado_fig ?? 'cintillo') === 'cintillo' ? 'Cintillo' : 'Membrete' }}
                        </span>
                        <span class="px-2.5 py-1 rounded-lg border text-gray-600 dark:text-gray-300" style="border-color: var(--border-color);">
                            Márgenes: {{ $formatoGlobal->margen_superior_mm_fig ?? 18 }}/{{ $formatoGlobal->margen_izquierdo_mm_fig ?? 18 }} mm
                        </span>
                    </div>
                @endif
            </div>

            {{-- SECCIÓN 1: MIS FORMATOS Y REPORTES CREADOS --}}
            @if ($plantillasPersonalizadas->isNotEmpty())
                <section class="mb-9">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-red-800 text-white flex items-center justify-center text-xs shadow-sm">
                                <i class="fas fa-folder-open"></i>
                            </span>
                            <div>
                                <h2 class="text-lg font-extrabold tracking-tight" style="color: var(--text-main);">
                                    Mis Formatos y Reportes Creados
                                </h2>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    Emite reportes reales en PDF o Word filtrando por período, o ajusta su diseño y columnas cuando lo necesites.
                                </p>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-extrabold bg-red-50 text-red-800 border border-red-200 dark:bg-red-950/50 dark:text-red-300 dark:border-red-900">
                            {{ $plantillasPersonalizadas->count() }} {{ $plantillasPersonalizadas->count() === 1 ? 'formato' : 'formatos' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                        @foreach ($plantillasPersonalizadas as $plantilla)
                            @php
                                $rutaEdit = $esPsicologiaModulo
                                    ? route('admin.psicologia.maestros.formatos_documentos.edit', $plantilla->id_pld)
                                    : route('admin.formatos_documentos.edit', $plantilla->id_pld);

                                $rutaDuplicar = $esPsicologiaModulo
                                    ? route('admin.psicologia.maestros.formatos_documentos.duplicar', $plantilla->id_pld)
                                    : route('admin.formatos_documentos.duplicar', $plantilla->id_pld);

                                $rutaDestroy = $esPsicologiaModulo
                                    ? route('admin.psicologia.maestros.formatos_documentos.destroy', $plantilla->id_pld)
                                    : route('admin.formatos_documentos.destroy', $plantilla->id_pld);

                                $rutaEmitir = $esPsicologiaModulo
                                    ? route('admin.psicologia.maestros.formatos_documentos.emitir', $plantilla->id_pld)
                                    : route('admin.formatos_documentos.emitir', $plantilla->id_pld);

                                $esHorizontal = ($plantilla->orientacion_pld ?? 'portrait') === 'landscape';
                                $fuenteClave = $plantilla->fuente_datos_pld ?: 'ninguna';
                                $fuenteInfo = $fuentesPorClave->get($fuenteClave);
                                $fuenteNombre = $fuenteInfo['nombre'] ?? ($fuenteClave === 'ninguna' ? 'Documento libre tipo Word' : ucfirst(str_replace('_', ' ', $fuenteClave)));
                                $tieneFechas = (bool) ($fuenteInfo['tiene_fechas'] ?? false);
                                $filtroExtra = $fuenteInfo['filtro_extra'] ?? null;

                                $payloadEmision = [
                                    'id'           => $plantilla->id_pld,
                                    'nombre'       => $plantilla->nombre_pld,
                                    'fuenteNombre' => $fuenteNombre,
                                    'fuenteClave'  => $fuenteClave,
                                    'tieneFechas'  => $tieneFechas,
                                    'filtroExtra'  => $filtroExtra,
                                    'rutaEmitir'   => $rutaEmitir,
                                ];
                            @endphp

                            <div class="rounded-2xl border-2 p-5 shadow-sm flex flex-col justify-between gap-4 hover:shadow-md transition-all"
                                style="background-color: var(--bg-card); border-color: rgba(153, 27, 27, 0.25);">

                                <div>
                                    <div class="flex items-start justify-between gap-2 mb-3">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[10px] font-extrabold uppercase tracking-wider bg-red-800 text-white shadow-sm">
                                            <i class="fas fa-sparkles"></i>
                                            <span>Personalizado</span>
                                        </span>

                                        <div class="flex flex-wrap items-center justify-end gap-1.5">
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase tracking-wide bg-red-50 text-red-800 border border-red-200 dark:bg-red-950/50 dark:text-red-300 dark:border-red-900">
                                                PDF
                                            </span>
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase tracking-wide bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-900">
                                                WORD
                                            </span>
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-stone-100 text-stone-700 border border-stone-200 dark:bg-stone-800 dark:text-stone-300 dark:border-stone-700">
                                                <i class="fas {{ $esHorizontal ? 'fa-arrows-left-right' : 'fa-arrows-up-down' }} mr-1"></i>
                                                {{ $esHorizontal ? 'Horizontal' : 'Vertical' }}
                                            </span>
                                        </div>
                                    </div>

                                    <h3 class="text-base font-extrabold leading-snug" style="color: var(--text-main);">
                                        {{ $plantilla->nombre_pld }}
                                    </h3>

                                    <p class="mt-1.5 text-xs text-gray-500 dark:text-gray-400 leading-relaxed">
                                        {{ $plantilla->descripcion_pld ?: 'Formato personalizado del módulo listo para emitir reportes.' }}
                                    </p>

                                    <div class="mt-3 pt-3 border-t text-[11px] text-gray-500 dark:text-gray-400 space-y-1.5"
                                        style="border-color: var(--border-color);">
                                        <div class="flex items-center gap-1.5 truncate">
                                            <i class="fas {{ $fuenteClave === 'ninguna' ? 'fa-file-word text-amber-700' : 'fa-table text-red-800' }} shrink-0"></i>
                                            <span class="font-bold">Fuente:</span>
                                            <span class="truncate">{{ $fuenteNombre }}</span>
                                        </div>
                                        <div class="truncate">
                                            <span class="font-bold">Título impreso:</span>
                                            <span>{{ $plantilla->titulo_documento_pld }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="space-y-2 pt-1">
                                    <button type="button"
                                        @click='abrirModalEmitir(@json($payloadEmision))'
                                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold shadow-sm active:scale-95 transition-all">
                                        <i class="fas fa-print"></i>
                                        <span>Emitir reporte (PDF / Word)</span>
                                    </button>

                                    <div class="flex flex-wrap gap-1.5">
                                        <a href="{{ $rutaEdit }}"
                                            class="flex-1 min-w-[100px] min-h-[38px] inline-flex items-center justify-center gap-1 px-2.5 py-2 rounded-xl border text-[11px] font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                                            style="border-color: var(--border-color); color: var(--text-main);">
                                            <i class="fas fa-pen-nib text-red-800"></i>
                                            <span>Editar diseño</span>
                                        </a>

                                        <form action="{{ $rutaDuplicar }}" method="POST" class="contents">
                                            @csrf
                                            <button type="submit"
                                                class="flex-1 min-w-[88px] min-h-[38px] inline-flex items-center justify-center gap-1 px-2.5 py-2 rounded-xl border text-[11px] font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                                                style="border-color: var(--border-color); color: var(--text-main);">
                                                <i class="fas fa-copy text-gray-500"></i>
                                                <span>Duplicar</span>
                                            </button>
                                        </form>

                                        <form id="form-eliminar-{{ $plantilla->id_pld }}" action="{{ $rutaDestroy }}" method="POST" class="contents">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button"
                                                @click="confirmarEliminar({{ $plantilla->id_pld }}, @js($plantilla->nombre_pld))"
                                                class="flex-1 min-w-[88px] min-h-[38px] inline-flex items-center justify-center gap-1 px-2.5 py-2 rounded-xl border border-red-200 dark:border-red-900/60 text-red-700 dark:text-red-300 text-[11px] font-bold hover:bg-red-50 dark:hover:bg-red-950/30 transition-all">
                                                <i class="fas fa-trash-alt"></i>
                                                <span>Eliminar</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- SECCIÓN 2: FORMATOS OFICIALES DEL MÓDULO --}}
            <section>
                @if ($plantillasOficiales->isNotEmpty() || $plantillasPersonalizadas->isNotEmpty())
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-stone-100 dark:bg-stone-800 text-red-800 dark:text-red-300 border flex items-center justify-center text-xs"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-shield-halved"></i>
                            </span>
                            <div>
                                <h2 class="text-lg font-extrabold tracking-tight" style="color: var(--text-main);">
                                    Formatos Oficiales del Módulo
                                </h2>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    Plantillas base del sistema. Puedes personalizarlas directamente o usarlas como base para crear una copia.
                                </p>
                            </div>
                        </div>
                    </div>
                @endif

                @if ($plantillas->isEmpty())
                    <div class="rounded-2xl border p-12 text-center shadow-sm"
                        style="background-color: var(--bg-card); border-color: var(--border-color);">
                        <div class="w-14 h-14 mx-auto rounded-2xl bg-red-50 dark:bg-red-950/30 text-red-700 dark:text-red-300 flex items-center justify-center mb-3">
                            <i class="fas fa-file-lines text-2xl"></i>
                        </div>
                        <h2 class="text-base font-bold" style="color: var(--text-main);">
                            No hay formatos registrados para {{ $nombreModulo }}
                        </h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 mb-4">
                            Crea tu primer reporte o documento personalizado desde cero con el botón superior.
                        </p>
                        <button type="button" @click="abrirModalNuevo()"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-bold shadow-sm transition-all">
                            <i class="fas fa-plus"></i>
                            <span>+ Nuevo formato desde cero</span>
                        </button>
                    </div>
                @elseif ($plantillasOficiales->isEmpty())
                    <div class="rounded-2xl border p-6 text-center text-xs text-gray-500 dark:text-gray-400"
                        style="background-color: var(--bg-card); border-color: var(--border-color);">
                        No hay formatos oficiales base registrados en este módulo.
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                        @foreach ($plantillasOficiales as $plantilla)
                            @php
                                $rutaEdit = $esPsicologiaModulo
                                    ? route('admin.psicologia.maestros.formatos_documentos.edit', $plantilla->id_pld)
                                    : route('admin.formatos_documentos.edit', $plantilla->id_pld);

                                $rutaDuplicar = $esPsicologiaModulo
                                    ? route('admin.psicologia.maestros.formatos_documentos.duplicar', $plantilla->id_pld)
                                    : route('admin.formatos_documentos.duplicar', $plantilla->id_pld);

                                $rutaPreview = $esPsicologiaModulo
                                    ? route('admin.psicologia.maestros.formatos_documentos.preview_pdf', $plantilla->id_pld)
                                    : route('admin.formatos_documentos.preview_pdf', $plantilla->id_pld);

                                $soportaWord = str_contains(strtolower((string) $plantilla->formatos_pld), 'word');
                                $esHorizontal = ($plantilla->orientacion_pld ?? 'portrait') === 'landscape';
                            @endphp

                            <div class="rounded-2xl border p-5 shadow-sm flex flex-col justify-between gap-4 hover:shadow-md transition-all"
                                style="background-color: var(--bg-card); border-color: var(--border-color);">

                                <div>
                                    <div class="flex items-start justify-between gap-3 mb-3">
                                        <div class="w-10 h-10 rounded-xl bg-red-800/10 text-red-800 dark:text-red-300 flex items-center justify-center shrink-0">
                                            <i class="fas fa-file-alt text-lg"></i>
                                        </div>

                                        <div class="flex flex-wrap items-center justify-end gap-1.5">
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase tracking-wide bg-red-50 text-red-800 border border-red-200 dark:bg-red-950/50 dark:text-red-300 dark:border-red-900">
                                                PDF
                                            </span>
                                            @if ($soportaWord)
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase tracking-wide bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-900">
                                                    WORD
                                                </span>
                                            @endif
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-stone-100 text-stone-700 border border-stone-200 dark:bg-stone-800 dark:text-stone-300 dark:border-stone-700">
                                                <i class="fas {{ $esHorizontal ? 'fa-arrows-left-right' : 'fa-arrows-up-down' }} mr-1"></i>
                                                {{ $esHorizontal ? 'Horizontal' : 'Vertical' }}
                                            </span>
                                        </div>
                                    </div>

                                    <h3 class="text-base font-extrabold leading-snug" style="color: var(--text-main);">
                                        {{ $plantilla->nombre_pld }}
                                    </h3>

                                    <p class="mt-1.5 text-xs text-gray-500 dark:text-gray-400 leading-relaxed">
                                        {{ $plantilla->descripcion_pld ?: 'Documento oficial configurable del módulo.' }}
                                    </p>

                                    <div class="mt-3 pt-3 border-t text-[11px] text-gray-500 dark:text-gray-400 space-y-1"
                                        style="border-color: var(--border-color);">
                                        <div class="truncate">
                                            <span class="font-bold">Título actual:</span>
                                            <span>{{ $plantilla->titulo_documento_pld }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="space-y-2 pt-1">
                                    <div class="flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-2">
                                        <a href="{{ $rutaEdit }}"
                                            class="flex-1 min-h-[40px] inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-bold shadow-sm active:scale-95 transition-all">
                                            <i class="fas fa-pen-nib"></i>
                                            <span>Personalizar formato</span>
                                        </a>

                                        <a href="{{ $rutaPreview }}" target="_blank"
                                            class="w-full sm:w-auto min-h-[40px] inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl border text-xs font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                                            style="border-color: var(--border-color); color: var(--text-main);"
                                            title="Abrir vista previa PDF en una pestaña nueva">
                                            <i class="fas fa-file-pdf text-red-700"></i>
                                            <span>Vista previa PDF</span>
                                        </a>
                                    </div>

                                    <form action="{{ $rutaDuplicar }}" method="POST">
                                        @csrf
                                        <button type="submit"
                                            class="w-full min-h-[40px] inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl border text-xs font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                                            style="border-color: var(--border-color); color: var(--text-main);">
                                            <i class="fas fa-copy text-gray-500"></i>
                                            <span>Usar como base (Duplicar)</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        {{-- MODAL 1: CREAR NUEVO FORMATO DESDE CERO (#modalNuevoFormato) --}}
        <div id="modalNuevoFormato"
            x-show="modalNuevoAbierto"
            x-transition.opacity
            style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">

            <div @click.outside="modalNuevoAbierto = false"
                class="w-full max-w-xl max-h-[92vh] overflow-y-auto rounded-2xl border shadow-2xl"
                style="background-color: var(--bg-card); border-color: var(--border-color);">

                {{-- Cabecera estilo Categorías --}}
                <div class="px-6 py-4 bg-red-800 text-white flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center">
                            <i class="fas fa-file-circle-plus text-base"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-extrabold leading-tight">Nuevo formato desde cero</h3>
                            <p class="text-[11px] text-red-100">Módulo {{ $nombreModulo }} · PDF y Word</p>
                        </div>
                    </div>
                    <button type="button" @click="modalNuevoAbierto = false"
                        class="w-8 h-8 rounded-lg hover:bg-white/15 flex items-center justify-center text-white transition-all">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form action="{{ $rutaStore }}" method="POST" class="p-6 space-y-4">
                    @csrf

                    <div>
                        <label for="nuevo_nombre_pld" class="block text-xs font-extrabold uppercase tracking-wide mb-1.5" style="color: var(--text-main);">
                            Nombre del formato <span class="text-red-700">*</span>
                        </label>
                        <input id="nuevo_nombre_pld" type="text" name="nombre_pld" required maxlength="180"
                            value="{{ old('nombre_pld') }}"
                            placeholder="Ej. Reporte Mensual de Platos Servidos"
                            class="w-full rounded-xl border px-3.5 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-700/30 focus:border-red-700"
                            style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);">
                    </div>

                    <div>
                        <label for="nuevo_fuente_datos_pld" class="block text-xs font-extrabold uppercase tracking-wide mb-1.5" style="color: var(--text-main);">
                            ¿Qué datos automáticos deseas incluir? <span class="text-red-700">*</span>
                        </label>
                        <select id="nuevo_fuente_datos_pld" name="fuente_datos_pld" required
                            x-model="fuenteCrear"
                            class="w-full rounded-xl border px-3.5 py-2.5 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-red-700/30 focus:border-red-700"
                            style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);">
                            @foreach ($fuentesLista as $fuente)
                                <option value="{{ $fuente['clave'] }}">
                                    {{ $fuente['nombre'] }}
                                </option>
                            @endforeach
                        </select>

                        <template x-if="fuenteSeleccionada()">
                            <div class="mt-2 p-3 rounded-xl border border-red-200 dark:border-red-900/60 bg-red-50/70 dark:bg-red-950/30 text-xs space-y-1">
                                <p class="font-bold text-red-900 dark:text-red-200" x-text="fuenteSeleccionada().descripcion"></p>
                                <div class="flex flex-wrap items-center gap-2 pt-0.5 text-[11px] text-gray-600 dark:text-gray-300">
                                    <span x-show="fuenteSeleccionada().clave === 'ninguna'" class="font-semibold">
                                        <i class="fas fa-file-word text-amber-700 mr-1"></i>
                                        Hoja libre editable tipo Word (sin tabla automática)
                                    </span>
                                    <span x-show="fuenteSeleccionada().clave !== 'ninguna'" class="font-semibold">
                                        <i class="fas fa-table text-red-800 mr-1"></i>
                                        Tabla configurable con columnas seleccionables
                                    </span>
                                    <span x-show="fuenteSeleccionada().tiene_fechas" class="font-semibold">
                                        · <i class="fas fa-calendar-alt text-red-800 mx-1"></i> Permite filtrar por mes o rango de fechas
                                    </span>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div>
                        <span class="block text-xs font-extrabold uppercase tracking-wide mb-1.5" style="color: var(--text-main);">
                            Orientación de la hoja <span class="text-red-700">*</span>
                        </span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer transition-all"
                                :class="orientacionCrear === 'portrait' ? 'border-red-700 bg-red-50/60 dark:bg-red-950/30 ring-1 ring-red-700' : ''"
                                style="border-color: var(--border-color);">
                                <input type="radio" name="orientacion_pld" value="portrait" x-model="orientacionCrear"
                                    class="text-red-800 focus:ring-red-700">
                                <div>
                                    <span class="block text-xs font-extrabold" style="color: var(--text-main);">Vertical (Retrato)</span>
                                    <span class="block text-[10px] text-gray-500">Ideal para oficios y listados cortos</span>
                                </div>
                            </label>

                            <label class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer transition-all"
                                :class="orientacionCrear === 'landscape' ? 'border-red-700 bg-red-50/60 dark:bg-red-950/30 ring-1 ring-red-700' : ''"
                                style="border-color: var(--border-color);">
                                <input type="radio" name="orientacion_pld" value="landscape" x-model="orientacionCrear"
                                    class="text-red-800 focus:ring-red-700">
                                <div>
                                    <span class="block text-xs font-extrabold" style="color: var(--text-main);">Horizontal (Paisaje)</span>
                                    <span class="block text-[10px] text-gray-500">Recomendado para tablas amplias</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label for="nuevo_descripcion_pld" class="block text-xs font-extrabold uppercase tracking-wide mb-1.5" style="color: var(--text-main);">
                            Descripción breve <span class="text-gray-400 font-normal">(opcional)</span>
                        </label>
                        <textarea id="nuevo_descripcion_pld" name="descripcion_pld" rows="2" maxlength="350"
                            placeholder="Describe brevemente para qué se utiliza este reporte o documento..."
                            class="w-full rounded-xl border px-3.5 py-2 text-xs font-medium focus:outline-none focus:ring-2 focus:ring-red-700/30 focus:border-red-700"
                            style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);">{{ old('descripcion_pld') }}</textarea>
                    </div>

                    <div class="pt-3 border-t flex flex-col-reverse sm:flex-row sm:items-center justify-end gap-2.5" style="border-color: var(--border-color);">
                        <button type="button" @click="modalNuevoAbierto = false"
                            class="w-full sm:w-auto min-h-[40px] px-4 py-2.5 rounded-xl border text-xs font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                            style="border-color: var(--border-color); color: var(--text-main);">
                            Cancelar
                        </button>
                        <button type="submit"
                            class="w-full sm:w-auto min-h-[40px] inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold shadow-md active:scale-95 transition-all">
                            <i class="fas fa-wand-magic-sparkles"></i>
                            <span>Crear y diseñar formato</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL 2: EMISIÓN RÁPIDA DE REPORTE PDF / WORD (#modalEmitirReporte) --}}
        <div id="modalEmitirReporte"
            x-show="modalEmitirAbierto"
            x-transition.opacity
            style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">

            <div @click.outside="modalEmitirAbierto = false"
                class="w-full max-w-lg max-h-[92vh] overflow-y-auto rounded-2xl border shadow-2xl"
                style="background-color: var(--bg-card); border-color: var(--border-color);">

                <div class="px-6 py-4 bg-red-800 text-white flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center shrink-0">
                            <i class="fas fa-print text-base"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-base font-extrabold leading-tight truncate" x-text="emitirCfg.nombre || 'Emitir reporte'"></h3>
                            <p class="text-[11px] text-red-100 truncate" x-text="'Fuente: ' + (emitirCfg.fuenteNombre || '')"></p>
                        </div>
                    </div>
                    <button type="button" @click="modalEmitirAbierto = false"
                        class="w-8 h-8 rounded-lg hover:bg-white/15 flex items-center justify-center text-white transition-all shrink-0">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    {{-- Período (solo si tiene_fechas es true) --}}
                    <template x-if="emitirCfg.tieneFechas">
                        <div class="space-y-3">
                            <div>
                                <label class="block text-xs font-extrabold uppercase tracking-wide mb-1.5" style="color: var(--text-main);">
                                    Período del reporte
                                </label>
                                <select x-model="filtrosEmitir.rango"
                                    class="w-full rounded-xl border px-3.5 py-2.5 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-red-700/30 focus:border-red-700"
                                    style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);">
                                    <option value="este_mes">Este mes</option>
                                    <option value="hoy">Hoy</option>
                                    <option value="esta_semana">Esta semana</option>
                                    <option value="este_anio">Este año</option>
                                    <option value="todo">Todo el historial</option>
                                    <option value="personalizado">Rango personalizado (Desde / Hasta)</option>
                                </select>
                            </div>

                            <div x-show="filtrosEmitir.rango === 'personalizado'" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold mb-1" style="color: var(--text-main);">Desde</label>
                                    <input type="date" x-model="filtrosEmitir.fecha_desde"
                                        class="w-full rounded-xl border px-3 py-2 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-red-700/30"
                                        style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold mb-1" style="color: var(--text-main);">Hasta</label>
                                    <input type="date" x-model="filtrosEmitir.fecha_hasta"
                                        class="w-full rounded-xl border px-3 py-2 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-red-700/30"
                                        style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);">
                                </div>
                            </div>
                        </div>
                    </template>

                    {{-- Filtro adicional dinámico (si la fuente define filtro_extra) --}}
                    <template x-if="emitirCfg.filtroExtra">
                        <div>
                            <label class="block text-xs font-extrabold uppercase tracking-wide mb-1.5" style="color: var(--text-main);"
                                x-text="emitirCfg.filtroExtra.etiqueta || 'Filtro adicional'"></label>
                            <select x-model="filtrosEmitir.filtro_extra"
                                class="w-full rounded-xl border px-3.5 py-2.5 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-red-700/30"
                                style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);">
                                <option value="">Todos</option>
                                <template x-for="op in opcionesFiltroExtra()" :key="op.value">
                                    <option :value="op.value" x-text="op.label"></option>
                                </template>
                            </select>
                        </div>
                    </template>

                    {{-- Búsqueda opcional --}}
                    <template x-if="emitirCfg.fuenteClave !== 'ninguna'">
                        <div>
                            <label class="block text-xs font-extrabold uppercase tracking-wide mb-1.5" style="color: var(--text-main);">
                                Búsqueda opcional <span class="text-gray-400 font-normal">(para filtrar filas)</span>
                            </label>
                            <input type="text" x-model="filtrosEmitir.buscar"
                                placeholder="Escribe texto para filtrar resultados..."
                                class="w-full rounded-xl border px-3.5 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-700/30"
                                style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);">
                        </div>
                    </template>

                    <template x-if="!emitirCfg.tieneFechas && !emitirCfg.filtroExtra && emitirCfg.fuenteClave === 'ninguna'">
                        <div class="p-3.5 rounded-xl border border-stone-200 dark:border-stone-700 bg-stone-50 dark:bg-stone-900/40 text-xs text-gray-600 dark:text-gray-300">
                            Este es un documento libre tipo Word. Elige el formato en el que deseas emitirlo ahora mismo.
                        </div>
                    </template>

                    {{-- Botones de salida --}}
                    <div class="pt-3 border-t space-y-2.5" style="border-color: var(--border-color);">
                        <span class="block text-[11px] font-extrabold uppercase tracking-wider text-gray-500">
                            Formato de salida
                        </span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <a :href="urlEmitir('pdf')" target="_blank"
                                class="inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold shadow-sm active:scale-95 transition-all">
                                <i class="fas fa-file-pdf"></i>
                                <span>Ver / Imprimir PDF</span>
                            </a>

                            <a :href="urlEmitir('word')"
                                class="inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-amber-700 hover:bg-amber-800 text-white text-xs font-extrabold shadow-sm active:scale-95 transition-all">
                                <i class="fas fa-file-word"></i>
                                <span>Descargar Word (.docx)</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function gestorFormatosIndex(cfg) {
            return {
                fuentes: Array.isArray(cfg.fuentes) ? cfg.fuentes : [],
                modalNuevoAbierto: Boolean(cfg.abrirModalNuevo),
                fuenteCrear: cfg.fuenteCrear || 'ninguna',
                orientacionCrear: cfg.orientacionCrear || 'portrait',

                modalEmitirAbierto: false,
                emitirCfg: {
                    id: null,
                    nombre: '',
                    fuenteNombre: '',
                    fuenteClave: 'ninguna',
                    tieneFechas: false,
                    filtroExtra: null,
                    rutaEmitir: '',
                },
                filtrosEmitir: {
                    rango: 'este_mes',
                    fecha_desde: '',
                    fecha_hasta: '',
                    filtro_extra: '',
                    buscar: '',
                },

                fuenteSeleccionada() {
                    return this.fuentes.find((f) => f.clave === this.fuenteCrear) || this.fuentes[0] || null;
                },

                abrirModalNuevo() {
                    this.modalEmitirAbierto = false;
                    this.modalNuevoAbierto = true;
                },

                abrirModalEmitir(payload) {
                    this.modalNuevoAbierto = false;
                    this.emitirCfg = Object.assign({
                        id: null,
                        nombre: '',
                        fuenteNombre: '',
                        fuenteClave: 'ninguna',
                        tieneFechas: false,
                        filtroExtra: null,
                        rutaEmitir: '',
                    }, payload || {});

                    this.filtrosEmitir = {
                        rango: 'este_mes',
                        fecha_desde: '',
                        fecha_hasta: '',
                        filtro_extra: '',
                        buscar: '',
                    };
                    this.modalEmitirAbierto = true;
                },

                cerrarModales() {
                    this.modalNuevoAbierto = false;
                    this.modalEmitirAbierto = false;
                },

                opcionesFiltroExtra() {
                    const opciones = this.emitirCfg?.filtroExtra?.opciones;
                    if (!opciones) return [];
                    if (Array.isArray(opciones)) {
                        return opciones.map((item) => {
                            if (item && typeof item === 'object') {
                                const val = item.valor ?? item.value ?? item.clave ?? item.id ?? '';
                                const lbl = item.etiqueta ?? item.label ?? item.nombre ?? String(val);
                                return { value: String(val), label: String(lbl) };
                            }
                            return { value: String(item), label: String(item) };
                        });
                    }
                    if (typeof opciones === 'object') {
                        return Object.entries(opciones).map(([val, lbl]) => ({
                            value: String(val),
                            label: String(lbl),
                        }));
                    }
                    return [];
                },

                urlEmitir(formato) {
                    if (!this.emitirCfg.rutaEmitir) return '#';
                    const params = new URLSearchParams();
                    params.set('formato', formato);

                    if (this.emitirCfg.tieneFechas) {
                        params.set('rango', this.filtrosEmitir.rango || 'este_mes');
                        if (this.filtrosEmitir.rango === 'personalizado') {
                            if (this.filtrosEmitir.fecha_desde) params.set('fecha_desde', this.filtrosEmitir.fecha_desde);
                            if (this.filtrosEmitir.fecha_hasta) params.set('fecha_hasta', this.filtrosEmitir.fecha_hasta);
                        }
                    }

                    if (this.emitirCfg.filtroExtra && this.filtrosEmitir.filtro_extra) {
                        params.set('filtro_extra', this.filtrosEmitir.filtro_extra);
                    }

                    if (this.filtrosEmitir.buscar && this.filtrosEmitir.buscar.trim() !== '') {
                        params.set('buscar', this.filtrosEmitir.buscar.trim());
                    }

                    const sep = this.emitirCfg.rutaEmitir.includes('?') ? '&' : '?';
                    return this.emitirCfg.rutaEmitir + sep + params.toString();
                },

                confirmarEliminar(id, nombre) {
                    const form = document.getElementById('form-eliminar-' + id);
                    if (!form) return;

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: '¿Eliminar formato personalizado?',
                            text: 'Se eliminará "' + nombre + '" de forma permanente.',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#991b1b',
                            cancelButtonColor: '#6b7280',
                            confirmButtonText: 'Sí, eliminar',
                            cancelButtonText: 'Cancelar'
                        }).then((res) => {
                            if (res.isConfirmed) {
                                form.submit();
                            }
                        });
                    } else if (confirm('¿Eliminar el formato "' + nombre + '"?')) {
                        form.submit();
                    }
                }
            };
        }
    </script>
</x-app-layout>
