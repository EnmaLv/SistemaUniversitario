<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('condicion_atencion_persona')) {
            Schema::create('condicion_atencion_persona', function (Blueprint $table) {
                $table->id('id_coa');
                $table->foreignId('per_id')->unique()->constrained('persona', 'id_per')->cascadeOnDelete()->cascadeOnUpdate();
                $table->boolean('tiene_condicion_coa')->default(false);
                $table->string('tipo_condicion_coa', 150)->nullable();
                $table->text('detalle_condicion_coa')->nullable();
                $table->boolean('requiere_acompanante_coa')->default(false);
                $table->timestamps();
                $table->auditoria();
            });
        }

        if (! Schema::hasTable('representante_persona')) {
            Schema::create('representante_persona', function (Blueprint $table) {
                $table->id('id_rpe');
                $table->foreignId('per_id')->constrained('persona', 'id_per')->cascadeOnDelete()->cascadeOnUpdate();
                $table->string('parentesco_rpe', 40)->default('madre');
                $table->string('cedula_rpe', 20)->nullable();
                $table->string('nombres_rpe', 150);
                $table->string('apellidos_rpe', 150);
                $table->string('telefono_rpe', 40);
                $table->string('correo_rpe', 190)->nullable();
                $table->string('direccion_rpe', 255)->nullable();
                $table->timestamps();
                $table->auditoria();
            });
        }

        if (! Schema::hasTable('familiar_comunidad')) {
            Schema::create('familiar_comunidad', function (Blueprint $table) {
                $table->id('id_fco');
                $table->foreignId('familiar_per_id')->unique()->constrained('persona', 'id_per')->cascadeOnDelete()->cascadeOnUpdate();
                $table->foreignId('titular_per_id')->constrained('persona', 'id_per')->restrictOnDelete()->cascadeOnUpdate();
                $table->string('parentesco_fco', 50);
                $table->string('estado_autorizacion_fco', 25)->default('pendiente');
                $table->foreignId('autorizado_por_use_id')->nullable()->constrained('user', 'id_use')->nullOnDelete()->cascadeOnUpdate();
                $table->timestamp('autorizado_en_fco')->nullable();
                $table->text('observacion_fco')->nullable();
                $table->timestamps();
                $table->auditoria();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('familiar_comunidad');
        Schema::dropIfExists('representante_persona');
        Schema::dropIfExists('condicion_atencion_persona');
    }
};
