<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.alert')

            {{-- Encabezado de la página --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Excepción Multisede para Psicólogos
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Autorice sedes adicionales donde cada psicólogo puede atender pacientes además de su sede base.
                    </p>
                </div>
            </div>

            {{-- Card de Buscador --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-3 flex flex-col lg:flex-row lg:items-center gap-4">
                <form action="{{ route('admin.psicologia.maestros.sedes_excepcion.index') }}" method="GET"
                    class="relative w-full">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <i class="fas fa-search text-sm"></i>
                    </div>
                    <input type="text" name="buscar" value="{{ $buscar }}"
                        placeholder="Buscar psicólogo por nombre, apellido o cédula..."
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 {{ $focusRingClass ?? 'focus:ring-indigo-500' }} transition-all">
                </form>
            </div>

            {{-- Card de la Tabla --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr
                                class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                <th class="px-6 py-4 text-center">Psicólogo</th>
                                <th class="px-6 py-4 text-center">Sede Base</th>
                                <th class="px-6 py-4 text-center">Sedes Autorizadas</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse ($psicologos as $psicologo)
                                @php
                                    $persona = $psicologo->persona;
                                    $sedeBaseId = (int) ($persona->sed_id ?? 0);
                                    $sedesAdicionalesIds = $psicologo->sedesAutorizadas->pluck('id_sed')->map(fn ($id) => (int) $id)->all();
                                @endphp

                                <x-table-row :id="$psicologo->id_use">
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <p class="font-bold text-sm" style="color: var(--text-main);">
                                            {{ trim(($persona->nombres_per ?? '') . ' ' . ($persona->apellidos_per ?? '')) ?: $psicologo->username_use }}
                                        </p>
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400">
                                            C.I. {{ $persona->cedula_per ?? $psicologo->username_use }}
                                        </p>
                                    </td>

                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-black uppercase bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
                                            <i class="fas fa-home"></i> {{ $persona?->sede?->nombre_sed ?? 'Sin sede asignada' }}
                                        </span>
                                    </td>

                                    <td class="px-6 py-4" onclick="event.stopPropagation()">
                                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                                            @foreach ($sedes as $sede)
                                                @php
                                                    $esBase = (int) $sede->id_sed === $sedeBaseId;
                                                    $estaMarcada = $esBase || in_array((int) $sede->id_sed, $sedesAdicionalesIds, true);
                                                @endphp
                                                <label
                                                    style="border-color: {{ $esBase ? '#059669' : 'var(--border-color)' }}; background-color: rgba(0,0,0,0.015);"
                                                    class="flex items-center justify-between gap-2 rounded-xl border px-3 py-2 {{ $esBase || ! $puedeEditar ? 'cursor-default' : 'cursor-pointer hover:border-indigo-500' }}">
                                                    <span class="flex items-center gap-2">
                                                        <input type="checkbox"
                                                            form="form-sede-{{ $psicologo->id_use }}"
                                                            name="sedes[]"
                                                            value="{{ $sede->id_sed }}"
                                                            {{ $estaMarcada ? 'checked' : '' }}
                                                            {{ $esBase || ! $puedeEditar ? 'disabled' : '' }}
                                                            class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 disabled:opacity-60">
                                                        <span class="text-xs font-bold" style="color: var(--text-main);">
                                                            {{ $sede->nombre_sed }}
                                                        </span>
                                                    </span>

                                                    @if ($esBase)
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-black uppercase bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
                                                            Base
                                                        </span>
                                                    @elseif (in_array((int) $sede->id_sed, $sedesAdicionalesIds, true))
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-black uppercase bg-sky-100 text-sky-800 dark:bg-sky-950/50 dark:text-sky-300">
                                                            Excepción
                                                        </span>
                                                    @endif
                                                </label>
                                            @endforeach
                                        </div>
                                    </td>

                                    @if ($puedeEditar)
                                        <x-table-actions :id="$psicologo->id_use">
                                            <form id="form-sede-{{ $psicologo->id_use }}"
                                                action="{{ route('admin.psicologia.maestros.sedes_excepcion.update', ['psicologo' => $psicologo->id_use, 'buscar' => $buscar]) }}"
                                                method="POST" class="inline">
                                                @csrf
                                                @method('PUT')
                                                <button type="submit" onclick="event.stopPropagation()"
                                                    class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-emerald-500 hover:bg-emerald-100 dark:hover:bg-emerald-950/50 transition-colors"
                                                    title="Guardar sedes">
                                                    <i class="fas fa-check text-xs"></i>
                                                </button>
                                            </form>
                                        </x-table-actions>
                                    @else
                                        <x-table-actions :id="$psicologo->id_use" />
                                    @endif
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="4"
                                        class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        No se encontraron psicólogos activos registrados
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($psicologos->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $psicologos->onEachSide(1)->appends(request()->query())->links('partials.pagination') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
