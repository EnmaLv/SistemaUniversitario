<?php

namespace App\Models\salud;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CitaNotaEvolucion
{
    public static function obtenerPorCita($citaId)
    {
        return DB::table('cita_nota_evolucion')
            ->join('campo_nota_evolucion', 'cita_nota_evolucion.cne_id', '=', 'campo_nota_evolucion.id_cne')
            ->where('cita_nota_evolucion.cps_id', $citaId)
            ->whereNull('cita_nota_evolucion.deleted_at')
            ->whereNull('campo_nota_evolucion.deleted_at')
            ->select('cita_nota_evolucion.*', 'campo_nota_evolucion.titulo_cne')
            ->orderBy('campo_nota_evolucion.id_cne', 'asc')
            ->get();
    }

    public static function obtenerPorCitas(array $cpsIds)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $cpsIds))));
        if (empty($ids)) {
            return collect();
        }

        return DB::table('cita_nota_evolucion')
            ->join('campo_nota_evolucion', 'cita_nota_evolucion.cne_id', '=', 'campo_nota_evolucion.id_cne')
            ->whereIn('cita_nota_evolucion.cps_id', $ids)
            ->whereNull('cita_nota_evolucion.deleted_at')
            ->whereNull('campo_nota_evolucion.deleted_at')
            ->select('cita_nota_evolucion.*', 'campo_nota_evolucion.titulo_cne')
            ->orderBy('campo_nota_evolucion.id_cne', 'asc')
            ->get()
            ->groupBy('cps_id');
    }

    public static function guardarCampos($citaId, array $campos)
    {
        $limpios = [];
        foreach ($campos as $campoId => $contenido) {
            $txt = trim((string) $contenido);
            if ($txt !== '') {
                $limpios[(int) $campoId] = $txt;
            }
        }

        if (empty($limpios)) {
            return;
        }

        $existentes = DB::table('cita_nota_evolucion')
            ->where('cps_id', $citaId)
            ->whereIn('cne_id', array_keys($limpios))
            ->pluck('id_cno', 'cne_id')
            ->all();

        $ahora = now();
        $userId = Auth::id();
        $nuevos = [];

        foreach ($limpios as $campoId => $txt) {
            if (isset($existentes[$campoId])) {
                DB::table('cita_nota_evolucion')
                    ->where('id_cno', $existentes[$campoId])
                    ->update([
                        'contenido_cno' => $txt,
                        'updated_at' => $ahora,
                        'updated_id' => $userId,
                    ]);
            } else {
                $nuevos[] = [
                    'cps_id' => $citaId,
                    'cne_id' => $campoId,
                    'contenido_cno' => $txt,
                    'created_at' => $ahora,
                    'created_id' => $userId,
                    'updated_at' => $ahora,
                    'updated_id' => $userId,
                ];
            }
        }

        if (!empty($nuevos)) {
            DB::table('cita_nota_evolucion')->insert($nuevos);
        }
    }

    public static function guardarCampo($citaId, $campoId, $contenido)
    {
        return DB::table('cita_nota_evolucion')->updateOrInsert(
            ['cps_id' => $citaId, 'cne_id' => $campoId],
            function (bool $existe) use ($contenido) {
                $datos = [
                    'contenido_cno' => $contenido,
                    'updated_at' => now(),
                    'updated_id' => Auth::id(),
                ];

                if (!$existe) {
                    $datos['created_at'] = now();
                    $datos['created_id'] = Auth::id();
                }

                return $datos;
            }
        );
    }
}
