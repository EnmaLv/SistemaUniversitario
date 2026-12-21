@php
    $formatoGlobal = $formatoGlobal ?? \App\Services\FormatoDocumentoService::formatoGlobal();
    $plantillaDoc = $plantillaDoc ?? \App\Services\FormatoDocumentoService::obtenerPlantilla($codigoPlantilla ?? 'general_estadisticas_modulo');

    $accentColor = $formatoGlobal->color_acento_fig ?: '#991b1b';
    $fontFamily = $formatoGlobal->fuente_fig ?: 'Helvetica';

    $headerHeightMm = max(12, (int) ($formatoGlobal->alto_encabezado_mm_fig ?? 18));
    $footerHeightMm = in_array($formatoGlobal->modo_pie_fig ?? 'texto', ['imagen', 'ambos'], true) ? 18 : 12;

    $pageTopMm = max((int) ($formatoGlobal->margen_superior_mm_fig ?? 26), $headerHeightMm + 8);
    $pageBottomMm = max((int) ($formatoGlobal->margen_inferior_mm_fig ?? 22), $footerHeightMm + 6);
    $pageLeftMm = max(8, (int) ($formatoGlobal->margen_izquierdo_mm_fig ?? 18));
    $pageRightMm = max(8, (int) ($formatoGlobal->margen_derecho_mm_fig ?? 18));

    $headerTopPosMm = -($headerHeightMm + 4);
    $footerBottomPosMm = -($footerHeightMm + 2);

    $bloqueDatosBd = $plantillaDoc->obtenerBloque('datos_bd') ?? [];
    $firmasAncladasAbajo = $plantillaDoc->firmasAncladasAbajo();
    $pinnedBottomMm = 2;
    $datosFontSize = !empty($bloqueDatosBd['tamano_px'])
        ? max(8, min(36, (int) $bloqueDatosBd['tamano_px']))
        : null;
    $datosBodyFontCss = $datosFontSize ? "{$datosFontSize}px" : '10pt';
    $datosFuente = trim((string) ($bloqueDatosBd['fuente'] ?? ''));
    $bodyFontFamily = $datosFuente !== '' ? "'{$datosFuente}', '{$fontFamily}'" : "'{$fontFamily}'";
    $datosInterlineado = !empty($bloqueDatosBd['interlineado'])
        ? max(1.0, min(2.5, (float) $bloqueDatosBd['interlineado']))
        : 1.45;
    $datosColor = trim((string) ($bloqueDatosBd['color'] ?? '')) ?: '#1f2937';
@endphp
<style>
    @page {
        margin: {{ $pageTopMm }}mm {{ $pageRightMm }}mm {{ $pageBottomMm }}mm {{ $pageLeftMm }}mm;
    }

    body {
        font-family: {!! $bodyFontFamily !!}, Helvetica, Arial, sans-serif;
        font-size: {{ $datosBodyFontCss }};
        line-height: {{ $datosInterlineado }};
        color: {{ $datosColor }};
        margin: 0;
        padding: 0{{ $firmasAncladasAbajo ? ' 0 24mm 0' : '' }};
    }

    header.fig-header {
        position: fixed;
        top: {{ $headerTopPosMm }}mm;
        left: 0;
        right: 0;
        height: {{ $headerHeightMm }}mm;
        text-align: center;
    }

    footer.fig-footer {
        position: fixed;
        bottom: {{ $footerBottomPosMm }}mm;
        left: 0;
        right: 0;
        height: {{ $footerHeightMm }}mm;
        font-size: 8pt;
        color: #6b7280;
        border-top: 1px solid #d1d5db;
        padding-top: 2mm;
    }

    .fig-pagenum:before {
        content: counter(page);
    }

    .fig-accent-text {
        color: {{ $accentColor }};
    }

    .fig-accent-border {
        border-color: {{ $accentColor }};
    }

    .fig-membrete-table {
        width: 100%;
        border-collapse: collapse;
        border-bottom: 2px solid {{ $accentColor }};
        padding-bottom: 2mm;
    }

    .fig-membrete-table td {
        vertical-align: middle;
        padding: 0 2mm;
    }

    .pld-title-wrap {
        margin-top: 2mm;
        margin-bottom: 4mm;
        border-bottom: 1.5px solid {{ $accentColor }};
        padding-bottom: 2.5mm;
    }

    .pld-title {
        margin: 0;
        font-weight: bold;
        line-height: 1.25;
        color: {{ $accentColor }};
    }

    .pld-subtitle {
        margin: 1.5mm 0 0 0;
        font-size: 9.5pt;
        color: #4b5563;
    }

    .pld-intro {
        margin-bottom: 4mm;
        text-align: justify;
        font-size: 10pt;
        color: #1f2937;
    }

    .pld-custom-block {
        margin-top: 3mm;
        margin-bottom: 3mm;
        font-size: 10pt;
        color: #1f2937;
    }

    .pld-closing {
        margin-top: 4mm;
        margin-bottom: 4mm;
        text-align: justify;
        font-size: 10pt;
        color: #1f2937;
    }

    .pld-signatures-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 12mm;
        page-break-inside: avoid;
    }

    .pld-signatures-table td {
        text-align: center;
        vertical-align: top;
        padding: 0 5mm;
    }

    .pld-signature-line {
        border-top: 1px solid #374151;
        width: 82%;
        margin: 0 auto 2mm auto;
        padding-top: 1.5mm;
        font-weight: bold;
        font-size: 9pt;
        color: #111827;
    }

    .pld-signature-role {
        font-size: 8.5pt;
        color: #4b5563;
        margin: 0;
    }

    .pld-signature-sub {
        font-size: 8pt;
        font-style: italic;
        color: #6b7280;
        margin: 0.5mm 0 0 0;
    }

    .pld-pinned-signatures {
        position: fixed;
        bottom: {{ $pinnedBottomMm }}mm;
        left: 0;
        right: 0;
    }

    .pld-pinned-signatures .pld-signatures-table {
        margin-top: 0;
    }

    .pld-rich-content p {
        margin: 0 0 1.5mm 0;
    }

    .pld-rich-content p:last-child {
        margin-bottom: 0;
    }

    .pld-rich-content ul,
    .pld-rich-content ol {
        margin: 1mm 0 1.5mm 5mm;
        padding-left: 3mm;
    }
</style>
