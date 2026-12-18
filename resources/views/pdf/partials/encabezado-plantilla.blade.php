@php
    $formatoGlobal = $formatoGlobal ?? \App\Services\FormatoDocumentoService::formatoGlobal();
    $plantillaDoc = $plantillaDoc ?? \App\Services\FormatoDocumentoService::obtenerPlantilla($codigoPlantilla ?? 'general_estadisticas_modulo');
    $tokensDoc = $tokensDoc ?? [];
    $usarEjemplos = $usarEjemplos ?? false;
    $soloParte = $soloParte ?? 'ambos';

    $accentColor = $formatoGlobal->color_acento_fig ?: '#991b1b';
    $alineacionTitulo = in_array($plantillaDoc->alineacion_titulo_pld, ['left', 'center', 'right'], true)
        ? $plantillaDoc->alineacion_titulo_pld
        : 'center';
    $offsetTituloMm = (int) ($plantillaDoc->offset_titulo_x_mm_pld ?? 0);
    $tamanoTituloPx = max(11, (int) ($plantillaDoc->tamano_titulo_px_pld ?: 16));

    $offsetStyleTitulo = '';
    if ($offsetTituloMm > 0) {
        $offsetStyleTitulo = "padding-left: {$offsetTituloMm}mm;";
    } elseif ($offsetTituloMm < 0) {
        $offsetStyleTitulo = 'padding-right: ' . abs($offsetTituloMm) . 'mm;';
    }
@endphp

@if(in_array($soloParte, ['ambos', 'titulo'], true) && $plantillaDoc->bloqueVisible('encabezado_titulo'))
    <div class="pld-title-wrap" style="text-align: {{ $alineacionTitulo }}; {{ $offsetStyleTitulo }}">
        <div class="pld-title" style="font-size: {{ $tamanoTituloPx }}px; color: {{ $accentColor }};">
            {{ $plantillaDoc->titulo_documento_pld }}
        </div>
        @if(filled($plantillaDoc->subtitulo_documento_pld))
            <div class="pld-subtitle">
                {{ $plantillaDoc->subtitulo_documento_pld }}
            </div>
        @endif
    </div>
@endif

@if(in_array($soloParte, ['ambos', 'intro'], true) && $plantillaDoc->bloqueVisible('intro') && filled($plantillaDoc->texto_intro_pld))
    <div class="pld-intro">
        {!! nl2br(e(\App\Services\FormatoDocumentoService::interpolarTexto($plantillaDoc->texto_intro_pld, $tokensDoc, $plantillaDoc, $usarEjemplos))) !!}
    </div>
@endif
