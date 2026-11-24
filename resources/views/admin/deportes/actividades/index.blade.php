<x-app-layout>

    @include('components.alert')

    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color:var(--text-main);">
                        Disciplinas
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        <i class="fas fa-running mr-1" style="color:var(--color-primary)"></i>
                        Deportes que se practican (fútbol, voleibol...). Regístralos aquí y luego úsalos al crear actividades y torneos.
                    </p>
                </div>

                @canRoute('admin.deportes.actividades.create')
                    <a href="{{ route('admin.deportes.actividades.create') }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-800 px-5 py-2.5 text-sm font-extrabold text-white shadow-lg transition-all hover:bg-red-900 active:scale-95">
                        <i class="fas fa-plus text-xs"></i>
                        <span>Registrar disciplina</span>
                    </a>
                @endcanRoute
            </div>

            @include('admin.deportes.partials.errores')

            <div x-data="{ filtrosAbiertos: {{ $estado !== '' ? 'true' : 'false' }} }">
                <div class="mb-3 flex flex-col gap-4 rounded-2xl border p-2.5 shadow-sm lg:flex-row lg:items-center"
                    style="background-color:var(--bg-card);border-color:var(--border-color);">

                    <form action="{{ route('admin.deportes.actividades.index') }}" method="GET" class="relative w-full">
                        <input type="hidden" name="estado" value="{{ $estado }}">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400">
                            <i class="fas fa-search text-sm"></i>
                        </div>
                        <input type="text" name="q" value="{{ $buscar }}"
                            placeholder="Buscar por nombre..."
                            class="w-full rounded-xl border py-2.5 pl-10 pr-4 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500"
                            style="background-color:var(--input-bg);border-color:var(--border-color);color:var(--text-main);">
                    </form>

                    <button type="button" @click="filtrosAbiertos = !filtrosAbiertos"
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border text-gray-600 shadow-sm transition-all hover:border-red-300 hover:bg-red-50 hover:text-red-600 active:scale-95 dark:border-gray-800/50 dark:text-gray-300 dark:hover:border-red-800 dark:hover:bg-red-950/50"
                        style="border-color:var(--border-color);"
                        title="Filtros">
                        <i class="fas fa-filter text-sm"></i>
                    </button>
                </div>

                <div x-show="filtrosAbiertos" x-transition
                    class="mb-3 rounded-2xl border p-3 shadow-sm"
                    style="background-color:var(--bg-card);border-color:var(--border-color);">
                    <form action="{{ route('admin.deportes.actividades.index') }}" method="GET"
                        class="flex flex-col gap-4 sm:flex-row sm:items-end">
                        <input type="hidden" name="q" value="{{ $buscar }}">

                        <div class="flex-1">
                            <label class="mb-2 ml-1 block text-[13px] font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                Estado
                            </label>
                            <div class="flex items-stretch overflow-hidden rounded-xl border focus-within:ring-2 focus-within:ring-red-500"
                                style="border-color:var(--border-color);">
                                <span class="flex items-center justify-center border-r px-3.5 text-gray-400"
                                    style="border-color:var(--border-color);background-color:var(--input-bg);">
                                    <i class="fas fa-circle-half-stroke text-xs"></i>
                                </span>
                                <select name="estado"
                                    class="w-full border-none px-3 py-2 text-sm font-medium focus:outline-none focus:ring-0"
                                    style="background-color:var(--input-bg);color:var(--text-main);">
                                    <option value="" @selected($estado === '')>Todas</option>
                                    <option value="1" @selected($estado === '1')>Activas</option>
                                    <option value="2" @selected($estado === '2')>Inactivas</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-0.5 flex gap-2">
                            <button type="submit"
                                class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-red-700 px-4 py-2 text-xs font-extrabold text-white shadow-md shadow-red-600/20 transition-all hover:bg-red-800 active:scale-95">
                                <i class="fas fa-check text-[10px]"></i> Aplicar
                            </button>
                            <a href="{{ route('admin.deportes.actividades.index') }}"
                                class="inline-flex items-center justify-center gap-1.5 rounded-xl border px-4 py-2 text-xs font-extrabold transition-all active:scale-95"
                                style="border-color:var(--border-color);background-color:var(--input-bg);color:var(--text-main);">
                                <i class="fas fa-times text-[10px]"></i> Limpiar
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border shadow-sm"
                style="background-color:var(--bg-card);border-color:var(--border-color);">

                <div class="overflow-x-auto">
                    <table class="w-full table-fixed border-collapse text-left">
                        <thead>
                            <tr class="border-b bg-gray-50/50 text-[13px] font-black uppercase tracking-wider dark:bg-black/20"
                                style="border-color:var(--border-color);color:var(--text-main);">
                                <th class="w-14 px-4 py-3 text-center">#</th>
                                <th class="w-[28%] px-4 py-3">Disciplina</th>
                                <th class="px-4 py-3">Descripción</th>
                                <th class="w-[110px] px-3 py-3 text-center">Estado</th>
                                <th class="w-[100px] px-3 py-3 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-xs font-medium dark:divide-gray-800/60">
                            @forelse ($actividades as $actividad)
                                <x-table-row :id="$actividad->id_acd" class="align-middle">
                                    <td class="whitespace-nowrap px-4 py-3 text-center font-bold" style="color:var(--text-muted);">
                                        {{ ($actividades->currentPage() - 1) * $actividades->perPage() + $loop->iteration }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-2.5">
                                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border text-red-700 dark:border-red-900/40 dark:bg-red-950/30 dark:text-red-300"
                                                style="border-color:var(--border-color);background-color:var(--input-bg);">
                                                <i class="fas fa-running text-sm"></i>
                                            </span>
                                            <div class="min-w-0">
                                                <p class="truncate font-bold" style="color:var(--text-main);">{{ $actividad->nombre_acd }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-sm leading-5" style="color:var(--text-muted);">
                                        {{ \Illuminate\Support\Str::limit($actividad->descripcion_acd, 100) ?: 'Sin descripción' }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 text-center">
                                        @include('admin.deportes.partials.estado', ['status' => $actividad->status_id])
                                    </td>
                                    <x-table-actions :id="$actividad->id_acd" baseUrl="admin/deportes/actividades" :show="false"
                                        :status="(int) $actividad->status_id === 1" class="px-3 py-3" />
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center text-xs font-bold uppercase tracking-wider text-gray-400">
                                        <i class="fas fa-running mb-3 block text-3xl" style="opacity:0.1"></i>
                                        <p>No hay disciplinas registradas.</p>
                                        <p class="mt-1 normal-case font-medium">Usa el botón "Registrar disciplina" para agregar la primera, por ejemplo Fútbol sala.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-center border-t p-4" style="border-color:var(--border-color);">
                    {{ $actividades->appends(request()->query())->links('components.pagination') }}
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
