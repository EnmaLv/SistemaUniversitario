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
        if (!Schema::hasTable('formato_impresion_global')) {
            Schema::create('formato_impresion_global', function (Blueprint $table) {
                $table->id('id_fig');
                $table->string('modo_encabezado_fig', 30)->default('cintillo');
                $table->string('cintillo_path_fig', 255)->nullable()->default('img/encabezado.png');
                $table->string('logo_izq_path_fig', 255)->nullable()->default('img/ministerioLogo.jpg');
                $table->string('logo_der_path_fig', 255)->nullable()->default('img/Logo.png');
                $table->string('linea1_membrete_fig', 255)->nullable();
                $table->string('linea2_membrete_fig', 255)->nullable();
                $table->string('linea3_membrete_fig', 255)->nullable();
                $table->unsignedSmallInteger('alto_encabezado_mm_fig')->default(18);
                $table->string('modo_pie_fig', 30)->default('texto');
                $table->string('pie_imagen_path_fig', 255)->nullable()->default('img/pie.png');
                $table->string('pie_texto_fig', 500)->nullable();
                $table->boolean('mostrar_paginacion_fig')->default(true);
                $table->string('tamano_papel_fig', 20)->default('letter');
                $table->unsignedSmallInteger('margen_superior_mm_fig')->default(26);
                $table->unsignedSmallInteger('margen_inferior_mm_fig')->default(22);
                $table->unsignedSmallInteger('margen_izquierdo_mm_fig')->default(18);
                $table->unsignedSmallInteger('margen_derecho_mm_fig')->default(18);
                $table->string('color_acento_fig', 20)->default('#991b1b');
                $table->string('fuente_fig', 60)->default('Helvetica');
                $table->unsignedTinyInteger('status_id')->default(1);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('plantilla_documento')) {
            Schema::create('plantilla_documento', function (Blueprint $table) {
                $table->id('id_pld');
                $table->string('codigo_pld', 80)->unique();
                $table->string('modulo_pld', 40)->index();
                $table->string('nombre_pld', 180);
                $table->string('descripcion_pld', 350)->nullable();
                $table->string('formatos_pld', 30)->default('pdf');
                $table->string('orientacion_pld', 20)->default('portrait');
                $table->string('titulo_documento_pld', 255);
                $table->string('subtitulo_documento_pld', 255)->nullable();
                $table->string('alineacion_titulo_pld', 20)->default('center');
                $table->smallInteger('offset_titulo_x_mm_pld')->default(0);
                $table->unsignedSmallInteger('tamano_titulo_px_pld')->default(16);
                $table->text('texto_intro_pld')->nullable();
                $table->text('texto_cierre_pld')->nullable();
                $table->json('bloques_json_pld')->nullable();
                $table->json('firmas_json_pld')->nullable();
                $table->json('campos_bd_json_pld')->nullable();
                $table->unsignedTinyInteger('status_id')->default(1);
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plantilla_documento');
        Schema::dropIfExists('formato_impresion_global');
    }
};
