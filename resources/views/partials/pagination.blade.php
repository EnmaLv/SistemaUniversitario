@if ($paginator->hasPages())
    @php
        $activeBgClass = 'bg-red-800';
        $hoverTextClass = 'hover:text-red-800 dark:hover:text-red-400';
    @endphp

    <nav role="navigation" aria-label="Pagination Navigation" class="flex flex-col items-center gap-2.5 mt-4 w-full">
        @if (method_exists($paginator, 'total'))
            <p class="text-xs sm:text-sm text-slate-500 dark:text-gray-400 text-center">
                Mostrando <span class="font-semibold text-slate-700 dark:text-gray-200">{{ $paginator->firstItem() ?? 0 }}</span>
                a <span class="font-semibold text-slate-700 dark:text-gray-200">{{ $paginator->lastItem() ?? 0 }}</span>
                de <span class="font-semibold text-slate-700 dark:text-gray-200">{{ $paginator->total() }}</span>
            </p>
        @endif

        <ul class="flex flex-wrap items-center justify-center gap-1.5 sm:gap-2 px-3 sm:px-4 py-2 max-w-full bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-slate-100 dark:border-gray-700">
            {{-- Previous Page Link --}}
            @if ($paginator->onFirstPage())
                <li>
                    <span class="min-w-[38px] h-[38px] sm:min-w-[32px] sm:h-8 flex items-center justify-center text-slate-300 dark:text-gray-600 rounded-lg cursor-not-allowed" aria-disabled="true">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                    </span>
                </li>
            @else
                <li>
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Anterior" class="min-w-[38px] h-[38px] sm:min-w-[32px] sm:h-8 flex items-center justify-center text-slate-500 dark:text-gray-400 {{ $hoverTextClass }} hover:bg-slate-50 dark:hover:bg-gray-700 rounded-lg transition-all">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                    </a>
                </li>
            @endif

            {{-- Pagination Elements --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li>
                        <span class="min-w-[32px] h-[38px] sm:h-8 flex items-center justify-center text-slate-400 dark:text-gray-500 text-sm">...</span>
                    </li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li>
                                <span class="min-w-[38px] h-[38px] sm:min-w-[32px] sm:h-8 px-2 flex items-center justify-center text-white {{ $activeBgClass }} font-medium rounded-lg shadow-sm text-sm" aria-current="page">{{ $page }}</span>
                            </li>
                        @else
                            <li>
                                <a href="{{ $url }}" class="min-w-[38px] h-[38px] sm:min-w-[32px] sm:h-8 px-2 flex items-center justify-center text-slate-600 dark:text-gray-300 {{ $hoverTextClass }} hover:bg-slate-50 dark:hover:bg-gray-700 font-medium rounded-lg transition-all text-sm">{{ $page }}</a>
                            </li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next Page Link --}}
            @if ($paginator->hasMorePages())
                <li>
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Siguiente" class="min-w-[38px] h-[38px] sm:min-w-[32px] sm:h-8 flex items-center justify-center text-slate-500 dark:text-gray-400 {{ $hoverTextClass }} hover:bg-slate-50 dark:hover:bg-gray-700 rounded-lg transition-all">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    </a>
                </li>
            @else
                <li>
                    <span class="min-w-[38px] h-[38px] sm:min-w-[32px] sm:h-8 flex items-center justify-center text-slate-300 dark:text-gray-600 rounded-lg cursor-not-allowed" aria-disabled="true">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    </span>
                </li>
            @endif
        </ul>
    </nav>
@endif