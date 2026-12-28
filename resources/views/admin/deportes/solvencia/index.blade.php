<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            {{-- Encabezado de la página --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 mb-5">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Solvencia
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Revisa si una persona debe algo prestado o tiene sanciones · {{ \Carbon\Carbon::now()->format('d/m/Y') }}
                    </p>
                </div>
            </div>

            @php
                $estiloCampo = 'background-color:rgba(0,0,0,0.02);border-color:var(--border-color);color:var(--text-main);';
            @endphp

            {{-- Card de Consulta --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="mb-4 rounded-2xl border p-3 shadow-sm">
                <form action="{{ route('admin.deportes.solvencia.index') }}" method="GET"
                    class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <div class="flex-1">
                        <label for="cedula" class="mb-1.5 ml-1 block text-[13px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            Cédula de la persona
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500/30 focus-within:border-red-700 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-id-card text-xs"></i>
                            </span>
                            <input id="cedula" type="text" name="cedula" value="{{ $cedula }}" required
                                class="w-full border-0 px-3 py-2.5 text-sm font-medium outline-none focus:ring-0"
                                style="{{ $estiloCampo }}"
                                placeholder="Cédula de la persona">
                        </div>
                    </div>
                    <button type="submit"
                        class="w-full sm:w-auto min-h-[42px] inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900 hover:text-white' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                        <i class="fas fa-search text-xs"></i> Consultar
                    </button>
                </form>

                @if ($noEncontrada)
                    <div class="mt-4 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm font-semibold text-rose-800 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300">
                        <i class="fas fa-user-times mt-0.5"></i>
                        <span>No existe ninguna persona registrada con esa cédula.</span>
                    </div>
                @endif
            </div>

            @if ($resultado)
                @php $persona = $resultado['persona']; @endphp
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="rounded-2xl border shadow-sm overflow-hidden">
                    <div class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 flex flex-col gap-4 px-6 py-4 md:flex-row md:items-center md:justify-between">
                        <div class="flex min-w-0 items-center gap-3">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-red-700 dark:text-red-300">
                                <i class="fas fa-user text-base"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-lg font-extrabold" style="color: var(--text-main);">
                                    {{ $persona->nombres_per }} {{ $persona->apellidos_per }}
                                </p>
                                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">C.I. {{ $persona->cedula_per }}</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            @if ($resultado['solvente'])
                                <span class="inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2 text-xs font-black uppercase tracking-wide text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                    <i class="fas fa-check-circle"></i> Solvente
                                </span>
                            @else
                                <span class="inline-flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2 text-xs font-black uppercase tracking-wide text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300">
                                    <i class="fas fa-times-circle"></i> No solvente
                                </span>
                            @endif
                            @canRoute('admin.deportes.solvencia.pdf')
                                <a href="{{ route('admin.deportes.solvencia.pdf', ['cedula' => $persona->cedula_per]) }}" target="_blank"
                                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-bold text-sm shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 active:scale-95 transition-all">
                                    <i class="fas fa-file-pdf text-red-600"></i>
                                    <span>Constancia en PDF</span>
                                </a>
                            @endcanRoute
                        </div>
                    </div>

                    <div class="p-6">
                        @if ($resultado['bloquea_titulo'])
                            <div class="mb-5 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm font-semibold text-rose-800 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300">
                                <i class="fas fa-exclamation-triangle mt-0.5"></i>
                                <span>La persona tiene una sanción activa por préstamos: NO se puede firmar la solvencia para el título hasta que la sanción se levante por devolución o reposición.</span>
                            </div>
                        @endif

                        <div class="space-y-3">
                            @foreach ($resultado['modulos'] as $modulo)
                                <section class="overflow-hidden rounded-2xl border border-gray-100 dark:border-gray-800"
                                    style="background-color: var(--input-bg);">
                                    <div class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 px-6 py-3">
                                        <h3 class="text-[13px] font-black uppercase tracking-wider" style="color: var(--text-main);">
                                            {{ $modulo['etiqueta'] }}
                                        </h3>
                                    </div>

                                    @if ($modulo['pendientes'] === [])
                                        <div class="flex items-center gap-2 px-6 py-4 text-sm font-semibold text-emerald-700 dark:text-emerald-400">
                                            <i class="fas fa-check-circle"></i>
                                            <span>Sin préstamos pendientes ni sanciones activas.</span>
                                        </div>
                                    @else
                                        <ul class="divide-y divide-gray-100 dark:divide-gray-800/60">
                                            @foreach ($modulo['pendientes'] as $pendiente)
                                                <li class="px-6 py-4">
                                                    <p class="text-sm font-bold {{ $pendiente['tipo'] === 'sancion' ? 'text-rose-600' : 'text-amber-600' }}">
                                                        <i class="fas {{ $pendiente['tipo'] === 'sancion' ? 'fa-ban' : 'fa-hand-holding' }} mr-1"></i>
                                                        {{ $pendiente['titulo'] }}
                                                    </p>
                                                    <p class="mt-1 text-sm" style="color: var(--text-main);">{{ $pendiente['detalle'] }}</p>
                                                    @if ($pendiente['fecha'])
                                                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Desde {{ $pendiente['fecha'] }}</p>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </section>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
