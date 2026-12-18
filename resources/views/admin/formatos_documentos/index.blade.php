<x-app-layout>
    @php
        $nombresModulo = [
            'administracion' => 'Administración',
            'comedor'        => 'Comedor',
            'salud'          => 'Salud',
            'deportes'       => 'Deportes',
            'psicologia'     => 'Psicología',
        ];
        $nombreModulo = $nombresModulo[$modulo] ?? ucfirst($modulo);
        $esPsicologiaModulo = $modulo === 'psicologia';
        $esAdmin = auth()->user() && (auth()->user()->esSuperAdmin() || auth()->user()->tieneRol(['Administrador', 'administrador']));
    @endphp

    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            {{-- Encabezado --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Formatos de Impresión · {{ $nombreModulo }}
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Personaliza de forma visual el título, redacción, secciones y firmas de cada documento oficial del módulo.
                    </p>
                </div>

                @if ($esAdmin && ! $esPsicologiaModulo)
                    <a href="{{ route('admin.configuracion.formato_impresion.index') }}"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-sm font-bold shadow-md active:scale-95 transition-all shrink-0">
                        <i class="fas fa-sliders"></i>
                        <span>Configurar cintillo y márgenes globales</span>
                    </a>
                @endif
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
                            El encabezado oficial, pie de página y márgenes de la hoja son gestionados de manera centralizada por Administración para mantener la identidad institucional.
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

            {{-- Listado de Plantillas --}}
            @if ($plantillas->isEmpty())
                <div class="rounded-2xl border p-12 text-center shadow-sm"
                    style="background-color: var(--bg-card); border-color: var(--border-color);">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-red-50 dark:bg-red-950/30 text-red-700 dark:text-red-300 flex items-center justify-center mb-3">
                        <i class="fas fa-file-lines text-2xl"></i>
                    </div>
                    <h2 class="text-base font-bold" style="color: var(--text-main);">
                        No hay formatos registrados para {{ $nombreModulo }}
                    </h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                        Cuando el módulo tenga plantillas configuradas aparecerán listadas aquí para su personalización.
                    </p>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                    @foreach ($plantillas as $plantilla)
                        @php
                            $rutaEdit = $esPsicologiaModulo
                                ? route('admin.psicologia.maestros.formatos_documentos.edit', $plantilla->id_pld)
                                : route('admin.formatos_documentos.edit', $plantilla->id_pld);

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

                                <h2 class="text-base font-extrabold leading-snug" style="color: var(--text-main);">
                                    {{ $plantilla->nombre_pld }}
                                </h2>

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

                            <div class="flex items-center gap-2 pt-1">
                                <a href="{{ $rutaEdit }}"
                                    class="flex-1 inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-bold shadow-sm active:scale-95 transition-all">
                                    <i class="fas fa-pen-nib"></i>
                                    <span>Personalizar formato</span>
                                </a>

                                <a href="{{ $rutaPreview }}" target="_blank"
                                    class="inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl border text-xs font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                                    style="border-color: var(--border-color); color: var(--text-main);"
                                    title="Abrir vista previa PDF en una pestaña nueva">
                                    <i class="fas fa-file-pdf text-red-700"></i>
                                    <span>PDF</span>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
