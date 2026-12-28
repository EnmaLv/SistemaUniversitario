<?php

namespace App\Models\salud;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Conversation
{
    public static function obtenerUsuarioUno($userOneId)
    {
        return DB::table('user')->where('id_use', $userOneId)->first();
    }

    public static function obtenerUsuarioDos($userTwoId)
    {
        return DB::table('user')->where('id_use', $userTwoId)->first();
    }

    public static function obtenerMensajes($conversationId)
    {
        return DB::table('messages')
            ->where('conversation_id', $conversationId)
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();
    }

    public static function obtenerConversacion($userId, $targetUserId)
    {
        return DB::table('conversations')
            ->where('es_grupo', false)
            ->where(function ($outer) use ($userId, $targetUserId) {
                $outer->where(function ($query) use ($userId, $targetUserId) {
                    $query->where('user_one_id', $userId)->where('user_two_id', $targetUserId);
                })->orWhere(function ($query) use ($userId, $targetUserId) {
                    $query->where('user_one_id', $targetUserId)->where('user_two_id', $userId);
                });
            })
            ->first();
    }

    public static function obtenerOUCrearConversacion($userId, $targetUserId)
    {
        $conv = self::obtenerConversacion($userId, $targetUserId);
        if (!$conv) {
            try {
                DB::beginTransaction();
                $ahora = now();
                $id = DB::table('conversations')->insertGetId([
                    'user_one_id' => $userId,
                    'user_two_id' => $targetUserId,
                    'es_grupo'    => false,
                    'created_at'  => $ahora,
                    'updated_at'  => $ahora,
                ], 'id');

                $participantes = [
                    [
                        'conversation_id' => $id,
                        'use_id'          => $userId,
                        'es_admin_grupo'  => false,
                        'ultimo_leido_at' => null,
                        'created_at'      => $ahora,
                        'updated_at'      => $ahora,
                    ],
                ];
                if ((int) $targetUserId !== (int) $userId) {
                    $participantes[] = [
                        'conversation_id' => $id,
                        'use_id'          => $targetUserId,
                        'es_admin_grupo'  => false,
                        'ultimo_leido_at' => null,
                        'created_at'      => $ahora,
                        'updated_at'      => $ahora,
                    ];
                }
                DB::table('conversation_participants')->insertOrIgnore($participantes);

                DB::commit();
                $conv = DB::table('conversations')->where('id', $id)->first();
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        }
        return $conv;
    }

    public static function obtenerRolesActivosUsuario(int $userId): Collection
    {
        return DB::table('usuario_rol')
            ->join('rol', 'usuario_rol.rol_id', '=', 'rol.id_rol')
            ->where('usuario_rol.use_id', $userId)
            ->where('usuario_rol.status_id', 1)
            ->whereNull('usuario_rol.deleted_at')
            ->where('rol.status_id', 1)
            ->whereNull('rol.deleted_at')
            ->get(['rol.id_rol', 'rol.nombre_rol', 'rol.slug_rol']);
    }

    public static function obtenerRolesActivosPorUsuarios(array $userIds): Collection
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (empty($ids)) {
            return collect();
        }

        return DB::table('usuario_rol')
            ->join('rol', 'usuario_rol.rol_id', '=', 'rol.id_rol')
            ->whereIn('usuario_rol.use_id', $ids)
            ->where('usuario_rol.status_id', 1)
            ->whereNull('usuario_rol.deleted_at')
            ->where('rol.status_id', 1)
            ->whereNull('rol.deleted_at')
            ->get(['usuario_rol.use_id', 'rol.id_rol', 'rol.nombre_rol', 'rol.slug_rol'])
            ->groupBy('use_id');
    }

    public static function rolesSonStaff(Collection $roles): bool
    {
        if ($roles->isEmpty()) {
            return false;
        }

        foreach ($roles as $rol) {
            $slug = mb_strtolower(trim((string) $rol->slug_rol));
            if ($slug !== '' && !in_array($slug, ['paciente', 'becario'], true)) {
                return true;
            }
            if ($slug === '') {
                $nombre = mb_strtolower(trim((string) $rol->nombre_rol));
                if ($nombre !== '' && !in_array($nombre, ['paciente', 'becario'], true)) {
                    return true;
                }
            }
        }

        return false;
    }

