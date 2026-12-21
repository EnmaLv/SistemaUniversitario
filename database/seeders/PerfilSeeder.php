<?php

namespace Database\Seeders;

use App\Models\Perfil;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PerfilSeeder extends Seeder
{
    public function run(): void
    {
        $ahora = now();
        $nombres = array_values(array_unique(array_merge(Perfil::NOMBRES, [Perfil::ESTUDIANTE_EXTERNO])));

        foreach ($nombres as $nombre) {
            if (DB::table('perfil')->whereRaw('LOWER(nombre_perfil) = ?', [mb_strtolower($nombre)])->exists()) {
                continue;
            }

            DB::table('perfil')->insert([
                'nombre_perfil' => $nombre,
                'status_id'     => 1,
                'created_at'    => $ahora,
                'updated_at'    => $ahora,
            ]);
        }

        Perfil::limpiarCache();
    }
}
