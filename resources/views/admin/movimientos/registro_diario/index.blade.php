<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.alert')

            {{-- Encabezado --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Registro Diario del Comedor
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Control de asistencia estudiantil y entrega de raciones · {{ \Carbon\Carbon::now()->format('d/m/Y') }}
                    </p>
                </div>

                @canRoute('admin.movimientos.registro_comida.index')
                    <div class="flex items-center gap-2.5">
                        <a href="{{ route('admin.movimientos.registro_comida.index') }}"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border text-xs sm:text-sm font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                            style="border-color: var(--border-color); color: var(--text-main);">
                            <i class="fas fa-utensils text-xs"></i>
                            <span>Configurar Comida del Turno</span>
                        </a>
                    </div>
                @endcanRoute
            </div>

            @if (!$receta_diario)
                <div class="mb-5 p-4 rounded-2xl border border-amber-200 dark:border-amber-800/60 bg-amber-50/90 dark:bg-amber-950/30 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-amber-100 dark:bg-amber-900/50 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
                            <i class="fas fa-utensils text-sm"></i>
                        </div>
                        <div>
                            <p class="text-sm font-extrabold text-amber-900 dark:text-amber-200">
                                Falta registrar la comida del turno actual
                            </p>
                            <p class="mt-0.5 text-xs text-amber-800/90 dark:text-amber-300/90">
                                Antes de escanear carnets o registrar estudiantes, define las recetas y raciones servidas para este turno.
                            </p>
                        </div>
                    </div>
                    @canRoute('admin.movimientos.registro_comida.index')
                        <a href="{{ route('admin.movimientos.registro_comida.index') }}"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white font-bold text-xs shadow-md active:scale-95 transition-all shrink-0">
                            <i class="fas fa-arrow-right text-[10px]"></i>
                            <span>Registrar comida ahora</span>
                        </a>
                    @endcanRoute
                </div>
            @endif

            <livewire:register-noti />
        </div>
    </div>

    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/register-noti.css') }}">
    @endpush
</x-app-layout>
