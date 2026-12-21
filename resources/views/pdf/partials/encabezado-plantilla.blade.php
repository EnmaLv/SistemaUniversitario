@php
    $formatoGlobal = $formatoGlobal ?? \App\Services\FormatoDocumentoService::formatoGlobal();
    $plantillaDoc = $plantillaDoc ?? \App\Services\FormatoDocumentoService::obtenerPlantilla($codigoPlantilla ?? 'general_estadisticas_modulo');
    $tokensDoc = $tokensDoc ?? [];
    $usarEjemplos = $usarEjemplos ?? false;
    $soloParte = $soloParte ?? 'ambos';
@endphp

@if($soloParte === 'titulo')
    @if($plantillaDoc->bloqueVisible('encabezado_titulo'))
        @php
            $bloqueTitulo = $plantillaDoc->obtenerBloque('encabezado_titulo') ?? [
                'id' => 'encabezado_titulo',
                'tipo' => 'titulo',
                'visible' => true,
            ];
        @endphp
        @include('pdf.partials.render-bloque-plantilla', [
            'bloque' => $bloqueTitulo,
            'plantillaDoc' => $plantillaDoc,
            'formatoGlobal' => $formatoGlobal,
            'tokensDoc' => $tokensDoc,
            'usarEjemplos' => $usarEjemplos,
        ])
    @endif
@elseif($soloParte === 'intro')
    @if($plantillaDoc->bloqueVisible('intro'))
        @php
            $bloqueIntro = $plantillaDoc->obtenerBloque('intro') ?? [
                'id' => 'intro',
                'tipo' => 'parrafo_intro',
                'visible' => true,
            ];
        @endphp
        @include('pdf.partials.render-bloque-plantilla', [
            'bloque' => $bloqueIntro,
            'plantillaDoc' => $plantillaDoc,
            'formatoGlobal' => $formatoGlobal,
            'tokensDoc' => $tokensDoc,
            'usarEjemplos' => $usarEjemplos,
        ])
    @endif
@else
    @foreach($plantillaDoc->bloquesAntesDeDatosBd() as $bloque)
        @include('pdf.partials.render-bloque-plantilla', [
            'bloque' => $bloque,
            'plantillaDoc' => $plantillaDoc,
            'formatoGlobal' => $formatoGlobal,
            'tokensDoc' => $tokensDoc,
            'usarEjemplos' => $usarEjemplos,
        ])
    @endforeach

    @php
        $bloqueDatosBd = $plantillaDoc->obtenerBloque('datos_bd') ?? [];
        $margenArribaDatosBd = max(0, (int) ($bloqueDatosBd['margen_arriba_mm'] ?? 0));
    @endphp
    @if($margenArribaDatosBd > 0)
        <div style="height: {{ $margenArribaDatosBd }}mm;"></div>
    @endif
@endif
