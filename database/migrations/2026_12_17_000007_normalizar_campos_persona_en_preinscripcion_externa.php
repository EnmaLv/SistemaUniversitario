<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('preinscripcion_externa_actividad')) {
            return;
        }

        Schema::table('preinscripcion_externa_actividad', function (Blueprint $table) {
            if (! Schema::hasColumn('preinscripcion_externa_actividad', 'fecha_nacimiento_pea')) {
                $table->date('fecha_nacimiento_pea')->nullable()->after('cedula_pea');
            }
            if (! Schema::hasColumn('preinscripcion_externa_actividad', 'segundo_nombre_pea')) {
                $table->string('segundo_nombre_pea', 100)->nullable()->after('nombres_pea');
            }
            if (! Schema::hasColumn('preinscripcion_externa_actividad', 'segundo_apellido_pea')) {
                $table->string('segundo_apellido_pea', 100)->nullable()->after('apellidos_pea');
            }
        });

        $registros = DB::table('preinscripcion_externa_actividad')
            ->select(['id_pea', 'nombres_pea', 'segundo_nombre_pea', 'apellidos_pea', 'segundo_apellido_pea'])
            ->get();

        foreach ($registros as $fila) {
            $cambios = [];

            if (empty($fila->segundo_nombre_pea) && ! empty($fila->nombres_pea)) {
                $partesNombre = preg_split('/\s+/u', trim((string) $fila->nombres_pea), 2);
                if (is_array($partesNombre) && count($partesNombre) === 2) {
                    $cambios['nombres_pea'] = $partesNombre[0];
                    $cambios['segundo_nombre_pea'] = $partesNombre[1];
                }
            }

            if (empty($fila->segundo_apellido_pea) && ! empty($fila->apellidos_pea)) {
                $partesApellido = preg_split('/\s+/u', trim((string) $fila->apellidos_pea), 2);
                if (is_array($partesApellido) && count($partesApellido) === 2) {
                    $cambios['apellidos_pea'] = $partesApellido[0];
                    $cambios['segundo_apellido_pea'] = $partesApellido[1];
                }
            }

            if ($cambios !== []) {
                DB::table('preinscripcion_externa_actividad')
                    ->where('id_pea', $fila->id_pea)
                    ->update($cambios);
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('preinscripcion_externa_actividad')) {
            return;
        }

        Schema::table('preinscripcion_externa_actividad', function (Blueprint $table) {
            foreach (['fecha_nacimiento_pea', 'segundo_nombre_pea', 'segundo_apellido_pea'] as $col) {
                if (Schema::hasColumn('preinscripcion_externa_actividad', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
