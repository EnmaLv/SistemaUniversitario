<?php

namespace App\Models\Bienestar;

use App\Models\Modulo;
use App\Traits\RegistraAutoria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class TipoActividadBienestar extends Model
{
    use RegistraAutoria;
    use SoftDeletes;

    public const DEFINICIONES_POR_MODULO = [
        'psicologia' => [
            'taller'             => 'Taller',
            'charla'             => 'Charla',
            'orientacion_grupal' => 'Orientación grupal',
            'jornada'            => 'Jornada preventiva',
        ],
        'deporte' => [
            'entrenamiento'    => 'Entrenamiento',
            'evento_deportivo' => 'Evento deportivo',
            'recreacion'       => 'Actividad recreativa',
            'torneo'           => 'Torneo',
        ],
    ];

    protected $table = 'tipo_actividad_bienestar';

    protected $primaryKey = 'id_tab';

    protected $fillable = [
        'mod_id',
        'nombre_tab',
        'codigo_tab',
        'descripcion_tab',
        'status_id',
    ];

    protected $casts = [
        'mod_id'    => 'integer',
        'status_id' => 'integer',
    ];

    public function modulo()
    {
        return $this->belongsTo(Modulo::class, 'mod_id', 'id_mod');
    }

    public function actividades()
    {
        return $this->hasMany(ActividadBienestar::class, 'tab_id', 'id_tab');
    }

    public static function asegurarPorModulo(int $modId, string $keyMod): void
    {
        $clave = mb_strtolower($keyMod);
        $definiciones = self::DEFINICIONES_POR_MODULO[$clave] ?? ['evento_general' => 'Actividad general'];
        $existentes = static::query()
            ->where('mod_id', $modId)
            ->pluck('codigo_tab')
            ->all();

        foreach ($definiciones as $codigo => $nombre) {
            if (! in_array($codigo, $existentes, true)) {
                static::create([
                    'mod_id'     => $modId,
                    'nombre_tab' => $nombre,
                    'codigo_tab' => $codigo,
                    'status_id'  => 1,
                ]);
            }
        }
    }

    public static function deModulo(string $keyMod)
    {
        $modulo = DB::table('modulo')
            ->whereRaw('LOWER(key_mod) = ?', [mb_strtolower($keyMod)])
            ->whereNull('deleted_at')
            ->first(['id_mod', 'key_mod']);

        if (! $modulo) {
            return collect();
        }

        static::asegurarPorModulo((int) $modulo->id_mod, (string) $modulo->key_mod);

        return static::query()
            ->where('mod_id', (int) $modulo->id_mod)
            ->where('status_id', 1)
            ->orderBy('id_tab')
            ->get();
    }

    public static function idPorModuloYCodigo(string $keyMod, string $codigo): ?int
    {
        $modulo = DB::table('modulo')
            ->whereRaw('LOWER(key_mod) = ?', [mb_strtolower($keyMod)])
            ->whereNull('deleted_at')
            ->first(['id_mod', 'key_mod']);

        if (! $modulo) {
            return null;
        }

        static::asegurarPorModulo((int) $modulo->id_mod, (string) $modulo->key_mod);

        $id = static::query()
            ->where('mod_id', (int) $modulo->id_mod)
            ->where('codigo_tab', $codigo)
            ->value('id_tab');

        return $id === null ? null : (int) $id;
    }
}
