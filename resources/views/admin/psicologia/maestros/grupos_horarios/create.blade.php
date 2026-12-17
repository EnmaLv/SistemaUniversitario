<x-app-layout>
    <div class="pt-8 pb-12 min-h-[calc(100vh-4rem)]">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('components.alert')

            <div class="mb-6 rounded-2xl border p-5 shadow-sm"
                style="background-color: var(--bg-card); border-color: var(--border-color);">
                <h1 class="text-2xl font-extrabold" style="color: var(--text-main);">Crear Grupo de Horarios</h1>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Asocia el grupo de horarios al lapso académico correspondiente.</p>
            </div>

            <div class="rounded-2xl border p-6 shadow-sm"
                style="background-color: var(--bg-card); border-color: var(--border-color);">
                <form method="POST" action="{{ route('admin.psicologia.maestros.grupos_horarios.store') }}" class="space-y-5">
                    @csrf
                    <div>
                        <label for="nombre" class="mb-1 block text-sm font-semibold" style="color: var(--text-main);">Nombre del Grupo</label>
                        <input id="nombre" name="nombre" type="text" value="{{ old('nombre') }}" required autofocus
                            style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3.5 py-2.5 text-sm outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                        @error('nombre') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="laa_id" class="mb-1 block text-sm font-semibold" style="color: var(--text-main);">Lapso Académico</label>
                        <select id="laa_id" name="laa_id"
                            style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);"
                            class="w-full rounded-xl border px-3.5 py-2.5 text-sm outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                            <option value="">-- Usar lapso académico activo --</option>
                            @foreach (($lapsos ?? []) as $lap)
                                <option value="{{ $lap->id_laa }}" {{ old('laa_id', optional($lapsoActivo)->id_laa) == $lap->id_laa ? 'selected' : '' }}>
                                    {{ $lap->codigo_laa }} ({{ \Carbon\Carbon::parse($lap->fecha_inicio_laa)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($lap->fecha_fin_laa)->format('d/m/Y') }})
                                </option>
                            @endforeach
                        </select>
                        @error('laa_id') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex justify-end gap-3 border-t pt-5" style="border-color: var(--border-color);">
                        <a href="{{ route('admin.psicologia.maestros.grupos_horarios.index') }}"
                            class="rounded-xl border px-4 py-2 text-sm font-bold text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800"
                            style="border-color: var(--border-color);">Cancelar</a>
                        <button type="submit"
                            class="rounded-xl bg-red-800 hover:bg-red-900 px-5 py-2 text-sm font-extrabold text-white transition-all">Crear Grupo</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
