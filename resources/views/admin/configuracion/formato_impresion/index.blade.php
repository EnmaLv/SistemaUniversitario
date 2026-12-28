<x-app-layout>
    @php
        $urlCintillo = \App\Services\FormatoDocumentoService::urlPublicaImagen($formato->cintillo_path_fig);
        $urlLogoIzq  = \App\Services\FormatoDocumentoService::urlPublicaImagen($formato->logo_izq_path_fig);
        $urlLogoDer  = \App\Services\FormatoDocumentoService::urlPublicaImagen($formato->logo_der_path_fig);
        $urlPieImg   = \App\Services\FormatoDocumentoService::urlPublicaImagen($formato->pie_imagen_path_fig);

        $initialState = [
            'tab'             => 'encabezado',
            'modoEncabezado'  => old('modo_encabezado_fig', $formato->modo_encabezado_fig ?? 'cintillo'),
            'cintilloUrl'     => $urlCintillo,
            'logoIzqUrl'      => $urlLogoIzq,
            'logoDerUrl'      => $urlLogoDer,
            'linea1'          => old('linea1_membrete_fig', $formato->linea1_membrete_fig ?? ''),
            'linea2'          => old('linea2_membrete_fig', $formato->linea2_membrete_fig ?? ''),
            'linea3'          => old('linea3_membrete_fig', $formato->linea3_membrete_fig ?? ''),
            'altoEncabezado'  => (int) old('alto_encabezado_mm_fig', $formato->alto_encabezado_mm_fig ?? 22),
            'modoPie'         => old('modo_pie_fig', $formato->modo_pie_fig ?? 'ambos'),
            'pieImagenUrl'    => $urlPieImg,
            'pieTexto'        => old('pie_texto_fig', $formato->pie_texto_fig ?? ''),
            'paginacion'      => (bool) old('mostrar_paginacion_fig', $formato->mostrar_paginacion_fig ?? true),
            'tamanoPapel'     => old('tamano_papel_fig', $formato->tamano_papel_fig ?? 'letter'),
            'margenSuperior'  => (int) old('margen_superior_mm_fig', $formato->margen_superior_mm_fig ?? 18),
            'margenInferior'  => (int) old('margen_inferior_mm_fig', $formato->margen_inferior_mm_fig ?? 18),
            'margenIzquierdo' => (int) old('margen_izquierdo_mm_fig', $formato->margen_izquierdo_mm_fig ?? 18),
            'margenDerecho'   => (int) old('margen_derecho_mm_fig', $formato->margen_derecho_mm_fig ?? 18),
            'colorAcento'     => old('color_acento_fig', $formato->color_acento_fig ?? '#991B1B'),
            'fuente'          => old('fuente_fig', $formato->fuente_fig ?? 'Helvetica'),
        ];
    @endphp

    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]" x-data="formatoGlobalEditor(@js($initialState))">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            @if ($errors->any())
                <div class="mb-5 p-4 rounded-2xl border border-red-300 bg-red-50 text-red-900 dark:bg-red-950/40 dark:border-red-900 dark:text-red-200">
                    <p class="text-sm font-bold mb-1">Por favor corrige los siguientes detalles antes de guardar:</p>
                    <ul class="list-disc list-inside text-xs space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Encabezado --}}
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Formato Institucional de Impresión
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Configura el cintillo oficial, pie de página, márgenes y tipografía que usarán todos los PDF y documentos Word del sistema.
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-2.5 w-full lg:w-auto">
                    <a href="{{ route('admin.configuracion.formato_impresion.preview_pdf') }}" target="_blank"
                        class="w-full sm:w-auto min-h-[42px] inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border text-xs sm:text-sm font-bold shadow-sm hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                        style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);">
                        <i class="fas fa-file-pdf text-red-700"></i>
                        <span>Ver PDF de prueba</span>
                    </a>

                    <form id="form-restaurar-global" action="{{ route('admin.configuracion.formato_impresion.restaurar') }}" method="POST" class="w-full sm:w-auto">
                        @csrf
                        <button type="button" @click="confirmarRestaurar()"
                            class="w-full sm:w-auto min-h-[42px] inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border text-xs sm:text-sm font-bold shadow-sm hover:bg-red-50 dark:hover:bg-red-950/30 transition-all"
                            style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);">
                            <i class="fas fa-rotate-left text-gray-500"></i>
                            <span>Restaurar valores originales</span>
                        </button>
                    </form>

                    <button type="button" @click="$refs.formGlobal.submit()"
                        class="w-full sm:w-auto min-h-[42px] inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs sm:text-sm font-bold shadow-md active:scale-95 transition-all">
                        <i class="fas fa-save"></i>
                        <span>Guardar formato institucional</span>
                    </button>
                </div>
            </div>

            {{-- Workspace 2 Columnas --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                {{-- Columna Izquierda: Controles --}}
                <form x-ref="formGlobal"
                    action="{{ route('admin.configuracion.formato_impresion.update') }}"
                    method="POST"
                    enctype="multipart/form-data"
                    class="lg:col-span-5 rounded-2xl border shadow-sm overflow-hidden"
                    style="background-color: var(--bg-card); border-color: var(--border-color);">
                    @csrf
                    @method('PUT')

                    {{-- Pestañas --}}
                    <div class="grid grid-cols-3 border-b" style="border-color: var(--border-color);">
                        <button type="button" @click="tab = 'encabezado'"
                            :class="tab === 'encabezado' ? 'border-b-2 border-red-800 text-red-800 dark:text-red-400 font-bold bg-red-50/60 dark:bg-red-950/20' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400 font-semibold'"
                            class="py-3.5 px-2 text-xs sm:text-sm flex items-center justify-center gap-1.5 transition-all">
                            <i class="fas fa-image text-xs"></i>
                            <span>Encabezado</span>
                        </button>
                        <button type="button" @click="tab = 'pie'"
                            :class="tab === 'pie' ? 'border-b-2 border-red-800 text-red-800 dark:text-red-400 font-bold bg-red-50/60 dark:bg-red-950/20' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400 font-semibold'"
                            class="py-3.5 px-2 text-xs sm:text-sm flex items-center justify-center gap-1.5 transition-all">
                            <i class="fas fa-shoe-prints text-xs"></i>
                            <span>Pie de página</span>
                        </button>
                        <button type="button" @click="tab = 'pagina'"
                            :class="tab === 'pagina' ? 'border-b-2 border-red-800 text-red-800 dark:text-red-400 font-bold bg-red-50/60 dark:bg-red-950/20' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400 font-semibold'"
                            class="py-3.5 px-2 text-xs sm:text-sm flex items-center justify-center gap-1.5 transition-all">
                            <i class="fas fa-ruler-combined text-xs"></i>
                            <span>Hoja y Estilo</span>
                        </button>
                    </div>

                    <div class="p-5 space-y-5">

                        {{-- TAB 1: ENCABEZADO / CINTILLO --}}
                        <div x-show="tab === 'encabezado'" class="space-y-5">
                            <div>
                                <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">
                                    Estilo del encabezado oficial
                                </label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <label class="cursor-pointer rounded-xl border p-3 flex items-start gap-2.5 transition-all"
                                        :class="modoEncabezado === 'cintillo' ? 'border-red-700 bg-red-50/60 dark:bg-red-950/25 ring-2 ring-red-700/20' : 'hover:bg-gray-50 dark:hover:bg-white/5'"
                                        style="border-color: var(--border-color);">
                                        <input type="radio" name="modo_encabezado_fig" value="cintillo" x-model="modoEncabezado"
                                            class="mt-1 text-red-800 focus:ring-red-500">
                                        <div>
                                            <span class="block text-sm font-bold" style="color: var(--text-main);">Cintillo completo</span>
                                            <span class="block text-[11px] text-gray-500 dark:text-gray-400">1 imagen panorámica de lado a lado</span>
                                        </div>
                                    </label>

                                    <label class="cursor-pointer rounded-xl border p-3 flex items-start gap-2.5 transition-all"
                                        :class="modoEncabezado === 'membrete' ? 'border-red-700 bg-red-50/60 dark:bg-red-950/25 ring-2 ring-red-700/20' : 'hover:bg-gray-50 dark:hover:bg-white/5'"
                                        style="border-color: var(--border-color);">
                                        <input type="radio" name="modo_encabezado_fig" value="membrete" x-model="modoEncabezado"
                                            class="mt-1 text-red-800 focus:ring-red-500">
                                        <div>
                                            <span class="block text-sm font-bold" style="color: var(--text-main);">Membrete con 2 logos</span>
                                            <span class="block text-[11px] text-gray-500 dark:text-gray-400">2 escudos + 3 líneas de texto</span>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            {{-- Modo Cintillo --}}
                            <div x-show="modoEncabezado === 'cintillo'" class="space-y-3 p-3.5 rounded-xl border" style="border-color: var(--border-color);">
                                <label class="block text-xs font-bold" style="color: var(--text-main);">
                                    Imagen del cintillo (PNG o JPG, máx. 3 MB)
                                </label>
                                <div class="rounded-lg border bg-white p-2 flex items-center justify-center min-h-[56px]" style="border-color: var(--border-color);">
                                    <template x-if="cintilloUrl">
                                        <img :src="cintilloUrl" alt="Cintillo actual" class="max-h-14 w-auto object-contain">
                                    </template>
                                    <template x-if="!cintilloUrl">
                                        <span class="text-xs text-gray-400">Sin imagen seleccionada</span>
                                    </template>
                                </div>
                                <input type="file" name="cintillo_file" accept="image/png,image/jpeg"
                                    @change="previsualizarImagen($event, 'cintilloUrl')"
                                    class="block w-full text-xs text-gray-600 dark:text-gray-300 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-red-800 file:text-white hover:file:bg-red-900 cursor-pointer">
                            </div>

                            {{-- Modo Membrete --}}
                            <div x-show="modoEncabezado === 'membrete'" class="space-y-4 p-3.5 rounded-xl border" style="border-color: var(--border-color);">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-bold mb-1.5" style="color: var(--text-main);">Logo izquierdo</label>
                                        <div class="rounded-lg border bg-white p-2 flex items-center justify-center h-16 mb-2" style="border-color: var(--border-color);">
                                            <img x-show="logoIzqUrl" :src="logoIzqUrl" alt="Logo izquierdo" class="max-h-12 w-auto object-contain">
                                        </div>
                                        <input type="file" name="logo_izq_file" accept="image/png,image/jpeg"
                                            @change="previsualizarImagen($event, 'logoIzqUrl')"
                                            class="block w-full text-[11px] text-gray-600 dark:text-gray-300 file:mr-2 file:py-1.5 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-red-800 file:text-white hover:file:bg-red-900 cursor-pointer">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold mb-1.5" style="color: var(--text-main);">Logo derecho</label>
                                        <div class="rounded-lg border bg-white p-2 flex items-center justify-center h-16 mb-2" style="border-color: var(--border-color);">
                                            <img x-show="logoDerUrl" :src="logoDerUrl" alt="Logo derecho" class="max-h-12 w-auto object-contain">
                                        </div>
                                        <input type="file" name="logo_der_file" accept="image/png,image/jpeg"
                                            @change="previsualizarImagen($event, 'logoDerUrl')"
                                            class="block w-full text-[11px] text-gray-600 dark:text-gray-300 file:mr-2 file:py-1.5 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-red-800 file:text-white hover:file:bg-red-900 cursor-pointer">
                                    </div>
                                </div>

                                <div class="space-y-2.5">
                                    <div>
                                        <label class="block text-xs font-bold mb-1" style="color: var(--text-main);">Línea 1 del membrete</label>
                                        <input type="text" name="linea1_membrete_fig" x-model="linea1"
                                            class="w-full px-3 py-2 rounded-xl border text-xs font-medium focus:ring-2 focus:ring-red-500">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold mb-1" style="color: var(--text-main);">Línea 2 (Institución)</label>
                                        <input type="text" name="linea2_membrete_fig" x-model="linea2"
                                            class="w-full px-3 py-2 rounded-xl border text-xs font-medium focus:ring-2 focus:ring-red-500">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold mb-1" style="color: var(--text-main);">Línea 3 (Dependencia)</label>
                                        <input type="text" name="linea3_membrete_fig" x-model="linea3"
                                            class="w-full px-3 py-2 rounded-xl border text-xs font-medium focus:ring-2 focus:ring-red-500">
                                    </div>
                                </div>
                            </div>

                            {{-- Altura del encabezado --}}
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="text-xs font-bold" style="color: var(--text-main);">
                                        Altura del encabezado
                                    </label>
                                    <span class="px-2 py-0.5 rounded-md bg-red-50 dark:bg-red-950/40 text-red-800 dark:text-red-300 text-xs font-bold"
                                        x-text="altoEncabezado + ' mm'"></span>
                                </div>
                                <input type="range" name="alto_encabezado_mm_fig" min="12" max="35" step="1"
                                    x-model.number="altoEncabezado"
                                    class="w-full accent-red-800 cursor-pointer">
                                <div class="flex justify-between text-[10px] text-gray-400 mt-0.5">
                                    <span>12 mm (Compacto)</span>
                                    <span>35 mm (Amplio)</span>
                                </div>
                            </div>
                        </div>

                        {{-- TAB 2: PIE DE PÁGINA --}}
                        <div x-show="tab === 'pie'" class="space-y-5">
                            <div>
                                <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">
                                    Contenido del pie de página
                                </label>
                                <div class="grid grid-cols-3 gap-2">
                                    <label class="cursor-pointer rounded-xl border p-2.5 text-center transition-all"
                                        :class="modoPie === 'texto' ? 'border-red-700 bg-red-50/60 dark:bg-red-950/25 font-bold text-red-800 dark:text-red-300' : ''"
                                        style="border-color: var(--border-color);">
                                        <input type="radio" name="modo_pie_fig" value="texto" x-model="modoPie" class="sr-only">
                                        <i class="fas fa-align-center block text-sm mb-1"></i>
                                        <span class="text-xs">Solo texto</span>
                                    </label>
                                    <label class="cursor-pointer rounded-xl border p-2.5 text-center transition-all"
                                        :class="modoPie === 'imagen' ? 'border-red-700 bg-red-50/60 dark:bg-red-950/25 font-bold text-red-800 dark:text-red-300' : ''"
                                        style="border-color: var(--border-color);">
                                        <input type="radio" name="modo_pie_fig" value="imagen" x-model="modoPie" class="sr-only">
                                        <i class="fas fa-image block text-sm mb-1"></i>
                                        <span class="text-xs">Imagen</span>
                                    </label>
                                    <label class="cursor-pointer rounded-xl border p-2.5 text-center transition-all"
                                        :class="modoPie === 'ambos' ? 'border-red-700 bg-red-50/60 dark:bg-red-950/25 font-bold text-red-800 dark:text-red-300' : ''"
                                        style="border-color: var(--border-color);">
                                        <input type="radio" name="modo_pie_fig" value="ambos" x-model="modoPie" class="sr-only">
                                        <i class="fas fa-layer-group block text-sm mb-1"></i>
                                        <span class="text-xs">Imagen + texto</span>
                                    </label>
                                </div>
                            </div>

                            <div x-show="modoPie === 'imagen' || modoPie === 'ambos'" class="space-y-2.5 p-3.5 rounded-xl border" style="border-color: var(--border-color);">
                                <label class="block text-xs font-bold" style="color: var(--text-main);">
                                    Imagen institucional del pie de página (PNG o JPG)
                                </label>
                                <div class="rounded-lg border bg-white p-2 flex items-center justify-center min-h-[48px]" style="border-color: var(--border-color);">
                                    <template x-if="pieImagenUrl">
                                        <img :src="pieImagenUrl" alt="Pie de página" class="max-h-12 w-auto object-contain">
                                    </template>
                                    <template x-if="!pieImagenUrl">
                                        <span class="text-xs text-gray-400">Sin imagen seleccionada</span>
                                    </template>
                                </div>
                                <input type="file" name="pie_imagen_file" accept="image/png,image/jpeg"
                                    @change="previsualizarImagen($event, 'pieImagenUrl')"
                                    class="block w-full text-xs text-gray-600 dark:text-gray-300 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-red-800 file:text-white hover:file:bg-red-900 cursor-pointer">
                            </div>

                            <div x-show="modoPie === 'texto' || modoPie === 'ambos'">
                                <label class="block text-xs font-bold mb-1.5" style="color: var(--text-main);">
                                    Texto del pie de página
                                </label>
                                <textarea name="pie_texto_fig" rows="2" x-model="pieTexto"
                                    placeholder="Ej. Dirección de Bienestar Estudiantil · Acarigua, Edo. Portuguesa"
                                    class="w-full px-3 py-2 rounded-xl border text-xs font-medium focus:ring-2 focus:ring-red-500"></textarea>
                            </div>

                            <label class="flex items-center justify-between gap-3 p-3.5 rounded-xl border cursor-pointer" style="border-color: var(--border-color);">
                                <div>
                                    <span class="block text-xs font-bold" style="color: var(--text-main);">
                                        Mostrar numeración de páginas
                                    </span>
                                    <span class="block text-[11px] text-gray-500 dark:text-gray-400">
                                        Imprime "Página 1 de N" al pie de cada hoja
                                    </span>
                                </div>
                                <input type="hidden" name="mostrar_paginacion_fig" value="0">
                                <input type="checkbox" name="mostrar_paginacion_fig" value="1" x-model="paginacion"
                                    class="h-5 w-5 rounded border-gray-300 text-red-800 focus:ring-red-500">
                            </label>
                        </div>

                        {{-- TAB 3: PÁGINA, MÁRGENES Y ESTILO --}}
                        <div x-show="tab === 'pagina'" class="space-y-5">
                            <div>
                                <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">
                                    Tamaño de papel
                                </label>
                                <div class="grid grid-cols-2 gap-3">
                                    <label class="cursor-pointer rounded-xl border p-3 flex items-center gap-2.5 transition-all"
                                        :class="tamanoPapel === 'letter' ? 'border-red-700 bg-red-50/60 dark:bg-red-950/25 ring-2 ring-red-700/20' : ''"
                                        style="border-color: var(--border-color);">
                                        <input type="radio" name="tamano_papel_fig" value="letter" x-model="tamanoPapel" class="text-red-800 focus:ring-red-500">
                                        <div>
                                            <span class="block text-sm font-bold" style="color: var(--text-main);">Carta (Letter)</span>
                                            <span class="block text-[10px] text-gray-500">216 × 279 mm</span>
                                        </div>
                                    </label>
                                    <label class="cursor-pointer rounded-xl border p-3 flex items-center gap-2.5 transition-all"
                                        :class="tamanoPapel === 'a4' ? 'border-red-700 bg-red-50/60 dark:bg-red-950/25 ring-2 ring-red-700/20' : ''"
                                        style="border-color: var(--border-color);">
                                        <input type="radio" name="tamano_papel_fig" value="a4" x-model="tamanoPapel" class="text-red-800 focus:ring-red-500">
                                        <div>
                                            <span class="block text-sm font-bold" style="color: var(--text-main);">A4</span>
                                            <span class="block text-[10px] text-gray-500">210 × 297 mm</span>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            {{-- 4 Sliders de Márgenes --}}
                            <div class="space-y-3 p-3.5 rounded-xl border" style="border-color: var(--border-color);">
                                <span class="block text-xs font-extrabold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                    Márgenes de la hoja (milímetros)
                                </span>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <div class="flex justify-between text-xs font-bold mb-1" style="color: var(--text-main);">
                                            <span>Superior</span>
                                            <span class="text-red-700 dark:text-red-400" x-text="margenSuperior + ' mm'"></span>
                                        </div>
                                        <input type="range" name="margen_superior_mm_fig" min="8" max="45" x-model.number="margenSuperior"
                                            class="w-full accent-red-800 cursor-pointer">
                                    </div>
                                    <div>
                                        <div class="flex justify-between text-xs font-bold mb-1" style="color: var(--text-main);">
                                            <span>Inferior</span>
                                            <span class="text-red-700 dark:text-red-400" x-text="margenInferior + ' mm'"></span>
                                        </div>
                                        <input type="range" name="margen_inferior_mm_fig" min="8" max="45" x-model.number="margenInferior"
                                            class="w-full accent-red-800 cursor-pointer">
                                    </div>
                                    <div>
                                        <div class="flex justify-between text-xs font-bold mb-1" style="color: var(--text-main);">
                                            <span>Izquierdo</span>
                                            <span class="text-red-700 dark:text-red-400" x-text="margenIzquierdo + ' mm'"></span>
                                        </div>
                                        <input type="range" name="margen_izquierdo_mm_fig" min="8" max="35" x-model.number="margenIzquierdo"
                                            class="w-full accent-red-800 cursor-pointer">
                                    </div>
                                    <div>
                                        <div class="flex justify-between text-xs font-bold mb-1" style="color: var(--text-main);">
                                            <span>Derecho</span>
                                            <span class="text-red-700 dark:text-red-400" x-text="margenDerecho + ' mm'"></span>
                                        </div>
                                        <input type="range" name="margen_derecho_mm_fig" min="8" max="35" x-model.number="margenDerecho"
                                            class="w-full accent-red-800 cursor-pointer">
                                    </div>
                                </div>
                            </div>

                            {{-- Fuente y Color Institucional --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold mb-1.5" style="color: var(--text-main);">
                                        Fuente tipográfica
                                    </label>
                                    <select name="fuente_fig" x-model="fuente"
                                        class="w-full px-3 py-2.5 rounded-xl border text-xs font-semibold focus:ring-2 focus:ring-red-500">
                                        <option value="Helvetica">Helvetica / Arial (Moderna)</option>
                                        <option value="Times New Roman">Times New Roman (Formal)</option>
                                        <option value="DejaVu Sans">DejaVu Sans (Estándar Unicode)</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold mb-1.5" style="color: var(--text-main);">
                                        Color de acento institucional
                                    </label>
                                    <div class="flex items-center gap-2">
                                        <input type="color" x-model="colorAcento"
                                            class="h-10 w-12 rounded-lg border cursor-pointer p-0.5 bg-white" style="border-color: var(--border-color);">
                                        <input type="text" name="color_acento_fig" x-model="colorAcento" maxlength="7"
                                            class="w-full px-3 py-2 rounded-xl border text-xs font-mono font-bold uppercase focus:ring-2 focus:ring-red-500">
                                    </div>
                                    <div class="flex items-center gap-1.5 mt-2">
                                        @foreach (['#991B1B', '#7F1D1D', '#B91C1C', '#374151', '#1F2937'] as $preset)
                                            <button type="button" @click="colorAcento = '{{ $preset }}'"
                                                class="w-5 h-5 rounded-full border border-white shadow-sm ring-1 ring-gray-300"
                                                style="background-color: {{ $preset }};"
                                                title="{{ $preset }}"></button>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </form>

                {{-- Columna Derecha: Hoja en Vivo --}}
                <div class="lg:col-span-7 min-w-0">
                    <div class="rounded-2xl border p-3 sm:p-6 bg-stone-200/80 dark:bg-stone-900/70 shadow-inner overflow-hidden"
                        style="border-color: var(--border-color);">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-4 text-xs text-stone-600 dark:text-stone-300">
                            <span class="inline-flex items-center gap-1.5 font-bold">
                                <i class="fas fa-eye text-red-700"></i>
                                Vista previa en vivo del formato institucional
                            </span>
                            <span class="px-2.5 py-1 rounded-full bg-white/80 dark:bg-black/30 font-semibold text-[11px]">
                                <span x-text="tamanoPapel === 'a4' ? 'A4 (210×297 mm)' : 'Carta (216×279 mm)'"></span>
                                · Fuente: <span x-text="fuente"></span>
                            </span>
                        </div>

                        {{-- Wrapper seguro para celular sin scroll horizontal de toda la página --}}
                        <div class="w-full overflow-x-auto pb-2" data-no-mobile-cards="true">
                        {{-- Hoja Blanca Realista --}}
                        <div class="no-mobile-cards mx-auto bg-white text-gray-900 shadow-2xl border border-stone-300 relative transition-all duration-200 flex flex-col justify-between"
                            :style="estiloHoja()">

                            {{-- Guía visual de márgenes --}}
                            <div class="pointer-events-none absolute inset-0 border border-dashed border-red-300/60"
                                :style="`top: ${margenSuperior * 1.9}px; bottom: ${margenInferior * 1.9}px; left: ${margenIzquierdo * 1.9}px; right: ${margenDerecho * 1.9}px;`">
                            </div>

                            {{-- Contenido dentro de márgenes --}}
                            <div class="relative z-10 flex-1 flex flex-col"
                                :style="`padding: ${margenSuperior * 1.9}px ${margenDerecho * 1.9}px 8px ${margenIzquierdo * 1.9}px;`">

                                {{-- Encabezado en Vivo --}}
                                <div class="pb-2 mb-3 border-b-2"
                                    :style="`border-color: ${colorAcento}; min-height: ${altoEncabezado * 1.9}px;`">
                                    <template x-if="modoEncabezado === 'cintillo'">
                                        <div class="w-full flex items-center justify-center overflow-hidden"
                                            :style="`height: ${altoEncabezado * 1.9}px;`">
                                            <img x-show="cintilloUrl" :src="cintilloUrl" alt="Cintillo"
                                                class="w-full h-full object-contain">
                                            <span x-show="!cintilloUrl" class="text-[11px] text-gray-400">
                                                [Cintillo institucional]
                                            </span>
                                        </div>
                                    </template>

                                    <template x-if="modoEncabezado === 'membrete'">
                                        <div class="flex items-center justify-between gap-2"
                                            :style="`min-height: ${altoEncabezado * 1.9}px;`">
                                            <div class="w-14 flex items-center justify-start">
                                                <img x-show="logoIzqUrl" :src="logoIzqUrl" alt="Logo izq" class="max-h-11 w-auto object-contain">
                                            </div>
                                            <div class="flex-1 text-center leading-tight px-1">
                                                <p class="text-[9px] font-bold uppercase text-gray-700" x-text="linea1"></p>
                                                <p class="text-[9.5px] font-extrabold uppercase" :style="`color: ${colorAcento}`" x-text="linea2"></p>
                                                <p class="text-[8.5px] font-semibold uppercase text-gray-600" x-text="linea3"></p>
                                            </div>
                                            <div class="w-14 flex items-center justify-end">
                                                <img x-show="logoDerUrl" :src="logoDerUrl" alt="Logo der" class="max-h-11 w-auto object-contain">
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                {{-- Cuerpo de Ejemplo --}}
                                <div class="flex-1 space-y-3 text-[11px] leading-relaxed text-gray-700">
                                    <div class="text-center py-1">
                                        <h2 class="text-sm font-extrabold uppercase tracking-wide" :style="`color: ${colorAcento}`">
                                            COMPROBANTE INSTITUCIONAL DE MUESTRA
                                        </h2>
                                        <p class="text-[10px] text-gray-500">N.° 2026-0048 · Sede Acarigua</p>
                                    </div>

                                    <p class="text-justify text-[10.5px]">
                                        Por medio del presente documento se hace constar el registro oficial generado desde el Sistema de Bienestar Estudiantil, aplicando de forma automática los márgenes, colores y encabezado definidos por Administración.
                                    </p>

                                    <div class="border border-gray-200 rounded overflow-hidden">
                                        <div class="grid grid-cols-3 text-white text-[9.5px] font-bold px-2.5 py-1.5"
                                            :style="`background-color: ${colorAcento};`">
                                            <span>Concepto</span>
                                            <span>Responsable</span>
                                            <span class="text-right">Fecha</span>
                                        </div>
                                        <div class="grid grid-cols-3 text-[9.5px] px-2.5 py-1.5 border-t border-gray-100 bg-gray-50/50">
                                            <span>Entrega de insumos</span>
                                            <span>Coord. Administrativa</span>
                                            <span class="text-right">18/12/2026</span>
                                        </div>
                                        <div class="grid grid-cols-3 text-[9.5px] px-2.5 py-1.5 border-t border-gray-100">
                                            <span>Verificación de inventario</span>
                                            <span>Dirección de Bienestar</span>
                                            <span class="text-right">18/12/2026</span>
                                        </div>
                                    </div>

                                    <div class="pt-6 grid grid-cols-2 gap-8 text-center">
                                        <div>
                                            <div class="border-t border-gray-400 pt-1 text-[9.5px] font-bold text-gray-800">
                                                Dirección de Bienestar
                                            </div>
                                            <div class="text-[8.5px] text-gray-500">Firma y Sello</div>
                                        </div>
                                        <div>
                                            <div class="border-t border-gray-400 pt-1 text-[9.5px] font-bold text-gray-800">
                                                Recibido Conforme
                                            </div>
                                            <div class="text-[8.5px] text-gray-500">Cédula y Firma</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Pie de página en Vivo --}}
                            <div class="relative z-10 border-t border-gray-200 pt-1.5 text-center"
                                :style="`padding: 6px ${margenDerecho * 1.9}px ${margenInferior * 1.9}px ${margenIzquierdo * 1.9}px;`">
                                <template x-if="(modoPie === 'imagen' || modoPie === 'ambos') && pieImagenUrl">
                                    <div class="mb-1 flex justify-center">
                                        <img :src="pieImagenUrl" alt="Pie" class="max-h-7 w-auto object-contain">
                                    </div>
                                </template>
                                <div class="flex items-center justify-between gap-2 text-[8.5px] text-gray-500">
                                    <span class="truncate flex-1 text-left"
                                        x-show="modoPie === 'texto' || modoPie === 'ambos'"
                                        x-text="pieTexto || 'Pie de página institucional'"></span>
                                    <span x-show="modoPie === 'imagen'" class="flex-1"></span>
                                    <span x-show="paginacion" class="font-semibold shrink-0" :style="`color: ${colorAcento}`">
                                        Página 1 de 1
                                    </span>
                                </div>
                            </div>
                        </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function formatoGlobalEditor(inicial) {
            return {
                ...inicial,
                previsualizarImagen(event, campo) {
                    const file = event.target.files?.[0];
                    if (!file) return;
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        this[campo] = e.target.result;
                    };
                    reader.readAsDataURL(file);
                },
                estiloHoja() {
                    const fontMap = {
                        'Helvetica': 'Arial, Helvetica, sans-serif',
                        'Times New Roman': '"Times New Roman", Times, serif',
                        'DejaVu Sans': '"DejaVu Sans", Arial, sans-serif',
                    };
                    const maxWidth = this.tamanoPapel === 'a4' ? '490px' : '510px';
                    const minHeight = this.tamanoPapel === 'a4' ? '690px' : '660px';
                    return `width: 100%; max-width: ${maxWidth}; min-height: ${minHeight}; background-color: #ffffff !important; color: #111827 !important; font-family: ${fontMap[this.fuente] || 'Arial, sans-serif'};`;
                },
                confirmarRestaurar() {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: '¿Restaurar formato institucional?',
                            text: 'Se restablecerán el cintillo, pie de página y márgenes originales del sistema.',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#991b1b',
                            cancelButtonColor: '#6b7280',
                            confirmButtonText: 'Sí, restaurar',
                            cancelButtonText: 'Cancelar'
                        }).then((res) => {
                            if (res.isConfirmed) {
                                document.getElementById('form-restaurar-global').submit();
                            }
                        });
                    } else if (confirm('¿Restaurar los valores originales?')) {
                        document.getElementById('form-restaurar-global').submit();
                    }
                }
            };
        }
    </script>
</x-app-layout>
