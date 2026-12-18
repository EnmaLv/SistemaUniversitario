<?php

namespace App\Services;

use App\Models\FormatoImpresionGlobal;
use App\Models\PlantillaDocumento;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\SimpleType\TblWidth;

class FormatoDocumentoService
{
    /**
     * Bloques base ordenados por defecto para cualquier plantilla.
     */
    private static function bloquesBase(): array
    {
        return [
            [
                'id' => 'encabezado_titulo',
                'tipo' => 'titulo',
                'etiqueta' => 'Título y subtítulo del documento',
                'visible' => true,
                'obligatorio' => false,
                'alineacion' => 'center',
                'offset_x_mm' => 0,
                'contenido' => '',
            ],
            [
                'id' => 'intro',
                'tipo' => 'parrafo_intro',
                'etiqueta' => 'Párrafo introductorio',
                'visible' => true,
                'obligatorio' => false,
                'alineacion' => 'justify',
                'offset_x_mm' => 0,
                'contenido' => '',
            ],
            [
                'id' => 'datos_bd',
                'tipo' => 'datos_bd',
                'etiqueta' => 'Contenido principal desde Base de Datos (Protegido)',
                'visible' => true,
                'obligatorio' => true,
                'alineacion' => 'left',
                'offset_x_mm' => 0,
                'contenido' => '',
            ],
            [
                'id' => 'firmas',
                'tipo' => 'firmas',
                'etiqueta' => 'Sección de firmas y sellos',
                'visible' => true,
                'obligatorio' => false,
                'alineacion' => 'center',
                'offset_x_mm' => 0,
                'contenido' => '',
            ],
        ];
    }

    /**
     * Construye una definición estándar de plantilla para el catálogo base.
     */
    private static function construirPlantilla(array $datos): array
    {
        return array_merge([
            'formatos_pld' => 'pdf',
            'orientacion_pld' => 'portrait',
            'alineacion_titulo_pld' => 'center',
            'offset_titulo_x_mm_pld' => 0,
            'tamano_titulo_px_pld' => 16,
            'bloques_json_pld' => self::bloquesBase(),
            'status_id' => 1,
        ], $datos);
    }

