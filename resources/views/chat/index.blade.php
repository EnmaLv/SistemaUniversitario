<x-app-layout>
    @include('components.alert')

    <div class="w-full flex-1 min-h-0 h-full flex overflow-hidden"
        x-data="chatComponent"
        style="background-color: var(--bg-card);">

        <aside class="flex-col h-full shrink-0 border-r"
            :class="(selectedContact && mobileChatOpen) ? 'hidden md:flex md:w-80 lg:w-96' : 'w-full md:w-80 lg:w-96 flex'"
            style="background-color: var(--bg-card); border-color: var(--border-color);">

            <div class="px-4 sm:px-5 pt-4 pb-3 border-b" style="border-color: var(--border-color);">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <h1 class="text-2xl font-black tracking-tight" style="color: var(--text-main);">
                        Chats
                    </h1>

                    @if ($esStaff)
                        <div class="flex items-center gap-1.5">
                            <button type="button"
                                @click="showStaffFilters = !showStaffFilters"
                                class="min-h-[40px] min-w-[40px] px-2.5 py-2 rounded-xl border text-xs font-bold transition-colors flex items-center justify-center gap-1.5"
                                :class="hasActiveStaffFilters || showStaffFilters
                                    ? 'bg-red-50 dark:bg-red-950/40 text-red-700 dark:text-red-300 border-red-300 dark:border-red-800'
                                    : 'hover:bg-gray-100 dark:hover:bg-gray-800'"
                                style="border-color: var(--border-color); color: var(--text-main);"
                                title="Filtrar por Sede, Módulo, Perfil o Rol">
                                <i class="fas fa-sliders-h text-xs"></i>
                                <span x-show="hasActiveStaffFilters" class="w-2 h-2 rounded-full bg-red-600"></span>
                            </button>

                            <button type="button"
                                @click="openCreateGroupModal()"
                                class="min-h-[40px] px-3 py-2 bg-red-800 hover:bg-red-900 text-white rounded-xl font-extrabold text-xs transition-all flex items-center gap-1.5 shadow-sm">
                                <i class="fas fa-users"></i>
                                <span>Nuevo grupo</span>
                            </button>
                        </div>
                    @endif
                </div>

                <div class="relative">
                    <input
                        type="text"
                        x-model="searchQuery"
                        placeholder="{{ $esStaff ? 'Buscar por nombre, cédula, área o sede...' : 'Buscar en mis conversaciones...' }}"
                        class="w-full min-h-[42px] pl-10 pr-4 py-2 rounded-full border text-base sm:text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-500 transition-all placeholder-gray-400"
                        style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);">
                    <i class="fas fa-search text-xs absolute left-3.5 top-1/2 -translate-y-1/2" style="color: var(--text-muted);"></i>
                </div>

                @if ($esStaff)
                    <div x-show="showStaffFilters" x-collapse x-cloak class="mt-3 pt-3 border-t space-y-2"
                        style="border-color: var(--border-color);">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <select x-model="staffFilters.sed_id" @change="onStaffFilterChange()"
                                class="w-full min-h-[40px] rounded-xl border px-2.5 py-2 sm:py-1.5 text-sm sm:text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-red-500/30"
                                style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);">
                                <option value="">Todas las Sedes</option>
                                @foreach ($sedes as $sede)
                                    <option value="{{ $sede->id_sed }}">{{ $sede->nombre_sed }}</option>
                                @endforeach
                            </select>

                            <select x-model="staffFilters.mod_id" @change="onStaffFilterChange()"
                                class="w-full min-h-[40px] rounded-xl border px-2.5 py-2 sm:py-1.5 text-sm sm:text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-red-500/30"
                                style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);">
                                <option value="">Todos los Módulos</option>
                                @foreach ($modulos as $modulo)
                                    <option value="{{ $modulo->id_mod }}">{{ $modulo->nombre_mod }}</option>
                                @endforeach
                            </select>

                            <select x-model="staffFilters.perfil_id" @change="onStaffFilterChange()"
                                class="w-full min-h-[40px] rounded-xl border px-2.5 py-2 sm:py-1.5 text-sm sm:text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-red-500/30"
                                style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);">
                                <option value="">Todos los Perfiles</option>
                                @foreach ($perfiles as $perfil)
                                    <option value="{{ $perfil->id_perfil }}">{{ $perfil->nombre_perfil }}</option>
                                @endforeach
                            </select>

                            <select x-model="staffFilters.rol_id" @change="onStaffFilterChange()"
                                class="w-full min-h-[40px] rounded-xl border px-2.5 py-2 sm:py-1.5 text-sm sm:text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-red-500/30"
                                style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);">
                                <option value="">Todos los Roles</option>
                                @foreach ($roles as $rol)
                                    <option value="{{ $rol->id_rol }}">{{ $rol->nombre_rol }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex items-center justify-between" x-show="hasActiveStaffFilters">
                            <span class="text-[11px] font-semibold" style="color: var(--text-muted);">
                                Filtros activos en directorio
                            </span>
                            <button type="button" @click="clearStaffFilters()"
                                class="min-h-[36px] px-2 text-[11px] font-bold text-red-700 dark:text-red-400 hover:underline">
                                <i class="fas fa-times mr-1"></i>Limpiar filtros
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            <div class="px-4 sm:px-5 pt-2.5 flex gap-2 mb-2 overflow-x-auto no-scrollbar shrink-0">
                <button type="button" @click="filter = 'todos'"
                    :class="filter === 'todos'
                        ? 'bg-red-50 dark:bg-red-950/40 text-red-700 dark:text-red-400 border-red-200 dark:border-red-800/60'
                        : 'border-transparent text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800'"
                    class="px-3.5 py-1.5 rounded-full text-xs font-bold transition whitespace-nowrap border">
                    Todos
                </button>
                <button type="button" @click="filter = 'no_leidos'"
                    :class="filter === 'no_leidos'
                        ? 'bg-red-50 dark:bg-red-950/40 text-red-700 dark:text-red-400 border-red-200 dark:border-red-800/60'
                        : 'border-transparent text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800'"
                    class="px-3.5 py-1.5 rounded-full text-xs font-bold transition whitespace-nowrap border">
                    No leídos
                </button>
                @if ($esStaff)
                    <button type="button" @click="filter = 'grupos'"
                        :class="filter === 'grupos'
                            ? 'bg-red-50 dark:bg-red-950/40 text-red-700 dark:text-red-400 border-red-200 dark:border-red-800/60'
                            : 'border-transparent text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800'"
                        class="px-3.5 py-1.5 rounded-full text-xs font-bold transition whitespace-nowrap border flex items-center gap-1">
                        <i class="fas fa-users text-[10px]"></i>
                        <span>Grupos</span>
                    </button>
                @endif
            </div>

            <div class="flex-1 overflow-y-auto px-2 pb-3 custom-scrollbar">
                <template x-for="contact in allVisibleContacts" :key="contact.uid">
                    <button type="button" @click="selectContact(contact)"
                        class="w-full flex items-center gap-3 p-2.5 rounded-2xl cursor-pointer transition-all duration-150 text-left group"
                        :class="selectedContact && selectedContact.uid === contact.uid
                            ? 'bg-red-50 dark:bg-red-950/30'
                            : 'hover:bg-red-50/60 dark:hover:bg-red-950/20'">

                        <div class="relative shrink-0">
                            <template x-if="contact.es_grupo">
                                <div class="w-12 h-12 rounded-full bg-gradient-to-br from-red-700 to-red-900 text-white flex items-center justify-center font-black text-sm shadow-sm ring-2 transition-all group-hover:scale-105"
                                    :class="selectedContact && selectedContact.uid === contact.uid
                                        ? 'ring-red-300 dark:ring-red-800'
                                        : 'ring-red-200/40 dark:ring-red-900/40'">
                                    <i class="fas fa-users text-base"></i>
                                </div>
                            </template>
                            <template x-if="!contact.es_grupo">
                                <div class="w-12 h-12 rounded-full bg-gradient-to-br from-red-600 to-red-800 text-white flex items-center justify-center font-black text-sm shadow-sm ring-2 transition-all group-hover:scale-105"
                                    :class="selectedContact && selectedContact.uid === contact.uid
                                        ? 'ring-red-300 dark:ring-red-800'
                                        : 'ring-red-200/40 dark:ring-red-900/40'"
                                    x-text="contact.avatar"></div>
                            </template>

                            <span x-show="contact.unreadCount > 0"
                                class="absolute -bottom-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 flex items-center justify-center bg-red-600 text-white text-[10px] font-bold rounded-full border-2 shadow-sm"
                                style="border-color: var(--bg-card);"
                                x-text="contact.unreadCount > 99 ? '99+' : contact.unreadCount"></span>
                        </div>

                        <div class="flex-1 min-w-0">
                            <div class="flex items-baseline justify-between gap-2">
                                <h4 class="font-bold text-[14px] truncate" style="color: var(--text-main);"
                                    x-text="contact.name"></h4>
                                <span class="text-[10px] font-semibold shrink-0" style="color: var(--text-muted);" x-text="contact.time"></span>
                            </div>

                            <div x-show="contact.etiqueta_identidad" class="mt-0.5 mb-0.5">
                                <span class="inline-block max-w-full truncate rounded-md px-1.5 py-0.5 text-[10px] font-semibold border"
                                    :class="contact.es_grupo
                                        ? 'bg-amber-50 dark:bg-amber-950/30 text-amber-800 dark:text-amber-300 border-amber-200/70 dark:border-amber-800/50'
                                        : 'bg-gray-100 dark:bg-gray-800/70 text-gray-600 dark:text-gray-300 border-gray-200/70 dark:border-gray-700/60'"
                                    x-text="contact.etiqueta_identidad"></span>
                            </div>

                            <p class="text-[12px] truncate leading-snug"
                                :class="(contact.unreadCount || 0) > 0
                                    ? 'font-bold text-gray-900 dark:text-gray-100'
                                    : 'font-medium text-gray-500 dark:text-gray-400'"
                                x-text="contact.lastMessage"></p>
                        </div>
                    </button>
                </template>

                <template x-if="allVisibleContacts.length === 0 && !isLoading && !isSearchingUsers">
                    <div class="flex flex-col items-center justify-center py-14 px-6 text-center">
                        <div class="w-14 h-14 rounded-full bg-red-50 dark:bg-red-950/30 text-red-600 flex items-center justify-center mb-3">
                            <i class="fas fa-comments text-xl"></i>
                        </div>
                        <p class="text-sm font-bold" style="color: var(--text-main);">
                            <span x-show="searchQuery">Sin resultados para "<span x-text="searchQuery"></span>"</span>
                            <span x-show="!searchQuery">Sin conversaciones</span>
                        </p>
                        <p class="text-xs mt-1" style="color: var(--text-muted);"
                            x-show="searchQuery && searchQuery.length >= 2">
                            Solo se muestran personas o grupos autorizados.
                        </p>
                    </div>
                </template>

                <template x-if="isSearchingUsers">
                    <div class="flex items-center justify-center py-6">
                        <div class="w-4 h-4 border-2 border-red-200 border-t-red-700 rounded-full animate-spin"></div>
                    </div>
                </template>
            </div>
        </aside>

        <main class="flex-1 overflow-hidden relative"
            :class="(selectedContact && mobileChatOpen) ? 'w-full flex flex-col h-full' : 'hidden md:flex md:flex-1 flex-col'"
            style="background-color: rgba(0,0,0,0.015);">

            <template x-if="selectedContact">
                <div class="flex-1 flex flex-col h-full min-w-0">

                    <header class="h-16 px-3 sm:px-5 border-b flex items-center justify-between gap-2 shrink-0 backdrop-blur-sm z-10"
                        style="background-color: var(--bg-card); border-color: var(--border-color);">
                        <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                            <button type="button"
                                @click="mobileChatOpen = false; activeTouchMessageId = null"
                                class="md:hidden relative w-10 h-10 -ml-1 rounded-full flex items-center justify-center shrink-0 hover:bg-red-50 dark:hover:bg-red-950/30 transition-colors active:scale-95"
                                style="color: var(--text-main);"
                                title="Volver a la lista de chats">
                                <i class="fas fa-arrow-left text-base"></i>
                                <span x-show="otherUnreadCount > 0"
                                    class="absolute top-0.5 right-0.5 min-w-[16px] h-[16px] px-1 flex items-center justify-center bg-red-600 text-white text-[9px] font-bold rounded-full shadow-sm"
                                    x-text="otherUnreadCount > 99 ? '99+' : otherUnreadCount"></span>
                            </button>
                            <div class="relative w-10 h-10 shrink-0">
                                <template x-if="selectedContact.es_grupo">
                                    <div class="w-10 h-10 rounded-full bg-gradient-to-br from-red-700 to-red-900 text-white flex items-center justify-center font-black text-sm ring-2 ring-red-100 dark:ring-red-950/40">
                                        <i class="fas fa-users"></i>
                                    </div>
                                </template>
                                <template x-if="!selectedContact.es_grupo">
                                    <div class="w-10 h-10 rounded-full bg-gradient-to-br from-red-600 to-red-800 text-white flex items-center justify-center font-black text-sm ring-2 ring-red-100 dark:ring-red-950/40"
                                        x-text="selectedContact.avatar"></div>
                                </template>
                            </div>
                            <div class="min-w-0">
                                <h2 class="font-extrabold text-[15px] leading-tight truncate"
                                    style="color: var(--text-main);" x-text="selectedContact.name"></h2>
                                <p class="text-[11px] font-semibold leading-tight truncate" style="color: var(--text-muted);"
                                    x-text="selectedContact.etiqueta_identidad || (selectedContact.es_grupo ? 'Grupo de trabajo' : 'Conversación privada')"></p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <template x-if="selectedContact.es_grupo">
                                <button type="button"
                                    @click="openGroupMembersModal()"
                                    class="min-h-[40px] px-2.5 sm:px-3 py-1.5 rounded-xl border text-xs font-bold flex items-center gap-1.5 hover:bg-red-50 hover:text-red-700 dark:hover:bg-red-950/30 transition-colors"
                                    style="border-color: var(--border-color); color: var(--text-main);"
                                    title="Ver integrantes del grupo">
                                    <i class="fas fa-user-friends text-xs"></i>
                                    <span class="hidden sm:inline" x-text="(groupParticipants.length || selectedContact.participantes_count || 0) + ' miembros'"></span>
                                    <span class="sm:hidden" x-text="groupParticipants.length || selectedContact.participantes_count || 0"></span>
                                </button>
                            </template>
                        </div>
                    </header>

                    <div class="flex-1 overflow-y-auto px-4 md:px-8 py-6 no-scrollbar" id="messages-container">

                        <div class="flex flex-col items-center py-6 mb-4">
                            <template x-if="selectedContact.es_grupo">
                                <div class="w-16 h-16 rounded-full bg-gradient-to-br from-red-700 to-red-900 flex items-center justify-center text-white text-2xl font-black mb-2 shadow-lg ring-4 ring-red-50 dark:ring-red-950/20">
                                    <i class="fas fa-users"></i>
                                </div>
                            </template>
                            <template x-if="!selectedContact.es_grupo">
                                <div class="w-16 h-16 rounded-full bg-gradient-to-br from-red-600 to-red-800 flex items-center justify-center text-white text-xl font-black mb-2 shadow-lg ring-4 ring-red-50 dark:ring-red-950/20"
                                    x-text="selectedContact.avatar"></div>
                            </template>
                            <h3 class="text-lg font-black mt-1" style="color: var(--text-main);"
                                x-text="selectedContact.name"></h3>
                            <p x-show="selectedContact.etiqueta_identidad"
                                class="text-xs font-semibold mt-1 text-center" style="color: var(--text-muted);"
                                x-text="selectedContact.etiqueta_identidad"></p>
                            <p class="text-[12px] mt-1 text-center max-w-md" style="color: var(--text-muted);">
                                <span x-show="selectedContact.es_grupo"
                                    x-text="selectedContact.descripcion_grupo || 'Espacio grupal institucional. Todos los integrantes pueden leer los mensajes enviados aquí.'"></span>
                                <span x-show="!selectedContact.es_grupo">
                                    Has iniciado una conversación privada. Los mensajes son privados y seguros.
                                </span>
                            </p>
                        </div>

                        <div x-show="isLoading" class="flex items-center justify-center py-4">
                            <div class="flex items-center gap-2 px-3 py-1.5 rounded-full border"
                                style="background-color: var(--bg-card); border-color: var(--border-color);">
                                <div class="w-3 h-3 border-2 border-red-200 border-t-red-700 rounded-full animate-spin"></div>
                                <span class="text-[11px] font-bold uppercase tracking-wider" style="color: var(--text-muted);">Cargando</span>
                            </div>
                        </div>

                        <div class="space-y-3 max-w-4xl mx-auto">
                            <template x-for="msg in messages" :key="msg.client_id || msg.id">
                                <div>
                                    <template x-if="!msg.is_mine">
                                        <div class="flex items-start gap-2">
                                            <div class="w-8 h-8 rounded-full bg-gradient-to-br from-red-600 to-red-800 shrink-0 flex items-center justify-center text-[10px] font-black text-white shadow-sm"
                                                x-text="selectedContact.es_grupo ? (msg.sender_avatar || 'US') : selectedContact.avatar"></div>

                                            <div class="flex flex-col items-start gap-1 max-w-[85%] sm:max-w-[72%] min-w-0">
                                                <div class="max-w-full px-4 py-2.5 rounded-3xl rounded-bl-md text-[14px] leading-relaxed break-words"
                                                    style="background-color: var(--bg-card); border: 1px solid var(--border-color); color: var(--text-main);">
                                                    <template x-if="selectedContact.es_grupo && msg.sender_name">
                                                        <div class="flex flex-wrap items-center gap-1.5 mb-1 pb-1 border-b text-[11px]"
                                                            style="border-color: var(--border-color);">
                                                            <span class="font-extrabold text-red-700 dark:text-red-400" x-text="msg.sender_name"></span>
                                                            <span x-show="msg.sender_rol" class="font-semibold" style="color: var(--text-muted);"
                                                                x-text="'· ' + msg.sender_rol"></span>
                                                        </div>
                                                    </template>
                                                    <template x-if="msg.is_deleted">
                                                        <span class="italic opacity-65 flex items-center gap-1.5 text-[13px]">
                                                            <i class="fas fa-ban text-xs"></i>
                                                            <span>Este mensaje fue eliminado</span>
                                                        </span>
                                                    </template>
                                                    <template x-if="!msg.is_deleted">
                                                        <span x-text="msg.body"></span>
                                                    </template>
                                                </div>
                                                <div class="flex items-center gap-1.5 ml-1 text-[10px] font-semibold" style="color: var(--text-muted);">
                                                    <span x-text="msg.time"></span>
                                                    <span x-show="msg.is_edited && !msg.is_deleted" class="italic opacity-80">· Editado</span>
                                                </div>
                                            </div>
                                        </div>
                                    </template>

                                    <template x-if="msg.is_mine">
                                        <div class="flex flex-col items-end gap-1 group/msg">
                                            <div class="flex items-center justify-end gap-1.5 w-full">
                                                <div x-show="!msg.is_deleted && msg.status !== 'sending' && msg.status !== 'failed' && editingMessageId !== msg.id"
                                                    :class="activeTouchMessageId === msg.id ? 'opacity-100' : 'opacity-0 group-hover/msg:opacity-100 focus-within:opacity-100'"
                                                    class="transition-opacity flex items-center gap-1 shrink-0">
                                                    <button type="button" @click="startEditMessage(msg); activeTouchMessageId = null"
                                                        class="w-9 h-9 sm:w-7 sm:h-7 rounded-full flex items-center justify-center text-gray-400 hover:text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-950/30 transition-colors"
                                                        title="Editar mensaje">
                                                        <i class="fas fa-pen text-xs sm:text-[11px]"></i>
                                                    </button>
                                                    <button type="button" @click="deleteMessage(msg); activeTouchMessageId = null"
                                                        class="w-9 h-9 sm:w-7 sm:h-7 rounded-full flex items-center justify-center text-gray-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition-colors"
                                                        title="Eliminar mensaje">
                                                        <i class="fas fa-trash text-xs sm:text-[11px]"></i>
                                                    </button>
                                                </div>

                                                <div @click="if (!msg.is_deleted && msg.status !== 'sending' && msg.status !== 'failed' && editingMessageId !== msg.id) activeTouchMessageId = (activeTouchMessageId === msg.id ? null : msg.id)"
                                                    class="max-w-[85%] sm:max-w-[72%] px-4 py-2.5 rounded-3xl rounded-br-md text-[14px] leading-relaxed break-words shadow-md transition-opacity cursor-pointer sm:cursor-default"
                                                    :class="msg.is_deleted
                                                        ? 'bg-gray-200 dark:bg-gray-800 text-gray-500 dark:text-gray-400 shadow-none border border-gray-300 dark:border-gray-700'
                                                        : (msg.status === 'sending'
                                                            ? 'bg-gradient-to-br from-red-700/80 to-red-900/80 text-white shadow-red-900/10'
                                                            : 'bg-gradient-to-br from-red-700 to-red-900 text-white shadow-red-900/15')">

                                                    <template x-if="editingMessageId === msg.id">
                                                        <div class="space-y-2 min-w-[200px] sm:min-w-[220px]" @click.stop>
                                                            <input type="text" x-model="editingText"
                                                                @keydown.enter.prevent="saveEditMessage(msg)"
                                                                @keydown.escape.prevent="cancelEditMessage()"
                                                                class="w-full rounded-xl px-3 py-2 sm:py-1.5 text-base sm:text-sm bg-white/95 text-gray-900 border border-white/40 focus:outline-none">
                                                            <div class="flex items-center justify-end gap-1.5 text-[11px] font-bold">
                                                                <button type="button" @click="cancelEditMessage()"
                                                                    class="min-h-[34px] px-3 py-1 rounded-lg bg-black/20 hover:bg-black/30 text-white">
                                                                    Cancelar
                                                                </button>
                                                                <button type="button" @click="saveEditMessage(msg)" :disabled="isSavingEdit"
                                                                    class="min-h-[34px] px-3 py-1 rounded-lg bg-white text-red-900 hover:bg-gray-100 disabled:opacity-60">
                                                                    <span x-show="!isSavingEdit">Guardar</span>
                                                                    <span x-show="isSavingEdit">Guardando...</span>
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </template>

                                                    <template x-if="editingMessageId !== msg.id && msg.is_deleted">
                                                        <span class="italic flex items-center gap-1.5 text-[13px]">
                                                            <i class="fas fa-ban text-xs"></i>
                                                            <span>Este mensaje fue eliminado</span>
                                                        </span>
                                                    </template>

                                                    <template x-if="editingMessageId !== msg.id && !msg.is_deleted">
                                                        <span x-text="msg.body"></span>
                                                    </template>
                                                </div>
                                            </div>

                                            <div class="flex items-center gap-1.5 mr-1 text-[10px] font-semibold" style="color: var(--text-muted);">
                                                <span x-show="msg.is_edited && !msg.is_deleted" class="italic opacity-80">Editado ·</span>
                                                <span x-text="msg.time"></span>

                                                <template x-if="msg.status === 'sending'">
                                                    <span class="inline-flex items-center gap-1 text-amber-600 dark:text-amber-400">
                                                        <i class="far fa-clock text-[10px]"></i>
                                                        <span>Enviando...</span>
                                                    </span>
                                                </template>

                                                <template x-if="msg.status === 'sent'">
                                                    <span class="inline-flex items-center text-gray-400" title="Enviado">
                                                        <i class="fas fa-check text-[10px]"></i>
                                                    </span>
                                                </template>

                                                <template x-if="msg.status === 'read'">
                                                    <span class="inline-flex items-center text-emerald-500" title="Leído">
                                                        <i class="fas fa-check-double text-[10px]"></i>
                                                    </span>
                                                </template>

                                                <template x-if="msg.status === 'failed'">
                                                    <span class="inline-flex items-center gap-1.5 text-rose-600">
                                                        <i class="fas fa-exclamation-circle text-[10px]"></i>
                                                        <span>Error al enviar</span>
                                                        <button type="button" @click="retrySendMessage(msg)"
                                                            class="underline font-extrabold hover:text-rose-700">
                                                            Reintentar
                                                        </button>
                                                    </span>
                                                </template>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="px-3 sm:px-4 md:px-8 pt-3 pb-[max(0.65rem,env(safe-area-inset-bottom))] border-t shrink-0"
                        style="background-color: var(--bg-card); border-color: var(--border-color);">
                        <div class="flex items-end gap-2 max-w-4xl mx-auto">
                            <div class="flex-1 relative" @click.outside="showEmojiPicker = false">
                                <div x-show="showEmojiPicker"
                                    x-transition.opacity.duration.150ms
                                    x-cloak
                                    class="absolute bottom-full mb-2 right-0 w-[min(300px,calc(100vw-2rem))] rounded-2xl border shadow-xl p-3 z-50"
                                    style="background-color: var(--bg-card); border-color: var(--border-color);">
                                    <div class="text-[10px] font-black uppercase tracking-wider mb-2 px-1" style="color: var(--text-muted);">Emojis frecuentes</div>
                                    <div class="grid grid-cols-8 gap-0.5 max-h-52 overflow-y-auto custom-scrollbar">
                                        <template x-for="emoji in ['😀','😁','😂','🤣','😃','😄','😅','😆','😉','😊','😋','😎','😍','😘','🥰','😗','🙂','🤗','🤩','🤔','🤨','😐','😑','😶','🙄','😏','😣','😥','😮','🤐','😯','😪','😫','🥱','😴','😌','😛','😜','🤪','😝','🤤','😒','😓','😔','😕','🙃','🤑','😲','🙁','😖','😞','😟','😤','😢','😭','😦','😧','😨','😩','🤯','😬','😰','😱','🥵','🥶','😳','😵','🥴','😠','😡','🤬','😷','🤒','🤕','🤢','🤮','🤧','😇','🥳','🥺','🤠','🤡','🤥','🤫','🤭','🧐','🤓','😈','👿','👍','👎','👏','🙌','🙏','💪','👌','✌️','🤞','❤️','🧡','💛','💚','💙','💜','🖤','💔','💯','🔥','✨','⭐','🌟','🎉','🎊','🎁','☀️','🌙','⚡','💧','🌸','🌺','🌻','🍀']"
                                            :key="emoji">
                                            <button type="button"
                                                @click="insertEmoji(emoji)"
                                                class="w-8 h-8 flex items-center justify-center text-lg rounded-lg hover:bg-red-50 dark:hover:bg-red-950/40 transition-colors active:scale-90"
                                                x-text="emoji"></button>
                                        </template>
                                    </div>
                                </div>

                                <input type="text" x-model="newMessage" @keydown.enter="sendMessage"
                                    placeholder="Escribe un mensaje..."
                                    class="w-full min-h-[44px] rounded-3xl border py-2.5 pl-4 pr-12 text-base sm:text-sm font-medium focus:outline-none focus:ring-2 focus:ring-red-500/30 focus:border-red-500 transition-all placeholder-gray-400"
                                    style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);">

                                <button type="button"
                                    @click="showEmojiPicker = !showEmojiPicker"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full flex items-center justify-center transition-colors"
                                    :class="showEmojiPicker ? 'text-red-600 bg-red-50 dark:bg-red-950/30' : 'text-gray-400 hover:text-red-600'"
                                    title="Emojis">
                                    <i class="far fa-smile text-lg"></i>
                                </button>
                            </div>

                            <button type="button" @click="sendMessage"
                                class="w-11 h-11 rounded-full flex items-center justify-center transition-all active:scale-95 shrink-0"
                                :class="newMessage.trim() === ''
                                    ? 'bg-gray-200 dark:bg-gray-700 text-gray-400 cursor-not-allowed'
                                    : 'bg-red-800 hover:bg-red-900 text-white shadow-md shadow-red-900/25'">
                                <i class="fas fa-paper-plane text-sm"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </template>

            <template x-if="!selectedContact">
                <div class="flex-1 flex flex-col items-center justify-center text-center p-6">
                    <div class="w-24 h-24 rounded-full flex items-center justify-center mb-6 bg-gradient-to-br from-red-50 to-red-100 dark:from-red-950/40 dark:to-red-900/20 text-red-700 shadow-lg ring-4 ring-red-100/50 dark:ring-red-950/20">
                        <i class="fas fa-comments text-4xl"></i>
                    </div>

                    <h2 class="text-2xl font-black tracking-tight mb-2" style="color: var(--text-main);">
                        Tus mensajes
                    </h2>
                    <p class="text-sm max-w-md leading-relaxed" style="color: var(--text-muted);">
                        Selecciona una conversación o grupo de la lista para chatear.
                    </p>

                    <div class="mt-8 flex items-center gap-6 text-xs font-semibold" style="color: var(--text-muted);">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            Comunicación institucional segura
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-red-600"></span>
                            Identificación por Sede y Área
                        </div>
                    </div>
                </div>
            </template>
        </main>

        @if ($esStaff)
            <div x-show="showCreateGroupModal" x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-black/50 backdrop-blur-sm">
                <div @click.outside="showCreateGroupModal = false"
                    class="w-full max-w-2xl rounded-2xl border shadow-2xl overflow-hidden flex flex-col max-h-[88dvh]"
                    style="background-color: var(--bg-card); border-color: var(--border-color);">

                    <div class="px-4 sm:px-6 py-3.5 sm:py-4 border-b flex items-center justify-between shrink-0" style="border-color: var(--border-color);">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-9 h-9 rounded-xl bg-red-800 text-white flex items-center justify-center shrink-0">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-base font-black truncate" style="color: var(--text-main);">Crear grupo de chat</h3>
                                <p class="text-xs truncate" style="color: var(--text-muted);">Filtra por sede, módulo, perfil o rol para agregar integrantes.</p>
                            </div>
                        </div>
                        <button type="button" @click="showCreateGroupModal = false"
                            class="w-10 h-10 rounded-xl flex items-center justify-center hover:bg-gray-100 dark:hover:bg-gray-800 shrink-0"
                            style="color: var(--text-muted);">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>

                    <div class="p-4 sm:p-6 overflow-y-auto custom-scrollbar space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold mb-1" style="color: var(--text-main);">
                                    Nombre del grupo <span class="text-red-600">*</span>
                                </label>
                                <input type="text" x-model="groupForm.nombre_grupo" maxlength="120"
                                    placeholder="Ej. Bienestar Estudiantil Acarigua"
                                    class="w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-500/30"
                                    style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);">
                            </div>

                            <div>
                                <label class="block text-xs font-bold mb-1" style="color: var(--text-main);">Tipo de grupo</label>
                                <select x-model="groupForm.tipo_grupo"
                                    class="w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-500/30"
                                    style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);">
                                    <option value="bienestar">Bienestar Estudiantil</option>
                                    <option value="psicologos">Psicólogos</option>
                                    <option value="coordinadores">Coordinadores</option>
                                    <option value="administrativos">Administrativos</option>
                                    <option value="docentes">Docentes</option>
                                    <option value="estudiantes">Estudiantes</option>
                                    <option value="mixto">Mixto</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold mb-1" style="color: var(--text-main);">Sede (opcional)</label>
                                <select x-model="groupForm.sed_id"
                                    class="w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-500/30"
                                    style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);">
                                    <option value="">Todas / Institucional</option>
                                    @foreach ($sedes as $sede)
                                        <option value="{{ $sede->id_sed }}">{{ $sede->nombre_sed }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold mb-1" style="color: var(--text-main);">Módulo / Área (opcional)</label>
                                <select x-model="groupForm.mod_id"
                                    class="w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-500/30"
                                    style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);">
                                    <option value="">General</option>
                                    @foreach ($modulos as $modulo)
                                        <option value="{{ $modulo->id_mod }}">{{ $modulo->nombre_mod }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold mb-1" style="color: var(--text-main);">Descripción (opcional)</label>
                            <input type="text" x-model="groupForm.descripcion_grupo" maxlength="255"
                                placeholder="Propósito o tema del grupo..."
                                class="w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-500/30"
                                style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);">
                        </div>

                        <div class="pt-2 border-t" style="border-color: var(--border-color);">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-extrabold uppercase tracking-wider" style="color: var(--text-main);">
                                    Integrantes seleccionados (<span x-text="groupForm.miembros.length"></span>)
                                </span>
                                <button type="button" x-show="groupForm.miembros.length > 0"
                                    @click="groupForm.miembros = []"
                                    class="text-xs font-bold text-red-700 dark:text-red-400 hover:underline">
                                    Limpiar selección
                                </button>
                            </div>

                            <div class="flex flex-wrap gap-1.5 mb-3" x-show="groupForm.miembros.length > 0">
                                <template x-for="m in groupForm.miembros" :key="m.id">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-red-50 dark:bg-red-950/40 text-red-800 dark:text-red-300 border border-red-200 dark:border-red-800">
                                        <span x-text="m.name"></span>
                                        <button type="button" @click="toggleGroupMember(m)" class="hover:text-red-600">
                                            <i class="fas fa-times text-[10px]"></i>
                                        </button>
                                    </span>
                                </template>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-2 mb-2">
                                <input type="text" x-model="groupSearch.q" @input.debounce.300ms="searchUsersForGroup()"
                                    placeholder="Buscar nombre o cédula..."
                                    class="sm:col-span-2 min-h-[40px] rounded-xl border px-3 py-2 sm:py-1.5 text-sm sm:text-xs focus:outline-none focus:ring-2 focus:ring-red-500/30"
                                    style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);">

                                <select x-model="groupSearch.sed_id" @change="searchUsersForGroup()"
                                    class="min-h-[40px] rounded-xl border px-2 py-2 sm:py-1.5 text-sm sm:text-xs"
                                    style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);">
                                    <option value="">Sede</option>
                                    @foreach ($sedes as $sede)
                                        <option value="{{ $sede->id_sed }}">{{ $sede->nombre_sed }}</option>
                                    @endforeach
                                </select>

                                <select x-model="groupSearch.mod_id" @change="searchUsersForGroup()"
                                    class="min-h-[40px] rounded-xl border px-2 py-2 sm:py-1.5 text-sm sm:text-xs"
                                    style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);">
                                    <option value="">Módulo</option>
                                    @foreach ($modulos as $modulo)
                                        <option value="{{ $modulo->id_mod }}">{{ $modulo->nombre_mod }}</option>
                                    @endforeach
                                </select>

                                <select x-model="groupSearch.rol_id" @change="searchUsersForGroup()"
                                    class="min-h-[40px] rounded-xl border px-2 py-2 sm:py-1.5 text-sm sm:text-xs"
                                    style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);">
                                    <option value="">Rol</option>
                                    @foreach ($roles as $rol)
                                        <option value="{{ $rol->id_rol }}">{{ $rol->nombre_rol }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 mb-2">
                                <select x-model="groupSearch.perfil_id" @change="searchUsersForGroup()"
                                    class="min-h-[40px] rounded-xl border px-2 py-2 sm:py-1.5 text-sm sm:text-xs"
                                    style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);">
                                    <option value="">Todos los perfiles</option>
                                    @foreach ($perfiles as $perfil)
                                        <option value="{{ $perfil->id_perfil }}">{{ $perfil->nombre_perfil }}</option>
                                    @endforeach
                                </select>

                                <button type="button"
                                    @click="selectAllFilteredForGroup()"
                                    x-show="groupSearchResults.length > 0"
                                    class="min-h-[40px] px-3 py-1.5 rounded-xl border text-xs font-bold flex items-center justify-center gap-1.5 hover:bg-red-50 dark:hover:bg-red-950/30 text-red-800 dark:text-red-300"
                                    style="border-color: var(--border-color);">
                                    <i class="fas fa-check-double"></i>
                                    <span>Seleccionar todos los filtrados (<span x-text="groupSearchResults.length"></span>)</span>
                                </button>
                            </div>

                            <div class="max-h-52 overflow-y-auto custom-scrollbar rounded-xl border divide-y"
                                style="border-color: var(--border-color);">
                                <template x-if="isSearchingGroupUsers">
                                    <div class="py-6 text-center text-xs" style="color: var(--text-muted);">
                                        <i class="fas fa-spinner fa-spin mr-1"></i> Buscando usuarios...
                                    </div>
                                </template>

                                <template x-if="!isSearchingGroupUsers && groupSearchResults.length === 0">
                                    <div class="py-6 text-center text-xs" style="color: var(--text-muted);">
                                        Escribe un nombre o elige un filtro (Sede, Módulo, Perfil o Rol) para listar usuarios.
                                    </div>
                                </template>

                                <template x-for="u in groupSearchResults" :key="u.id">
                                    <button type="button" @click="toggleGroupMember(u)"
                                        class="w-full px-3 py-2 flex items-center justify-between gap-2 text-left hover:bg-red-50/50 dark:hover:bg-red-950/20 transition-colors">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <div class="w-8 h-8 rounded-full bg-red-800 text-white text-xs font-black flex items-center justify-center shrink-0"
                                                x-text="u.avatar"></div>
                                            <div class="min-w-0">
                                                <p class="text-xs font-bold truncate" style="color: var(--text-main);" x-text="u.full_name || u.name"></p>
                                                <p class="text-[11px] truncate" style="color: var(--text-muted);" x-text="u.etiqueta_identidad"></p>
                                            </div>
                                        </div>
                                        <span class="w-5 h-5 rounded-md border flex items-center justify-center shrink-0"
                                            :class="isGroupMemberSelected(u.id) ? 'bg-red-800 border-red-800 text-white' : ''"
                                            style="border-color: var(--border-color);">
                                            <i x-show="isGroupMemberSelected(u.id)" class="fas fa-check text-[10px]"></i>
                                        </span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <p x-show="groupError" class="text-xs font-bold text-red-600" x-text="groupError"></p>
                    </div>

                    <div class="px-4 sm:px-6 py-3.5 sm:py-4 border-t flex items-center justify-end gap-2 shrink-0" style="border-color: var(--border-color);">
                        <button type="button" @click="showCreateGroupModal = false"
                            class="min-h-[42px] px-4 py-2 rounded-xl border text-xs font-bold"
                            style="border-color: var(--border-color); color: var(--text-main);">
                            Cancelar
                        </button>
                        <button type="button" @click="submitCreateGroup()" :disabled="isCreatingGroup"
                            class="min-h-[42px] px-5 py-2 bg-red-800 hover:bg-red-900 text-white rounded-xl font-extrabold text-xs transition-all disabled:opacity-50 flex items-center gap-2">
                            <i class="fas fa-spinner fa-spin" x-show="isCreatingGroup"></i>
                            <span>Crear grupo</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif

        <div x-show="showGroupMembersModal" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-black/50 backdrop-blur-sm">
            <div @click.outside="showGroupMembersModal = false"
                class="w-full max-w-lg rounded-2xl border shadow-2xl overflow-hidden flex flex-col max-h-[88dvh]"
                style="background-color: var(--bg-card); border-color: var(--border-color);">

                <div class="px-4 sm:px-5 py-3.5 sm:py-4 border-b flex items-center justify-between shrink-0" style="border-color: var(--border-color);">
                    <div class="min-w-0">
                        <h3 class="text-base font-black truncate" style="color: var(--text-main);"
                            x-text="selectedContact ? selectedContact.name : 'Integrantes'"></h3>
                        <p class="text-xs" style="color: var(--text-muted);"
                            x-text="groupParticipants.length + ' integrantes en el grupo'"></p>
                    </div>
                    <button type="button" @click="showGroupMembersModal = false"
                        class="w-10 h-10 rounded-xl flex items-center justify-center hover:bg-gray-100 dark:hover:bg-gray-800 shrink-0"
                        style="color: var(--text-muted);">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="p-4 sm:p-5 overflow-y-auto custom-scrollbar space-y-4">
                    @if ($esStaff)
                        <template x-if="selectedContact && selectedContact.es_admin_grupo">
                            <div class="p-3 rounded-xl border space-y-2" style="border-color: var(--border-color);">
                                <div class="text-xs font-extrabold flex items-center gap-1.5" style="color: var(--text-main);">
                                    <i class="fas fa-user-plus text-red-700"></i>
                                    <span>Agregar integrante al grupo</span>
                                </div>
                                <input type="text" x-model="addMemberQuery" @input.debounce.300ms="searchUsersToAddToGroup()"
                                    placeholder="Buscar usuario para agregar..."
                                    class="w-full rounded-xl border px-3 py-1.5 text-xs focus:outline-none focus:ring-2 focus:ring-red-500/30"
                                    style="background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main);">
                                <div x-show="addMemberResults.length > 0" class="max-h-36 overflow-y-auto custom-scrollbar divide-y rounded-lg border"
                                    style="border-color: var(--border-color);">
                                    <template x-for="cand in addMemberResults" :key="cand.id">
                                        <div class="px-2.5 py-1.5 flex items-center justify-between gap-2">
                                            <div class="min-w-0">
                                                <p class="text-xs font-bold truncate" style="color: var(--text-main);" x-text="cand.full_name || cand.name"></p>
                                                <p class="text-[10px] truncate" style="color: var(--text-muted);" x-text="cand.etiqueta_identidad"></p>
                                            </div>
                                            <button type="button" @click="addMemberToActiveGroup(cand.id)"
                                                class="px-2.5 py-1 bg-red-800 hover:bg-red-900 text-white rounded-xl font-extrabold text-[11px] shrink-0">
                                                Agregar
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    @endif

                    <div class="divide-y rounded-xl border" style="border-color: var(--border-color);">
                        <template x-for="member in groupParticipants" :key="member.id">
                            <div class="px-3 py-2.5 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-9 h-9 rounded-full bg-red-800 text-white text-xs font-black flex items-center justify-center shrink-0"
                                        x-text="member.avatar"></div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <p class="text-xs font-bold truncate" style="color: var(--text-main);" x-text="member.full_name || member.name"></p>
                                            <span x-show="member.es_admin_grupo"
                                                class="px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-red-50 dark:bg-red-950/40 text-red-700 dark:text-red-300 border border-red-200 dark:border-red-800">
                                                Admin
                                            </span>
                                        </div>
                                        <p class="text-[11px] truncate" style="color: var(--text-muted);" x-text="member.etiqueta_identidad"></p>
                                    </div>
                                </div>

                                @if ($esStaff)
                                    <template x-if="selectedContact && selectedContact.es_admin_grupo && member.id != authUserId">
                                        <button type="button" @click="removeOrLeaveGroup(member.id)"
                                            class="w-7 h-7 rounded-lg text-red-600 hover:bg-red-50 dark:hover:bg-red-950/30 flex items-center justify-center shrink-0"
                                            title="Quitar del grupo">
                                            <i class="fas fa-user-minus text-xs"></i>
                                        </button>
                                    </template>
                                @endif
                            </div>
                        </template>
                    </div>
                </div>

                @if ($esStaff)
                    <div class="px-5 py-3 border-t flex items-center justify-between" style="border-color: var(--border-color);">
                        <button type="button" @click="removeOrLeaveGroup(authUserId)"
                            class="text-xs font-bold text-red-700 dark:text-red-400 hover:underline flex items-center gap-1.5">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Salir del grupo</span>
                        </button>
                        <button type="button" @click="showGroupMembersModal = false"
                            class="px-4 py-1.5 rounded-xl border text-xs font-bold"
                            style="border-color: var(--border-color); color: var(--text-main);">
                            Cerrar
                        </button>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <style>
        .custom-scrollbar::-webkit-scrollbar { width: 5px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #d1d5db;
            border-radius: 10px;
        }
        .dark .custom-scrollbar::-webkit-scrollbar-thumb { background: #4b5563; }
        .no-scrollbar::-webkit-scrollbar { display: none !important; }
        .no-scrollbar { -ms-overflow-style: none !important; scrollbar-width: none !important; }
        [x-cloak] { display: none !important; }
    </style>
</x-app-layout>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('chatComponent', () => ({
            authUserId: {{ auth()->id() ?? 'null' }},
            esStaff: @json($esStaff),
            selectedContact: null,
            mobileChatOpen: false,
            activeTouchMessageId: null,
            searchQuery: '',
            contacts: @json($contactsData),
            filter: 'todos',
            messages: [],
            newMessage: '',
            isLoading: false,
            currentEchoChannel: null,
            showEmojiPicker: false,

            searchResults: [],
            isSearchingUsers: false,

            showStaffFilters: false,
            staffFilters: {
                sed_id: '',
                mod_id: '',
                perfil_id: '',
                rol_id: '',
            },

            showCreateGroupModal: false,
            isCreatingGroup: false,
            groupError: '',
            groupForm: {
                nombre_grupo: '',
                descripcion_grupo: '',
                tipo_grupo: 'mixto',
                sed_id: '',
                mod_id: '',
                miembros: [],
            },
            groupSearch: {
                q: '',
                sed_id: '',
                mod_id: '',
                perfil_id: '',
                rol_id: '',
            },
            groupSearchResults: [],
            isSearchingGroupUsers: false,

            showGroupMembersModal: false,
            groupParticipants: [],
            addMemberQuery: '',
            addMemberResults: [],

            editingMessageId: null,
            editingText: '',
            isSavingEdit: false,
            isPollingMessages: false,
            isPollingContacts: false,

            get hasActiveStaffFilters() {
                return Boolean(
                    this.staffFilters.sed_id ||
                    this.staffFilters.mod_id ||
                    this.staffFilters.perfil_id ||
                    this.staffFilters.rol_id
                );
            },

            get otherUnreadCount() {
                const activeUid = this.selectedContact ? String(this.selectedContact.uid) : null;
                return this.contacts.reduce((sum, c) => {
                    if (activeUid && String(c.uid) === activeUid) return sum;
                    return sum + (Number(c.unreadCount) || 0);
                }, 0);
            },

            get filteredContacts() {
                let list = this.contacts;
                const q = (this.searchQuery || '').trim().toLowerCase();

                if (this.filter === 'no_leidos') {
                    list = list.filter(c => (c.unreadCount || 0) > 0);
                } else if (this.filter === 'grupos') {
                    list = list.filter(c => Boolean(c.es_grupo));
                }

                if (this.esStaff) {
                    const quiereVerEstudiantes = Boolean(
                        this.filter === 'no_leidos' ||
                        q.length >= 2 ||
                        this.staffFilters.perfil_id ||
                        this.staffFilters.rol_id
                    );

                    if (!quiereVerEstudiantes) {
                        list = list.filter(c => Boolean(c.es_grupo) || Boolean(c.es_staff));
                    }

                    if (this.staffFilters.sed_id) {
                        list = list.filter(c => String(c.sede_id || '') === String(this.staffFilters.sed_id));
                    }
                    if (this.staffFilters.mod_id) {
                        const modId = Number(this.staffFilters.mod_id);
                        list = list.filter(c => Array.isArray(c.modulos_ids) && c.modulos_ids.includes(modId));
                    }
                    if (this.staffFilters.perfil_id) {
                        list = list.filter(c => String(c.perfil_id || '') === String(this.staffFilters.perfil_id));
                    }
                    if (this.staffFilters.rol_id) {
                        const rolId = Number(this.staffFilters.rol_id);
                        list = list.filter(c => Array.isArray(c.rol_ids) && c.rol_ids.includes(rolId));
                    }
                }

                if (!q) return list;

                return list.filter(c =>
                    (c.name || '').toLowerCase().includes(q) ||
                    (c.full_name || '').toLowerCase().includes(q) ||
                    (c.cedula || '').toLowerCase().includes(q) ||
                    (c.etiqueta_identidad || '').toLowerCase().includes(q) ||
                    (c.lastMessage || '').toLowerCase().includes(q)
                );
            },

            get allVisibleContacts() {
                if (!this.esStaff) {
                    return this.filteredContacts;
                }

                const q = (this.searchQuery || '').trim();
                if (!q && !this.hasActiveStaffFilters) {
                    return this.filteredContacts;
                }

                const localUids = new Set(this.filteredContacts.map(c => String(c.uid)));
                const extra = this.searchResults.filter(r => !localUids.has(String(r.uid)));
                return [...this.filteredContacts, ...extra];
            },

            init() {
                let t = null;
                this.$watch('searchQuery', (val) => {
                    clearTimeout(t);
                    if (!(val || '').trim()) {
                        this.searchResults = [];
                        if (!this.hasActiveStaffFilters) return;
                    }
                    t = setTimeout(() => this.buscarGlobal(), 300);
                });

                if (window.Echo && this.authUserId) {
                    window.Echo.private('App.Models.Usuario.' + this.authUserId)
                        .listen('.MessageSent', (e) => {
                            const isSelectedSame = this.selectedContact && (
                                (!this.selectedContact.es_grupo && this.selectedContact.id == e.sender_id) ||
                                (this.selectedContact.conversation_id && this.selectedContact.conversation_id == e.conversation_id)
                            );

                            if (!isSelectedSame) {
                                let idx = this.contacts.findIndex(c =>
                                    (c.conversation_id && c.conversation_id == e.conversation_id) ||
                                    (!c.es_grupo && c.id == e.sender_id)
                                );
                                if (idx !== -1) {
                                    let c = this.contacts[idx];
                                    c.lastMessage = e.body;
                                    c.time = e.time;
                                    c.unreadCount = (c.unreadCount || 0) + 1;
                                    this.contacts.splice(idx, 1);
                                    this.contacts.unshift(c);
                                    this.contacts = [...this.contacts];
                                }
                            }
                            if (window.recalculateChatBadge) {
                                window.recalculateChatBadge(this.contacts);
                            }
                        });
                }

                setInterval(() => {
                    if (this.selectedContact && !this.selectedContact.es_grupo) {
                        axios.post('/mensajes/ping', {
                            chat_activo_use_id: this.selectedContact.id
                        }).catch(() => {});
                    }
                }, 30000);

                setInterval(() => {
                    if (document.visibilityState === 'visible') {
                        this.pollActiveConversation();
                    }
                }, 2500);

                setInterval(() => {
                    if (document.visibilityState === 'visible') {
                        this.pollContactsList();
                    }
                }, 4000);
            },

            pollContactsList() {
                if (this.isPollingContacts) return;
                this.isPollingContacts = true;

                axios.get('/mensajes/contactos/lista')
                    .then(res => {
                        const incoming = Array.isArray(res.data) ? res.data : [];
                        const selectedUid = this.selectedContact ? String(this.selectedContact.uid) : null;

                        if (selectedUid) {
                            incoming.forEach(c => {
                                if (String(c.uid) === selectedUid) {
                                    c.unreadCount = 0;
                                    this.selectedContact.participantes_count = c.participantes_count ?? this.selectedContact.participantes_count;
                                }
                            });
                        }

                        this.contacts = incoming;
                        if (window.recalculateChatBadge) {
                            window.recalculateChatBadge(this.contacts);
                        }
                    })
                    .catch(() => {})
                    .finally(() => {
                        this.isPollingContacts = false;
                    });
            },

            pollActiveConversation() {
                if (!this.selectedContact || this.isPollingMessages || this.isLoading || this.editingMessageId !== null) return;
                if (this.messages.some(m => m.status === 'sending')) return;
                this.isPollingMessages = true;

                const targetUid = String(this.selectedContact.uid);
                const url = this.selectedContact.es_grupo
                    ? `/mensajes/grupos/${this.selectedContact.conversation_id || this.selectedContact.id}`
                    : `/mensajes/${this.selectedContact.id}`;

                axios.get(url)
                    .then(response => {
                        if (!this.selectedContact || String(this.selectedContact.uid) !== targetUid) return;

                        const serverMsgs = Array.isArray(response.data.messages) ? response.data.messages : [];
                        const pendingLocal = this.messages.filter(m => m.status === 'sending' || m.status === 'failed');

                        const prevRealIds = this.messages.filter(m => m.status !== 'sending' && m.status !== 'failed').map(m => Number(m.id));
                        const prevMaxId = prevRealIds.length ? Math.max(...prevRealIds) : 0;
                        const newMaxId = serverMsgs.length ? Math.max(...serverMsgs.map(m => Number(m.id))) : 0;
                        const hayMensajeNuevo = newMaxId > prevMaxId;

                        this.messages = [...serverMsgs, ...pendingLocal];

                        if (this.selectedContact.es_grupo && Array.isArray(response.data.participantes)) {
                            this.groupParticipants = response.data.participantes;
                            this.selectedContact.participantes_count = this.groupParticipants.length;
                        }

                        if (hayMensajeNuevo) {
                            this.scrollToBottom();
                        }
                    })
                    .catch(() => {})
                    .finally(() => {
                        this.isPollingMessages = false;
                    });
            },

            onStaffFilterChange() {
                this.buscarGlobal();
            },

            clearStaffFilters() {
                this.staffFilters = { sed_id: '', mod_id: '', perfil_id: '', rol_id: '' };
                this.searchResults = [];
            },

            buscarGlobal() {
                if (!this.esStaff) {
                    this.searchResults = [];
                    return;
                }

                const q = (this.searchQuery || '').trim();
                if (!this.hasActiveStaffFilters && q.length < 2) {
                    this.searchResults = [];
                    return;
                }

                if (this.filter === 'grupos' || this.filter === 'no_leidos') {
                    this.searchResults = [];
                    return;
                }

                this.isSearchingUsers = true;
                axios.get('/mensajes/buscar-usuarios', {
                    params: {
                        q,
                        sed_id: this.staffFilters.sed_id || undefined,
                        mod_id: this.staffFilters.mod_id || undefined,
                        perfil_id: this.staffFilters.perfil_id || undefined,
                        rol_id: this.staffFilters.rol_id || undefined,
                    }
                })
                    .then(res => { this.searchResults = res.data || []; })
                    .catch(() => { this.searchResults = []; })
                    .finally(() => { this.isSearchingUsers = false; });
            },

            selectContact(contact) {
                this.selectedContact = contact;
                this.mobileChatOpen = true;
                this.activeTouchMessageId = null;
                contact.unreadCount = 0;
                this.messages = [];
                this.groupParticipants = [];
                this.fetchMessages();

                if (contact.is_new) {
                    contact.is_new = false;
                    const exists = this.contacts.some(c => String(c.uid) === String(contact.uid));
                    if (!exists) this.contacts = [contact, ...this.contacts];
                }
                if (window.recalculateChatBadge) {
                    window.recalculateChatBadge(this.contacts);
                }
            },

            fetchMessages() {
                if (!this.selectedContact) return;
                this.isLoading = true;
                if (this.currentEchoChannel && window.Echo) {
                    window.Echo.leave(this.currentEchoChannel);
                }

                if (this.selectedContact.es_grupo) {
                    const groupId = this.selectedContact.conversation_id || this.selectedContact.id;
                    axios.get(`/mensajes/grupos/${groupId}`)
                        .then(response => {
                            this.messages = response.data.messages || [];
                            this.groupParticipants = response.data.participantes || [];
                            if (typeof response.data.es_admin_grupo !== 'undefined') {
                                this.selectedContact.es_admin_grupo = response.data.es_admin_grupo;
                            }
                            this.selectedContact.participantes_count = this.groupParticipants.length;
                            this.scrollToBottom();
                            this.suscribirEchoCanal(response.data.conversation_id, true);
                        })
                        .finally(() => { this.isLoading = false; });
                    return;
                }

                axios.post('/mensajes/ping', { chat_activo_use_id: this.selectedContact.id }).catch(() => {});
                axios.get(`/mensajes/${this.selectedContact.id}`)
                    .then(response => {
                        this.messages = response.data.messages || [];
                        const convId = response.data.conversation_id;
                        this.selectedContact.conversation_id = convId;
                        this.scrollToBottom();
                        this.suscribirEchoCanal(convId, false);
                    })
                    .finally(() => { this.isLoading = false; });
            },

            suscribirEchoCanal(convId, esGrupo) {
                if (!window.Echo || !convId) return;
                this.currentEchoChannel = 'chat.' + convId;
                window.Echo.private(this.currentEchoChannel)
                    .listen('.MessageSent', (e) => {
                        if (e.sender_id != this.authUserId) {
                            let senderInfo = null;
                            if (esGrupo) {
                                senderInfo = this.groupParticipants.find(p => p.id == e.sender_id) || null;
                            }
                            this.messages.push({
                                id: e.id,
                                body: e.body,
                                sender_id: e.sender_id,
                                sender_name: senderInfo ? senderInfo.name : 'Miembro',
                                sender_rol: senderInfo ? (senderInfo.roles_texto || senderInfo.perfil_nombre || '') : '',
                                sender_avatar: senderInfo ? senderInfo.avatar : 'US',
                                is_mine: false,
                                time: e.time,
                            });
                            this.scrollToBottom();
                        }
                    });
            },

            horaActualFormateada() {
                return new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true });
            },

            sendMessage() {
                if (!this.newMessage.trim() || !this.selectedContact) return;
                const text = this.newMessage.trim();
                this.newMessage = '';

                const clientId = 'temp_' + Date.now() + '_' + Math.random().toString(36).slice(2, 7);
                const tempMsg = {
                    id: clientId,
                    client_id: clientId,
                    body: text,
                    sender_id: this.authUserId,
                    is_mine: true,
                    is_deleted: false,
                    is_edited: false,
                    is_read: false,
                    status: 'sending',
                    time: this.horaActualFormateada(),
                    _targetUid: String(this.selectedContact.uid),
                    _url: this.selectedContact.es_grupo
                        ? `/mensajes/grupos/${this.selectedContact.conversation_id || this.selectedContact.id}`
                        : `/mensajes/${this.selectedContact.id}`,
                    _esGrupo: Boolean(this.selectedContact.es_grupo),
                };

                this.messages.push(tempMsg);
                this.messages = [...this.messages];
                this.scrollToBottom();
                this.enviarPayloadOptimista(tempMsg);
            },

            retrySendMessage(msg) {
                if (!msg || msg.status !== 'failed') return;
                msg.status = 'sending';
                this.messages = [...this.messages];
                this.enviarPayloadOptimista(msg);
            },

            enviarPayloadOptimista(tempMsg) {
                axios.post(tempMsg._url, { body: tempMsg.body })
                    .then(response => {
                        const confirmado = {
                            ...response.data,
                            status: response.data.status || 'sent',
                            is_deleted: Boolean(response.data.is_deleted),
                            is_edited: Boolean(response.data.is_edited),
                        };

                        const idxMsg = this.messages.findIndex(m => m.client_id === tempMsg.client_id);
                        if (idxMsg !== -1) {
                            this.messages.splice(idxMsg, 1, confirmado);
                            this.messages = [...this.messages];
                        }

                        const preview = tempMsg._esGrupo ? ('Tú: ' + confirmado.body) : confirmado.body;
                        let idx = this.contacts.findIndex(c => String(c.uid) === tempMsg._targetUid);
                        if (idx !== -1) {
                            let c = this.contacts[idx];
                            c.lastMessage = preview;
                            c.time = 'Ahora';
                            this.contacts.splice(idx, 1);
                            this.contacts.unshift(c);
                            this.contacts = [...this.contacts];
                        } else if (this.selectedContact && String(this.selectedContact.uid) === tempMsg._targetUid) {
                            this.contacts = [{ ...this.selectedContact, lastMessage: preview, time: 'Ahora' }, ...this.contacts];
                        }
                    })
                    .catch(() => {
                        const idxMsg = this.messages.findIndex(m => m.client_id === tempMsg.client_id);
                        if (idxMsg !== -1) {
                            this.messages[idxMsg].status = 'failed';
                            this.messages = [...this.messages];
                        }
                    });
            },

            startEditMessage(msg) {
                if (!msg || msg.is_deleted || msg.status === 'sending' || msg.status === 'failed') return;
                this.editingMessageId = msg.id;
                this.editingText = msg.body || '';
            },

            cancelEditMessage() {
                this.editingMessageId = null;
                this.editingText = '';
            },

            saveEditMessage(msg) {
                const texto = (this.editingText || '').trim();
                if (!texto || this.isSavingEdit) return;
                this.isSavingEdit = true;

                axios.patch(`/mensajes/mensaje/${msg.id}`, { body: texto })
                    .then(res => {
                        const idx = this.messages.findIndex(m => m.id === msg.id);
                        if (idx !== -1) {
                            this.messages.splice(idx, 1, { ...this.messages[idx], ...res.data });
                            this.messages = [...this.messages];
                        }
                        this.cancelEditMessage();
                        this.pollContactsList();
                    })
                    .catch(() => {
                        if (window.Toast) {
                            window.Toast.fire({ icon: 'error', title: 'Error', text: 'No se pudo editar el mensaje.' });
                        }
                    })
                    .finally(() => {
                        this.isSavingEdit = false;
                    });
            },

            async deleteMessage(msg) {
                if (!msg || msg.is_deleted) return;
                let confirmado = true;
                if (window.AppModal && window.AppModal.confirm) {
                    confirmado = await window.AppModal.confirm('¿Eliminar mensaje?', 'El mensaje se marcará como eliminado para todos los participantes.');
                } else {
                    confirmado = window.confirm('¿Deseas eliminar este mensaje?');
                }
                if (!confirmado) return;

                axios.delete(`/mensajes/mensaje/${msg.id}`)
                    .then(res => {
                        const idx = this.messages.findIndex(m => m.id === msg.id);
                        if (idx !== -1) {
                            this.messages.splice(idx, 1, { ...this.messages[idx], ...res.data });
                            this.messages = [...this.messages];
                        }
                        if (this.editingMessageId === msg.id) {
                            this.cancelEditMessage();
                        }
                        this.pollContactsList();
                    })
                    .catch(() => {
                        if (window.Toast) {
                            window.Toast.fire({ icon: 'error', title: 'Error', text: 'No se pudo eliminar el mensaje.' });
                        }
                    });
            },

            openCreateGroupModal() {
                this.groupError = '';
                this.groupForm = {
                    nombre_grupo: '',
                    descripcion_grupo: '',
                    tipo_grupo: 'mixto',
                    sed_id: '',
                    mod_id: '',
                    miembros: [],
                };
                this.groupSearch = { q: '', sed_id: '', mod_id: '', perfil_id: '', rol_id: '' };
                this.groupSearchResults = [];
                this.showCreateGroupModal = true;
            },

            searchUsersForGroup() {
                const hasFilter = Boolean(
                    this.groupSearch.sed_id ||
                    this.groupSearch.mod_id ||
                    this.groupSearch.perfil_id ||
                    this.groupSearch.rol_id
                );
                const q = (this.groupSearch.q || '').trim();
                if (!hasFilter && q.length < 2) {
                    this.groupSearchResults = [];
                    return;
                }

                this.isSearchingGroupUsers = true;
                axios.get('/mensajes/buscar-usuarios', {
                    params: {
                        para_grupo: 1,
                        q,
                        sed_id: this.groupSearch.sed_id || undefined,
                        mod_id: this.groupSearch.mod_id || undefined,
                        perfil_id: this.groupSearch.perfil_id || undefined,
                        rol_id: this.groupSearch.rol_id || undefined,
                    }
                })
                    .then(res => { this.groupSearchResults = res.data || []; })
                    .catch(() => { this.groupSearchResults = []; })
                    .finally(() => { this.isSearchingGroupUsers = false; });
            },

            isGroupMemberSelected(userId) {
                return this.groupForm.miembros.some(m => String(m.id) === String(userId));
            },

            toggleGroupMember(user) {
                const idx = this.groupForm.miembros.findIndex(m => String(m.id) === String(user.id));
                if (idx !== -1) {
                    this.groupForm.miembros.splice(idx, 1);
                } else {
                    this.groupForm.miembros.push({
                        id: user.id,
                        name: user.name || user.full_name,
                    });
                }
            },

            selectAllFilteredForGroup() {
                for (const u of this.groupSearchResults) {
                    if (!this.isGroupMemberSelected(u.id)) {
                        this.groupForm.miembros.push({
                            id: u.id,
                            name: u.name || u.full_name,
                        });
                    }
                }
            },

            submitCreateGroup() {
                this.groupError = '';
                if (!this.groupForm.nombre_grupo.trim()) {
                    this.groupError = 'Ingresa un nombre para el grupo.';
                    return;
                }
                if (this.groupForm.miembros.length === 0) {
                    this.groupError = 'Selecciona al menos un integrante.';
                    return;
                }

                this.isCreatingGroup = true;
                axios.post('/mensajes/grupos', {
                    nombre_grupo: this.groupForm.nombre_grupo.trim(),
                    descripcion_grupo: this.groupForm.descripcion_grupo.trim() || null,
                    tipo_grupo: this.groupForm.tipo_grupo || 'mixto',
                    sed_id: this.groupForm.sed_id || null,
                    mod_id: this.groupForm.mod_id || null,
                    miembros: this.groupForm.miembros.map(m => m.id),
                })
                    .then(res => {
                        const nuevoGrupo = res.data.group;
                        this.contacts = [nuevoGrupo, ...this.contacts];
                        this.showCreateGroupModal = false;
                        this.selectContact(nuevoGrupo);
                    })
                    .catch(err => {
                        this.groupError = err?.response?.data?.error || 'No se pudo crear el grupo.';
                    })
                    .finally(() => {
                        this.isCreatingGroup = false;
                    });
            },

            openGroupMembersModal() {
                this.addMemberQuery = '';
                this.addMemberResults = [];
                this.showGroupMembersModal = true;
            },

            searchUsersToAddToGroup() {
                const q = (this.addMemberQuery || '').trim();
                if (q.length < 2) {
                    this.addMemberResults = [];
                    return;
                }
                const existingIds = new Set(this.groupParticipants.map(p => String(p.id)));
                axios.get('/mensajes/buscar-usuarios', {
                    params: { para_grupo: 1, q }
                }).then(res => {
                    this.addMemberResults = (res.data || []).filter(u => !existingIds.has(String(u.id)));
                }).catch(() => {
                    this.addMemberResults = [];
                });
            },

            addMemberToActiveGroup(memberUserId) {
                if (!this.selectedContact || !this.selectedContact.es_grupo) return;
                const groupId = this.selectedContact.conversation_id || this.selectedContact.id;
                axios.post(`/mensajes/grupos/${groupId}/miembros`, {
                    miembros: [memberUserId]
                }).then(res => {
                    this.groupParticipants = res.data.participantes || [];
                    this.selectedContact.participantes_count = this.groupParticipants.length;
                    this.addMemberResults = this.addMemberResults.filter(u => u.id != memberUserId);
                });
            },

            removeOrLeaveGroup(memberUserId) {
                if (!this.selectedContact || !this.selectedContact.es_grupo) return;
                const groupId = this.selectedContact.conversation_id || this.selectedContact.id;
                axios.delete(`/mensajes/grupos/${groupId}/miembros/${memberUserId}`)
                    .then(res => {
                        if (res.data.left) {
                            this.contacts = this.contacts.filter(c => c.uid !== this.selectedContact.uid);
                            this.selectedContact = null;
                            this.mobileChatOpen = false;
                            this.showGroupMembersModal = false;
                            return;
                        }
                        this.groupParticipants = res.data.participantes || [];
                        this.selectedContact.participantes_count = this.groupParticipants.length;
                    });
            },

            insertEmoji(emoji) { this.newMessage += emoji; },

            scrollToBottom() {
                this.$nextTick(() => {
                    const c = document.getElementById('messages-container');
                    if (c) c.scrollTop = c.scrollHeight;
                });
            }
        }));
    });
</script>
