<?php

namespace App\Models\salud;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class EstadoAnimo
{
    public static function buscarYPaginar($busqueda = null, $porPagina = 10)
    {
        $query = DB::table('estado_animo')->whereNull('estado_animo.deleted_at');

        if (!empty($busqueda)) {
            $query->where(function ($q) use ($busqueda) {
                $q->where('nombre_esa', 'ilike', '%' . $busqueda . '%')
                  ->when(ctype_digit((string) $busqueda), fn ($s) => $s->orWhere('valor_esa', (int) $busqueda));
            });
        }

        return $query->orderBy('valor_esa', 'asc')->paginate($porPagina);
    }

    public static function valoresDisponibles($excluirId = null)
    {
        $query = DB::table('estado_animo')
            ->whereNull('estado_animo.deleted_at');
            
        if ($excluirId) {
            $query->where('id_esa', '!=', $excluirId);
        }
        $ocupados = $query->pluck('valor_esa')->toArray();
        $disponibles = [];
        for ($i = 1; $i <= 10; $i++) {
            if (!in_array($i, $ocupados)) {
                $disponibles[] = $i;
            }
        }
        return $disponibles;
    }

    public static function nombreExiste($nombre, $excluirId = null)
    {
        return DB::table('estado_animo')
            ->whereNull('estado_animo.deleted_at')
            ->when($excluirId, fn ($q) => $q->where('id_esa', '!=', $excluirId))
            ->whereRaw('LOWER(nombre_esa) = ?', [mb_strtolower($nombre)])
            ->exists();
    }

    public static function crear($datos)
    {
        return DB::table('estado_animo')->insert([
            'nombre_esa' => $datos['nombre'],
            'valor_esa' => $datos['valor'],
            'created_id' => Auth::id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public static function obtenerPorId($id)
    {
        return DB::table('estado_animo')
            ->whereNull('estado_animo.deleted_at')
            ->where('id_esa', $id)
            ->first();
    }

    public static function idsEnUsoUltimaNota(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (empty($ids)) {
            return [];
        }

        $sub = DB::table('cita_psicologica')
            ->selectRaw('DISTINCT ON (paciente_use_id) esa_id')
            ->where('estado_cita_cps', 'realizada')
            ->where('status_id', 1)
            ->whereNull('deleted_at')
            ->orderBy('paciente_use_id')
            ->orderByDesc('fecha_cps')
            ->orderByDesc('hora_cps')
            ->orderByDesc('id_cps');

        return DB::query()
            ->fromSub($sub, 'ultimas')
            ->whereIn('esa_id', $ids)
            ->distinct()
            ->pluck('esa_id')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    public static function enUsoUltimaNota($id)
    {
        return in_array((int) $id, self::idsEnUsoUltimaNota([(int) $id]), true);
    }

    public static function eliminar($id)
    {
        if (self::enUsoUltimaNota($id)) {
            throw new \Exception('No se puede eliminar este estado de ánimo porque está registrado en la última nota de evolución de un paciente.');
        }

        return DB::table('estado_animo')
            ->where('id_esa', $id)
            ->whereNull('deleted_at')
            ->update([
                'deleted_at' => Carbon::now(),
                'updated_id' => Auth::id(),
                'updated_at' => Carbon::now(),
            ]);
    }

    public static function actualizar($id, $datos)
    {
        if (self::enUsoUltimaNota($id)) {
            throw new \Exception('No se puede editar este estado de ánimo porque está registrado en la última nota de evolución de un paciente.');
        }

        return DB::table('estado_animo')
            ->where('id_esa', $id)
            ->whereNull('deleted_at')
            ->update([
                'nombre_esa' => $datos['nombre'],
                'valor_esa' => $datos['valor'],
                'updated_id' => Auth::id(),
                'updated_at' => Carbon::now(),
            ]);
    }

    public static function obtenerActivos()
    {
        return DB::table('estado_animo')->whereNull('estado_animo.deleted_at')->get();
    }

    public static function obtenerNombrePorId($id)
    {
        return DB::table('estado_animo')
            ->where('id_esa', $id)
            ->value('nombre_esa');
    }
}
