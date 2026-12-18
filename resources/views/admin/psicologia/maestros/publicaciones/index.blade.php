<x-app-layout>
    <div class="pt-6 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('components.alert')

            {{-- Encabezado de la página --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight" style="color: var(--text-main);">
                        Avisos y Comunicados
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                        Gestión y emisión de avisos informativos para Salud Mental.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    @canRoute('admin.psicologia.maestros.publicaciones.create')
                        <a href="{{ route('admin.psicologia.maestros.publicaciones.create') }}"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl {{ $btnClass ?? 'bg-indigo-600 hover:bg-indigo-700' }} text-white font-bold text-sm shadow-md active:scale-95 transition-all">
                            <i class="fas fa-plus text-xs"></i>
                            <span>Nuevo Anuncio</span>
                        </a>
                    @endcanRoute
                </div>
            </div>

            {{-- Card de la Tabla --}}
            <div style="background-color: var(--bg-card); border-color: var(--border-color);"
                class="rounded-2xl border shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr
                                class="bg-gray-50/50 dark:bg-black/20 border-b border-gray-100 dark:border-gray-800 text-[13px] font-black uppercase tracking-wider">
                                <th class="px-6 py-4 text-center">Publicación</th>
                                <th class="px-6 py-4 text-center">Tipo</th>
                                <th class="px-6 py-4 text-center">Alcance</th>
                                <th class="px-6 py-4 text-center">Interacción</th>
                                <th class="px-6 py-4 text-center">Fecha</th>
                                <th class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60 text-xs font-medium">
                            @forelse($publicaciones as $pub)
                                <x-table-row :id="$pub->id">
                                    <td class="px-6 py-4 text-center">
                                        <div class="flex flex-col items-center gap-1 max-w-xs mx-auto">
                                            <span class="font-bold text-sm line-clamp-1" style="color: var(--text-main);">
                                                {{ $pub->titulo }}
                                            </span>
                                            @if ($pub->contenido)
                                                <span class="text-[11px] text-gray-500 dark:text-gray-400 line-clamp-1">
                                                    {{ $pub->contenido }}
                                                </span>
                                            @endif
                                            @if ($pub->tipo === 'imagen' && $pub->media_path)
                                                <button type="button"
                                                    onclick="event.stopPropagation()"
                                                    @click="$dispatch('open-image-modal', '{{ route('media.publicaciones', basename($pub->media_path)) }}')"
                                                    class="inline-flex items-center gap-1 text-[10px] font-bold text-sky-600 dark:text-sky-400 hover:underline mt-0.5">
                                                    <i class="fas fa-image"></i> Ver imagen
                                                </button>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700">
                                            {{ ucfirst($pub->tipo ?? 'texto') }}
                                        </span>
                                        @if (!empty($pub->publicar_homepage))
                                            <span class="block mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                                <i class="fas fa-home text-[9px]"></i> Homepage
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <div class="flex flex-col items-center gap-1">
                                            <span
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider
                                                {{ $pub->alcance === 'todos'
                                                    ? 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400'
                                                    : 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800' }}">
                                                <i class="fas {{ $pub->alcance === 'todos' ? 'fa-globe' : ($pub->alcance === 'programa_seccion' ? 'fa-graduation-cap' : 'fa-users') }} text-[9px]"></i>
                                                @if ($pub->alcance === 'todos')
                                                    Público
                                                @elseif ($pub->alcance === 'programa_seccion')
                                                    PNF: {{ optional($pub->programa)->nombre_prg ?? 'Programa' }} {{ $pub->seccion_pub ? '· Sec. ' . $pub->seccion_pub : '' }}
                                                @else
                                                    Mis Pacientes
                                                @endif
                                            </span>
                                            @if (!empty($pub->acb_id))
                                                <a href="{{ route('admin.psicologia.maestros.talleres.show', $pub->acb_id) }}"
                                                    onclick="event.stopPropagation()"
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800 hover:underline">
                                                    <i class="fas fa-chalkboard-teacher text-[9px]"></i> Taller vinculado
                                                </a>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 font-bold text-indigo-600 dark:text-indigo-400">
                                            <i class="fas fa-thumbs-up"></i>
                                            <span>{{ (int) ($pub->reacciones_count ?? 0) }} Me interesa</span>
                                        </span>
                                    </td>

                                    <td class="px-6 py-4 text-center whitespace-nowrap text-gray-500 dark:text-gray-400">
                                        {{ \Carbon\Carbon::parse($pub->created_at)->translatedFormat('d M, Y · g:i A') }}
                                    </td>

                                    <x-table-actions :id="$pub->id"
                                        baseUrl="admin/psicologia/maestros/publicaciones"
                                        :show="false" :edit="true" :toggle="false">
                                        @if (!empty($pub->acb_id))
                                            <a href="{{ route('admin.psicologia.maestros.talleres.asistencia', $pub->acb_id) }}"
                                                onclick="event.stopPropagation()"
                                                class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-emerald-500 hover:bg-emerald-100 dark:hover:bg-emerald-950/50 transition-colors"
                                                title="Ver pre-registrados / asistencia">
                                                <i class="fas fa-clipboard-check text-xs"></i>
                                            </a>
                                        @endif

                                        @canRoute('admin.psicologia.maestros.publicaciones.destroy')
                                            <form action="{{ route('admin.psicologia.maestros.publicaciones.destroy', $pub->id) }}"
                                                method="POST" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button"
                                                    onclick="event.stopPropagation(); AppModal.show('Eliminar Publicación', '¿Seguro que deseas eliminar esta publicación?', { type: 'confirm', intent: 'danger' }).then(c => { if(c) this.closest('form').submit(); });"
                                                    class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-rose-500 hover:bg-rose-100 dark:hover:bg-rose-950/50 transition-colors"
                                                    title="Eliminar">
                                                    <i class="fas fa-trash-alt text-xs"></i>
                                                </button>
                                            </form>
                                        @endcanRoute
                                    </x-table-actions>
                                </x-table-row>
                            @empty
                                <tr>
                                    <td colspan="6"
                                        class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 font-bold text-xs uppercase tracking-wider">
                                        <i class="fas fa-bullhorn text-3xl mb-3 block text-gray-300 dark:text-gray-700"></i>
                                        Sin publicaciones registradas
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if (method_exists($publicaciones, 'hasPages') && $publicaciones->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                        {{ $publicaciones->onEachSide(1)->appends(request()->query())->links('partials.pagination') }}
                    </div>
                @endif
            </div>
        </div>

        <div x-data="{ open: false, src: '' }" @open-image-modal.window="src = $event.detail; open = true" x-show="open"
            style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-4"
            x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
            @keydown.escape.window="open = false" @click.self="open = false">

            <button @click="open = false"
                class="absolute top-4 right-4 w-10 h-10 flex items-center justify-center text-white hover:text-gray-300 rounded-xl bg-black/50 hover:bg-black/80 transition-colors">
                <i class="fas fa-xmark text-lg"></i>
            </button>

            <div class="max-w-4xl max-h-[90vh] overflow-hidden rounded-2xl shadow-2xl border border-white/10">
                <img :src="src" class="w-full h-full object-contain max-h-[85vh]" @click.stop>
            </div>
        </div>
    </div>
</x-app-layout>
