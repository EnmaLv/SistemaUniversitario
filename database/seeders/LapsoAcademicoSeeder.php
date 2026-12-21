<?php

namespace Database\Seeders;

use App\Models\Becas\Lapso;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class LapsoAcademicoSeeder extends Seeder
{
    public function run(): void
    {
        $hoy = Carbon::today();

        $definiciones = [
            [
                'codigo_laa'              => '2026-I',
                'fecha_inicio_laa'        => Carbon::create(2026, 1, 15),
                'fecha_fin_laa'           => Carbon::create(2026, 7, 15),
                'permite_solicitudes_laa' => true,
            ],
            [
                'codigo_laa'              => '2026-II',
                'fecha_inicio_laa'        => Carbon::create(2026, 9, 15),
                'fecha_fin_laa'           => Carbon::create(2027, 2, 15),
                'permite_solicitudes_laa' => true,
            ],
        ];

        foreach ($definiciones as $datos) {
            Lapso::firstOrCreate(
                ['codigo_laa' => $datos['codigo_laa']],
                $datos + ['es_actual_laa' => false]
            );
        }

        if (! Lapso::where('es_actual_laa', true)->exists()) {
            $vigente = Lapso::query()
                ->whereDate('fecha_inicio_laa', '<=', $hoy)
                ->where(fn ($q) => $q->whereNull('fecha_fin_laa')->orWhereDate('fecha_fin_laa', '>=', $hoy))
                ->orderByDesc('fecha_inicio_laa')
                ->first()
                ?? Lapso::query()->orderByDesc('fecha_inicio_laa')->first();

            if ($vigente) {
                $vigente->update(['es_actual_laa' => true]);
            }
        }
    }
}
