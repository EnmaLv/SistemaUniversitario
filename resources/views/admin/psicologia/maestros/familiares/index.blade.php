<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]" x-data="{
        modalRechazo: false,
        rechazoUrl: '',
        rechazoNombre: '',
        observacionRechazo: '',
        abrirRechazo(url, nombre) {
            this.rechazoUrl = url;
            this.rechazoNombre = nombre;
            this.observacionRechazo = '';
            this.modalRechazo = true;
        }
    }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.alert')

            {{-- Encabezado de la página --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Autorización de Familiares (Comunidad Universitaria)
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Supervisión de vínculos familiares con estudiantes y trabajadores activos. La autorización pendiente no bloquea la atención ni el agendamiento de citas.
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-4">
                <a href="{{ route('admin.psicologia.maestros.familiares.index', ['buscar' => $buscar]) }}"
                    style="background-color: var(--bg-card); border-color: {{ $estado === '' ? '#991b1b' : 'var(--border-color)' }};"
                    class="rounded-2xl border p-4 shadow-sm transition-all hover:border-red-500">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">Todos</p>
                    <p class="mt-1 text-2xl font-black" style="color: var(--text-main);">{{ $conteos['todos'] }}</p>
                </a>

                <a href="{{ route('admin.psicologia.maestros.familiares.index', ['estado' => 'pendiente', 'buscar' => $buscar]) }}"
                    style="background-color: var(--bg-card); border-color: {{ $estado === 'pendiente' ? '#d97706' : 'var(--border-color)' }};"
                    class="rounded-2xl border p-4 shadow-sm transition-all hover:border-amber-600">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400">Pendientes</p>
                    <p class="mt-1 text-2xl font-black" style="color: var(--text-main);">{{ $conteos['pendiente'] }}</p>
                </a>

                <a href="{{ route('admin.psicologia.maestros.familiares.index', ['estado' => 'autorizado', 'buscar' => $buscar]) }}"
                    style="background-color: var(--bg-card); border-color: {{ $estado === 'autorizado' ? '#059669' : 'var(--border-color)' }};"
                    class="rounded-2xl border p-4 shadow-sm transition-all hover:border-emerald-600">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Autorizados</p>
                    <p class="mt-1 text-2xl font-black" style="color: var(--text-main);">{{ $conteos['autorizado'] }}</p>
                </a>

                <a href="{{ route('admin.psicologia.maestros.familiares.index', ['estado' => 'rechazado', 'buscar' => $buscar]) }}"
                    style="background-color: var(--bg-card); border-color: {{ $estado === 'rechazado' ? '#e11d48' : 'var(--border-color)' }};"
                    class="rounded-2xl border p-4 shadow-sm transition-all hover:border-rose-600">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-rose-600 dark:text-rose-400">Rechazados</p>
                    <p class="mt-1 text-2xl font-black" style="color: var(--text-main);">{{ $conteos['rechazado'] }}</p>
                </a>
            </div>

            {{-- Card de Buscador + Filtros --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="p-2.5 rounded-2xl border shadow-sm mb-3 flex flex-col lg:flex-row lg:items-center gap-4">
                <form action="{{ route('admin.psicologia.maestros.familiares.index') }}" method="GET"
                    class="relative w-full">
                    <input type="hidden" name="estado" value="{{ $estado }}">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <i class="fas fa-search text-sm"></i>
                    </div>
                    <input type="text" name="buscar" value="{{ $buscar }}"
                        placeholder="Buscar por cédula o nombre del familiar o titular..."
                        style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 {{ $focusRingClass ?? 'focus:ring-red-500' }} transition-all">
                </form>

                <div class="flex items-center gap-3 shrink-0">
                    <button type="button" id="filtersToggle"
                        class="w-10 h-10 flex items-center justify-center rounded-xl border border-gray-200 dark:border-gray-800/50 text-gray-600 dark:text-gray-300 hover:bg-red-50 dark:hover:bg-red-950/50 hover:text-red-600 hover:border-red-300 dark:hover:border-red-800 shadow-sm active:scale-95 transition-all"
                        title="Filtros">
                        <i class="fas fa-filter text-sm"></i>
                    </button>
                </div>
            </div>

            {{-- Filtros colapsables --}}
            <div id="filters" style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="{{ $estado ? '' : 'hidden' }} p-3 rounded-2xl border shadow-sm mb-3">
                <form action="{{ route('admin.psicologia.maestros.familiares.index') }}" method="GET"
                    class="flex flex-col sm:flex-row sm:items-end gap-4">
                    <input type="hidden" name="buscar" value="{{ $buscar }}">

                    <div class="flex-1">
                        <label class="block text-[13px] font-black uppercase tracking-wider mb-2 ml-1 text-gray-500 dark:text-gray-400">
                            Estado
                        </label>
                        <select name="estado"
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full px-3 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 {{ $focusRingClass ?? 'focus:ring-red-500' }} transition-all">
                            <option value="">Todos los estados</option>
                            @foreach (\App\Models\FamiliarComunidad::ESTADOS as $claveEstado => $labelEstado)
                                <option value="{{ $claveEstado }}" {{ $estado === $claveEstado ? 'selected' : '' }}>
                                    {{ $labelEstado }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex gap-2 mb-0.5">
                        <button type="submit"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl {{ $btnClass ?? 'bg-red-800 hover:bg-red-900' }} text-white font-extrabold text-xs shadow-md active:scale-95 transition-all">
                            <i class="fas fa-check text-[10px]"></i> Aplicar
                        </button>
                        <a href="{{ route('admin.psicologia.maestros.familiares.index') }}"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-800/80 text-gray-700 dark:text-gray-300 font-extrabold text-xs hover:bg-gray-200 dark:hover:bg-gray-700 active:scale-95 transition-all">
                            <i class="fas fa-times text-[10px]"></i> Limpiar
                        </a>
                    </div>
                </form>
            </div>

            {{-- Card de la Tabla --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                <th class="px-6 py-4 text-center">Paciente / Familiar</th>
                                <th class="px-6 py-4 text-center">Titular Universitario</th>
                                <th class="px-6 py-4 text-center">Parentesco</th>
                                <th class="px-6 py-4 text-center">Atención Especial / Padres</th>
                                <th class="px-6 py-4 text-center">Estado</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse ($familiares as $item)
                                @php
                                    $familiar = $item->familiar;
                                    $titular = $item->titular;
                                    $condicion = $familiar?->condicionAtencion;
                                    $edad = $familiar?->fecha_nacimiento_per ? \Carbon\Carbon::parse($familiar->fecha_nacimiento_per)->age : null;
                                @endphp
                                <x-table-row :id="$item->id_fco">
                                    <td class="px-6 py-4 text-center">
                                        <p class="font-bold text-sm" style="color: var(--text-main);">
                                            {{ trim(($familiar->nombres_per ?? '') . ' ' . ($familiar->apellidos_per ?? '')) ?: 'Sin datos' }}
                                        </p>
                                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                            C.I. {{ $familiar->cedula_per ?? 'N/A' }}
                                            @if ($edad !== null)
                                                · {{ $edad }} años
                                            @endif
                                            @if ($familiar?->sede)
                                                · {{ $familiar->sede->nombre_sed }}
                                            @endif
                                        </p>
                                    </td>

                                    <td class="px-6 py-4 text-center">
                                        <p class="font-bold text-sm" style="color: var(--text-main);">
                                            {{ trim(($titular->nombres_per ?? '') . ' ' . ($titular->apellidos_per ?? '')) ?: 'Sin datos' }}
                                        </p>
                                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                            C.I. {{ $titular->cedula_per ?? 'N/A' }}
                                            @if ($titular?->perfil)
                                                · {{ $titular->perfil->nombre_perfil }}
                                            @endif
                                            @if ($titular?->sede)
                                                · {{ $titular->sede->nombre_sed }}
                                            @endif
                                        </p>
                                    </td>

                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-gray-100 dark:bg-gray-800"
                                            style="color: var(--text-main);">
                                            {{ \App\Models\FamiliarComunidad::PARENTESCOS[$item->parentesco_fco] ?? ucfirst($item->parentesco_fco) }}
                                        </span>
                                    </td>

                                    <td class="px-6 py-4 text-center">
                                        <div class="space-y-1">
                                            @if ($condicion && $condicion->tiene_condicion_coa)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-red-50 text-red-700 dark:bg-red-950/40 dark:text-red-300">
                                                    <i class="fas fa-universal-access"></i>
                                                    {{ $condicion->tipo_condicion_coa ?: 'Condición especial' }}
                                                    @if ($condicion->requiere_acompanante_coa)
                                                        (Acompañante)
                                                    @endif
                                                </span>
                                            @endif

                                            @if ($familiar && $familiar->representantes->isNotEmpty())
                                                @foreach ($familiar->representantes as $rep)
                                                    <p class="text-[11px] text-gray-500 dark:text-gray-400">
                                                        <i class="fas fa-user-shield text-amber-600 mr-1"></i>
                                                        <strong>{{ \App\Models\RepresentantePersona::PARENTESCOS[$rep->parentesco_rpe] ?? ucfirst($rep->parentesco_rpe) }}:</strong>
                                                        {{ $rep->nombres_rpe }} {{ $rep->apellidos_rpe }} ({{ $rep->telefono_rpe }})
                                                    </p>
                                                @endforeach
                                            @elseif (! ($condicion && $condicion->tiene_condicion_coa))
                                                <span class="text-[11px] text-gray-500 dark:text-gray-400">Sin observaciones especiales</span>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-6 py-4 text-center">
                                        @if ($item->estado_autorizacion_fco === 'autorizado')
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
                                                <i class="fas fa-check-circle"></i> Autorizado
                                            </span>
                                        @elseif ($item->estado_autorizacion_fco === 'rechazado')
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800 dark:bg-rose-950/50 dark:text-rose-300">
                                                <i class="fas fa-times-circle"></i> Rechazado
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300">
                                                <i class="fas fa-clock"></i> Pendiente
                                            </span>
                                        @endif

                                        @if ($item->observacion_fco)
                                            <p class="mt-1 text-[11px] max-w-[200px] mx-auto text-gray-500 dark:text-gray-400" title="{{ $item->observacion_fco }}">
                                                {{ \Illuminate\Support\Str::limit($item->observacion_fco, 60) }}
                                            </p>
                                        @endif
                                    </td>

                                    @if ($puedeAutorizar)
                                        <x-table-actions :id="$item->id_fco">
                                            @if ($item->estado_autorizacion_fco !== 'autorizado')
                                                <form action="{{ route('admin.psicologia.maestros.familiares.autorizar', ['id' => $item->id_fco, 'estado' => $estado, 'buscar' => $buscar]) }}"
                                                    method="POST" class="inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" onclick="event.stopPropagation()"
                                                        class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-emerald-500 hover:bg-emerald-100 dark:hover:bg-emerald-950/50 transition-colors"
                                                        title="Autorizar">
                                                        <i class="fas fa-check text-xs"></i>
                                                    </button>
                                                </form>
                                            @endif

                                            @if ($item->estado_autorizacion_fco !== 'rechazado')
                                                <button type="button"
                                                    onclick="event.stopPropagation()"
                                                    @click="abrirRechazo('{{ route('admin.psicologia.maestros.familiares.rechazar', ['id' => $item->id_fco, 'estado' => $estado, 'buscar' => $buscar]) }}', '{{ addslashes(trim(($familiar->nombres_per ?? '') . ' ' . ($familiar->apellidos_per ?? ''))) }}')"
                                                    class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-rose-500 hover:bg-rose-100 dark:hover:bg-rose-950/50 transition-colors"
                                                    title="Rechazar">
                                                    <i class="fas fa-times text-xs"></i>
                                                </button>
                                            @endif
                                        </x-table-actions>
                                    @else
                                        <x-table-actions :id="$item->id_fco" />
                                    @endif
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        No hay vínculos familiares registrados con los filtros aplicados
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($familiares->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $familiares->onEachSide(1)->appends(request()->query())->links('partials.pagination') }}
                    </div>
                @endif
            </div>
        </div>

        <div x-show="modalRechazo" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3 sm:p-4">
            <div @click.away="modalRechazo = false"
                style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="w-full max-w-md max-h-[90dvh] overflow-y-auto rounded-2xl border p-5 sm:p-6 shadow-xl">
                <div class="flex items-center justify-between mb-4 pb-3 border-b" style="border-color: var(--border-color);">
                    <h3 class="text-sm font-black uppercase tracking-wider" style="color: var(--text-main);">
                        <i class="fas fa-times-circle text-rose-600 mr-1.5"></i> Rechazar vínculo familiar
                    </h3>
                    <button type="button" @click="modalRechazo = false" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form :action="rechazoUrl" method="POST">
                    @csrf
                    @method('PATCH')
                    <p class="text-xs mb-3 text-gray-500 dark:text-gray-400">
                        Familiar: <strong x-text="rechazoNombre" style="color: var(--text-main);"></strong>
                    </p>
                    <label for="observacion_fco" class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                        Motivo del rechazo *
                    </label>
                    <textarea name="observacion_fco" id="observacion_fco" rows="3" required minlength="3"
                        x-model="observacionRechazo"
                        placeholder="Explique brevemente por qué se rechaza el vínculo..."
                        style="background-color: var(--input-bg, rgba(0,0,0,0.02)); border-color: var(--input-border, var(--border-color)); color: var(--text-main);"
                        class="w-full px-3 py-2.5 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 {{ $focusRingClass ?? 'focus:ring-red-500' }}"></textarea>

                    <div class="mt-5 flex flex-col-reverse sm:flex-row sm:items-center justify-end gap-2 sm:gap-3">
                        <button type="button" @click="modalRechazo = false"
                            style="border-color: var(--border-color); color: var(--text-main);"
                            class="min-h-[42px] px-4 py-2 rounded-xl border text-xs font-bold">
                            Cancelar
                        </button>
                        <button type="submit"
                            class="min-h-[42px] px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold">
                            Confirmar rechazo
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('filtersToggle')?.addEventListener('click', function() {
            document.getElementById('filters')?.classList.toggle('hidden');
        });
    </script>
</x-app-layout>
