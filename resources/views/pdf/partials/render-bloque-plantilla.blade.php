@php
    $formatoGlobal = $formatoGlobal ?? \App\Services\FormatoDocumentoService::formatoGlobal();
    $plantillaDoc = $plantillaDoc ?? \App\Services\FormatoDocumentoService::obtenerPlantilla($codigoPlantilla ?? 'general_estadisticas_modulo');
    $tokensDoc = $tokensDoc ?? [];
    $usarEjemplos = $usarEjemplos ?? false;
    $bloque = $bloque ?? [];

    $tipo = (string) ($bloque['tipo'] ?? '');
    $visible = (bool) ($bloque['visible'] ?? true);
    $accentColor = $formatoGlobal->color_acento_fig ?: '#991b1b';
@endphp

@if($visible && $tipo !== '' && $tipo !== 'datos_bd')
    @php
        $defaultPx = match ($tipo) {
            'titulo' => (int) ($plantillaDoc->tamano_titulo_px_pld ?: 16),
            'subtitulo_seccion' => 13,
            'firmas' => 11,
            default => 12,
        };
        $tamanoPx = max(8, min(36, (int) ($bloque['tamano_px'] ?? $defaultPx)));

        $defaultAlign = match ($tipo) {
            'titulo' => $plantillaDoc->alineacion_titulo_pld ?: 'center',
            'parrafo_intro', 'parrafo_cierre' => 'justify',
            'firmas' => 'center',
            default => 'left',
        };
        $alineacion = in_array($bloque['alineacion'] ?? $defaultAlign, ['left', 'center', 'right', 'justify'], true)
            ? ($bloque['alineacion'] ?? $defaultAlign)
            : $defaultAlign;

        $margenArribaMm = max(0, min(120, (int) ($bloque['margen_arriba_mm'] ?? 0)));
        $margenAbajoMm = max(0, min(80, (int) ($bloque['margen_abajo_mm'] ?? 3)));
        $anchoPct = max(30, min(100, (int) ($bloque['ancho_pct'] ?? 100)));
        $offsetXMm = max(-45, min(45, (int) ($bloque['offset_x_mm'] ?? ($tipo === 'titulo' ? ($plantillaDoc->offset_titulo_x_mm_pld ?? 0) : 0))));
        $interlineado = max(1.0, min(2.5, (float) ($bloque['interlineado'] ?? 1.45)));

        $fuente = trim((string) ($bloque['fuente'] ?? ''));
        $colorDefault = $tipo === 'titulo' ? $accentColor : '#1f2937';
        $color = trim((string) ($bloque['color'] ?? '')) ?: $colorDefault;
        $fondo = trim((string) ($bloque['fondo'] ?? ''));

        $negrita = array_key_exists('negrita', $bloque)
            ? (bool) $bloque['negrita']
            : in_array($tipo, ['titulo', 'subtitulo_seccion'], true);
        $cursiva = (bool) ($bloque['cursiva'] ?? false);
        $subrayado = (bool) ($bloque['subrayado'] ?? false);

        $offsetStyle = '';
        if ($offsetXMm > 0) {
            $offsetStyle = "padding-left: {$offsetXMm}mm; box-sizing: border-box;";
        } elseif ($offsetXMm < 0) {
            $offsetStyle = 'padding-right: ' . abs($offsetXMm) . 'mm; box-sizing: border-box;';
        }

        $fontFamilyCss = $fuente !== '' ? "font-family: '{$fuente}', Helvetica, Arial, sans-serif;" : '';
        $fondoCss = $fondo !== '' ? "background-color: {$fondo};" : '';
        $weightCss = $negrita ? 'font-weight: bold;' : 'font-weight: normal;';
        $italicCss = $cursiva ? 'font-style: italic;' : '';
        $underlineCss = $subrayado ? 'text-decoration: underline;' : '';

        $estiloCaja = "text-align: {$alineacion}; margin-top: {$margenArribaMm}mm; margin-bottom: {$margenAbajoMm}mm; width: {$anchoPct}%; {$offsetStyle} {$fondoCss}";
        $estiloTipografia = "{$fontFamilyCss} font-size: {$tamanoPx}px; line-height: {$interlineado}; color: {$color}; {$weightCss} {$italicCss} {$underlineCss}";
        $estiloComun = trim("{$estiloCaja} {$estiloTipografia}");
    @endphp

    @if($tipo === 'titulo')
        <div class="pld-title-wrap" style="{{ $estiloCaja }}">
            <div class="pld-title" style="{{ $estiloTipografia }}">
                {{ $plantillaDoc->titulo_documento_pld }}
            </div>
            @if(filled($plantillaDoc->subtitulo_documento_pld))
                <div class="pld-subtitle" style="{{ $fontFamilyCss }}">
                    {{ $plantillaDoc->subtitulo_documento_pld }}
                </div>
            @endif
        </div>
    @elseif($tipo === 'parrafo_intro')
        @php
            $rawIntro = filled($bloque['contenido'] ?? null)
                ? (string) $bloque['contenido']
                : (string) ($plantillaDoc->texto_intro_pld ?? '');
            $htmlIntro = \App\Services\FormatoDocumentoService::renderizarHtmlRico($rawIntro, $tokensDoc, $plantillaDoc, $usarEjemplos);
        @endphp
        @if($htmlIntro !== '')
            <div class="pld-intro pld-rich-content" style="{{ $estiloComun }}">
                {!! $htmlIntro !!}
            </div>
        @endif
    @elseif($tipo === 'parrafo_cierre')
        @php
            $rawCierre = filled($bloque['contenido'] ?? null)
                ? (string) $bloque['contenido']
                : (string) ($plantillaDoc->texto_cierre_pld ?? '');
            $htmlCierre = \App\Services\FormatoDocumentoService::renderizarHtmlRico($rawCierre, $tokensDoc, $plantillaDoc, $usarEjemplos);
        @endphp
        @if($htmlCierre !== '')
            <div class="pld-closing pld-rich-content" style="{{ $estiloComun }}">
                {!! $htmlCierre !!}
            </div>
        @endif
    @elseif($tipo === 'parrafo')
        @php
            $htmlParrafo = \App\Services\FormatoDocumentoService::renderizarHtmlRico((string) ($bloque['contenido'] ?? ''), $tokensDoc, $plantillaDoc, $usarEjemplos);
        @endphp
        @if($htmlParrafo !== '')
            <div class="pld-custom-block pld-rich-content" style="{{ $estiloComun }}">
                {!! $htmlParrafo !!}
            </div>
        @endif
    @elseif($tipo === 'subtitulo_seccion')
        @php
            $rawSubtitulo = (string) ($bloque['contenido'] ?? $bloque['etiqueta'] ?? '');
            $htmlSubtitulo = \App\Services\FormatoDocumentoService::renderizarHtmlRico($rawSubtitulo, $tokensDoc, $plantillaDoc, $usarEjemplos);
        @endphp
        @if($htmlSubtitulo !== '')
            <div class="pld-rich-content" style="{{ $estiloComun }} border-left: 3.5px solid {{ $accentColor }}; padding: 1.5mm 3mm;">
                {!! $htmlSubtitulo !!}
            </div>
        @endif
    @elseif($tipo === 'tabla_custom')
        @php
            $tablaData = is_array($bloque['tabla'] ?? null) ? $bloque['tabla'] : [];
            $filasTabla = is_array($tablaData['filas'] ?? null) ? $tablaData['filas'] : [];
            $conEncabezado = (bool) ($tablaData['encabezado'] ?? true);
        @endphp
        @if(!empty($filasTabla))
            <div style="{{ $estiloCaja }}">
                <table style="border-collapse: collapse; width: 100%; {{ $fontFamilyCss }} font-size: {{ $tamanoPx }}px; line-height: {{ $interlineado }};">
                    @foreach($filasTabla as $rowIdx => $fila)
                        @if(is_array($fila) && !empty($fila))
                            <tr>
                                @foreach($fila as $celda)
                                    @php
                                        $celdaHtml = \App\Services\FormatoDocumentoService::renderizarHtmlRico((string) $celda, $tokensDoc, $plantillaDoc, $usarEjemplos);
                                    @endphp
                                    @if($rowIdx === 0 && $conEncabezado)
                                        <th style="border: 1px solid #d1d5db; padding: 1.8mm 2.5mm; background-color: {{ $accentColor }}; color: #ffffff; text-align: {{ $alineacion }}; font-weight: bold;">
                                            {!! $celdaHtml !!}
                                        </th>
                                    @else
                                        <td style="border: 1px solid #e5e7eb; padding: 1.6mm 2.5mm; color: {{ $color }}; text-align: {{ $alineacion }}; {{ $weightCss }} {{ $italicCss }} {{ $underlineCss }}">
                                            {!! $celdaHtml !!}
                                        </td>
                                    @endif
                                @endforeach
                            </tr>
                        @endif
                    @endforeach
                </table>
            </div>
        @endif
    @elseif($tipo === 'separador')
        @php
            $grosor = max(1, min(6, (int) ($bloque['grosor_px'] ?? 1)));
            $estiloLinea = in_array($bloque['estilo_linea'] ?? 'solid', ['solid', 'dashed', 'dotted'], true)
                ? $bloque['estilo_linea']
                : 'solid';
            $colorLinea = trim((string) ($bloque['color'] ?? '')) ?: '#d1d5db';
        @endphp
        <div style="margin-top: {{ $margenArribaMm }}mm; margin-bottom: {{ $margenAbajoMm }}mm; width: {{ $anchoPct }}%; {{ $offsetStyle }} border-top: {{ $grosor }}px {{ $estiloLinea }} {{ $colorLinea }}; height: 0;"></div>
    @elseif($tipo === 'espacio')
        @php
            $altoMm = max(2, min(120, (int) ($bloque['alto_mm'] ?? 10)));
        @endphp
        <div style="height: {{ $altoMm }}mm;"></div>
    @elseif($tipo === 'firmas')
        @php
            $firmasVisibles = $plantillaDoc->firmasVisibles();
            $firmaColor = trim((string) ($bloque['color'] ?? '')) ?: '#111827';
            $firmaNegrita = array_key_exists('negrita', $bloque) ? (bool) $bloque['negrita'] : true;
            $firmaWeight = $firmaNegrita ? 'bold' : 'normal';
        @endphp
        @if(!empty($firmasVisibles))
            @php
                $colWidth = round(100 / count($firmasVisibles), 2);
                $tableTopMargin = !empty($bloque['anclar_abajo']) ? '0' : '8mm';
            @endphp
            <div style="margin-top: {{ $margenArribaMm }}mm; margin-bottom: {{ $margenAbajoMm }}mm; width: {{ $anchoPct }}%; {{ $offsetStyle }} {{ $fontFamilyCss }}">
                <table class="pld-signatures-table" style="margin-top: {{ $tableTopMargin }};">
                    <tr>
                        @foreach($firmasVisibles as $firma)
                            @php
                                $anchoLinea = max(30, min(100, (int) ($firma['ancho_linea_pct'] ?? 80)));
                            @endphp
                            <td style="width: {{ $colWidth }}%;">
                                <div class="pld-signature-line" style="width: {{ $anchoLinea }}%; font-size: {{ $tamanoPx }}px; font-weight: {{ $firmaWeight }}; color: {{ $firmaColor }}; {{ $italicCss }} {{ $underlineCss }}">
                                    {{ $firma['nombre'] ?? '' }}
                                </div>
                                @if(filled($firma['cargo'] ?? null))
                                    <p class="pld-signature-role" style="font-size: {{ max(8, $tamanoPx - 1) }}px;">{{ $firma['cargo'] }}</p>
                                @endif
                                @if(filled($firma['subtitulo'] ?? null))
                                    <p class="pld-signature-sub" style="font-size: {{ max(7, $tamanoPx - 2) }}px;">{{ $firma['subtitulo'] }}</p>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                </table>
            </div>
        @endif
    @endif
@endif
