<div class="w-full">
    <form wire:submit="{{ $isEdit ? 'update' : 'create' }}" method="POST" class="rd-prevent-double-submit">
        @csrf
        <div style="background-color: var(--bg-card); border-color: var(--border-color);"
            class="rounded-2xl border shadow-sm p-6 sm:p-8">
            <div class="mb-8">
                <div class="flex items-center gap-2 mb-4 pb-3 border-b" style="border-color: var(--border-color);">
                    <span
                        class="w-8 h-8 rounded-lg bg-red-50 dark:bg-red-950/30 flex items-center justify-center text-red-700 dark:text-red-400">
                        <i class="fas fa-id-card-alt text-sm"></i>
                    </span>
                    <h3 class="text-xs font-black uppercase tracking-widest" style="color: var(--text-main);">
                        Identidad y sistema
                    </h3>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="cedula"
                            class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                            Cédula / ID
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all {{ $errors->has('cedula') ? 'border-rose-400' : '' }}"
                            style="border-color: {{ $errors->has('cedula') ? '' : 'var(--border-color)' }};">
                            <span
                                class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-fingerprint text-sm"></i>
                            </span>
                            <input type="text" inputmode="numeric" wire:model.lazy="cedula"
                                minlength="{{ $this->esComunidad ? 6 : 7 }}"
                                maxlength="{{ $this->esComunidad ? 10 : 9 }}"
                                oninput="this.value = this.value.replace(/\D/g, '').slice(0, {{ $this->esComunidad ? 10 : 9 }})" name="cedula"
                                id="cedula" placeholder="{{ $this->esComunidad ? 'Ej: 25123456 o doc. escolar (6-10 dígitos)' : '25123456' }}" value="{{ old('cedula') }}"
                                {{ $onlyShow ? 'disabled' : '' }}
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                        </div>
                        @error('cedula')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                        @if ($this->esComunidad)
                            <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                                <i class="fas fa-info-circle text-sky-500 mr-1"></i> Para menores de 10 años sin cédula propia se acepta documento escolar de 6 a 10 dígitos.
                            </p>
                        @endif
                    </div>

                    <div>
                        <label for="fecha_nacimiento"
                            class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                            Fecha de nacimiento
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span
                                class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-calendar-day text-sm"></i>
                            </span>
                            <input wire:model.live="fecha_nacimiento" type="date" name="fecha_nacimiento"
                                id="fecha_nacimiento" value="{{ old('fecha_nacimiento') }}"
                                @if ($this->esComunidad) min="1915-01-01" @endif
                                max="{{ $this->esComunidad ? now()->format('Y-m-d') : now()->subYears(15)->format('Y-m-d') }}"
                                {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                        </div>
                        @error('fecha_nacimiento')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                        @if ($this->esComunidad)
                            <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                                <i class="fas fa-child text-emerald-500 mr-1"></i> Comunidad universitaria sin límite de edad (niños, jóvenes y adultos mayores).
                            </p>
                        @endif
                    </div>
                </div>
            </div>
            <div class="mb-8">
                <div class="flex items-center gap-2 mb-4 pb-3 border-b" style="border-color: var(--border-color);">
                    <span
                        class="w-8 h-8 rounded-lg bg-red-50 dark:bg-red-950/30 flex items-center justify-center text-red-700 dark:text-red-400">
                        <i class="fas fa-user text-sm"></i>
                    </span>
                    <h3 class="text-xs font-black uppercase tracking-widest" style="color: var(--text-main);">
                        Nombres y apellidos
                    </h3>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label for="nombre"
                            class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                            Primer nombre
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <input wire:model="nombre" type="text" name="nombre" id="nombre" placeholder="Juan"
                                value="{{ old('nombre') }}" {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                        </div>
                        @error('nombre')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="segundo_nombre"
                            class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                            Segundo nombre
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <input wire:model="segundo_nombre" type="text" name="segundo_nombre" id="segundo_nombre"
                                placeholder="Opcional" value="{{ old('segundo_nombre') }}"
                                {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                        </div>
                        @error('segundo_nombre')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="apellido"
                            class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                            Primer apellido
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <input wire:model="apellido" type="text" name="apellido" id="apellido"
                                placeholder="Pérez" value="{{ old('apellido') }}"
                                {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                        </div>
                        @error('apellido')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="segundo_apellido"
                            class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                            Segundo apellido
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <input wire:model="segundo_apellido" type="text" name="segundo_apellido"
                                id="segundo_apellido" placeholder="Opcional" value="{{ old('segundo_apellido') }}"
                                {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                        </div>
                        @error('segundo_apellido')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
            <div class="mb-8">
                <div class="flex items-center gap-2 mb-4 pb-3 border-b" style="border-color: var(--border-color);">
                    <span
                        class="w-8 h-8 rounded-lg bg-red-50 dark:bg-red-950/30 flex items-center justify-center text-red-700 dark:text-red-400">
                        <i class="fas fa-address-book text-sm"></i>
                    </span>
                    <h3 class="text-xs font-black uppercase tracking-widest" style="color: var(--text-main);">
                        Información de contacto
                    </h3>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="genero"
                            class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                            Género
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span
                                class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-venus-mars text-sm"></i>
                            </span>
                            <select wire:model="genero" name="genero" id="genero"
                                {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                                <option value="" selected>Seleccione</option>
                                <option value="MASCULINO">Masculino</option>
                                <option value="FEMENINO">Femenino</option>
                            </select>
                        </div>
                        @error('genero')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="telefono"
                            class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                            Teléfono móvil
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span
                                class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-mobile-alt text-sm"></i>
                            </span>
                            <input wire:model="telefono" id="telefono" type="text" name="telefono"
                                placeholder="412 123-4567" value="{{ old('telefono') }}"
                                {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                        </div>
                        @error('telefono')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email"
                            class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                            Correo electrónico
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span
                                class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-at text-sm"></i>
                            </span>
                            <input wire:model="email" type="email" name="email" id="email"
                                placeholder="usuario@gmail.com" value="{{ old('email') }}"
                                {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                        </div>
                        @error('email')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
            <div class="mb-8">
                <div class="flex items-center gap-2 mb-4 pb-3 border-b" style="border-color: var(--border-color);">
                    <span
                        class="w-8 h-8 rounded-lg bg-red-50 dark:bg-red-950/30 flex items-center justify-center text-red-700 dark:text-red-400">
                        <i class="fas fa-id-badge text-sm"></i>
                    </span>
                    <h3 class="text-xs font-black uppercase tracking-widest" style="color: var(--text-main);">
                        Perfil e información institucional
                    </h3>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="perfilId"
                            class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                            Perfil
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all {{ $errors->has('perfilId') ? 'border-rose-400' : '' }}"
                            style="border-color: {{ $errors->has('perfilId') ? '' : 'var(--border-color)' }};">
                            <span
                                class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-id-badge text-sm"></i>
                            </span>
                            <select wire:model.live="perfilId" id="perfilId"
                                {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                                <option value="">Seleccione perfil</option>
                                @foreach ($perfiles as $opcionPerfil)
                                    <option value="{{ $opcionPerfil['id'] }}">{{ $opcionPerfil['nombre'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        @error('perfilId')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                        @if ($esSaludPsico)
                            <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                                <i class="fas fa-info-circle text-sky-500 mr-1"></i> Perfiles autorizados: Comunidad universitaria y Obrero.
                            </p>
                        @endif
                    </div>

                    <div>
                        <label for="sedeId"
                            class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                            Sede
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all {{ $errors->has('sedeId') ? 'border-rose-400' : '' }}"
                            style="border-color: {{ $errors->has('sedeId') ? '' : 'var(--border-color)' }};">
                            <span
                                class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-building text-sm"></i>
                            </span>
                            <select wire:model="sedeId" id="sedeId"
                                {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                                <option value="">Seleccione sede</option>
                                @foreach ($sede as $sed)
                                    <option value="{{ $sed->id_sed }}"
                                        {{ old('sed_id', request('sed_id')) == $sed->id_sed ? 'selected' : '' }}>
                                        {{ $sed->nombre_sed }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @error('sedeId')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">La sede es obligatoria</p>
                        @enderror

                        @if (!$isEdit)
                            @canRoute('admin.maestros.sedes.create')
                                <p class="mt-2 text-[11px] text-gray-500 dark:text-gray-400">
                                    ¿No la encuentras?
                                    <a href="{{ route('admin.maestros.sedes.create', ['from' => url()->current()]) }}"
                                        onclick="return !{{ $onlyShow || !$formHabilitado ? 'true' : 'false' }};"
                                        class="font-bold text-red-700 dark:text-red-400 hover:underline">
                                        Créala aquí
                                    </a>
                                </p>
                            @endcanRoute
                        @endif
                    </div>

                    @if ($this->esEstudiante)
                    <div>
                        <label for="pnfId"
                            class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                            PNF
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all {{ $errors->has('pnfId') ? 'border-rose-400' : '' }}"
                            style="border-color: {{ $errors->has('pnfId') ? '' : 'var(--border-color)' }};">
                            <span
                                class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-university text-sm"></i>
                            </span>
                            <select wire:model="pnfId" id="pnfId"
                                {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                                <option value="">Seleccione PNF</option>
                                @foreach ($pnfs as $pnf)
                                    <option value="{{ $pnf->id_prg }}"
                                        {{ old('pnf_id', request('pnf_id')) == $pnf->id_prg ? 'selected' : '' }}>
                                        {{ $pnf->nombre_prg }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @error('pnfId')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">El PNF es obligatorio</p>
                        @enderror

                        @if (!$isEdit)
                            @canRoute('admin.maestros.pnf.store')
                                <p class="mt-2 text-[11px] text-gray-500 dark:text-gray-400">
                                    ¿No lo encuentras?
                                    <a href="{{ route('admin.maestros.pnf.index', ['from' => url()->previous()]) }}"
                                        onclick="return !{{ $onlyShow || !$formHabilitado ? 'true' : 'false' }};"
                                        class="font-bold text-red-700 dark:text-red-400 hover:underline">
                                        Créalo aquí
                                    </a>
                                </p>
                            @endcanRoute
                        @endif
                    </div>

                    <div>
                        <label for="semestreId"
                            class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                            Semestre
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all {{ $errors->has('semestreId') ? 'border-rose-400' : '' }}"
                            style="border-color: {{ $errors->has('semestreId') ? '' : 'var(--border-color)' }};">
                            <span
                                class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-layer-group text-sm"></i>
                            </span>
                            <select wire:model="semestreId" id="semestreId"
                                {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                                <option value="">Seleccione semestre</option>
                                @php
                                    $ordinales = [
                                        1 => '1er',
                                        2 => '2do',
                                        3 => '3er',
                                        4 => '4to',
                                        5 => '5to',
                                        6 => '6to',
                                        7 => '7mo',
                                        8 => '8vo',
                                        9 => '9no',
                                        10 => '10mo',
                                    ];
                                @endphp
                                @for ($i = 1; $i <= 10; $i++)
                                    <option value="{{ $ordinales[$i] . ' SEMESTRE' }}">
                                        {{ $ordinales[$i] }} Semestre
                                    </option>
                                @endfor
                            </select>
                        </div>
                        @error('semestreId')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">El semestre es obligatorio</p>
                        @enderror
                    </div>
                    @endif
                </div>
            </div>
            <div class="mb-6">
                <div class="flex items-center gap-2 mb-4 pb-3 border-b" style="border-color: var(--border-color);">
                    <span
                        class="w-8 h-8 rounded-lg bg-red-50 dark:bg-red-950/30 flex items-center justify-center text-red-700 dark:text-red-400">
                        <i class="fas fa-map-marked-alt text-sm"></i>
                    </span>
                    <h3 class="text-xs font-black uppercase tracking-widest" style="color: var(--text-main);">
                        Ubicación y residencia
                    </h3>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                    {{-- Estado --}}
                    <div>
                        <label for="estadosVeId"
                            class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                            Estado
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span
                                class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-map text-sm"></i>
                            </span>
                            <select wire:model.lazy="estadosVeId" name="esd_id" id="estadosVeId"
                                {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                                <option value="">Seleccione estado</option>
                                @foreach ($estadosVE as $estado)
                                    <option value="{{ $estado->id_esd }}">{{ $estado->nombre_esd }}</option>
                                @endforeach
                            </select>
                        </div>
                        @error('estadosVeId')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                        @if (!$isEdit)
                            @canAction('ubicaciones_estados', 'crear')
                                <p class="mt-2 text-[11px] text-gray-500 dark:text-gray-400">
                                    ¿No está en la lista?
                                    <a href="{{ route('admin.estado.index', ['from' => url()->current()]) }}"
                                        onclick="return !{{ $onlyShow || !$formHabilitado ? 'true' : 'false' }};"
                                        class="font-bold text-red-700 dark:text-red-400 hover:underline">
                                        Créalo aquí
                                    </a>
                                </p>
                            @endcanAction
                        @endif
                    </div>

                    <div>
                        <label for="municipiosId"
                            class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                            Municipio
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span
                                class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-city text-sm"></i>
                            </span>
                            <select wire:model.lazy="municipiosId" name="mun_id" id="municipiosId"
                                {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                @if (!$enabledMunicipio) disabled @endif
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                                <option value="">Seleccione municipio</option>
                                @foreach ($municipiosVE as $municipio)
                                    <option value="{{ $municipio->id_mun }}">{{ $municipio->nombre_mun }}</option>
                                @endforeach
                            </select>
                        </div>
                        @error('municipiosId')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                        @if (!$isEdit)
                            @canAction('ubicaciones_municipios', 'crear')
                                <p class="mt-2 text-[11px] text-gray-500 dark:text-gray-400">
                                    ¿No está en la lista?
                                    <a href="{{ route('admin.municipio.index', ['from' => url()->current()]) }}"
                                        onclick="return !{{ $onlyShow || !$formHabilitado ? 'true' : 'false' }};"
                                        class="font-bold text-red-700 dark:text-red-400 hover:underline">
                                        Créalo aquí
                                    </a>
                                </p>
                            @endcanAction
                        @endif
                    </div>

                    <div>
                        <label for="parroquiaId"
                            class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                            Localidad
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span
                                class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-map-pin text-sm"></i>
                            </span>
                            <select wire:model.lazy="parroquiaId" name="parroquia_id" id="parroquiaId"
                                {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                @if (!$enabledParroquia) disabled @endif
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                                <option value="">Seleccione localidad</option>
                                @foreach ($parroquiasVE as $parroquia)
                                    <option value="{{ $parroquia->id_par }}">{{ $parroquia->nombre_par }}</option>
                                @endforeach
                            </select>
                        </div>
                        @error('parroquiaId')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                        @if (!$isEdit)
                            @canAction('ubicaciones_localidades', 'crear')
                                <p class="mt-2 text-[11px] text-gray-500 dark:text-gray-400">
                                    ¿No está en la lista?
                                    <a href="{{ route('admin.localidad.index', ['from' => url()->current()]) }}"
                                        onclick="return !{{ $onlyShow || !$formHabilitado ? 'true' : 'false' }};"
                                        class="font-bold text-red-700 dark:text-red-400 hover:underline">
                                        Créala aquí
                                    </a>
                                </p>
                            @endcanAction
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="calle"
                            class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                            Calle / Avenida
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span
                                class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-road text-sm"></i>
                            </span>
                            <input wire:model="calle" type="text" name="calle" id="calle"
                                placeholder="Ej: Av. Francisco de Miranda" value="{{ old('calle') }}"
                                {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                        </div>
                        @error('calle')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="sector"
                            class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                            Sector / Urbanización
                        </label>
                        <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                            style="border-color: var(--border-color);">
                            <span
                                class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                style="border-color: var(--border-color);">
                                <i class="fas fa-building text-sm"></i>
                            </span>
                            <input wire:model="sector" type="text" name="sector" id="sector"
                                placeholder="Ej: Urb. Los Palos Grandes" value="{{ old('sector') }}"
                                {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                        </div>
                        @error('sector')
                            <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="mb-8">
                <div class="flex items-center gap-2 mb-4 pb-3 border-b" style="border-color: var(--border-color);">
                    <span
                        class="w-8 h-8 rounded-lg bg-red-50 dark:bg-red-950/30 flex items-center justify-center text-red-700 dark:text-red-400">
                        <i class="fas fa-universal-access text-sm"></i>
                    </span>
                    <h3 class="text-xs font-black uppercase tracking-widest" style="color: var(--text-main);">
                        Condición especial o discapacidad
                    </h3>
                </div>

                <div class="rounded-xl border p-4" style="border-color: var(--border-color); background-color: rgba(0,0,0,0.015);">
                    <label class="inline-flex items-start gap-3 cursor-pointer select-none">
                        <input type="checkbox" wire:model.live="tieneCondicion"
                            {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                            class="mt-0.5 rounded border-gray-300 text-red-800 focus:ring-red-600 disabled:opacity-50">
                        <span>
                            <span class="block text-sm font-bold" style="color: var(--text-main);">
                                ¿Presenta Asperger / TEA, discapacidad o condición que amerite atención especial o acompañante?
                            </span>
                            <span class="block text-xs mt-0.5" style="color: var(--text-muted);">
                                Si se marca esta opción o el paciente es menor de 18 años, se solicitarán los datos de los padres o representante.
                            </span>
                        </span>
                    </label>

                    @if ($tieneCondicion)
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4 pt-4 border-t" style="border-color: var(--border-color);">
                            <div>
                                <label for="tipoCondicion"
                                    class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                    Tipo de condición / discapacidad
                                </label>
                                <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                    style="border-color: var(--border-color);">
                                    <select wire:model="tipoCondicion" id="tipoCondicion"
                                        {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                        style="background-color: var(--input-bg, rgba(0,0,0,0.02)); color: var(--text-main);"
                                        class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                                        <option value="">Seleccione tipo</option>
                                        @foreach (\App\Models\CondicionAtencionPersona::TIPOS as $tipoItem)
                                            <option value="{{ $tipoItem }}">{{ $tipoItem }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                @error('tipoCondicion')
                                    <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex items-center">
                                <label class="inline-flex items-center gap-2.5 cursor-pointer select-none mt-2 md:mt-5">
                                    <input type="checkbox" wire:model="requiereAcompanante"
                                        {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                        class="rounded border-gray-300 text-red-800 focus:ring-red-600 disabled:opacity-50">
                                    <span class="text-sm font-semibold" style="color: var(--text-main);">
                                        Requiere acompañante en consulta
                                    </span>
                                </label>
                            </div>

                            <div class="md:col-span-2">
                                <label for="detalleCondicion"
                                    class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                    Detalle u observaciones de atención (opcional)
                                </label>
                                <textarea wire:model="detalleCondicion" id="detalleCondicion" rows="2"
                                    placeholder="Ej: Requiere ambiente tranquilo, apoyo sensorial o ingreso con representante..."
                                    {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                    style="background-color: var(--input-bg, rgba(0,0,0,0.02)); border-color: var(--border-color); color: var(--text-main);"
                                    class="w-full px-3 py-2.5 rounded-xl border text-sm font-medium focus:ring-2 focus:ring-red-500 focus:outline-none disabled:opacity-50"></textarea>
                                @error('detalleCondicion')
                                    <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            @if ($this->requiereDatosPadres)
                <div class="mb-8">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4 pb-3 border-b" style="border-color: var(--border-color);">
                        <div class="flex items-center gap-2">
                            <span
                                class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-950/30 flex items-center justify-center text-amber-700 dark:text-amber-400">
                                <i class="fas fa-user-shield text-sm"></i>
                            </span>
                            <div>
                                <h3 class="text-xs font-black uppercase tracking-widest" style="color: var(--text-main);">
                                    Datos de los padres o representante
                                </h3>
                                <p class="text-[11px]" style="color: var(--text-muted);">
                                    Requerido por:
                                    @if ($this->esMenorDeEdad)
                                        <span class="font-bold text-amber-700 dark:text-amber-400">Menor de edad (&lt; 18 años)</span>
                                    @endif
                                    @if ($this->esMenorDeEdad && $this->tieneCondicion)
                                        ·
                                    @endif
                                    @if ($this->tieneCondicion)
                                        <span class="font-bold text-amber-700 dark:text-amber-400">Condición especial / discapacidad</span>
                                    @endif
                                </p>
                            </div>
                        </div>

                        @if (!$onlyShow && $formHabilitado)
                            <button type="button" wire:click="$toggle('mostrarSegundoRepresentante')"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border text-xs font-bold transition-all hover:border-red-600 hover:text-red-700"
                                style="border-color: var(--border-color); color: var(--text-main);">
                                <i class="fas {{ $mostrarSegundoRepresentante ? 'fa-minus' : 'fa-plus' }} text-[10px]"></i>
                                {{ $mostrarSegundoRepresentante ? 'Ocultar 2.º progenitor' : 'Agregar 2.º progenitor (opcional)' }}
                            </button>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                        <div>
                            <label for="representanteParentesco"
                                class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                Parentesco *
                            </label>
                            <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="border-color: var(--border-color);">
                                <select wire:model="representanteParentesco" id="representanteParentesco"
                                    {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                    style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                    class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                                    @foreach (\App\Models\RepresentantePersona::PARENTESCOS as $clavePar => $etiquetaPar)
                                        <option value="{{ $clavePar }}">{{ $etiquetaPar }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @error('representanteParentesco')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="representanteCedula"
                                class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                Cédula del representante (opcional)
                            </label>
                            <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="border-color: var(--border-color);">
                                <input wire:model="representanteCedula" type="text" id="representanteCedula"
                                    placeholder="Ej: 15123456"
                                    {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                    style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                    class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                            </div>
                            @error('representanteCedula')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="representanteTelefono"
                                class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                Teléfono del representante *
                            </label>
                            <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="border-color: var(--border-color);">
                                <input wire:model="representanteTelefono" type="text" id="representanteTelefono"
                                    placeholder="0412 123-4567"
                                    {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                    style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                    class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                            </div>
                            @error('representanteTelefono')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <label for="representanteNombres"
                                class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                Nombres *
                            </label>
                            <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="border-color: var(--border-color);">
                                <input wire:model="representanteNombres" type="text" id="representanteNombres"
                                    placeholder="María Elena"
                                    {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                    style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                    class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                            </div>
                            @error('representanteNombres')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="representanteApellidos"
                                class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                Apellidos *
                            </label>
                            <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="border-color: var(--border-color);">
                                <input wire:model="representanteApellidos" type="text" id="representanteApellidos"
                                    placeholder="Rodríguez"
                                    {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                    style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                    class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                            </div>
                            @error('representanteApellidos')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="representanteCorreo"
                                class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                Correo (opcional)
                            </label>
                            <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="border-color: var(--border-color);">
                                <input wire:model="representanteCorreo" type="email" id="representanteCorreo"
                                    placeholder="representante@correo.com"
                                    {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                    style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                    class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                            </div>
                            @error('representanteCorreo')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="representanteDireccion"
                                class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                Dirección (opcional)
                            </label>
                            <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="border-color: var(--border-color);">
                                <input wire:model="representanteDireccion" type="text" id="representanteDireccion"
                                    placeholder="Si es distinta a la del paciente"
                                    {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                    style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                    class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                            </div>
                            @error('representanteDireccion')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    @if ($mostrarSegundoRepresentante)
                        <div class="mt-5 pt-5 border-t border-dashed" style="border-color: var(--border-color);">
                            <p class="text-[11px] font-black uppercase tracking-wider mb-3" style="color: var(--text-muted);">
                                Segundo progenitor / representante adicional
                            </p>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                                <div>
                                    <label for="representante2Parentesco"
                                        class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                        Parentesco
                                    </label>
                                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                        style="border-color: var(--border-color);">
                                        <select wire:model="representante2Parentesco" id="representante2Parentesco"
                                            {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                            style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                            class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                                            @foreach (\App\Models\RepresentantePersona::PARENTESCOS as $clavePar => $etiquetaPar)
                                                <option value="{{ $clavePar }}">{{ $etiquetaPar }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div>
                                    <label for="representante2Cedula"
                                        class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                        Cédula (opcional)
                                    </label>
                                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                        style="border-color: var(--border-color);">
                                        <input wire:model="representante2Cedula" type="text" id="representante2Cedula"
                                            placeholder="Ej: 14987654"
                                            {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                            style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                            class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                                    </div>
                                </div>

                                <div>
                                    <label for="representante2Telefono"
                                        class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                        Teléfono
                                    </label>
                                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                        style="border-color: var(--border-color);">
                                        <input wire:model="representante2Telefono" type="text" id="representante2Telefono"
                                            placeholder="0414 123-4567"
                                            {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                            style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                            class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                                    </div>
                                    @error('representante2Telefono')
                                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                                <div>
                                    <label for="representante2Nombres"
                                        class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                        Nombres
                                    </label>
                                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                        style="border-color: var(--border-color);">
                                        <input wire:model="representante2Nombres" type="text" id="representante2Nombres"
                                            placeholder="Carlos"
                                            {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                            style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                            class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                                    </div>
                                    @error('representante2Nombres')
                                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="representante2Apellidos"
                                        class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                        Apellidos
                                    </label>
                                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                        style="border-color: var(--border-color);">
                                        <input wire:model="representante2Apellidos" type="text" id="representante2Apellidos"
                                            placeholder="Pérez"
                                            {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                            style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                            class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                                    </div>
                                    @error('representante2Apellidos')
                                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="representante2Correo"
                                        class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                        Correo (opcional)
                                    </label>
                                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                        style="border-color: var(--border-color);">
                                        <input wire:model="representante2Correo" type="email" id="representante2Correo"
                                            placeholder="correo@ejemplo.com"
                                            {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                            style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                            class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                                    </div>
                                    @error('representante2Correo')
                                        <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="representante2Direccion"
                                        class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                        Dirección (opcional)
                                    </label>
                                    <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                        style="border-color: var(--border-color);">
                                        <input wire:model="representante2Direccion" type="text" id="representante2Direccion"
                                            placeholder="Opcional"
                                            {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                            style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                            class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            @endif

            @if ($this->esComunidad)
                <div class="mb-8">
                    <div class="flex items-center gap-2 mb-4 pb-3 border-b" style="border-color: var(--border-color);">
                        <span
                            class="w-8 h-8 rounded-lg bg-red-50 dark:bg-red-950/30 flex items-center justify-center text-red-700 dark:text-red-400">
                            <i class="fas fa-users text-sm"></i>
                        </span>
                        <div>
                            <h3 class="text-xs font-black uppercase tracking-widest" style="color: var(--text-main);">
                                Vínculo con miembro activo de la universidad (Estudiante o Trabajador)
                            </h3>
                            <p class="text-[11px]" style="color: var(--text-muted);">
                                Obligatorio para registrar familiares de Comunidad universitaria.
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="cedulaTitular"
                                class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                Cédula del titular universitario *
                            </label>
                            <div class="flex items-stretch gap-2">
                                <div class="flex-1 flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                    style="border-color: var(--border-color);">
                                    <span
                                        class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                        style="border-color: var(--border-color);">
                                        <i class="fas fa-search text-sm"></i>
                                    </span>
                                    <input wire:model.live.debounce.400ms="cedulaTitular"
                                        wire:keydown.enter.prevent="buscarTitular"
                                        type="text" inputmode="numeric" id="cedulaTitular"
                                        placeholder="Ej: 26123456"
                                        {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                        style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                        class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                                </div>
                                @if (!$onlyShow)
                                    <button type="button" wire:click="buscarTitular"
                                        {{ !$formHabilitado ? 'disabled' : '' }}
                                        class="px-4 py-2.5 rounded-xl bg-red-800 hover:bg-red-900 text-white text-xs font-extrabold transition-all disabled:opacity-50">
                                        Buscar
                                    </button>
                                @endif
                            </div>
                            @if ($titularError)
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $titularError }}</p>
                            @endif
                            @error('titularPerId')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="parentescoFamiliar"
                                class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">
                                Parentesco con el titular *
                            </label>
                            <div class="flex items-stretch rounded-xl border overflow-hidden focus-within:ring-2 focus-within:ring-red-500 transition-all"
                                style="border-color: var(--border-color);">
                                <span
                                    class="flex items-center justify-center px-3.5 bg-gray-50 dark:bg-black/20 text-gray-400 border-r"
                                    style="border-color: var(--border-color);">
                                    <i class="fas fa-project-diagram text-sm"></i>
                                </span>
                                <select wire:model="parentescoFamiliar" id="parentescoFamiliar"
                                    {{ $onlyShow || !$formHabilitado ? 'disabled' : '' }}
                                    style="background-color: rgba(0,0,0,0.02); color: var(--text-main);"
                                    class="w-full px-3 py-2.5 text-sm font-medium border-none focus:ring-0 focus:outline-none disabled:opacity-50">
                                    <option value="">Seleccione parentesco</option>
                                    @foreach (\App\Models\FamiliarComunidad::PARENTESCOS as $claveFam => $etiquetaFam)
                                        <option value="{{ $claveFam }}">{{ $etiquetaFam }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @error('parentescoFamiliar')
                                <p class="mt-1.5 text-xs font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    @if ($titularEncontrado)
                        <div class="mt-4 rounded-xl border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50/70 dark:bg-emerald-950/20 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="w-9 h-9 rounded-lg bg-emerald-600 text-white flex items-center justify-center shrink-0">
                                    <i class="fas fa-user-check text-sm"></i>
                                </span>
                                <div>
                                    <p class="text-sm font-extrabold" style="color: var(--text-main);">
                                        {{ $titularEncontrado['nombre_completo'] }}
                                    </p>
                                    <p class="text-xs" style="color: var(--text-muted);">
                                        C.I. {{ $titularEncontrado['cedula'] }} · {{ $titularEncontrado['perfil'] }} · {{ $titularEncontrado['sede'] }}
                                    </p>
                                </div>
                            </div>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-[11px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">
                                <i class="fas fa-check-circle"></i> Titular activo verificado
                            </span>
                        </div>
                    @endif

                    <div class="mt-3 rounded-xl border px-4 py-2.5 text-xs flex items-center gap-2"
                        style="border-color: var(--border-color); color: var(--text-muted);">
                        <i class="fas fa-info-circle text-sky-500"></i>
                        @if ($isEdit && $estadoAutorizacionFamiliar)
                            <span>
                                Estado actual de autorización del vínculo:
                                <strong class="uppercase">{{ $estadoAutorizacionFamiliar }}</strong>.
                            </span>
                        @elseif (auth()->user()?->esSuperAdmin())
                            <span>Por tu rol, el vínculo familiar quedará <strong>autorizado automáticamente</strong> al guardar.</span>
                        @else
                            <span>El vínculo quedará <strong>pendiente de autorización</strong> por Bienestar Estudiantil, sin bloquear su cuenta de paciente ni la programación de citas.</span>
                        @endif
                    </div>
                </div>
            @endif

            @if (!$onlyShow)
                <div class="mt-8 pt-6 border-t flex flex-col sm:flex-row items-center justify-end gap-3"
                    style="border-color: var(--border-color);">
                    <button type="reset" wire:click="$set('formHabilitado', false)"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl border text-sm font-bold hover:bg-gray-50 dark:hover:bg-white/5 transition-all"
                        style="border-color: var(--border-color); color: var(--text-main);">
                        <i class="fas fa-undo text-xs"></i> Restablecer
                    </button>
                    <button type="submit" {{ !$formHabilitado ? 'disabled' : '' }}
                        class="w-full sm:w-auto rd-submit-btn inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl text-white font-bold text-sm shadow-md active:scale-95 transition-all bg-red-800 hover:bg-red-900 disabled:opacity-50 disabled:cursor-not-allowed">
                        <i class="fas fa-save text-xs"></i> {{ $isEdit ? 'Actualizar' : 'Registrar' }} persona
                    </button>
                </div>
            @endif
        </div>
    </form>
</div>

@script
    <script>
        $wire.on('alert', (payload) => {
            const data = Array.isArray(payload) ? (payload[0] ?? {}) : payload;

            if (typeof Swal === 'undefined') {
                alert([data.title, data.text].filter(Boolean).join('\n'));
                return;
            }

            Swal.fire({
                icon: data.type || 'info',
                title: data.title || '',
                text: data.text || '',
                confirmButtonText: 'Aceptar',
                confirmButtonColor: '#3085d6',
            });
        });

        $wire.on('confirm-reactivate', (payload) => {
            const data = Array.isArray(payload) ? (payload[0] ?? {}) : payload;

            if (typeof Swal === 'undefined') {
                if (confirm('Esta persona está inactiva. ¿Desea reactivarla?')) {
                    $wire.reactivarPersona(data.cedula);
                }
                return;
            }

            Swal.fire({
                title: 'Persona inactiva detectada',
                text: 'Esta persona está inactiva. ¿Desea reactivarla?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, reactivar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
            }).then((result) => {
                if (result.isConfirmed) {
                    $wire.reactivarPersona(data.cedula);
                }
            });
        });
    </script>
@endscript

<script>
    document.addEventListener('input', (e) => {
        if (e.target && e.target.id === 'telefono') {
            let value = e.target.value.replace(/\D/g, '').substring(0, 10);

            if (value.length > 3) {
                value = value.substring(0, 3) + ' ' + value.substring(3);
            }
            if (value.length > 7) {
                value = value.substring(0, 7) + '-' + value.substring(7);
            }

            e.target.value = value;
        }

        if (e.target && e.target.name === 'cedula') {
            let value = e.target.value.replace(/[^0-9]/g, '');
            const maxLen = e.target.maxLength > 0 ? e.target.maxLength : 10;
            if (value.length > maxLen) value = value.slice(0, maxLen);
            e.target.value = value;
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        if (window.jQuery && jQuery.fn.inputmask) {
            jQuery('[data-mask]').inputmask();
        }
    });
</script>
