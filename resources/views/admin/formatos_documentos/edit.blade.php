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

    <style>
        .editor-richtext:empty:before {
            content: attr(data-placeholder);
            color: #9ca3af;
            pointer-events: none;
        }
        .editor-richtext ul {
            list-style-type: disc;
            padding-left: 1.4rem;
            margin: 0.25rem 0;
        }
        .editor-richtext ol {
            list-style-type: decimal;
            padding-left: 1.4rem;
            margin: 0.25rem 0;
        }
        .editor-richtext li {
            margin: 0.1rem 0;
        }
        .editor-richtext p {
            margin: 0.15rem 0;
        }
    </style>

    <div class="pt-5 pb-14 min-h-[calc(100vh-4rem)]" x-data="editorWordDocumento(@js($editorConfig))">
        <div class="max-w-[1480px] mx-auto px-4 sm:px-6 lg:px-8">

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

            {{-- Encabezado de página (CERO iconos dentro de h1) --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Editor Visual · {{ $plantilla->nombre_pld }}
                    </h1>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Haz clic sobre cualquier elemento de la hoja para editarlo como en Word, selecciona palabras para darles formato o arrastra bloques libremente.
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

            {{-- BARRA SUPERIOR CONTEXTUAL ESTILO CINTA DE WORD (STICKY) --}}
            <div class="sticky top-16 z-30 rounded-2xl border p-2.5 mb-5 shadow-md backdrop-blur-md space-y-2"
                style="background-color: var(--bg-card); border-color: var(--border-color);">

                {{-- Fila 1: Navegación, Indicador de bloque activo, Hoja y Acciones principales --}}
                <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b" style="border-color: var(--border-color);">
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ $rutaVolver }}"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                            style="border-color: var(--border-color); color: var(--text-main);">
                            <i class="fas fa-arrow-left"></i>
                            <span>Volver</span>
                        </a>

                        <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-900 text-red-800 dark:text-red-300 text-xs font-extrabold">
                            <span class="w-2 h-2 rounded-full bg-red-700 animate-pulse"></span>
                            <span x-text="'Editando: ' + etiquetaCortaBloque(bloqueActivo())"></span>
                        </div>

                        {{-- Orientación --}}
                        <div class="inline-flex rounded-xl border p-0.5" style="border-color: var(--border-color);">
                            <button type="button" @click="orientacion = 'portrait'"
                                :class="orientacion === 'portrait' ? 'bg-red-800 text-white' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/10'"
                                class="px-2.5 py-1 rounded-lg text-xs font-bold flex items-center gap-1 transition-all">
                                <i class="fas fa-file"></i>
                                <span class="hidden sm:inline">Vertical</span>
                            </button>
                            <button type="button" @click="orientacion = 'landscape'"
                                :class="orientacion === 'landscape' ? 'bg-red-800 text-white' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/10'"
                                class="px-2.5 py-1 rounded-lg text-xs font-bold flex items-center gap-1 transition-all">
                                <i class="fas fa-file-alt fa-rotate-90"></i>
                                <span class="hidden sm:inline">Horizontal</span>
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ $rutaPreview }}" target="_blank"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                            style="border-color: var(--border-color); color: var(--text-main);">
                            <i class="fas fa-file-pdf text-red-700"></i>
                            <span>Vista previa PDF real</span>
                        </a>

                        <button type="button" @click="confirmarRestaurar()"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-bold hover:bg-red-50 dark:hover:bg-red-950/30 transition-all"
                            style="border-color: var(--border-color); color: var(--text-main);">
                            <i class="fas fa-rotate-left text-gray-500"></i>
                            <span>Restaurar original</span>
                        </button>

                        <button type="button" @click="enviarFormulario()"
                            class="inline-flex items-center gap-2 px-4 py-1.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs sm:text-sm font-bold shadow-md active:scale-95 transition-all">
                            <i class="fas fa-save"></i>
                            <span>Guardar formato</span>
                        </button>
                    </div>
                </div>

                {{-- Fila 2: Cinta de Formato Tipo Word (actúa sobre palabras seleccionadas o bloque activo) --}}
                <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">

                    {{-- 1. Fuente del bloque activo --}}
                    <div class="flex items-center gap-1" title="Tipo de letra del elemento seleccionado">
                        <select :value="bloqueActivo()?.fuente || ''"
                            @change="cambiarFuenteActiva($event.target.value)"
                            class="rounded-xl border px-2.5 py-1.5 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-red-700/30"
                            style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);">
                            <option value="">Fuente: Global</option>
                            <option value="Helvetica">Arial / Helvetica</option>
                            <option value="Times New Roman">Times New Roman</option>
                            <option value="DejaVu Sans">DejaVu Sans</option>
                            <option value="Courier">Courier</option>
                        </select>
                    </div>

                    {{-- 2. Tamaño de letra (A- / selector / A+) --}}
                    <div class="inline-flex items-center rounded-xl border p-0.5 gap-0.5" style="border-color: var(--border-color);"
                        title="Tamaño de letra (actúa sobre el texto sombreado o sobre el bloque seleccionado)">
                        <button type="button" @mousedown.prevent="ajustarTamano(-1)"
                            class="px-2 py-1 rounded-lg text-xs font-extrabold hover:bg-gray-100 dark:hover:bg-white/10" style="color: var(--text-main);">
                            A-
                        </button>
                        <select :value="tamanoActivo()"
                            @change="establecerTamano(Number($event.target.value))"
                            class="bg-transparent text-xs font-extrabold text-red-800 dark:text-red-300 px-1 py-1 focus:outline-none cursor-pointer">
                            <template x-for="sz in [8,9,10,11,12,13,14,15,16,18,20,22,24,28,32,36]" :key="sz">
                                <option :value="sz" x-text="sz + 'px'" :selected="tamanoActivo() === sz"></option>
                            </template>
                        </select>
                        <button type="button" @mousedown.prevent="ajustarTamano(1)"
                            class="px-2 py-1 rounded-lg text-xs font-extrabold hover:bg-gray-100 dark:hover:bg-white/10" style="color: var(--text-main);">
                            A+
                        </button>
                    </div>

                    {{-- 3. Negrita, Cursiva, Subrayado y Color --}}
                    <div class="inline-flex items-center rounded-xl border p-0.5 gap-0.5" style="border-color: var(--border-color);">
                        <button type="button" @mousedown.prevent="aplicarFormatoTexto('bold')"
                            :class="estadoFormatoActivo('bold') ? 'bg-red-800 text-white' : 'hover:bg-gray-100 dark:hover:bg-white/10 text-gray-700 dark:text-gray-200'"
                            class="w-7 h-7 rounded-lg text-xs font-black flex items-center justify-center transition-all" title="Negrita (palabras seleccionadas o bloque)">
                            B
                        </button>
                        <button type="button" @mousedown.prevent="aplicarFormatoTexto('italic')"
                            :class="estadoFormatoActivo('italic') ? 'bg-red-800 text-white' : 'hover:bg-gray-100 dark:hover:bg-white/10 text-gray-700 dark:text-gray-200'"
                            class="w-7 h-7 rounded-lg text-xs italic font-serif font-bold flex items-center justify-center transition-all" title="Cursiva (palabras seleccionadas o bloque)">
                            I
                        </button>
                        <button type="button" @mousedown.prevent="aplicarFormatoTexto('underline')"
                            :class="estadoFormatoActivo('underline') ? 'bg-red-800 text-white' : 'hover:bg-gray-100 dark:hover:bg-white/10 text-gray-700 dark:text-gray-200'"
                            class="w-7 h-7 rounded-lg text-xs underline font-bold flex items-center justify-center transition-all" title="Subrayado (palabras seleccionadas o bloque)">
                            U
                        </button>

                        <label @mousedown="prepararColorSeleccion()"
                            class="relative w-7 h-7 rounded-lg hover:bg-gray-100 dark:hover:bg-white/10 flex flex-col items-center justify-center cursor-pointer"
                            title="Color de texto (palabras seleccionadas o bloque)">
                            <span class="text-xs font-extrabold leading-none" style="color: var(--text-main);">A</span>
                            <span class="w-4 h-1 rounded-full mt-0.5 border border-black/10"
                                :style="'background-color:' + (bloqueActivo()?.color || '#1f2937')"></span>
                            <input type="color"
                                :value="bloqueActivo()?.color || '#1f2937'"
                                @input="aplicarColorTexto($event.target.value)"
                                class="sr-only">
                        </label>
                    </div>

                    {{-- 4. Alineación --}}
                    <div class="inline-flex rounded-xl border p-0.5" style="border-color: var(--border-color);" title="Alineación del bloque activo">
                        <button type="button" @mousedown.prevent="aplicarAlineacion('left')"
                            :class="alineacionActiva() === 'left' ? 'bg-red-800 text-white' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/10'"
                            class="px-2 py-1 rounded-lg text-xs transition-all" title="Alinear a la izquierda">
                            <i class="fas fa-align-left"></i>
                        </button>
                        <button type="button" @mousedown.prevent="aplicarAlineacion('center')"
                            :class="alineacionActiva() === 'center' ? 'bg-red-800 text-white' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/10'"
                            class="px-2 py-1 rounded-lg text-xs transition-all" title="Centrar">
                            <i class="fas fa-align-center"></i>
                        </button>
                        <button type="button" @mousedown.prevent="aplicarAlineacion('right')"
                            :class="alineacionActiva() === 'right' ? 'bg-red-800 text-white' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/10'"
                            class="px-2 py-1 rounded-lg text-xs transition-all" title="Alinear a la derecha">
                            <i class="fas fa-align-right"></i>
                        </button>
                        <button type="button" @mousedown.prevent="aplicarAlineacion('justify')"
                            x-show="bloqueActivoTipo() !== 'titulo'"
                            :class="alineacionActiva() === 'justify' ? 'bg-red-800 text-white' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/10'"
                            class="px-2 py-1 rounded-lg text-xs transition-all" title="Justificar">
                            <i class="fas fa-align-justify"></i>
                        </button>
                    </div>

                    {{-- 5. Listas (en bloques de texto rico) --}}
                    <div x-show="esBloqueTextoRico(bloqueActivo())"
                        class="inline-flex rounded-xl border p-0.5" style="border-color: var(--border-color);" title="Listas">
                        <button type="button" @mousedown.prevent="aplicarLista('insertUnorderedList')"
                            class="px-2 py-1 rounded-lg text-xs text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/10 transition-all" title="Lista con viñetas">
                            <i class="fas fa-list-ul"></i>
                        </button>
                        <button type="button" @mousedown.prevent="aplicarLista('insertOrderedList')"
                            class="px-2 py-1 rounded-lg text-xs text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/10 transition-all" title="Lista numerada">
                            <i class="fas fa-list-ol"></i>
                        </button>
                    </div>

                    {{-- 6. Interlineado --}}
                    <div class="flex items-center" title="Espacio entre líneas (interlineado)">
                        <select :value="String(bloqueActivo()?.interlineado ?? 1.45)"
                            @change="cambiarInterlineadoActivo(Number($event.target.value))"
                            class="rounded-xl border px-2 py-1.5 text-xs font-semibold focus:outline-none"
                            style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);">
                            <option value="1">Interlineado: 1.0</option>
                            <option value="1.15">Interlineado: 1.15</option>
                            <option value="1.45">Interlineado: 1.45</option>
                            <option value="1.5">Interlineado: 1.5</option>
                            <option value="1.8">Interlineado: 1.8</option>
                            <option value="2">Interlineado: 2.0</option>
                        </select>
                    </div>

                    {{-- 7. Menú desplegable + Insertar (estilo Word) --}}
                    <div class="relative ml-auto sm:ml-0" @click.outside="menuInsertarAbierto = false">
                        <button type="button" @click="menuInsertarAbierto = !menuInsertarAbierto"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-bold shadow-sm transition-all">
                            <i class="fas fa-plus"></i>
                            <span>Insertar</span>
                            <i class="fas fa-chevron-down text-[10px]"></i>
                        </button>

                        <div x-show="menuInsertarAbierto" x-transition
                            class="absolute left-0 mt-1.5 w-64 rounded-2xl border shadow-xl p-1.5 z-50 space-y-0.5"
                            style="background-color: var(--bg-card); border-color: var(--border-color); display: none;">
                            <button type="button" @click="insertarBloque('parrafo'); menuInsertarAbierto = false"
                                class="w-full text-left px-3 py-2 rounded-xl text-xs font-bold hover:bg-red-50 dark:hover:bg-red-950/40 flex items-center gap-2.5 transition-all"
                                style="color: var(--text-main);">
                                <span>📝</span>
                                <span>Párrafo / Texto libre</span>
                            </button>
                            <button type="button" @click="insertarBloque('subtitulo_seccion'); menuInsertarAbierto = false"
                                class="w-full text-left px-3 py-2 rounded-xl text-xs font-bold hover:bg-red-50 dark:hover:bg-red-950/40 flex items-center gap-2.5 transition-all"
                                style="color: var(--text-main);">
                                <span>📌</span>
                                <span>Subtítulo de sección</span>
                            </button>
                            <button type="button" @click="insertarBloque('tabla_custom'); menuInsertarAbierto = false"
                                class="w-full text-left px-3 py-2 rounded-xl text-xs font-bold hover:bg-red-50 dark:hover:bg-red-950/40 flex items-center gap-2.5 transition-all"
                                style="color: var(--text-main);">
                                <span>📊</span>
                                <span>Tabla personalizada (2×2)</span>
                            </button>
                            <button type="button" @click="insertarBloque('separador'); menuInsertarAbierto = false"
                                class="w-full text-left px-3 py-2 rounded-xl text-xs font-bold hover:bg-red-50 dark:hover:bg-red-950/40 flex items-center gap-2.5 transition-all"
                                style="color: var(--text-main);">
                                <span>➖</span>
                                <span>Línea divisoria</span>
                            </button>
                            <button type="button" @click="insertarBloque('espacio'); menuInsertarAbierto = false"
                                class="w-full text-left px-3 py-2 rounded-xl text-xs font-bold hover:bg-red-50 dark:hover:bg-red-950/40 flex items-center gap-2.5 transition-all"
                                style="color: var(--text-main);">
                                <span>↕️</span>
                                <span>Espacio en blanco ajustable</span>
                            </button>
                            <div class="my-1 border-t" style="border-color: var(--border-color);"></div>
                            <button type="button" @click="agregarFirma(); menuInsertarAbierto = false"
                                :disabled="firmas.length >= 3"
                                :class="firmas.length >= 3 ? 'opacity-40 cursor-not-allowed' : 'hover:bg-red-50 dark:hover:bg-red-950/40'"
                                class="w-full text-left px-3 py-2 rounded-xl text-xs font-bold flex items-center justify-between transition-all"
                                style="color: var(--text-main);">
                                <span class="flex items-center gap-2.5">
                                    <span>✍️</span>
                                    <span>Agregar firma</span>
                                </span>
                                <span class="text-[10px] text-gray-400" x-text="firmas.length + '/3'"></span>
                            </button>
                        </div>
                    </div>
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

                    {{-- PANEL IZQUIERDO SIMPLE E INTUITIVO --}}
                    <div class="lg:col-span-4 space-y-4">

                        {{-- 1. Propiedades rápidas del elemento seleccionado --}}
                        <template x-if="bloqueActivo()">
                            <div class="rounded-2xl border p-4 shadow-sm space-y-3.5"
                                style="background-color: var(--bg-card); border-color: var(--border-color);">
                                <div class="flex items-center justify-between gap-2 pb-2 border-b" style="border-color: var(--border-color);">
                                    <div>
                                        <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400">
                                            Elemento seleccionado
                                        </span>
                                        <h2 class="text-sm font-extrabold" style="color: var(--text-main);"
                                            x-text="etiquetaBloque(bloqueActivo())"></h2>
                                    </div>
                                    <button type="button" @click="centrarYRestablecerPosicion(bloqueActivo())"
                                        class="px-2.5 py-1 rounded-lg bg-red-50 dark:bg-red-950/40 text-red-800 dark:text-red-300 text-[11px] font-bold hover:bg-red-100 transition-all">
                                        Centrar (0 mm)
                                    </button>
                                </div>

                                {{-- Posición horizontal y Ancho --}}
                                <div class="space-y-2.5">
                                    <div>
                                        <div class="flex items-center justify-between text-xs mb-1">
                                            <span class="font-bold" style="color: var(--text-main);">Posición horizontal (Izq ↔ Der)</span>
                                            <span class="font-mono text-[11px] font-bold text-red-800 dark:text-red-300"
                                                x-text="(bloqueActivo().offset_x_mm > 0 ? '+' : '') + bloqueActivo().offset_x_mm + ' mm'"></span>
                                        </div>
                                        <input type="range" min="-45" max="45" step="1"
                                            :value="bloqueActivo().offset_x_mm"
                                            @input="actualizarOffsetXActivo(Number($event.target.value))"
                                            class="w-full accent-red-800 cursor-pointer">
                                    </div>

                                    <div>
                                        <div class="flex items-center justify-between text-xs mb-1">
                                            <span class="font-bold" style="color: var(--text-main);">Ancho del elemento</span>
                                            <span class="font-mono text-[11px] font-bold text-red-800 dark:text-red-300"
                                                x-text="bloqueActivo().ancho_pct + '%'"></span>
                                        </div>
                                        <input type="range" min="30" max="100" step="5"
                                            x-model.number="bloqueActivo().ancho_pct"
                                            class="w-full accent-red-800 cursor-pointer">
                                    </div>

                                    <div class="grid grid-cols-2 gap-3">
                                        <div>
                                            <div class="flex items-center justify-between text-[11px] mb-1">
                                                <span class="font-bold" style="color: var(--text-main);">Espacio arriba</span>
                                                <span class="font-mono font-bold text-red-800 dark:text-red-300"
                                                    x-text="bloqueActivo().margen_arriba_mm + ' mm'"></span>
                                            </div>
                                            <input type="range" min="0" max="120" step="1"
                                                x-model.number="bloqueActivo().margen_arriba_mm"
                                                class="w-full accent-red-800 cursor-pointer">
                                        </div>
                                        <div>
                                            <div class="flex items-center justify-between text-[11px] mb-1">
                                                <span class="font-bold" style="color: var(--text-main);">Espacio abajo</span>
                                                <span class="font-mono font-bold text-red-800 dark:text-red-300"
                                                    x-text="bloqueActivo().margen_abajo_mm + ' mm'"></span>
                                            </div>
                                            <input type="range" min="0" max="80" step="1"
                                                x-model.number="bloqueActivo().margen_abajo_mm"
                                                class="w-full accent-red-800 cursor-pointer">
                                        </div>
                                    </div>
                                </div>

                                {{-- Opciones especiales: FIRMAS --}}
                                <template x-if="bloqueActivo().tipo === 'firmas'">
                                    <div class="pt-3 border-t space-y-3" style="border-color: var(--border-color);">
                                        <label class="flex items-start gap-2.5 p-2.5 rounded-xl border border-red-200 dark:border-red-900 bg-red-50/60 dark:bg-red-950/30 cursor-pointer">
                                            <input type="checkbox" x-model="bloqueActivo().anclar_abajo"
                                                class="mt-0.5 h-4 w-4 rounded border-gray-300 text-red-800 focus:ring-red-700">
                                            <div class="text-xs leading-snug">
                                                <span class="block font-extrabold text-red-900 dark:text-red-200">
                                                    📌 Fijar firmas siempre en la parte de abajo de la hoja
                                                </span>
                                                <span class="block text-[11px] text-gray-600 dark:text-gray-300 mt-1">
                                                    <strong>Activado:</strong> aunque el documento tenga poco texto, las firmas aparecerán abajo al final de la hoja.
                                                    <strong>Desactivado:</strong> puedes arrastrar las firmas libremente arriba, al medio o justo debajo del texto.
                                                </span>
                                            </div>
                                        </label>

                                        <div class="flex flex-wrap gap-1.5">
                                            <button type="button" @click="moverBloquePorId(bloqueActivo().id, -1)"
                                                class="px-2.5 py-1 rounded-lg border text-[11px] font-bold hover:bg-gray-50 dark:hover:bg-white/5"
                                                style="border-color: var(--border-color); color: var(--text-main);">
                                                ↑ Subir
                                            </button>
                                            <button type="button" @click="moverBloquePorId(bloqueActivo().id, 1)"
                                                class="px-2.5 py-1 rounded-lg border text-[11px] font-bold hover:bg-gray-50 dark:hover:bg-white/5"
                                                style="border-color: var(--border-color); color: var(--text-main);">
                                                ↓ Bajar
                                            </button>
                                            <button type="button" @click="moverBloqueAlExtremo(bloqueActivo().id, 'inicio')"
                                                class="px-2.5 py-1 rounded-lg border text-[11px] font-bold hover:bg-gray-50 dark:hover:bg-white/5"
                                                style="border-color: var(--border-color); color: var(--text-main);">
                                                Mover al inicio
                                            </button>
                                            <button type="button" @click="moverBloqueAlExtremo(bloqueActivo().id, 'fin')"
                                                class="px-2.5 py-1 rounded-lg border text-[11px] font-bold hover:bg-gray-50 dark:hover:bg-white/5"
                                                style="border-color: var(--border-color); color: var(--text-main);">
                                                Mover al final
                                            </button>
                                        </div>

                                        <div class="space-y-1.5">
                                            <span class="block text-[11px] font-bold text-gray-500">Ancho de línea de cada firma:</span>
                                            <template x-for="(firma, fIdx) in firmas" :key="fIdx">
                                                <div class="flex items-center gap-2 text-[11px]">
                                                    <span class="w-16 truncate font-semibold" style="color: var(--text-main);"
                                                        x-text="'Firma ' + (fIdx + 1)"></span>
                                                    <input type="range" min="40" max="100" step="5"
                                                        x-model.number="firma.ancho_linea_pct"
                                                        class="flex-1 accent-red-800 cursor-pointer">
                                                    <span class="w-9 text-right font-mono font-bold text-red-800 dark:text-red-300"
                                                        x-text="(firma.ancho_linea_pct || 80) + '%'"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>

                                {{-- Opciones especiales: TABLA PERSONALIZADA --}}
                                <template x-if="bloqueActivo().tipo === 'tabla_custom'">
                                    <div class="pt-3 border-t space-y-2.5" style="border-color: var(--border-color);">
                                        <div class="grid grid-cols-2 gap-1.5">
                                            <button type="button" @click="tablaAgregarFila(bloqueActivo())"
                                                class="px-2.5 py-1.5 rounded-xl border border-red-200 bg-red-50/70 text-red-800 text-xs font-bold hover:bg-red-100">
                                                + Fila
                                            </button>
                                            <button type="button" @click="tablaQuitarFila(bloqueActivo())"
                                                class="px-2.5 py-1.5 rounded-xl border text-xs font-bold hover:bg-gray-50"
                                                style="border-color: var(--border-color); color: var(--text-main);">
                                                - Fila
                                            </button>
                                            <button type="button" @click="tablaAgregarColumna(bloqueActivo())"
                                                class="px-2.5 py-1.5 rounded-xl border border-red-200 bg-red-50/70 text-red-800 text-xs font-bold hover:bg-red-100">
                                                + Columna
                                            </button>
                                            <button type="button" @click="tablaQuitarColumna(bloqueActivo())"
                                                class="px-2.5 py-1.5 rounded-xl border text-xs font-bold hover:bg-gray-50"
                                                style="border-color: var(--border-color); color: var(--text-main);">
                                                - Columna
                                            </button>
                                        </div>
                                        <label class="flex items-center gap-2 text-xs font-bold cursor-pointer" style="color: var(--text-main);">
                                            <input type="checkbox" x-model="bloqueActivo().tabla.encabezado"
                                                class="h-4 w-4 rounded border-gray-300 text-red-800 focus:ring-red-700">
                                            <span>Primera fila como encabezado</span>
                                        </label>
                                    </div>
                                </template>

                                {{-- Opciones especiales: LÍNEA DIVISORIA --}}
                                <template x-if="bloqueActivo().tipo === 'separador'">
                                    <div class="pt-3 border-t space-y-2.5" style="border-color: var(--border-color);">
                                        <div class="grid grid-cols-3 gap-1.5">
                                            <button type="button" @click="bloqueActivo().estilo_linea = 'solid'"
                                                :class="bloqueActivo().estilo_linea === 'solid' ? 'bg-red-800 text-white border-red-800' : 'hover:bg-gray-50'"
                                                class="px-2 py-1.5 rounded-xl border text-xs font-bold transition-all">
                                                Continua
                                            </button>
                                            <button type="button" @click="bloqueActivo().estilo_linea = 'dotted'"
                                                :class="bloqueActivo().estilo_linea === 'dotted' ? 'bg-red-800 text-white border-red-800' : 'hover:bg-gray-50'"
                                                class="px-2 py-1.5 rounded-xl border text-xs font-bold transition-all">
                                                Punteada
                                            </button>
                                            <button type="button" @click="bloqueActivo().estilo_linea = 'dashed'"
                                                :class="bloqueActivo().estilo_linea === 'dashed' ? 'bg-red-800 text-white border-red-800' : 'hover:bg-gray-50'"
                                                class="px-2 py-1.5 rounded-xl border text-xs font-bold transition-all">
                                                Guiones
                                            </button>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <div class="flex-1">
                                                <div class="flex justify-between text-[11px] mb-1">
                                                    <span class="font-bold" style="color: var(--text-main);">Grosor</span>
                                                    <span class="font-mono font-bold text-red-800" x-text="bloqueActivo().grosor_px + ' px'"></span>
                                                </div>
                                                <input type="range" min="1" max="6" step="1"
                                                    x-model.number="bloqueActivo().grosor_px"
                                                    class="w-full accent-red-800 cursor-pointer">
                                            </div>
                                            <div>
                                                <span class="block text-[11px] font-bold mb-1" style="color: var(--text-main);">Color</span>
                                                <input type="color" x-model="bloqueActivo().color" class="w-9 h-7 rounded cursor-pointer border border-gray-300">
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                {{-- Opciones especiales: ESPACIO EN BLANCO --}}
                                <template x-if="bloqueActivo().tipo === 'espacio'">
                                    <div class="pt-3 border-t space-y-1.5" style="border-color: var(--border-color);">
                                        <div class="flex items-center justify-between text-xs">
                                            <span class="font-bold" style="color: var(--text-main);">Altura del espacio en blanco</span>
                                            <span class="font-mono font-bold text-red-800" x-text="bloqueActivo().alto_mm + ' mm'"></span>
                                        </div>
                                        <input type="range" min="2" max="120" step="1"
                                            x-model.number="bloqueActivo().alto_mm"
                                            class="w-full accent-red-800 cursor-pointer">
                                    </div>
                                </template>

                                {{-- Opciones especiales: SUBTÍTULO DE SECCIÓN --}}
                                <template x-if="bloqueActivo().tipo === 'subtitulo_seccion'">
                                    <div class="pt-3 border-t space-y-2" style="border-color: var(--border-color);">
                                        <span class="block text-xs font-bold" style="color: var(--text-main);">Color de fondo suave opcional</span>
                                        <div class="flex flex-wrap gap-1.5">
                                            <button type="button" @click="bloqueActivo().fondo = ''"
                                                :class="!bloqueActivo().fondo ? 'ring-2 ring-red-700 bg-white text-gray-900' : 'bg-white text-gray-700'"
                                                class="px-2.5 py-1 rounded-lg border border-gray-300 text-[11px] font-bold">
                                                Sin fondo
                                            </button>
                                            <button type="button" @click="bloqueActivo().fondo = '#f3f4f6'"
                                                :class="bloqueActivo().fondo === '#f3f4f6' ? 'ring-2 ring-red-700' : ''"
                                                class="px-2.5 py-1 rounded-lg border border-gray-300 bg-gray-100 text-gray-800 text-[11px] font-bold">
                                                Gris suave
                                            </button>
                                            <button type="button" @click="bloqueActivo().fondo = '#fef2f2'"
                                                :class="bloqueActivo().fondo === '#fef2f2' ? 'ring-2 ring-red-700' : ''"
                                                class="px-2.5 py-1 rounded-lg border border-red-200 bg-red-50 text-red-900 text-[11px] font-bold">
                                                Rojo suave
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>

                        {{-- 2. Fichas Protegidas de Base de Datos --}}
                        <div class="rounded-2xl border p-4 shadow-sm"
                            style="background-color: var(--bg-card); border-color: var(--border-color);">
                            <div class="flex items-center gap-2 mb-2">
                                <span class="w-7 h-7 rounded-lg bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300 flex items-center justify-center text-xs">
                                    🔒
                                </span>
                                <h2 class="text-sm font-extrabold" style="color: var(--text-main);">
                                    Fichas protegidas de Base de Datos
                                </h2>
                            </div>

                            <p class="text-[11px] text-gray-500 dark:text-gray-400 leading-relaxed mb-3">
                                Haz clic (o arrastra) una ficha para insertarla en el párrafo donde estés escribiendo. Aparecerá protegida con candado para que nadie rompa su código interno.
                            </p>

                            @if (empty($camposBd))
                                <p class="text-xs text-gray-400 italic">Esta plantilla no define fichas dinámicas individuales.</p>
                            @else
                                <div class="flex flex-wrap gap-1.5">
                                    <template x-for="campo in camposBd" :key="campo.token">
                                        <button type="button"
                                            draggable="true"
                                            @mousedown.prevent
                                            @dragstart="iniciarDragFicha($event, campo.token)"
                                            @click="insertarToken(campo.token)"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border border-amber-200 dark:border-amber-900/60 bg-amber-50/70 dark:bg-amber-950/30 hover:bg-amber-100 dark:hover:bg-amber-900/40 text-left transition-all cursor-pointer">
                                            <span class="text-[11px]">🔒</span>
                                            <span class="text-[11px] font-bold text-stone-800 dark:text-stone-200" x-text="campo.etiqueta"></span>
                                            <span class="text-[10px] text-gray-500 dark:text-gray-400 hidden sm:inline" x-text="'· ' + (campo.ejemplo || '')"></span>
                                        </button>
                                    </template>
                                </div>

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

                        {{-- 3. Orden y Visibilidad de Secciones --}}
                        <div class="rounded-2xl border p-4 shadow-sm"
                            style="background-color: var(--bg-card); border-color: var(--border-color);">
                            <h2 class="text-xs font-extrabold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-3">
                                Orden y visibilidad de secciones
                            </h2>

                            <div class="space-y-1.5">
                                <template x-for="(bloque, idx) in bloques" :key="bloque.id">
                                    <div class="flex items-center justify-between gap-2 p-2 rounded-xl border transition-all cursor-pointer"
                                        :class="bloqueActivoId === bloque.id ? 'border-red-700 bg-red-50/40 dark:bg-red-950/20' : ''"
                                        style="border-color: var(--border-color);"
                                        @click="seleccionarBloque(bloque.id)">

                                        <div class="flex items-center gap-2 min-w-0">
                                            <span class="text-xs shrink-0" x-text="iconoBloque(bloque)"></span>
                                            <span class="text-xs font-bold truncate" style="color: var(--text-main);"
                                                x-text="etiquetaBloque(bloque)"></span>
                                        </div>

                                        <div class="flex items-center gap-1 shrink-0" @click.stop>
                                            <button type="button" @click="moverBloque(idx, -1)" :disabled="idx === 0"
                                                class="px-1.5 py-0.5 rounded hover:bg-gray-100 dark:hover:bg-white/10 text-gray-500 disabled:opacity-25 text-[11px]" title="Subir">
                                                ↑
                                            </button>
                                            <button type="button" @click="moverBloque(idx, 1)" :disabled="idx === bloques.length - 1"
                                                class="px-1.5 py-0.5 rounded hover:bg-gray-100 dark:hover:bg-white/10 text-gray-500 disabled:opacity-25 text-[11px]" title="Bajar">
                                                ↓
                                            </button>

                                            <template x-if="bloque.tipo === 'datos_bd'">
                                                <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 dark:bg-amber-950/60 dark:text-amber-200 text-[10px] font-extrabold">
                                                    🔒 Obligatorio
                                                </span>
                                            </template>

                                            <template x-if="bloque.tipo !== 'datos_bd'">
                                                <label class="inline-flex items-center cursor-pointer ml-1" title="Mostrar u ocultar sección">
                                                    <input type="checkbox" x-model="bloque.visible"
                                                        class="h-4 w-4 rounded border-gray-300 text-red-800 focus:ring-red-700">
                                                </label>
                                            </template>

                                            <template x-if="esBloqueEliminable(bloque)">
                                                <button type="button" @click="eliminarBloque(bloque.id)"
                                                    class="text-gray-400 hover:text-red-700 text-xs px-1" title="Eliminar bloque">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- LIENZO DERECHO: LA HOJA BLANCA INTERACTIVA TIPO WORD --}}
                    <div class="lg:col-span-8">
                        <div class="rounded-2xl border p-4 sm:p-8 bg-stone-200/80 dark:bg-stone-900/70 shadow-inner overflow-x-auto"
                            style="border-color: var(--border-color);">

                            {{-- Hoja Blanca --}}
                            <div class="mx-auto bg-white text-gray-900 shadow-2xl border border-stone-300 flex flex-col justify-between transition-all duration-200"
                                :style="estiloHoja()">

                                {{-- Área interior respetando márgenes --}}
                                <div class="flex-1 flex flex-col"
                                    style="padding: {{ (int) ($formatoGlobal->margen_superior_mm_fig ?? 18) * 1.9 }}px {{ (int) ($formatoGlobal->margen_derecho_mm_fig ?? 18) * 1.9 }}px 12px {{ (int) ($formatoGlobal->margen_izquierdo_mm_fig ?? 18) * 1.9 }}px;">

                                    {{-- Encabezado Institucional Real (Solo lectura) --}}
                                    <div class="mb-3 pb-2 border-b-2 relative"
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

                                    {{-- Bloques Arrastrables e Interactivos --}}
                                    <div class="flex-1 flex flex-col">
                                        <template x-for="(bloque, idx) in bloques" :key="bloque.id">
                                            <div x-show="bloque.visible || bloque.tipo === 'datos_bd'"
                                                :draggable="dragHandleId === bloque.id"
                                                @dragstart="onDragStart($event, idx)"
                                                @dragover.prevent="onDragOver($event, idx)"
                                                @drop.prevent="onDrop(idx)"
                                                @dragend="onDragEnd()"
                                                @click="seleccionarBloque(bloque.id)"
                                                :class="[
                                                    bloqueActivoId === bloque.id ? 'border-dashed border-red-400 ring-2 ring-red-700/20' : 'border-transparent hover:border-stone-300',
                                                    dragOverIndex === idx && dragIndex !== idx ? 'border-t-4 border-t-red-700' : '',
                                                    (bloque.tipo === 'firmas' && bloque.anclar_abajo) ? 'mt-auto' : ''
                                                ]"
                                                :style="estiloContenedorBloque(bloque)"
                                                class="relative rounded-xl border p-2 transition-all group bg-white">

                                                {{-- Barra flotante del bloque --}}
                                                <div :class="bloqueActivoId === bloque.id ? 'opacity-100' : 'opacity-0 group-hover:opacity-100'"
                                                    class="flex flex-wrap items-center justify-between gap-1.5 mb-1.5 pb-1 border-b border-stone-100 text-[10px] text-stone-500 transition-opacity">
                                                    <div class="flex flex-wrap items-center gap-1">
                                                        <button type="button"
                                                            @mousedown="dragHandleId = bloque.id"
                                                            @mouseup="dragHandleId = null"
                                                            class="cursor-grab active:cursor-grabbing px-1.5 py-0.5 rounded bg-stone-100 hover:bg-stone-200 text-stone-700 font-bold select-none"
                                                            title="Arrastra para cambiar el orden del bloque">
                                                            ⋮⋮ Arrastrar orden
                                                        </button>

                                                        <button type="button"
                                                            @mousedown.prevent="iniciarDragHorizontalBloque($event, bloque)"
                                                            @touchstart.prevent="iniciarDragHorizontalBloque($event, bloque)"
                                                            class="cursor-ew-resize px-1.5 py-0.5 rounded bg-red-50 hover:bg-red-100 text-red-800 border border-red-200 font-bold select-none"
                                                            title="Arrastra a izquierda o derecha para mover horizontalmente">
                                                            ↔ <span class="font-mono" x-text="(bloque.offset_x_mm > 0 ? '+' : '') + bloque.offset_x_mm + 'mm'"></span>
                                                        </button>

                                                        <button type="button"
                                                            @mousedown.prevent="iniciarDragVerticalBloque($event, bloque)"
                                                            @touchstart.prevent="iniciarDragVerticalBloque($event, bloque)"
                                                            class="cursor-ns-resize px-1.5 py-0.5 rounded bg-stone-100 hover:bg-stone-200 text-stone-700 border border-stone-200 font-bold select-none"
                                                            title="Arrastra arriba o abajo para ajustar el espacio vertical">
                                                            ↕ <span class="font-mono" x-text="(bloque.tipo === 'espacio' ? bloque.alto_mm : bloque.margen_arriba_mm) + 'mm'"></span>
                                                        </button>

                                                        <span class="font-bold text-stone-600 ml-1" x-text="etiquetaCortaBloque(bloque)"></span>

                                                        <template x-if="bloque.tipo === 'firmas' && bloque.anclar_abajo">
                                                            <span class="px-1.5 py-0.5 rounded bg-red-100 text-red-800 font-bold">📌 Fija al pie</span>
                                                        </template>
                                                    </div>

                                                    <div class="flex items-center gap-0.5" @click.stop>
                                                        <button type="button" @click="moverBloque(idx, -1)" :disabled="idx === 0"
                                                            class="px-1.5 py-0.5 rounded hover:bg-stone-100 text-stone-600 disabled:opacity-30" title="Subir">
                                                            ↑
                                                        </button>
                                                        <button type="button" @click="moverBloque(idx, 1)" :disabled="idx === bloques.length - 1"
                                                            class="px-1.5 py-0.5 rounded hover:bg-stone-100 text-stone-600 disabled:opacity-30" title="Bajar">
                                                            ↓
                                                        </button>
                                                        <template x-if="esBloqueEliminable(bloque)">
                                                            <button type="button" @click="eliminarBloque(bloque.id)"
                                                                class="px-1.5 py-0.5 rounded hover:bg-red-50 text-red-700" title="Eliminar bloque">
                                                                🗑️
                                                            </button>
                                                        </template>
                                                    </div>
                                                </div>

                                                {{-- 1. BLOQUE TÍTULO Y SUBTÍTULO --}}
                                                <template x-if="bloque.tipo === 'titulo'">
                                                    <div class="py-0.5">
                                                        <input type="text"
                                                            x-model="titulo"
                                                            placeholder="Escribe aquí el título del documento..."
                                                            @focus="editableActivoEl = null; editableActivoBloqueId = null; seleccionarBloque(bloque.id)"
                                                            :style="estiloTextoTitulo(bloque)"
                                                            class="w-full uppercase bg-transparent border border-dashed border-transparent hover:border-stone-300 focus:border-red-500 rounded-lg px-2 py-0.5 focus:outline-none">

                                                        <input type="text"
                                                            x-model="subtitulo"
                                                            placeholder="Subtítulo opcional (ej. Dirección de Bienestar Estudiantil)..."
                                                            @focus="editableActivoEl = null; editableActivoBloqueId = null; seleccionarBloque(bloque.id)"
                                                            :style="`text-align: ${alineacionTitulo}; font-family: ${resolverFuente(bloque.fuente)};`"
                                                            class="w-full text-xs font-medium text-gray-500 bg-transparent border border-dashed border-transparent hover:border-stone-300 focus:border-red-500 rounded-lg px-2 py-0.5 mt-0.5 focus:outline-none">
                                                    </div>
                                                </template>

                                                {{-- 2. BLOQUES DE TEXTO RICO EDITABLE EN VIVO (intro, parrafo, cierre, subtitulo_seccion) --}}
                                                <template x-if="esBloqueTextoRico(bloque)">
                                                    <div>
                                                        <div contenteditable="true"
                                                            class="editor-richtext w-full rounded-lg px-2.5 py-1.5 border border-transparent hover:border-stone-200 focus:border-red-400 focus:outline-none min-h-[28px]"
                                                            :data-placeholder="placeholderBloque(bloque)"
                                                            :data-bloque-id="bloque.id"
                                                            :style="estiloTextoBloque(bloque)"
                                                            x-init="inicializarEditable($el, bloque)"
                                                            @focus="alEnfocarEditable($el, bloque)"
                                                            @input="sincronizarDesdeEditable($el, bloque)"
                                                            @blur="sincronizarDesdeEditable($el, bloque)"
                                                            @mouseup="guardarSeleccionEditable($el, bloque)"
                                                            @keyup="guardarSeleccionEditable($el, bloque)"
                                                            @dragover.prevent
                                                            @drop.prevent="soltarFichaEnEditable($event, $el, bloque)"></div>
                                                    </div>
                                                </template>

                                                {{-- 3. BLOQUE PROTEGIDO DE BASE DE DATOS --}}
                                                <template x-if="bloque.tipo === 'datos_bd'">
                                                    <div class="rounded-xl border-2 border-dashed border-amber-400/80 bg-amber-50/40 p-3 select-none"
                                                        :style="estiloTextoBloque(bloque)">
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
                                                                <div class="grid grid-cols-1 sm:grid-cols-2 divide-y sm:divide-y-0 sm:divide-x divide-stone-100">
                                                                    @foreach (array_slice($camposBd, 0, 6) as $campo)
                                                                        <div class="px-2.5 py-1.5 flex items-center justify-between gap-2 border-b border-stone-100">
                                                                            <span class="font-bold text-gray-600">{{ $campo['etiqueta'] ?? $campo['token'] }}:</span>
                                                                            <span class="text-gray-800 truncate">{{ $campo['ejemplo'] ?? 'Dato de ejemplo' }}</span>
                                                                        </div>
                                                                    @endforeach
                                                                </div>
                                                            </div>
                                                        @else
                                                            <div class="rounded-lg border border-stone-200 bg-white p-2.5 text-gray-600">
                                                                Tabla y fichas oficiales generadas automáticamente desde la base de datos.
                                                            </div>
                                                        @endif
                                                    </div>
                                                </template>

                                                {{-- 4. BLOQUE TABLA PERSONALIZADA --}}
                                                <template x-if="bloque.tipo === 'tabla_custom'">
                                                    <div class="overflow-x-auto">
                                                        <table class="w-full border-collapse border border-stone-300"
                                                            :style="estiloTextoBloque(bloque)">
                                                            <tbody>
                                                                <template x-for="(fila, rIdx) in bloque.tabla.filas" :key="rIdx + '_' + bloque.tabla.filas.length">
                                                                    <tr :class="(rIdx === 0 && bloque.tabla.encabezado) ? 'bg-stone-100 font-bold' : 'bg-white'">
                                                                        <template x-for="(celda, cIdx) in fila" :key="cIdx + '_' + fila.length">
                                                                            <td class="border border-stone-300 p-1.5 align-top">
                                                                                <div contenteditable="true"
                                                                                    class="min-h-[18px] focus:outline-none focus:bg-red-50/40 rounded px-1"
                                                                                    x-init="$el.textContent = celda"
                                                                                    @focus="seleccionarBloque(bloque.id)"
                                                                                    @input="bloque.tabla.filas[rIdx][cIdx] = $el.textContent"
                                                                                    @blur="bloque.tabla.filas[rIdx][cIdx] = $el.textContent"></div>
                                                                            </td>
                                                                        </template>
                                                                    </tr>
                                                                </template>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </template>

                                                {{-- 5. BLOQUE LÍNEA DIVISORIA --}}
                                                <template x-if="bloque.tipo === 'separador'">
                                                    <div class="py-1.5">
                                                        <hr :style="`border: 0; border-top: ${bloque.grosor_px || 1}px ${bloque.estilo_linea || 'solid'} ${bloque.color || '#991B1B'}; margin: 0;`">
                                                    </div>
                                                </template>

                                                {{-- 6. BLOQUE ESPACIO EN BLANCO AJUSTABLE --}}
                                                <template x-if="bloque.tipo === 'espacio'">
                                                    <div class="rounded-lg border border-dashed border-stone-300 bg-stone-50/70 flex items-center justify-center text-[10px] text-stone-400 font-bold select-none"
                                                        :style="`height: ${(bloque.alto_mm || 10) * 1.9}px;`">
                                                        <span x-text="'Espacio en blanco (' + (bloque.alto_mm || 10) + ' mm)'"></span>
                                                    </div>
                                                </template>

                                                {{-- 7. BLOQUE DE FIRMAS --}}
                                                <template x-if="bloque.tipo === 'firmas'">
                                                    <div class="pt-3 grid gap-6"
                                                        :style="estiloTextoBloque(bloque)"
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
                                                                <div class="border-t border-gray-600 pt-1.5 space-y-1 mx-auto"
                                                                    :style="`width: ${firma.ancho_linea_pct || 80}%;`">
                                                                    <input type="text" x-model="firma.nombre"
                                                                        placeholder="Nombre (opcional)"
                                                                        @focus="seleccionarBloque(bloque.id)"
                                                                        class="w-full text-center font-semibold bg-transparent border border-transparent hover:border-stone-200 focus:border-red-400 rounded px-1 py-0.5 focus:outline-none">
                                                                    <input type="text" x-model="firma.cargo"
                                                                        placeholder="Cargo (ej. Coordinación)"
                                                                        @focus="seleccionarBloque(bloque.id)"
                                                                        class="w-full text-center font-extrabold bg-transparent border border-transparent hover:border-stone-200 focus:border-red-400 rounded px-1 py-0.5 focus:outline-none">
                                                                    <input type="text" x-model="firma.subtitulo"
                                                                        placeholder="Subtítulo (ej. Firma y Sello)"
                                                                        @focus="seleccionarBloque(bloque.id)"
                                                                        class="w-full text-center text-[0.85em] opacity-80 bg-transparent border border-transparent hover:border-stone-200 focus:border-red-400 rounded px-1 py-0.5 focus:outline-none">
                                                                </div>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </template>

                                            </div>
                                        </template>
                                    </div>
                                </div>

                                {{-- Pie de Página Institucional Real (Solo lectura) --}}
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
                menuInsertarAbierto: false,

                editableActivoEl: null,
                editableActivoBloqueId: null,
                ultimaSeleccionRange: null,
                seleccionParaColor: null,

                dragHandleId: null,
                dragIndex: null,
                dragOverIndex: null,

                init() {
                    this.bloques = this.normalizarBloques(cfg.bloquesRaw);
                    this.firmas = this.normalizarFirmas(cfg.firmasRaw);
                },

                crearBloqueBase(overrides = {}) {
                    return Object.assign({
                        id: 'blk_' + Date.now(),
                        tipo: 'parrafo',
                        etiqueta: 'Párrafo / Cláusula adicional',
                        visible: true,
                        obligatorio: false,
                        alineacion: 'left',
                        offset_x_mm: 0,
                        ancho_pct: 100,
                        margen_arriba_mm: 0,
                        margen_abajo_mm: 3,
                        tamano_px: 12,
                        fuente: '',
                        negrita: false,
                        cursiva: false,
                        subrayado: false,
                        color: '#1f2937',
                        fondo: '',
                        interlineado: 1.45,
                        anclar_abajo: false,
                        alto_mm: 10,
                        estilo_linea: 'solid',
                        grosor_px: 1,
                        contenido: '',
                    }, overrides);
                },

                normalizarBloques(raw) {
                    const lista = Array.isArray(raw) ? raw : [];
                    const resultado = [];
                    const tiposUnicos = new Set();
                    const tiposValidos = [
                        'titulo', 'parrafo_intro', 'datos_bd', 'parrafo',
                        'subtitulo_seccion', 'tabla_custom', 'separador',
                        'espacio', 'parrafo_cierre', 'firmas'
                    ];

                    lista.forEach((b, i) => {
                        if (!b || typeof b !== 'object' || !b.tipo) return;
                        let tipo = String(b.tipo);
                        if (tipo === 'intro') tipo = 'parrafo_intro';
                        if (!tiposValidos.includes(tipo)) return;

                        tiposUnicos.add(tipo);

                        const comun = {
                            visible: b.visible !== false,
                            alineacion: b.alineacion || (['parrafo_intro', 'parrafo', 'parrafo_cierre'].includes(tipo) ? 'justify' : 'left'),
                            offset_x_mm: Math.max(-45, Math.min(45, Number(b.offset_x_mm || 0))),
                            ancho_pct: Math.max(30, Math.min(100, Number(b.ancho_pct ?? 100))),
                            margen_arriba_mm: Math.max(0, Math.min(120, Number(b.margen_arriba_mm ?? 0))),
                            margen_abajo_mm: Math.max(0, Math.min(80, Number(b.margen_abajo_mm ?? 3))),
                            tamano_px: Math.max(8, Math.min(36, Number(b.tamano_px ?? 12))),
                            fuente: b.fuente || '',
                            negrita: Boolean(b.negrita ?? false),
                            cursiva: Boolean(b.cursiva ?? false),
                            subrayado: Boolean(b.subrayado ?? false),
                            color: b.color || '#1f2937',
                            fondo: b.fondo || '',
                            interlineado: Number(b.interlineado ?? 1.45),
                            anclar_abajo: Boolean(b.anclar_abajo ?? false),
                            alto_mm: Math.max(2, Math.min(120, Number(b.alto_mm ?? 10))),
                            estilo_linea: b.estilo_linea || 'solid',
                            grosor_px: Math.max(1, Math.min(6, Number(b.grosor_px ?? 1))),
                        };

                        if (tipo === 'datos_bd') {
                            resultado.push(this.crearBloqueBase(Object.assign({}, comun, {
                                id: 'datos_bd',
                                tipo: 'datos_bd',
                                etiqueta: b.etiqueta || 'Contenido principal desde Base de Datos (Protegido)',
                                visible: true,
                                obligatorio: true,
                                tamano_px: Math.max(8, Math.min(36, Number(b.tamano_px ?? 11))),
                                contenido: '',
                            })));
                            return;
                        }

                        if (tipo === 'titulo') {
                            resultado.push(this.crearBloqueBase(Object.assign({}, comun, {
                                id: 'encabezado_titulo',
                                tipo: 'titulo',
                                etiqueta: b.etiqueta || 'Título y subtítulo del documento',
                                alineacion: this.alineacionTitulo,
                                offset_x_mm: this.offsetTituloX,
                                tamano_px: this.tamanoTitulo,
                                negrita: b.negrita !== undefined ? Boolean(b.negrita) : true,
                                color: b.color || this.colorAcento || '#1f2937',
                                contenido: '',
                            })));
                            return;
                        }

                        if (tipo === 'parrafo_intro') {
                            const contenido = (b.contenido && String(b.contenido).trim() !== '') ? String(b.contenido) : (this.textoIntro || '');
                            resultado.push(this.crearBloqueBase(Object.assign({}, comun, {
                                id: 'intro',
                                tipo: 'parrafo_intro',
                                etiqueta: b.etiqueta || 'Párrafo introductorio',
                                contenido,
                            })));
                            return;
                        }

                        if (tipo === 'parrafo_cierre') {
                            const contenido = (b.contenido && String(b.contenido).trim() !== '') ? String(b.contenido) : (this.textoCierre || '');
                            resultado.push(this.crearBloqueBase(Object.assign({}, comun, {
                                id: 'cierre',
                                tipo: 'parrafo_cierre',
                                etiqueta: b.etiqueta || 'Párrafo de cierre',
                                contenido,
                            })));
                            return;
                        }

                        if (tipo === 'firmas') {
                            resultado.push(this.crearBloqueBase(Object.assign({}, comun, {
                                id: 'firmas',
                                tipo: 'firmas',
                                etiqueta: b.etiqueta || 'Sección de firmas y sellos',
                                alineacion: b.alineacion || 'center',
                                tamano_px: Math.max(8, Math.min(36, Number(b.tamano_px ?? 11))),
                                margen_arriba_mm: Math.max(0, Math.min(120, Number(b.margen_arriba_mm ?? 6))),
                                contenido: '',
                            })));
                            return;
                        }

                        const id = b.id || ('blk_' + tipo + '_' + i + '_' + Date.now());
                        const extra = {
                            id,
                            tipo,
                            etiqueta: b.etiqueta || b.titulo || this.etiquetaDefecto(tipo),
                            contenido: b.contenido ?? b.texto ?? '',
                        };

                        if (tipo === 'subtitulo_seccion') {
                            extra.tamano_px = Math.max(8, Math.min(36, Number(b.tamano_px ?? 13)));
                            extra.negrita = b.negrita !== undefined ? Boolean(b.negrita) : true;
                            extra.color = b.color || this.colorAcento || '#1f2937';
                        } else if (tipo === 'separador') {
                            extra.color = b.color || this.colorAcento || '#991B1B';
                            extra.contenido = '';
                        } else if (tipo === 'espacio') {
                            extra.contenido = '';
                        } else if (tipo === 'tabla_custom') {
                            extra.contenido = '';
                            const filas = Array.isArray(b.tabla?.filas) && b.tabla.filas.length
                                ? b.tabla.filas.map((f) => Array.isArray(f) ? f.map((c) => String(c ?? '')) : [''])
                                : [['Columna 1', 'Columna 2'], ['Dato 1', 'Dato 2']];
                            extra.tabla = {
                                encabezado: b.tabla?.encabezado !== false,
                                filas,
                            };
                        }

                        resultado.push(this.crearBloqueBase(Object.assign({}, comun, extra)));
                    });

                    if (!tiposUnicos.has('titulo')) {
                        resultado.unshift(this.crearBloqueBase({
                            id: 'encabezado_titulo',
                            tipo: 'titulo',
                            etiqueta: 'Título y subtítulo del documento',
                            alineacion: this.alineacionTitulo,
                            offset_x_mm: this.offsetTituloX,
                            tamano_px: this.tamanoTitulo,
                            negrita: true,
                            color: this.colorAcento || '#1f2937',
                        }));
                    }
                    if (!tiposUnicos.has('parrafo_intro')) {
                        resultado.push(this.crearBloqueBase({
                            id: 'intro',
                            tipo: 'parrafo_intro',
                            etiqueta: 'Párrafo introductorio',
                            alineacion: 'justify',
                            contenido: this.textoIntro || '',
                        }));
                    }
                    if (!tiposUnicos.has('datos_bd')) {
                        resultado.push(this.crearBloqueBase({
                            id: 'datos_bd',
                            tipo: 'datos_bd',
                            etiqueta: 'Contenido principal desde Base de Datos (Protegido)',
                            visible: true,
                            obligatorio: true,
                            tamano_px: 11,
                        }));
                    }
                    if (!tiposUnicos.has('parrafo_cierre')) {
                        const bloqueCierre = this.crearBloqueBase({
                            id: 'cierre',
                            tipo: 'parrafo_cierre',
                            etiqueta: 'Párrafo de cierre',
                            alineacion: 'justify',
                            contenido: this.textoCierre || '',
                        });
                        const idxFirmas = resultado.findIndex((item) => item.tipo === 'firmas');
                        if (idxFirmas >= 0) {
                            resultado.splice(idxFirmas, 0, bloqueCierre);
                        } else {
                            resultado.push(bloqueCierre);
                        }
                    }
                    if (!tiposUnicos.has('firmas')) {
                        resultado.push(this.crearBloqueBase({
                            id: 'firmas',
                            tipo: 'firmas',
                            etiqueta: 'Sección de firmas y sellos',
                            alineacion: 'center',
                            tamano_px: 11,
                            margen_arriba_mm: 6,
                        }));
                    }

                    return resultado;
                },

                normalizarFirmas(raw) {
                    const lista = Array.isArray(raw) ? raw : [];
                    if (lista.length === 0) {
                        return [{ visible: true, nombre: '', cargo: 'Responsable del Área', subtitulo: 'Firma y Sello', ancho_linea_pct: 80 }];
                    }
                    return lista.slice(0, 3).map((f) => ({
                        visible: f?.visible !== false,
                        nombre: f?.nombre || '',
                        cargo: f?.cargo || '',
                        subtitulo: f?.subtitulo || 'Firma y Sello',
                        ancho_linea_pct: Math.max(40, Math.min(100, Number(f?.ancho_linea_pct ?? 80))),
                    }));
                },

                etiquetaDefecto(tipo) {
                    const mapa = {
                        titulo: 'Título y subtítulo del documento',
                        parrafo_intro: 'Párrafo introductorio',
                        datos_bd: 'Datos automáticos de Base de Datos',
                        parrafo: 'Párrafo / Texto libre',
                        subtitulo_seccion: 'Subtítulo de sección',
                        tabla_custom: 'Tabla personalizada',
                        separador: 'Línea divisoria',
                        espacio: 'Espacio en blanco',
                        parrafo_cierre: 'Párrafo de cierre',
                        firmas: 'Sección de firmas',
                    };
                    return mapa[tipo] || tipo;
                },

                etiquetaBloque(bloque) {
                    if (!bloque) return '';
                    return bloque.etiqueta || this.etiquetaDefecto(bloque.tipo);
                },

                etiquetaCortaBloque(bloque) {
                    if (!bloque) return 'Documento';
                    const mapa = {
                        titulo: 'Título',
                        parrafo_intro: 'Párrafo introductorio',
                        datos_bd: 'Datos BD',
                        parrafo: 'Párrafo',
                        subtitulo_seccion: 'Subtítulo',
                        tabla_custom: 'Tabla',
                        separador: 'Línea divisoria',
                        espacio: 'Espacio',
                        parrafo_cierre: 'Cierre',
                        firmas: 'Firmas',
                    };
                    return mapa[bloque.tipo] || 'Bloque';
                },

                iconoBloque(bloque) {
                    const mapa = {
                        titulo: '🏷️',
                        parrafo_intro: '📝',
                        datos_bd: '🔒',
                        parrafo: '📄',
                        subtitulo_seccion: '📌',
                        tabla_custom: '📊',
                        separador: '➖',
                        espacio: '↕️',
                        parrafo_cierre: '📝',
                        firmas: '✍️',
                    };
                    return mapa[bloque.tipo] || '📄';
                },

                placeholderBloque(bloque) {
                    if (bloque.tipo === 'parrafo_intro') return 'Escribe aquí el párrafo introductorio del documento...';
                    if (bloque.tipo === 'parrafo_cierre') return 'Escribe aquí el texto de cierre (ej. Constancia que se expide a petición...)';
                    if (bloque.tipo === 'subtitulo_seccion') return 'Escribe aquí el subtítulo de la sección...';
                    return 'Escribe aquí el texto de este párrafo o cláusula...';
                },

                esBloqueTextoRico(bloque) {
                    return Boolean(bloque && ['parrafo_intro', 'parrafo', 'parrafo_cierre', 'subtitulo_seccion'].includes(bloque.tipo));
                },

                esBloqueEliminable(bloque) {
                    return Boolean(bloque && ['parrafo', 'subtitulo_seccion', 'tabla_custom', 'separador', 'espacio'].includes(bloque.tipo));
                },

                bloqueActivo() {
                    return this.bloques.find((b) => b.id === this.bloqueActivoId) || this.bloques[0] || null;
                },

                bloqueActivoTipo() {
                    return this.bloqueActivo()?.tipo || 'titulo';
                },

                seleccionarBloque(id) {
                    this.bloqueActivoId = id;
                },

                resolverFuente(fuenteBloque) {
                    const fontMap = {
                        'Helvetica': 'Arial, Helvetica, sans-serif',
                        'Times New Roman': '"Times New Roman", Times, serif',
                        'DejaVu Sans': '"DejaVu Sans", Arial, sans-serif',
                        'Courier': '"Courier New", Courier, monospace',
                    };
                    const clave = fuenteBloque || this.fuente || 'Helvetica';
                    return fontMap[clave] || 'Arial, Helvetica, sans-serif';
                },

                estiloHoja() {
                    const maxWidth = this.orientacion === 'landscape' ? '760px' : '560px';
                    const minHeight = this.orientacion === 'landscape' ? '540px' : '760px';
                    return `width: 100%; max-width: ${maxWidth}; min-height: ${minHeight}; background-color: #ffffff !important; color: #111827 !important; font-family: ${this.resolverFuente('')};`;
                },

                estiloContenedorBloque(bloque) {
                    const margenTop = Math.max(0, Number(bloque.margen_arriba_mm || 0)) * 1.9;
                    const margenBottom = Math.max(0, Number(bloque.margen_abajo_mm || 0)) * 1.9;
                    const ancho = Math.max(30, Math.min(100, Number(bloque.ancho_pct || 100)));
                    const offset = Number(bloque.offset_x_mm || 0) * 1.9;
                    let marginLR = '';
                    if (ancho < 100) {
                        if (bloque.alineacion === 'center') marginLR = 'margin-left: auto; margin-right: auto;';
                        else if (bloque.alineacion === 'right') marginLR = 'margin-left: auto; margin-right: 0;';
                        else marginLR = 'margin-left: 0; margin-right: auto;';
                    }
                    const orderCss = (bloque.tipo === 'firmas' && bloque.anclar_abajo) ? 'order: 999;' : '';
                    return `margin-top: ${margenTop}px; margin-bottom: ${margenBottom}px; width: ${ancho}%; transform: translateX(${offset}px); ${marginLR} ${orderCss}`;
                },

                estiloTextoTitulo(bloque) {
                    return [
                        `font-size: ${this.tamanoTitulo}px`,
                        `text-align: ${this.alineacionTitulo}`,
                        `color: ${bloque.color || this.colorAcento}`,
                        `font-family: ${this.resolverFuente(bloque.fuente)}`,
                        `font-weight: ${bloque.negrita ? 'bold' : 'normal'}`,
                        `font-style: ${bloque.cursiva ? 'italic' : 'normal'}`,
                        `text-decoration: ${bloque.subrayado ? 'underline' : 'none'}`,
                        `line-height: ${bloque.interlineado || 1.25}`,
                    ].join('; ') + ';';
                },

                estiloTextoBloque(bloque) {
                    return [
                        `font-size: ${bloque.tamano_px || 12}px`,
                        `text-align: ${bloque.alineacion || 'left'}`,
                        `color: ${bloque.color || '#1f2937'}`,
                        `background-color: ${bloque.fondo || 'transparent'}`,
                        `font-family: ${this.resolverFuente(bloque.fuente)}`,
                        `font-weight: ${bloque.negrita ? 'bold' : 'normal'}`,
                        `font-style: ${bloque.cursiva ? 'italic' : 'normal'}`,
                        `text-decoration: ${bloque.subrayado ? 'underline' : 'none'}`,
                        `line-height: ${bloque.interlineado || 1.45}`,
                    ].join('; ') + ';';
                },

                // --- CINTA DE WORD: FUENTE, TAMAÑO, ESTILO, COLOR, ALINEACIÓN, LISTAS ---
                cambiarFuenteActiva(fuente) {
                    const activo = this.bloqueActivo();
                    if (!activo) return;
                    activo.fuente = fuente;
                },

                cambiarInterlineadoActivo(valor) {
                    const activo = this.bloqueActivo();
                    if (!activo) return;
                    activo.interlineado = valor;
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

                haySeleccionEnEditable() {
                    if (!this.editableActivoEl) return false;
                    const sel = window.getSelection();
                    if (!sel || sel.rangeCount === 0 || sel.isCollapsed) return false;
                    const range = sel.getRangeAt(0);
                    return this.editableActivoEl.contains(range.commonAncestorContainer);
                },

                tamanoActivo() {
                    const activo = this.bloqueActivo();
                    if (!activo) return 12;
                    if (activo.tipo === 'titulo') return this.tamanoTitulo;
                    return Number(activo.tamano_px || 12);
                },

                ajustarTamano(delta) {
                    const nuevo = Math.max(8, Math.min(36, this.tamanoActivo() + delta));
                    this.establecerTamano(nuevo);
                },

                establecerTamano(px) {
                    const clamped = Math.max(8, Math.min(36, Number(px || 12)));
                    if (this.haySeleccionEnEditable()) {
                        this.aplicarEstiloASeleccion('fontSize', clamped + 'px');
                        return;
                    }
                    const activo = this.bloqueActivo();
                    if (!activo) return;
                    activo.tamano_px = clamped;
                    if (activo.tipo === 'titulo') {
                        this.tamanoTitulo = clamped;
                    }
                },

                estadoFormatoActivo(cmd) {
                    if (this.haySeleccionEnEditable()) {
                        try {
                            return document.queryCommandState(cmd);
                        } catch (e) {
                            return false;
                        }
                    }
                    const activo = this.bloqueActivo();
                    if (!activo) return false;
                    if (cmd === 'bold') return Boolean(activo.negrita);
                    if (cmd === 'italic') return Boolean(activo.cursiva);
                    if (cmd === 'underline') return Boolean(activo.subrayado);
                    return false;
                },

                aplicarFormatoTexto(cmd) {
                    if (this.haySeleccionEnEditable()) {
                        document.execCommand(cmd, false, null);
                        const bloque = this.bloques.find((b) => b.id === this.editableActivoBloqueId);
                        if (bloque && this.editableActivoEl) {
                            this.sincronizarDesdeEditable(this.editableActivoEl, bloque);
                            this.guardarSeleccionEditable(this.editableActivoEl, bloque);
                        }
                        return;
                    }
                    const activo = this.bloqueActivo();
                    if (!activo) return;
                    if (cmd === 'bold') activo.negrita = !activo.negrita;
                    if (cmd === 'italic') activo.cursiva = !activo.cursiva;
                    if (cmd === 'underline') activo.subrayado = !activo.subrayado;
                },

                prepararColorSeleccion() {
                    if (this.haySeleccionEnEditable()) {
                        const sel = window.getSelection();
                        this.seleccionParaColor = {
                            range: sel.getRangeAt(0).cloneRange(),
                            el: this.editableActivoEl,
                            bloqueId: this.editableActivoBloqueId,
                        };
                    } else {
                        this.seleccionParaColor = null;
                    }
                },

                aplicarColorTexto(color) {
                    if (this.seleccionParaColor && this.seleccionParaColor.el && this.seleccionParaColor.range) {
                        const sel = window.getSelection();
                        sel.removeAllRanges();
                        sel.addRange(this.seleccionParaColor.range);
                        this.editableActivoEl = this.seleccionParaColor.el;
                        this.editableActivoBloqueId = this.seleccionParaColor.bloqueId;
                        this.aplicarEstiloASeleccion('color', color);
                        return;
                    }
                    const activo = this.bloqueActivo();
                    if (!activo) return;
                    activo.color = color;
                },

                aplicarEstiloASeleccion(propCss, valorCss) {
                    const sel = window.getSelection();
                    if (!sel || sel.rangeCount === 0 || sel.isCollapsed) return;
                    const range = sel.getRangeAt(0);
                    if (!this.editableActivoEl || !this.editableActivoEl.contains(range.commonAncestorContainer)) return;

                    const span = document.createElement('span');
                    span.style[propCss] = valorCss;

                    try {
                        const fragment = range.extractContents();
                        span.appendChild(fragment);
                        range.insertNode(span);

                        const nuevoRange = document.createRange();
                        nuevoRange.selectNodeContents(span);
                        sel.removeAllRanges();
                        sel.addRange(nuevoRange);
                        this.ultimaSeleccionRange = nuevoRange.cloneRange();
                    } catch (e) {
                        // Fallback si la selección cruza nodos complejos
                    }

                    const bloque = this.bloques.find((b) => b.id === this.editableActivoBloqueId);
                    if (bloque && this.editableActivoEl) {
                        this.sincronizarDesdeEditable(this.editableActivoEl, bloque);
                    }
                },

                aplicarLista(comando) {
                    if (!this.editableActivoEl) {
                        const activo = this.bloqueActivo();
                        if (activo && this.esBloqueTextoRico(activo)) {
                            const el = document.querySelector(`[data-bloque-id="${activo.id}"]`);
                            if (el) {
                                el.focus();
                                this.editableActivoEl = el;
                                this.editableActivoBloqueId = activo.id;
                            }
                        }
                    }
                    if (!this.editableActivoEl) return;
                    document.execCommand(comando, false, null);
                    const bloque = this.bloques.find((b) => b.id === this.editableActivoBloqueId);
                    if (bloque) {
                        this.sincronizarDesdeEditable(this.editableActivoEl, bloque);
                    }
                },

                // --- CONTENTEDITABLE Y FICHAS PROTEGIDAS ---
                crearChipHtml(token) {
                    const campo = this.camposBd.find((c) => c.token === token);
                    const etiqueta = campo ? (campo.ejemplo || campo.etiqueta || token) : token;
                    const safeToken = String(token).replace(/"/g, '');
                    const safeTexto = String(etiqueta).replace(/</g, '&lt;').replace(/>/g, '&gt;');
                    return `<span contenteditable="false" data-token="${safeToken}" class="ficha-token-chip inline-flex items-center gap-1 px-1.5 py-0.5 mx-0.5 rounded bg-amber-100 text-amber-900 border border-amber-300 text-[11px] font-bold select-none">🔒 ${safeTexto}</span>`;
                },

                tokensAHtmlVisual(html) {
                    let texto = String(html || '');
                    if (!texto) return '';

                    const tieneEtiquetas = /<(?:p|div|br|ul|ol|li|b|strong|i|em|u|span|table)\b/i.test(texto);
                    if (!tieneEtiquetas && texto.includes('\n')) {
                        texto = texto.replace(/\n/g, '<br>');
                    }

                    const regexToken = new RegExp('\\x7B\\x7B([a-zA-Z0-9_\\.]+)\\x7D\\x7D', 'g');
                    return texto.replace(regexToken, (_, token) => this.crearChipHtml(token));
                },

                htmlVisualATokens(html) {
                    const tmp = document.createElement('div');
                    tmp.innerHTML = String(html || '');

                    tmp.querySelectorAll('[data-token]').forEach((chip) => {
                        const token = chip.getAttribute('data-token') || '';
                        const nodo = document.createTextNode('{' + '{' + token + '}' + '}');
                        chip.replaceWith(nodo);
                    });

                    tmp.querySelectorAll('font').forEach((fontEl) => {
                        const span = document.createElement('span');
                        if (fontEl.getAttribute('color')) {
                            span.style.color = fontEl.getAttribute('color');
                        }
                        while (fontEl.firstChild) {
                            span.appendChild(fontEl.firstChild);
                        }
                        fontEl.replaceWith(span);
                    });

                    return tmp.innerHTML;
                },

                inicializarEditable(el, bloque) {
                    el.innerHTML = this.tokensAHtmlVisual(bloque.contenido || '');
                },

                alEnfocarEditable(el, bloque) {
                    this.editableActivoEl = el;
                    this.editableActivoBloqueId = bloque.id;
                    this.seleccionarBloque(bloque.id);
                    this.guardarSeleccionEditable(el, bloque);
                },

                guardarSeleccionEditable(el, bloque) {
                    this.editableActivoEl = el;
                    this.editableActivoBloqueId = bloque.id;
                    const sel = window.getSelection();
                    if (sel && sel.rangeCount > 0) {
                        const range = sel.getRangeAt(0);
                        if (el.contains(range.commonAncestorContainer)) {
                            this.ultimaSeleccionRange = range.cloneRange();
                        }
                    }
                },

                sincronizarDesdeEditable(el, bloque) {
                    const limpio = this.htmlVisualATokens(el.innerHTML);
                    bloque.contenido = limpio;
                    if (bloque.tipo === 'parrafo_intro') this.textoIntro = limpio;
                    if (bloque.tipo === 'parrafo_cierre') this.textoCierre = limpio;
                },

                iniciarDragFicha(event, token) {
                    event.dataTransfer.setData('application/x-ficha-token-id', token);
                    event.dataTransfer.setData('text/plain', '{' + '{' + token + '}' + '}');
                },

                soltarFichaEnEditable(event, el, bloque) {
                    let token = event.dataTransfer.getData('application/x-ficha-token-id');
                    if (!token) {
                        const plain = event.dataTransfer.getData('text/plain') || '';
                        const match = plain.match(new RegExp('\\x7B\\x7B([a-zA-Z0-9_\\.]+)\\x7D\\x7D'));
                        token = match ? match[1] : '';
                    }
                    if (!token) return;
                    this.editableActivoEl = el;
                    this.editableActivoBloqueId = bloque.id;
                    this.seleccionarBloque(bloque.id);
                    el.focus();
                    this.insertarToken(token);
                },

                insertarToken(token) {
                    let el = this.editableActivoEl;
                    let bloque = this.bloques.find((b) => b.id === this.editableActivoBloqueId);

                    if (!el || !bloque || !this.esBloqueTextoRico(bloque)) {
                        bloque = this.bloques.find((b) => b.tipo === 'parrafo_intro')
                            || this.bloques.find((b) => this.esBloqueTextoRico(b));
                        if (!bloque) return;
                        el = document.querySelector(`[data-bloque-id="${bloque.id}"]`);
                        if (!el) return;
                        this.editableActivoEl = el;
                        this.editableActivoBloqueId = bloque.id;
                        this.seleccionarBloque(bloque.id);
                    }

                    el.focus();
                    const tmp = document.createElement('div');
                    tmp.innerHTML = this.crearChipHtml(token) + '&nbsp;';
                    const frag = document.createDocumentFragment();
                    let ultimoNodo = null;
                    while (tmp.firstChild) {
                        ultimoNodo = tmp.firstChild;
                        frag.appendChild(ultimoNodo);
                    }

                    const sel = window.getSelection();
                    let range = null;
                    if (this.ultimaSeleccionRange && el.contains(this.ultimaSeleccionRange.commonAncestorContainer)) {
                        range = this.ultimaSeleccionRange.cloneRange();
                    } else if (sel && sel.rangeCount > 0 && el.contains(sel.getRangeAt(0).commonAncestorContainer)) {
                        range = sel.getRangeAt(0);
                    }

                    if (range) {
                        range.deleteContents();
                        range.insertNode(frag);
                        if (ultimoNodo) {
                            const cursor = document.createRange();
                            cursor.setStartAfter(ultimoNodo);
                            cursor.collapse(true);
                            sel.removeAllRanges();
                            sel.addRange(cursor);
                            this.ultimaSeleccionRange = cursor.cloneRange();
                        }
                    } else {
                        el.appendChild(frag);
                    }

                    this.sincronizarDesdeEditable(el, bloque);
                },

                previsualizarTextoConEjemplos() {
                    let bloque = this.bloqueActivo();
                    if (!bloque || !this.esBloqueTextoRico(bloque)) {
                        bloque = this.bloques.find((b) => b.tipo === 'parrafo_intro') || this.bloques.find((b) => this.esBloqueTextoRico(b));
                    }

                    const html = bloque ? (bloque.contenido || '') : '';
                    if (!html.trim()) {
                        return 'Haz clic en un párrafo e inserta una ficha para ver aquí cómo lucirá con datos reales.';
                    }

                    const tmp = document.createElement('div');
                    tmp.innerHTML = html
                        .replace(/<br\s*\/?>/gi, '\n')
                        .replace(/<\/(p|div|li)>/gi, '\n');

                    let texto = (tmp.textContent || tmp.innerText || '').trim();
                    this.camposBd.forEach((campo) => {
                        const token = campo.token || '';
                        const ejemplo = campo.ejemplo || campo.etiqueta || token;
                        texto = texto.split('{' + '{' + token + '}' + '}').join(ejemplo);
                    });
                    return texto;
                },

                // --- INSERTAR / ELIMINAR / TABLAS / FIRMAS ---
                insertarBloque(tipo) {
                    const id = 'blk_' + tipo + '_' + Date.now();
                    const configExtra = { id, tipo, etiqueta: this.etiquetaDefecto(tipo) };

                    if (tipo === 'parrafo') {
                        configExtra.alineacion = 'justify';
                    } else if (tipo === 'subtitulo_seccion') {
                        configExtra.tamano_px = 13;
                        configExtra.negrita = true;
                        configExtra.color = this.colorAcento || '#1f2937';
                    } else if (tipo === 'tabla_custom') {
                        configExtra.tabla = {
                            encabezado: true,
                            filas: [['Columna 1', 'Columna 2'], ['Dato 1', 'Dato 2']],
                        };
                    } else if (tipo === 'separador') {
                        configExtra.color = this.colorAcento || '#991B1B';
                        configExtra.estilo_linea = 'solid';
                        configExtra.grosor_px = 1;
                    } else if (tipo === 'espacio') {
                        configExtra.alto_mm = 12;
                    }

                    const nuevo = this.crearBloqueBase(configExtra);
                    const idxFirmas = this.bloques.findIndex((b) => b.tipo === 'firmas');
                    if (idxFirmas >= 0) {
                        this.bloques.splice(idxFirmas, 0, nuevo);
                    } else {
                        this.bloques.push(nuevo);
                    }
                    this.bloqueActivoId = nuevo.id;
                },

                eliminarBloque(id) {
                    const objetivo = this.bloques.find((b) => b.id === id);
                    if (!this.esBloqueEliminable(objetivo)) return;
                    this.bloques = this.bloques.filter((b) => b.id !== id);
                    if (this.bloqueActivoId === id) {
                        this.bloqueActivoId = this.bloques[0]?.id || 'encabezado_titulo';
                    }
                },

                tablaAgregarFila(bloque) {
                    if (!bloque?.tabla?.filas || bloque.tabla.filas.length >= 15) return;
                    const cols = bloque.tabla.filas[0]?.length || 2;
                    bloque.tabla.filas.push(Array.from({ length: cols }, () => 'Dato'));
                },

                tablaQuitarFila(bloque) {
                    if (!bloque?.tabla?.filas || bloque.tabla.filas.length <= 1) return;
                    bloque.tabla.filas.pop();
                },

                tablaAgregarColumna(bloque) {
                    if (!bloque?.tabla?.filas || (bloque.tabla.filas[0]?.length || 0) >= 6) return;
                    bloque.tabla.filas.forEach((fila, idx) => {
                        fila.push(idx === 0 && bloque.tabla.encabezado ? 'Columna' : 'Dato');
                    });
                },

                tablaQuitarColumna(bloque) {
                    if (!bloque?.tabla?.filas || (bloque.tabla.filas[0]?.length || 0) <= 1) return;
                    bloque.tabla.filas.forEach((fila) => fila.pop());
                },

                agregarFirma() {
                    if (this.firmas.length >= 3) return;
                    this.firmas.push({
                        visible: true,
                        nombre: '',
                        cargo: 'Coordinación / Dirección',
                        subtitulo: 'Firma y Sello',
                        ancho_linea_pct: 80,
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

                // --- POSICIÓN Y ARRASTRE 2D ---
                actualizarOffsetXActivo(val) {
                    const activo = this.bloqueActivo();
                    if (!activo) return;
                    const clamped = Math.max(-45, Math.min(45, Number(val || 0)));
                    activo.offset_x_mm = clamped;
                    if (activo.tipo === 'titulo') {
                        this.offsetTituloX = clamped;
                    }
                },

                centrarYRestablecerPosicion(bloque) {
                    if (!bloque) return;
                    bloque.offset_x_mm = 0;
                    if (bloque.tipo === 'titulo') {
                        this.offsetTituloX = 0;
                    }
                },

                iniciarDragHorizontalBloque(event, bloque) {
                    this.seleccionarBloque(bloque.id);
                    const startX = event.touches ? event.touches[0].clientX : event.clientX;
                    const startOffset = Number(bloque.offset_x_mm || 0);

                    const onMove = (ev) => {
                        const currX = ev.touches ? ev.touches[0].clientX : ev.clientX;
                        const deltaMm = Math.round((currX - startX) / 1.9);
                        const nuevo = Math.max(-45, Math.min(45, startOffset + deltaMm));
                        bloque.offset_x_mm = nuevo;
                        if (bloque.tipo === 'titulo') {
                            this.offsetTituloX = nuevo;
                        }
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

                iniciarDragVerticalBloque(event, bloque) {
                    this.seleccionarBloque(bloque.id);
                    const startY = event.touches ? event.touches[0].clientY : event.clientY;
                    const esEspacio = bloque.tipo === 'espacio';
                    const startValor = Number(esEspacio ? (bloque.alto_mm || 10) : (bloque.margen_arriba_mm || 0));

                    const onMove = (ev) => {
                        const currY = ev.touches ? ev.touches[0].clientY : ev.clientY;
                        const deltaMm = Math.round((currY - startY) / 1.9);
                        if (esEspacio) {
                            bloque.alto_mm = Math.max(2, Math.min(120, startValor + deltaMm));
                        } else {
                            bloque.margen_arriba_mm = Math.max(0, Math.min(120, startValor + deltaMm));
                        }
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

                moverBloquePorId(id, dir) {
                    const idx = this.bloques.findIndex((b) => b.id === id);
                    if (idx >= 0) this.moverBloque(idx, dir);
                },

                moverBloqueAlExtremo(id, extremo) {
                    const idx = this.bloques.findIndex((b) => b.id === id);
                    if (idx < 0) return;
                    const item = this.bloques.splice(idx, 1)[0];
                    if (extremo === 'inicio') {
                        this.bloques.unshift(item);
                    } else {
                        this.bloques.push(item);
                    }
                },

                // --- GUARDAR Y RESTAURAR ---
                sincronizarAntesDeEnviar() {
                    document.querySelectorAll('[data-bloque-id]').forEach((el) => {
                        const id = el.getAttribute('data-bloque-id');
                        const b = this.bloques.find((item) => item.id === id);
                        if (b) {
                            this.sincronizarDesdeEditable(el, b);
                        }
                    });

                    const bTitulo = this.bloques.find((b) => b.tipo === 'titulo');
                    if (bTitulo) {
                        bTitulo.alineacion = this.alineacionTitulo;
                        bTitulo.offset_x_mm = this.offsetTituloX;
                        bTitulo.tamano_px = this.tamanoTitulo;
                    }

                    const bIntro = this.bloques.find((b) => b.tipo === 'parrafo_intro');
                    if (bIntro) {
                        this.textoIntro = bIntro.contenido || '';
                    }

                    const bCierre = this.bloques.find((b) => b.tipo === 'parrafo_cierre');
                    if (bCierre) {
                        this.textoCierre = bCierre.contenido || '';
                    }
                },

                enviarFormulario() {
                    this.sincronizarAntesDeEnviar();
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
