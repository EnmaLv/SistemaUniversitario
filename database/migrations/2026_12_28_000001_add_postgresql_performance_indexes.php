<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $indices = [
        ['notifications', 'idx_notif_user_created_read', ['notifiable_type', 'notifiable_id', 'created_at', 'read_at']],
        ['messages', 'idx_msg_conv_sender_read', ['conversation_id', 'sender_id', 'read_at']],
        ['messages', 'idx_msg_conv_created', ['conversation_id', 'created_at']],
        ['conversations', 'idx_conv_grupo_users', ['es_grupo', 'user_one_id', 'user_two_id']],
        ['conversation_participants', 'idx_conv_part_user_conv', ['use_id', 'conversation_id']],
        ['usuario_rol', 'idx_usuario_rol_use_status', ['use_id', 'status_id']],
        ['rol_permiso', 'idx_rol_permiso_rol_pmi', ['rol_id', 'pmi_id']],
        ['usuario_permiso', 'idx_usuario_permiso_use_status', ['use_id', 'status_id']],
        ['persona', 'idx_persona_sed_perfil', ['sed_id', 'id_perfil']],
        ['persona', 'idx_persona_cedula', ['cedula_per']],
        ['registro_comedor', 'idx_reg_comedor_sed_fecha', ['sed_id', 'fecha_comedor_rgc']],
        ['consulta_medica', 'idx_consulta_fecha_status', ['fecha_cme', 'status_id']],
        ['cita_psicologica', 'idx_cita_psi_fecha_estado', ['psicologo_use_id', 'fecha_cps', 'estado_cita_cps']],
        ['cita_psicologica', 'idx_cita_pac_estado_fecha', ['paciente_use_id', 'estado_cita_cps', 'fecha_cps']],
        ['viaje_transporte', 'idx_viaje_fecha_estado', ['fecha_inicio_vjt', 'estado_viaje_vjt']],
        ['solicitud_beneficio', 'idx_sol_ben_jnb_estado', ['jnb_id', 'estado_solicitud_sob']],
        ['movimiento_inventario', 'idx_mov_inv_sed_fecha', ['sed_id', 'created_at']],
        ['lote', 'idx_lote_pdt_status_venc', ['pdt_id', 'status_id', 'fecha_vencimiento_lot']],
        ['actividad_bienestar', 'idx_act_bienestar_sed_mod', ['sed_id', 'mod_id', 'status_id']],
        ['bitacora_sistema', 'idx_bitacora_created_use', ['created_at', 'use_id']],
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach ($this->indices as [$tabla, $nombre, $columnas]) {
            if (! Schema::hasTable($tabla)) {
                continue;
            }

            $todasExisten = true;
            foreach ($columnas as $col) {
                if (! Schema::hasColumn($tabla, $col)) {
                    $todasExisten = false;
                    break;
                }
            }

            if (! $todasExisten) {
                continue;
            }

            $colsSql = implode(', ', array_map(fn ($c) => "\"{$c}\"", $columnas));
            DB::statement("CREATE INDEX IF NOT EXISTS \"{$nombre}\" ON \"{$tabla}\" ({$colsSql})");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach ($this->indices as [, $nombre]) {
            DB::statement("DROP INDEX IF EXISTS \"{$nombre}\"");
        }
    }
};
