<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            {{-- Encabezado de la página --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 mb-5">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Espacios deportivos
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Canchas, gimnasios e instalaciones por sede · {{ \Carbon\Carbon::now()->format('d/m/Y') }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                    @canRoute('admin.deportes.espacios.create')
                        <button type="button" onclick="abrirModalCrearEspacio()"
                            class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-2 min-h-[40px] px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                            <i class="fas fa-plus text-xs"></i>
                            <span>Registrar espacio</span>
                        </button>
                    @endcanRoute
                </div>
            </div>

            @include('admin.deportes.partials.errores')

            <div x-data="{ filtrosAbiertos: {{ $estado !== '' ? 'true' : 'false' }} }">
                {{-- Card de Buscador + Filtros --}}
                <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="p-2.5 rounded-2xl border shadow-sm mb-3 flex items-center gap-2">

                    <form action="{{ route('admin.deportes.espacios.index') }}" method="GET" class="relative flex-1 min-w-0">
                        <input type="hidden" name="estado" value="{{ $estado }}">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-search text-sm"></i>
                        </div>
                        <input type="text" name="q" value="{{ $buscar }}"
                            placeholder="Buscar por nombre o ubicación..."
                            style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color); color: var(--text-main);"
                            class="w-full min-h-[40px] pl-10 pr-4 py-2 rounded-xl border text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-700 transition-all">
                    </form>

                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" @click="filtrosAbiertos = !filtrosAbiertos"
                            class="w-10 h-10 flex items-center justify-center rounded-xl border border-gray-200 dark:border-gray-800/50 text-gray-600 dark:text-gray-300 hover:bg-red-50 dark:hover:bg-red-950/50 hover:text-red-600 hover:border-red-300 dark:hover:border-red-800 shadow-sm active:scale-95 transition-all"
                            title="Filtros">
                            <i class="fas fa-filter text-sm"></i>
                        </button>
                    </div>
                </div>

                {{-- Filtros colapsables --}}
                <div x-show="filtrosAbiertos" x-transition
                    style="background-color: var(--bg-card); border-color: var(--border-color);"
                    class="p-3 rounded-2xl border shadow-sm mb-3">
                    <form action="{{ route('admin.deportes.espacios.index') }}" method="GET"
                        class="flex flex-col sm:flex-row sm:items-end gap-3 sm:gap-4">
                        <input type="hidden" name="q" value="{{ $buscar }}">

                        <div class="flex-1 min-w-0">
                            <label class="block text-[13px] font-black uppercase tracking-wider mb-2 ml-1 text-gray-500 dark:text-gray-400">
                                Estado
                            </label>
                            <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500/30 focus-within:border-red-700 transition-all"
                                style="border-color: var(--border-color);">
                                <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                    style="border-color: var(--border-color);">
                                    <i class="fas fa-circle-half-stroke text-xs"></i>
                                </span>
                                <select name="estado"
                                    style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                    class="w-full min-h-[40px] px-3 py-2 text-sm font-medium border-none focus:ring-0 focus:outline-none transition-all">
                                    <option value="" @selected($estado === '')>Todos</option>
                                    <option value="1" @selected($estado === '1')>Activos</option>
                                    <option value="2" @selected($estado === '2')>Inactivos</option>
                                </select>
                            </div>
                        </div>

                        <div class="flex gap-2 mb-0.5 w-full sm:w-auto">
                            <button type="submit"
                                class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 min-h-[40px] px-4 py-2 rounded-xl bg-red-800 hover:bg-red-900 text-white font-extrabold text-xs shadow-md shadow-red-600/20 active:scale-95 transition-all">
                                <i class="fas fa-check text-[10px]"></i> Aplicar
                            </button>
                            <a href="{{ route('admin.deportes.espacios.index') }}"
                                class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 min-h-[40px] px-4 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-800/80 text-gray-700 dark:text-gray-300 font-extrabold text-xs hover:bg-gray-200 dark:hover:bg-gray-700 active:scale-95 transition-all">
                                <i class="fas fa-times text-[10px]"></i> Limpiar
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Card de la Tabla --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden">

                <div class="overflow-x-auto" id="printArea">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                <th class="px-6 py-4 text-center">#</th>
                                <th class="px-6 py-4 text-center">Espacio</th>
                                <th class="px-6 py-4 text-center">Ubicación</th>
                                <th class="px-6 py-4 text-center">Sede</th>
                                <th class="px-6 py-4 text-center">Horarios activos</th>
                                <th class="px-6 py-4 text-center">Estado</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse ($espacios as $espacio)
                                <x-table-row :id="$espacio->id_epd">
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-3 py-1 text-[12px] font-black rounded-lg text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-gray-800">
                                            {{ ($espacios->currentPage() - 1) * $espacios->perPage() + $loop->iteration }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <div class="font-bold" style="color: var(--text-main);">{{ $espacio->nombre_epd }}</div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400">{{ \Illuminate\Support\Str::limit($espacio->descripcion_epd, 70) ?: '-' }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">{{ $espacio->ubicacion_epd ?: '-' }}</td>
                                    <td class="px-6 py-4 text-center font-semibold" style="color: var(--text-main);">{{ $espacio->sede?->nombre_sed ?? '-' }}</td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1 rounded-lg border border-red-200 dark:border-red-900/50 bg-red-50 dark:bg-red-950/30 px-3 py-1 text-[10px] font-black text-red-800 dark:text-red-300">
                                            <i class="fas fa-calendar-alt text-[10px]"></i>
                                            {{ $espacio->horarios_activos_count }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        @include('admin.deportes.partials.estado', ['status' => $espacio->status_id])
                                    </td>
                                    <x-table-actions :id="$espacio->id_epd" baseUrl="admin/deportes/espacios" :show="false"
                                        :status="(int) $espacio->status_id === 1"
                                        :on-edit="'abrirModalEditarEspacio(' . json_encode(['nombre_epd' => $espacio->nombre_epd, 'ubicacion_epd' => $espacio->ubicacion_epd, 'sed_id' => $espacio->sed_id, 'descripcion_epd' => $espacio->descripcion_epd], JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP) . ', `' . route('admin.deportes.espacios.update', $espacio->id_epd) . '`)'" />
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="7"
                                        class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas fa-map-marked-alt text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        No hay espacios deportivos registrados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($espacios->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $espacios->appends(request()->query())->links('components.pagination') }}
                    </div>
                @endif
            </div>

        </div>
    </div>

    @php
        $sedeDefectoEspacio = old('sed_id', \App\Support\Sedes\SedeActiva::idParaCrear() ?? $sedes->first()?->id_sed);
    @endphp

    {{-- Modal Crear / Editar Espacio Deportivo --}}
    <div id="modalEspacio"
        class="fixed inset-0 z-50 {{ $errors->hasAny(['nombre_epd', 'ubicacion_epd', 'sed_id', 'descripcion_epd']) ? 'flex' : 'hidden' }} items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" onclick="cerrarModalEspacio()"></div>
        <div style="background-color: var(--bg-card); border-color: var(--border-color);"
            class="relative w-full max-w-md max-h-[90dvh] overflow-y-auto rounded-2xl border shadow-xl">
            <div class="flex items-center justify-between px-5 py-4 border-b" style="border-color: var(--border-color);">
                <h3 id="modalEspacioTitle" class="text-base font-extrabold tracking-tight" style="color: var(--text-main);">
                    Registrar espacio deportivo
                </h3>
                <button type="button" onclick="cerrarModalEspacio()"
                    class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 dark:hover:bg-white/5 transition-colors">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>

            <form id="modalEspacioForm" action="{{ route('admin.deportes.espacios.store') }}" method="POST" class="rd-prevent-double-submit">
                @csrf
                <input type="hidden" name="_method" id="modalEspacioMethod" value="POST">

                <div class="px-5 py-5 flex flex-col gap-4">
                    <div>
                        <label for="modalEspacioNombre" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Nombre <span class="text-rose-600">*</span>
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-map-marker-alt text-sm"></i>
                            </span>
                            <input type="text" id="modalEspacioNombre" name="nombre_epd" maxlength="150" required
                                placeholder="Ej: Cancha de usos múltiples" value="{{ old('nombre_epd') }}"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none">
                        </div>
                        @error('nombre_epd')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="modalEspacioUbicacion" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Ubicación <span class="normal-case font-medium text-gray-400">(opcional)</span>
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-location-dot text-sm"></i>
                            </span>
                            <input type="text" id="modalEspacioUbicacion" name="ubicacion_epd" maxlength="255"
                                placeholder="Ej: Detrás del edificio administrativo" value="{{ old('ubicacion_epd') }}"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none">
                        </div>
                        @error('ubicacion_epd')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="modalEspacioSede" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Sede
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-building text-sm"></i>
                            </span>
                            <select id="modalEspacioSede" name="sed_id"
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none"
                                @disabled($sedes->count() <= 1)>
                                @foreach ($sedes as $sede)
                                    <option value="{{ $sede->id_sed }}" @selected((int) $sedeDefectoEspacio === (int) $sede->id_sed)>
                                        {{ $sede->nombre_sed }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @if ($sedes->count() <= 1)
                            <input type="hidden" name="sed_id" value="{{ $sedes->first()?->id_sed ?? $sedeDefectoEspacio }}">
                        @endif
                        @error('sed_id')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="modalEspacioDescripcion" class="block text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1.5">
                            Descripción <span class="normal-case font-medium text-gray-400">(opcional)</span>
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span class="flex items-start justify-center px-3.5 pt-3 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-align-left text-sm"></i>
                            </span>
                            <textarea id="modalEspacioDescripcion" name="descripcion_epd" rows="2" maxlength="2000"
                                placeholder="Superficie, condiciones, capacidad..."
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none">{{ old('descripcion_epd') }}</textarea>
                        </div>
                        @error('descripcion_epd')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 px-5 py-4 border-t" style="border-color: var(--border-color);">
                    <button type="button" onclick="cerrarModalEspacio()"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border text-sm font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                        style="border-color: var(--border-color); color: var(--text-main);">
                        Cancelar
                    </button>
                    <button type="submit"
                        class="rd-submit-btn inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                        <i class="fas fa-check text-xs"></i> <span id="modalEspacioBtnText">Guardar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function abrirModalCrearEspacio() {
            const form = document.getElementById('modalEspacioForm');
            form.action = @json(route('admin.deportes.espacios.store'));
            document.getElementById('modalEspacioMethod').value = 'POST';
            document.getElementById('modalEspacioTitle').innerText = 'Registrar espacio deportivo';
            document.getElementById('modalEspacioBtnText').innerText = 'Guardar';
            document.getElementById('modalEspacioNombre').value = '';
            document.getElementById('modalEspacioUbicacion').value = '';
            document.getElementById('modalEspacioDescripcion').value = '';
            const sedeSelect = document.getElementById('modalEspacioSede');
            if (sedeSelect) sedeSelect.value = @json((string) $sedeDefectoEspacio);
            const modal = document.getElementById('modalEspacio');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            setTimeout(() => document.getElementById('modalEspacioNombre')?.focus(), 50);
        }

        function abrirModalEditarEspacio(espacio, updateUrl) {
            const form = document.getElementById('modalEspacioForm');
            form.action = updateUrl;
            document.getElementById('modalEspacioMethod').value = 'PUT';
            document.getElementById('modalEspacioTitle').innerText = 'Editar espacio deportivo';
            document.getElementById('modalEspacioBtnText').innerText = 'Actualizar';
            document.getElementById('modalEspacioNombre').value = espacio.nombre_epd || '';
            document.getElementById('modalEspacioUbicacion').value = espacio.ubicacion_epd || '';
            document.getElementById('modalEspacioDescripcion').value = espacio.descripcion_epd || '';
            const sedeSelect = document.getElementById('modalEspacioSede');
            if (sedeSelect && espacio.sed_id) sedeSelect.value = String(espacio.sed_id);
            const modal = document.getElementById('modalEspacio');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            setTimeout(() => document.getElementById('modalEspacioNombre')?.focus(), 50);
        }

        function cerrarModalEspacio() {
            const modal = document.getElementById('modalEspacio');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') cerrarModalEspacio();
        });
    </script>
</x-app-layout>
