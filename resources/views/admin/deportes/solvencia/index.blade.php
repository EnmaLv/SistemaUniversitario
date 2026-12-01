<x-app-layout>

    @include('components.alert')

    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color:var(--text-main);">
                        Solvencia
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        <i class="fas fa-file-signature mr-1" style="color:var(--color-primary)"></i>
                        Revisa si una persona debe algo prestado o tiene sanciones · {{ \Carbon\Carbon::now()->format('d/m/Y') }}
                    </p>
                </div>
            </div>

            @php
                $estiloCampo = 'background-color:var(--input-bg);border-color:var(--border-color);color:var(--text-main);';
            @endphp

            <div class="mb-6 rounded-2xl border p-4 shadow-sm"
                style="background-color:var(--bg-card);border-color:var(--border-color);">
                <form action="{{ route('admin.deportes.solvencia.index') }}" method="GET"
                    class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <div class="flex-1">
                        <label for="cedula" class="mb-2 ml-1 block text-[13px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            Cédula de la persona
                        </label>
                        <div class="flex items-stretch overflow-hidden rounded-xl border focus-within:ring-2 focus-within:ring-red-500"
                            style="border-color:var(--border-color);">
                            <span class="flex items-center justify-center border-r px-3.5 text-gray-400"
                                style="border-color:var(--border-color);background-color:var(--input-bg);">
                                <i class="fas fa-id-card text-xs"></i>
                            </span>
                            <input id="cedula" type="text" name="cedula" value="{{ $cedula }}" required
                                class="w-full border-0 px-3 py-2.5 text-sm font-medium outline-none"
                                style="{{ $estiloCampo }}"
                                placeholder="Cédula de la persona">
                        </div>
                    </div>
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-700 px-5 py-2.5 text-sm font-bold text-white shadow-md transition-all hover:bg-red-800 active:scale-95">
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
                <div class="overflow-hidden rounded-2xl border shadow-sm"
                    style="background-color:var(--bg-card);border-color:var(--border-color);">
                    <div class="flex flex-col gap-4 border-b p-5 md:flex-row md:items-center md:justify-between"
                        style="border-color:var(--border-color);">
                        <div class="flex min-w-0 items-center gap-3">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border text-red-700 dark:border-red-900/40 dark:text-red-300"
                                style="border-color:var(--border-color);background-color:var(--input-bg);">
                                <i class="fas fa-user text-base"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-lg font-extrabold" style="color:var(--text-main);">
                                    {{ $persona->nombres_per }} {{ $persona->apellidos_per }}
                                </p>
                                <p class="text-xs font-medium" style="color:var(--text-muted);">C.I. {{ $persona->cedula_per }}</p>
                            </div>
                        </div>

                        <div class="flex flex-col items-start gap-2 sm:flex-row sm:items-center md:flex-col md:items-end">
                            @if ($resultado['solvente'])
                                <span class="inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-black uppercase tracking-wide text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                                    <i class="fas fa-check-circle"></i> Solvente
                                </span>
                            @else
                                <span class="inline-flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2 text-sm font-black uppercase tracking-wide text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300">
                                    <i class="fas fa-times-circle"></i> No solvente
                                </span>
                            @endif
                            @canRoute('admin.deportes.solvencia.pdf')
                                <a href="{{ route('admin.deportes.solvencia.pdf', ['cedula' => $persona->cedula_per]) }}" target="_blank"
                                    class="inline-flex items-center gap-2 rounded-xl bg-red-800 px-4 py-2 text-sm font-extrabold text-white shadow-lg transition-all hover:bg-red-900 active:scale-95">
                                    <i class="fas fa-file-pdf text-xs"></i> Constancia en PDF
                                </a>
                            @endcanRoute
                        </div>
                    </div>

                    <div class="p-5">
                        @if ($resultado['bloquea_titulo'])
                            <div class="mb-5 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm font-semibold text-rose-800 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300">
                                <i class="fas fa-exclamation-triangle mt-0.5"></i>
                                <span>La persona tiene una sanción activa por préstamos: NO se puede firmar la solvencia para el título hasta que la sanción se levante por devolución o reposición.</span>
                            </div>
                        @endif

                        <div class="space-y-3">
                            @foreach ($resultado['modulos'] as $modulo)
                                <section class="overflow-hidden rounded-xl border"
                                    style="border-color:var(--border-color);background-color:var(--input-bg);">
                                    <div class="border-b px-4 py-3" style="border-color:var(--border-color);">
                                        <h3 class="text-sm font-black uppercase tracking-wider" style="color:var(--text-main);">
                                            {{ $modulo['etiqueta'] }}
                                        </h3>
                                    </div>

                                    @if ($modulo['pendientes'] === [])
                                        <div class="flex items-center gap-2 px-4 py-4 text-sm font-semibold text-emerald-700 dark:text-emerald-400">
                                            <i class="fas fa-check-circle"></i>
                                            <span>Sin préstamos pendientes ni sanciones activas.</span>
                                        </div>
                                    @else
                                        <ul class="divide-y" style="border-color:var(--border-color);">
                                            @foreach ($modulo['pendientes'] as $pendiente)
                                                <li class="px-4 py-3">
                                                    <p class="text-sm font-bold {{ $pendiente['tipo'] === 'sancion' ? 'text-rose-600' : 'text-amber-600' }}">
                                                        <i class="fas {{ $pendiente['tipo'] === 'sancion' ? 'fa-ban' : 'fa-hand-holding' }} mr-1"></i>
                                                        {{ $pendiente['titulo'] }}
                                                    </p>
                                                    <p class="mt-1 text-sm" style="color:var(--text-main);">{{ $pendiente['detalle'] }}</p>
                                                    @if ($pendiente['fecha'])
                                                        <p class="mt-1 text-xs" style="color:var(--text-muted);">Desde {{ $pendiente['fecha'] }}</p>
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
