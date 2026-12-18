<x-app-layout>
    @php
        $esPsicologia = $plantilla->modulo_pld === 'psicologia';

        $rutaVolver = $esPsicologia
            ? route('admin.psicologia.maestros.formatos_documentos.index')
            : route('admin.formatos_documentos.modulo', $plantilla->modulo_pld);

        $rutaUpdate = $esPsicologia
            ? route('admin.psicologia.maestros.formatos_documentos.update', $plantilla->id_pld)
            : route('admin.formatos_documentos.update', $plantilla->id_pld);

        $rutaRestaurar = $esPsicologia
            ? route('admin.psicologia.maestros.formatos_documentos.restaurar', $plantilla->id_pld)
            : route('admin.formatos_documentos.restaurar', $plantilla->id_pld);

        $rutaPreview = $esPsicologia
            ? route('admin.psicologia.maestros.formatos_documentos.preview_pdf', $plantilla->id_pld)
            : route('admin.formatos_documentos.preview_pdf', $plantilla->id_pld);

        $bloquesIniciales = is_array($plantilla->bloques_json_pld) ? $plantilla->bloques_json_pld : [];
        $firmasIniciales  = is_array($plantilla->firmas_json_pld) ? $plantilla->firmas_json_pld : [];
        $camposBd         = is_array($plantilla->campos_bd_json_pld) ? $plantilla->campos_bd_json_pld : [];

        $urlCintillo = \App\Services\FormatoDocumentoService::urlPublicaImagen($formatoGlobal->cintillo_path_fig ?? null);
        $urlLogoIzq  = \App\Services\FormatoDocumentoService::urlPublicaImagen($formatoGlobal->logo_izq_path_fig ?? null);
        $urlLogoDer  = \App\Services\FormatoDocumentoService::urlPublicaImagen($formatoGlobal->logo_der_path_fig ?? null);
        $urlPieImg   = \App\Services\FormatoDocumentoService::urlPublicaImagen($formatoGlobal->pie_imagen_path_fig ?? null);

        $editorConfig = [
            'titulo'           => old('titulo_documento_pld', $plantilla->titulo_documento_pld ?? ''),
            'subtitulo'        => old('subtitulo_documento_pld', $plantilla->subtitulo_documento_pld ?? ''),
            'alineacionTitulo' => old('alineacion_titulo_pld', $plantilla->alineacion_titulo_pld ?? 'center'),
            'offsetTituloX'    => (int) old('offset_titulo_x_mm_pld', $plantilla->offset_titulo_x_mm_pld ?? 0),
            'tamanoTitulo'     => (int) old('tamano_titulo_px_pld', $plantilla->tamano_titulo_px_pld ?? 18),
            'orientacion'      => old('orientacion_pld', $plantilla->orientacion_pld ?? 'portrait'),
            'textoIntro'       => old('texto_intro_pld', $plantilla->texto_intro_pld ?? ''),
            'textoCierre'      => old('texto_cierre_pld', $plantilla->texto_cierre_pld ?? ''),
            'bloquesRaw'       => old('bloques_json') ? json_decode(old('bloques_json'), true) : $bloquesIniciales,
            'firmasRaw'        => old('firmas_json') ? json_decode(old('firmas_json'), true) : $firmasIniciales,
            'camposBd'         => $camposBd,
            'colorAcento'      => $formatoGlobal->color_acento_fig ?? '#991B1B',
            'fuente'           => $formatoGlobal->fuente_fig ?? 'Helvetica',
        ];
    @endphp

    <div class="pt-5 pb-12 min-h-[calc(100vh-4rem)]" x-data="editorWordDocumento(@js($editorConfig))">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            @if ($errors->any())
                <div class="mb-4 p-4 rounded-2xl border border-red-300 bg-red-50 text-red-900 dark:bg-red-950/40 dark:border-red-900 dark:text-red-200">
                    <p class="text-sm font-bold mb-1">Revisa los campos del formato:</p>
                    <ul class="list-disc list-inside text-xs space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Título limpio de la página (CERO iconos dentro de h1) --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Editor Visual · {{ $plantilla->nombre_pld }}
                    </h1>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Haz clic directamente sobre la hoja para editar textos, arrastra los bloques para reordenar o desliza el título horizontalmente.
                    </p>
                </div>
                <div class="flex items-center gap-2 text-xs">
                    <span class="px-2.5 py-1 rounded-lg bg-red-50 text-red-800 border border-red-200 font-bold dark:bg-red-950/40 dark:text-red-300 dark:border-red-900">
                        PDF
                    </span>
                    @if (str_contains(strtolower((string) $plantilla->formatos_pld), 'word'))
                        <span class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 font-bold dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-900">
                            WORD
                        </span>
                    @endif
                </div>
            </div>

            {{-- Barra Superior de Herramientas Estilo Word --}}
            <div class="sticky top-16 z-20 rounded-2xl border p-2.5 mb-5 shadow-md backdrop-blur-md flex flex-wrap items-center justify-between gap-2"
                style="background-color: var(--bg-card); border-color: var(--border-color);">

                {{-- Grupo Izquierdo: Navegación + Formato de texto + Hoja --}}
                <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                    <a href="{{ $rutaVolver }}"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border text-xs font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                        style="border-color: var(--border-color); color: var(--text-main);">
                        <i class="fas fa-arrow-left"></i>
                        <span>Volver</span>
                    </a>

                    <div class="h-6 w-px bg-gray-200 dark:bg-gray-700 hidden sm:block"></div>

                    {{-- Alineación del bloque activo --}}
                    <div class="inline-flex rounded-xl border p-0.5" style="border-color: var(--border-color);" title="Alineación del bloque seleccionado">
                        <button type="button" @click="aplicarAlineacion('left')"
                            :class="alineacionActiva() === 'left' ? 'bg-red-800 text-white' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/10'"
                            class="px-2.5 py-1.5 rounded-lg text-xs transition-all" title="Alinear a la izquierda">
                            <i class="fas fa-align-left"></i>
                        </button>
                        <button type="button" @click="aplicarAlineacion('center')"
                            :class="alineacionActiva() === 'center' ? 'bg-red-800 text-white' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/10'"
                            class="px-2.5 py-1.5 rounded-lg text-xs transition-all" title="Centrar">
                            <i class="fas fa-align-center"></i>
                        </button>
                        <button type="button" @click="aplicarAlineacion('right')"
                            :class="alineacionActiva() === 'right' ? 'bg-red-800 text-white' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/10'"
                            class="px-2.5 py-1.5 rounded-lg text-xs transition-all" title="Alinear a la derecha">
                            <i class="fas fa-align-right"></i>
                        </button>
                        <button type="button" @click="aplicarAlineacion('justify')"
                            x-show="bloqueActivoTipo() !== 'titulo'"
                            :class="alineacionActiva() === 'justify' ? 'bg-red-800 text-white' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/10'"
                            class="px-2.5 py-1.5 rounded-lg text-xs transition-all" title="Justificar párrafo">
                            <i class="fas fa-align-justify"></i>
                        </button>
                    </div>

                    {{-- Tamaño del Título --}}
                    <div class="inline-flex items-center rounded-xl border p-0.5 gap-1" style="border-color: var(--border-color);" title="Tamaño del título principal">
                        <button type="button" @click="cambiarTamanoTitulo(-1)"
                            class="px-2 py-1.5 rounded-lg text-xs font-bold hover:bg-gray-100 dark:hover:bg-white/10" style="color: var(--text-main);">
                            A-
                        </button>
                        <span class="text-[11px] font-extrabold px-1 text-red-800 dark:text-red-300" x-text="tamanoTitulo + 'px'"></span>
                        <button type="button" @click="cambiarTamanoTitulo(1)"
                            class="px-2 py-1.5 rounded-lg text-xs font-bold hover:bg-gray-100 dark:hover:bg-white/10" style="color: var(--text-main);">
                            A+
                        </button>
                    </div>

                    {{-- Orientación de hoja --}}
                    <div class="inline-flex rounded-xl border p-0.5" style="border-color: var(--border-color);">
                        <button type="button" @click="orientacion = 'portrait'"
                            :class="orientacion === 'portrait' ? 'bg-red-800 text-white' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/10'"
                            class="px-2.5 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1 transition-all">
                            <i class="fas fa-file"></i>
                            <span class="hidden md:inline">Vertical</span>
                        </button>
                        <button type="button" @click="orientacion = 'landscape'"
                            :class="orientacion === 'landscape' ? 'bg-red-800 text-white' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/10'"
                            class="px-2.5 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1 transition-all">
                            <i class="fas fa-file-alt fa-rotate-90"></i>
                            <span class="hidden md:inline">Horizontal</span>
                        </button>
                    </div>

                    {{-- Insertar elementos --}}
                    <button type="button" @click="agregarParrafo()"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-red-200 dark:border-red-900 bg-red-50/70 dark:bg-red-950/30 text-red-800 dark:text-red-300 hover:bg-red-100 text-xs font-bold transition-all">
                        <i class="fas fa-plus"></i>
                        <span>Agregar párrafo o cláusula</span>
                    </button>

                    <button type="button" @click="agregarFirma()"
                        :disabled="firmas.length >= 3"
                        :class="firmas.length >= 3 ? 'opacity-40 cursor-not-allowed' : 'hover:bg-red-100'"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-red-200 dark:border-red-900 bg-red-50/70 dark:bg-red-950/30 text-red-800 dark:text-red-300 text-xs font-bold transition-all">
                        <i class="fas fa-signature"></i>
                        <span>Agregar firma</span>
                    </button>
                </div>

                {{-- Grupo Derecho: Preview, Restaurar, Guardar --}}
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ $rutaPreview }}" target="_blank"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border text-xs font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                        style="border-color: var(--border-color); color: var(--text-main);">
                        <i class="fas fa-file-pdf text-red-700"></i>
                        <span>Vista previa PDF real</span>
                    </a>

                    <button type="button" @click="confirmarRestaurar()"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border text-xs font-bold hover:bg-red-50 dark:hover:bg-red-950/30 transition-all"
                        style="border-color: var(--border-color); color: var(--text-main);">
                        <i class="fas fa-rotate-left text-gray-500"></i>
                        <span>Restaurar original</span>
                    </button>

                    <button type="button" @click="enviarFormulario()"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs sm:text-sm font-bold shadow-md active:scale-95 transition-all">
                        <i class="fas fa-save"></i>
                        <span>Guardar formato</span>
                    </button>
                </div>
            </div>

            {{-- Formulario oculto de restauración --}}
            <form id="form-restaurar-plantilla" action="{{ $rutaRestaurar }}" method="POST" class="hidden">
                @csrf
            </form>

            {{-- Formulario principal --}}
            <form x-ref="formPlantilla" action="{{ $rutaUpdate }}" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="titulo_documento_pld" :value="titulo">
                <input type="hidden" name="subtitulo_documento_pld" :value="subtitulo">
                <input type="hidden" name="alineacion_titulo_pld" :value="alineacionTitulo">
                <input type="hidden" name="offset_titulo_x_mm_pld" :value="offsetTituloX">
                <input type="hidden" name="tamano_titulo_px_pld" :value="tamanoTitulo">
                <input type="hidden" name="orientacion_pld" :value="orientacion">
                <input type="hidden" name="texto_intro_pld" :value="textoIntro">
                <input type="hidden" name="texto_cierre_pld" :value="textoCierre">
                <input type="hidden" name="bloques_json" x-ref="bloquesJsonInput">
                <input type="hidden" name="firmas_json" x-ref="firmasJsonInput">

                {{-- Workspace 2 Columnas --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                    {{-- Panel Lateral Izquierdo: Guía, Fichas BD, Posición Título, Secciones --}}
                    <div class="lg:col-span-4 space-y-4">

                        {{-- 1. Datos automáticos de Base de Datos --}}
                        <div class="rounded-2xl border p-4 shadow-sm"
                            style="background-color: var(--bg-card); border-color: var(--border-color);">
                            <div class="flex items-center gap-2 mb-2">
                                <span class="w-7 h-7 rounded-lg bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300 flex items-center justify-center text-xs">
                                    🔒
                                </span>
                                <h2 class="text-sm font-extrabold" style="color: var(--text-main);">
                                    Datos automáticos del sistema (Solo lectura)
                                </h2>
                            </div>

                            <p class="text-[11px] text-gray-500 dark:text-gray-400 leading-relaxed mb-3">
                                Estos datos vienen directo de la base de datos al momento de imprimir y no pueden alterarse manualmente. Haz clic en una ficha (o arrástrala) para insertarla en tu párrafo actual.
                            </p>

                            @if (empty($camposBd))
                                <p class="text-xs text-gray-400 italic">Esta plantilla no define fichas dinámicas individuales.</p>
                            @else
                                <div class="flex flex-wrap gap-1.5">
                                    <template x-for="campo in camposBd" :key="campo.token">
                                        <button type="button"
                                            draggable="true"
                                            @dragstart="iniciarDragFicha($event, campo.token)"
                                            @click="insertarToken(campo.token)"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border border-amber-200 dark:border-amber-900/60 bg-amber-50/70 dark:bg-amber-950/30 hover:bg-amber-100 dark:hover:bg-amber-900/40 text-left transition-all cursor-pointer group">
                                            <span class="text-[11px]">🔒</span>
                                            <span class="text-[11px] font-bold text-stone-800 dark:text-stone-200" x-text="campo.etiqueta"></span>
                                            <span class="text-[10px] text-gray-500 dark:text-gray-400 hidden sm:inline" x-text="'· ' + (campo.ejemplo || '')"></span>
                                        </button>
                                    </template>
                                </div>

                                {{-- Vista amigable del texto enfocado con ejemplos reales --}}
                                <div class="mt-3 p-2.5 rounded-xl border border-dashed text-[11px]"
                                    style="border-color: var(--border-color); background-color: rgba(0,0,0,0.02);">
                                    <span class="block font-bold text-gray-500 dark:text-gray-400 uppercase text-[10px] mb-1">
                                        Cómo se leerá con datos reales:
                                    </span>
                                    <p class="text-gray-700 dark:text-gray-300 leading-relaxed whitespace-pre-line"
                                        x-text="previsualizarTextoConEjemplos()"></p>
                                </div>
                            @endif
                        </div>

                        {{-- 2. Posición Horizontal del Título --}}
                        <div class="rounded-2xl border p-4 shadow-sm"
                            style="background-color: var(--bg-card); border-color: var(--border-color);">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-extrabold" style="color: var(--text-main);">
                                    Mover posición horizontal del título
                                </span>
                                <span class="px-2 py-0.5 rounded-md bg-red-50 dark:bg-red-950/40 text-red-800 dark:text-red-300 text-xs font-bold"
                                    x-text="(offsetTituloX > 0 ? '+' : '') + offsetTituloX + ' mm'"></span>
                            </div>
                            <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-2.5">
                                Izquierda ↔ Derecha (también puedes arrastrar el título directamente sobre la hoja).
                            </p>
                            <input type="range" min="-40" max="40" step="1" x-model.number="offsetTituloX"
                                @input="sincronizarTituloEnBloques()"
                                class="w-full accent-red-800 cursor-pointer">
                            <div class="flex items-center justify-between text-[10px] text-gray-400 mt-1">
                                <span>-40 mm (Izq.)</span>
                                <button type="button" @click="offsetTituloX = 0; sincronizarTituloEnBloques()"
                                    class="text-red-700 dark:text-red-400 font-bold hover:underline">
                                    Centrar (0 mm)
                                </button>
                                <span>+40 mm (Der.)</span>
                            </div>
                        </div>

                        {{-- 3. Secciones del Documento --}}
                        <div class="rounded-2xl border p-4 shadow-sm"
                            style="background-color: var(--bg-card); border-color: var(--border-color);">
                            <h2 class="text-xs font-extrabold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-3">
                                Secciones visibles en la hoja
                            </h2>

                            <div class="space-y-2">
                                <template x-for="(bloque, idx) in bloques" :key="bloque.id">
                                    <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl border transition-all"
                                        :class="bloqueActivoId === bloque.id ? 'border-red-700 bg-red-50/40 dark:bg-red-950/20' : ''"
                                        style="border-color: var(--border-color);"
                                        @click="bloqueActivoId = bloque.id">

                                        <div class="flex items-center gap-2 min-w-0">
                                            <span class="text-xs" x-text="bloque.tipo === 'datos_bd' ? '🔒' : '📄'"></span>
                                            <span class="text-xs font-bold truncate" style="color: var(--text-main);"
                                                x-text="etiquetaBloque(bloque)"></span>
                                        </div>

                                        <div class="flex items-center gap-2 shrink-0">
                                            <template x-if="bloque.tipo === 'datos_bd'">
                                                <span class="px-2 py-0.5 rounded-md bg-amber-100 text-amber-900 dark:bg-amber-950/60 dark:text-amber-200 text-[10px] font-extrabold">
                                                    Obligatorio
                                                </span>
                                            </template>

                                            <template x-if="bloque.tipo !== 'datos_bd'">
                                                <label class="inline-flex items-center cursor-pointer" @click.stop>
                                                    <input type="checkbox" x-model="bloque.visible"
                                                        class="h-4 w-4 rounded border-gray-300 text-red-800 focus:ring-red-500">
                                                </label>
                                            </template>

                                            <template x-if="bloque.tipo === 'parrafo'">
                                                <button type="button" @click.stop="eliminarBloque(bloque.id)"
                                                    class="text-gray-400 hover:text-red-700 text-xs px-1" title="Eliminar párrafo">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- Lienzo Derecho: La Hoja Blanca Interactiva Tipo Word --}}
                    <div class="lg:col-span-8">
                        <div class="rounded-2xl border p-4 sm:p-8 bg-stone-200/80 dark:bg-stone-900/70 shadow-inner overflow-x-auto"
                            style="border-color: var(--border-color);">

                            {{-- Hoja Blanca --}}
                            <div class="mx-auto bg-white text-gray-900 shadow-2xl border border-stone-300 flex flex-col justify-between transition-all duration-200"
                                :style="estiloHoja()">

                                {{-- Área interior respetando márgenes --}}
                                <div class="flex-1 flex flex-col"
                                    style="padding: {{ (int) ($formatoGlobal->margen_superior_mm_fig ?? 18) * 1.9 }}px {{ (int) ($formatoGlobal->margen_derecho_mm_fig ?? 18) * 1.9 }}px 12px {{ (int) ($formatoGlobal->margen_izquierdo_mm_fig ?? 18) * 1.9 }}px;">

                                    {{-- Encabezado Institucional Real (No editable aquí) --}}
                                    <div class="mb-4 pb-2 border-b-2 relative group"
                                        style="border-color: {{ $formatoGlobal->color_acento_fig ?? '#991B1B' }};">
                                        <span class="inline-block mb-1 px-2 py-0.5 rounded text-[9px] font-bold bg-stone-100 text-stone-500 border border-stone-200">
                                            Encabezado institucional · Gestionado por Administración
                                        </span>

                                        @if (($formatoGlobal->modo_encabezado_fig ?? 'cintillo') === 'cintillo')
                                            @if ($urlCintillo)
                                                <div class="w-full flex justify-center overflow-hidden"
                                                    style="height: {{ (int) ($formatoGlobal->alto_encabezado_mm_fig ?? 22) * 1.85 }}px;">
                                                    <img src="{{ $urlCintillo }}" alt="Cintillo institucional" class="w-full h-full object-contain">
                                                </div>
                                            @endif
                                        @else
                                            <div class="flex items-center justify-between gap-2 py-1">
                                                <div class="w-14 flex items-center">
                                                    @if ($urlLogoIzq)
                                                        <img src="{{ $urlLogoIzq }}" alt="Logo izquierdo" class="max-h-12 w-auto object-contain">
                                                    @endif
                                                </div>
                                                <div class="flex-1 text-center leading-tight">
                                                    <p class="text-[9.5px] font-bold uppercase text-gray-700">{{ $formatoGlobal->linea1_membrete_fig ?? '' }}</p>
                                                    <p class="text-[10px] font-extrabold uppercase" style="color: {{ $formatoGlobal->color_acento_fig ?? '#991B1B' }};">{{ $formatoGlobal->linea2_membrete_fig ?? '' }}</p>
                                                    <p class="text-[9px] font-semibold uppercase text-gray-600">{{ $formatoGlobal->linea3_membrete_fig ?? '' }}</p>
                                                </div>
                                                <div class="w-14 flex items-center justify-end">
                                                    @if ($urlLogoDer)
                                                        <img src="{{ $urlLogoDer }}" alt="Logo derecho" class="max-h-12 w-auto object-contain">
                                                    @endif
                                                </div>
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Bloques Arrastrables del Documento --}}
                                    <div class="flex-1 space-y-3">
                                        <template x-for="(bloque, idx) in bloques" :key="bloque.id">
                                            <div x-show="bloque.visible || bloque.tipo === 'datos_bd'"
                                                :draggable="dragHandleId === bloque.id"
                                                @dragstart="onDragStart($event, idx)"
                                                @dragover.prevent="onDragOver($event, idx)"
                                                @drop.prevent="onDrop(idx)"
                                                @dragend="onDragEnd()"
                                                @click="bloqueActivoId = bloque.id"
                                                :class="[
                                                    bloqueActivoId === bloque.id ? 'ring-2 ring-red-700/40 border-red-300' : 'border-transparent hover:border-stone-300',
                                                    dragOverIndex === idx && dragIndex !== idx ? 'border-t-4 border-t-red-700' : ''
                                                ]"
                                                class="relative rounded-xl border p-2.5 transition-all group bg-white">

                                                {{-- Barra flotante del bloque (arrastrar + subir/bajar) --}}
                                                <div class="flex items-center justify-between gap-2 mb-1.5 pb-1 border-b border-stone-100 text-[10px] text-stone-400">
                                                    <div class="flex items-center gap-2">
                                                        <button type="button"
                                                            @mousedown="dragHandleId = bloque.id"
                                                            @mouseup="dragHandleId = null"
                                                            class="cursor-grab active:cursor-grabbing px-1.5 py-0.5 rounded bg-stone-100 hover:bg-stone-200 text-stone-600 font-bold select-none"
                                                            title="Arrastra hacia arriba o abajo para cambiar el orden">
                                                            ⋮⋮ Arrastrar para mover
                                                        </button>
                                                        <span class="font-semibold text-stone-500" x-text="etiquetaBloque(bloque)"></span>
                                                    </div>

                                                    <div class="flex items-center gap-1">
                                                        <button type="button" @click.stop="moverBloque(idx, -1)" :disabled="idx === 0"
                                                            class="px-1.5 py-0.5 rounded hover:bg-stone-100 text-stone-500 disabled:opacity-30" title="Subir bloque">
                                                            <i class="fas fa-arrow-up"></i>
                                                        </button>
                                                        <button type="button" @click.stop="moverBloque(idx, 1)" :disabled="idx === bloques.length - 1"
                                                            class="px-1.5 py-0.5 rounded hover:bg-stone-100 text-stone-500 disabled:opacity-30" title="Bajar bloque">
                                                            <i class="fas fa-arrow-down"></i>
                                                        </button>
                                                    </div>
                                                </div>

                                                {{-- 1. BLOQUE TÍTULO (Arrastrable horizontalmente) --}}
                                                <template x-if="bloque.tipo === 'titulo'">
                                                    <div class="relative overflow-hidden py-1">
                                                        <div class="transition-transform duration-75"
                                                            :style="`transform: translateX(${offsetTituloX * 1.9}px); text-align: ${alineacionTitulo};`">

                                                            <div class="inline-flex items-center gap-1.5 mb-1 px-2 py-0.5 rounded-full bg-red-50 text-red-800 text-[10px] font-bold cursor-ew-resize select-none border border-red-200"
                                                                @mousedown.prevent="iniciarDragHorizontalTitulo($event)"
                                                                @touchstart.prevent="iniciarDragHorizontalTitulo($event)"
                                                                title="Mantén presionado y arrastra a la izquierda o derecha para mover el título">
                                                                <i class="fas fa-arrows-left-right"></i>
                                                                <span>Mover título horizontalmente</span>
                                                                <span class="font-mono" x-text="`(${offsetTituloX > 0 ? '+' : ''}${offsetTituloX} mm)`"></span>
                                                            </div>

                                                            <input type="text"
                                                                x-model="titulo"
                                                                placeholder="Escribe aquí el título del documento..."
                                                                @focus="campoTextoActivo = null; bloqueActivoId = bloque.id"
                                                                :style="`font-size: ${tamanoTitulo}px; text-align: ${alineacionTitulo}; color: ${colorAcento};`"
                                                                class="w-full font-extrabold uppercase bg-transparent border border-dashed border-transparent hover:border-stone-300 focus:border-red-500 rounded-lg px-2 py-1 focus:outline-none">

                                                            <input type="text"
                                                                x-model="subtitulo"
                                                                placeholder="Subtítulo opcional (ej. Dirección de Bienestar Estudiantil)..."
                                                                @focus="campoTextoActivo = null; bloqueActivoId = bloque.id"
                                                                :style="`text-align: ${alineacionTitulo};`"
                                                                class="w-full text-xs font-medium text-gray-500 bg-transparent border border-dashed border-transparent hover:border-stone-300 focus:border-red-500 rounded-lg px-2 py-0.5 mt-0.5 focus:outline-none">
                                                        </div>
                                                    </div>
                                                </template>

                                                {{-- 2. BLOQUE PÁRRAFO INTRODUCTORIO --}}
                                                <template x-if="bloque.tipo === 'parrafo_intro'">
                                                    <div :style="`transform: translateX(${(bloque.offset_x_mm || 0) * 1.9}px);`">
                                                        <textarea
                                                            x-model="textoIntro"
                                                            x-ref="textareaIntro"
                                                            rows="3"
                                                            placeholder="Escribe aquí el párrafo introductorio del documento. Puedes insertar fichas de base de datos desde el panel izquierdo..."
                                                            @focus="campoTextoActivo = { tipo: 'intro', el: $event.target }; bloqueActivoId = bloque.id"
                                                            @input="autoAjustarTextarea($event.target)"
                                                            @dragover.prevent
                                                            @drop.prevent="soltarFichaEnTextarea($event, 'intro')"
                                                            :style="`text-align: ${bloque.alineacion || 'justify'};`"
                                                            class="w-full text-xs leading-relaxed text-gray-800 bg-transparent border border-stone-200 focus:border-red-500 rounded-lg p-2.5 resize-none focus:outline-none"></textarea>
                                                    </div>
                                                </template>

                                                {{-- 3. BLOQUE PROTEGIDO DE BASE DE DATOS --}}
                                                <template x-if="bloque.tipo === 'datos_bd'">
                                                    <div class="rounded-xl border-2 border-dashed border-amber-400/80 bg-amber-50/40 p-3 select-none">
                                                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] font-extrabold">
                                                                🔒 Datos dinámicos de Base de Datos (No modificable)
                                                            </span>
                                                            <span class="text-[10px] text-amber-800 font-medium">
                                                                Se completan automáticamente al generar el PDF / Word
                                                            </span>
                                                        </div>

                                                        @if (! empty($camposBd))
                                                            <div class="rounded-lg border border-stone-200 bg-white overflow-hidden">
                                                                <div class="px-2.5 py-1 text-[10px] font-bold text-white"
                                                                    :style="`background-color: ${colorAcento};`">
                                                                    Vista de ejemplo de los registros del sistema
                                                                </div>
                                                                <div class="grid grid-cols-1 sm:grid-cols-2 divide-y sm:divide-y-0 sm:divide-x divide-stone-100 text-[10.5px]">
                                                                    @foreach (array_slice($camposBd, 0, 6) as $campo)
                                                                        <div class="px-2.5 py-1.5 flex items-center justify-between gap-2 border-b border-stone-100">
                                                                            <span class="font-bold text-gray-600">{{ $campo['etiqueta'] ?? $campo['token'] }}:</span>
                                                                            <span class="text-gray-800 truncate">{{ $campo['ejemplo'] ?? 'Dato de ejemplo' }}</span>
                                                                        </div>
                                                                    @endforeach
                                                                </div>
                                                            </div>
                                                        @else
                                                            <div class="rounded-lg border border-stone-200 bg-white p-2.5 text-[11px] text-gray-600">
                                                                Tabla y fichas oficiales generadas automáticamente desde la base de datos.
                                                            </div>
                                                        @endif
                                                    </div>
                                                </template>

                                                {{-- 4. BLOQUE PÁRRAFO / CLÁUSULA ADICIONAL --}}
                                                <template x-if="bloque.tipo === 'parrafo'">
                                                    <div class="space-y-1.5" :style="`transform: translateX(${(bloque.offset_x_mm || 0) * 1.9}px);`">
                                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                                            <input type="text"
                                                                x-model="bloque.etiqueta"
                                                                placeholder="Etiqueta de referencia (ej. Cláusula de compromiso)..."
                                                                @focus="bloqueActivoId = bloque.id"
                                                                class="flex-1 text-xs font-bold text-gray-700 bg-transparent border border-dashed border-stone-200 focus:border-red-500 rounded-lg px-2 py-1 focus:outline-none">

                                                            <div class="flex items-center gap-1.5 text-[10px] text-gray-500">
                                                                <span>Desplazar X:</span>
                                                                <input type="range" min="-40" max="40" step="1"
                                                                    x-model.number="bloque.offset_x_mm"
                                                                    class="w-20 accent-red-800 cursor-pointer">
                                                                <span class="font-mono w-10 text-right" x-text="(bloque.offset_x_mm || 0) + 'mm'"></span>
                                                                <button type="button" @click.stop="eliminarBloque(bloque.id)"
                                                                    class="ml-1 px-2 py-1 rounded-lg text-red-700 hover:bg-red-50" title="Eliminar párrafo">
                                                                    <i class="fas fa-trash"></i>
                                                                </button>
                                                            </div>
                                                        </div>

                                                        <textarea
                                                            x-model="bloque.contenido"
                                                            rows="2"
                                                            placeholder="Escribe el texto de este párrafo o cláusula adicional..."
                                                            @focus="campoTextoActivo = { tipo: 'parrafo', id: bloque.id, el: $event.target }; bloqueActivoId = bloque.id"
                                                            @input="autoAjustarTextarea($event.target)"
                                                            @dragover.prevent
                                                            @drop.prevent="soltarFichaEnTextarea($event, 'parrafo', bloque.id)"
                                                            :style="`text-align: ${bloque.alineacion || 'justify'};`"
                                                            class="w-full text-xs leading-relaxed text-gray-800 bg-transparent border border-stone-200 focus:border-red-500 rounded-lg p-2.5 resize-none focus:outline-none"></textarea>
                                                    </div>
                                                </template>

                                                {{-- 5. BLOQUE CIERRE Y FIRMAS --}}
                                                <template x-if="bloque.tipo === 'firmas'">
                                                    <div class="space-y-4 pt-1 pb-1">
                                                        <div>
                                                            <label class="block text-[10px] font-bold uppercase text-stone-400 mb-1">
                                                                Texto de cierre del documento
                                                            </label>
                                                            <textarea
                                                                x-model="textoCierre"
                                                                x-ref="textareaCierre"
                                                                rows="2"
                                                                placeholder="Escribe aquí el texto de cierre (ej. Constancia que se expide a petición de la parte interesada...)"
                                                                @focus="campoTextoActivo = { tipo: 'cierre', el: $event.target }; bloqueActivoId = bloque.id"
                                                                @input="autoAjustarTextarea($event.target)"
                                                                @dragover.prevent
                                                                @drop.prevent="soltarFichaEnTextarea($event, 'cierre')"
                                                                class="w-full text-xs leading-relaxed text-gray-800 bg-transparent border border-stone-200 focus:border-red-500 rounded-lg p-2.5 resize-none text-justify focus:outline-none"></textarea>
                                                        </div>

                                                        <div class="pt-3 grid gap-6"
                                                            :class="{
                                                                'grid-cols-1 max-w-xs mx-auto': firmas.length <= 1,
                                                                'grid-cols-1 sm:grid-cols-2': firmas.length === 2,
                                                                'grid-cols-1 sm:grid-cols-3': firmas.length >= 3
                                                            }">
                                                            <template x-for="(firma, fIdx) in firmas" :key="fIdx">
                                                                <div class="relative rounded-xl border border-dashed border-stone-200 p-3 text-center hover:border-red-300 transition-all">
                                                                    <button type="button"
                                                                        x-show="firmas.length > 1"
                                                                        @click.stop="quitarFirma(fIdx)"
                                                                        class="absolute top-1.5 right-1.5 w-5 h-5 rounded-full bg-red-50 text-red-700 hover:bg-red-100 text-[10px] font-bold flex items-center justify-center"
                                                                        title="Quitar firma">
                                                                        ×
                                                                    </button>

                                                                    <div class="h-8"></div>
                                                                    <div class="border-t border-gray-500 pt-1.5 space-y-1">
                                                                        <input type="text" x-model="firma.nombre"
                                                                            placeholder="Nombre (opcional)"
                                                                            class="w-full text-center text-[11px] font-semibold text-gray-700 bg-transparent border border-transparent hover:border-stone-200 focus:border-red-400 rounded px-1 py-0.5 focus:outline-none">
                                                                        <input type="text" x-model="firma.cargo"
                                                                            placeholder="Cargo (ej. Coordinación)"
                                                                            class="w-full text-center text-[11px] font-extrabold text-gray-900 bg-transparent border border-transparent hover:border-stone-200 focus:border-red-400 rounded px-1 py-0.5 focus:outline-none">
                                                                        <input type="text" x-model="firma.subtitulo"
                                                                            placeholder="Subtítulo (ej. Firma y Sello)"
                                                                            class="w-full text-center text-[10px] text-gray-500 bg-transparent border border-transparent hover:border-stone-200 focus:border-red-400 rounded px-1 py-0.5 focus:outline-none">
                                                                    </div>
                                                                </div>
                                                            </template>
                                                        </div>
                                                    </div>
                                                </template>

                                            </div>
                                        </template>
                                    </div>
                                </div>

                                {{-- Pie de Página Institucional Real (No editable aquí) --}}
                                <div class="border-t border-gray-200 pt-2 text-center"
                                    style="padding: 8px {{ (int) ($formatoGlobal->margen_derecho_mm_fig ?? 18) * 1.9 }}px {{ (int) ($formatoGlobal->margen_inferior_mm_fig ?? 18) * 1.9 }}px {{ (int) ($formatoGlobal->margen_izquierdo_mm_fig ?? 18) * 1.9 }}px;">
                                    @if (in_array($formatoGlobal->modo_pie_fig ?? 'ambos', ['imagen', 'ambos'], true) && $urlPieImg)
                                        <div class="mb-1 flex justify-center">
                                            <img src="{{ $urlPieImg }}" alt="Pie institucional" class="max-h-7 w-auto object-contain">
                                        </div>
                                    @endif
                                    <div class="flex items-center justify-between gap-2 text-[9px] text-gray-500">
                                        <span class="truncate text-left">
                                            @if (in_array($formatoGlobal->modo_pie_fig ?? 'ambos', ['texto', 'ambos'], true))
                                                {{ $formatoGlobal->pie_texto_fig ?? '' }}
                                            @endif
                                        </span>
                                        @if ($formatoGlobal->mostrar_paginacion_fig ?? true)
                                            <span class="font-bold shrink-0" style="color: {{ $formatoGlobal->color_acento_fig ?? '#991B1B' }};">
                                                Página 1 de 1
                                            </span>
                                        @endif
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        function editorWordDocumento(cfg) {
            return {
                titulo: cfg.titulo || '',
                subtitulo: cfg.subtitulo || '',
                alineacionTitulo: cfg.alineacionTitulo || 'center',
                offsetTituloX: Number(cfg.offsetTituloX || 0),
                tamanoTitulo: Number(cfg.tamanoTitulo || 18),
                orientacion: cfg.orientacion || 'portrait',
                textoIntro: cfg.textoIntro || '',
                textoCierre: cfg.textoCierre || '',
                camposBd: Array.isArray(cfg.camposBd) ? cfg.camposBd : [],
                colorAcento: cfg.colorAcento || '#991B1B',
                fuente: cfg.fuente || 'Helvetica',

                bloques: [],
                firmas: [],
                bloqueActivoId: 'encabezado_titulo',
                campoTextoActivo: null,

                dragHandleId: null,
                dragIndex: null,
                dragOverIndex: null,

                init() {
                    this.bloques = this.normalizarBloques(cfg.bloquesRaw);
                    this.firmas = this.normalizarFirmas(cfg.firmasRaw);
                },

                normalizarBloques(raw) {
                    const lista = Array.isArray(raw) ? raw : [];
                    const resultado = [];
                    const tiposPresentes = new Set();

                    lista.forEach((b, i) => {
                        if (!b || typeof b !== 'object' || !b.tipo) return;
                        let tipo = String(b.tipo);
                        if (tipo === 'intro') tipo = 'parrafo_intro';
                        if (!['titulo', 'parrafo_intro', 'datos_bd', 'parrafo', 'firmas'].includes(tipo)) return;

                        tiposPresentes.add(tipo);

                        if (tipo === 'datos_bd') {
                            resultado.push({
                                id: 'datos_bd',
                                tipo: 'datos_bd',
                                etiqueta: b.etiqueta || 'Contenido principal desde Base de Datos (Protegido)',
                                visible: true,
                                obligatorio: true,
                                alineacion: 'left',
                                offset_x_mm: 0,
                                contenido: '',
                            });
                            return;
                        }

                        if (tipo === 'titulo') {
                            resultado.push({
                                id: 'encabezado_titulo',
                                tipo: 'titulo',
                                etiqueta: b.etiqueta || 'Título y subtítulo del documento',
                                visible: b.visible !== false,
                                obligatorio: false,
                                alineacion: this.alineacionTitulo,
                                offset_x_mm: this.offsetTituloX,
                                contenido: '',
                            });
                            return;
                        }

                        if (tipo === 'parrafo_intro') {
                            resultado.push({
                                id: 'intro',
                                tipo: 'parrafo_intro',
                                etiqueta: b.etiqueta || 'Párrafo introductorio',
                                visible: b.visible !== false,
                                obligatorio: false,
                                alineacion: b.alineacion || 'justify',
                                offset_x_mm: Number(b.offset_x_mm || 0),
                                contenido: '',
                            });
                            return;
                        }

                        if (tipo === 'firmas') {
                            resultado.push({
                                id: 'firmas',
                                tipo: 'firmas',
                                etiqueta: b.etiqueta || 'Sección de firmas y sellos',
                                visible: b.visible !== false,
                                obligatorio: false,
                                alineacion: 'center',
                                offset_x_mm: 0,
                                contenido: '',
                            });
                            return;
                        }

                        const id = b.id || `parrafo_${i}_${Date.now()}`;
                        resultado.push({
                            id,
                            tipo: 'parrafo',
                            etiqueta: b.etiqueta || b.titulo || 'Párrafo / Cláusula adicional',
                            visible: b.visible !== false,
                            obligatorio: false,
                            alineacion: b.alineacion || 'justify',
                            offset_x_mm: Number(b.offset_x_mm || 0),
                            contenido: b.contenido ?? b.texto ?? '',
                        });
                    });

                    if (!tiposPresentes.has('titulo')) {
                        resultado.unshift({ id: 'encabezado_titulo', tipo: 'titulo', etiqueta: 'Título y subtítulo del documento', visible: true, obligatorio: false, alineacion: this.alineacionTitulo, offset_x_mm: this.offsetTituloX, contenido: '' });
                    }
                    if (!tiposPresentes.has('parrafo_intro')) {
                        resultado.push({ id: 'intro', tipo: 'parrafo_intro', etiqueta: 'Párrafo introductorio', visible: true, obligatorio: false, alineacion: 'justify', offset_x_mm: 0, contenido: '' });
                    }
                    if (!tiposPresentes.has('datos_bd')) {
                        resultado.push({ id: 'datos_bd', tipo: 'datos_bd', etiqueta: 'Contenido principal desde Base de Datos (Protegido)', visible: true, obligatorio: true, alineacion: 'left', offset_x_mm: 0, contenido: '' });
                    }
                    if (!tiposPresentes.has('firmas')) {
                        resultado.push({ id: 'firmas', tipo: 'firmas', etiqueta: 'Cierre y sección de firmas', visible: true, obligatorio: false, alineacion: 'center', offset_x_mm: 0, contenido: '' });
                    }

                    return resultado;
                },

                normalizarFirmas(raw) {
                    const lista = Array.isArray(raw) ? raw : [];
                    if (lista.length === 0) {
                        return [{ visible: true, nombre: '', cargo: 'Responsable del Área', subtitulo: 'Firma y Sello' }];
                    }
                    return lista.slice(0, 3).map((f) => ({
                        visible: f?.visible !== false,
                        nombre: f?.nombre || '',
                        cargo: f?.cargo || '',
                        subtitulo: f?.subtitulo || 'Firma y Sello',
                    }));
                },

                etiquetaBloque(bloque) {
                    const mapa = {
                        titulo: 'Título y Subtítulo',
                        parrafo_intro: 'Párrafo Introductorio',
                        datos_bd: 'Tabla / Datos de Base de Datos',
                        firmas: 'Cierre y Bloque de Firmas',
                    };
                    if (bloque.tipo === 'parrafo') {
                        return bloque.etiqueta ? `Párrafo: ${bloque.etiqueta}` : 'Párrafo / Cláusula adicional';
                    }
                    return mapa[bloque.tipo] || bloque.tipo;
                },

                bloqueActivo() {
                    return this.bloques.find((b) => b.id === this.bloqueActivoId) || this.bloques[0] || null;
                },

                bloqueActivoTipo() {
                    return this.bloqueActivo()?.tipo || 'titulo';
                },

                alineacionActiva() {
                    const activo = this.bloqueActivo();
                    if (!activo) return 'left';
                    if (activo.tipo === 'titulo') return this.alineacionTitulo;
                    return activo.alineacion || 'left';
                },

                aplicarAlineacion(alineacion) {
                    const activo = this.bloqueActivo();
                    if (!activo) return;
                    if (activo.tipo === 'titulo') {
                        this.alineacionTitulo = alineacion === 'justify' ? 'left' : alineacion;
                        activo.alineacion = this.alineacionTitulo;
                    } else {
                        activo.alineacion = alineacion;
                    }
                },

                cambiarTamanoTitulo(delta) {
                    const nuevo = this.tamanoTitulo + delta;
                    this.tamanoTitulo = Math.max(12, Math.min(26, nuevo));
                },

                sincronizarTituloEnBloques() {
                    const t = this.bloques.find((b) => b.tipo === 'titulo');
                    if (t) {
                        t.offset_x_mm = this.offsetTituloX;
                        t.alineacion = this.alineacionTitulo;
                    }
                },

                agregarParrafo() {
                    const nuevo = {
                        id: 'parrafo_' + Date.now(),
                        tipo: 'parrafo',
                        etiqueta: 'Párrafo / Cláusula adicional',
                        visible: true,
                        obligatorio: false,
                        alineacion: 'justify',
                        offset_x_mm: 0,
                        contenido: '',
                    };
                    const idxFirmas = this.bloques.findIndex((b) => b.tipo === 'firmas');
                    if (idxFirmas >= 0) {
                        this.bloques.splice(idxFirmas, 0, nuevo);
                    } else {
                        this.bloques.push(nuevo);
                    }
                    this.bloqueActivoId = nuevo.id;
                },

                eliminarBloque(id) {
                    this.bloques = this.bloques.filter((b) => b.id !== id || b.tipo !== 'parrafo');
                    if (this.bloqueActivoId === id) {
                        this.bloqueActivoId = 'encabezado_titulo';
                    }
                },

                agregarFirma() {
                    if (this.firmas.length >= 3) return;
                    this.firmas.push({
                        visible: true,
                        nombre: '',
                        cargo: 'Coordinación / Dirección',
                        subtitulo: 'Firma y Sello',
                    });
                    const bloqueFirmas = this.bloques.find((b) => b.tipo === 'firmas');
                    if (bloqueFirmas) {
                        bloqueFirmas.visible = true;
                        this.bloqueActivoId = bloqueFirmas.id;
                    }
                },

                quitarFirma(indice) {
                    if (this.firmas.length <= 1) return;
                    this.firmas.splice(indice, 1);
                },

                iniciarDragHorizontalTitulo(event) {
                    const clientX = event.touches ? event.touches[0].clientX : event.clientX;
                    const startX = clientX;
                    const startOffset = this.offsetTituloX;

                    const onMove = (ev) => {
                        const currX = ev.touches ? ev.touches[0].clientX : ev.clientX;
                        const deltaMm = Math.round((currX - startX) / 1.9);
                        this.offsetTituloX = Math.max(-40, Math.min(40, startOffset + deltaMm));
                        this.sincronizarTituloEnBloques();
                    };

                    const onEnd = () => {
                        window.removeEventListener('mousemove', onMove);
                        window.removeEventListener('mouseup', onEnd);
                        window.removeEventListener('touchmove', onMove);
                        window.removeEventListener('touchend', onEnd);
                    };

                    window.addEventListener('mousemove', onMove);
                    window.addEventListener('mouseup', onEnd);
                    window.addEventListener('touchmove', onMove);
                    window.addEventListener('touchend', onEnd);
                },

                onDragStart(event, idx) {
                    this.dragIndex = idx;
                    event.dataTransfer.effectAllowed = 'move';
                    event.dataTransfer.setData('text/plain', String(idx));
                },

                onDragOver(event, idx) {
                    this.dragOverIndex = idx;
                },

                onDrop(targetIdx) {
                    if (this.dragIndex === null || this.dragIndex === targetIdx) {
                        this.onDragEnd();
                        return;
                    }
                    const item = this.bloques.splice(this.dragIndex, 1)[0];
                    this.bloques.splice(targetIdx, 0, item);
                    this.onDragEnd();
                },

                onDragEnd() {
                    this.dragHandleId = null;
                    this.dragIndex = null;
                    this.dragOverIndex = null;
                },

                moverBloque(idx, dir) {
                    const destino = idx + dir;
                    if (destino < 0 || destino >= this.bloques.length) return;
                    const item = this.bloques.splice(idx, 1)[0];
                    this.bloques.splice(destino, 0, item);
                },

                iniciarDragFicha(event, token) {
                    const marcador = '{' + '{' + token + '}' + '}';
                    event.dataTransfer.setData('application/x-ficha-token', marcador);
                    event.dataTransfer.setData('text/plain', marcador);
                },

                soltarFichaEnTextarea(event, tipo, id = null) {
                    const tokenTexto = event.dataTransfer.getData('application/x-ficha-token') || event.dataTransfer.getData('text/plain');
                    if (!tokenTexto) return;
                    const target = event.target;
                    this.campoTextoActivo = { tipo, id, el: target };
                    this.insertarTextoEnCampo(tokenTexto);
                },

                insertarToken(token) {
                    this.insertarTextoEnCampo('{' + '{' + token + '}' + '}');
                },

                insertarTextoEnCampo(snippet) {
                    if (!this.campoTextoActivo || !this.campoTextoActivo.el) {
                        const introEl = this.$refs.textareaIntro;
                        this.textoIntro = (this.textoIntro ? this.textoIntro + ' ' : '') + snippet;
                        if (introEl) {
                            this.$nextTick(() => this.autoAjustarTextarea(introEl));
                        }
                        return;
                    }

                    const { tipo, id, el } = this.campoTextoActivo;
                    const start = el.selectionStart ?? el.value.length;
                    const end = el.selectionEnd ?? el.value.length;
                    const valorActual = el.value || '';
                    const nuevoValor = valorActual.slice(0, start) + snippet + valorActual.slice(end);

                    if (tipo === 'intro') {
                        this.textoIntro = nuevoValor;
                    } else if (tipo === 'cierre') {
                        this.textoCierre = nuevoValor;
                    } else if (tipo === 'parrafo') {
                        const b = this.bloques.find((item) => item.id === id);
                        if (b) b.contenido = nuevoValor;
                    }

                    this.$nextTick(() => {
                        el.focus();
                        const cursorPos = start + snippet.length;
                        el.setSelectionRange(cursorPos, cursorPos);
                        this.autoAjustarTextarea(el);
                    });
                },

                previsualizarTextoConEjemplos() {
                    let texto = this.textoIntro || '';
                    if (this.campoTextoActivo) {
                        if (this.campoTextoActivo.tipo === 'cierre') {
                            texto = this.textoCierre || '';
                        } else if (this.campoTextoActivo.tipo === 'parrafo') {
                            const b = this.bloques.find((item) => item.id === this.campoTextoActivo.id);
                            if (b) texto = b.contenido || '';
                        }
                    }

                    if (!texto) {
                        return 'Haz clic en un párrafo e inserta una ficha para ver aquí cómo lucirá con datos reales.';
                    }

                    this.camposBd.forEach((campo) => {
                        const token = campo.token || '';
                        const ejemplo = campo.ejemplo || campo.etiqueta || token;
                        texto = texto.split('{' + '{' + token + '}' + '}').join(ejemplo);
                    });

                    return texto;
                },

                autoAjustarTextarea(el) {
                    if (!el) return;
                    el.style.height = 'auto';
                    el.style.height = (el.scrollHeight + 2) + 'px';
                },

                estiloHoja() {
                    const fontMap = {
                        'Helvetica': 'Arial, Helvetica, sans-serif',
                        'Times New Roman': '"Times New Roman", Times, serif',
                        'DejaVu Sans': '"DejaVu Sans", Arial, sans-serif',
                    };
                    const maxWidth = this.orientacion === 'landscape' ? '740px' : '540px';
                    const minHeight = this.orientacion === 'landscape' ? '520px' : '700px';
                    return `width: 100%; max-width: ${maxWidth}; min-height: ${minHeight}; background-color: #ffffff !important; color: #111827 !important; font-family: ${fontMap[this.fuente] || 'Arial, sans-serif'};`;
                },

                enviarFormulario() {
                    this.sincronizarTituloEnBloques();
                    this.$refs.bloquesJsonInput.value = JSON.stringify(this.bloques);
                    this.$refs.firmasJsonInput.value = JSON.stringify(this.firmas);
                    this.$refs.formPlantilla.submit();
                },

                confirmarRestaurar() {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: '¿Restaurar esta plantilla?',
                            text: 'Volverá a su redacción, secciones y firmas predeterminadas.',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#991b1b',
                            cancelButtonColor: '#6b7280',
                            confirmButtonText: 'Sí, restaurar',
                            cancelButtonText: 'Cancelar'
                        }).then((res) => {
                            if (res.isConfirmed) {
                                document.getElementById('form-restaurar-plantilla').submit();
                            }
                        });
                    } else if (confirm('¿Restaurar esta plantilla a los valores originales?')) {
                        document.getElementById('form-restaurar-plantilla').submit();
                    }
                }
            };
        }
    </script>
</x-app-layout>
