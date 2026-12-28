<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Índices complementarios para PostgreSQL cubriendo todos los módulos del sistema.
     *
     * Formato de cada entrada:
     *   [tabla, nombre_indice, columnas_requeridas, expresion_sql]
     *
     * - No duplica índices ya creados en 2026_12_28_000001 ni 2026_12_28_000002.
     * - Verifica siempre existencia de tabla y columnas antes de ejecutar CREATE INDEX IF NOT EXISTS.
     */
    private array $indices = [
        // =========================================================================
        // 1. Seguridad, Usuarios, Personas, Roles, Permisos, Bitácora, Sedes, PNF
        // =========================================================================
        ['user', 'idx_user_id_perfil', ['id_perfil'], '"id_perfil"'],
        ['user', 'idx_user_status_id', ['status_id'], '"status_id"'],
        ['user', 'idx_user_lower_email', ['email_use'], 'LOWER("email_use")'],

        ['persona', 'idx_persona_status_id', ['status_id'], '"status_id"'],
        ['persona', 'idx_persona_perfil_status', ['id_perfil', 'status_id'], '"id_perfil", "status_id"'],
        ['persona', 'idx_persona_lower_nombres', ['nombres_per'], 'LOWER("nombres_per")'],
        ['persona', 'idx_persona_lower_apellidos', ['apellidos_per'], 'LOWER("apellidos_per")'],
        ['persona', 'idx_persona_lower_correo', ['correo_per'], 'LOWER("correo_per")'],

        ['persona_programa', 'idx_persona_prg_per_status', ['per_id', 'status_id'], '"per_id", "status_id"'],
        ['persona_programa', 'idx_persona_prg_prg_status', ['prg_id', 'status_id'], '"prg_id", "status_id"'],

        ['representante_persona', 'idx_rep_persona_per_status', ['per_id', 'status_id'], '"per_id", "status_id"'],
        ['representante_persona', 'idx_rep_persona_cedula', ['cedula_rpe'], '"cedula_rpe"'],

        ['condicion_atencion_persona', 'idx_cond_atencion_per_status', ['per_id', 'status_id'], '"per_id", "status_id"'],

        ['familiar_comunidad', 'idx_fam_com_familiar_status', ['familiar_per_id', 'status_id'], '"familiar_per_id", "status_id"'],
        ['familiar_comunidad', 'idx_fam_com_titular_status', ['titular_per_id', 'status_id'], '"titular_per_id", "status_id"'],
        ['familiar_comunidad', 'idx_fam_com_estado', ['estado_autorizacion_fco', 'status_id'], '"estado_autorizacion_fco", "status_id"'],
        ['familiar_comunidad', 'idx_fam_com_autorizado_por', ['autorizado_por_use_id'], '"autorizado_por_use_id"'],

        ['psicologo_sede', 'idx_psicologo_sede_sed_status', ['sed_id', 'status_id'], '"sed_id", "status_id"'],

        ['usuario_modulo', 'idx_usuario_mod_mod_status', ['mod_id', 'status_id'], '"mod_id", "status_id"'],
        ['usuario_modulo', 'idx_usuario_mod_use_status', ['use_id', 'status_id'], '"use_id", "status_id"'],
        ['usuario_modulo', 'idx_usuario_mod_asignado', ['asignado_por_use_id'], '"asignado_por_use_id"'],

        ['usuario_rol', 'idx_usuario_rol_rol_status', ['rol_id', 'status_id'], '"rol_id", "status_id"'],

        ['usuario_permiso', 'idx_usuario_permiso_pmi_tipo', ['pmi_id', 'tipo_usp'], '"pmi_id", "tipo_usp"'],
        ['usuario_permiso', 'idx_usuario_permiso_fechas', ['use_id', 'fecha_inicio_usp', 'fecha_fin_usp'], '"use_id", "fecha_inicio_usp", "fecha_fin_usp"'],

        ['rol', 'idx_rol_dep_status', ['dep_id', 'status_id'], '"dep_id", "status_id"'],
        ['rol', 'idx_rol_slug', ['slug_rol'], '"slug_rol"'],

        ['rol_modulo', 'idx_rol_modulo_mod_status', ['mod_id', 'status_id'], '"mod_id", "status_id"'],

        ['permiso', 'idx_permiso_mod_status', ['mod_id', 'status_id'], '"mod_id", "status_id"'],

        ['vista', 'idx_vista_mod_orden', ['mod_id', 'orden_vis'], '"mod_id", "orden_vis"'],

        ['bitacora_sistema', 'idx_bitacora_tabla_registro', ['tabla_afectada_bis', 'registro_id_bis'], '"tabla_afectada_bis", "registro_id_bis"'],
        ['bitacora_sistema', 'idx_bitacora_nivel_created', ['nivel_bis', 'created_at'], '"nivel_bis", "created_at"'],

        ['direccion', 'idx_direccion_per_id', ['per_id'], '"per_id"'],
        ['direccion', 'idx_direccion_par_id', ['par_id'], '"par_id"'],

        ['estado', 'idx_estado_pai_id', ['pai_id'], '"pai_id"'],
        ['municipio', 'idx_municipio_esd_id', ['esd_id'], '"esd_id"'],
        ['parroquia', 'idx_parroquia_mun_id', ['mun_id'], '"mun_id"'],
        ['localidad', 'idx_localidad_par_id', ['par_id'], '"par_id"'],

        ['sede', 'idx_sede_uni_status', ['uni_id', 'status_id'], '"uni_id", "status_id"'],
        ['sede', 'idx_sede_loc_id', ['loc_id'], '"loc_id"'],

        ['universidad', 'idx_universidad_loc_id', ['loc_id'], '"loc_id"'],

        ['configuracion_sistema', 'idx_config_sis_clave', ['clave_csi'], '"clave_csi"'],

        ['conversations', 'idx_conv_mod_sed', ['mod_id', 'sed_id'], '"mod_id", "sed_id"'],
        ['conversations', 'idx_conv_creado_por', ['creado_por_use_id'], '"creado_por_use_id"'],

        ['messages', 'idx_msg_sender_id', ['sender_id'], '"sender_id"'],

        ['archivos', 'idx_archivos_usuario_estado', ['usuario_id', 'estado'], '"usuario_id", "estado"'],

        // =========================================================================
        // 2. Salud y Psicología
        // =========================================================================
        ['historia_clinica', 'idx_hcl_psicologo_status', ['psicologo_use_id', 'status_id'], '"psicologo_use_id", "status_id"'],

        ['historia_enfermedad', 'idx_hie_hcl_id', ['hcl_id'], '"hcl_id"'],
        ['historia_enfermedad', 'idx_hie_efm_id', ['efm_id'], '"efm_id"'],

        ['historia_seccion_personalizada', 'idx_hsp_hcl_orden', ['hcl_id', 'orden_hsp'], '"hcl_id", "orden_hsp"'],
        ['historia_segmento_personalizado', 'idx_hsm_hsp_orden', ['hsp_id', 'orden_hsm'], '"hsp_id", "orden_hsm"'],

        ['consultorio', 'idx_consultorio_sed_status', ['sed_id', 'status_id'], '"sed_id", "status_id"'],

        ['horario_consultorio', 'idx_hrc_csr_dia', ['csr_id', 'dia_hrc'], '"csr_id", "dia_hrc"'],
        ['horario_consultorio', 'idx_hrc_usr_dia', ['usr_id', 'dia_hrc'], '"usr_id", "dia_hrc"'],

        ['consulta_medica', 'idx_cme_paciente_fecha', ['paciente_per_id', 'fecha_cme'], '"paciente_per_id", "fecha_cme"'],
        ['consulta_medica', 'idx_cme_medico_fecha', ['medico_per_id', 'fecha_cme'], '"medico_per_id", "fecha_cme"'],
        ['consulta_medica', 'idx_cme_csr_fecha', ['csr_id', 'fecha_cme'], '"csr_id", "fecha_cme"'],
        ['consulta_medica', 'idx_cme_use_id', ['use_id'], '"use_id"'],
        ['consulta_medica', 'idx_cme_tipo_fecha', ['tipo_atencion_cme', 'fecha_cme'], '"tipo_atencion_cme", "fecha_cme"'],

        ['consulta_enfermedad', 'idx_cen_cme_id', ['cme_id'], '"cme_id"'],
        ['consulta_enfermedad', 'idx_cen_efm_id', ['efm_id'], '"efm_id"'],

        ['receta_medica', 'idx_rme_cme_id', ['cme_id'], '"cme_id"'],
        ['receta_medica', 'idx_rme_paciente_fecha', ['paciente_per_id', 'fecha_emision_rme'], '"paciente_per_id", "fecha_emision_rme"'],
        ['receta_medica', 'idx_rme_medico_fecha', ['medico_per_id', 'fecha_emision_rme'], '"medico_per_id", "fecha_emision_rme"'],
        ['receta_medica', 'idx_rme_vigencia_status', ['fecha_vigencia_rme', 'status_id'], '"fecha_vigencia_rme", "status_id"'],

        ['detalle_receta_medica', 'idx_drm_rme_id', ['rme_id'], '"rme_id"'],
        ['detalle_receta_medica', 'idx_drm_pdt_id', ['pdt_id'], '"pdt_id"'],
        ['detalle_receta_medica', 'idx_drm_unm_id', ['unm_id'], '"unm_id"'],

        ['dispensacion_medicamento', 'idx_dsm_sed_fecha', ['sed_id', 'fecha_dispensacion_dsm'], '"sed_id", "fecha_dispensacion_dsm"'],
        ['dispensacion_medicamento', 'idx_dsm_rme_id', ['rme_id'], '"rme_id"'],
        ['dispensacion_medicamento', 'idx_dsm_drm_id', ['drm_id'], '"drm_id"'],
        ['dispensacion_medicamento', 'idx_dsm_paciente_fecha', ['paciente_per_id', 'fecha_dispensacion_dsm'], '"paciente_per_id", "fecha_dispensacion_dsm"'],
        ['dispensacion_medicamento', 'idx_dsm_pdt_lot', ['pdt_id', 'lot_id'], '"pdt_id", "lot_id"'],
        ['dispensacion_medicamento', 'idx_dsm_use_id', ['use_id'], '"use_id"'],

        ['cita_psicologica', 'idx_cps_laa_estado', ['laa_id', 'estado_cita_cps'], '"laa_id", "estado_cita_cps"'],
        ['cita_psicologica', 'idx_cps_ocp_id', ['ocp_id'], '"ocp_id"'],
        ['cita_psicologica', 'idx_cps_esa_id', ['esa_id'], '"esa_id"'],
        ['cita_psicologica', 'idx_cps_tipo_estado', ['tipo_cita_cps', 'estado_cita_cps'], '"tipo_cita_cps", "estado_cita_cps"'],
        ['cita_psicologica', 'idx_cps_fecha_status', ['fecha_cps', 'status_id'], '"fecha_cps", "status_id"'],

        ['cita_nota_evolucion', 'idx_cno_cps_id', ['cps_id'], '"cps_id"'],
        ['cita_nota_evolucion', 'idx_cno_cne_id', ['cne_id'], '"cne_id"'],

        ['campo_nota_evolucion', 'idx_cne_psicologo_id', ['psicologo_use_id'], '"psicologo_use_id"'],

        ['avance_sesion', 'idx_avs_psicologo_activo', ['psicologo_use_id', 'activo_avs'], '"psicologo_use_id", "activo_avs"'],

        ['grupo_horario_atencion', 'idx_gha_psicologo_laa', ['psicologo_use_id', 'laa_id'], '"psicologo_use_id", "laa_id"'],

        ['horario_profesional', 'idx_hpr_gha_dia', ['gha_id', 'dia_hpr'], '"gha_id", "dia_hpr"'],
        ['horario_profesional', 'idx_hpr_psicologo_dia', ['psicologo_use_id', 'dia_hpr'], '"psicologo_use_id", "dia_hpr"'],

        ['orientacion_cambio_pnf', 'idx_ocp_estudiante_estado', ['estudiante_use_id', 'estado_ocp'], '"estudiante_use_id", "estado_ocp"'],
        ['orientacion_cambio_pnf', 'idx_ocp_psicologo_estado', ['psicologo_use_id', 'estado_ocp'], '"psicologo_use_id", "estado_ocp"'],
        ['orientacion_cambio_pnf', 'idx_ocp_laa_estado', ['laa_id', 'estado_ocp'], '"laa_id", "estado_ocp"'],
        ['orientacion_cambio_pnf', 'idx_ocp_prg_origen', ['prg_origen_id'], '"prg_origen_id"'],
        ['orientacion_cambio_pnf', 'idx_ocp_prg_destino', ['prg_destino_id'], '"prg_destino_id"'],

        ['informe_psicologico', 'idx_ips_paciente_estado', ['paciente_use_id', 'estado_ips'], '"paciente_use_id", "estado_ips"'],
        ['informe_psicologico', 'idx_ips_psicologo_estado', ['psicologo_use_id', 'estado_ips'], '"psicologo_use_id", "estado_ips"'],
        ['informe_psicologico', 'idx_ips_cps_id', ['cps_id'], '"cps_id"'],
        ['informe_psicologico', 'idx_ips_ocp_id', ['ocp_id'], '"ocp_id"'],
        ['informe_psicologico', 'idx_ips_laa_id', ['laa_id'], '"laa_id"'],

        ['plantilla_historia_clinica', 'idx_phc_psicologo_id', ['psicologo_use_id'], '"psicologo_use_id"'],

        ['publicaciones', 'idx_pub_psicologo_estatus', ['psicologo_id', 'estatus'], '"psicologo_id", "estatus"'],
        ['publicaciones', 'idx_pub_home_estatus', ['publicar_homepage', 'estatus', 'created_at'], '"publicar_homepage", "estatus", "created_at"'],
        ['publicaciones', 'idx_pub_alcance_prg', ['alcance', 'prg_id'], '"alcance", "prg_id"'],
        ['publicaciones', 'idx_pub_acb_id', ['acb_id'], '"acb_id"'],

        ['publicacion_reacciones', 'idx_pub_reac_paciente', ['paciente_id'], '"paciente_id"'],

        ['estado_animo_diario', 'idx_ead_fecha_ead', ['fecha_ead'], '"fecha_ead"'],

        ['enfermedad', 'idx_efm_lower_nombre', ['nombre_efm'], 'LOWER("nombre_efm")'],
        ['enfermedad', 'idx_efm_codigo', ['codigo_efm'], '"codigo_efm"'],

        // =========================================================================
        // 3. Comedor, Inventario y Compras
        // =========================================================================
        ['compra', 'idx_compra_sed_fecha', ['sed_id', 'fecha_compra_cmp'], '"sed_id", "fecha_compra_cmp"'],
        ['compra', 'idx_compra_sed_estado', ['sed_id', 'estado_compra_cmp'], '"sed_id", "estado_compra_cmp"'],
        ['compra', 'idx_compra_prv_fecha', ['prv_id', 'fecha_compra_cmp'], '"prv_id", "fecha_compra_cmp"'],
        ['compra', 'idx_compra_mod_status', ['mod_id', 'status_id'], '"mod_id", "status_id"'],
        ['compra', 'idx_compra_use_id', ['use_id'], '"use_id"'],

        ['detalle_compra', 'idx_dcm_cmp_id', ['cmp_id'], '"cmp_id"'],
        ['detalle_compra', 'idx_dcm_pdt_id', ['pdt_id'], '"pdt_id"'],
        ['detalle_compra', 'idx_dcm_lot_id', ['lot_id'], '"lot_id"'],
        ['detalle_compra', 'idx_dcm_unm_id', ['unm_id'], '"unm_id"'],

        ['categoria_producto', 'idx_cap_tpr_status', ['tpr_id', 'status_id'], '"tpr_id", "status_id"'],
        ['tipo_producto', 'idx_tpr_mod_status', ['mod_id', 'status_id'], '"mod_id", "status_id"'],

        ['producto', 'idx_producto_unm_id', ['unm_id'], '"unm_id"'],
        ['producto', 'idx_producto_enp_id', ['enp_id'], '"enp_id"'],
        ['producto', 'idx_producto_lower_nombre', ['nombre_pdt'], 'LOWER("nombre_pdt")'],

        ['precio_producto', 'idx_ppr_pdt_created', ['pdt_id', 'created_at'], '"pdt_id", "created_at"'],

        ['proveedor', 'idx_prv_lower_empresa', ['empresa_prv'], 'LOWER("empresa_prv")'],
        ['proveedor', 'idx_prv_rif', ['rif_prv'], '"rif_prv"'],

        ['inventario_total', 'idx_int_sed_status', ['sed_id', 'status_id'], '"sed_id", "status_id"'],
        ['inventario_sede_lote', 'idx_isl_lot_status', ['lot_id', 'status_id'], '"lot_id", "status_id"'],

        ['lote', 'idx_lote_prv_id', ['prv_id'], '"prv_id"'],
        ['lote', 'idx_lote_fecha_entrada', ['fecha_entrada_lot'], '"fecha_entrada_lot"'],
        ['lote', 'idx_lote_venc_status', ['fecha_vencimiento_lot', 'status_id'], '"fecha_vencimiento_lot", "status_id"'],

        ['movimiento_inventario', 'idx_moi_pdt_sed_fecha', ['pdt_id', 'sed_id', 'fecha_movimiento_moi'], '"pdt_id", "sed_id", "fecha_movimiento_moi"'],
        ['movimiento_inventario', 'idx_moi_lot_id', ['lot_id'], '"lot_id"'],
        ['movimiento_inventario', 'idx_moi_mod_tipo', ['mod_id', 'tipo_movimiento_moi'], '"mod_id", "tipo_movimiento_moi"'],
        ['movimiento_inventario', 'idx_moi_referencia', ['referencia_type_moi', 'referencia_id_moi'], '"referencia_type_moi", "referencia_id_moi"'],
        ['movimiento_inventario', 'idx_moi_use_id', ['use_id'], '"use_id"'],

        ['receta', 'idx_rct_lower_nombre', ['nombre_rct'], 'LOWER("nombre_rct")'],

        ['receta_ingrediente', 'idx_rci_rct_status', ['rct_id', 'status_id'], '"rct_id", "status_id"'],
        ['receta_ingrediente', 'idx_rci_unm_id', ['unm_id'], '"unm_id"'],

        ['registro_comedor', 'idx_rgc_per_fecha', ['per_id', 'fecha_comedor_rgc'], '"per_id", "fecha_comedor_rgc"'],
        ['registro_comedor', 'idx_rgc_pep_id', ['pep_id'], '"pep_id"'],
        ['registro_comedor', 'idx_rgc_sed_tipo_fecha', ['sed_id', 'tipo_comida_rgc', 'fecha_comedor_rgc'], '"sed_id", "tipo_comida_rgc", "fecha_comedor_rgc"'],

        ['detalle_registro_comedor', 'idx_drc_sed_fecha', ['sed_id', 'fecha_drc'], '"sed_id", "fecha_drc"'],
        ['detalle_registro_comedor', 'idx_drc_rct_fecha', ['rct_id', 'fecha_drc'], '"rct_id", "fecha_drc"'],
        ['detalle_registro_comedor', 'idx_drc_sed_tipo_fecha', ['sed_id', 'tipo_comida_drc', 'fecha_drc'], '"sed_id", "tipo_comida_drc", "fecha_drc"'],

        ['consumo_diario', 'idx_cnd_sed_fecha', ['sed_id', 'fecha_consumo_cnd'], '"sed_id", "fecha_consumo_cnd"'],
        ['consumo_diario', 'idx_cnd_rct_fecha', ['rct_id', 'fecha_consumo_cnd'], '"rct_id", "fecha_consumo_cnd"'],

        ['consumo_diario_detalle', 'idx_cdd_cnd_id', ['cnd_id'], '"cnd_id"'],
        ['consumo_diario_detalle', 'idx_cdd_pdt_id', ['pdt_id'], '"pdt_id"'],
        ['consumo_diario_detalle', 'idx_cdd_unm_id', ['unm_id'], '"unm_id"'],

        ['sobrante_comedor', 'idx_sbc_sed_fecha', ['sed_id', 'fecha_sbc'], '"sed_id", "fecha_sbc"'],

        ['envase_tipo_producto', 'idx_etp_tpr_id', ['tpr_id'], '"tpr_id"'],

        // =========================================================================
        // 4. Deportes y Actividades de Bienestar
        // =========================================================================
        ['actividad_bienestar', 'idx_acb_tab_status', ['tab_id', 'status_id'], '"tab_id", "status_id"'],
        ['actividad_bienestar', 'idx_acb_laa_status', ['laa_id', 'status_id'], '"laa_id", "status_id"'],
        ['actividad_bienestar', 'idx_acb_use_id', ['use_id'], '"use_id"'],
        ['actividad_bienestar', 'idx_acb_prg_id', ['prg_id'], '"prg_id"'],
        ['actividad_bienestar', 'idx_acb_home_fechas', ['publicar_homepage_acb', 'fecha_inicio_acb', 'fecha_fin_acb'], '"publicar_homepage_acb", "fecha_inicio_acb", "fecha_fin_acb"'],

        ['bloque_actividad_bienestar', 'idx_bab_acb_estado', ['acb_id', 'estado_bab'], '"acb_id", "estado_bab"'],
        ['bloque_actividad_bienestar', 'idx_bab_fecha_estado', ['fecha_especifica_bab', 'estado_bab'], '"fecha_especifica_bab", "estado_bab"'],
        ['bloque_actividad_bienestar', 'idx_bab_use_id', ['use_id'], '"use_id"'],

        ['bloque_actividad_deporte', 'idx_bad_bab_id', ['bab_id'], '"bab_id"'],
        ['bloque_actividad_deporte', 'idx_bad_acd_id', ['acd_id'], '"acd_id"'],

        ['inscripcion_actividad_bienestar', 'idx_iab_per_estado', ['per_id', 'estado_iab'], '"per_id", "estado_iab"'],
        ['inscripcion_actividad_bienestar', 'idx_iab_bab_estado', ['bab_id', 'estado_iab'], '"bab_id", "estado_iab"'],
        ['inscripcion_actividad_bienestar', 'idx_iab_use_id', ['use_id'], '"use_id"'],

        ['preinscripcion_externa_actividad', 'idx_pea_bab_estado', ['bab_id', 'estado_pea'], '"bab_id", "estado_pea"'],
        ['preinscripcion_externa_actividad', 'idx_pea_acb_estado', ['acb_id', 'estado_pea'], '"acb_id", "estado_pea"'],
        ['preinscripcion_externa_actividad', 'idx_pea_per_generado', ['per_id_generado'], '"per_id_generado"'],
        ['preinscripcion_externa_actividad', 'idx_pea_lower_correo', ['correo_pea'], 'LOWER("correo_pea")'],

        ['persona_universidad_externa', 'idx_pue_per_id', ['per_id'], '"per_id"'],
        ['persona_universidad_externa', 'idx_pue_uni_id', ['uni_id'], '"uni_id"'],

        ['sesion_actividad_bienestar', 'idx_sab_fecha_cerrada', ['fecha_sab', 'cerrada_sab'], '"fecha_sab", "cerrada_sab"'],
        ['sesion_actividad_bienestar', 'idx_sab_cerrada_por', ['cerrada_por_use_id'], '"cerrada_por_use_id"'],

        ['asistencia_actividad_bienestar', 'idx_aab_per_estado', ['per_id', 'estado_aab'], '"per_id", "estado_aab"'],
        ['asistencia_actividad_bienestar', 'idx_aab_iab_id', ['iab_id'], '"iab_id"'],
        ['asistencia_actividad_bienestar', 'idx_aab_ied_id', ['ied_id'], '"ied_id"'],
        ['asistencia_actividad_bienestar', 'idx_aab_prg_id', ['prg_id'], '"prg_id"'],

        ['espacio_deportivo', 'idx_epd_sed_status', ['sed_id', 'status_id'], '"sed_id", "status_id"'],

        ['calendario_deportivo', 'idx_cld_sed_status', ['sed_id', 'status_id'], '"sed_id", "status_id"'],
        ['calendario_deportivo', 'idx_cld_use_id', ['use_id'], '"use_id"'],
        ['calendario_deportivo', 'idx_cld_prg_id', ['prg_id'], '"prg_id"'],

        ['horario_deportivo', 'idx_hde_cld_estado', ['cld_id', 'estado_hde'], '"cld_id", "estado_hde"'],
        ['horario_deportivo', 'idx_hde_acd_id', ['acd_id'], '"acd_id"'],
        ['horario_deportivo', 'idx_hde_use_id', ['use_id'], '"use_id"'],
        ['horario_deportivo', 'idx_hde_fecha_estado', ['fecha_especifica_hde', 'estado_hde'], '"fecha_especifica_hde", "estado_hde"'],

        ['inscripcion_deportiva', 'idx_ide_per_estado', ['per_id', 'estado_ide'], '"per_id", "estado_ide"'],
        ['inscripcion_deportiva', 'idx_ide_use_id', ['use_id'], '"use_id"'],

        ['sesion_asistencia_deportiva', 'idx_sad_fecha_cerrada', ['fecha_sad', 'cerrada_sad'], '"fecha_sad", "cerrada_sad"'],
        ['sesion_asistencia_deportiva', 'idx_sad_cerrada_por', ['cerrada_por_use_id'], '"cerrada_por_use_id"'],

        ['asistencia_deportiva', 'idx_asd_per_estado', ['per_id', 'estado_asd'], '"per_id", "estado_asd"'],
        ['asistencia_deportiva', 'idx_asd_ide_id', ['ide_id'], '"ide_id"'],
        ['asistencia_deportiva', 'idx_asd_ied_id', ['ied_id'], '"ied_id"'],

        ['torneo_deportivo', 'idx_tde_hde_estado', ['hde_id', 'estado_tde'], '"hde_id", "estado_tde"'],
        ['torneo_deportivo', 'idx_tde_bab_estado', ['bab_id', 'estado_tde'], '"bab_id", "estado_tde"'],
        ['torneo_deportivo', 'idx_tde_use_id', ['use_id'], '"use_id"'],

        ['equipo_torneo_deportivo', 'idx_etd_tde_estado', ['tde_id', 'estado_etd'], '"tde_id", "estado_etd"'],
        ['equipo_torneo_deportivo', 'idx_etd_prg_id', ['prg_id'], '"prg_id"'],
        ['equipo_torneo_deportivo', 'idx_etd_uni_id', ['uni_id'], '"uni_id"'],

        ['integrante_equipo_deporte', 'idx_ied_per_id', ['per_id'], '"per_id"'],

        ['prestamo_deportivo', 'idx_prd_sed_estado', ['sed_id', 'estado_prd'], '"sed_id", "estado_prd"'],
        ['prestamo_deportivo', 'idx_prd_pdt_estado', ['pdt_id', 'estado_prd'], '"pdt_id", "estado_prd"'],
        ['prestamo_deportivo', 'idx_prd_lot_id', ['lot_id'], '"lot_id"'],
        ['prestamo_deportivo', 'idx_prd_epd_id', ['epd_id'], '"epd_id"'],
        ['prestamo_deportivo', 'idx_prd_fecha_prestamo', ['fecha_prestamo_prd'], '"fecha_prestamo_prd"'],
        ['prestamo_deportivo', 'idx_prd_registrado_por', ['registrado_por_use_id'], '"registrado_por_use_id"'],
        ['prestamo_deportivo', 'idx_prd_recibido_por', ['recibido_por_use_id'], '"recibido_por_use_id"'],

        ['detalle_prestamo_deportivo', 'idx_dpd_prd_id', ['prd_id'], '"prd_id"'],
        ['detalle_prestamo_deportivo', 'idx_dpd_lot_id', ['lot_id'], '"lot_id"'],

        ['sancion_deportiva', 'idx_snd_prd_id', ['prd_id'], '"prd_id"'],
        ['sancion_deportiva', 'idx_snd_lot_id', ['lot_id'], '"lot_id"'],
        ['sancion_deportiva', 'idx_snd_fecha_estado', ['fecha_sancion_snd', 'estado_snd'], '"fecha_sancion_snd", "estado_snd"'],
        ['sancion_deportiva', 'idx_snd_aplicada_por', ['aplicada_por_use_id'], '"aplicada_por_use_id"'],
        ['sancion_deportiva', 'idx_snd_levantada_por', ['levantada_por_use_id'], '"levantada_por_use_id"'],

        ['entrega_material', 'idx_ema_per_id', ['per_id'], '"per_id"'],
        ['entrega_material', 'idx_ema_use_id', ['use_id'], '"use_id"'],

        ['detalle_entrega_material', 'idx_dem_ema_id', ['ema_id'], '"ema_id"'],
        ['detalle_entrega_material', 'idx_dem_pdt_id', ['pdt_id'], '"pdt_id"'],

        // =========================================================================
        // 5. Becas y Beneficios Estudiantiles
        // =========================================================================
        ['beneficio_estudiantil', 'idx_bes_tbe_status', ['tbe_id', 'status_id'], '"tbe_id", "status_id"'],
        ['beneficio_estudiantil', 'idx_bes_slug', ['slug_bes'], '"slug_bes"'],

        ['lapso_academico', 'idx_laa_actual_permite', ['es_actual_laa', 'permite_solicitudes_laa'], '"es_actual_laa", "permite_solicitudes_laa"'],
        ['lapso_academico', 'idx_laa_fechas', ['fecha_inicio_laa', 'fecha_fin_laa'], '"fecha_inicio_laa", "fecha_fin_laa"'],

        ['jornada_beneficio', 'idx_jnb_bes_laa', ['bes_id', 'laa_id'], '"bes_id", "laa_id"'],
        ['jornada_beneficio', 'idx_jnb_laa_status', ['laa_id', 'status_id'], '"laa_id", "status_id"'],
        ['jornada_beneficio', 'idx_jnb_fechas', ['fecha_inicio_solicitud_jnb', 'fecha_fin_solicitud_jnb'], '"fecha_inicio_solicitud_jnb", "fecha_fin_solicitud_jnb"'],

        ['condicion_estudiante', 'idx_cde_per_laa', ['per_id', 'laa_id'], '"per_id", "laa_id"'],
        ['condicion_estudiante', 'idx_cde_laa_id', ['laa_id'], '"laa_id"'],

        ['solicitud_beneficio', 'idx_sob_per_estado', ['per_id', 'estado_solicitud_sob'], '"per_id", "estado_solicitud_sob"'],
        ['solicitud_beneficio', 'idx_sob_bes_laa', ['bes_id', 'laa_id'], '"bes_id", "laa_id"'],
        ['solicitud_beneficio', 'idx_sob_laa_estado', ['laa_id', 'estado_solicitud_sob'], '"laa_id", "estado_solicitud_sob"'],
        ['solicitud_beneficio', 'idx_sob_verificado_por', ['verificado_por_use_id'], '"verificado_por_use_id"'],
        ['solicitud_beneficio', 'idx_sob_fecha_verif', ['fecha_verificacion_sob'], '"fecha_verificacion_sob"'],

        ['documento_solicitud_beneficio', 'idx_dsb_sob_status', ['sob_id', 'status_id'], '"sob_id", "status_id"'],

        ['beneficio_asignado', 'idx_bfa_sob_estado', ['sob_id', 'estado_bfa'], '"sob_id", "estado_bfa"'],
        ['beneficio_asignado', 'idx_bfa_estado_fechas', ['estado_bfa', 'fecha_inicio_bfa', 'fecha_fin_bfa'], '"estado_bfa", "fecha_inicio_bfa", "fecha_fin_bfa"'],

        ['criterio_jornada_beneficio', 'idx_cjb_pgb_id', ['pgb_id'], '"pgb_id"'],
        ['criterio_beneficio', 'idx_crb_pgb_id', ['pgb_id'], '"pgb_id"'],
        ['opcion_pregunta_beneficio', 'idx_opb_pgb_orden', ['pgb_id', 'orden_opb'], '"pgb_id", "orden_opb"'],
        ['respuesta_solicitud_beneficio', 'idx_rsb_pgb_id', ['pgb_id'], '"pgb_id"'],

        // =========================================================================
        // 6. Transporte
        // =========================================================================
        ['modelo_vehiculo', 'idx_mov_mav_status', ['mav_id', 'status_id'], '"mav_id", "status_id"'],

        ['vehiculo_transporte', 'idx_vtr_sed_estado', ['sed_id', 'estado_operativo_vtr'], '"sed_id", "estado_operativo_vtr"'],
        ['vehiculo_transporte', 'idx_vtr_mov_id', ['mov_id'], '"mov_id"'],
        ['vehiculo_transporte', 'idx_vtr_tcb_id', ['tcb_id'], '"tcb_id"'],
        ['vehiculo_transporte', 'idx_vtr_lower_placa', ['placa_vtr'], 'LOWER("placa_vtr")'],

        ['ruta_transporte', 'idx_rtr_sed_status', ['sed_id', 'status_id'], '"sed_id", "status_id"'],

        ['ruta_parada_transporte', 'idx_rpt_rtr_orden', ['rtr_id', 'orden_rpt'], '"rtr_id", "orden_rpt"'],
        ['ruta_parada_transporte', 'idx_rpt_ptr_id', ['ptr_id'], '"ptr_id"'],

        ['horario_ruta_transporte', 'idx_hrt_rtr_tipo', ['rtr_id', 'tipo_viaje_hrt'], '"rtr_id", "tipo_viaje_hrt"'],

        ['trazado_ruta_transporte', 'idx_trt_vjt_id', ['vjt_id'], '"vjt_id"'],

        ['viaje_transporte', 'idx_vjt_vtr_estado', ['vtr_id', 'estado_viaje_vjt'], '"vtr_id", "estado_viaje_vjt"'],
        ['viaje_transporte', 'idx_vjt_rtr_fecha', ['rtr_id', 'fecha_inicio_vjt'], '"rtr_id", "fecha_inicio_vjt"'],
        ['viaje_transporte', 'idx_vjt_conductor_fecha', ['conductor_use_id', 'fecha_inicio_vjt'], '"conductor_use_id", "fecha_inicio_vjt"'],
        ['viaje_transporte', 'idx_vjt_firebase_id', ['firebase_id_vjt'], '"firebase_id_vjt"'],
        ['viaje_transporte', 'idx_vjt_estado_desvio', ['estado_viaje_vjt', 'en_desvio_vjt'], '"estado_viaje_vjt", "en_desvio_vjt"'],

        ['pasajero_viaje_transporte', 'idx_pvt_per_id', ['per_id'], '"per_id"'],
        ['pasajero_viaje_transporte', 'idx_pvt_ptr_id', ['ptr_id'], '"ptr_id"'],
        ['pasajero_viaje_transporte', 'idx_pvt_escaneado_at', ['escaneado_at_pvt'], '"escaneado_at_pvt"'],

        ['carga_combustible', 'idx_ccb_vtr_fecha', ['vtr_id', 'fecha_ccb'], '"vtr_id", "fecha_ccb"'],
        ['carga_combustible', 'idx_ccb_tcb_id', ['tcb_id'], '"tcb_id"'],

        ['mantenimiento_vehiculo', 'idx_mnv_vtr_fecha', ['vtr_id', 'fecha_mnv'], '"vtr_id", "fecha_mnv"'],
        ['mantenimiento_vehiculo', 'idx_mnv_vtr_estado', ['vtr_id', 'estado_mnv'], '"vtr_id", "estado_mnv"'],
        ['mantenimiento_vehiculo', 'idx_mnv_proxima_fecha', ['proxima_fecha_mnv', 'estado_mnv'], '"proxima_fecha_mnv", "estado_mnv"'],
        ['mantenimiento_vehiculo', 'idx_mnv_use_id', ['use_id'], '"use_id"'],

        ['log_gps_transporte', 'idx_lgt_vjt_registrado', ['vjt_id', 'registrado_en_lgt'], '"vjt_id", "registrado_en_lgt"'],
        ['log_gps_transporte', 'idx_lgt_local_id', ['local_id_lgt'], '"local_id_lgt"'],
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // 1 sola consulta para conocer todas las tablas y columnas existentes en el esquema actual
        $esquema = [];
        $filasColumnas = DB::select(
            'SELECT table_name, column_name FROM information_schema.columns WHERE table_schema = current_schema()'
        );
        foreach ($filasColumnas as $fila) {
            $esquema[$fila->table_name][$fila->column_name] = true;
        }

        // 1 sola consulta para omitir índices que ya existan
        $indicesExistentes = [];
        foreach (DB::select('SELECT indexname FROM pg_indexes WHERE schemaname = current_schema()') as $idx) {
            $indicesExistentes[$idx->indexname] = true;
        }

        $sentencias = [];
        foreach ($this->indices as [$tabla, $nombre, $columnas, $expresionSql]) {
            if (isset($indicesExistentes[$nombre]) || ! isset($esquema[$tabla])) {
                continue;
            }

            $todasExisten = true;
            foreach ($columnas as $col) {
                if (! isset($esquema[$tabla][$col])) {
                    $todasExisten = false;
                    break;
                }
            }

            if (! $todasExisten) {
                continue;
            }

            $sentencias[] = "CREATE INDEX IF NOT EXISTS \"{$nombre}\" ON \"{$tabla}\" ({$expresionSql})";
        }

        foreach (array_chunk($sentencias, 25) as $lote) {
            DB::unprepared(implode(";\n", $lote) . ';');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $sentencias = array_map(
            fn ($entrada) => "DROP INDEX IF EXISTS \"{$entrada[1]}\"",
            $this->indices
        );

        foreach (array_chunk($sentencias, 40) as $lote) {
            DB::unprepared(implode(";\n", $lote) . ';');
        }
    }
};
