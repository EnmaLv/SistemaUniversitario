<?php

/**
 * Fuente única de verdad de los permisos del sistema.
 *
 * Estructura:
 *   [grupo => [
 *       'label'       => Título visible en la vista de roles,
 *       'icon'        => Clase FontAwesome,
 *       'description' => Texto breve opcional,
 *       'items'       => [key => Label visible],
 *   ]]
 *
 * Los `key` deben coincidir EXACTAMENTE con los usados en @canMenu('key')
 * en los archivos de layouts/sidebar/*.blade.php.
 */
return [

    'general' => [
        'label'       => 'General',
        'icon'        => 'fas fa-home',
        'description' => 'Accesos base comunes a todos los usuarios.',
        'items' => [
            'home'           => 'Inicio',
            'chat'           => 'Mensajes',
            'notificaciones' => 'Notificaciones',
            'perfil'         => 'Mi perfil',
        ],
    ],

    'administracion' => [
        'label'       => 'Administración',
        'icon'        => 'fas fa-cog',
        'description' => 'Catálogos maestros, operaciones y configuración del sistema.',
        'items' => [
            // Catálogos
            'sedes'             => 'Sedes',
            'categorias'        => 'Categorías',
            'productos'         => 'Productos',
            'proveedores'       => 'Proveedores',
            'pnf'               => 'PNF',
            'persona'           => 'Personas',
            'ubicaciones_estados'     => 'Estados',
            'ubicaciones_municipios'  => 'Municipios',
            'ubicaciones_localidades' => 'Localidades',
            'envases_primarios' => 'Envases primarios',

            // Operaciones
            'compras'                 => 'Compras',
            'lotes'                   => 'Lotes',
            'movimientos'             => 'Movimientos de inventario',
            'registro_diario'         => 'Registro diario',
            'registro_comida'         => 'Registro de comida',
            'inventario_sedes_lotes'  => 'Inventario por sede',

            // Configuración
            'empleados'         => 'Usuarios / Empleados',
            'transferencia_poder' => 'Transferencia de poder administrativo',
            'roles'             => 'Roles',
            'permisos'          => 'Permisos por usuario',
            'archivos'          => 'Archivos',
            'configuracion'     => 'Configuración general',
            'bitacora'          => 'Bitácora de auditoría',
            'seguridad_bloqueos' => 'Bloqueos de seguridad',
        ],
    ],

    'comedor' => [
        'label'       => 'Comedor',
        'icon'        => 'fas fa-utensils',
        'description' => 'Gestión del servicio de alimentación.',
        'items' => [
            'comedor'                  => 'Panel del comedor',
            'comedor_recetas'          => 'Recetas y platos',
            'comedor_ingredientes'     => 'Ingredientes de recetas',
            'comedor_registro_comida'  => 'Registro de comida',
            'comedor_registro_diario'  => 'Registro diario',
            'comedor_categorias'       => 'Categorías de productos',
            'comedor_productos'        => 'Productos del comedor',
            'comedor_lotes'            => 'Lotes y vencimientos',
            'comedor_stock'            => 'Stock del comedor',
            'comedor_movimientos'      => 'Historial de movimientos',
        ],
    ],

    'salud' => [
        'label'       => 'Salud y Farmacia',
        'icon'        => 'fas fa-heartbeat',
        'description' => 'Atención médica, farmacia y consultas.',
        'items' => [
            'envases_primarios'        => 'Envases primarios',
            'categorias_medicamentos'  => 'Categorías de medicamentos',
            'medicamentos'             => 'Medicamentos',
            'enfermedades'             => 'Enfermedades',
            'consultorios'             => 'Consultorios',
            'horarios'                 => 'Horarios de atención',
            'consultas'                => 'Consultas médicas',
            'persona_salud'            => 'Personas',
        ],
    ],

    'psicologia' => [
        'label'       => 'Psicología',
        'icon'        => 'fas fa-brain',
        'description' => 'Agenda, historias clínicas y seguimiento psicológico.',
        'items' => [
            // Agenda
            'agenda'                => 'Vista de agenda',
            'agenda_historial'      => 'Historial de citas',
            'agenda_estadisticas'   => 'Estadísticas de agenda',
            'agenda_prioridades'    => 'Prioridades de atención',
            'enfermedades'          => 'Enfermedades',

            // Citas (paciente)
            'citas'                 => 'Mis citas',
            'citas_historial'       => 'Historial personal de citas',
            'citas_crear'           => 'Solicitar nueva cita',

            // Horarios
            'horarios_psi'              => 'Bloques de horario',
            'horarios_crear'        => 'Crear horario',
            'grupo_horarios'        => 'Grupos de horarios',

            // Historias clínicas
            'historias'             => 'Historias clínicas',
            'plantillas_globales'   => 'Esquema general',
            'plantillas'            => 'Anexos clínicos',
            'campos_evolucion'      => 'Campos de evolución',
            'avances_sesion'        => 'Avances de sesión',
            'estado_animos'         => 'Estados de ánimo',

            // Publicaciones
            'publicaciones'         => 'Publicaciones',
            'publicaciones_crear'   => 'Crear publicación',

            // Paciente
            'mural'                 => 'Mural de avisos',
            'estado_animo_diario'   => 'Estado de ánimo diario',
            'cambio_pnf'            => 'Orientación vocacional (Cambio de PNF)',
            'informes_psicologia'   => 'Informes psicológicos',
            'talleres_psicologia'   => 'Talleres y actividades de psicología',
            'familiares_comunidad'  => 'Autorización de familiares (Comunidad)',
            'psicologo_sede'        => 'Excepción multisede de psicólogos',
            'admin_users'           => 'Administración de usuarios clínicos',
            'persona_psicologia'    => 'Personas',
        ],
    ],

    'becas' => [
        'label'       => 'Becas',
        'icon'        => 'fas fa-graduation-cap',
        'description' => 'Programas de becas, jornadas y beneficios.',
        'items' => [
            // Configuración
            'beneficios'    => 'Beneficios',
            'preguntas'     => 'Preguntas del formulario',
            'criterios'     => 'Criterios de selección',

            // Operación
            'becas'         => 'Panel de becas',
            'jornada'       => 'Jornadas de postulación',
            'solicitud'     => 'Solicitudes de beca',
            'solicitudes_becas' => 'Gestión de solicitudes',

            // Estudiante
            'solicitar'     => 'Solicitar beca',
        ],
    ],

    'transporte' => [
        'label'       => 'Transporte',
        'icon'        => 'fas fa-bus',
        'description' => 'Flota vehicular, rutas y mantenimiento.',
        'items' => [
            'bus_marcas'             => 'Marcas de vehículos',
            'bus_modelos'            => 'Modelos de vehículos',
            'bus_tipo_combustibles'  => 'Tipos de combustible',
            'bus_vehiculos'          => 'Vehículos',
            'bus_rutas'              => 'Rutas',
            'bus_paradas'            => 'Paradas',
            'bus_viajes'             => 'Viajes',
            'bus_mantenimientos'     => 'Mantenimientos',
            'bus_carga_combustibles' => 'Cargas de combustible',
        ],
    ],

    'deportes' => [
        'label'       => 'Deportes',
        'icon'        => 'fas fa-futbol',
        'description' => 'Actividades, torneos, asistencia, préstamos de implementos deportivos y solvencia.',
        'items' => [
            'deportes_espacios'      => 'Espacios deportivos',
            'deportes_actividades'   => 'Disciplinas',
            'deportes_calendarios'   => 'Actividades y jornadas',
            'deportes_horarios'      => 'Horarios de los espacios',
            'deportes_torneos'       => 'Torneos',
            'deportes_inscripciones' => 'Inscripciones deportivas',
            'deportes_asistencia'    => 'Asistencia deportiva',
            'deportes_prestamos'     => 'Préstamos de implementos',
            'deportes_sanciones'     => 'Sanciones por préstamos',
            'deportes_solvencia'     => 'Solvencia',
            'implementos_materiales' => 'Implementos deportivos',
        ],
    ],
];