    public static function esStaffUsuario(int $userId): bool
    {
        return self::rolesSonStaff(self::obtenerRolesActivosUsuario($userId));
    }

    public static function esSuperAdminUsuario(int $userId): bool
    {
        $superAdmins = array_map('mb_strtolower', (array) config('permisos.roles_superadmin', []));
        $roles = self::obtenerRolesActivosUsuario($userId);

        return $roles->contains(function ($rol) use ($superAdmins) {
            return in_array(mb_strtolower(trim((string) $rol->slug_rol)), $superAdmins, true)
                || in_array(mb_strtolower(trim((string) $rol->nombre_rol)), $superAdmins, true);
        });
    }

    public static function esPsicologoUsuario(int $userId): bool
    {
        $rolesPsicologo = array_map('mb_strtolower', (array) config('permisos.roles_psicologo', ['psicologo', 'psicólogo']));
        $roles = self::obtenerRolesActivosUsuario($userId);

        return $roles->contains(function ($rol) use ($rolesPsicologo) {
            return in_array(mb_strtolower(trim((string) $rol->slug_rol)), $rolesPsicologo, true)
                || in_array(mb_strtolower(trim((string) $rol->nombre_rol)), $rolesPsicologo, true);
        });
    }

    public static function esStaffAutorizadoEstudiantes(int $userId): bool
    {
        if (self::esSuperAdminUsuario($userId)) {
            return true;
        }

        $roles = self::obtenerRolesActivosUsuario($userId);
        foreach ($roles as $rol) {
            $slug = mb_strtolower(trim((string) $rol->slug_rol));
            $nombre = mb_strtolower(trim((string) $rol->nombre_rol));
            $texto = $slug . ' ' . $nombre;

            foreach (['administrador', 'secretaria', 'coordinador', 'bienestar', 'doctor', 'docente'] as $clave) {
                if (str_contains($texto, $clave)) {
                    return true;
                }
            }
        }

        return false;
    }

    public static function tienenCitaPsicologica(int $pacienteUserId, int $psicologoUserId): bool
    {
        return DB::table('cita_psicologica')
            ->where('paciente_use_id', $pacienteUserId)
            ->where('psicologo_use_id', $psicologoUserId)
            ->whereNull('deleted_at')
            ->exists();
    }

    public static function staffYaEscribioAEstudiante(int $staffUserId, int $studentUserId): bool
    {
        $conv = self::obtenerConversacion($staffUserId, $studentUserId);
        if (!$conv) {
            return false;
        }

        return DB::table('messages')
            ->where('conversation_id', $conv->id)
            ->where('sender_id', $staffUserId)
            ->exists();
    }

