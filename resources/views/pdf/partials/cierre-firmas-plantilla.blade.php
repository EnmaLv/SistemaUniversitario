@php
    $formatoGlobal = $formatoGlobal ?? \App\Services\FormatoDocumentoService::formatoGlobal();
    $plantillaDoc = $plantillaDoc ?? \App\Services\FormatoDocumentoService::obtenerPlantilla($codigoPlantilla ?? 'general_estadisticas_modulo');
    $tokensDoc = $tokensDoc ?? [];
    $usarEjemplos = $usarEjemplos ?? false;
    $soloParte = $soloParte ?? 'ambos';
@endphp

@if(in_array($soloParte, ['ambos', 'personalizados'], true))
    @foreach($plantillaDoc->bloquesPersonalizados() as $bloque)
        @php
            $contenidoBloque = \App\Services\FormatoDocumentoService::interpolarTexto(
                (string) ($bloque['contenido'] ?? ''),
                $tokensDoc,
                $plantillaDoc,
                $usarEjemplos
            );
            $alineacionBloque = in_array($bloque['alineacion'] ?? 'left', ['left', 'center', 'right', 'justify'], true)
                ? $bloque['alineacion']
                : 'left';
            $offsetBloqueMm = (int) ($bloque['offset_x_mm'] ?? 0);
            $offsetStyleBloque = '';
            if ($offsetBloqueMm > 0) {
                $offsetStyleBloque = "padding-left: {$offsetBloqueMm}mm;";
            } elseif ($offsetBloqueMm < 0) {
                $offsetStyleBloque = 'padding-right: ' . abs($offsetBloqueMm) . 'mm;';
            }
        @endphp
        @if($contenidoBloque !== '')
            <div class="pld-custom-block" style="text-align: {{ $alineacionBloque }}; {{ $offsetStyleBloque }}">
                {!! nl2br(e($contenidoBloque)) !!}
            </div>
        @endif
    @endforeach
@endif

@if(in_array($soloParte, ['ambos', 'cierre', 'cierre_firmas'], true) && filled($plantillaDoc->texto_cierre_pld))
    <div class="pld-closing">
        {!! nl2br(e(\App\Services\FormatoDocumentoService::interpolarTexto($plantillaDoc->texto_cierre_pld, $tokensDoc, $plantillaDoc, $usarEjemplos))) !!}
    </div>
@endif

@if(in_array($soloParte, ['ambos', 'firmas', 'cierre_firmas'], true) && $plantillaDoc->bloqueVisible('firmas'))
    @php
        $firmasVisibles = $plantillaDoc->firmasVisibles();
    @endphp
    @if(!empty($firmasVisibles))
        @php
            $colWidth = round(100 / count($firmasVisibles), 2);
        @endphp
        <table class="pld-signatures-table">
            <tr>
                @foreach($firmasVisibles as $firma)
                    <td style="width: {{ $colWidth }}%;">
                        <div class="pld-signature-line">
                            {{ $firma['nombre'] ?? '' }}
                        </div>
                        @if(filled($firma['cargo'] ?? null))
                            <p class="pld-signature-role">{{ $firma['cargo'] }}</p>
                        @endif
                        @if(filled($firma['subtitulo'] ?? null))
                            <p class="pld-signature-sub">{{ $firma['subtitulo'] }}</p>
                        @endif
                    </td>
                @endforeach
            </tr>
        </table>
    @endif
@endif
