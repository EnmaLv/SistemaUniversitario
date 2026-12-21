<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('plantilla_documento')) {
            return;
        }

        Schema::table('plantilla_documento', function (Blueprint $table) {
            if (!Schema::hasColumn('plantilla_documento', 'es_personalizada_pld')) {
                $table->boolean('es_personalizada_pld')->default(false)->index();
            }

            if (!Schema::hasColumn('plantilla_documento', 'fuente_datos_pld')) {
                $table->string('fuente_datos_pld', 80)->nullable();
            }

            if (!Schema::hasColumn('plantilla_documento', 'columnas_fuente_json_pld')) {
                $table->json('columnas_fuente_json_pld')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('plantilla_documento')) {
            return;
        }

        Schema::table('plantilla_documento', function (Blueprint $table) {
            if (Schema::hasColumn('plantilla_documento', 'columnas_fuente_json_pld')) {
                $table->dropColumn('columnas_fuente_json_pld');
            }

            if (Schema::hasColumn('plantilla_documento', 'fuente_datos_pld')) {
                $table->dropColumn('fuente_datos_pld');
            }

            if (Schema::hasColumn('plantilla_documento', 'es_personalizada_pld')) {
                $table->dropIndex(['es_personalizada_pld']);
                $table->dropColumn('es_personalizada_pld');
            }
        });
    }
};
