<?php

namespace App\Models\salud;

use App\Models\Pnf;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Publicacion extends Model
{
    protected $table = 'publicaciones';

    protected $fillable = [
        'psicologo_id',
        'titulo',
        'contenido',
        'alcance',
        'tipo',
        'color_fondo',
        'media_path',
        'estatus',
        'publicar_homepage',
        'acb_id',
        'prg_id',
        'seccion_pub',
    ];

    protected $attributes = [
        'contenido' => '',
        'alcance' => 'todos',
        'tipo' => 'texto',
        'estatus' => 1,
        'publicar_homepage' => false,
    ];

    protected $casts = [
        'publicar_homepage' => 'boolean',
    ];

    public function psicologo()
    {
        return $this->belongsTo(Usuario::class, 'psicologo_id', 'id_use');
    }

    public function programa()
    {
        return $this->belongsTo(Pnf::class, 'prg_id', 'id_prg');
    }

    public function scopeActivas($query)
    {
        return $query->where('estatus', 1);
    }

    public static function byPsicologo($psicologoId)
    {
        $query = self::activas()
            ->with(['programa'])
            ->select('publicaciones.*')
            ->selectSub(function ($sub) {
                $sub->from('publicacion_reacciones')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('publicacion_reacciones.publicacion_id', 'publicaciones.id');
            }, 'reacciones_count')
            ->where('psicologo_id', $psicologoId)
            ->latest('publicaciones.created_at');

        return self::adjuntarDatosTaller($query->get());
    }

    public static function findById($id)
    {
        return self::activas()
            ->where('id', $id)
            ->first();
    }

    public static function forPacientes(?Usuario $viewer = null)
    {
        $query = self::activas()
            ->with(['psicologo.persona', 'programa'])
            ->join('user', 'publicaciones.psicologo_id', '=', 'user.id_use')
            ->select('publicaciones.*')
            ->selectSub(function ($sub) {
                $sub->from('publicacion_reacciones')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('publicacion_reacciones.publicacion_id', 'publicaciones.id');
            }, 'reacciones_count');

        if ($viewer) {
            $viewerId = (int) $viewer->id_use;
            $query->selectSub(function ($sub) use ($viewerId) {
                $sub->from('publicacion_reacciones')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('publicacion_reacciones.publicacion_id', 'publicaciones.id')
                    ->where('publicacion_reacciones.paciente_id', $viewerId);
            }, 'usuario_reacciono');

            $esPsicologoOAdmin = $viewer->esPsicologo() || $viewer->esSuperAdmin() || $viewer->tieneRol(['Secretaria de Bienestar']);

            if (! $esPsicologoOAdmin) {
                $prgIds = [];
                if ($viewer->per_id) {
                    $prgIds = DB::table('persona_programa')
                        ->where('per_id', $viewer->per_id)
                        ->whereNull('deleted_at')
                        ->where('status_id', 1)
                        ->pluck('prg_id')
                        ->map(fn ($id) => (int) $id)
                        ->toArray();
                }

                $psicologoIds = DB::table('cita_psicologica')
                    ->where('paciente_use_id', $viewerId)
                    ->whereIn('estado_cita_cps', ['confirmada', 'realizada'])
                    ->whereNull('deleted_at')
                    ->pluck('psicologo_use_id')
                    ->map(fn ($id) => (int) $id)
                    ->unique()
                    ->toArray();

                $query->where(function ($q) use ($prgIds, $psicologoIds) {
                    $q->where('publicaciones.alcance', 'todos');

                    if (! empty($psicologoIds)) {
                        $q->orWhere(function ($sub) use ($psicologoIds) {
                            $sub->where('publicaciones.alcance', 'mis_pacientes')
                                ->whereIn('publicaciones.psicologo_id', $psicologoIds);
                        });
                    }

                    if (! empty($prgIds)) {
                        $q->orWhere(function ($sub) use ($prgIds) {
                            $sub->where('publicaciones.alcance', 'programa_seccion')
                                ->whereIn('publicaciones.prg_id', $prgIds);
                        });
                    }
                });
            }
        }

        $items = $query->latest('publicaciones.created_at')->take(30)->get();

        return self::adjuntarDatosTaller($items, $viewer);
    }

    public static function paraHomepage(int $limit = 6)
    {
        return self::activas()
            ->with(['psicologo.persona', 'programa'])
            ->where('publicar_homepage', true)
            ->whereIn('alcance', ['todos', 'programa_seccion'])
            ->select('publicaciones.*')
            ->selectSub(function ($sub) {
                $sub->from('publicacion_reacciones')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('publicacion_reacciones.publicacion_id', 'publicaciones.id');
            }, 'reacciones_count')
            ->latest('publicaciones.created_at')
            ->take($limit)
            ->get();
    }

    private static function adjuntarDatosTaller($items, ?Usuario $viewer = null)
    {
        $acbIds = $items->pluck('acb_id')->filter()->unique()->values()->all();
        if (empty($acbIds) || ! Schema::hasTable('actividad_bienestar') || ! Schema::hasTable('bloque_actividad_bienestar')) {
            return $items;
        }

        $talleres = DB::table('actividad_bienestar as acb')
            ->leftJoin('tipo_actividad_bienestar as tab', 'tab.id_tab', '=', 'acb.tab_id')
            ->leftJoin('sede as sed', 'sed.id_sed', '=', 'acb.sed_id')
            ->whereIn('acb.id_acb', $acbIds)
            ->whereNull('acb.deleted_at')
            ->select(
                'acb.*',
                'tab.nombre_tab',
                'sed.nombre_sed'
            )
            ->get()
            ->keyBy('id_acb');

        $bloques = DB::table('bloque_actividad_bienestar')
            ->whereIn('acb_id', $acbIds)
            ->whereNull('deleted_at')
            ->where('estado_bab', 'activo')
            ->orderBy('id_bab')
            ->get()
            ->groupBy('acb_id');

        $preinscritosBabIds = [];
        if ($viewer && $viewer->per_id && Schema::hasTable('inscripcion_actividad_bienestar')) {
            $allBabIds = $bloques->flatten(1)->pluck('id_bab')->all();
            if (! empty($allBabIds)) {
                $preinscritosBabIds = DB::table('inscripcion_actividad_bienestar')
                    ->where('per_id', $viewer->per_id)
                    ->whereIn('bab_id', $allBabIds)
                    ->where('estado_iab', 'inscrito')
                    ->whereNull('deleted_at')
                    ->pluck('bab_id')
                    ->all();
            }
        }

        return $items->map(function ($item) use ($talleres, $bloques, $preinscritosBabIds) {
            if ($item->acb_id && $talleres->has($item->acb_id)) {
                $taller = $talleres->get($item->acb_id);
                $primerBloque = ($bloques->get($item->acb_id) ?? collect())->first();
                $item->taller = $taller;
                $item->taller_bloque = $primerBloque;
                $item->ya_preregistrado = $primerBloque && in_array($primerBloque->id_bab, $preinscritosBabIds);
            } else {
                $item->taller = null;
                $item->taller_bloque = null;
                $item->ya_preregistrado = false;
            }
            return $item;
        });
    }

    public static function desactivar($id)
    {
        return self::where('id', $id)->update(['estatus' => 0]);
    }
}
