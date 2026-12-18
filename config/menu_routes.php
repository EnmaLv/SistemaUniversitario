<?php

/**
 * Mapeo de cada permiso (key del menú) a sus rutas del sistema.
 *
 * Los patrones se comparan contra:
 *   - El nombre de la ruta (Route::currentRouteName())
 *   - El path del request (sin / inicial)
 *
 * Usa wildcards de Laravel: admin.psicologia.maestros.horarios.*
 */
return [

    /* ═══════════════════ GENERAL ═══════════════════ */
    'home'           => ['home', 'admin.modulos.*'],
    'chat'           => ['chat.*'],
    'notificaciones' => ['notifications.*'],
    'perfil'         => ['profile.*'],

    /* ═══════════════════ ADMINISTRACIÓN ═══════════════════ */
    'sedes'                  => ['admin.maestros.sedes.*', 'admin.maestros.lapsos.*', 'admin.maestros.tipos_actividad.*'],
    'categorias'             => ['admin.maestros.categorias.*'],
    'productos'              => ['admin.maestros.productos.*', 'productos.actualizar.tasa'],
    'proveedores'            => ['admin.maestros.proveedores.*'],
    'pnf'                    => ['admin.maestros.pnf.*'],
    'persona'                => ['admin.configuracion.persona.*'],
    'ubicaciones_estados'     => ['admin.estado.index', 'estado.verificar'],
    'ubicaciones_municipios'  => ['admin.municipio.index', 'municipio.verificar'],
    'ubicaciones_localidades' => ['admin.localidad.index', 'localidad.verificar'],
    'reportes'               => ['admin.consultas.reportes.*'],
    'envases_primarios'      => ['admin.salud.maestros.envases_primarios.*'],
    'compras'                => ['admin.movimientos.compras.*', 'admin.formatos_documentos.*'],
    'lotes'                  => ['admin.movimientos.lotes.*', 'admin.movimientos.lotes.mermar'],
    'movimientos'            => ['admin.movimientos.historial_movimientos.*'],
    'registro_diario'        => ['admin.movimientos.registro_diario.*', 'admin.formatos_documentos.*'],
    'registro_comida'        => ['admin.movimientos.registro_comida.*'],
    'inventario_sedes_lotes' => ['admin.movimientos.sedes_lotes', 'admin.movimientos.sedes_lotes.show'],
    'empleados'              => ['admin.configuracion.empleados.*', 'admin.configuracion.transferencia_poder.*', 'admin.configuracion.formato_impresion.*'],
    'transferencia_poder'    => ['admin.configuracion.transferencia_poder.*'],
    'roles'                  => ['admin.configuracion.roles.*'],
    'permisos'               => ['admin.configuracion.permisos.*'],
    'archivos'               => ['admin.configuracion.archivos.*'],
    'bitacora'               => ['admin.configuracion.bitacora.*', 'admin.configuracion.formato_impresion.*', 'admin.formatos_documentos.*'],
    'seguridad_bloqueos'     => ['admin.configuracion.seguridad.bloqueos.*'],

        /* ═══════════════════ COMEDOR ═══════════════════ */
    'comedor'                 => ['home', 'admin.comedor.estadisticas'],
    'comedor_recetas'         => ['admin.maestros.recetas.*', 'admin.formatos_documentos.*'],
    'comedor_ingredientes'    => ['admin.maestros.receta_ingredientes.*'],
    'comedor_registro_comida' => ['admin.movimientos.registro_comida.*'],
    'comedor_registro_diario' => ['admin.movimientos.registro_diario.*', 'admin.formatos_documentos.*'],
    'comedor_categorias'      => ['admin.maestros.categorias.*'],
    'comedor_productos'       => ['admin.maestros.productos.*'],
    'comedor_lotes'           => ['admin.movimientos.lotes.*'],
    'comedor_stock'           => ['admin.movimientos.sedes_lotes', 'admin.movimientos.sedes_lotes.show'],
    'comedor_movimientos'     => ['admin.movimientos.historial_movimientos.*'],
    
    /* ═══════════════════ SALUD ═══════════════════ */
    'categorias_medicamentos' => ['admin.salud.maestros.categorias.*'],
    'medicamentos'            => ['admin.salud.maestros.medicamentos.*'],
    'enfermedades'            => ['admin.enfermedades.*'],
    'enfermedades_salud'      => ['admin.enfermedades.*'],
    'consultorios'            => ['admin.salud.maestros.consultorios.*'],
    'horarios'                => ['admin.salud.movimientos.horarios.*', 'admin.formatos_documentos.*'],
    'consultas'               => ['admin.salud.movimientos.consultas.*', 'admin.formatos_documentos.*'],
    'persona_salud'           => ['admin.configuracion.persona.*'],

    /* ═══════════════════ PSICOLOGÍA ═══════════════════ */
    'agenda' => [
        'admin.psicologia.maestros.agenda.*',
        'admin.psicologia.maestros.citas.*',
        'admin.psicologia.maestros.formatos_documentos.*',
    ],
    'agenda_historial'    => ['admin.psicologia.maestros.agenda.index'],
    'agenda_estadisticas' => ['admin.psicologia.maestros.agenda.estadisticas'],
    'agenda_prioridades'  => [
        'admin.psicologia.maestros.prioridades.*',
        'admin.psicologia.maestros.agenda.prioridades.*',
    ],
    'citas'           => ['admin.psicologia.maestros.citas.*'],
    'citas_historial' => ['admin.psicologia.maestros.citas.history.json'],
    'citas_crear'     => ['admin.psicologia.maestros.citas.create', 'admin.psicologia.maestros.citas.store'],

    'horarios_psi'   => ['admin.psicologia.maestros.horarios.*'],
    'horarios_crear' => ['admin.psicologia.maestros.horarios.create', 'admin.psicologia.maestros.horarios.store'],
    'grupo_horarios' => ['admin.psicologia.maestros.grupos_horarios.*'],

    'historias'           => ['admin.psicologia.maestros.historias.*', 'admin.psicologia.maestros.formatos_documentos.*'],
    'plantillas_globales' => ['admin.psicologia.maestros.plantillas_globales.*'],
    'plantillas'          => ['admin.psicologia.maestros.plantillas.*'],
    'campos_evolucion'    => ['admin.psicologia.maestros.campos_evolucion.*'],
    'avances_sesion'      => ['admin.psicologia.maestros.avances_sesion.*'],
    'estado_animos'       => ['admin.psicologia.maestros.estado_animos.*'],

    'publicaciones'       => ['admin.psicologia.maestros.publicaciones.*'],
    'publicaciones_crear' => ['admin.psicologia.maestros.publicaciones.create', 'admin.psicologia.maestros.publicaciones.store'],
    'mural'               => ['admin.psicologia.maestros.publicaciones.mural', 'admin.psicologia.maestros.publicaciones.preregistrar_taller'],
    'estado_animo_diario' => ['admin.psicologia.maestros.estado_animo_diario.*'],
    'cambio_pnf'          => ['admin.psicologia.maestros.cambio_pnf.*'],
    'informes_psicologia' => ['admin.psicologia.maestros.informes.*', 'admin.psicologia.maestros.formatos_documentos.*'],
    'talleres_psicologia' => ['admin.psicologia.maestros.talleres.*'],
    'familiares_comunidad'=> ['admin.psicologia.maestros.familiares.*'],
    'psicologo_sede'      => ['admin.psicologia.maestros.sedes_excepcion.*'],
    'admin_users'         => ['admin.configuracion.empleados.*'],
    'persona_psicologia'  => ['admin.configuracion.persona.*'],

    /* ═══════════════════ BECAS ═══════════════════ */
    'beneficios'        => ['admin.becas.beneficios.*', 'admin.formatos_documentos.*'],
    'preguntas'         => ['admin.becas.preguntas.*', 'admin.formatos_documentos.*'],
    'criterios'         => ['admin.becas.criterios.*', 'admin.formatos_documentos.*'],
    'becas'             => ['admin.becas.*', 'admin.formatos_documentos.*'],
    'jornada'           => ['admin.becas.jornada.*', 'admin.formatos_documentos.*'],
    'solicitud'         => ['admin.becas.solicitudes.*', 'admin.formatos_documentos.*'],
    'solicitudes_becas' => ['admin.becas.solicitudes.*', 'admin.formatos_documentos.*'],
    'solicitar'         => ['admin.becas.solicitar'],

    /* ═══════════════════ TRANSPORTE ═══════════════════ */
    'bus_marcas'             => ['admin.transporte.maestros.bus_marcas.*', 'admin.formatos_documentos.*'],
    'bus_modelos'            => ['admin.transporte.maestros.bus_modelos.*', 'admin.formatos_documentos.*'],
    'bus_tipo_combustibles'  => ['admin.transporte.maestros.bus_tipo_combustibles.*', 'admin.formatos_documentos.*'],
    'bus_vehiculos'          => ['admin.transporte.maestros.bus_vehiculos.*', 'admin.formatos_documentos.*'],
    'bus_rutas'              => ['admin.transporte.maestros.bus_rutas.*', 'admin.formatos_documentos.*'],
    'bus_paradas'            => ['admin.transporte.maestros.bus_paradas.*', 'admin.formatos_documentos.*'],
    'bus_viajes'             => ['admin.transporte.maestros.bus_viajes.*', 'admin.transporte.viajes.estadisticas', 'admin.formatos_documentos.*'],
    'bus_mantenimientos'     => ['admin.transporte.maestros.bus_mantenimientos.*', 'admin.formatos_documentos.*'],
    'bus_carga_combustibles' => ['admin.transporte.maestros.bus_carga_combustibles.*', 'admin.formatos_documentos.*'],

    'deportes_espacios'      => ['admin.deportes.espacios.*'],
    'deportes_actividades'   => ['admin.deportes.actividades.*'],
    'deportes_calendarios'   => ['admin.deportes.calendarios.*'],
    'deportes_horarios'      => ['admin.deportes.maestros.horarios.*'],
    'deportes_torneos'       => ['admin.deportes.torneos.*', 'admin.formatos_documentos.*'],
    'deportes_inscripciones' => ['admin.deportes.inscripciones.*'],
    'deportes_asistencia'    => ['admin.deportes.asistencia.*', 'admin.formatos_documentos.*'],
    'deportes_prestamos'     => ['admin.deportes.prestamos.*', 'admin.deportes.entregas.*'],
    'deportes_sanciones'     => ['admin.deportes.sanciones.*'],
    'deportes_solvencia'     => ['admin.deportes.solvencia.*', 'admin.formatos_documentos.*'],
    'implementos_materiales' => ['admin.deportes.implementos.*', 'admin.maestros.material_oficina.*'],
];
