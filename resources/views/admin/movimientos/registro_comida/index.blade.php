<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)] comedor-modern">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8" x-data="{ tab: 'historial' }">
            @include('components.alert')

            {{-- Encabezado con navegación rápida al siguiente paso --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Registrar Comida
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Configura el menú y las raciones servidas por turno · {{ \Carbon\Carbon::now()->format('d/m/Y') }}
                    </p>
                </div>

                <div class="flex items-center gap-2.5">
                    @canRoute('admin.maestros.recetas.index')
                        <a href="{{ route('admin.maestros.recetas.index') }}"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border text-xs sm:text-sm font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                            style="border-color: var(--border-color); color: var(--text-main);">
                            <i class="fas fa-book-open text-xs"></i>
                            <span>Recetas</span>
                        </a>
                    @endcanRoute
                    @canRoute('admin.movimientos.registro_diario.index')
                        <a href="{{ route('admin.movimientos.registro_diario.index') }}"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white font-bold text-xs sm:text-sm shadow-md active:scale-95 transition-all">
                            <i class="fas fa-qrcode text-xs"></i>
                            <span>Ir a Registro Diario</span>
                        </a>
                    @endcanRoute
                </div>
            </div>

            {{-- Componente principal de carga por turno + historial --}}
            <div class="registro-comida-panel">
                <livewire:registro-comida />
            </div>

            {{-- Sobrantes en tarjeta compacta colapsable / secundaria --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden mt-6" x-data="{ abierto: {{ $sobrantes->total() > 0 ? 'true' : 'false' }} }">
                <button type="button" @click="abierto = !abierto"
                    class="w-full px-6 py-4 flex items-center justify-between gap-4 text-left hover:bg-black/[0.015] dark:hover:bg-white/[0.02] transition-colors">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 border border-amber-200/70 dark:border-amber-900 flex items-center justify-center shrink-0">
                            <i class="fas fa-box-archive text-sm"></i>
                        </span>
                        <div>
                            <h2 class="text-sm sm:text-base font-extrabold" style="color: var(--text-main);">
                                Registros de sobrantes
                            </h2>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                Cierres de jornada y destino de raciones sobrantes
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 shrink-0">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-black border"
                            style="border-color: var(--border-color); color: var(--text-main);">
                            {{ $sobrantes->total() }} {{ $sobrantes->total() === 1 ? 'registro' : 'registros' }}
                        </span>
                        <i class="fas fa-chevron-down text-xs text-gray-400 transition-transform duration-200"
                            :class="{ 'rotate-180': abierto }"></i>
                    </div>
                </button>

                <div x-show="abierto" x-collapse class="border-t" style="border-color: var(--border-color);">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[11px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                    <th class="px-4 py-3 text-center" style="width: 64px;">#</th>
                                    <th class="px-4 py-3 text-center">Fecha</th>
                                    <th class="px-4 py-3 text-center">Sobrante</th>
                                    <th class="px-4 py-3 text-left">Motivo</th>
                                    <th class="px-4 py-3 text-left">Acción tomada</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                                @forelse ($sobrantes as $sobrante)
                                    <tr class="hover:bg-gray-50/50 dark:hover:bg-black/20 transition-colors">
                                        <td class="px-4 py-3 text-center">
                                            <span class="inline-flex items-center px-2.5 py-0.5 text-[11px] font-black rounded-lg text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-gray-800">
                                                {{ ($sobrantes->currentPage() - 1) * $sobrantes->perPage() + $loop->iteration }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-center whitespace-nowrap text-gray-500 dark:text-gray-400 tabular-nums">
                                            {{ \Carbon\Carbon::parse($sobrante->fecha_sbc)->format('d/m/Y') }}
                                        </td>
                                        <td class="px-4 py-3 text-center whitespace-nowrap">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-[11px] font-black bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-900">
                                                {{ $sobrante->cantidad_sobrante_sbc }} raciones
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-gray-600 dark:text-gray-300">
                                            {{ $sobrante->motivo_sbc ?: 'Sin motivo' }}
                                        </td>
                                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">
                                            {{ $sobrante->accion_tomada_sbc ?: 'Sin acción registrada' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-6 py-10 text-center text-xs font-bold uppercase tracking-wider text-gray-400">
                                            No hay registros de sobrantes
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($sobrantes->hasPages())
                        <div class="flex justify-center border-t p-4" style="border-color: var(--border-color);">
                            {{ $sobrantes->appends(request()->query())->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @push('css')
        <link rel="stylesheet" href="{{ asset('css/registro-comida.css') }}">
    @endpush
</x-app-layout>
