@php
    $anterior = url()->previous();
    $actual = url()->full();
    $mismoHost = $anterior && parse_url($anterior, PHP_URL_HOST) === parse_url($actual, PHP_URL_HOST);
    $destino = ($mismoHost && $anterior !== $actual) ? $anterior : ($fallback ?? route('admin.deportes.calendarios.index'));
@endphp
<a href="{{ $destino }}"
    onclick="if (window.history.length > 1 && document.referrer && document.referrer.startsWith(window.location.origin) && document.referrer !== window.location.href) { event.preventDefault(); window.history.back(); }"
    class="inline-flex items-center gap-1.5 text-xs font-semibold transition-opacity hover:opacity-75"
    style="color:var(--text-muted);">
    <i class="fas fa-arrow-left text-[10px]"></i> Volver
</a>
