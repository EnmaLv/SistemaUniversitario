@php
    $formatoGlobal = $formatoGlobal ?? \App\Services\FormatoDocumentoService::formatoGlobal();
    $accentColor = $formatoGlobal->color_acento_fig ?: '#991b1b';
    $headerHeightMm = max(12, (int) ($formatoGlobal->alto_encabezado_mm_fig ?? 18));
    $modoEncabezado = $formatoGlobal->modo_encabezado_fig ?? 'cintillo';
    $modoPie = $formatoGlobal->modo_pie_fig ?? 'texto';

    $cintilloUri = \App\Services\FormatoDocumentoService::imagenDataUri($formatoGlobal->cintillo_path_fig);
    $logoIzqUri = \App\Services\FormatoDocumentoService::imagenDataUri($formatoGlobal->logo_izq_path_fig);
    $logoDerUri = \App\Services\FormatoDocumentoService::imagenDataUri($formatoGlobal->logo_der_path_fig);
    $pieImagenUri = \App\Services\FormatoDocumentoService::imagenDataUri($formatoGlobal->pie_imagen_path_fig);
@endphp

<header class="fig-header">
    @if($modoEncabezado === 'cintillo' && $cintilloUri)
        <img src="{{ $cintilloUri }}" alt="Cintillo Institucional" style="max-height: {{ $headerHeightMm }}mm; max-width: 100%; width: auto;">
    @else
        <table class="fig-membrete-table">
            <tr>
                <td style="width: 15%; text-align: left;">
                    @if($logoIzqUri)
                        <img src="{{ $logoIzqUri }}" alt="Logo Izquierdo" style="max-height: {{ max(10, $headerHeightMm - 3) }}mm; max-width: 100%; width: auto;">
                    @endif
                </td>
                <td style="width: 70%; text-align: center; line-height: 1.25;">
                    @if(filled($formatoGlobal->linea1_membrete_fig))
                        <div style="font-size: 8pt; color: #374151;">{{ $formatoGlobal->linea1_membrete_fig }}</div>
                    @endif
                    @if(filled($formatoGlobal->linea2_membrete_fig))
                        <div style="font-size: 8pt; color: #374151;">{{ $formatoGlobal->linea2_membrete_fig }}</div>
                    @endif
                    @if(filled($formatoGlobal->linea3_membrete_fig))
                        <div style="font-size: 8.5pt; font-weight: bold; color: {{ $accentColor }};">{{ $formatoGlobal->linea3_membrete_fig }}</div>
                    @endif
                </td>
                <td style="width: 15%; text-align: right;">
                    @if($logoDerUri)
                        <img src="{{ $logoDerUri }}" alt="Logo Derecho" style="max-height: {{ max(10, $headerHeightMm - 3) }}mm; max-width: 100%; width: auto;">
                    @endif
                </td>
            </tr>
        </table>
    @endif
</header>

<footer class="fig-footer">
    @if(in_array($modoPie, ['imagen', 'ambos'], true) && $pieImagenUri)
        <div style="text-align: center; margin-bottom: 1mm;">
            <img src="{{ $pieImagenUri }}" alt="Pie de página institucional" style="max-height: 9mm; max-width: 100%; width: auto;">
        </div>
    @endif
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="text-align: left; vertical-align: middle; font-size: 7.5pt; color: #6b7280;">
                @if(in_array($modoPie, ['texto', 'ambos'], true) && filled($formatoGlobal->pie_texto_fig))
                    {{ $formatoGlobal->pie_texto_fig }}
                @endif
            </td>
            <td style="text-align: right; vertical-align: middle; font-size: 7.5pt; color: #6b7280; white-space: nowrap;">
                @if($formatoGlobal->mostrar_paginacion_fig)
                    Página <span class="fig-pagenum"></span>
                @endif
            </td>
        </tr>
    </table>
</footer>
