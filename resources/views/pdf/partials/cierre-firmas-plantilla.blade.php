@php
    $formatoGlobal = $formatoGlobal ?? \App\Services\FormatoDocumentoService::formatoGlobal();
    $plantillaDoc = $plantillaDoc ?? \App\Services\FormatoDocumentoService::obtenerPlantilla($codigoPlantilla ?? 'general_estadisticas_modulo');
    $tokensDoc = $tokensDoc ?? [];
    $usarEjemplos = $usarEjemplos ?? false;
    $soloParte = $soloParte ?? 'ambos';
    $bloqueDatosBd = $plantillaDoc->obtenerBloque('datos_bd') ?? [];
    $margenAbajoDatosBd = max(0, (int) ($bloqueDatosBd['margen_abajo_mm'] ?? 0));
@endphp

@if($soloParte === 'ambos')
    @if($margenAbajoDatosBd > 0)
        <div style="height: {{ $margenAbajoDatosBd }}mm;"></div>
    @endif

    @foreach($plantillaDoc->bloquesDespuesDeDatosBd() as $bloque)
        @include('pdf.partials.render-bloque-plantilla', [
            'bloque' => $bloque,
            'plantillaDoc' => $plantillaDoc,
            'formatoGlobal' => $formatoGlobal,
            'tokensDoc' => $tokensDoc,
            'usarEjemplos' => $usarEjemplos,
        ])
    @endforeach

    @if($plantillaDoc->firmasAncladasAbajo())
        @php
            $bloqueFirmas = $plantillaDoc->obtenerBloque('firmas') ?? [
                'id' => 'firmas',
                'tipo' => 'firmas',
                'visible' => true,
                'anclar_abajo' => true,
            ];
        @endphp
        <div class="pld-pinned-signatures">
            @include('pdf.partials.render-bloque-plantilla', [
                'bloque' => $bloqueFirmas,
                'plantillaDoc' => $plantillaDoc,
                'formatoGlobal' => $formatoGlobal,
                'tokensDoc' => $tokensDoc,
                'usarEjemplos' => $usarEjemplos,
            ])
        </div>
    @endif
@else
    @if($soloParte === 'personalizados')
        @foreach($plantillaDoc->bloquesPersonalizados() as $bloque)
            @include('pdf.partials.render-bloque-plantilla', [
                'bloque' => $bloque,
                'plantillaDoc' => $plantillaDoc,
                'formatoGlobal' => $formatoGlobal,
                'tokensDoc' => $tokensDoc,
                'usarEjemplos' => $usarEjemplos,
            ])
        @endforeach
    @endif

    @if(in_array($soloParte, ['cierre', 'cierre_firmas'], true))
        @php
            $bloqueCierre = $plantillaDoc->obtenerBloque('cierre') ?? [
                'id' => 'cierre',
                'tipo' => 'parrafo_cierre',
                'visible' => true,
                'contenido' => (string) ($plantillaDoc->texto_cierre_pld ?? ''),
            ];
        @endphp
        @include('pdf.partials.render-bloque-plantilla', [
            'bloque' => $bloqueCierre,
            'plantillaDoc' => $plantillaDoc,
            'formatoGlobal' => $formatoGlobal,
            'tokensDoc' => $tokensDoc,
            'usarEjemplos' => $usarEjemplos,
        ])
    @endif

    @if(in_array($soloParte, ['firmas', 'cierre_firmas'], true) && $plantillaDoc->bloqueVisible('firmas'))
        @php
            $bloqueFirmas = $plantillaDoc->obtenerBloque('firmas') ?? [
                'id' => 'firmas',
                'tipo' => 'firmas',
                'visible' => true,
            ];
        @endphp
        @if($plantillaDoc->firmasAncladasAbajo())
            <div class="pld-pinned-signatures">
                @include('pdf.partials.render-bloque-plantilla', [
                    'bloque' => $bloqueFirmas,
                    'plantillaDoc' => $plantillaDoc,
                    'formatoGlobal' => $formatoGlobal,
                    'tokensDoc' => $tokensDoc,
                    'usarEjemplos' => $usarEjemplos,
                ])
            </div>
        @else
            @include('pdf.partials.render-bloque-plantilla', [
                'bloque' => $bloqueFirmas,
                'plantillaDoc' => $plantillaDoc,
                'formatoGlobal' => $formatoGlobal,
                'tokensDoc' => $tokensDoc,
                'usarEjemplos' => $usarEjemplos,
            ])
        @endif
    @endif
@endif
