@props(['id', 'tipo' => null])

@php
    // Paleta institucional uniforme (rojo/rose) en todos los módulos
    $bgHighlight = 'rgba(220, 38, 38, 0.04)';
    $borderHighlight = '#dc2626';
    $borderHighlightDark = '#f87171';
@endphp

<tr {{ $attributes->merge([
    'class' => 'fila-tabla cursor-pointer hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition-colors',
    'style' => "--highlight-bg: {$bgHighlight}; --highlight-border: {$borderHighlight}; --highlight-border-dark: {$borderHighlightDark};",
]) }}
    onclick="toggleAccionesTabla(event, {{ $id }})">
    {{ $slot }}
</tr>

@once
    @push('styles')
        <style>
            .acciones-trigger {
                transition: opacity .15s ease, transform .15s ease;
            }

            .acciones-panel {
                display: flex;
                align-items: center;
                justify-content: center;
                gap: .5rem;
                max-width: 0;
                width: 0;
                opacity: 0;
                overflow: hidden;
                pointer-events: none;
                visibility: hidden;
                transition: max-width .25s ease, opacity .2s ease;
            }

            .fila-tabla.is-open .acciones-trigger {
                opacity: 0;
                pointer-events: none;
                position: absolute;
            }

            .fila-tabla.is-open .acciones-panel {
                max-width: 200px;
                width: auto;
                opacity: 1;
                pointer-events: auto;
                visibility: visible;
            }

            /* Resaltado dinámico según el módulo */
            .fila-tabla.is-open {
                background-color: var(--highlight-bg) !important;
            }

            /* Borde lateral izquierdo dinámico */
            .fila-tabla.is-open td:first-child {
                box-shadow: inset 4px 0 0 0 var(--highlight-border);
                transition: box-shadow 0.2s ease;
            }

            .dark .fila-tabla.is-open td:first-child {
                box-shadow: inset 4px 0 0 0 var(--highlight-border-dark);
            }

            @media (max-width: 767.98px) {
                .acciones-wrap {
                    height: auto !important;
                    width: 100% !important;
                    justify-content: flex-end !important;
                }

                .acciones-trigger {
                    display: none !important;
                }

                .acciones-panel {
                    max-width: none !important;
                    width: 100% !important;
                    opacity: 1 !important;
                    visibility: visible !important;
                    pointer-events: auto !important;
                    overflow: visible !important;
                    justify-content: flex-end !important;
                    flex-wrap: wrap !important;
                    gap: 0.5rem !important;
                }

                .acciones-panel > a,
                .acciones-panel > button,
                .acciones-panel > form > button {
                    min-width: 38px !important;
                    min-height: 38px !important;
                    width: 38px;
                    height: 38px;
                    border: 1px solid var(--border-color, #e2e8f0) !important;
                    background-color: var(--input-bg, #f8fafc) !important;
                    border-radius: 0.625rem !important;
                }

                html.dark .acciones-panel > a,
                html.dark .acciones-panel > button,
                html.dark .acciones-panel > form > button {
                    background-color: rgba(255, 255, 255, 0.04) !important;
                    border-color: rgba(255, 255, 255, 0.12) !important;
                }

                .fila-tabla.is-open td:first-child,
                .dark .fila-tabla.is-open td:first-child {
                    box-shadow: none !important;
                }
            }
        </style>
    @endpush

    @push('scripts')
        <script>
            if (typeof filaAccionesAbierta === 'undefined') {
                var filaAccionesAbierta = null;

                function toggleAccionesTabla(event, id) {
                    if (window.innerWidth < 768) {
                        return;
                    }
                    const filaClickeada = event.currentTarget;
                    const yaEstabaAbierta = filaClickeada.classList.contains('is-open');

                    if (filaAccionesAbierta && filaAccionesAbierta !== filaClickeada) {
                        filaAccionesAbierta.classList.remove('is-open');
                    }

                    if (yaEstabaAbierta) {
                        filaClickeada.classList.remove('is-open');
                        filaAccionesAbierta = null;
                    } else {
                        filaClickeada.classList.add('is-open');
                        filaAccionesAbierta = filaClickeada;
                    }
                }

                document.addEventListener('click', function(event) {
                    if (filaAccionesAbierta && !filaAccionesAbierta.contains(event.target)) {
                        filaAccionesAbierta.classList.remove('is-open');
                        filaAccionesAbierta = null;
                    }
                });
            }
        </script>
    @endpush
@endonce