    /**
     * Catálogo oficial de las 25 plantillas de documentos del sistema.
     */
    public static function catalogoBase(): array
    {
        $items = [
            // =========================================================
            // MÓDULO: ADMINISTRACIÓN (4)
            // =========================================================
            'compras_detalle' => self::construirPlantilla([
                'codigo_pld' => 'compras_detalle',
                'modulo_pld' => 'administracion',
                'nombre_pld' => 'Reporte de Compra / Requisición',
                'descripcion_pld' => 'Detalle oficial de orden de compra, proveedor, artículos adquiridos y montos totales.',
                'formatos_pld' => 'pdf',
                'orientacion_pld' => 'portrait',
                'titulo_documento_pld' => 'REPORTE DE COMPRA Y REQUISICIÓN',
                'subtitulo_documento_pld' => 'Dirección de Administración y Servicios Generales',
                'texto_intro_pld' => 'Se emite el presente comprobante administrativo correspondiente a la compra N° {{numero_compra}} registrada en fecha {{fecha_compra}} con el proveedor {{proveedor}}, bajo la responsabilidad de {{responsable}}.',
                'texto_cierre_pld' => 'Documento generado para fines de control interno, recepción en almacén y auditoría administrativa al {{fecha_emision}}.',
                'campos_bd_json_pld' => [
                    ['token' => 'numero_compra', 'etiqueta' => 'Número de compra', 'ejemplo' => 'CMP-2026-0048'],
                    ['token' => 'fecha_compra', 'etiqueta' => 'Fecha de compra', 'ejemplo' => '18/12/2026'],
                    ['token' => 'proveedor', 'etiqueta' => 'Proveedor', 'ejemplo' => 'Distribuidora Portuguesa C.A.'],
                    ['token' => 'responsable', 'etiqueta' => 'Responsable del registro', 'ejemplo' => 'Lcda. María González'],
                    ['token' => 'monto_total', 'etiqueta' => 'Monto total', 'ejemplo' => 'Bs. 14.850,00'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Coordinador(a) de Compras', 'cargo' => 'Administración y Bienes', 'subtitulo' => 'Elaborado / Verificado'],
                    ['visible' => true, 'nombre' => 'Director(a) de Bienestar Estudiantil', 'cargo' => 'UPTP "Juan de Jesús Montilla"', 'subtitulo' => 'Conformación y Sello'],
                ],
            ]),

            'admin_movimiento_inventario' => self::construirPlantilla([
                'codigo_pld' => 'admin_movimiento_inventario',
                'modulo_pld' => 'administracion',
                'nombre_pld' => 'Reporte de Movimientos de Inventario',
                'descripcion_pld' => 'Resumen detallado de entradas, salidas, ajustes y existencias de almacén.',
                'formatos_pld' => 'pdf',
                'orientacion_pld' => 'portrait',
                'titulo_documento_pld' => 'REPORTE DE MOVIMIENTOS DE INVENTARIO',
                'subtitulo_documento_pld' => 'Control de Almacén, Insumos y Existencias',
                'texto_intro_pld' => 'Relación consolidada de movimientos de inventario ({{tipo_movimiento}}) correspondientes al período {{periodo}}, reflejando un total de {{total_movimientos}} operaciones registradas.',
                'texto_cierre_pld' => 'Los saldos aquí expresados corresponden al cierre registrado en el sistema universitario a la fecha {{fecha_emision}}.',
                'campos_bd_json_pld' => [
                    ['token' => 'tipo_movimiento', 'etiqueta' => 'Tipo de movimiento', 'ejemplo' => 'Entradas y Salidas'],
                    ['token' => 'periodo', 'etiqueta' => 'Período consultado', 'ejemplo' => '01/12/2026 al 18/12/2026'],
                    ['token' => 'total_movimientos', 'etiqueta' => 'Cantidad de movimientos', 'ejemplo' => '42'],
                    ['token' => 'almacen', 'etiqueta' => 'Almacén / Unidad', 'ejemplo' => 'Almacén Central de Bienestar'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Encargado(a) de Almacén', 'cargo' => 'Control de Inventario', 'subtitulo' => 'Responsable del Registro'],
                    ['visible' => true, 'nombre' => 'Jefe(a) de Administración', 'cargo' => 'Bienestar Estudiantil', 'subtitulo' => 'Visto Bueno'],
                ],
            ]),

            'admin_bitacora' => self::construirPlantilla([
                'codigo_pld' => 'admin_bitacora',
                'modulo_pld' => 'administracion',
                'nombre_pld' => 'Reporte de Bitácora de Auditoría',
                'descripcion_pld' => 'Trazabilidad cronológica de eventos, usuarios, acciones e IPs en el sistema.',
                'formatos_pld' => 'pdf',
                'orientacion_pld' => 'landscape',
                'titulo_documento_pld' => 'BITÁCORA DE AUDITORÍA DEL SISTEMA',
                'subtitulo_documento_pld' => 'Trazabilidad de Operaciones y Seguridad Informática',
                'texto_intro_pld' => 'Se presenta el registro cronológico de auditoría correspondiente al período {{periodo}}, filtrado por módulo {{modulo_filtro}}, con un total de {{total_eventos}} eventos capturados.',
                'texto_cierre_pld' => 'Reporte emitido automáticamente por el módulo de seguridad y auditoría el {{fecha_emision}} por {{usuario_emisor}}.',
                'campos_bd_json_pld' => [
                    ['token' => 'periodo', 'etiqueta' => 'Rango de fechas', 'ejemplo' => '01/12/2026 - 18/12/2026'],
                    ['token' => 'modulo_filtro', 'etiqueta' => 'Módulo filtrado', 'ejemplo' => 'Todos los módulos'],
                    ['token' => 'total_eventos', 'etiqueta' => 'Total de eventos', 'ejemplo' => '128'],
                    ['token' => 'usuario_emisor', 'etiqueta' => 'Usuario emisor', 'ejemplo' => 'Administrador del Sistema'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Administrador(a) de Sistemas', 'cargo' => 'Unidad de Tecnología e Informática', 'subtitulo' => 'Certificación Técnica'],
                ],
            ]),

            'general_estadisticas_modulo' => self::construirPlantilla([
                'codigo_pld' => 'general_estadisticas_modulo',
                'modulo_pld' => 'administracion',
                'nombre_pld' => 'Estadísticas Generales de Módulo',
                'descripcion_pld' => 'Informe estadístico consolidado exportable en PDF o Word para gestión institucional.',
                'formatos_pld' => 'pdf,word',
                'orientacion_pld' => 'portrait',
                'titulo_documento_pld' => 'INFORME ESTADÍSTICO DE GESTIÓN',
                'subtitulo_documento_pld' => 'Dirección de Bienestar Estudiantil - Indicadores Operativos',
                'texto_intro_pld' => 'El presente informe resume los indicadores cuantitativos del módulo {{modulo_nombre}} durante el período {{periodo}}, totalizando {{total_registros}} atenciones o registros procesados.',
                'texto_cierre_pld' => 'Informe consolidado emitido el {{fecha_emision}} para evaluación de gestión institucional.',
                'campos_bd_json_pld' => [
                    ['token' => 'modulo_nombre', 'etiqueta' => 'Nombre del módulo', 'ejemplo' => 'Bienestar Estudiantil'],
                    ['token' => 'periodo', 'etiqueta' => 'Período evaluado', 'ejemplo' => 'Lapso 2026-II'],
                    ['token' => 'total_registros', 'etiqueta' => 'Total de registros', 'ejemplo' => '345'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Responsable del Área', 'cargo' => 'Coordinación de Módulo', 'subtitulo' => 'Elaborado por'],
                    ['visible' => true, 'nombre' => 'Director(a) de Bienestar Estudiantil', 'cargo' => 'UPTP "Juan de Jesús Montilla"', 'subtitulo' => 'Aprobado por'],
                ],
            ]),

            // =========================================================
            // MÓDULO: COMEDOR (1)
            // =========================================================
            'comedor_registro_diario' => self::construirPlantilla([
                'codigo_pld' => 'comedor_registro_diario',
                'modulo_pld' => 'comedor',
                'nombre_pld' => 'Reporte de Registro Diario del Comedor',
                'descripcion_pld' => 'Control diario de comensales atendidos, turnos de servicio y raciones entregadas.',
                'formatos_pld' => 'pdf',
                'orientacion_pld' => 'portrait',
                'titulo_documento_pld' => 'REPORTE DE REGISTRO DIARIO DEL COMEDOR',
                'subtitulo_documento_pld' => 'Servicio de Alimentación Universitaria',
                'texto_intro_pld' => 'Relación diaria de beneficiarios atendidos en el Comedor Universitario durante la jornada del {{fecha_jornada}}, turno {{turno}}, con un total de {{total_comensales}} raciones servidas.',
                'texto_cierre_pld' => 'Registro verificado en taquilla de comedor y validado por la coordinación del servicio el {{fecha_emision}}.',
                'campos_bd_json_pld' => [
                    ['token' => 'fecha_jornada', 'etiqueta' => 'Fecha de la jornada', 'ejemplo' => '18/12/2026'],
                    ['token' => 'turno', 'etiqueta' => 'Turno de servicio', 'ejemplo' => 'Almuerzo'],
                    ['token' => 'total_comensales', 'etiqueta' => 'Total de comensales', 'ejemplo' => '218'],
                    ['token' => 'menu_servido', 'etiqueta' => 'Menú del día', 'ejemplo' => 'Arroz, pollo guisado, ensalada y jugo'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Operador(a) de Control Diario', 'cargo' => 'Servicio de Comedor', 'subtitulo' => 'Registro en Taquilla'],
                    ['visible' => true, 'nombre' => 'Coordinador(a) de Comedor', 'cargo' => 'Bienestar Estudiantil', 'subtitulo' => 'Conformación y Sello'],
                ],
            ]),

            // =========================================================
            // MÓDULO: SALUD (4)
            // =========================================================
            'salud_constancia' => self::construirPlantilla([
                'codigo_pld' => 'salud_constancia',
                'modulo_pld' => 'salud',
                'nombre_pld' => 'Constancia de Asistencia Médica',
                'descripcion_pld' => 'Constancia oficial de asistencia a consulta médica emitida a estudiantes o personal.',
                'formatos_pld' => 'pdf',
                'orientacion_pld' => 'portrait',
                'titulo_documento_pld' => 'CONSTANCIA DE ASISTENCIA MÉDICA',
                'subtitulo_documento_pld' => 'Servicio Médico Universitario - Departamento de Salud Integral',
                'texto_intro_pld' => 'Quien suscribe, médico adscrito al Servicio Médico Universitario, hace constar que el(la) ciudadano(a) {{paciente_nombre}}, titular de la C.I. {{paciente_cedula}}, asistió a consulta en la especialidad de {{especialidad}} el día {{fecha_consulta}}.',
                'texto_cierre_pld' => 'Constancia que se expide a petición de la parte interesada en la ciudad de Acarigua, a los {{fecha_emision}}.',
                'campos_bd_json_pld' => [
                    ['token' => 'paciente_nombre', 'etiqueta' => 'Nombre del paciente', 'ejemplo' => 'Carlos Eduardo Pérez Rivas'],
                    ['token' => 'paciente_cedula', 'etiqueta' => 'Cédula del paciente', 'ejemplo' => 'V-29.456.789'],
                    ['token' => 'especialidad', 'etiqueta' => 'Especialidad médica', 'ejemplo' => 'Medicina General'],
                    ['token' => 'fecha_consulta', 'etiqueta' => 'Fecha de consulta', 'ejemplo' => '18/12/2026'],
                    ['token' => 'medico_nombre', 'etiqueta' => 'Médico tratante', 'ejemplo' => 'Dra. Carmen Elena Rojas'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Médico Tratante', 'cargo' => 'Servicio Médico UPTP', 'subtitulo' => 'Firma y Sello Médico'],
                ],
            ]),

            'salud_recipe' => self::construirPlantilla([
                'codigo_pld' => 'salud_recipe',
                'modulo_pld' => 'salud',
                'nombre_pld' => 'Récipe e Indicaciones Médicas',
                'descripcion_pld' => 'Prescripción médica formal con medicamentos, dosificación e indicaciones clínicas.',
                'formatos_pld' => 'pdf',
                'orientacion_pld' => 'portrait',
                'titulo_documento_pld' => 'RÉCIPE E INDICACIONES MÉDICAS',
                'subtitulo_documento_pld' => 'Servicio Médico Universitario - Prescripción Clínica',
                'texto_intro_pld' => 'Paciente: {{paciente_nombre}} (C.I. {{paciente_cedula}}) · Fecha de consulta: {{fecha_consulta}} · Especialidad: {{especialidad}}.',
                'texto_cierre_pld' => 'Cumplir estrictamente la dosificación indicada. En caso de presentar reacciones adversas, acudir de inmediato al Servicio Médico Universitario.',
                'campos_bd_json_pld' => [
                    ['token' => 'paciente_nombre', 'etiqueta' => 'Nombre del paciente', 'ejemplo' => 'Ana Sofía Martínez'],
                    ['token' => 'paciente_cedula', 'etiqueta' => 'Cédula del paciente', 'ejemplo' => 'V-30.112.450'],
                    ['token' => 'fecha_consulta', 'etiqueta' => 'Fecha de consulta', 'ejemplo' => '18/12/2026'],
                    ['token' => 'especialidad', 'etiqueta' => 'Especialidad', 'ejemplo' => 'Medicina General'],
                    ['token' => 'medico_nombre', 'etiqueta' => 'Médico tratante', 'ejemplo' => 'Dr. José Luis Mendoza'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Médico Prescriptor', 'cargo' => 'M.P.P.S. / Colegio de Médicos', 'subtitulo' => 'Firma y Sello Húmedo'],
                ],
            ]),

            'salud_horarios' => self::construirPlantilla([
                'codigo_pld' => 'salud_horarios',
                'modulo_pld' => 'salud',
                'nombre_pld' => 'Horario de Consultorios Médicos',
                'descripcion_pld' => 'Grilla semanal de disponibilidad de consultorios, especialistas y bloques horarios.',
                'formatos_pld' => 'pdf',
                'orientacion_pld' => 'landscape',
                'titulo_documento_pld' => 'HORARIO DE ATENCIÓN DE CONSULTORIOS MÉDICOS',
                'subtitulo_documento_pld' => 'Departamento de Salud Integral - Programación Semanal',
                'texto_intro_pld' => 'Programación vigente de atención médica por consultorio, especialidad y profesional de la salud para el período {{periodo}}.',
                'texto_cierre_pld' => 'Sujeto a ajustes operativos por guardias o jornadas especiales de prevención. Emitido el {{fecha_emision}}.',
                'campos_bd_json_pld' => [
                    ['token' => 'periodo', 'etiqueta' => 'Período académico', 'ejemplo' => 'Lapso 2026-II'],
                    ['token' => 'sede', 'etiqueta' => 'Sede universitaria', 'ejemplo' => 'Sede Central Acarigua'],
                    ['token' => 'total_consultorios', 'etiqueta' => 'Consultorios activos', 'ejemplo' => '4'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Coordinador(a) de Salud Integral', 'cargo' => 'Bienestar Estudiantil', 'subtitulo' => 'Aprobado por'],
                ],
            ]),

            'salud_estadisticas' => self::construirPlantilla([
                'codigo_pld' => 'salud_estadisticas',
                'modulo_pld' => 'salud',
                'nombre_pld' => 'Reporte Estadístico de Salud',
                'descripcion_pld' => 'Consolidado epidemiológico y de morbilidad atendida en el Servicio Médico (PDF y Word).',
                'formatos_pld' => 'pdf,word',
                'orientacion_pld' => 'portrait',
                'titulo_documento_pld' => 'REPORTE ESTADÍSTICO DEL SERVICIO MÉDICO',
                'subtitulo_documento_pld' => 'Consolidado de Consultas, Morbilidad e Insumos Médicos',
                'texto_intro_pld' => 'Resumen estadístico de las atenciones médicas registradas durante el período {{periodo}}, alcanzando un total de {{total_consultas}} consultas en {{total_especialidades}} especialidades.',
                'texto_cierre_pld' => 'Informe estadístico generado para la Dirección de Bienestar Estudiantil el {{fecha_emision}}.',
                'campos_bd_json_pld' => [
                    ['token' => 'periodo', 'etiqueta' => 'Período evaluado', 'ejemplo' => 'Diciembre 2026'],
                    ['token' => 'total_consultas', 'etiqueta' => 'Total de consultas', 'ejemplo' => '194'],
                    ['token' => 'total_especialidades', 'etiqueta' => 'Especialidades activas', 'ejemplo' => '5'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Coordinador(a) Médico', 'cargo' => 'Departamento de Salud Integral', 'subtitulo' => 'Elaborado por'],
                    ['visible' => true, 'nombre' => 'Director(a) de Bienestar Estudiantil', 'cargo' => 'UPTP "Juan de Jesús Montilla"', 'subtitulo' => 'Visto Bueno'],
                ],
            ]),

            // =========================================================
            // MÓDULO: DEPORTES (5)
            // =========================================================
            'deportes_asistencia_reporte' => self::construirPlantilla([
                'codigo_pld' => 'deportes_asistencia_reporte',
                'modulo_pld' => 'deportes',
                'nombre_pld' => 'Reporte de Asistencia Deportiva',
                'descripcion_pld' => 'Listado de asistencia por sesión de entrenamiento, disciplina o evento deportivo.',
                'formatos_pld' => 'pdf',
                'orientacion_pld' => 'portrait',
                'titulo_documento_pld' => 'REPORTE DE ASISTENCIA DEPORTIVA',
                'subtitulo_documento_pld' => 'Coordinación de Deportes y Recreación',
                'texto_intro_pld' => 'Control de asistencia correspondiente a la disciplina {{disciplina}} en fecha {{fecha_actividad}}, bajo la conducción de {{entrenador}}, con {{total_asistentes}} atletas registrados.',
                'texto_cierre_pld' => 'Registro oficial de participación deportiva emitido el {{fecha_emision}}.',
                'campos_bd_json_pld' => [
                    ['token' => 'disciplina', 'etiqueta' => 'Disciplina deportiva', 'ejemplo' => 'Fútbol Sala'],
                    ['token' => 'fecha_actividad', 'etiqueta' => 'Fecha de la sesión', 'ejemplo' => '18/12/2026'],
                    ['token' => 'entrenador', 'etiqueta' => 'Entrenador / Promotor', 'ejemplo' => 'Prof. Luis Alberto Torres'],
                    ['token' => 'total_asistentes', 'etiqueta' => 'Total asistentes', 'ejemplo' => '24'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Entrenador / Promotor Deportivo', 'cargo' => 'Coordinación de Deportes', 'subtitulo' => 'Responsable de Sesión'],
                    ['visible' => true, 'nombre' => 'Coordinador(a) de Deportes', 'cargo' => 'Bienestar Estudiantil', 'subtitulo' => 'Conformación'],
                ],
            ]),

            'deportes_asistencia_historial' => self::construirPlantilla([
                'codigo_pld' => 'deportes_asistencia_historial',
                'modulo_pld' => 'deportes',
                'nombre_pld' => 'Historial General de Asistencia Deportiva',
                'descripcion_pld' => 'Histórico acumulado de asistencias deportivas por atleta, PNF o disciplina.',
                'formatos_pld' => 'pdf',
                'orientacion_pld' => 'portrait',
                'titulo_documento_pld' => 'HISTORIAL GENERAL DE ASISTENCIA DEPORTIVA',
                'subtitulo_documento_pld' => 'Seguimiento de Atletas y Selecciones Universitarias',
                'texto_intro_pld' => 'Consolidado histórico de asistencias deportivas en el período {{periodo}} para {{disciplina}}, contabilizando {{total_registros}} asistencias efectivas.',
                'texto_cierre_pld' => 'Documento emitido para validación de méritos deportivos y seguimiento académico el {{fecha_emision}}.',
                'campos_bd_json_pld' => [
                    ['token' => 'periodo', 'etiqueta' => 'Período consultado', 'ejemplo' => 'Lapso 2026-II'],
                    ['token' => 'disciplina', 'etiqueta' => 'Disciplina', 'ejemplo' => 'Todas las disciplinas'],
                    ['token' => 'total_registros', 'etiqueta' => 'Total de asistencias', 'ejemplo' => '310'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Coordinador(a) de Deportes', 'cargo' => 'Dirección de Bienestar Estudiantil', 'subtitulo' => 'Firma y Sello'],
                ],
            ]),

            'deportes_cartel' => self::construirPlantilla([
                'codigo_pld' => 'deportes_cartel',
                'modulo_pld' => 'deportes',
                'nombre_pld' => 'Cartel / Afiche de Actividad o Torneo',
                'descripcion_pld' => 'Cartel informativo imprimible para convocatorias de torneos, juegos o jornadas deportivas.',
                'formatos_pld' => 'pdf',
                'orientacion_pld' => 'portrait',
                'tamano_titulo_px_pld' => 20,
                'titulo_documento_pld' => 'CONVOCATORIA OFICIAL DE ACTIVIDAD DEPORTIVA',
                'subtitulo_documento_pld' => 'Torneos y Jornadas Recreativas UPTP',
                'texto_intro_pld' => 'La Coordinación de Deportes invita a toda la comunidad estudiantil a participar en {{nombre_evento}}, a realizarse el {{fecha_evento}} en {{lugar_evento}}.',
                'texto_cierre_pld' => 'Para inscripciones y reglamento técnico, acudir a la Coordinación de Deportes en horario de oficina.',
                'campos_bd_json_pld' => [
                    ['token' => 'nombre_evento', 'etiqueta' => 'Nombre del evento', 'ejemplo' => 'Copa Inter-PNF de Baloncesto 2026'],
                    ['token' => 'fecha_evento', 'etiqueta' => 'Fecha y hora', 'ejemplo' => '20/12/2026 · 08:30 AM'],
                    ['token' => 'lugar_evento', 'etiqueta' => 'Espacio deportivo', 'ejemplo' => 'Cancha Techada Central'],
                    ['token' => 'disciplina', 'etiqueta' => 'Disciplina', 'ejemplo' => 'Baloncesto'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Coordinación de Deportes y Recreación', 'cargo' => 'Bienestar Estudiantil', 'subtitulo' => 'Comité Organizador'],
                ],
            ]),

            'deportes_horarios' => self::construirPlantilla([
                'codigo_pld' => 'deportes_horarios',
                'modulo_pld' => 'deportes',
                'nombre_pld' => 'Horario de Espacios Deportivos',
                'descripcion_pld' => 'Distribución semanal de canchas, horarios de prácticas y entrenadores asignados.',
                'formatos_pld' => 'pdf',
                'orientacion_pld' => 'landscape',
                'titulo_documento_pld' => 'HORARIO DE USO DE ESPACIOS DEPORTIVOS',
                'subtitulo_documento_pld' => 'Programación Semanal de Canchas y Entrenamientos',
                'texto_intro_pld' => 'Se publica la distribución semanal oficial de espacios deportivos e instalaciones universitarias vigente para el período {{periodo}}.',
                'texto_cierre_pld' => 'El uso de las instalaciones fuera de horario programado requiere autorización previa de la Coordinación de Deportes. Emitido el {{fecha_emision}}.',
                'campos_bd_json_pld' => [
                    ['token' => 'periodo', 'etiqueta' => 'Lapso vigente', 'ejemplo' => 'Lapso 2026-II'],
                    ['token' => 'total_espacios', 'etiqueta' => 'Espacios habilitados', 'ejemplo' => '6'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Coordinador(a) de Deportes', 'cargo' => 'Bienestar Estudiantil', 'subtitulo' => 'Aprobación'],
                ],
            ]),

            'deportes_solvencia' => self::construirPlantilla([
                'codigo_pld' => 'deportes_solvencia',
                'modulo_pld' => 'deportes',
                'nombre_pld' => 'Constancia de Solvencia Deportiva',
                'descripcion_pld' => 'Constancia oficial que acredita que el estudiante no posee préstamos o implementos deportivos pendientes.',
                'formatos_pld' => 'pdf',
                'orientacion_pld' => 'portrait',
                'titulo_documento_pld' => 'CONSTANCIA DE SOLVENCIA DEPORTIVA',
                'subtitulo_documento_pld' => 'Coordinación de Deportes - Control de Material e Implementos',
                'texto_intro_pld' => 'Por medio de la presente se hace constar que el(la) estudiante {{estudiante_nombre}}, titular de la C.I. {{estudiante_cedula}}, cursante del PNF en {{pnf}}, se encuentra SOLVENTE con la Coordinación de Deportes respecto a préstamos de implementos y uniformes.',
                'texto_cierre_pld' => 'Constancia válida para trámites de grado y procesos académicos internos, expedida el {{fecha_emision}}.',
                'campos_bd_json_pld' => [
                    ['token' => 'estudiante_nombre', 'etiqueta' => 'Nombre del estudiante', 'ejemplo' => 'Diego Alejandro Briceño'],
                    ['token' => 'estudiante_cedula', 'etiqueta' => 'Cédula', 'ejemplo' => 'V-28.901.345'],
                    ['token' => 'pnf', 'etiqueta' => 'PNF', 'ejemplo' => 'Informática'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Coordinador(a) de Deportes', 'cargo' => 'Bienestar Estudiantil', 'subtitulo' => 'Firma y Sello'],
                ],
            ]),

            // =========================================================
            // MÓDULO: PSICOLOGÍA (11)
            // =========================================================
            'psicologia_informe' => self::construirPlantilla([
                'codigo_pld' => 'psicologia_informe',
                'modulo_pld' => 'psicologia',
                'nombre_pld' => 'Informe Psicológico Emitible',
                'descripcion_pld' => 'Informe psicológico formal con síntesis evaluativa, conclusiones y recomendaciones.',
                'formatos_pld' => 'pdf',
                'orientacion_pld' => 'portrait',
                'titulo_documento_pld' => 'INFORME PSICOLÓGICO',
                'subtitulo_documento_pld' => 'Unidad de Atención y Orientación Psicológica - Documento Confidencial',
                'texto_intro_pld' => 'Se emite el presente Informe Psicológico respecto al(a la) evaluado(a) {{paciente_nombre}}, C.I. {{paciente_cedula}}, atendido(a) en la Unidad de Psicología por {{psicologo_nombre}} en fecha {{fecha_evaluacion}}.',
                'texto_cierre_pld' => 'Documento de carácter estrictamente confidencial y de uso exclusivo para los fines solicitados por el interesado o instancia autorizada. Emitido el {{fecha_emision}}.',
                'campos_bd_json_pld' => [
                    ['token' => 'paciente_nombre', 'etiqueta' => 'Nombre del evaluado', 'ejemplo' => 'Valeria Valentina Silva'],
                    ['token' => 'paciente_cedula', 'etiqueta' => 'Cédula', 'ejemplo' => 'V-29.876.543'],
                    ['token' => 'psicologo_nombre', 'etiqueta' => 'Psicólogo tratante', 'ejemplo' => 'Lcdo. Ricardo Morales (F.P.V. 12450)'],
                    ['token' => 'fecha_evaluacion', 'etiqueta' => 'Fecha de evaluación', 'ejemplo' => '18/12/2026'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Psicólogo(a) Evaluador(a)', 'cargo' => 'Unidad de Atención Psicológica', 'subtitulo' => 'F.P.V. / Firma y Sello'],
                ],
            ]),

            'psicologia_constancia' => self::construirPlantilla([
                'codigo_pld' => 'psicologia_constancia',
                'modulo_pld' => 'psicologia',
                'nombre_pld' => 'Constancia de Asistencia Psicológica',
                'descripcion_pld' => 'Justificativo oficial de asistencia a cita o sesión en la Unidad de Psicología.',
                'formatos_pld' => 'pdf',
                'orientacion_pld' => 'portrait',
                'titulo_documento_pld' => 'CONSTANCIA DE ASISTENCIA PSICOLÓGICA',
                'subtitulo_documento_pld' => 'Servicio de Orientación y Atención Psicológica',
                'texto_intro_pld' => 'Se hace constar que el(la) ciudadano(a) {{paciente_nombre}}, portador(a) de la C.I. {{paciente_cedula}}, asistió a sesión de atención psicológica el día {{fecha_cita}} en horario {{hora_cita}}.',
                'texto_cierre_pld' => 'Constancia expedida a solicitud de la parte interesada en Acarigua, Estado Portuguesa, el {{fecha_emision}}.',
                'campos_bd_json_pld' => [
                    ['token' => 'paciente_nombre', 'etiqueta' => 'Nombre del paciente', 'ejemplo' => 'Gabriel José Hernández'],
                    ['token' => 'paciente_cedula', 'etiqueta' => 'Cédula', 'ejemplo' => 'V-30.221.908'],
                    ['token' => 'fecha_cita', 'etiqueta' => 'Fecha de la cita', 'ejemplo' => '18/12/2026'],
                    ['token' => 'hora_cita', 'etiqueta' => 'Horario de atención', 'ejemplo' => '09:30 AM - 10:15 AM'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Psicólogo(a) Responsable', 'cargo' => 'Unidad de Psicología UPTP', 'subtitulo' => 'Firma y Sello'],
                ],
            ]),

            'psicologia_agenda' => self::construirPlantilla([
                'codigo_pld' => 'psicologia_agenda',
                'modulo_pld' => 'psicologia',
                'nombre_pld' => 'Agenda de Citas Psicológicas',
                'descripcion_pld' => 'Listado programado de citas psicológicas por fecha, especialista y estado.',
                'formatos_pld' => 'pdf',
                'orientacion_pld' => 'portrait',
                'titulo_documento_pld' => 'AGENDA DE CITAS PSICOLÓGICAS',
                'subtitulo_documento_pld' => 'Programación de Consultas y Seguimiento',
                'texto_intro_pld' => 'Programación de citas psicológicas correspondiente al período {{periodo}} para {{psicologo_nombre}}, con un total de {{total_citas}} citas agendadas.',
                'texto_cierre_pld' => 'Agenda emitida para coordinación interna de atención estudiantil el {{fecha_emision}}.',
                'campos_bd_json_pld' => [
                    ['token' => 'periodo', 'etiqueta' => 'Período de agenda', 'ejemplo' => '18/12/2026 al 22/12/2026'],
                    ['token' => 'psicologo_nombre', 'etiqueta' => 'Especialista', 'ejemplo' => 'Todos los especialistas'],
                    ['token' => 'total_citas', 'etiqueta' => 'Total de citas', 'ejemplo' => '18'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Coordinador(a) de Psicología', 'cargo' => 'Bienestar Estudiantil', 'subtitulo' => 'Control de Agenda'],
                ],
            ]),

            'psicologia_estadisticas' => self::construirPlantilla([
                'codigo_pld' => 'psicologia_estadisticas',
                'modulo_pld' => 'psicologia',
                'nombre_pld' => 'Estadísticas de Atención Psicológica',
                'descripcion_pld' => 'Indicadores cuantitativos de consultas, motivos de atención y cobertura por PNF (PDF y Word).',
                'formatos_pld' => 'pdf,word',
                'orientacion_pld' => 'portrait',
                'titulo_documento_pld' => 'ESTADÍSTICAS DE ATENCIÓN PSICOLÓGICA',
                'subtitulo_documento_pld' => 'Indicadores de Gestión e Impacto Estudiantil',
                'texto_intro_pld' => 'Informe estadístico de atención psicológica correspondiente al período {{periodo}}, reflejando {{total_atenciones}} sesiones realizadas y {{pacientes_unicos}} estudiantes atendidos.',
                'texto_cierre_pld' => 'Reporte estadístico emitido por la Unidad de Psicología el {{fecha_emision}}.',
                'campos_bd_json_pld' => [
                    ['token' => 'periodo', 'etiqueta' => 'Período evaluado', 'ejemplo' => 'Lapso 2026-II'],
                    ['token' => 'total_atenciones', 'etiqueta' => 'Total de atenciones', 'ejemplo' => '264'],
                    ['token' => 'pacientes_unicos', 'etiqueta' => 'Pacientes únicos', 'ejemplo' => '112'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Coordinador(a) de Psicología', 'cargo' => 'Bienestar Estudiantil', 'subtitulo' => 'Elaborado por'],
                    ['visible' => true, 'nombre' => 'Director(a) de Bienestar Estudiantil', 'cargo' => 'UPTP "Juan de Jesús Montilla"', 'subtitulo' => 'Visto Bueno'],
                ],
            ]),

            'psicologia_cambio_pnf' => self::construirPlantilla([
                'codigo_pld' => 'psicologia_cambio_pnf',
                'modulo_pld' => 'psicologia',
                'nombre_pld' => 'Reporte de Orientación / Cambio de PNF',
                'descripcion_pld' => 'Evaluación vocacional y recomendación técnica para cambio de Programa Nacional de Formación.',
                'formatos_pld' => 'pdf',
                'orientacion_pld' => 'portrait',
                'titulo_documento_pld' => 'INFORME DE ORIENTACIÓN VOCACIONAL Y CAMBIO DE PNF',
                'subtitulo_documento_pld' => 'Evaluación Psicoeducativa y Vocacional',
                'texto_intro_pld' => 'Se presenta el resultado de orientación vocacional aplicado al(a la) estudiante {{estudiante_nombre}} (C.I. {{estudiante_cedula}}), quien solicita transición desde el PNF {{pnf_origen}} hacia el PNF {{pnf_destino}}.',
                'texto_cierre_pld' => 'Este dictamen orientador se remite a Control de Estudios para los trámites académicos correspondientes. Emitido el {{fecha_emision}}.',
                'campos_bd_json_pld' => [
                    ['token' => 'estudiante_nombre', 'etiqueta' => 'Nombre del estudiante', 'ejemplo' => 'Sofía Gabriela Méndez'],
                    ['token' => 'estudiante_cedula', 'etiqueta' => 'Cédula', 'ejemplo' => 'V-30.554.120'],
                    ['token' => 'pnf_origen', 'etiqueta' => 'PNF de origen', 'ejemplo' => 'Administración'],
                    ['token' => 'pnf_destino', 'etiqueta' => 'PNF solicitado', 'ejemplo' => 'Informática'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Psicólogo(a) Orientador(a)', 'cargo' => 'Unidad de Orientación Vocacional', 'subtitulo' => 'Firma y Sello'],
                    ['visible' => true, 'nombre' => 'Coordinador(a) de Psicología', 'cargo' => 'Bienestar Estudiantil', 'subtitulo' => 'Conformación'],
                ],
            ]),

            'psicologia_talleres' => self::construirPlantilla([
                'codigo_pld' => 'psicologia_talleres',
                'modulo_pld' => 'psicologia',
                'nombre_pld' => 'Estadísticas y Asistencia a Talleres',
                'descripcion_pld' => 'Reporte de talleres psicoeducativos realizados, participantes y cobertura institucional.',
                'formatos_pld' => 'pdf',
                'orientacion_pld' => 'portrait',
                'titulo_documento_pld' => 'REPORTE DE TALLERES PSICOEDUCATIVOS',
                'subtitulo_documento_pld' => 'Actividades Preventivas y Formación Grupal',
                'texto_intro_pld' => 'Resumen de ejecución y asistencia de talleres realizados durante el período {{periodo}}, registrando {{total_talleres}} actividades con {{total_participantes}} participantes.',
                'texto_cierre_pld' => 'Registro de actividades grupales emitido el {{fecha_emision}}.',
                'campos_bd_json_pld' => [
                    ['token' => 'periodo', 'etiqueta' => 'Período', 'ejemplo' => 'Lapso 2026-II'],
                    ['token' => 'total_talleres', 'etiqueta' => 'Cantidad de talleres', 'ejemplo' => '8'],
                    ['token' => 'total_participantes', 'etiqueta' => 'Total de participantes', 'ejemplo' => '195'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Facilitador(a) / Psicólogo(a)', 'cargo' => 'Unidad de Psicología', 'subtitulo' => 'Responsable'],
                ],
            ]),

            'psicologia_horarios' => self::construirPlantilla([
                'codigo_pld' => 'psicologia_horarios',
                'modulo_pld' => 'psicologia',
                'nombre_pld' => 'Horario de Atención Psicológica',
                'descripcion_pld' => 'Cronograma semanal de atención por psicólogo, días, bloques horarios y consultorios.',
                'formatos_pld' => 'pdf',
                'orientacion_pld' => 'portrait',
                'titulo_documento_pld' => 'HORARIO DE ATENCIÓN PSICOLÓGICA',
                'subtitulo_documento_pld' => 'Disponibilidad de Especialistas y Turnos de Consulta',
                'texto_intro_pld' => 'Cronograma oficial de atención psicológica para el período {{periodo}} en las instalaciones de Bienestar Estudiantil.',
                'texto_cierre_pld' => 'Las citas se asignan previa solicitud en recepción o mediante el sistema institucional. Emitido el {{fecha_emision}}.',
                'campos_bd_json_pld' => [
                    ['token' => 'periodo', 'etiqueta' => 'Período vigente', 'ejemplo' => 'Lapso 2026-II'],
                    ['token' => 'total_especialistas', 'etiqueta' => 'Especialistas activos', 'ejemplo' => '4'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Coordinador(a) de Psicología', 'cargo' => 'Bienestar Estudiantil', 'subtitulo' => 'Visto Bueno'],
                ],
            ]),

            'psicologia_historia_listado' => self::construirPlantilla([
                'codigo_pld' => 'psicologia_historia_listado',
                'modulo_pld' => 'psicologia',
                'nombre_pld' => 'Listado de Historias Clínicas',
                'descripcion_pld' => 'Índice general de historias clínicas psicológicas activas y aperturadas.',
                'formatos_pld' => 'pdf',
                'orientacion_pld' => 'portrait',
                'titulo_documento_pld' => 'LISTADO DE HISTORIAS CLÍNICAS PSICOLÓGICAS',
                'subtitulo_documento_pld' => 'Archivo Clínico Confidencial - Uso Interno',
                'texto_intro_pld' => 'Relación índice de historias clínicas psicológicas registradas bajo el criterio {{filtro_aplicado}}, con un total de {{total_historias}} expedientes.',
                'texto_cierre_pld' => 'Listado de resguardo estrictamente confidencial conforme al Código de Ética Profesional del Psicólogo. Emitido el {{fecha_emision}}.',
                'campos_bd_json_pld' => [
                    ['token' => 'filtro_aplicado', 'etiqueta' => 'Filtro aplicado', 'ejemplo' => 'Todas las historias activas'],
                    ['token' => 'total_historias', 'etiqueta' => 'Total de historias', 'ejemplo' => '86'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Responsable de Archivo Clínico', 'cargo' => 'Unidad de Psicología', 'subtitulo' => 'Control y Resguardo'],
                ],
            ]),

            'psicologia_historia_reporte' => self::construirPlantilla([
                'codigo_pld' => 'psicologia_historia_reporte',
                'modulo_pld' => 'psicologia',
                'nombre_pld' => 'Resumen de Historia Clínica',
                'descripcion_pld' => 'Síntesis clínica resumida de un paciente para interconsulta o seguimiento (PDF y Word).',
                'formatos_pld' => 'pdf,word',
                'orientacion_pld' => 'portrait',
                'titulo_documento_pld' => 'RESUMEN DE HISTORIA CLÍNICA PSICOLÓGICA',
                'subtitulo_documento_pld' => 'Síntesis Diagnóstica y Seguimiento',
                'texto_intro_pld' => 'Resumen clínico correspondiente al expediente N° {{numero_historia}} del(de la) paciente {{paciente_nombre}} (C.I. {{paciente_cedula}}), aperturado el {{fecha_apertura}}.',
                'texto_cierre_pld' => 'Información protegida bajo secreto profesional. Emitido el {{fecha_emision}}.',
                'campos_bd_json_pld' => [
                    ['token' => 'numero_historia', 'etiqueta' => 'Número de historia', 'ejemplo' => 'HC-PSI-2026-019'],
                    ['token' => 'paciente_nombre', 'etiqueta' => 'Nombre del paciente', 'ejemplo' => 'Andrés Felipe Ramírez'],
                    ['token' => 'paciente_cedula', 'etiqueta' => 'Cédula', 'ejemplo' => 'V-29.334.812'],
                    ['token' => 'fecha_apertura', 'etiqueta' => 'Fecha de apertura', 'ejemplo' => '10/10/2026'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Psicólogo(a) Tratante', 'cargo' => 'Unidad de Psicología', 'subtitulo' => 'Firma y Sello Profesional'],
                ],
            ]),

            'psicologia_historia_expediente' => self::construirPlantilla([
                'codigo_pld' => 'psicologia_historia_expediente',
                'modulo_pld' => 'psicologia',
                'nombre_pld' => 'Expediente Clínico Completo',
                'descripcion_pld' => 'Expediente integral con anamnesis, antecedentes, evaluaciones y evoluciones (PDF y Word).',
                'formatos_pld' => 'pdf,word',
                'orientacion_pld' => 'portrait',
                'titulo_documento_pld' => 'EXPEDIENTE CLÍNICO PSICOLÓGICO COMPLETO',
                'subtitulo_documento_pld' => 'Registro Integral de Evaluación, Antecedentes y Evolución',
                'texto_intro_pld' => 'Expediente clínico integral N° {{numero_historia}} perteneciente a {{paciente_nombre}}, C.I. {{paciente_cedula}}, atendido por {{psicologo_nombre}}.',
                'texto_cierre_pld' => 'Documento confidencial de archivo clínico institucional. Emitido el {{fecha_emision}}.',
                'campos_bd_json_pld' => [
                    ['token' => 'numero_historia', 'etiqueta' => 'Número de historia', 'ejemplo' => 'HC-PSI-2026-019'],
                    ['token' => 'paciente_nombre', 'etiqueta' => 'Paciente', 'ejemplo' => 'Andrés Felipe Ramírez'],
                    ['token' => 'paciente_cedula', 'etiqueta' => 'Cédula', 'ejemplo' => 'V-29.334.812'],
                    ['token' => 'psicologo_nombre', 'etiqueta' => 'Psicólogo tratante', 'ejemplo' => 'Lcda. Daniela Márquez'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Psicólogo(a) Responsable', 'cargo' => 'Unidad de Atención Psicológica', 'subtitulo' => 'F.P.V. / Firma y Sello'],
                ],
            ]),

            'psicologia_historia_evolucion' => self::construirPlantilla([
                'codigo_pld' => 'psicologia_historia_evolucion',
                'modulo_pld' => 'psicologia',
                'nombre_pld' => 'Nota de Evolución Clínica',
                'descripcion_pld' => 'Registro puntual de sesión terapéutica, progreso y plan de intervención (PDF y Word).',
                'formatos_pld' => 'pdf,word',
                'orientacion_pld' => 'portrait',
                'titulo_documento_pld' => 'NOTA DE EVOLUCIÓN CLÍNICA',
                'subtitulo_documento_pld' => 'Seguimiento Terapéutico de Sesión',
                'texto_intro_pld' => 'Nota de evolución correspondiente a la sesión N° {{numero_sesion}} de fecha {{fecha_sesion}}, historia clínica {{numero_historia}} del(de la) paciente {{paciente_nombre}}.',
                'texto_cierre_pld' => 'Registrada en el expediente clínico electrónico institucional el {{fecha_emision}}.',
                'campos_bd_json_pld' => [
                    ['token' => 'numero_sesion', 'etiqueta' => 'Número de sesión', 'ejemplo' => '04'],
                    ['token' => 'fecha_sesion', 'etiqueta' => 'Fecha de sesión', 'ejemplo' => '18/12/2026'],
                    ['token' => 'numero_historia', 'etiqueta' => 'Número de historia', 'ejemplo' => 'HC-PSI-2026-019'],
                    ['token' => 'paciente_nombre', 'etiqueta' => 'Paciente', 'ejemplo' => 'Andrés Felipe Ramírez'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Psicólogo(a) Tratante', 'cargo' => 'Unidad de Psicología', 'subtitulo' => 'Firma y Sello'],
                ],
            ]),
        ];

        return $items;
    }

    /**
     * Garantiza que las 25 plantillas oficiales existan en base de datos sin sobrescribir cambios del usuario.
     */
    public static function asegurarCatalogo(): void
    {
        try {
            foreach (self::catalogoBase() as $codigo => $definicion) {
                $existente = PlantillaDocumento::withTrashed()
                    ->where('codigo_pld', $codigo)
                    ->first();

                if (!$existente) {
                    PlantillaDocumento::create($definicion);
                    continue;
                }

                if ($existente->trashed()) {
                    $existente->restore();
                }

                $cambios = [];
                if (empty($existente->campos_bd_json_pld)) {
                    $cambios['campos_bd_json_pld'] = $definicion['campos_bd_json_pld'];
                }
                if (empty($existente->formatos_pld)) {
                    $cambios['formatos_pld'] = $definicion['formatos_pld'];
                }

                if (!empty($cambios)) {
                    $existente->update($cambios);
                }
            }
        } catch (\Throwable $e) {
            // La tabla aún puede no existir durante comandos CLI previos a la migración.
        }
    }

    /**
     * Retorna la configuración global de impresión activa.
     */
    public static function formatoGlobal(): FormatoImpresionGlobal
    {
        return FormatoImpresionGlobal::actual();
    }

    /**
     * Obtiene una plantilla por código o la crea desde el catálogo base si no existe.
     */
    public static function obtenerPlantilla(string $codigo): PlantillaDocumento
    {
        $catalogo = self::catalogoBase();
        $definicion = $catalogo[$codigo] ?? $catalogo['general_estadisticas_modulo'];

        try {
            $plantilla = PlantillaDocumento::withTrashed()
                ->where('codigo_pld', $codigo)
                ->first();

            if ($plantilla) {
                if ($plantilla->trashed()) {
                    $plantilla->restore();
                }

                return $plantilla;
            }

            if (isset($catalogo[$codigo])) {
                return PlantillaDocumento::create($definicion);
            }

            return new PlantillaDocumento(array_merge($definicion, ['codigo_pld' => $codigo]));
        } catch (\Throwable $e) {
            return new PlantillaDocumento($definicion);
        }
    }

    /**
     * Lista las plantillas activas correspondientes a un módulo.
     */
    public static function listarPorModulo(string $modulo): Collection
    {
        self::asegurarCatalogo();

        try {
            return PlantillaDocumento::where('modulo_pld', $modulo)
                ->where('status_id', 1)
                ->orderBy('id_pld')
                ->get();
        } catch (\Throwable $e) {
            return collect(array_values(array_filter(
                self::catalogoBase(),
                fn ($item) => ($item['modulo_pld'] ?? '') === $modulo
            )))->map(fn ($item) => new PlantillaDocumento($item));
        }
    }

    /**
     * Restaura una plantilla a sus valores originales definidos en el catálogo base.
     */
    public static function restaurarPorDefecto(PlantillaDocumento $plantilla): PlantillaDocumento
    {
        $catalogo = self::catalogoBase();
        $definicion = $catalogo[$plantilla->codigo_pld] ?? null;

        if ($definicion) {
            $plantilla->update($definicion);
            $plantilla->refresh();
        }

        return $plantilla;
    }

    /**
     * Resuelve la ruta física en disco de una imagen relativa (storage público o public/).
     */
    public static function rutaFisicaImagen(?string $relativePath): ?string
    {
        if (blank($relativePath)) {
            return null;
        }

        $clean = ltrim(str_replace('\\', '/', trim($relativePath)), '/');

        $candidatos = [
            storage_path('app/public/' . $clean),
            public_path('storage/' . $clean),
            public_path($clean),
        ];

        foreach ($candidatos as $fullPath) {
            if (is_file($fullPath)) {
                return $fullPath;
            }
        }

        return null;
    }

    /**
     * Convierte una imagen existente en disco a Data URI base64 para uso seguro en PDF y web.
     */
    public static function imagenDataUri(?string $relativePath): ?string
    {
        $fullPath = self::rutaFisicaImagen($relativePath);
        if (!$fullPath) {
            return null;
        }

        $bytes = @file_get_contents($fullPath);
        if ($bytes === false) {
            return null;
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            default => (@mime_content_type($fullPath) ?: 'image/png'),
        };

        return 'data:' . $mime . ';base64,' . base64_encode($bytes);
    }

    /**
     * Retorna una URL o Data URI confiable para mostrar imágenes en vistas web.
     */
    public static function urlPublicaImagen(?string $relativePath): ?string
    {
        if (blank($relativePath)) {
            return null;
        }

        $clean = ltrim(str_replace('\\', '/', trim($relativePath)), '/');

        return self::imagenDataUri($clean) ?? asset(str_starts_with($clean, 'formatos/') ? 'storage/' . $clean : $clean);
    }

    /**
     * Reemplaza tokens {{token}} en textos de plantilla usando valores reales o ejemplos.
     */
    public static function interpolarTexto(
        ?string $texto,
        array $valores = [],
        ?PlantillaDocumento $plantilla = null,
        bool $usarEjemplos = false
    ): string {
        if ($texto === null || $texto === '') {
            return '';
        }

        $mapa = [];

        if ($usarEjemplos && $plantilla) {
            foreach ($plantilla->campos_bd_json_pld ?? [] as $campo) {
                $token = $campo['token'] ?? null;
                if ($token) {
                    $mapa[$token] = (string) ($campo['ejemplo'] ?? '');
                }
            }
        }

        foreach ($valores as $clave => $valor) {
            if (is_scalar($valor) || $valor === null) {
                $mapa[(string) $clave] = (string) ($valor ?? '');
            }
        }

        $resultado = preg_replace_callback('/\{\{\s*([a-zA-Z0-9_.-]+)\s*\}\}/', function ($coincidencia) use ($mapa) {
            $token = $coincidencia[1];

            return array_key_exists($token, $mapa) ? $mapa[$token] : $coincidencia[0];
        }, $texto);

        return strip_tags((string) $resultado);
    }

    /**
     * Configura tamaño de papel y orientación en una instancia DomPDF según formato global y plantilla.
     */
    public static function prepararPdf(
        $pdf,
        string $codigoPlantilla,
        ?string $paperOverride = null,
        ?string $orientationOverride = null
    ) {
        $formato = self::formatoGlobal();
        $plantilla = self::obtenerPlantilla($codigoPlantilla);

        $paper = $paperOverride ?: ($formato->tamano_papel_fig ?: 'letter');
        $orientation = $orientationOverride ?: ($plantilla->orientacion_pld ?: 'portrait');

        $pdf->setPaper($paper, $orientation);

        return $pdf;
    }

    /**
     * Prepara las variables compartidas requeridas por los partials Blade de PDF.
     */
    public static function datosVistaPdf(string $codigoPlantilla, array $tokens = []): array
    {
        return [
            'formatoGlobal' => self::formatoGlobal(),
            'plantillaDoc' => self::obtenerPlantilla($codigoPlantilla),
            'tokensDoc' => $tokens,
        ];
    }

    /**
     * Configura fuente, márgenes, encabezado, pie, título e introducción en PhpWord.
     */
    public static function configurarPhpWord(PhpWord $phpWord, string $codigoPlantilla, array $tokens = []): array
    {
        $formato = self::formatoGlobal();
        $plantilla = self::obtenerPlantilla($codigoPlantilla);

        $fuente = $formato->fuente_fig ?: 'Arial';
        $colorAcento = self::normalizarColorHexWord($formato->color_acento_fig ?: '#991b1b');

        $phpWord->setDefaultFontName($fuente);
        $phpWord->setDefaultFontSize(11);

        $twips = fn ($mm) => (int) round(((float) $mm) * 56.6929);

        $section = $phpWord->addSection([
            'paperSize' => strtolower((string) $formato->tamano_papel_fig) === 'a4' ? 'A4' : 'Letter',
            'orientation' => $plantilla->orientacion_pld === 'landscape' ? 'landscape' : 'portrait',
            'marginTop' => $twips($formato->margen_superior_mm_fig ?? 26),
            'marginBottom' => $twips($formato->margen_inferior_mm_fig ?? 22),
            'marginLeft' => $twips($formato->margen_izquierdo_mm_fig ?? 18),
            'marginRight' => $twips($formato->margen_derecho_mm_fig ?? 18),
        ]);

        // Encabezado institucional
        $header = $section->addHeader();
        if (($formato->modo_encabezado_fig ?? 'cintillo') === 'cintillo') {
            $cintilloPath = self::rutaFisicaImagen($formato->cintillo_path_fig);
            if ($cintilloPath && self::esImagenSoportadaPhpWord($cintilloPath)) {
                $header->addImage($cintilloPath, [
                    'width' => $plantilla->orientacion_pld === 'landscape' ? 620 : 480,
                    'alignment' => Jc::CENTER,
                ]);
            } else {
                self::escribirLineasMembreteWord($header, $formato);
            }
        } else {
            $tableHeader = $header->addTable([
                'borderSize' => 0,
                'borderColor' => 'FFFFFF',
                'width' => 5000,
                'unit' => TblWidth::PERCENT,
            ]);
            $tableHeader->addRow();

            $cellIzq = $tableHeader->addCell(1500, ['valign' => 'center']);
            $logoIzq = self::rutaFisicaImagen($formato->logo_izq_path_fig);
            if ($logoIzq && self::esImagenSoportadaPhpWord($logoIzq)) {
                $cellIzq->addImage($logoIzq, ['height' => 42, 'alignment' => Jc::START]);
            }

            $cellCentro = $tableHeader->addCell(7000, ['valign' => 'center']);
            self::escribirLineasMembreteWord($cellCentro, $formato);

            $cellDer = $tableHeader->addCell(1500, ['valign' => 'center']);
            $logoDer = self::rutaFisicaImagen($formato->logo_der_path_fig);
            if ($logoDer && self::esImagenSoportadaPhpWord($logoDer)) {
                $cellDer->addImage($logoDer, ['height' => 42, 'alignment' => Jc::END]);
            }
        }

        // Pie de página institucional
        $footer = $section->addFooter();
        if (in_array($formato->modo_pie_fig, ['imagen', 'ambos'], true)) {
            $pieImg = self::rutaFisicaImagen($formato->pie_imagen_path_fig);
            if ($pieImg && self::esImagenSoportadaPhpWord($pieImg)) {
                $footer->addImage($pieImg, [
                    'width' => $plantilla->orientacion_pld === 'landscape' ? 600 : 460,
                    'alignment' => Jc::CENTER,
                ]);
            }
        }

        if (filled($formato->pie_texto_fig)) {
            $footer->addText(
                (string) $formato->pie_texto_fig,
                ['size' => 8, 'color' => '6B7280'],
                ['alignment' => Jc::CENTER, 'spaceAfter' => 40]
            );
        }

        if ($formato->mostrar_paginacion_fig) {
            $footer->addPreserveText(
                'Página {PAGE} de {NUMPAGES}',
                ['size' => 8, 'color' => '6B7280'],
                ['alignment' => Jc::CENTER]
            );
        }

        // Título y subtítulo del documento
        if ($plantilla->bloqueVisible('encabezado_titulo')) {
            $jcTitulo = self::mapearAlineacionWord($plantilla->alineacion_titulo_pld);
            $pStyleTitulo = ['alignment' => $jcTitulo, 'spaceAfter' => 60];
            $offsetMm = (int) ($plantilla->offset_titulo_x_mm_pld ?? 0);
            if ($offsetMm > 0) {
                $pStyleTitulo['indentation'] = ['left' => $twips($offsetMm)];
            } elseif ($offsetMm < 0) {
                $pStyleTitulo['indentation'] = ['right' => $twips(abs($offsetMm))];
            }

            $tamanoPt = max(10, (int) round(($plantilla->tamano_titulo_px_pld ?: 16) * 0.75));
            $section->addText(
                (string) $plantilla->titulo_documento_pld,
                ['bold' => true, 'size' => $tamanoPt, 'color' => $colorAcento],
                $pStyleTitulo
            );

            if (filled($plantilla->subtitulo_documento_pld)) {
                $section->addText(
                    (string) $plantilla->subtitulo_documento_pld,
                    ['size' => 10, 'color' => '4B5563'],
                    array_merge($pStyleTitulo, ['spaceAfter' => 140])
                );
            }
        }

        // Párrafo introductorio
        if ($plantilla->bloqueVisible('intro') && filled($plantilla->texto_intro_pld)) {
            $intro = self::interpolarTexto($plantilla->texto_intro_pld, $tokens, $plantilla, false);
            self::agregarTextoMultilinea(
                $section,
                $intro,
                ['size' => 10.5, 'color' => '1F2937'],
                ['alignment' => Jc::BOTH, 'spaceAfter' => 140]
            );
        }

        return [
            'section' => $section,
            'formato' => $formato,
            'plantilla' => $plantilla,
        ];
    }

    /**
     * Agrega bloques personalizados, texto de cierre y sección de firmas en PhpWord.
     */
    public static function cerrarPhpWord($section, PlantillaDocumento $plantilla, array $tokens = []): void
    {
        $twips = fn ($mm) => (int) round(((float) $mm) * 56.6929);

        foreach ($plantilla->bloquesPersonalizados() as $bloque) {
            $contenido = self::interpolarTexto((string) ($bloque['contenido'] ?? ''), $tokens, $plantilla, false);
            if ($contenido === '') {
                continue;
            }

            $pStyle = [
                'alignment' => self::mapearAlineacionWord($bloque['alineacion'] ?? 'left'),
                'spaceAfter' => 120,
            ];

            $offsetMm = (int) ($bloque['offset_x_mm'] ?? 0);
            if ($offsetMm > 0) {
                $pStyle['indentation'] = ['left' => $twips($offsetMm)];
            } elseif ($offsetMm < 0) {
                $pStyle['indentation'] = ['right' => $twips(abs($offsetMm))];
            }

            self::agregarTextoMultilinea($section, $contenido, ['size' => 10.5, 'color' => '1F2937'], $pStyle);
        }

        if (filled($plantilla->texto_cierre_pld)) {
            $cierre = self::interpolarTexto($plantilla->texto_cierre_pld, $tokens, $plantilla, false);
            self::agregarTextoMultilinea(
                $section,
                $cierre,
                ['size' => 10.5, 'color' => '1F2937'],
                ['alignment' => Jc::BOTH, 'spaceAfter' => 160]
            );
        }

        if ($plantilla->bloqueVisible('firmas')) {
            $firmas = $plantilla->firmasVisibles();
            if (!empty($firmas)) {
                $section->addTextBreak(2);

                $tablaFirmas = $section->addTable([
                    'borderSize' => 0,
                    'borderColor' => 'FFFFFF',
                    'width' => 5000,
                    'unit' => TblWidth::PERCENT,
                ]);
                $tablaFirmas->addRow();

                $anchoCelda = (int) floor(10000 / count($firmas));
                foreach ($firmas as $firma) {
                    $cell = $tablaFirmas->addCell($anchoCelda, ['valign' => 'top']);
                    $cell->addText(
                        '______________________________',
                        ['size' => 9, 'color' => '374151'],
                        ['alignment' => Jc::CENTER, 'spaceAfter' => 30]
                    );
                    if (filled($firma['nombre'] ?? null)) {
                        $cell->addText(
                            (string) $firma['nombre'],
                            ['bold' => true, 'size' => 9.5, 'color' => '111827'],
                            ['alignment' => Jc::CENTER, 'spaceAfter' => 20]
                        );
                    }
                    if (filled($firma['cargo'] ?? null)) {
                        $cell->addText(
                            (string) $firma['cargo'],
                            ['size' => 8.5, 'color' => '4B5563'],
                            ['alignment' => Jc::CENTER, 'spaceAfter' => 15]
                        );
                    }
                    if (filled($firma['subtitulo'] ?? null)) {
                        $cell->addText(
                            (string) $firma['subtitulo'],
                            ['italic' => true, 'size' => 8, 'color' => '6B7280'],
                            ['alignment' => Jc::CENTER, 'spaceAfter' => 0]
                        );
                    }
                }
            }
        }
    }

    /**
     * Genera un PDF de vista previa con datos de ejemplo para la plantilla seleccionada.
     */
    public static function generarPdfMuestra(PlantillaDocumento $plantilla)
    {
        ini_set('memory_limit', '512M');
        set_time_limit(120);

        $data = [
            'formatoGlobal' => self::formatoGlobal(),
            'plantillaDoc' => $plantilla,
            'tokensDoc' => [],
            'usarEjemplos' => true,
        ];

        $pdf = Pdf::loadView('pdf.plantilla_muestra', $data);
        self::prepararPdf($pdf, $plantilla->codigo_pld);

        return $pdf->stream('Vista_Previa_' . $plantilla->codigo_pld . '.pdf');
    }

    /**
     * Escribe las líneas de membrete institucional centradas dentro de un contenedor Word.
     */
    private static function escribirLineasMembreteWord($container, FormatoImpresionGlobal $formato): void
    {
        $lineas = array_filter([
            $formato->linea1_membrete_fig,
            $formato->linea2_membrete_fig,
            $formato->linea3_membrete_fig,
        ], fn ($l) => filled($l));

        foreach ($lineas as $idx => $linea) {
            $container->addText(
                (string) $linea,
                ['size' => $idx === 2 ? 9.5 : 8.5, 'bold' => $idx === 2, 'color' => '1F2937'],
                ['alignment' => Jc::CENTER, 'spaceAfter' => 15]
            );
        }
    }

    /**
     * Agrega texto respetando saltos de línea explícitos en PhpWord.
     */
    private static function agregarTextoMultilinea($container, string $texto, array $fontStyle = [], array $paragraphStyle = []): void
    {
        $lineas = preg_split('/\r\n|\r|\n/', $texto) ?: [''];
        foreach ($lineas as $linea) {
            $container->addText($linea === '' ? ' ' : $linea, $fontStyle, $paragraphStyle);
        }
    }

    /**
     * Convierte alineaciones CSS a constantes Jc de PhpWord.
     */
    private static function mapearAlineacionWord(?string $alineacion): string
    {
        return match (strtolower((string) $alineacion)) {
            'left' => Jc::START,
            'right' => Jc::END,
            'justify' => Jc::BOTH,
            default => Jc::CENTER,
        };
    }

    /**
     * Normaliza un color hexadecimal (#RRGGBB) al formato de 6 caracteres requerido por PhpWord.
     */
    private static function normalizarColorHexWord(string $hex): string
    {
        $limpio = ltrim(trim($hex), '#');

        return preg_match('/^[0-9a-fA-F]{6}$/', $limpio) ? strtoupper($limpio) : '991B1B';
    }

    /**
     * Verifica si la extensión de la imagen es soportada de forma nativa por PhpWord.
     */
    private static function esImagenSoportadaPhpWord(string $fullPath): bool
    {
        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));

        return in_array($ext, ['png', 'jpg', 'jpeg', 'gif'], true);
    }
}
