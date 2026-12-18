<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TipoActividadBienestarSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('modulo') || ! Schema::hasTable('tipo_actividad_bienestar')) {
            return;
        }

        $modulos = DB::table('modulo')->whereNull('deleted_at')->get(['id_mod', 'key_mod']);
        $ahora = now();

        $definiciones = [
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

        foreach ($modulos as $modulo) {
            $clave = mb_strtolower((string) $modulo->key_mod);
            $tipos = $definiciones[$clave] ?? ['evento_general' => 'Actividad general'];

            foreach ($tipos as $codigo => $nombre) {
                $existe = DB::table('tipo_actividad_bienestar')
                    ->where('mod_id', $modulo->id_mod)
                    ->where('codigo_tab', $codigo)
                    ->exists();

                if (! $existe) {
                    DB::table('tipo_actividad_bienestar')->insert([
                        'mod_id'     => $modulo->id_mod,
                        'nombre_tab' => $nombre,
                        'codigo_tab' => $codigo,
                        'status_id'  => 1,
                        'created_at' => $ahora,
                        'updated_at' => $ahora,
                    ]);
                }
            }
        }
    }
}
