<?php

namespace App\Http\Controllers\salud;

use App\Events\MessageSent;
use App\Http\Controllers\Controller;
use App\Models\salud\Conversation;
use App\Models\salud\Message;
use App\Models\salud\Notification as SaludNotification;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ChatController extends Controller
{
    private function invalidarCacheUsuario(int $uid): void
    {
        if ($uid > 0) {
            Cache::forget("chat_unread_u{$uid}");
            SaludNotification::olvidarCacheUsuario($uid);
        }
    }

    private function invalidarCacheGrupo(int $conversationId, int $excluirUserId = 0): void
    {
        $destinatarios = DB::table('conversation_participants')
            ->where('conversation_id', $conversationId)
            ->when($excluirUserId > 0, fn ($q) => $q->where('use_id', '!=', $excluirUserId))
            ->pluck('use_id');

        foreach ($destinatarios as $uid) {
            $this->invalidarCacheUsuario((int) $uid);
        }
    }
    private function formatearMensaje(object $msg, int $userId, ?array $remitente = null): array
    {
        $eliminado = !empty($msg->deleted_at);
        $editado = !$eliminado && !empty($msg->edited_at);
        $leido = !empty($msg->read_at);
        $sid = (int) $msg->sender_id;

        $payload = [
            'id'         => (int) $msg->id,
            'body'       => $eliminado ? 'Este mensaje fue eliminado' : (string) $msg->body,
            'sender_id'  => $sid,
            'is_mine'    => $sid === $userId,
            'is_deleted' => $eliminado,
            'is_edited'  => $editado,
            'is_read'    => $leido,
            'status'     => $leido ? 'read' : 'sent',
            'time'       => Carbon::parse($msg->created_at)->format('h:i A'),
        ];

        if ($remitente !== null) {
            $payload['sender_name'] = $remitente['name'] ?? 'Usuario';
            $payload['sender_rol'] = $remitente['roles_texto'] ?: ($remitente['perfil_nombre'] ?? '');
            $payload['sender_etiqueta'] = $remitente['etiqueta_identidad'] ?? '';
            $payload['sender_avatar'] = $remitente['avatar'] ?? 'US';
        }

        return $payload;
    }

    private function formatearContactoGrupo(object $grupo, int $userId, bool $esSuperAdmin, ?object $ultimoMensaje, string $remitenteCorto = '', ?int $unreadCount = null): array
    {
        $sedeEtiqueta = $grupo->sede_nombre
            ? (stripos($grupo->sede_nombre, 'sede') === 0 ? $grupo->sede_nombre : 'Sede ' . $grupo->sede_nombre)
            : null;

        $tipoLabel = $grupo->tipo_grupo ? ucfirst((string) $grupo->tipo_grupo) : null;
        $etiqueta = implode(' · ', array_values(array_filter([
            'Grupo',
            $grupo->mod_nombre ?: $tipoLabel,
            $sedeEtiqueta,
            ($grupo->participantes_count ?? 0) . ' miembros',
        ], fn ($v) => $v !== null && $v !== '')));

        $lastMessageTexto = $grupo->descripcion_grupo ?: 'Grupo creado';
        if ($ultimoMensaje) {
            $prefijo = $remitenteCorto !== '' ? $remitenteCorto . ': ' : '';
            $cuerpo = !empty($ultimoMensaje->deleted_at) ? 'Mensaje eliminado' : $ultimoMensaje->body;
            $lastMessageTexto = $prefijo . $cuerpo;
        }

        $fechaBase = $ultimoMensaje ? $ultimoMensaje->created_at : $grupo->created_at;

        return [
            'uid'                 => 'g_' . $grupo->id,
            'id'                  => (int) $grupo->id,
            'conversation_id'     => (int) $grupo->id,
            'es_grupo'            => true,
            'name'                => $grupo->nombre_grupo,
            'nombre_grupo'        => $grupo->nombre_grupo,
            'descripcion_grupo'   => $grupo->descripcion_grupo,
            'tipo_grupo'          => $grupo->tipo_grupo,
            'mod_id'              => $grupo->mod_id ? (int) $grupo->mod_id : null,
            'mod_nombre'          => $grupo->mod_nombre,
            'sed_id'              => $grupo->sed_id ? (int) $grupo->sed_id : null,
            'sede_id'             => $grupo->sed_id ? (int) $grupo->sed_id : null,
            'sede_nombre'         => $grupo->sede_nombre,
            'perfil_id'           => null,
            'perfil_nombre'       => null,
            'rol_ids'             => [],
            'roles_texto'         => 'Grupo',
            'modulos_ids'         => $grupo->mod_id ? [(int) $grupo->mod_id] : [],
            'modulos_texto'       => $grupo->mod_nombre ?? '',
            'etiqueta_identidad'  => $etiqueta,
            'es_staff'            => false,
            'es_admin_grupo'      => (bool) ($grupo->es_admin_grupo ?? false) || $esSuperAdmin,
            'participantes_count' => (int) ($grupo->participantes_count ?? 0),
            'avatar'              => strtoupper(mb_substr((string) $grupo->nombre_grupo, 0, 2)),
            'lastMessage'         => $lastMessageTexto,
            'time'                => $fechaBase ? Carbon::parse($fechaBase)->diffForHumans() : '',
            'last_message_time'   => $fechaBase ? Carbon::parse($fechaBase)->timestamp : 0,
            'unreadCount'         => $unreadCount ?? Message::contarNoLeidosGrupo((int) $grupo->id, $userId, $grupo->ultimo_leido_at ?? null),
            'status'              => 'Grupo',
            'is_new'              => false,
        ];
    }

    private function getContactsData(?Request $request = null, ?bool $esStaff = null, ?bool $esSuperAdmin = null)
    {
        $userId = (int) Auth::id();
        if ($esStaff === null || $esSuperAdmin === null) {
            $roles = Conversation::obtenerRolesActivosUsuario($userId);
            $esStaff = $esStaff ?? Conversation::rolesSonStaff($roles);
            if ($esSuperAdmin === null) {
                $superAdmins = array_map('mb_strtolower', (array) config('permisos.roles_superadmin', []));
                $esSuperAdmin = $roles->contains(function ($rol) use ($superAdmins) {
                    return in_array(mb_strtolower(trim((string) $rol->slug_rol)), $superAdmins, true)
                        || in_array(mb_strtolower(trim((string) $rol->nombre_rol)), $superAdmins, true);
                });
            }
        }

        $contactIds = Conversation::obtenerIdsContactosPermitidos($userId, $esStaff);
        $identidades = Conversation::obtenerIdentidadesUsuarios($contactIds);

        $convsPorOtroUsuario = [];
        if (!empty($contactIds)) {
            $convs = DB::table('conversations')
                ->where('es_grupo', false)
                ->where(function ($q) use ($userId) {
                    $q->where('user_one_id', $userId)
                      ->orWhere('user_two_id', $userId);
                })
                ->get(['id', 'user_one_id', 'user_two_id']);

            $convIds = $convs->pluck('id')->all();
            $ultimosPorConv = [];
            $noLeidosPorConv = [];

            if (!empty($convIds)) {
                $ultimosPorConv = DB::table('messages')
                    ->selectRaw('DISTINCT ON (conversation_id) id, conversation_id, sender_id, body, deleted_at, created_at')
                    ->whereIn('conversation_id', $convIds)
                    ->orderBy('conversation_id')
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->get()
                    ->keyBy('conversation_id')
                    ->all();

                $noLeidosRaw = DB::table('messages')
                    ->whereIn('conversation_id', $convIds)
                    ->where('sender_id', '!=', $userId)
                    ->whereNull('read_at')
                    ->whereNull('deleted_at')
                    ->select('conversation_id', DB::raw('COUNT(*) as total'))
                    ->groupBy('conversation_id')
                    ->pluck('total', 'conversation_id');

                foreach ($noLeidosRaw as $cId => $total) {
                    $noLeidosPorConv[(int) $cId] = (int) $total;
                }
            }

            foreach ($convs as $c) {
                $otroId = (int) $c->user_one_id === $userId ? (int) $c->user_two_id : (int) $c->user_one_id;
                $convsPorOtroUsuario[$otroId] = [
                    'conversation_id' => (int) $c->id,
                    'lastMessage'     => $ultimosPorConv[$c->id] ?? null,
                    'unreadCount'     => $noLeidosPorConv[(int) $c->id] ?? 0,
                ];
            }
        }

        $items = collect();

        foreach ($identidades as $uid => $info) {
            $convData = $convsPorOtroUsuario[$uid] ?? null;
            $lastMsg = $convData['lastMessage'] ?? null;

            $items->push([
                'uid'                => 'u_' . $uid,
                'id'                 => $uid,
                'conversation_id'    => $convData['conversation_id'] ?? null,
                'es_grupo'           => false,
                'name'               => $info['name'],
                'full_name'          => $info['full_name'],
                'cedula'             => $info['cedula'] ?? '',
                'avatar'             => $info['avatar'],
                'sede_id'            => $info['sede_id'],
                'sede_nombre'        => $info['sede_nombre'],
                'perfil_id'          => $info['perfil_id'],
                'perfil_nombre'      => $info['perfil_nombre'],
                'rol_ids'            => $info['rol_ids'],
                'roles_texto'        => $info['roles_texto'],
                'modulos_ids'        => $info['modulos_ids'],
                'modulos_texto'      => $info['modulos_texto'],
                'etiqueta_identidad' => $info['etiqueta_identidad'],
                'es_staff'           => $info['es_staff'],
                'lastMessage'        => $lastMsg ? (!empty($lastMsg->deleted_at) ? 'Mensaje eliminado' : $lastMsg->body) : 'Inicia una conversación',
                'time'               => $lastMsg ? Carbon::parse($lastMsg->created_at)->diffForHumans() : '',
                'last_message_time'  => $lastMsg ? Carbon::parse($lastMsg->created_at)->timestamp : 0,
                'unreadCount'        => $convData['unreadCount'] ?? 0,
                'status'             => 'Conectado',
                'is_new'             => false,
            ]);
        }

        $grupos = Conversation::obtenerGruposUsuario($userId);
        if ($grupos->isNotEmpty()) {
            $groupIds = $grupos->pluck('id')->all();
            $ultimosPorGrupo = DB::table('messages')
                ->selectRaw('DISTINCT ON (conversation_id) id, conversation_id, sender_id, body, deleted_at, created_at')
                ->whereIn('conversation_id', $groupIds)
                ->orderBy('conversation_id')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get()
                ->keyBy('conversation_id');

            $noLeidosPorGrupo = DB::table('messages as m')
                ->join('conversation_participants as cp', function ($join) use ($userId) {
                    $join->on('cp.conversation_id', '=', 'm.conversation_id')
                        ->where('cp.use_id', '=', $userId);
                })
                ->whereIn('m.conversation_id', $groupIds)
                ->where('m.sender_id', '!=', $userId)
                ->whereNull('m.deleted_at')
                ->whereRaw("m.created_at > COALESCE(cp.ultimo_leido_at, '1970-01-01 00:00:00')")
                ->groupBy('m.conversation_id')
                ->select('m.conversation_id', DB::raw('COUNT(*) as total'))
                ->pluck('total', 'conversation_id');

            $senderIds = $ultimosPorGrupo
                ->pluck('sender_id')
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0 && $id !== $userId)
                ->unique()
                ->values()
                ->all();

            $senderIdentidades = Conversation::obtenerIdentidadesUsuarios($senderIds);

            foreach ($grupos as $g) {
                $lastMsg = $ultimosPorGrupo->get($g->id);
                $remitenteCorto = '';
                if ($lastMsg) {
                    $remitenteCorto = (int) $lastMsg->sender_id === $userId
                        ? 'Tú'
                        : ($senderIdentidades[(int) $lastMsg->sender_id]['name'] ?? 'Usuario');
                }
                $unreadGrupo = (int) ($noLeidosPorGrupo[$g->id] ?? 0);
                $items->push($this->formatearContactoGrupo($g, $userId, $esSuperAdmin, $lastMsg, $remitenteCorto, $unreadGrupo));
            }
        }

        if ($esStaff && $request !== null) {
            $q = mb_strtolower(trim((string) $request->query('q', '')));
            $sedId = $request->filled('sed_id') ? (int) $request->query('sed_id') : null;
            $modId = $request->filled('mod_id') ? (int) $request->query('mod_id') : null;
            $perfilId = $request->filled('perfil_id') ? (int) $request->query('perfil_id') : null;
            $rolId = $request->filled('rol_id') ? (int) $request->query('rol_id') : null;
            $tipo = trim((string) $request->query('tipo', ''));

            $items = $items->filter(function ($item) use ($q, $sedId, $modId, $perfilId, $rolId, $tipo) {
                if ($tipo === 'grupos' && !$item['es_grupo']) {
                    return false;
                }
                if ($tipo === 'no_leidos' && ($item['unreadCount'] ?? 0) <= 0) {
                    return false;
                }
                if ($tipo === 'staff' && ($item['es_grupo'] || !$item['es_staff'])) {
                    return false;
                }
                if ($tipo === 'estudiantes' && ($item['es_grupo'] || $item['es_staff'])) {
                    return false;
                }
                if ($sedId !== null && (int) ($item['sede_id'] ?? 0) !== $sedId) {
                    return false;
                }
                if ($modId !== null && !in_array($modId, $item['modulos_ids'] ?? [], true)) {
                    return false;
                }
                if ($perfilId !== null && (int) ($item['perfil_id'] ?? 0) !== $perfilId) {
                    return false;
                }
                if ($rolId !== null && !in_array($rolId, $item['rol_ids'] ?? [], true)) {
                    return false;
                }
                if ($q !== '') {
                    $haystack = mb_strtolower(implode(' ', [
                        $item['name'] ?? '',
                        $item['full_name'] ?? '',
                        $item['cedula'] ?? '',
                        $item['etiqueta_identidad'] ?? '',
                        $item['lastMessage'] ?? '',
                    ]));
                    if (!str_contains($haystack, $q)) {
                        return false;
                    }
                } elseif ($perfilId === null && $rolId === null && $tipo !== 'estudiantes' && $tipo !== 'no_leidos') {
                    if (!$item['es_grupo'] && empty($item['es_staff'])) {
                        return false;
                    }
                }
                return true;
            });
        }

        return $items->sortByDesc('last_message_time')->values();
    }

    public function index()
    {
        $userId = (int) Auth::id();
        $rolesUsuario = Conversation::obtenerRolesActivosUsuario($userId);
        $esStaff = Conversation::rolesSonStaff($rolesUsuario);
        $superAdmins = array_map('mb_strtolower', (array) config('permisos.roles_superadmin', []));
        $esSuperAdmin = $rolesUsuario->contains(function ($rol) use ($superAdmins) {
            return in_array(mb_strtolower(trim((string) $rol->slug_rol)), $superAdmins, true)
                || in_array(mb_strtolower(trim((string) $rol->nombre_rol)), $superAdmins, true);
        });
        $contactsData = $this->getContactsData(null, $esStaff, $esSuperAdmin);

        if ($esStaff) {
            $sedes = DB::table('sede')
                ->where('status_id', 1)
                ->whereNull('deleted_at')
                ->orderBy('nombre_sed')
                ->get(['id_sed', 'nombre_sed']);

            $modulos = DB::table('modulo')
                ->where('status_id', 1)
                ->whereNull('deleted_at')
                ->orderBy('orden_mod')
                ->orderBy('nombre_mod')
                ->get(['id_mod', 'key_mod', 'nombre_mod']);

            $perfiles = DB::table('perfil')
                ->where('status_id', 1)
                ->whereNull('deleted_at')
                ->orderBy('nombre_perfil')
                ->get(['id_perfil', 'nombre_perfil']);

            $roles = DB::table('rol')
                ->where('status_id', 1)
                ->whereNull('deleted_at')
                ->orderBy('nombre_rol')
                ->get(['id_rol', 'nombre_rol', 'slug_rol']);
        } else {
            $sedes = collect();
            $modulos = collect();
            $perfiles = collect();
            $roles = collect();
        }

        return view('chat.index', compact('contactsData', 'sedes', 'modulos', 'perfiles', 'roles', 'esStaff'));
    }

    public function fetchContacts(Request $request)
    {
        return response()->json($this->getContactsData($request));
    }

    public function buscarUsuarios(Request $request)
    {
        $userId = (int) Auth::id();
        if (!Conversation::esStaffUsuario($userId)) {
            return response()->json([]);
        }

        $q = trim((string) $request->query('q', ''));
        $sedId = $request->filled('sed_id') ? (int) $request->query('sed_id') : null;
        $modId = $request->filled('mod_id') ? (int) $request->query('mod_id') : null;
        $perfilId = $request->filled('perfil_id') ? (int) $request->query('perfil_id') : null;
        $rolId = $request->filled('rol_id') ? (int) $request->query('rol_id') : null;
        $tipo = trim((string) $request->query('tipo', ''));
        $paraGrupo = $request->boolean('para_grupo');

        $hayFiltros = $sedId !== null
            || $modId !== null
            || $perfilId !== null
            || $rolId !== null
            || ($tipo !== '' && $tipo !== 'todos');

        if (!$hayFiltros && mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $query = DB::table('user')
            ->join('persona', 'user.per_id', '=', 'persona.id_per')
            ->where('user.id_use', '!=', $userId)
            ->where('user.status_id', 1)
            ->whereNull('user.deleted_at')
            ->where('persona.status_id', 1)
            ->whereNull('persona.deleted_at');

        if ($q !== '') {
            $like = '%' . mb_strtolower($q, 'UTF-8') . '%';
            $query->where(function ($sub) use ($like) {
                $sub->whereRaw("LOWER(COALESCE(persona.nombres_per,'')) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(COALESCE(persona.segundo_nombre_per,'')) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(COALESCE(persona.apellidos_per,'')) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(COALESCE(persona.segundo_apellido_per,'')) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(CONCAT_WS(' ', persona.nombres_per, persona.segundo_nombre_per, persona.apellidos_per, persona.segundo_apellido_per)) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(CONCAT(COALESCE(persona.nombres_per,''),' ',COALESCE(persona.apellidos_per,''))) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(COALESCE(user.username_use,'')) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(COALESCE(persona.cedula_per,'')) LIKE ?", [$like]);
            });
        } elseif ($perfilId === null && $rolId === null && $tipo !== 'estudiantes') {
            $query->whereExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('usuario_rol')
                    ->join('rol', 'usuario_rol.rol_id', '=', 'rol.id_rol')
                    ->whereColumn('usuario_rol.use_id', 'user.id_use')
                    ->where('usuario_rol.status_id', 1)
                    ->whereNull('usuario_rol.deleted_at')
                    ->where('rol.status_id', 1)
                    ->whereNull('rol.deleted_at')
                    ->whereNotIn(DB::raw("LOWER(COALESCE(rol.slug_rol, ''))"), ['paciente', 'becario']);
            });
        }

        if ($sedId !== null) {
            $query->where('persona.sed_id', $sedId);
        }

        if ($perfilId !== null) {
            $query->where('persona.id_perfil', $perfilId);
        }

        if ($rolId !== null) {
            $query->whereExists(function ($sub) use ($rolId) {
                $sub->select(DB::raw(1))
                    ->from('usuario_rol')
                    ->whereColumn('usuario_rol.use_id', 'user.id_use')
                    ->where('usuario_rol.rol_id', $rolId)
                    ->where('usuario_rol.status_id', 1)
                    ->whereNull('usuario_rol.deleted_at');
            });
        }

        if ($modId !== null) {
            $esModuloAdmin = DB::table('modulo')
                ->where('id_mod', $modId)
                ->where('key_mod', 'administracion')
                ->exists();
            $superAdminSlugs = array_map('mb_strtolower', (array) config('permisos.roles_superadmin', []));

            $query->where(function ($modFilter) use ($modId, $esModuloAdmin, $superAdminSlugs) {
                $modFilter->whereExists(function ($sub) use ($modId) {
                    $sub->select(DB::raw(1))
                        ->from('usuario_rol')
                        ->join('rol_modulo', 'usuario_rol.rol_id', '=', 'rol_modulo.rol_id')
                        ->whereColumn('usuario_rol.use_id', 'user.id_use')
                        ->where('usuario_rol.status_id', 1)
                        ->whereNull('usuario_rol.deleted_at')
                        ->whereNull('rol_modulo.deleted_at')
                        ->where('rol_modulo.mod_id', $modId);
                })->orWhereExists(function ($sub) use ($modId) {
                    $sub->select(DB::raw(1))
                        ->from('usuario_modulo')
                        ->whereColumn('usuario_modulo.use_id', 'user.id_use')
                        ->where('usuario_modulo.mod_id', $modId)
                        ->where('usuario_modulo.status_id', 1)
                        ->whereNull('usuario_modulo.deleted_at');
                });

                if ($esModuloAdmin && !empty($superAdminSlugs)) {
                    $modFilter->orWhereExists(function ($sub) use ($superAdminSlugs) {
                        $sub->select(DB::raw(1))
                            ->from('usuario_rol')
                            ->join('rol', 'usuario_rol.rol_id', '=', 'rol.id_rol')
                            ->whereColumn('usuario_rol.use_id', 'user.id_use')
                            ->where('usuario_rol.status_id', 1)
                            ->whereNull('usuario_rol.deleted_at')
                            ->where('rol.status_id', 1)
                            ->whereNull('rol.deleted_at')
                            ->whereIn(DB::raw("LOWER(COALESCE(rol.slug_rol, ''))"), $superAdminSlugs);
                    });
                }
            });
        }

        if ($tipo === 'staff') {
            $query->whereExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('usuario_rol')
                    ->join('rol', 'usuario_rol.rol_id', '=', 'rol.id_rol')
                    ->whereColumn('usuario_rol.use_id', 'user.id_use')
                    ->where('usuario_rol.status_id', 1)
                    ->whereNull('usuario_rol.deleted_at')
                    ->where('rol.status_id', 1)
                    ->whereNull('rol.deleted_at')
                    ->whereNotIn(DB::raw("LOWER(COALESCE(rol.slug_rol, ''))"), ['paciente', 'becario']);
            });
        } elseif ($tipo === 'estudiantes') {
            $query->whereNotExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('usuario_rol')
                    ->join('rol', 'usuario_rol.rol_id', '=', 'rol.id_rol')
                    ->whereColumn('usuario_rol.use_id', 'user.id_use')
                    ->where('usuario_rol.status_id', 1)
                    ->whereNull('usuario_rol.deleted_at')
                    ->where('rol.status_id', 1)
                    ->whereNull('rol.deleted_at')
                    ->whereNotIn(DB::raw("LOWER(COALESCE(rol.slug_rol, ''))"), ['paciente', 'becario']);
            });
        }

        if (!$paraGrupo && !Conversation::esStaffAutorizadoEstudiantes($userId)) {
            $esPsicologo = Conversation::esPsicologoUsuario($userId);

            $query->where(function ($alcance) use ($userId, $esPsicologo) {
                $alcance->whereExists(function ($sub) {
                    $sub->select(DB::raw(1))
                        ->from('usuario_rol')
                        ->join('rol', 'usuario_rol.rol_id', '=', 'rol.id_rol')
                        ->whereColumn('usuario_rol.use_id', 'user.id_use')
                        ->where('usuario_rol.status_id', 1)
                        ->whereNull('usuario_rol.deleted_at')
                        ->where('rol.status_id', 1)
                        ->whereNull('rol.deleted_at')
                        ->whereNotIn(DB::raw("LOWER(COALESCE(rol.slug_rol, ''))"), ['paciente', 'becario']);
                })->orWhereExists(function ($sub) use ($userId) {
                    $sub->select(DB::raw(1))
                        ->from('conversations')
                        ->where('conversations.es_grupo', false)
                        ->where(function ($pair) use ($userId) {
                            $pair->where(function ($p1) use ($userId) {
                                $p1->where('conversations.user_one_id', $userId)
                                   ->whereColumn('conversations.user_two_id', 'user.id_use');
                            })->orWhere(function ($p2) use ($userId) {
                                $p2->where('conversations.user_two_id', $userId)
                                   ->whereColumn('conversations.user_one_id', 'user.id_use');
                            });
                        });
                });

                if ($esPsicologo) {
                    $alcance->orWhereExists(function ($sub) use ($userId) {
                        $sub->select(DB::raw(1))
                            ->from('cita_psicologica')
                            ->where('cita_psicologica.psicologo_use_id', $userId)
                            ->whereColumn('cita_psicologica.paciente_use_id', 'user.id_use')
                            ->whereNull('cita_psicologica.deleted_at');
                    });
                }
            });
        }

        $limit = ($hayFiltros || $paraGrupo) ? 100 : 30;
        $userIds = $query
            ->orderBy('persona.nombres_per')
            ->orderBy('persona.apellidos_per')
            ->limit($limit)
            ->pluck('user.id_use')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (empty($userIds)) {
            return response()->json([]);
        }

        $identidades = Conversation::obtenerIdentidadesUsuarios($userIds);
        $contactIds = Conversation::obtenerIdsContactosPermitidos($userId);

        $salida = [];
        foreach ($userIds as $uid) {
            if (!isset($identidades[$uid])) {
                continue;
            }
            $info = $identidades[$uid];
            $salida[] = [
                'uid'                => 'u_' . $uid,
                'id'                 => $uid,
                'es_grupo'           => false,
                'name'               => $info['name'],
                'full_name'          => $info['full_name'],
                'cedula'             => $info['cedula'] ?? '',
                'avatar'             => $info['avatar'],
                'sede_id'            => $info['sede_id'],
                'sede_nombre'        => $info['sede_nombre'],
                'perfil_id'          => $info['perfil_id'],
                'perfil_nombre'      => $info['perfil_nombre'],
                'rol_ids'            => $info['rol_ids'],
                'roles_texto'        => $info['roles_texto'],
                'roles'              => $info['roles_texto'],
                'modulos_ids'        => $info['modulos_ids'],
                'modulos_texto'      => $info['modulos_texto'],
                'etiqueta_identidad' => $info['etiqueta_identidad'],
                'es_staff'           => $info['es_staff'],
                'lastMessage'        => 'Inicia una conversación',
                'time'               => '',
                'unreadCount'        => 0,
                'last_message_time'  => 0,
                'is_new'             => !in_array($uid, $contactIds, true),
            ];
        }

        return response()->json($salida);
    }

    private function puedeEscribirA(int $userId, int $targetUserId): bool
    {
        if ($userId === $targetUserId) {
            return false;
        }

        $activos = DB::table('user')
            ->whereIn('id_use', [$userId, $targetUserId])
            ->where('status_id', 1)
            ->whereNull('deleted_at')
            ->count();

        if ($activos < 2) {
            return false;
        }

        $rolesPorUsuario = Conversation::obtenerRolesActivosPorUsuarios([$userId, $targetUserId]);
        $currentEsStaff = Conversation::rolesSonStaff($rolesPorUsuario->get($userId, collect()));
        $targetEsStaff = Conversation::rolesSonStaff($rolesPorUsuario->get($targetUserId, collect()));

        if (!$currentEsStaff) {
            if (Conversation::tienenCitaPsicologica($userId, $targetUserId)) {
                return true;
            }
            if ($targetEsStaff && Conversation::staffYaEscribioAEstudiante($targetUserId, $userId)) {
                return true;
            }
            return false;
        }

        if ($targetEsStaff) {
            return true;
        }

        if (Conversation::esStaffAutorizadoEstudiantes($userId)) {
            return true;
        }

        if (Conversation::esPsicologoUsuario($userId)) {
            return Conversation::tienenCitaPsicologica($targetUserId, $userId)
                || Conversation::obtenerConversacion($userId, $targetUserId) !== null;
        }

        return false;
    }

    public function ping(Request $request)
    {
        $request->validate(['chat_activo_use_id' => 'required|integer']);

        $userId = (int) Auth::id();
        $target = (int) $request->chat_activo_use_id;

        if ($this->puedeEscribirA($userId, $target)) {
            Message::registrarActividadChat($userId, $target);
            return response()->json(['status' => 'success']);
        }

        return response()->json(['status' => 'error', 'message' => 'No autorizado'], 403);
    }

    public function fetchMessages($targetUserId)
    {
        $userId = (int) Auth::id();
        $targetId = (int) $targetUserId;

        if (!$this->puedeEscribirA($userId, $targetId)) {
            return response()->json(['error' => 'No autorizado'], 403);
        }

        $conversation = Conversation::obtenerOUCrearConversacion($userId, $targetId);

        Message::marcarLeidos($conversation->id, $targetId);
        SaludNotification::limpiarNotificacionesMensajes($userId, $targetId);
        Message::cancelarNotificacionesPendientes($userId, $targetId);
        $this->invalidarCacheUsuario($userId);

        $rawMessages = Conversation::obtenerMensajes($conversation->id);
        $messages = $rawMessages->map(fn ($msg) => $this->formatearMensaje($msg, $userId));

        return response()->json([
            'messages'        => $messages,
            'conversation_id' => $conversation->id,
        ]);
    }

    public function sendMessage(Request $request, $targetUserId)
    {
        $request->validate(['body' => 'required|string|max:4000']);

        $userId = (int) Auth::id();
        $targetId = (int) $targetUserId;

        if (!$this->puedeEscribirA($userId, $targetId)) {
            return response()->json(['error' => 'No tienes permiso para iniciar esta conversación.'], 403);
        }

        $conversation = Conversation::obtenerOUCrearConversacion($userId, $targetId);
        $message = Message::crearMensaje($conversation->id, $userId, trim((string) $request->body));
        $this->invalidarCacheUsuario($targetId);

        try {
            broadcast(new MessageSent($message))->toOthers();
        } catch (\Throwable $e) {
            Log::error('Error broadcasting message: ' . $e->getMessage());
        }

        return response()->json($this->formatearMensaje($message, $userId));
    }

    public function crearGrupo(Request $request)
    {
        $userId = (int) Auth::id();
        if (!Conversation::esStaffUsuario($userId)) {
            return response()->json(['error' => 'No autorizado para crear grupos.'], 403);
        }

        $validated = $request->validate([
            'nombre_grupo'      => 'required|string|max:120',
            'descripcion_grupo' => 'nullable|string|max:255',
            'tipo_grupo'        => 'nullable|string|max:40',
            'mod_id'            => 'nullable|integer|exists:modulo,id_mod',
            'sed_id'            => 'nullable|integer|exists:sede,id_sed',
            'miembros'          => 'required|array|min:1',
            'miembros.*'        => 'integer|exists:user,id_use',
        ]);

        $conversationId = Conversation::crearGrupo($validated, $userId, $validated['miembros']);
        $grupo = Conversation::obtenerGrupoPorId($conversationId);
        $participantes = Conversation::obtenerParticipantesGrupo($conversationId);
        $grupo->participantes_count = $participantes->count();
        $grupo->es_admin_grupo = true;
        $grupo->ultimo_leido_at = now();

        $esSuperAdmin = Conversation::esSuperAdminUsuario($userId);

        return response()->json([
            'group'         => $this->formatearContactoGrupo($grupo, $userId, $esSuperAdmin, null, '', 0),
            'participantes' => $participantes,
        ], 201);
    }

    public function fetchGroupMessages(int $conversationId)
    {
        $userId = (int) Auth::id();
        $grupo = Conversation::obtenerGrupoPorId($conversationId);
        if (!$grupo) {
            return response()->json(['error' => 'Grupo no encontrado.'], 404);
        }

        if (!Conversation::esParticipanteGrupo($conversationId, $userId)) {
            return response()->json(['error' => 'No perteneces a este grupo.'], 403);
        }

        Conversation::marcarGrupoLeido($conversationId, $userId);
        $this->invalidarCacheUsuario($userId);

        $rawMessages = Conversation::obtenerMensajes($conversationId);
        $senderIds = $rawMessages->pluck('sender_id')->map(fn ($id) => (int) $id)->unique()->values()->all();
        $identidades = Conversation::obtenerIdentidadesUsuarios($senderIds);

        $messages = $rawMessages->map(function ($msg) use ($userId, $identidades) {
            $sid = (int) $msg->sender_id;
            $remitente = $identidades[$sid] ?? ['name' => 'Usuario', 'roles_texto' => '', 'perfil_nombre' => '', 'etiqueta_identidad' => '', 'avatar' => 'US'];

            return $this->formatearMensaje($msg, $userId, $remitente);
        });

        $participantes = Conversation::obtenerParticipantesGrupo($conversationId);
        $esAdminGrupo = Conversation::esAdminGrupo($conversationId, $userId)
            || Conversation::esSuperAdminUsuario($userId);

        return response()->json([
            'messages'        => $messages,
            'conversation_id' => $conversationId,
            'es_admin_grupo'  => $esAdminGrupo,
            'participantes'   => $participantes,
        ]);
    }

    public function sendGroupMessage(Request $request, int $conversationId)
    {
        $request->validate(['body' => 'required|string|max:4000']);

        $userId = (int) Auth::id();
        $grupo = Conversation::obtenerGrupoPorId($conversationId);
        if (!$grupo) {
            return response()->json(['error' => 'Grupo no encontrado.'], 404);
        }

        if (!Conversation::esParticipanteGrupo($conversationId, $userId)) {
            return response()->json(['error' => 'No perteneces a este grupo.'], 403);
        }

        $message = Message::crearMensaje($conversationId, $userId, trim((string) $request->body));
        Conversation::marcarGrupoLeido($conversationId, $userId);
        $this->invalidarCacheGrupo($conversationId, $userId);

        try {
            broadcast(new MessageSent($message))->toOthers();
        } catch (\Throwable $e) {
            Log::error('Error broadcasting group message: ' . $e->getMessage());
        }

        $identidades = Conversation::obtenerIdentidadesUsuarios([$userId]);
        $remitente = $identidades[$userId] ?? ['name' => 'Usuario', 'roles_texto' => '', 'perfil_nombre' => '', 'etiqueta_identidad' => '', 'avatar' => 'US'];

        return response()->json($this->formatearMensaje($message, $userId, $remitente));
    }

    public function editarMensaje(Request $request, int $messageId)
    {
        $validated = $request->validate([
            'body' => 'required|string|max:4000',
        ]);

        $userId = (int) Auth::id();
        $msg = DB::table('messages')->where('id', $messageId)->first();

        if (!$msg) {
            return response()->json(['error' => 'Mensaje no encontrado.'], 404);
        }

        if ((int) $msg->sender_id !== $userId) {
            return response()->json(['error' => 'Solo puedes editar tus propios mensajes.'], 403);
        }

        if (!empty($msg->deleted_at)) {
            return response()->json(['error' => 'No se puede editar un mensaje eliminado.'], 422);
        }

        $nuevoTexto = trim((string) $validated['body']);
        if ($nuevoTexto === '') {
            return response()->json(['error' => 'El mensaje no puede quedar vacío.'], 422);
        }

        $ahora = now();
        DB::table('messages')->where('id', $messageId)->update([
            'body'       => $nuevoTexto,
            'edited_at'  => $ahora,
            'updated_at' => $ahora,
        ]);

        $actualizado = DB::table('messages')->where('id', $messageId)->first();
        $conv = DB::table('conversations')->where('id', $actualizado->conversation_id)->first();
        $remitente = null;
        if ($conv && !empty($conv->es_grupo)) {
            $identidades = Conversation::obtenerIdentidadesUsuarios([$userId]);
            $remitente = $identidades[$userId] ?? ['name' => 'Usuario', 'roles_texto' => '', 'perfil_nombre' => '', 'etiqueta_identidad' => '', 'avatar' => 'US'];
        }

        return response()->json($this->formatearMensaje($actualizado, $userId, $remitente));
    }

    public function eliminarMensaje(int $messageId)
    {
        $userId = (int) Auth::id();
        $msg = DB::table('messages')->where('id', $messageId)->first();

        if (!$msg) {
            return response()->json(['error' => 'Mensaje no encontrado.'], 404);
        }

        if ((int) $msg->sender_id !== $userId) {
            return response()->json(['error' => 'Solo puedes eliminar tus propios mensajes.'], 403);
        }

        $ahora = now();
        DB::table('messages')->where('id', $messageId)->update([
            'deleted_at' => $ahora,
            'updated_at' => $ahora,
        ]);

        $actualizado = DB::table('messages')->where('id', $messageId)->first();
        $conv = DB::table('conversations')->where('id', $actualizado->conversation_id)->first();
        $remitente = null;
        if ($conv) {
            if (!empty($conv->es_grupo)) {
                $this->invalidarCacheGrupo((int) $conv->id, $userId);
                $identidades = Conversation::obtenerIdentidadesUsuarios([$userId]);
                $remitente = $identidades[$userId] ?? ['name' => 'Usuario', 'roles_texto' => '', 'perfil_nombre' => '', 'etiqueta_identidad' => '', 'avatar' => 'US'];
            } elseif (empty($msg->read_at)) {
                $destId = (int) $conv->user_one_id === $userId ? (int) $conv->user_two_id : (int) $conv->user_one_id;
                $this->invalidarCacheUsuario($destId);
            }
        }

        return response()->json($this->formatearMensaje($actualizado, $userId, $remitente));
    }

    public function resumenNoLeidos()
    {
        $userId = (int) Auth::id();

        $convPrivadas = DB::table('conversations')
            ->where('es_grupo', false)
            ->where(function ($q) use ($userId) {
                $q->where('user_one_id', $userId)
                  ->orWhere('user_two_id', $userId);
            })
            ->pluck('id')
            ->all();

        $noLeidosPrivados = 0;
        $ultimoPrivado = null;
        if (!empty($convPrivadas)) {
            $privStats = DB::table('messages')
                ->whereIn('conversation_id', $convPrivadas)
                ->where('sender_id', '!=', $userId)
                ->whereNull('read_at')
                ->whereNull('deleted_at')
                ->selectRaw('COUNT(*) as total, MAX(id) as max_id')
                ->first();

            $noLeidosPrivados = (int) ($privStats->total ?? 0);
            if (!empty($privStats->max_id)) {
                $ultimoPrivado = DB::table('messages')
                    ->where('id', (int) $privStats->max_id)
                    ->first(['id', 'conversation_id', 'sender_id', 'body', 'created_at']);
            }
        }

        $grupos = DB::table('conversations as c')
            ->join('conversation_participants as cp', 'cp.conversation_id', '=', 'c.id')
            ->where('c.es_grupo', true)
            ->where('cp.use_id', $userId)
            ->get(['c.id', 'c.nombre_grupo', 'cp.ultimo_leido_at'])
            ->keyBy('id');

        $noLeidosGrupos = 0;
        $ultimoGrupo = null;
        if ($grupos->isNotEmpty()) {
            $gruposStats = DB::table('messages as m')
                ->join('conversation_participants as cp', function ($join) use ($userId) {
                    $join->on('cp.conversation_id', '=', 'm.conversation_id')
                        ->where('cp.use_id', '=', $userId);
                })
                ->whereIn('m.conversation_id', $grupos->keys()->all())
                ->where('m.sender_id', '!=', $userId)
                ->whereNull('m.deleted_at')
                ->whereRaw("m.created_at > COALESCE(cp.ultimo_leido_at, '1970-01-01 00:00:00')")
                ->groupBy('m.conversation_id')
                ->select('m.conversation_id', DB::raw('COUNT(*) as total'), DB::raw('MAX(m.id) as max_id'))
                ->get();

            $maxGrupoMsgId = 0;
            foreach ($gruposStats as $stat) {
                $noLeidosGrupos += (int) $stat->total;
                if ((int) $stat->max_id > $maxGrupoMsgId) {
                    $maxGrupoMsgId = (int) $stat->max_id;
                }
            }

            if ($maxGrupoMsgId > 0) {
                $ultimoGrupo = DB::table('messages')
                    ->where('id', $maxGrupoMsgId)
                    ->first(['id', 'conversation_id', 'sender_id', 'body', 'created_at']);
                if ($ultimoGrupo && $grupos->has($ultimoGrupo->conversation_id)) {
                    $ultimoGrupo->nombre_grupo = $grupos->get($ultimoGrupo->conversation_id)->nombre_grupo;
                }
            }
        }

        $masReciente = null;
        $esGrupo = false;
        if ($ultimoPrivado && $ultimoGrupo) {
            if ((int) $ultimoGrupo->id > (int) $ultimoPrivado->id) {
                $masReciente = $ultimoGrupo;
                $esGrupo = true;
            } else {
                $masReciente = $ultimoPrivado;
            }
        } elseif ($ultimoGrupo) {
            $masReciente = $ultimoGrupo;
            $esGrupo = true;
        } elseif ($ultimoPrivado) {
            $masReciente = $ultimoPrivado;
        }

        $latest = null;
        if ($masReciente) {
            $identidades = Conversation::obtenerIdentidadesUsuarios([(int) $masReciente->sender_id]);
            $remitente = $identidades[(int) $masReciente->sender_id]['name'] ?? 'Usuario';
            $latest = [
                'id'              => (int) $masReciente->id,
                'conversation_id' => (int) $masReciente->conversation_id,
                'es_grupo'        => $esGrupo,
                'sender_name'     => $esGrupo ? ($masReciente->nombre_grupo . ' · ' . $remitente) : $remitente,
                'body'            => mb_strimwidth((string) $masReciente->body, 0, 100, '...'),
                'time'            => Carbon::parse($masReciente->created_at)->format('h:i A'),
            ];
        }

        return response()->json([
            'total_unread' => $noLeidosPrivados + $noLeidosGrupos,
            'latest'       => $latest,
        ]);
    }

    public function agregarMiembrosGrupo(Request $request, int $conversationId)
    {
        $userId = (int) Auth::id();
        $grupo = Conversation::obtenerGrupoPorId($conversationId);
        if (!$grupo) {
            return response()->json(['error' => 'Grupo no encontrado.'], 404);
        }

        $esAdmin = Conversation::esAdminGrupo($conversationId, $userId)
            || Conversation::esSuperAdminUsuario($userId);

        if (!$esAdmin) {
            return response()->json(['error' => 'Solo administradores del grupo pueden agregar miembros.'], 403);
        }

        $validated = $request->validate([
            'miembros'   => 'required|array|min:1',
            'miembros.*' => 'integer|exists:user,id_use',
        ]);

        Conversation::agregarMiembrosGrupo($conversationId, $validated['miembros']);

        return response()->json([
            'participantes' => Conversation::obtenerParticipantesGrupo($conversationId),
        ]);
    }

    public function salirOEliminarMiembroGrupo(Request $request, int $conversationId, int $memberUserId)
    {
        $userId = (int) Auth::id();
        $grupo = Conversation::obtenerGrupoPorId($conversationId);
        if (!$grupo) {
            return response()->json(['error' => 'Grupo no encontrado.'], 404);
        }

        if (!Conversation::esParticipanteGrupo($conversationId, $userId) && !Conversation::esSuperAdminUsuario($userId)) {
            return response()->json(['error' => 'No perteneces a este grupo.'], 403);
        }

        $esAdmin = Conversation::esAdminGrupo($conversationId, $userId)
            || Conversation::esSuperAdminUsuario($userId);

        if ($userId !== $memberUserId && !$esAdmin) {
            return response()->json(['error' => 'No tienes permiso para eliminar a este miembro.'], 403);
        }

        Conversation::eliminarMiembroGrupo($conversationId, $memberUserId);

        return response()->json([
            'status'        => 'ok',
            'left'          => $userId === $memberUserId,
            'participantes' => Conversation::obtenerParticipantesGrupo($conversationId),
        ]);
    }
}
