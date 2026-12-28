<?php

namespace App\Models\salud;

use App\Models\Usuario;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class Notification extends Model
{
    protected $table = 'notifications';

    protected $fillable = [
        'type',
        'notifiable_type',
        'notifiable_id',
        'data',
        'read_at',
    ];

    protected $casts = [
        'data' => 'array',
        'read_at' => 'datetime',
    ];

    public static function obtenerPorIdYUsuario($id, $userId)
    {
        return DB::table('notifications')
            ->where('id', $id)
            ->where('notifiable_id', $userId)
            ->first();
    }

    /**
     * Mapa cacheado (1 sola consulta cada 10 min) de nombres largos -> cortos de psicólogos.
     */
    protected static function mapaNombresPsicologos(): array
    {
        return Cache::remember('psicologos_nombres_cortos', 600, function () {
            $filas = DB::table('user as u')
                ->join('persona as p', 'p.id_per', '=', 'u.per_id')
                ->join('usuario_rol as ur', 'ur.use_id', '=', 'u.id_use')
                ->join('rol as r', 'r.id_rol', '=', 'ur.rol_id')
                ->whereRaw("LOWER(COALESCE(r.slug_rol, '')) = 'psicologo' OR LOWER(COALESCE(r.nombre_rol, '')) LIKE '%psicolog%'")
                ->whereNull('r.deleted_at')
                ->select('p.nombres_per', 'p.apellidos_per')
                ->distinct()
                ->get();

            $replacements = [];
            foreach ($filas as $psi) {
                $nombres = trim((string) ($psi->nombres_per ?? ''));
                $apellidos = trim((string) ($psi->apellidos_per ?? ''));
                $fullName = trim($nombres . ' ' . $apellidos);
                if ($fullName !== '') {
                    $firstName = explode(' ', $nombres)[0] ?? '';
                    $firstLastName = explode(' ', $apellidos)[0] ?? '';
                    $shortName = trim($firstName . ' ' . $firstLastName);
                    if ($shortName !== '' && $shortName !== $fullName) {
                        $replacements[$fullName] = $shortName;
                    }
                }
            }

            return $replacements;
        });
    }

    public static function obtenerNotificacionesRecientes($userId)
    {
        $fechaLimite = now()->subMonth();

        $notificaciones = DB::table('notifications')
            ->where('notifiable_type', Usuario::class)
            ->where('notifiable_id', $userId)
            ->where('created_at', '>=', $fechaLimite)
            ->orderByDesc('created_at')
            ->limit(40)
            ->get();

        if ($notificaciones->isEmpty()) {
            return $notificaciones;
        }

        $replacements = static::mapaNombresPsicologos();

        return $notificaciones->map(function ($notif) use ($replacements) {
            $data = is_string($notif->data) ? json_decode($notif->data, true) : $notif->data;

            if (is_array($data) && ! empty($replacements)) {
                if (isset($data['body'])) {
                    $data['body'] = strtr((string) $data['body'], $replacements);
                }
                if (isset($data['psicologo_name']) && isset($replacements[$data['psicologo_name']])) {
                    $data['psicologo_name'] = $replacements[$data['psicologo_name']];
                }
            }

            $notif->data = $data;

            return $notif;
        });
    }

    /**
     * Devuelve en 1 sola consulta las notificaciones recientes y el conteo de no leídas para la barra superior.
     */
    public static function obtenerResumenBarra($userId): array
    {
        if (! $userId) {
            return ['unread' => 0, 'items' => collect()];
        }

        return Cache::remember("notif_barra_u{$userId}", 20, function () use ($userId) {
            $items = static::obtenerNotificacionesRecientes($userId);
            $unread = $items->whereNull('read_at')->count();

            return [
                'unread' => $unread,
                'items' => $items,
            ];
        });
    }

    public static function olvidarCacheUsuario($userId): void
    {
        if ($userId) {
            Cache::forget("notif_barra_u{$userId}");
        }
    }

    public static function obtenerConteoNoLeidas($userId)
    {
        return DB::table('notifications')
            ->where('notifiable_type', Usuario::class)
            ->where('notifiable_id', $userId)
            ->where('created_at', '>=', now()->subMonth())
            ->whereNull('read_at')
            ->count();
    }

    public static function marcarComoLeida($id)
    {
        $userId = DB::table('notifications')->where('id', $id)->value('notifiable_id');
        $res = DB::table('notifications')->where('id', $id)->update(['read_at' => now()]);
        static::olvidarCacheUsuario($userId);

        return $res;
    }

    public static function marcarTodasComoLeidas($userId)
    {
        $res = DB::table('notifications')
            ->where('notifiable_id', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
        static::olvidarCacheUsuario($userId);

        return $res;
    }

    public static function limpiarNotificacionesMensajes($userId, $targetUserId)
    {
        try {
            DB::beginTransaction();
            $notifications = DB::table('notifications')
                ->where('notifiable_id', $userId)
                ->where('type', 'App\Notifications\NewMessageNotification')
                ->whereNull('read_at')
                ->get();

            $ids = [];
            foreach ($notifications as $notification) {
                $data = json_decode($notification->data, true);
                if (($data['sender_id'] ?? null) == $targetUserId) {
                    $ids[] = $notification->id;
                }
            }

            if (! empty($ids)) {
                DB::table('notifications')
                    ->whereIn('id', $ids)
                    ->update(['read_at' => now(), 'updated_at' => now()]);
            }
            DB::commit();
            static::olvidarCacheUsuario($userId);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
