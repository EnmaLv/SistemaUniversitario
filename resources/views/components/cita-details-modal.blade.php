<div id="citaDetailsModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/60 dark:bg-black/70 backdrop-blur-sm p-3 sm:p-4 transition-all duration-300">
    <div class="w-full max-w-5xl mx-auto rounded-2xl border shadow-sm overflow-hidden transform transition-all flex flex-col max-h-[90dvh]" style="background-color: var(--bg-card); border-color: var(--border-color);">
        <div class="px-4 sm:px-6 py-3.5 sm:py-4 relative border-b shrink-0" style="background-color: var(--bg-card); border-color: var(--border-color);">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-4 min-w-0">
                    <div class="flex flex-col min-w-0">
                        <span class="text-[10px] font-black uppercase tracking-wider text-red-700 dark:text-red-400">Gestión de Cita</span>
                        <h3 class="text-lg sm:text-xl font-black tracking-tight leading-tight truncate" style="color: var(--text-main);">Expediente Rápido</h3>
                    </div>
                </div>
                <button id="closeCitaModal" type="button" class="h-10 w-10 shrink-0 flex items-center justify-center rounded-xl bg-gray-100 hover:bg-rose-50 dark:bg-gray-700/60 dark:hover:bg-rose-950/40 text-gray-500 hover:text-rose-600 dark:text-gray-400 dark:hover:text-rose-400 border border-gray-200 dark:border-gray-700/60 transition-colors">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
        </div>

        <div class="p-4 sm:p-6 lg:p-8 overflow-y-auto custom-scrollbar flex-1" style="background-color: var(--bg-card);">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-8 items-start">
                <div class="lg:col-span-5 space-y-4 sm:space-y-6">
                    <div class="flex items-center gap-4 sm:gap-5 p-3.5 sm:p-4 rounded-2xl border shadow-sm" style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color);">
                        <div class="relative shrink-0">
                            <div class="flex items-center justify-center h-14 w-14 sm:h-16 sm:w-16 rounded-2xl overflow-hidden bg-red-50 dark:bg-red-950/40 text-red-700 dark:text-red-400 font-black text-xl border border-red-200 dark:border-red-800/60 shadow-sm" id="citaAvatarContainer">
                                <img id="citaAvatarImg" src="" alt="Foto de perfil" class="w-full h-full object-cover hidden">
                                <span id="citaAvatarText" class="text-red-700 dark:text-red-400 font-black text-xl">RT</span>
                            </div>
                            <div class="absolute -bottom-1 -right-1 h-4 w-4 bg-emerald-500 border-2 border-white dark:border-gray-800 rounded-full"></div>
                        </div>
                        <div class="min-w-0 flex-1">
                            <span class="px-2.5 py-1 bg-red-50 dark:bg-red-950/40 text-red-700 dark:text-red-400 border border-red-200 dark:border-red-800/60 rounded-xl text-[9px] font-black uppercase tracking-wider mb-1.5 inline-block">Paciente</span>
                            <h2 class="text-lg sm:text-2xl font-black tracking-tight leading-tight truncate" style="color: var(--text-main);" id="citaPacienteName">-</h2>
                        </div>
                    </div>

                    <div class="border rounded-2xl p-4 sm:p-6 shadow-sm relative overflow-hidden group" style="background-color: var(--bg-card); border-color: var(--border-color);">
                        <div class="absolute top-0 right-0 p-4 opacity-5 group-hover:opacity-10 transition-opacity text-gray-400 dark:text-gray-500">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12" fill="currentColor" viewBox="0 0 24 24"><path d="M14.017 21L14.017 18C14.017 16.8954 14.9124 16 16.017 16H19.017C19.5693 16 20.017 15.5523 20.017 15V9C20.017 8.44772 19.5693 8 19.017 8H16.017C15.4647 8 15.017 8.44772 15.017 9V12C15.017 12.5523 14.5693 13 14.017 13H13.017V21H14.017ZM6.017 21L6.017 18C6.017 16.8954 6.91243 16 8.017 16H11.017C11.5693 16 12.017 15.5523 12.017 15V9C12.017 8.44772 11.5693 8 11.017 8H8.017C7.46472 8 7.017 8.44772 7.017 9V12C7.017 12.5523 6.5693 13 6.017 13H5.017V21H6.017Z" /></svg>
                        </div>
                        <h4 class="text-[10px] font-black uppercase tracking-wider text-red-700 dark:text-red-400 mb-3 flex items-center gap-2">
                            <span class="h-1.5 w-1.5 rounded-full bg-red-700"></span>
                            Motivo de la consulta
                        </h4>
                        <p id="citaMotivo" class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed font-medium italic border-l-2 border-red-700 dark:border-red-500 pl-4 break-words">-</p>
                    </div>
                    <div id="citaHorarioContainer" class="hidden">
                        <a id="citaHorarioLink" href="#" target="_blank" class="flex items-center justify-center gap-2 w-full min-h-[44px] bg-gray-50 hover:bg-gray-100 text-gray-700 dark:bg-gray-800 dark:hover:bg-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-700/60 py-3 rounded-2xl font-black text-[10px] uppercase tracking-wider transition-all shadow-sm">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                            Ver Horario del Paciente
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-7 space-y-5 sm:space-y-6">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 sm:gap-3">
                        <div class="border p-3.5 sm:p-4 rounded-2xl transition-all hover:border-gray-300 dark:hover:border-gray-600 shadow-sm" style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color);">
                            <div class="text-red-700 dark:text-red-400 mb-1">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            </div>
                            <p class="text-[9px] font-black text-gray-400 dark:text-gray-500 uppercase tracking-wider mb-1">Solicitud</p>
                            <p id="citaFechaSolicitud" class="text-xs font-black" style="color: var(--text-main);">-</p>
                        </div>
                        <div class="border p-3.5 sm:p-4 rounded-2xl transition-all hover:border-gray-300 dark:hover:border-gray-600 shadow-sm" style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color);">
                            <div class="text-emerald-600 dark:text-emerald-400 mb-1">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                            </div>
                            <p class="text-[9px] font-black text-gray-400 dark:text-gray-500 uppercase tracking-wider mb-1">Cita</p>
                            <p id="citaFechaConfirmada" class="text-xs font-black" style="color: var(--text-main);">-</p>
                        </div>
                        <div class="border p-3.5 sm:p-4 rounded-2xl transition-all hover:border-gray-300 dark:hover:border-gray-600 shadow-sm" style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color);">
                            <div class="text-amber-600 dark:text-amber-400 mb-1">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" /></svg>
                            </div>
                            <p class="text-[9px] font-black text-gray-400 dark:text-gray-500 uppercase tracking-wider mb-1">Bloque</p>
                            <p id="citaBloqueConfirmado" class="text-xs font-black" style="color: var(--text-main);">En espera</p>
                        </div>
                    </div>

                    <div class="border rounded-2xl p-4 sm:p-5 space-y-4 shadow-sm" style="background-color: rgba(0,0,0,0.02); border-color: var(--border-color);">
                        <div class="flex items-center justify-between">
                            <h4 class="text-[10px] font-black uppercase tracking-wider text-gray-400 dark:text-gray-500">Prioridad de Atención</h4>
                            <div class="flex items-center gap-2 px-3 py-1 rounded-full border shadow-sm" style="background-color: var(--bg-card); border-color: var(--border-color);" id="citaPrioridadDisplay">
                                <span id="citaPrioridadDot" class="h-1.5 w-1.5 rounded-full bg-gray-400"></span>
                                <span id="citaPrioridadTexto" class="text-[9px] font-black text-gray-700 dark:text-gray-300 uppercase tracking-wider">Media</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2" id="citaPrioridadRadios">
                            @foreach($prioridadesDisponibles as $prioridad)
                                @php
                                    $nombreLower = strtolower($prioridad->nombre_pat);
                                    $colorSeleccionado = match($nombreLower) {
                                        'crítica' => 'text-rose-600 dark:text-rose-400 border-rose-500 bg-rose-50 dark:bg-rose-950/40',
                                        'alta' => 'text-amber-600 dark:text-amber-400 border-amber-500 bg-amber-50 dark:bg-amber-950/40',
                                        'media' => 'text-red-700 dark:text-red-400 border-red-600 bg-red-50 dark:bg-red-950/40',
                                        'baja' => 'text-emerald-600 dark:text-emerald-400 border-emerald-500 bg-emerald-50 dark:bg-emerald-950/40',
                                        default => 'text-red-700 dark:text-red-400 border-red-600 bg-red-50 dark:bg-red-950/40',
                                    };
                                @endphp

                                <label class="group relative min-h-[44px] flex flex-col items-center justify-center p-2.5 rounded-2xl border cursor-pointer transition-all hover:border-gray-300 dark:hover:border-gray-600 shadow-sm 
                                    has-[:checked]:{{ $colorSeleccionado }}" 
                                    style="background-color: var(--bg-card); border-color: var(--border-color);">
                                    
                                    <input type="radio" name="prioridad" value="{{ $prioridad->nombre_pat }}" class="prioridad-radio hidden">
                                    
                                    <span class="text-[10px] font-black text-gray-400 dark:text-gray-500 uppercase tracking-wider group-has-[:checked]:text-inherit">
                                        {{ $prioridad->nombre_pat }}
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center justify-end gap-2.5 sm:gap-3 pt-2">
                            <div id="prioridadMensaje" class="flex items-center justify-center sm:justify-start gap-1.5 text-[10px] font-black text-emerald-600 dark:text-emerald-400 hidden animate-pulse uppercase tracking-wider">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" /></svg>
                                Guardado
                            </div>
                            @canRoute('admin.psicologia.maestros.citas.update.prioridad')
                            <button id="guardarPrioridadBtn" class="w-full sm:w-auto min-h-[42px] flex items-center justify-center gap-2 {{ $btnClass ?? 'bg-red-800 hover:bg-red-900' }} text-white px-4 py-2 rounded-xl font-black text-[10px] uppercase tracking-wider shadow-sm transition-all active:scale-95">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" /></svg>
                                Guardar Cambios
                            </button>
                            @endcanRoute
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-6 sm:mt-8 pt-5 sm:pt-6 border-t border-gray-100 dark:border-gray-800">
                <div class="space-y-3 sm:space-y-4">
                    <div class="flex items-center gap-2">
                        <div class="h-4 w-1 bg-red-800 rounded-full"></div>
                        <h4 class="text-[10px] font-black uppercase tracking-wider text-gray-400 dark:text-gray-500">Bloques Sugeridos por el Paciente</h4>
                    </div>
                    <div id="citaBloquesSugeridos" class="flex flex-wrap gap-2 min-h-[32px]"></div>
                </div>
            </div>

            <div class="mt-5 sm:mt-6 pt-5 sm:pt-6 border-t border-gray-100 dark:border-gray-800 space-y-4">
                <div class="flex items-center gap-2">
                    <div class="h-4 w-1 bg-red-800 rounded-full"></div>
                    <h4 class="text-[10px] font-black uppercase tracking-wider text-gray-400 dark:text-gray-500">Propuestas de Cambio de Horario</h4>
                </div>
                
                <div id="citaPropuestaInfo" class="p-4 rounded-2xl border bg-gray-50 dark:bg-gray-800/50 text-gray-700 dark:text-gray-300 hidden text-xs font-semibold" style="border-color: var(--border-color);">
                </div>

                <div id="citaPropuestaAcciones" class="flex flex-col sm:flex-row gap-2 hidden">
                    @canRoute('admin.psicologia.maestros.citas.enviar_propuesta')
                    <button type="button" id="enviarPropuestaBtn" class="w-full sm:w-auto min-h-[42px] flex items-center justify-center gap-2 {{ $btnClass ?? 'bg-red-800 hover:bg-red-900' }} text-white px-5 py-2.5 rounded-xl font-black text-[10px] uppercase tracking-wider shadow-sm transition-all active:scale-95">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                        Enviar propuesta al paciente
                    </button>
                    @endcanRoute
                </div>
            </div>
        </div>
    </div>
</div>