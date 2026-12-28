@props(['paginator'])

@if ($paginator->hasPages())
    <nav aria-label="Paginación" class="flex flex-col items-center gap-2.5 mt-5 w-full">
        @if (method_exists($paginator, 'total'))
            <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 text-center">
                Mostrando <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $paginator->firstItem() ?? 0 }}</span>
                a <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $paginator->lastItem() ?? 0 }}</span>
                de <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $paginator->total() }}</span>
            </p>
        @endif

        <ul class="rd-pagination">

            {{-- Botón Anterior --}}
            @if ($paginator->onFirstPage())
                <li class="disabled"><span aria-disabled="true">&laquo;</span></li>
            @else
                <li><a type="button" wire:click="gotoPage({{ $paginator->currentPage() - 1 }})" rel="prev" aria-label="Anterior" class="cursor-pointer">&laquo;</a>
                </li>
            @endif

            {{-- Numeros --}}
            @foreach ($elements as $element)
                {{-- Separador (...) --}}
                @if (is_string($element))
                    <li class="disabled">
                        <span>{{ $element }}</span>
                    </li>
                @endif

                {{-- Links numéricos --}}
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li class="active">
                                <span aria-current="page">{{ $page }}</span>
                            </li>
                        @else
                            <li>
                                <a type="button" wire:click="gotoPage({{ $page }})" class="cursor-pointer">
                                    {{ $page }}
                                </a>
                            </li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Siguiente --}}
            @if ($paginator->hasMorePages())
                <li>
                    <a type="button" wire:click="gotoPage({{ $paginator->currentPage() + 1 }})"
                        rel="next" aria-label="Siguiente" class="cursor-pointer">&raquo;</a>
                </li>
            @else
                <li class="disabled">
                    <span aria-disabled="true">&raquo;</span>
                </li>
            @endif
        </ul>
    </nav>
@endif


<style>
    .rd-pagination {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 6px;
        list-style: none;
        padding-left: 0;
        margin: 0;
        max-width: 100%;
    }

    .rd-pagination li {
        display: inline-flex;
    }

    .rd-pagination a,
    .rd-pagination span {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 38px;
        min-height: 38px;
        padding: 6px 12px;
        font-size: 14px;
        border-radius: 10px;
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        color: var(--text-main);
        text-decoration: none;
        font-weight: 500;
        transition: all .2s ease-in-out;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
    }

    .rd-pagination a:hover {
        background: var(--color-primary);
        color: #fff !important;
        transform: translateY(-2px);
        box-shadow: 0 4px 10px var(--color-primary-alpha);
    }

    .rd-pagination .active span {
        background: var(--color-primary);
        color: white;
        border-color: var(--color-primary);
        font-weight: 600;
        cursor: default;
        box-shadow: 0 4px 10px var(--color-primary-alpha);
    }

    .rd-pagination .disabled span {
        opacity: 0.4;
        cursor: not-allowed;
        background: var(--input-bg);
        color: var(--text-muted, var(--text-main));
    }
</style>