    public static function obtenerIdsContactosPermitidos(int $userId, ?bool $esStaff = null): array
    {
        $esStaff = $esStaff ?? self::esStaffUsuario($userId);
        $ids = collect();

        if (!$esStaff) {
            $psicologos = DB::table('cita_psicologica')
                ->where('paciente_use_id', $userId)
                ->whereNull('deleted_at')
                ->distinct()
                ->pluck('psicologo_use_id');
            $ids = $ids->merge($psicologos);

            $convIds = DB::table('conversations')
                ->where('es_grupo', false)
                ->where(function ($q) use ($userId) {
                    $q->where('user_one_id', $userId)
                      ->orWhere('user_two_id', $userId);
                })
                ->pluck('id')
                ->all();

            if (!empty($convIds)) {
                $remitentes = DB::table('messages')
                    ->whereIn('conversation_id', $convIds)
                    ->where('sender_id', '!=', $userId)
                    ->distinct()
                    ->pluck('sender_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                if (!empty($remitentes)) {
                    $rolesPorRemitente = self::obtenerRolesActivosPorUsuarios($remitentes);
                    foreach ($remitentes as $remId) {
                        if (self::rolesSonStaff($rolesPorRemitente->get($remId, collect()))) {
                            $ids->push($remId);
                        }
                    }
                }
            }
        } else {
            $staffIds = DB::table('usuario_rol')
                ->join('rol', 'usuario_rol.rol_id', '=', 'rol.id_rol')
                ->join('user', 'usuario_rol.use_id', '=', 'user.id_use')
                ->where('usuario_rol.use_id', '!=', $userId)
                ->where('usuario_rol.status_id', 1)
                ->whereNull('usuario_rol.deleted_at')
                ->where('rol.status_id', 1)
                ->whereNull('rol.deleted_at')
                ->where('user.status_id', 1)
                ->whereNull('user.deleted_at')
                ->whereNotIn(DB::raw('LOWER(COALESCE(rol.slug_rol, \'\'))'), ['paciente', 'becario'])
                ->pluck('usuario_rol.use_id');

            $ids = $ids->merge($staffIds);

            $convsConMensajes = DB::table('conversations')
                ->where('es_grupo', false)
                ->where(function ($q) use ($userId) {
                    $q->where('user_one_id', $userId)
                      ->orWhere('user_two_id', $userId);
                })
                ->whereExists(function ($sub) {
                    $sub->select(DB::raw(1))
                        ->from('messages')
                        ->whereColumn('messages.conversation_id', 'conversations.id');
                })
                ->get(['user_one_id', 'user_two_id']);

            foreach ($convsConMensajes as $conv) {
                $otroId = (int) $conv->user_one_id === $userId
                    ? (int) $conv->user_two_id
                    : (int) $conv->user_one_id;
                if ($otroId > 0 && $otroId !== $userId) {
                    $ids->push($otroId);
                }
            }
        }

        return $ids
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0 && $id !== $userId)
            ->unique()
            ->values()
            ->all();
    }

    public static function obtenerIdentidadesUsuarios(array $userIds): array
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (empty($userIds)) {
            return [];
        }

        $usuarios = DB::table('user')
            ->join('persona', 'user.per_id', '=', 'persona.id_per')
            ->leftJoin('sede', 'persona.sed_id', '=', 'sede.id_sed')
            ->leftJoin('perfil', 'persona.id_perfil', '=', 'perfil.id_perfil')
            ->whereIn('user.id_use', $userIds)
            ->where('user.status_id', 1)
            ->whereNull('user.deleted_at')
            ->get([
                'user.id_use',
                'user.username_use',
                'persona.cedula_per',
                'persona.nombres_per',
                'persona.segundo_nombre_per',
                'persona.apellidos_per',
                'persona.segundo_apellido_per',
                'persona.sed_id as sede_id',
                'sede.nombre_sed as sede_nombre',
                'persona.id_perfil as perfil_id',
                'perfil.nombre_perfil as perfil_nombre',
            ]);

        if ($usuarios->isEmpty()) {
            return [];
        }

        $idsEncontrados = $usuarios->pluck('id_use')->all();

        $rolesRaw = DB::table('usuario_rol')
            ->join('rol', 'usuario_rol.rol_id', '=', 'rol.id_rol')
            ->whereIn('usuario_rol.use_id', $idsEncontrados)
            ->where('usuario_rol.status_id', 1)
            ->whereNull('usuario_rol.deleted_at')
            ->where('rol.status_id', 1)
            ->whereNull('rol.deleted_at')
            ->get(['usuario_rol.use_id', 'rol.id_rol', 'rol.nombre_rol', 'rol.slug_rol']);

        $rolesPorUsuario = $rolesRaw->groupBy('use_id');
        $rolIds = $rolesRaw->pluck('id_rol')->unique()->values()->all();

        $modulosPorRol = collect();
        if (!empty($rolIds)) {
            $modulosPorRol = DB::table('rol_modulo')
                ->join('modulo', 'rol_modulo.mod_id', '=', 'modulo.id_mod')
                ->whereIn('rol_modulo.rol_id', $rolIds)
                ->whereNull('rol_modulo.deleted_at')
                ->where('modulo.status_id', 1)
                ->whereNull('modulo.deleted_at')
                ->get(['rol_modulo.rol_id', 'modulo.id_mod', 'modulo.nombre_mod'])
                ->groupBy('rol_id');
        }

        $modulosExtraPorUsuario = DB::table('usuario_modulo')
            ->join('modulo', 'usuario_modulo.mod_id', '=', 'modulo.id_mod')
            ->whereIn('usuario_modulo.use_id', $idsEncontrados)
            ->where('usuario_modulo.status_id', 1)
            ->whereNull('usuario_modulo.deleted_at')
            ->where('modulo.status_id', 1)
            ->whereNull('modulo.deleted_at')
            ->get(['usuario_modulo.use_id', 'modulo.id_mod', 'modulo.nombre_mod'])
            ->groupBy('use_id');

        $superAdminSlugs = array_map('mb_strtolower', (array) config('permisos.roles_superadmin', []));
        $resultado = [];

        foreach ($usuarios as $u) {
            $uid = (int) $u->id_use;
            $nombres = trim((string) ($u->nombres_per ?? ''));
            $segundoNombre = trim((string) ($u->segundo_nombre_per ?? ''));
            $apellidos = trim((string) ($u->apellidos_per ?? ''));
            $segundoApellido = trim((string) ($u->segundo_apellido_per ?? ''));
            $fullName = trim(implode(' ', array_filter([$nombres, $segundoNombre, $apellidos, $segundoApellido], fn ($v) => $v !== ''))) ?: $u->username_use;
            $firstName = explode(' ', $nombres)[0] ?? '';
            $firstLastName = explode(' ', $apellidos)[0] ?? '';
            $shortName = trim($firstName . ' ' . $firstLastName) ?: $fullName;

            $roles = $rolesPorUsuario->get($uid, collect());
            $rolIdsUsuario = $roles->pluck('id_rol')->map(fn ($v) => (int) $v)->unique()->values()->all();
            $rolSlugsUsuario = $roles->pluck('slug_rol')->map(fn ($s) => mb_strtolower(trim((string) $s)))->filter()->unique()->values()->all();

            $esSuperAdmin = $roles->contains(function ($r) use ($superAdminSlugs) {
                return in_array(mb_strtolower(trim((string) $r->slug_rol)), $superAdminSlugs, true)
                    || in_array(mb_strtolower(trim((string) $r->nombre_rol)), $superAdminSlugs, true);
            });

            $esStaff = false;
            foreach ($rolSlugsUsuario as $slug) {
                if (!in_array($slug, ['paciente', 'becario'], true)) {
                    $esStaff = true;
                    break;
                }
            }

            $rolesVisibles = $esStaff
                ? $roles->filter(fn ($r) => !in_array(mb_strtolower(trim((string) $r->slug_rol)), ['paciente', 'becario'], true))
                : $roles;
            $rolesTexto = $rolesVisibles->pluck('nombre_rol')->unique()->implode(', ');

            $modulosMap = [];
            foreach ($rolesVisibles as $r) {
                foreach ($modulosPorRol->get($r->id_rol, collect()) as $m) {
                    $modulosMap[(int) $m->id_mod] = $m->nombre_mod;
                }
            }
            foreach ($modulosExtraPorUsuario->get($uid, collect()) as $m) {
                $modulosMap[(int) $m->id_mod] = $m->nombre_mod;
            }

            $modulosIds = array_keys($modulosMap);
            $modulosTexto = $esSuperAdmin
                ? 'Bienestar Estudiantil / Administración'
                : implode(', ', array_unique(array_values($modulosMap)));

            $sedeNombre = $u->sede_nombre ? trim((string) $u->sede_nombre) : null;
            $sedeEtiqueta = $sedeNombre
                ? (stripos($sedeNombre, 'sede') === 0 ? $sedeNombre : 'Sede ' . $sedeNombre)
                : null;

            $perfilNombre = $u->perfil_nombre ? trim((string) $u->perfil_nombre) : null;

            $parteRol = $rolesTexto ?: $perfilNombre;
            $parteModulo = $modulosTexto !== ''
                ? $modulosTexto
                : ($rolesTexto && $perfilNombre && mb_strtolower($perfilNombre) !== mb_strtolower($rolesTexto) ? $perfilNombre : null);

            $etiquetaIdentidad = implode(' · ', array_values(array_filter([
                $parteRol,
                $parteModulo,
                $sedeEtiqueta,
            ], fn ($v) => $v !== null && $v !== '')));

            $resultado[$uid] = [
                'id'                 => $uid,
                'username_use'       => $u->username_use,
                'cedula'             => trim((string) ($u->cedula_per ?? '')),
                'name'               => $shortName,
                'full_name'          => $fullName,
                'avatar'             => strtoupper(mb_substr($shortName, 0, 2)),
                'sede_id'            => $u->sede_id ? (int) $u->sede_id : null,
                'sede_nombre'        => $sedeNombre,
                'perfil_id'          => $u->perfil_id ? (int) $u->perfil_id : null,
                'perfil_nombre'      => $perfilNombre,
                'rol_ids'            => $rolIdsUsuario,
                'rol_slugs'          => $rolSlugsUsuario,
                'roles_texto'        => $rolesTexto,
                'modulos_ids'        => $modulosIds,
                'modulos_texto'      => $modulosTexto,
                'etiqueta_identidad' => $etiquetaIdentidad,
                'es_superadmin'      => $esSuperAdmin,
                'es_staff'           => $esStaff,
            ];
        }

        return $resultado;
    }

    public static function obtenerGruposUsuario(int $userId): Collection
    {
        $grupos = DB::table('conversations')
            ->join('conversation_participants', 'conversations.id', '=', 'conversation_participants.conversation_id')
            ->leftJoin('modulo', 'conversations.mod_id', '=', 'modulo.id_mod')
            ->leftJoin('sede', 'conversations.sed_id', '=', 'sede.id_sed')
            ->where('conversations.es_grupo', true)
            ->where('conversation_participants.use_id', $userId)
            ->select(
                'conversations.*',
                'conversation_participants.es_admin_grupo',
                'conversation_participants.ultimo_leido_at',
                'modulo.nombre_mod as mod_nombre',
                'sede.nombre_sed as sede_nombre'
            )
            ->orderByDesc('conversations.updated_at')
            ->get();

        if ($grupos->isEmpty()) {
            return collect();
        }

        $groupIds = $grupos->pluck('id')->all();
        $conteos = DB::table('conversation_participants')
            ->whereIn('conversation_id', $groupIds)
            ->select('conversation_id', DB::raw('COUNT(*) as total'))
            ->groupBy('conversation_id')
            ->pluck('total', 'conversation_id');

        return $grupos->map(function ($g) use ($conteos) {
            $g->participantes_count = (int) ($conteos[$g->id] ?? 0);
            return $g;
        });
    }

    public static function obtenerGrupoPorId(int $conversationId): ?object
    {
        return DB::table('conversations')
            ->leftJoin('modulo', 'conversations.mod_id', '=', 'modulo.id_mod')
            ->leftJoin('sede', 'conversations.sed_id', '=', 'sede.id_sed')
            ->where('conversations.id', $conversationId)
            ->where('conversations.es_grupo', true)
            ->select(
                'conversations.*',
                'modulo.nombre_mod as mod_nombre',
                'sede.nombre_sed as sede_nombre'
            )
            ->first();
    }

    public static function esParticipanteGrupo(int $conversationId, int $userId): bool
    {
        return DB::table('conversation_participants')
            ->where('conversation_id', $conversationId)
            ->where('use_id', $userId)
            ->exists();
    }

    public static function esAdminGrupo(int $conversationId, int $userId): bool
    {
        return DB::table('conversation_participants')
            ->where('conversation_id', $conversationId)
            ->where('use_id', $userId)
            ->where('es_admin_grupo', true)
            ->exists();
    }

    public static function obtenerParticipantesGrupo(int $conversationId): Collection
    {
        $filas = DB::table('conversation_participants')
            ->where('conversation_id', $conversationId)
            ->orderByDesc('es_admin_grupo')
            ->orderBy('created_at')
            ->get(['use_id', 'es_admin_grupo', 'ultimo_leido_at']);

        if ($filas->isEmpty()) {
            return collect();
        }

        $identidades = self::obtenerIdentidadesUsuarios($filas->pluck('use_id')->all());

        return $filas->map(function ($fila) use ($identidades) {
            $uid = (int) $fila->use_id;
            $info = $identidades[$uid] ?? null;
            if (!$info) {
                return null;
            }
            $info['es_admin_grupo'] = (bool) $fila->es_admin_grupo;
            return $info;
        })->filter()->values();
    }

    public static function crearGrupo(array $datos, int $creadorId, array $miembrosIds): int
    {
        return DB::transaction(function () use ($datos, $creadorId, $miembrosIds) {
            $ahora = now();
            $conversationId = DB::table('conversations')->insertGetId([
                'user_one_id'       => null,
                'user_two_id'       => null,
                'es_grupo'          => true,
                'nombre_grupo'      => trim((string) $datos['nombre_grupo']),
                'descripcion_grupo' => isset($datos['descripcion_grupo']) && trim((string) $datos['descripcion_grupo']) !== ''
                    ? trim((string) $datos['descripcion_grupo'])
                    : null,
                'tipo_grupo'        => $datos['tipo_grupo'] ?? 'mixto',
                'mod_id'            => $datos['mod_id'] ?? null,
                'sed_id'            => $datos['sed_id'] ?? null,
                'creado_por_use_id' => $creadorId,
                'created_at'        => $ahora,
                'updated_at'        => $ahora,
            ], 'id');

            $participantes = [
                [
                    'conversation_id' => $conversationId,
                    'use_id'          => $creadorId,
                    'es_admin_grupo'  => true,
                    'ultimo_leido_at' => $ahora,
                    'created_at'      => $ahora,
                    'updated_at'      => $ahora,
                ],
            ];

            $otros = array_values(array_unique(array_filter(
                array_map('intval', $miembrosIds),
                fn ($id) => $id > 0 && $id !== $creadorId
            )));

            foreach ($otros as $miembroId) {
                $participantes[] = [
                    'conversation_id' => $conversationId,
                    'use_id'          => $miembroId,
                    'es_admin_grupo'  => false,
                    'ultimo_leido_at' => null,
                    'created_at'      => $ahora,
                    'updated_at'      => $ahora,
                ];
            }

            DB::table('conversation_participants')->insertOrIgnore($participantes);

            return $conversationId;
        });
    }

    public static function agregarMiembrosGrupo(int $conversationId, array $miembrosIds): void
    {
        $ahora = now();
        $filas = [];
        foreach (array_unique(array_map('intval', $miembrosIds)) as $uid) {
            if ($uid > 0) {
                $filas[] = [
                    'conversation_id' => $conversationId,
                    'use_id'          => $uid,
                    'es_admin_grupo'  => false,
                    'ultimo_leido_at' => null,
                    'created_at'      => $ahora,
                    'updated_at'      => $ahora,
                ];
            }
        }

        if (!empty($filas)) {
            DB::table('conversation_participants')->insertOrIgnore($filas);
            DB::table('conversations')->where('id', $conversationId)->update(['updated_at' => $ahora]);
        }
    }

    public static function eliminarMiembroGrupo(int $conversationId, int $memberUserId): void
    {
        DB::transaction(function () use ($conversationId, $memberUserId) {
            DB::table('conversation_participants')
                ->where('conversation_id', $conversationId)
                ->where('use_id', $memberUserId)
                ->delete();

            $tieneAdmin = DB::table('conversation_participants')
                ->where('conversation_id', $conversationId)
                ->where('es_admin_grupo', true)
                ->exists();

            if (!$tieneAdmin) {
                $siguiente = DB::table('conversation_participants')
                    ->where('conversation_id', $conversationId)
                    ->orderBy('created_at')
                    ->first();
                if ($siguiente) {
                    DB::table('conversation_participants')
                        ->where('id_cpa', $siguiente->id_cpa)
                        ->update(['es_admin_grupo' => true, 'updated_at' => now()]);
                }
            }

            DB::table('conversations')->where('id', $conversationId)->update(['updated_at' => now()]);
        });
    }

    public static function marcarGrupoLeido(int $conversationId, int $userId): void
    {
        $ahora = now();
        DB::table('conversation_participants')
            ->where('conversation_id', $conversationId)
            ->where('use_id', $userId)
            ->update([
                'ultimo_leido_at' => $ahora,
                'updated_at'      => $ahora,
            ]);
    }
}
