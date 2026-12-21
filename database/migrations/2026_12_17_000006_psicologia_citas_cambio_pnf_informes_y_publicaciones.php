<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('orientacion_cambio_pnf')) {
            Schema::create('orientacion_cambio_pnf', function (Blueprint $table) {
                $table->id('id_ocp');
                $table->foreignId('estudiante_use_id')->constrained('user', 'id_use')->restrictOnDelete()->cascadeOnUpdate();
                $table->foreignId('psicologo_use_id')->nullable()->constrained('user', 'id_use')->nullOnDelete()->cascadeOnUpdate();
                $table->foreignId('laa_id')->nullable()->constrained('lapso_academico', 'id_laa')->nullOnDelete()->cascadeOnUpdate();
                $table->foreignId('prg_origen_id')->nullable()->constrained('programa', 'id_prg')->nullOnDelete()->cascadeOnUpdate();
                $table->foreignId('prg_destino_id')->constrained('programa', 'id_prg')->restrictOnDelete()->cascadeOnUpdate();
                $table->text('motivo_estudiante_ocp');
                $table->string('estado_ocp', 30)->default('pendiente');
                $table->boolean('requiere_exposicion_motivos_ocp')->default(false);
                $table->boolean('exposicion_consignada_ocp')->default(false);
                $table->text('observacion_exposicion_ocp')->nullable();
                $table->string('recomendacion_final_ocp', 40)->nullable();
                $table->timestamps();
                $table->auditoria();
            });
        }

        if (! Schema::hasTable('informe_psicologico')) {
            Schema::create('informe_psicologico', function (Blueprint $table) {
                $table->id('id_ips');
                $table->string('codigo_ips', 40)->unique();
                $table->foreignId('paciente_use_id')->constrained('user', 'id_use')->restrictOnDelete()->cascadeOnUpdate();
                $table->foreignId('psicologo_use_id')->constrained('user', 'id_use')->restrictOnDelete()->cascadeOnUpdate();
                $table->foreignId('cps_id')->nullable()->constrained('cita_psicologica', 'id_cps')->nullOnDelete()->cascadeOnUpdate();
                $table->foreignId('ocp_id')->nullable()->constrained('orientacion_cambio_pnf', 'id_ocp')->nullOnDelete()->cascadeOnUpdate();
                $table->foreignId('laa_id')->nullable()->constrained('lapso_academico', 'id_laa')->nullOnDelete()->cascadeOnUpdate();
                $table->string('tipo_informe_ips', 35)->default('resumen_atencion');
                $table->string('solicitado_por_ips', 35)->default('paciente');
                $table->text('motivo_referencia_ips')->nullable();
                $table->text('resumen_emitible_ips');
                $table->text('recomendaciones_ips')->nullable();
                $table->string('estado_ips', 25)->default('emitido');
                $table->boolean('enviado_bienestar_ips')->default(true);
                $table->string('correo_destino_ips', 255)->nullable();
                $table->timestamp('enviado_correo_en_ips')->nullable();
                $table->timestamps();
                $table->auditoria();
            });
        }

        if (Schema::hasTable('cita_psicologica')) {
            Schema::table('cita_psicologica', function (Blueprint $table) {
                if (! Schema::hasColumn('cita_psicologica', 'laa_id')) {
                    $table->foreignId('laa_id')->nullable()->constrained('lapso_academico', 'id_laa')->nullOnDelete()->cascadeOnUpdate();
                }
                if (! Schema::hasColumn('cita_psicologica', 'tipo_cita_cps')) {
                    $table->string('tipo_cita_cps', 30)->default('regular');
                }
                if (! Schema::hasColumn('cita_psicologica', 'ocp_id')) {
                    $table->foreignId('ocp_id')->nullable()->constrained('orientacion_cambio_pnf', 'id_ocp')->nullOnDelete()->cascadeOnUpdate();
                }
                if (! Schema::hasColumn('cita_psicologica', 'fecha_propuesta_paciente_cps')) {
                    $table->date('fecha_propuesta_paciente_cps')->nullable();
                }
                if (! Schema::hasColumn('cita_psicologica', 'hora_propuesta_paciente_cps')) {
                    $table->time('hora_propuesta_paciente_cps')->nullable();
                }
                if (! Schema::hasColumn('cita_psicologica', 'motivo_posponer_cps')) {
                    $table->text('motivo_posponer_cps')->nullable();
                }
                if (! Schema::hasColumn('cita_psicologica', 'exige_exposicion_motivos_cps')) {
                    $table->boolean('exige_exposicion_motivos_cps')->default(false);
                }
            });
        }

        if (Schema::hasTable('grupo_horario_atencion')) {
            Schema::table('grupo_horario_atencion', function (Blueprint $table) {
                if (! Schema::hasColumn('grupo_horario_atencion', 'laa_id')) {
                    $table->foreignId('laa_id')->nullable()->constrained('lapso_academico', 'id_laa')->nullOnDelete()->cascadeOnUpdate();
                }
            });
        }

        if (Schema::hasTable('publicaciones')) {
            Schema::table('publicaciones', function (Blueprint $table) {
                if (! Schema::hasColumn('publicaciones', 'publicar_homepage')) {
                    $table->boolean('publicar_homepage')->default(false);
                }
                if (! Schema::hasColumn('publicaciones', 'acb_id')) {
                    $table->unsignedBigInteger('acb_id')->nullable()->index();
                }
                if (! Schema::hasColumn('publicaciones', 'prg_id')) {
                    $table->foreignId('prg_id')->nullable()->constrained('programa', 'id_prg')->nullOnDelete()->cascadeOnUpdate();
                }
                if (! Schema::hasColumn('publicaciones', 'seccion_pub')) {
                    $table->string('seccion_pub', 50)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('publicaciones')) {
            Schema::table('publicaciones', function (Blueprint $table) {
                if (Schema::hasColumn('publicaciones', 'prg_id')) {
                    $table->dropConstrainedForeignId('prg_id');
                }
                foreach (['publicar_homepage', 'acb_id', 'seccion_pub'] as $col) {
                    if (Schema::hasColumn('publicaciones', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('grupo_horario_atencion')) {
            Schema::table('grupo_horario_atencion', function (Blueprint $table) {
                if (Schema::hasColumn('grupo_horario_atencion', 'laa_id')) {
                    $table->dropConstrainedForeignId('laa_id');
                }
            });
        }

        if (Schema::hasTable('cita_psicologica')) {
            Schema::table('cita_psicologica', function (Blueprint $table) {
                if (Schema::hasColumn('cita_psicologica', 'ocp_id')) {
                    $table->dropConstrainedForeignId('ocp_id');
                }
                if (Schema::hasColumn('cita_psicologica', 'laa_id')) {
                    $table->dropConstrainedForeignId('laa_id');
                }
                foreach ([
                    'tipo_cita_cps',
                    'fecha_propuesta_paciente_cps',
                    'hora_propuesta_paciente_cps',
                    'motivo_posponer_cps',
                    'exige_exposicion_motivos_cps',
                ] as $col) {
                    if (Schema::hasColumn('cita_psicologica', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        Schema::dropIfExists('informe_psicologico');
        Schema::dropIfExists('orientacion_cambio_pnf');
    }
};
