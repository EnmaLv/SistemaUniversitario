<x-app-layout>
    <div class="min-h-[calc(100vh-4rem)] px-4 pb-12 pt-6 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-4xl">
            @include('components.alert')

            <div class="mb-6 flex flex-col justify-between gap-4 md:flex-row md:items-center">
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight sm:text-3xl" style="color: var(--text-main);">
                        Transferencia de poder administrativo
                    </h1>
                    <p class="mt-1 text-xs font-medium sm:text-sm" style="color: var(--text-muted);">
                        <i class="fas fa-exchange-alt mr-1 text-red-700"></i>
                        Traspaso titular del rol Administrador a otro empleado interno
                    </p>
                </div>
                <a href="{{ route('admin.configuracion.empleados.index') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border px-4 py-2.5 text-sm font-bold transition hover:border-red-600 hover:text-red-700"
                    style="background-color: var(--bg-card); border-color: var(--border-color); color: var(--text-main);">
                    <i class="fas fa-arrow-left text-xs"></i> Volver a empleados
                </a>
            </div>

            <div class="mb-6 rounded-2xl border border-amber-300 bg-amber-50 p-5 text-amber-900 shadow-sm dark:border-amber-800 dark:bg-amber-950/30 dark:text-amber-200">
                <div class="flex items-start gap-3">
                    <i class="fas fa-exclamation-triangle mt-0.5 text-lg text-amber-600 dark:text-amber-400"></i>
                    <div class="space-y-1 text-sm">
                        <p class="font-extrabold">Acción irreversible de forma inmediata</p>
                        <p>
                            Al confirmar esta operación, el usuario seleccionado recibirá el rol y perfil de <strong>Administrador</strong>.
                            Tu cuenta perderá únicamente el rol de Administrador y su llave maestra (conservando cualquier otro rol laboral asignado),
                            y <strong>tu sesión actual se cerrará de inmediato</strong>.
                        </p>
                    </div>
                </div>
            </div>

            <form action="{{ route('admin.configuracion.transferencia_poder.transferir') }}" method="POST"
                class="space-y-6 rounded-2xl border p-6 shadow-sm"
                style="background-color: var(--bg-card); border-color: var(--border-color);"
                x-data="{
                    candidatos: @js($candidatos),
                    busqueda: '',
                    seleccionadoId: @js(old('destino_use_id', '')),
                    verActual: false,
                    verNueva: false,
                    verConfirmacion: false,
                    get filtrados() {
                        const q = this.busqueda.trim().toLowerCase();
                        if (!q) return this.candidatos;
                        return this.candidatos.filter(c =>
                            (c.nombre_completo || '').toLowerCase().includes(q) ||
                            (c.cedula || '').toLowerCase().includes(q) ||
                            (c.username_use || '').toLowerCase().includes(q) ||
                            (c.perfil || '').toLowerCase().includes(q) ||
                            (c.roles || []).some(r => r.toLowerCase().includes(q))
                        );
                    },
                    get seleccionado() {
                        return this.candidatos.find(c => String(c.id_use) === String(this.seleccionadoId)) || null;
                    },
                    get requiereLlaveDestino() {
                        return this.seleccionado ? !this.seleccionado.tiene_master_key : false;
                    }
                }">
                @csrf

                <div>
                    <div class="mb-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <label for="busqueda_candidato" class="text-sm font-extrabold" style="color: var(--text-main);">
                            1. Selecciona el empleado sucesor
                        </label>
                        <span class="text-xs font-semibold" style="color: var(--text-muted);"
                            x-text="filtrados.length + ' candidato(s) disponible(s)'"></span>
                    </div>

                    <div class="relative mb-3">
                        <i class="fas fa-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-gray-400"></i>
                        <input id="busqueda_candidato" type="text" x-model="busqueda"
                            placeholder="Filtrar por cédula, nombre, usuario, perfil o rol..."
                            class="w-full rounded-xl border py-2.5 pl-10 pr-4 text-sm font-medium outline-none transition focus:border-red-700 focus:ring-2 focus:ring-red-700/20"
                            style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);">
                    </div>

                    <div class="max-h-72 space-y-2 overflow-y-auto rounded-xl border p-2.5"
                        style="background-color: var(--input-bg); border-color: var(--border-color);">
                        <template x-for="candidato in filtrados" :key="candidato.id_use">
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 transition-all"
                                :class="String(seleccionadoId) === String(candidato.id_use) ? 'border-red-700 ring-2 ring-red-700/20' : ''"
                                style="background-color: var(--bg-card); border-color: var(--border-color);">
                                <input type="radio" name="destino_use_id" :value="candidato.id_use"
                                    x-model="seleccionadoId"
                                    class="mt-1 text-red-800 focus:ring-red-800" required>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="text-sm font-extrabold" style="color: var(--text-main);" x-text="candidato.nombre_completo"></span>
                                        <span class="rounded-lg border px-2 py-0.5 text-[11px] font-bold"
                                            style="border-color: var(--border-color); color: var(--text-muted);"
                                            x-text="'C.I. ' + candidato.cedula"></span>
                                    </div>
                                    <div class="mt-1 flex flex-wrap items-center gap-2 text-xs" style="color: var(--text-muted);">
                                        <span><i class="fas fa-user-circle mr-1"></i><span x-text="candidato.username_use"></span></span>
                                        <span>·</span>
                                        <span><i class="fas fa-id-badge mr-1"></i><span x-text="candidato.perfil"></span></span>
                                        <span>·</span>
                                        <template x-if="candidato.tiene_master_key">
                                            <span class="font-semibold text-emerald-600 dark:text-emerald-400">
                                                <i class="fas fa-key mr-1"></i>Tiene llave maestra
                                            </span>
                                        </template>
                                        <template x-if="!candidato.tiene_master_key">
                                            <span class="font-semibold text-amber-600 dark:text-amber-400">
                                                <i class="fas fa-key mr-1"></i>Requiere llave maestra inicial
                                            </span>
                                        </template>
                                    </div>
                                    <div class="mt-2 flex flex-wrap gap-1.5" x-show="candidato.roles.length > 0">
                                        <template x-for="rol in candidato.roles" :key="rol">
                                            <span class="inline-flex items-center rounded-md border px-2 py-0.5 text-[11px] font-bold"
                                                style="border-color: var(--border-color); color: var(--text-main);"
                                                x-text="rol"></span>
                                        </template>
                                    </div>
                                </div>
                            </label>
                        </template>

                        <div x-show="filtrados.length === 0" class="py-8 text-center text-sm" style="color: var(--text-muted);">
                            <i class="fas fa-users-slash mb-2 block text-2xl opacity-40"></i>
                            No hay empleados elegibles que coincidan con la búsqueda.
                        </div>
                    </div>
                    @error('destino_use_id')
                        <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 gap-5 border-t pt-5 md:grid-cols-2" style="border-color: var(--border-color);">
                    <div class="md:col-span-2">
                        <label for="master_key_actual" class="mb-2 block text-sm font-extrabold" style="color: var(--text-main);">
                            2. Tu llave maestra actual
                        </label>
                        <div class="relative">
                            <input :type="verActual ? 'text' : 'password'" id="master_key_actual" name="master_key_actual"
                                required autocomplete="current-password"
                                placeholder="Ingresa tu llave maestra para autorizar el traspaso"
                                class="w-full rounded-xl border px-4 py-2.5 pr-11 text-sm font-medium outline-none transition focus:border-red-700 focus:ring-2 focus:ring-red-700/20"
                                style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);">
                            <button type="button" @click="verActual = !verActual"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600"
                                tabindex="-1">
                                <i class="fas" :class="verActual ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                        @error('master_key_actual')
                            <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="nueva_master_key_destino" class="mb-2 block text-sm font-bold" style="color: var(--text-main);">
                            Llave maestra para el sucesor
                            <span x-show="requiereLlaveDestino" class="text-rose-600">* (Obligatoria)</span>
                            <span x-show="!requiereLlaveDestino" class="text-xs font-normal" style="color: var(--text-muted);">(Opcional)</span>
                        </label>
                        <div class="relative">
                            <input :type="verNueva ? 'text' : 'password'" id="nueva_master_key_destino" name="nueva_master_key_destino"
                                minlength="8" autocomplete="new-password"
                                :required="requiereLlaveDestino"
                                :placeholder="requiereLlaveDestino ? 'Mínimo 8 caracteres' : 'Dejar vacío para conservar la actual'"
                                class="w-full rounded-xl border px-4 py-2.5 pr-11 text-sm font-medium outline-none transition focus:border-red-700 focus:ring-2 focus:ring-red-700/20"
                                style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);">
                            <button type="button" @click="verNueva = !verNueva"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600"
                                tabindex="-1">
                                <i class="fas" :class="verNueva ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                        @error('nueva_master_key_destino')
                            <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="nueva_master_key_destino_confirmation" class="mb-2 block text-sm font-bold" style="color: var(--text-main);">
                            Confirmar llave maestra del sucesor
                            <span x-show="requiereLlaveDestino" class="text-rose-600">*</span>
                        </label>
                        <div class="relative">
                            <input :type="verConfirmacion ? 'text' : 'password'" id="nueva_master_key_destino_confirmation"
                                name="nueva_master_key_destino_confirmation"
                                minlength="8" autocomplete="new-password"
                                :required="requiereLlaveDestino"
                                placeholder="Repite la llave maestra del sucesor"
                                class="w-full rounded-xl border px-4 py-2.5 pr-11 text-sm font-medium outline-none transition focus:border-red-700 focus:ring-2 focus:ring-red-700/20"
                                style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);">
                            <button type="button" @click="verConfirmacion = !verConfirmacion"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600"
                                tabindex="-1">
                                <i class="fas" :class="verConfirmacion ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="border-t pt-5" style="border-color: var(--border-color);">
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4"
                        style="background-color: var(--input-bg); border-color: var(--border-color);">
                        <input type="checkbox" name="confirmar_transferencia" value="1"
                            {{ old('confirmar_transferencia') ? 'checked' : '' }}
                            required class="mt-0.5 rounded border-gray-300 text-red-800 focus:ring-red-800">
                        <span class="text-sm font-semibold" style="color: var(--text-main);">
                            Confirmo que deseo transferir el cargo de Administrador al empleado seleccionado, sabiendo que perderé dicho rol y mi sesión se cerrará inmediatamente.
                        </span>
                    </label>
                    @error('confirmar_transferencia')
                        <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3 border-t pt-5" style="border-color: var(--border-color);">
                    <a href="{{ route('admin.configuracion.empleados.index') }}"
                        class="rounded-xl border px-5 py-2.5 text-sm font-bold transition hover:bg-gray-50 dark:hover:bg-white/5"
                        style="border-color: var(--border-color); color: var(--text-main);">
                        Cancelar
                    </a>
                    <button type="submit"
                        onclick="return confirm('¿Confirmas transferir el poder de Administrador? Tu sesión actual se cerrará de inmediato.');"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-800 px-6 py-2.5 text-sm font-extrabold text-white shadow-lg transition hover:bg-red-900 active:scale-95">
                        <i class="fas fa-exchange-alt text-xs"></i> Transferir poder y cerrar sesión
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
