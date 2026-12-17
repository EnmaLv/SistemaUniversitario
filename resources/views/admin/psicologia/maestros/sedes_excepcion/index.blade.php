<x-app-layout>
    <div class="pt-8 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.alert')

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Excepción Multisede para Psicólogos
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium" style="color: var(--text-muted);">
                        Autorice sedes adicionales donde cada psicólogo puede atender pacientes además de su sede base.
                    </p>
                </div>
            </div>

            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-4 rounded-2xl border shadow-sm mb-6">
                <form action="{{ route('admin.psicologia.maestros.sedes_excepcion.index') }}" method="GET"
                    class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    <div class="relative flex-1">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-search text-sm"></i>
                        </div>
                        <input type="text" name="buscar" value="{{ $buscar }}"
                            placeholder="Buscar psicólogo por nombre, apellido o cédula..."
                            style="background-color: var(--input-bg, rgba(0,0,0,0.02)); border-color: var(--input-border, var(--border-color)); color: var(--text-main);"
                            class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-700 transition-all">
                    </div>

                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white font-extrabold text-sm transition-all">
                        <i class="fas fa-search text-xs"></i> Buscar
                    </button>
                </form>
            </div>

            <div class="space-y-4">
                @forelse ($psicologos as $psicologo)
                    @php
                        $persona = $psicologo->persona;
                        $sedeBaseId = (int) ($persona->sed_id ?? 0);
                        $sedesAdicionalesIds = $psicologo->sedesAutorizadas->pluck('id_sed')->map(fn ($id) => (int) $id)->all();
                    @endphp
                    <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                        class="rounded-2xl border shadow-sm p-5 sm:p-6">
                        <form action="{{ route('admin.psicologia.maestros.sedes_excepcion.update', ['psicologo' => $psicologo->id_use, 'buscar' => $buscar]) }}"
                            method="POST">
                            @csrf
                            @method('PUT')

                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 mb-4 border-b"
                                style="border-color: var(--border-color);">
                                <div class="flex items-center gap-3">
                                    <span class="w-10 h-10 rounded-xl bg-red-50 dark:bg-red-950/30 text-red-800 dark:text-red-400 flex items-center justify-center shrink-0">
                                        <i class="fas fa-user-md text-base"></i>
                                    </span>
                                    <div>
                                        <h2 class="text-base font-extrabold" style="color: var(--text-main);">
                                            {{ trim(($persona->nombres_per ?? '') . ' ' . ($persona->apellidos_per ?? '')) ?: $psicologo->username_use }}
                                        </h2>
                                        <p class="text-xs" style="color: var(--text-muted);">
                                            C.I. {{ $persona->cedula_per ?? $psicologo->username_use }} · Sede base:
                                            <strong style="color: var(--text-main);">{{ $persona?->sede?->nombre_sed ?? 'Sin sede asignada' }}</strong>
                                        </p>
                                    </div>
                                </div>

                                @if ($puedeEditar)
                                    <button type="submit"
                                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white font-extrabold text-xs shadow-sm transition-all">
                                        <i class="fas fa-save"></i> Guardar sedes
                                    </button>
                                @endif
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                @foreach ($sedes as $sede)
                                    @php
                                        $esBase = (int) $sede->id_sed === $sedeBaseId;
                                        $estaMarcada = $esBase || in_array((int) $sede->id_sed, $sedesAdicionalesIds, true);
                                    @endphp
                                    <label
                                        style="border-color: {{ $esBase ? '#059669' : 'var(--border-color)' }}; background-color: rgba(0,0,0,0.015);"
                                        class="flex items-center justify-between gap-3 rounded-xl border px-3.5 py-2.5 {{ $esBase || ! $puedeEditar ? 'cursor-default' : 'cursor-pointer hover:border-red-700' }}">
                                        <span class="flex items-center gap-2.5">
                                            <input type="checkbox"
                                                name="sedes[]"
                                                value="{{ $sede->id_sed }}"
                                                {{ $estaMarcada ? 'checked' : '' }}
                                                {{ $esBase || ! $puedeEditar ? 'disabled' : '' }}
                                                class="rounded border-gray-300 text-red-800 focus:ring-red-600 disabled:opacity-60">
                                            <span class="text-xs font-bold" style="color: var(--text-main);">
                                                {{ $sede->nombre_sed }}
                                            </span>
                                        </span>

                                        @if ($esBase)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-black uppercase bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
                                                <i class="fas fa-home"></i> Sede base
                                            </span>
                                        @elseif (in_array((int) $sede->id_sed, $sedesAdicionalesIds, true))
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-black uppercase bg-sky-100 text-sky-800 dark:bg-sky-950/50 dark:text-sky-300">
                                                <i class="fas fa-check"></i> Excepción
                                            </span>
                                        @endif
                                    </label>
                                @endforeach
                            </div>
                        </form>
                    </div>
                @empty
                    <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                        class="rounded-2xl border p-10 text-center text-xs font-bold uppercase tracking-wider" style="color: var(--text-muted);">
                        No se encontraron psicólogos activos registrados
                    </div>
                @endforelse
            </div>

            @if ($psicologos->hasPages())
                <div class="mt-6 flex justify-center">
                    {{ $psicologos->onEachSide(1)->appends(request()->query())->links('partials.pagination') }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
