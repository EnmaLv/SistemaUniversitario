<?php

namespace App\Services;

use App\Models\FormatoImpresionGlobal;
use App\Models\PlantillaDocumento;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PhpOffice\PhpWord\IOFactory;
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
            // MÓDULO: COMEDOR (2)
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

            'comedor_estadisticas' => self::construirPlantilla([
                'codigo_pld' => 'comedor_estadisticas',
                'modulo_pld' => 'comedor',
                'nombre_pld' => 'Informe Estadístico del Comedor',
                'descripcion_pld' => 'Resumen ejecutivo y métricas filtradas del panel estadístico del Comedor Universitario (PDF y Word).',
                'formatos_pld' => 'pdf,word',
                'orientacion_pld' => 'portrait',
                'titulo_documento_pld' => 'INFORME ESTADÍSTICO DEL COMEDOR UNIVERSITARIO',
                'subtitulo_documento_pld' => 'Servicio de Alimentación Universitaria - Indicadores de Gestión',
                'texto_intro_pld' => 'El presente informe resume los indicadores cuantitativos del módulo {{modulo_nombre}} durante el período {{periodo}} ({{fecha_inicio}} al {{fecha_fin}}), totalizando {{total_registros}} servicios o registros procesados.',
                'texto_cierre_pld' => 'Informe estadístico emitido el {{fecha_emision}} conforme a los filtros aplicados en el panel del Comedor Universitario.',
                'campos_bd_json_pld' => [
                    ['token' => 'modulo_nombre', 'etiqueta' => 'Nombre del módulo', 'ejemplo' => 'Comedor Universitario'],
                    ['token' => 'periodo', 'etiqueta' => 'Período evaluado', 'ejemplo' => 'Mensual'],
                    ['token' => 'fecha_inicio', 'etiqueta' => 'Fecha de inicio', 'ejemplo' => '01/12/2026'],
                    ['token' => 'fecha_fin', 'etiqueta' => 'Fecha de fin', 'ejemplo' => '18/12/2026'],
                    ['token' => 'total_registros', 'etiqueta' => 'Total de registros', 'ejemplo' => '485'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Coordinador(a) de Comedor', 'cargo' => 'Servicio de Alimentación Universitaria', 'subtitulo' => 'Elaborado por'],
                    ['visible' => true, 'nombre' => 'Director(a) de Bienestar Estudiantil', 'cargo' => 'UPTP "Juan de Jesús Montilla"', 'subtitulo' => 'Visto Bueno'],
                ],
            ]),

            // =========================================================
            // MÓDULO: BECAS (1)
            // =========================================================
            'becas_estadisticas' => self::construirPlantilla([
                'codigo_pld' => 'becas_estadisticas',
                'modulo_pld' => 'becas',
                'nombre_pld' => 'Informe Estadístico de Becas',
                'descripcion_pld' => 'Resumen ejecutivo, postulaciones, asignaciones y distribución filtrada del módulo de Becas (PDF y Word).',
                'formatos_pld' => 'pdf,word',
                'orientacion_pld' => 'portrait',
                'titulo_documento_pld' => 'INFORME ESTADÍSTICO DE BECAS Y BENEFICIOS',
                'subtitulo_documento_pld' => 'Coordinación de Becas y Ayudas Estudiantiles',
                'texto_intro_pld' => 'El presente informe resume los indicadores cuantitativos del módulo {{modulo_nombre}} durante el período {{periodo}} ({{fecha_inicio}} al {{fecha_fin}}), totalizando {{total_registros}} solicitudes o registros evaluados.',
                'texto_cierre_pld' => 'Informe estadístico emitido el {{fecha_emision}} conforme a los filtros aplicados en el panel de Becas.',
                'campos_bd_json_pld' => [
                    ['token' => 'modulo_nombre', 'etiqueta' => 'Nombre del módulo', 'ejemplo' => 'Becas y Beneficios'],
                    ['token' => 'periodo', 'etiqueta' => 'Período evaluado', 'ejemplo' => 'Mensual'],
                    ['token' => 'fecha_inicio', 'etiqueta' => 'Fecha de inicio', 'ejemplo' => '01/12/2026'],
                    ['token' => 'fecha_fin', 'etiqueta' => 'Fecha de fin', 'ejemplo' => '18/12/2026'],
                    ['token' => 'total_registros', 'etiqueta' => 'Total de registros', 'ejemplo' => '164'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Coordinador(a) de Becas', 'cargo' => 'Coordinación de Becas y Ayudas Estudiantiles', 'subtitulo' => 'Elaborado por'],
                    ['visible' => true, 'nombre' => 'Director(a) de Bienestar Estudiantil', 'cargo' => 'UPTP "Juan de Jesús Montilla"', 'subtitulo' => 'Visto Bueno'],
                ],
            ]),

            // =========================================================
            // MÓDULO: TRANSPORTE (1)
            // =========================================================
            'transporte_estadisticas' => self::construirPlantilla([
                'codigo_pld' => 'transporte_estadisticas',
                'modulo_pld' => 'transporte',
                'nombre_pld' => 'Informe Estadístico de Transporte',
                'descripcion_pld' => 'Resumen operativo de viajes, pasajeros, rutas, combustible y mantenimientos filtrados (PDF y Word).',
                'formatos_pld' => 'pdf,word',
                'orientacion_pld' => 'portrait',
                'titulo_documento_pld' => 'INFORME ESTADÍSTICO DE TRANSPORTE UNIVERSITARIO',
                'subtitulo_documento_pld' => 'Coordinación de Transporte y Flota Vehicular',
                'texto_intro_pld' => 'El presente informe resume los indicadores operativos del módulo {{modulo_nombre}} durante el período {{periodo}} ({{fecha_inicio}} al {{fecha_fin}}), totalizando {{total_registros}} operaciones o registros procesados.',
                'texto_cierre_pld' => 'Informe estadístico emitido el {{fecha_emision}} conforme a los filtros aplicados en el panel de Transporte.',
                'campos_bd_json_pld' => [
                    ['token' => 'modulo_nombre', 'etiqueta' => 'Nombre del módulo', 'ejemplo' => 'Transporte Universitario'],
                    ['token' => 'periodo', 'etiqueta' => 'Período evaluado', 'ejemplo' => 'Mensual'],
                    ['token' => 'fecha_inicio', 'etiqueta' => 'Fecha de inicio', 'ejemplo' => '01/12/2026'],
                    ['token' => 'fecha_fin', 'etiqueta' => 'Fecha de fin', 'ejemplo' => '18/12/2026'],
                    ['token' => 'total_registros', 'etiqueta' => 'Total de registros', 'ejemplo' => '92'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Coordinador(a) de Transporte', 'cargo' => 'Coordinación de Transporte y Flota Vehicular', 'subtitulo' => 'Elaborado por'],
                    ['visible' => true, 'nombre' => 'Director(a) de Bienestar Estudiantil', 'cargo' => 'UPTP "Juan de Jesús Montilla"', 'subtitulo' => 'Visto Bueno'],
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
            // MÓDULO: PSICOLOGÍA (12)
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
                'texto_intro_pld' => 'Se presenta el reporte consolidado de orientación vocacional y solicitudes de cambio de PNF, registrando un total de {{total_casos}} solicitudes ({{completados}} completadas y {{pendientes}} pendientes).',
                'texto_cierre_pld' => 'Este dictamen orientador se remite a Control de Estudios para los trámites académicos correspondientes. Emitido el {{fecha_emision}}.',
                'campos_bd_json_pld' => [
                    ['token' => 'total_casos', 'etiqueta' => 'Total de casos', 'ejemplo' => '18'],
                    ['token' => 'pendientes', 'etiqueta' => 'Casos pendientes', 'ejemplo' => '4'],
                    ['token' => 'en_evaluacion', 'etiqueta' => 'Casos en evaluación', 'ejemplo' => '5'],
                    ['token' => 'completados', 'etiqueta' => 'Casos completados', 'ejemplo' => '9'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Psicólogo(a) Orientador(a)', 'cargo' => 'Unidad de Orientación Vocacional', 'subtitulo' => 'Firma y Sello'],
                    ['visible' => true, 'nombre' => 'Coordinador(a) de Psicología', 'cargo' => 'Bienestar Estudiantil', 'subtitulo' => 'Conformación'],
                ],
            ]),

            'psicologia_nota_sesion' => self::construirPlantilla([
                'codigo_pld' => 'psicologia_nota_sesion',
                'modulo_pld' => 'psicologia',
                'nombre_pld' => 'Nota de Sesión de Cita Psicológica',
                'descripcion_pld' => 'Ficha individual de sesión psicológica con datos de la cita y campos clínicos registrados.',
                'formatos_pld' => 'pdf',
                'orientacion_pld' => 'portrait',
                'titulo_documento_pld' => 'NOTA DE SESIÓN PSICOLÓGICA',
                'subtitulo_documento_pld' => 'Unidad de Atención y Orientación Psicológica',
                'texto_intro_pld' => 'Registro clínico correspondiente a la cita N° {{numero_cita}} del(de la) paciente {{paciente_nombre}} (C.I. {{paciente_cedula}}), atendido(a) por {{psicologo_nombre}} en fecha {{fecha_cita}} ({{hora_cita}}).',
                'texto_cierre_pld' => 'Documento estrictamente confidencial emitido el {{fecha_emision}} para resguardo clínico.',
                'campos_bd_json_pld' => [
                    ['token' => 'numero_cita', 'etiqueta' => 'Número de cita', 'ejemplo' => 'CIT-2026-0042'],
                    ['token' => 'paciente_nombre', 'etiqueta' => 'Nombre del paciente', 'ejemplo' => 'Valeria Valentina Silva'],
                    ['token' => 'paciente_cedula', 'etiqueta' => 'Cédula del paciente', 'ejemplo' => 'V-29.876.543'],
                    ['token' => 'psicologo_nombre', 'etiqueta' => 'Psicólogo tratante', 'ejemplo' => 'Lcdo. Ricardo Morales'],
                    ['token' => 'fecha_cita', 'etiqueta' => 'Fecha de la cita', 'ejemplo' => '18/12/2026'],
                    ['token' => 'hora_cita', 'etiqueta' => 'Hora de la cita', 'ejemplo' => '09:30 AM'],
                    ['token' => 'modalidad', 'etiqueta' => 'Modalidad', 'ejemplo' => 'Presencial'],
                    ['token' => 'estado_cita', 'etiqueta' => 'Estado de la cita', 'ejemplo' => 'Realizada'],
                    ['token' => 'fecha_emision', 'etiqueta' => 'Fecha de emisión', 'ejemplo' => '18/12/2026'],
                ],
                'firmas_json_pld' => [
                    ['visible' => true, 'nombre' => 'Psicólogo(a) Tratante', 'cargo' => 'Unidad de Atención y Orientación Psicológica', 'subtitulo' => 'Firma y Sello'],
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
        if (\Illuminate\Support\Facades\Cache::get('formatos.catalogo_asegurado_v2')) {
            return;
        }

        try {
            $catalogo = self::catalogoBase();
            $existentes = PlantillaDocumento::withTrashed()
                ->whereIn('codigo_pld', array_keys($catalogo))
                ->get()
                ->keyBy('codigo_pld');

            foreach ($catalogo as $codigo => $definicion) {
                $existente = $existentes->get($codigo);

                if (! $existente) {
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
                if (
                    $codigo === 'psicologia_cambio_pnf'
                    && str_contains((string) $existente->texto_intro_pld, '{{estudiante_nombre}}')
                ) {
                    $cambios['texto_intro_pld'] = $definicion['texto_intro_pld'];
                    $cambios['campos_bd_json_pld'] = $definicion['campos_bd_json_pld'];
                }

                if (! empty($cambios)) {
                    $existente->update($cambios);
                }
            }

            \Illuminate\Support\Facades\Cache::put('formatos.catalogo_asegurado_v2', true, 3600);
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
     * Construye el mapa de tokens reemplazables a partir de valores reales y ejemplos de plantilla.
     */
    private static function construirMapaTokens(
        array $valores = [],
        ?PlantillaDocumento $plantilla = null,
        bool $usarEjemplos = false
    ): array {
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

        $usuarioAuth = auth()->user();
        $nombreEmisor = optional($usuarioAuth)->name
            ?? optional($usuarioAuth)->nombre_completo
            ?? optional($usuarioAuth)->username_use
            ?? 'Sistema';

        $defaultsBase = [
            'fecha_emision' => now()->format('d/m/Y'),
            'hora_emision' => now()->format('H:i'),
            'emitido_por' => $nombreEmisor,
        ];

        foreach ($defaultsBase as $clave => $valorDefecto) {
            if (!array_key_exists($clave, $mapa) || trim((string) $mapa[$clave]) === '') {
                $mapa[$clave] = $valorDefecto;
            }
        }

        $gruposAlias = [
            ['modulo', 'modulo_nombre'],
            ['cedula', 'paciente_cedula', 'estudiante_cedula'],
            ['paciente_nombre', 'estudiante_nombre', 'ciudadano_nombre'],
            ['total', 'total_registros', 'total_comensales', 'total_movimientos', 'total_eventos', 'total_casos'],
            ['codigo', 'numero_historia', 'numero_cita'],
            ['fecha_evento', 'fecha_actividad', 'fecha_jornada', 'fecha_consulta', 'fecha_cita', 'fecha_sesion'],
            ['usuario', 'usuario_emisor', 'responsable', 'emisor'],
        ];

        foreach ($gruposAlias as $grupo) {
            $valorResuelto = null;
            foreach ($grupo as $alias) {
                if (array_key_exists($alias, $mapa) && trim((string) $mapa[$alias]) !== '') {
                    $valorResuelto = $mapa[$alias];
                    break;
                }
            }

            if ($valorResuelto !== null) {
                foreach ($grupo as $alias) {
                    if (!array_key_exists($alias, $mapa) || trim((string) $mapa[$alias]) === '') {
                        $mapa[$alias] = $valorResuelto;
                    }
                }
            }
        }

        return $mapa;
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

        $mapa = self::construirMapaTokens($valores, $plantilla, $usarEjemplos);

        $resultado = preg_replace_callback('/\{\{\s*([a-zA-Z0-9_.-]+)\s*\}\}/', function ($coincidencia) use ($mapa, $usarEjemplos) {
            $token = $coincidencia[1];

            if (array_key_exists($token, $mapa)) {
                return $mapa[$token];
            }

            return $usarEjemplos ? $coincidencia[0] : '—';
        }, $texto);

        return strip_tags((string) $resultado);
    }

    /**
     * Sanitiza HTML rico proveniente del editor visual garantizando compatibilidad con DomPDF y seguridad XSS.
     */
    public static function sanitizarHtmlRico(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        // 1. Convertir chips visuales de token <span data-token="codigo">...</span> a {{codigo}}
        $limpio = preg_replace(
            '/<span\b[^>]*\bdata-token\s*=\s*["\']([a-zA-Z0-9_.-]+)["\'][^>]*>(?:(?!<span\b).)*?<\/span>/si',
            '{{$1}}',
            $html
        ) ?? $html;

        // 2. Convertir etiquetas <font> generadas por document.execCommand a <span style="...">
        $mapaTamanosFont = [
            '1' => '10px',
            '2' => '12px',
            '3' => '14px',
            '4' => '16px',
            '5' => '20px',
            '6' => '24px',
            '7' => '30px',
        ];

        $limpio = preg_replace_callback('/<font\b([^>]*)>/i', function ($m) use ($mapaTamanosFont) {
            $attrs = $m[1] ?? '';
            $estilos = [];

            if (preg_match('/\bsize\s*=\s*["\']?\s*([1-7])\s*["\']?/i', $attrs, $mSize)) {
                $estilos[] = 'font-size: ' . $mapaTamanosFont[$mSize[1]];
            }

            if (preg_match('/\bcolor\s*=\s*["\']([^"\']+)["\']/i', $attrs, $mColor)) {
                $color = trim($mColor[1]);
                if (preg_match('/^(#[0-9a-fA-F]{3,8}|rgb\(\s*\d+\s*,\s*\d+\s*,\s*\d+\s*\)|[a-zA-Z]+)$/', $color)) {
                    $estilos[] = 'color: ' . $color;
                }
            }

            if (preg_match('/\bstyle\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $attrs, $mStyle)) {
                $extra = trim($mStyle[1] !== '' ? $mStyle[1] : ($mStyle[2] ?? ''));
                if ($extra !== '') {
                    $estilos[] = rtrim($extra, ';');
                }
            }

            return !empty($estilos)
                ? '<span style="' . htmlspecialchars(implode('; ', $estilos), ENT_QUOTES, 'UTF-8') . '">'
                : '<span>';
        }, $limpio) ?? $limpio;

        $limpio = preg_replace('/<\/font\s*>/i', '</span>', $limpio) ?? $limpio;

        // 3. Eliminar etiquetas peligrosas con su contenido
        $limpio = preg_replace(
            '/<\s*(script|style|iframe|object|embed)\b[^>]*>.*?<\s*\/\s*\1\s*>/si',
            '',
            $limpio
        ) ?? $limpio;

        // 4. Conservar únicamente etiquetas HTML seguras para DomPDF
        $permitidas = '<b><strong><i><em><u><s><span><p><div><br><ul><ol><li><table><thead><tbody><tr><th><td><hr>';
        $limpio = strip_tags($limpio, $permitidas);

        // 5. Limpiar atributos permitiendo solo style, colspan y rowspan, y filtrar propiedades CSS seguras
        $propiedadesCssSeguras = [
            'font-size',
            'font-weight',
            'font-style',
            'text-decoration',
            'color',
            'background-color',
            'text-align',
            'line-height',
            'margin',
            'margin-top',
            'margin-bottom',
            'margin-left',
            'margin-right',
            'padding',
            'border',
            'width',
        ];

        $limpio = preg_replace_callback('/<([a-zA-Z0-9]+)(\s+[^>]*)?(\/?)>/', function ($m) use ($propiedadesCssSeguras) {
            $tag = strtolower($m[1]);
            $attrsRaw = $m[2] ?? '';
            $autoCierre = $m[3] === '/' || in_array($tag, ['br', 'hr'], true) ? ' /' : '';

            if (trim($attrsRaw) === '') {
                return '<' . $tag . $autoCierre . '>';
            }

            $attrsLimpios = [];

            if (preg_match('/\bstyle\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $attrsRaw, $mStyle)) {
                $styleRaw = html_entity_decode($mStyle[1] !== '' ? $mStyle[1] : ($mStyle[2] ?? ''), ENT_QUOTES, 'UTF-8');
                $declaracionesSeguras = [];

                foreach (explode(';', $styleRaw) as $declaracion) {
                    $partes = explode(':', $declaracion, 2);
                    if (count($partes) !== 2) {
                        continue;
                    }

                    $propiedad = strtolower(trim($partes[0]));
                    $valor = trim($partes[1]);

                    if (!in_array($propiedad, $propiedadesCssSeguras, true) || $valor === '') {
                        continue;
                    }

                    if (preg_match('/(url\s*\(|expression\s*\(|javascript:|vbscript:|data:|position\s*:|\bfixed\b|\babsolute\b|[<>{}"\'])/i', $valor)) {
                        continue;
                    }

                    if (!preg_match('/^[a-zA-Z0-9\s#%.,()+\-\/]+$/', $valor)) {
                        continue;
                    }

                    $declaracionesSeguras[] = $propiedad . ': ' . $valor;
                }

                if (!empty($declaracionesSeguras)) {
                    $attrsLimpios[] = 'style="' . htmlspecialchars(implode('; ', $declaracionesSeguras), ENT_QUOTES, 'UTF-8') . '"';
                }
            }

            if (in_array($tag, ['td', 'th'], true)) {
                if (preg_match('/\bcolspan\s*=\s*["\']?(\d+)["\']?/i', $attrsRaw, $mCol)) {
                    $colspan = max(1, min(50, (int) $mCol[1]));
                    $attrsLimpios[] = 'colspan="' . $colspan . '"';
                }
                if (preg_match('/\browspan\s*=\s*["\']?(\d+)["\']?/i', $attrsRaw, $mRow)) {
                    $rowspan = max(1, min(50, (int) $mRow[1]));
                    $attrsLimpios[] = 'rowspan="' . $rowspan . '"';
                }
            }

            $attrsStr = !empty($attrsLimpios) ? ' ' . implode(' ', $attrsLimpios) : '';

            return '<' . $tag . $attrsStr . $autoCierre . '>';
        }, $limpio) ?? $limpio;

        return trim($limpio);
    }

    /**
     * Sanitiza HTML rico, interpola tokens {{token}} escapados y respeta saltos de línea en texto plano.
     */
    public static function renderizarHtmlRico(
        ?string $contenido,
        array $valores = [],
        ?PlantillaDocumento $plantilla = null,
        bool $usarEjemplos = false
    ): string {
        $htmlLimpio = self::sanitizarHtmlRico($contenido);
        if ($htmlLimpio === '') {
            return '';
        }

        $mapa = self::construirMapaTokens($valores, $plantilla, $usarEjemplos);

        $resultado = preg_replace_callback('/\{\{\s*([a-zA-Z0-9_.-]+)\s*\}\}/', function ($coincidencia) use ($mapa, $usarEjemplos) {
            $token = $coincidencia[1];

            if (array_key_exists($token, $mapa)) {
                return e($mapa[$token]);
            }

            return $usarEjemplos ? $coincidencia[0] : '—';
        }, $htmlLimpio);

        $tieneBloquesHtml = preg_match('/<(p|div|br|ul|ol|table)\b/i', (string) $contenido) === 1;
        if (!$tieneBloquesHtml) {
            $resultado = nl2br((string) $resultado);
        }

        return (string) $resultado;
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
        $bloqueDatosBd = $plantilla->obtenerBloque('datos_bd') ?? [];
        $tamanoDatosPt = !empty($bloqueDatosBd['tamano_px'])
            ? round(max(8, min(36, (int) $bloqueDatosBd['tamano_px'])) * 0.75, 1)
            : 11;
        $phpWord->setDefaultFontSize($tamanoDatosPt);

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

        // Bloques anteriores a los datos de Base de Datos en su orden configurado
        foreach ($plantilla->bloquesAntesDeDatosBd() as $bloque) {
            self::renderizarBloquePhpWord($section, $bloque, $plantilla, $formato, $tokens);
        }

        $margenArribaBd = max(0, (int) ($bloqueDatosBd['margen_arriba_mm'] ?? 0));
        if ($margenArribaBd > 0) {
            $section->addText('', [], ['spaceBefore' => $twips($margenArribaBd), 'spaceAfter' => 0]);
        }

        return [
            'section' => $section,
            'formato' => $formato,
            'plantilla' => $plantilla,
            0 => $section,
            1 => $plantilla,
        ];
    }

    /**
     * Agrega bloques posteriores a datos_bd y firmas (normales o ancladas abajo) en PhpWord.
     */
    public static function cerrarPhpWord($section, PlantillaDocumento $plantilla, array $tokens = []): void
    {
        $formato = self::formatoGlobal();
        $twips = fn ($mm) => (int) round(((float) $mm) * 56.6929);

        $bloqueDatosBd = $plantilla->obtenerBloque('datos_bd') ?? [];
        $margenAbajoBd = max(0, (int) ($bloqueDatosBd['margen_abajo_mm'] ?? 0));
        if ($margenAbajoBd > 0) {
            $section->addText('', [], ['spaceBefore' => $twips($margenAbajoBd), 'spaceAfter' => 0]);
        }

        foreach ($plantilla->bloquesDespuesDeDatosBd() as $bloque) {
            self::renderizarBloquePhpWord($section, $bloque, $plantilla, $formato, $tokens);
        }

        if ($plantilla->firmasAncladasAbajo()) {
            $bloqueFirmas = $plantilla->obtenerBloque('firmas') ?? ['id' => 'firmas', 'tipo' => 'firmas', 'visible' => true];
            $section->addTextBreak(4);
            self::renderizarFirmasPhpWord($section, $plantilla, $bloqueFirmas);
        }
    }

    /**
     * Renderiza un bloque de plantilla individual dentro de una sección PhpWord.
     */
    private static function renderizarBloquePhpWord(
        $section,
        array $bloque,
        PlantillaDocumento $plantilla,
        FormatoImpresionGlobal $formato,
        array $tokens = []
    ): void {
        $tipo = (string) ($bloque['tipo'] ?? '');
        if ($tipo === '' || $tipo === 'datos_bd' || !(bool) ($bloque['visible'] ?? true)) {
            return;
        }

        $twips = fn ($mm) => (int) round(((float) $mm) * 56.6929);
        $colorAcento = self::normalizarColorHexWord($formato->color_acento_fig ?: '#991b1b');

        $defaultPx = match ($tipo) {
            'titulo' => (int) ($plantilla->tamano_titulo_px_pld ?: 16),
            'subtitulo_seccion' => 13,
            'firmas' => 11,
            default => 12,
        };
        $tamanoPx = max(8, min(36, (int) ($bloque['tamano_px'] ?? $defaultPx)));
        $tamanoPt = round($tamanoPx * 0.75, 1);

        $defaultAlign = match ($tipo) {
            'titulo' => $plantilla->alineacion_titulo_pld ?: 'center',
            'parrafo_intro', 'parrafo_cierre' => 'justify',
            'firmas' => 'center',
            default => 'left',
        };
        $alineacion = self::mapearAlineacionWord($bloque['alineacion'] ?? $defaultAlign);

        $margenArribaMm = max(0, min(120, (int) ($bloque['margen_arriba_mm'] ?? 0)));
        $margenAbajoMm = max(0, min(80, (int) ($bloque['margen_abajo_mm'] ?? 3)));
        $interlineado = max(1.0, min(2.5, (float) ($bloque['interlineado'] ?? 1.45)));

        $pStyle = [
            'alignment' => $alineacion,
            'spaceBefore' => $twips($margenArribaMm),
            'spaceAfter' => $twips($margenAbajoMm),
            'lineHeight' => $interlineado,
        ];

        $offsetMm = max(-45, min(45, (int) ($bloque['offset_x_mm'] ?? ($tipo === 'titulo' ? ($plantilla->offset_titulo_x_mm_pld ?? 0) : 0))));
        if ($offsetMm > 0) {
            $pStyle['indentation'] = ['left' => $twips($offsetMm)];
        } elseif ($offsetMm < 0) {
            $pStyle['indentation'] = ['right' => $twips(abs($offsetMm))];
        }

        $colorDefault = $tipo === 'titulo' ? ($formato->color_acento_fig ?: '#991b1b') : '#1f2937';
        $colorHex = self::normalizarColorHexWord((string) ($bloque['color'] ?? $colorDefault));

        $negrita = array_key_exists('negrita', $bloque)
            ? (bool) $bloque['negrita']
            : in_array($tipo, ['titulo', 'subtitulo_seccion'], true);
        $cursiva = (bool) ($bloque['cursiva'] ?? false);
        $subrayado = (bool) ($bloque['subrayado'] ?? false);

        $fontStyle = [
            'size' => $tamanoPt,
            'color' => $colorHex,
            'bold' => $negrita,
            'italic' => $cursiva,
        ];
        if ($subrayado) {
            $fontStyle['underline'] = 'single';
        }
        if (!empty($bloque['fuente'])) {
            $fontStyle['name'] = (string) $bloque['fuente'];
        }

        $mapa = self::construirMapaTokens($tokens, $plantilla, false);

        switch ($tipo) {
            case 'titulo':
                if (filled($plantilla->titulo_documento_pld)) {
                    $pStyleTitulo = $pStyle;
                    if (filled($plantilla->subtitulo_documento_pld)) {
                        $pStyleTitulo['spaceAfter'] = 40;
                    }
                    $section->addText((string) $plantilla->titulo_documento_pld, $fontStyle, $pStyleTitulo);
                }
                if (filled($plantilla->subtitulo_documento_pld)) {
                    $subFont = array_merge($fontStyle, [
                        'bold' => false,
                        'size' => max(8.5, round($tamanoPt - 2.5, 1)),
                        'color' => '4B5563',
                    ]);
                    $section->addText((string) $plantilla->subtitulo_documento_pld, $subFont, $pStyle);
                }
                break;

            case 'parrafo_intro':
                $rawIntro = filled($bloque['contenido'] ?? null)
                    ? (string) $bloque['contenido']
                    : (string) ($plantilla->texto_intro_pld ?? '');
                if (trim($rawIntro) !== '') {
                    self::agregarHtmlRicoPhpWord($section, $rawIntro, $fontStyle, $pStyle, $mapa);
                }
                break;

            case 'parrafo_cierre':
                $rawCierre = filled($bloque['contenido'] ?? null)
                    ? (string) $bloque['contenido']
                    : (string) ($plantilla->texto_cierre_pld ?? '');
                if (trim($rawCierre) !== '') {
                    self::agregarHtmlRicoPhpWord($section, $rawCierre, $fontStyle, $pStyle, $mapa);
                }
                break;

            case 'parrafo':
                $rawParrafo = (string) ($bloque['contenido'] ?? '');
                if (trim($rawParrafo) !== '') {
                    self::agregarHtmlRicoPhpWord($section, $rawParrafo, $fontStyle, $pStyle, $mapa);
                }
                break;

            case 'subtitulo_seccion':
                $rawSub = (string) ($bloque['contenido'] ?? $bloque['etiqueta'] ?? '');
                if (trim($rawSub) !== '') {
                    $subStyle = array_merge($pStyle, [
                        'borderLeftSize' => 18,
                        'borderLeftColor' => $colorAcento,
                    ]);
                    if (!empty($bloque['fondo'])) {
                        $subStyle['shading'] = ['fill' => self::normalizarColorHexWord((string) $bloque['fondo'])];
                    }
                    self::agregarHtmlRicoPhpWord($section, $rawSub, $fontStyle, $subStyle, $mapa);
                }
                break;

            case 'tabla_custom':
                $tablaData = is_array($bloque['tabla'] ?? null) ? $bloque['tabla'] : [];
                $filas = is_array($tablaData['filas'] ?? null) ? $tablaData['filas'] : [];
                $conEncabezado = (bool) ($tablaData['encabezado'] ?? true);

                if (!empty($filas)) {
                    $anchoPct = max(30, min(100, (int) ($bloque['ancho_pct'] ?? 100)));
                    $table = $section->addTable([
                        'borderSize' => 6,
                        'borderColor' => 'D1D5DB',
                        'cellMargin' => 80,
                        'width' => (int) round($anchoPct * 50),
                        'unit' => TblWidth::PERCENT,
                    ]);

                    foreach ($filas as $rowIdx => $fila) {
                        if (!is_array($fila) || empty($fila)) {
                            continue;
                        }
                        $table->addRow();
                        $anchoCelda = (int) floor(10000 / count($fila));
                        $esHeader = ($rowIdx === 0 && $conEncabezado);

                        foreach ($fila as $celda) {
                            $textoCelda = html_entity_decode(
                                self::interpolarTexto((string) $celda, $tokens, $plantilla, false),
                                ENT_QUOTES | ENT_HTML5,
                                'UTF-8'
                            );
                            $cellStyle = ['valign' => 'center'];
                            $cellFont = $fontStyle;

                            if ($esHeader) {
                                $cellStyle['bgColor'] = $colorAcento;
                                $cellFont['bold'] = true;
                                $cellFont['color'] = 'FFFFFF';
                            }

                            $cell = $table->addCell($anchoCelda, $cellStyle);
                            $cell->addText(
                                $textoCelda === '' ? ' ' : $textoCelda,
                                $cellFont,
                                ['alignment' => $alineacion, 'spaceAfter' => 0]
                            );
                        }
                    }

                    if ($margenAbajoMm > 0) {
                        $section->addText('', [], ['spaceBefore' => 0, 'spaceAfter' => $twips($margenAbajoMm)]);
                    }
                }
                break;

            case 'separador':
                $grosor = max(1, min(6, (int) ($bloque['grosor_px'] ?? 1)));
                $colorLinea = self::normalizarColorHexWord((string) ($bloque['color'] ?? '#D1D5DB'));
                $section->addText('', [], [
                    'spaceBefore' => $twips($margenArribaMm),
                    'spaceAfter' => $twips($margenAbajoMm),
                    'borderBottomSize' => $grosor * 4,
                    'borderBottomColor' => $colorLinea,
                ]);
                break;

            case 'espacio':
                $altoMm = max(2, min(120, (int) ($bloque['alto_mm'] ?? 10)));
                $section->addText('', [], ['spaceBefore' => $twips($altoMm), 'spaceAfter' => 0]);
                break;

            case 'firmas':
                self::renderizarFirmasPhpWord($section, $plantilla, $bloque);
                break;
        }
    }

    /**
     * Convierte HTML rico sanitizado e interpolado en párrafos/TextRuns de PhpWord conservando negritas, cursivas y subrayado.
     */
    private static function agregarHtmlRicoPhpWord(
        $section,
        string $html,
        array $baseFontStyle,
        array $paragraphStyle,
        array $mapa
    ): void {
        $limpio = self::sanitizarHtmlRico($html);
        if ($limpio === '') {
            return;
        }

        $limpio = preg_replace_callback('/\{\{\s*([a-zA-Z0-9_.-]+)\s*\}\}/', function ($coincidencia) use ($mapa) {
            $token = $coincidencia[1];

            return array_key_exists($token, $mapa) ? $mapa[$token] : '—';
        }, $limpio) ?? $limpio;

        // Normalizar saltos de bloque a líneas independientes
        $normalizado = preg_replace('/<\s*br\s*\/?>/i', "\n", $limpio) ?? $limpio;
        $normalizado = preg_replace('/<\s*\/\s*(p|div|li|tr)\s*>/i', "\n", $normalizado) ?? $normalizado;
        $normalizado = preg_replace('/<\s*li\b[^>]*>/i', '• ', $normalizado) ?? $normalizado;
        $normalizado = preg_replace('/<\s*(p|div|ul|ol|table|thead|tbody|tr|th|td|hr)\b[^>]*>/i', '', $normalizado) ?? $normalizado;
        $normalizado = preg_replace('/<\s*\/\s*(ul|ol|table|thead|tbody|th|td)\s*>/i', '', $normalizado) ?? $normalizado;

        $lineas = preg_split('/\r\n|\r|\n/', $normalizado) ?: [];

        foreach ($lineas as $linea) {
            if (trim(strip_tags($linea)) === '') {
                continue;
            }

            $textRun = $section->addTextRun($paragraphStyle);
            $partes = preg_split('/(<\/?(?:b|strong|i|em|u|s|span)\b[^>]*>)/i', $linea, -1, PREG_SPLIT_DELIM_CAPTURE);

            $boldDepth = !empty($baseFontStyle['bold']) ? 1 : 0;
            $italicDepth = !empty($baseFontStyle['italic']) ? 1 : 0;
            $underlineDepth = !empty($baseFontStyle['underline']) ? 1 : 0;
            $spanStack = [];

            foreach ($partes ?: [] as $parte) {
                if ($parte === '') {
                    continue;
                }

                if (preg_match('/^<\s*(b|strong)\b[^>]*>$/i', $parte)) {
                    $boldDepth++;
                    continue;
                }
                if (preg_match('/^<\s*\/\s*(b|strong)\s*>$/i', $parte)) {
                    $boldDepth = max(0, $boldDepth - 1);
                    continue;
                }
                if (preg_match('/^<\s*(i|em)\b[^>]*>$/i', $parte)) {
                    $italicDepth++;
                    continue;
                }
                if (preg_match('/^<\s*\/\s*(i|em)\s*>$/i', $parte)) {
                    $italicDepth = max(0, $italicDepth - 1);
                    continue;
                }
                if (preg_match('/^<\s*u\b[^>]*>$/i', $parte)) {
                    $underlineDepth++;
                    continue;
                }
                if (preg_match('/^<\s*\/\s*u\s*>$/i', $parte)) {
                    $underlineDepth = max(0, $underlineDepth - 1);
                    continue;
                }
                if (preg_match('/^<\s*span\b([^>]*)>$/i', $parte, $mSpan)) {
                    $spanStyle = [];
                    $attrs = $mSpan[1] ?? '';
                    if (preg_match('/font-weight\s*:\s*(bold|[6-9]00)/i', $attrs)) {
                        $spanStyle['bold'] = true;
                    }
                    if (preg_match('/font-style\s*:\s*italic/i', $attrs)) {
                        $spanStyle['italic'] = true;
                    }
                    if (preg_match('/text-decoration\s*:\s*underline/i', $attrs)) {
                        $spanStyle['underline'] = 'single';
                    }
                    if (preg_match('/font-size\s*:\s*(\d+(?:\.\d+)?)px/i', $attrs, $mPx)) {
                        $spanStyle['size'] = round(max(8, min(36, (float) $mPx[1])) * 0.75, 1);
                    }
                    if (preg_match('/\bcolor\s*:\s*(#[0-9a-fA-F]{6})/i', $attrs, $mCol)) {
                        $spanStyle['color'] = self::normalizarColorHexWord($mCol[1]);
                    }
                    $spanStack[] = $spanStyle;
                    continue;
                }
                if (preg_match('/^<\s*\/\s*span\s*>$/i', $parte)) {
                    array_pop($spanStack);
                    continue;
                }
                if (str_starts_with($parte, '<')) {
                    continue;
                }

                $textoPlano = html_entity_decode($parte, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $textoPlano = str_replace("\xc2\xa0", ' ', $textoPlano);
                if ($textoPlano === '') {
                    continue;
                }

                $runFont = $baseFontStyle;
                $runFont['bold'] = $boldDepth > 0;
                $runFont['italic'] = $italicDepth > 0;
                if ($underlineDepth > 0) {
                    $runFont['underline'] = 'single';
                } else {
                    unset($runFont['underline']);
                }

                foreach ($spanStack as $s) {
                    $runFont = array_merge($runFont, $s);
                }

                $textRun->addText($textoPlano, $runFont);
            }
        }
    }

    /**
     * Renderiza la tabla de firmas de la plantilla en PhpWord respetando estilos del bloque.
     */
    private static function renderizarFirmasPhpWord($section, PlantillaDocumento $plantilla, array $bloque = []): void
    {
        $firmas = $plantilla->firmasVisibles();
        if (empty($firmas)) {
            return;
        }

        $section->addTextBreak(2);

        $tamanoPx = max(8, min(36, (int) ($bloque['tamano_px'] ?? 11)));
        $tamanoPt = round($tamanoPx * 0.75, 1);
        $negrita = array_key_exists('negrita', $bloque) ? (bool) $bloque['negrita'] : true;
        $colorHex = self::normalizarColorHexWord((string) ($bloque['color'] ?? '#111827'));

        $tablaFirmas = $section->addTable([
            'borderSize' => 0,
            'borderColor' => 'FFFFFF',
            'width' => 5000,
            'unit' => TblWidth::PERCENT,
        ]);
        $tablaFirmas->addRow();

        $anchoCelda = (int) floor(10000 / count($firmas));
        foreach ($firmas as $firma) {
            $anchoLineaPct = max(30, min(100, (int) ($firma['ancho_linea_pct'] ?? 80)));
            $guiones = max(12, (int) round(30 * ($anchoLineaPct / 80)));

            $cell = $tablaFirmas->addCell($anchoCelda, ['valign' => 'top']);
            $cell->addText(
                str_repeat('_', $guiones),
                ['size' => $tamanoPt, 'color' => '374151'],
                ['alignment' => Jc::CENTER, 'spaceAfter' => 30]
            );
            if (filled($firma['nombre'] ?? null)) {
                $cell->addText(
                    (string) $firma['nombre'],
                    ['bold' => $negrita, 'size' => $tamanoPt, 'color' => $colorHex],
                    ['alignment' => Jc::CENTER, 'spaceAfter' => 20]
                );
            }
            if (filled($firma['cargo'] ?? null)) {
                $cell->addText(
                    (string) $firma['cargo'],
                    ['size' => max(7.5, round($tamanoPt - 0.8, 1)), 'color' => '4B5563'],
                    ['alignment' => Jc::CENTER, 'spaceAfter' => 15]
                );
            }
            if (filled($firma['subtitulo'] ?? null)) {
                $cell->addText(
                    (string) $firma['subtitulo'],
                    ['italic' => true, 'size' => max(7, round($tamanoPt - 1.2, 1)), 'color' => '6B7280'],
                    ['alignment' => Jc::CENTER, 'spaceAfter' => 0]
                );
            }
        }
    }

    /**
     * Crea una plantilla personalizada desde cero vinculada a una fuente de datos o en modo libre.
     */
    public static function crearPlantillaDesdeCero(
        string $modulo,
        string $nombre,
        string $fuenteClave,
        string $orientacion = 'portrait',
        ?string $descripcion = null
    ): PlantillaDocumento {
        $fuente = FuentesDatosReporteService::obtenerFuente($modulo, $fuenteClave)
            ?? FuentesDatosReporteService::obtenerFuente($modulo, 'ninguna');

        $fuenteClaveReal = (string) ($fuente['clave'] ?? 'ninguna');
        $orientacionValida = in_array($orientacion, ['portrait', 'landscape'], true) ? $orientacion : 'portrait';
        $nombreLimpio = trim($nombre) !== '' ? trim($nombre) : ($fuente['titulo'] ?? 'Reporte Personalizado');

        do {
            $codigo = 'custom_' . $modulo . '_' . time() . '_' . mt_rand(100, 999);
        } while (PlantillaDocumento::withTrashed()->where('codigo_pld', $codigo)->exists());

        $textoIntro = $fuenteClaveReal !== 'ninguna'
            ? 'Por medio del presente documento se presenta el reporte de ' . ($fuente['titulo'] ?? $nombreLimpio) . ' correspondiente al período {{periodo_consultado}}, generado en fecha {{fecha_emision}}.'
            : 'Documento correspondiente al período {{periodo_consultado}}, emitido institucionalmente en fecha {{fecha_emision}}.';

        $bloques = [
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
                'contenido' => $textoIntro,
            ],
        ];

        if ($fuenteClaveReal !== 'ninguna') {
            $bloques[] = [
                'id' => 'datos_bd',
                'tipo' => 'datos_bd',
                'etiqueta' => 'Tabla dinámica desde Base de Datos (' . ($fuente['titulo'] ?? $fuenteClaveReal) . ')',
                'visible' => true,
                'obligatorio' => true,
                'alineacion' => 'left',
                'offset_x_mm' => 0,
                'contenido' => '',
            ];
        } else {
            $bloques[] = [
                'id' => 'cuerpo_libre',
                'tipo' => 'parrafo',
                'etiqueta' => 'Cuerpo del documento',
                'visible' => true,
                'obligatorio' => false,
                'alineacion' => 'justify',
                'offset_x_mm' => 0,
                'contenido' => 'Redacte aquí el contenido principal del documento. Puede editar libremente este texto, incorporar subtítulos, párrafos adicionales o tablas personalizadas desde el constructor visual.',
            ];
        }

        $bloques[] = [
            'id' => 'firmas',
            'tipo' => 'firmas',
            'etiqueta' => 'Sección de firmas y sellos',
            'visible' => true,
            'obligatorio' => false,
            'alineacion' => 'center',
            'anclar_abajo' => false,
            'offset_x_mm' => 0,
            'contenido' => '',
        ];

        $subtituloModulo = match ($modulo) {
            'comedor' => 'Servicio de Alimentación Universitaria',
            'deportes' => 'Coordinación de Deportes y Recreación',
            'salud' => 'Departamento de Salud Integral',
            'psicologia' => 'Unidad de Atención y Orientación Psicológica',
            'becas' => 'Coordinación de Becas y Ayudas Estudiantiles',
            'transporte' => 'Coordinación de Transporte y Flota Vehicular',
            default => 'Dirección de Administración y Bienestar Estudiantil',
        };

        return PlantillaDocumento::create([
            'codigo_pld' => $codigo,
            'modulo_pld' => $modulo,
            'nombre_pld' => $nombreLimpio,
            'descripcion_pld' => filled($descripcion) ? trim($descripcion) : ($fuente['descripcion'] ?? null),
            'formatos_pld' => 'pdf,word',
            'orientacion_pld' => $orientacionValida,
            'titulo_documento_pld' => mb_strtoupper($nombreLimpio, 'UTF-8'),
            'subtitulo_documento_pld' => $subtituloModulo,
            'alineacion_titulo_pld' => 'center',
            'offset_titulo_x_mm_pld' => 0,
            'tamano_titulo_px_pld' => 16,
            'texto_intro_pld' => $textoIntro,
            'texto_cierre_pld' => 'Documento emitido el {{fecha_emision}} por {{emitido_por}}.',
            'bloques_json_pld' => $bloques,
            'firmas_json_pld' => [
                ['visible' => true, 'nombre' => 'Responsable del Área', 'cargo' => $subtituloModulo, 'subtitulo' => 'Elaborado por'],
                ['visible' => true, 'nombre' => 'Director(a) de Bienestar Estudiantil', 'cargo' => 'UPTP "Juan de Jesús Montilla"', 'subtitulo' => 'Visto Bueno'],
            ],
            'campos_bd_json_pld' => $fuente['tokens'] ?? [],
            'es_personalizada_pld' => true,
            'fuente_datos_pld' => $fuenteClaveReal,
            'columnas_fuente_json_pld' => FuentesDatosReporteService::configuracionColumnasInicial($fuente),
            'status_id' => 1,
        ]);
    }

    /**
     * Clona una plantilla existente como una nueva plantilla personalizada editable.
     */
    public static function duplicarPlantilla(PlantillaDocumento $origen, ?string $nuevoNombre = null): PlantillaDocumento
    {
        $modulo = (string) ($origen->modulo_pld ?: 'administracion');

        do {
            $codigo = 'custom_' . $modulo . '_' . time() . '_' . mt_rand(100, 999);
        } while (PlantillaDocumento::withTrashed()->where('codigo_pld', $codigo)->exists());

        $nombre = filled($nuevoNombre)
            ? trim($nuevoNombre)
            : ($origen->nombre_pld . ' (Copia)');

        $fuenteClave = $origen->fuente_datos_pld ?: 'ninguna';
        $fuente = FuentesDatosReporteService::obtenerFuente($modulo, $fuenteClave)
            ?? FuentesDatosReporteService::obtenerFuente($modulo, 'ninguna');

        $columnasConfig = is_array($origen->columnas_fuente_json_pld) && !empty($origen->columnas_fuente_json_pld)
            ? $origen->columnas_fuente_json_pld
            : FuentesDatosReporteService::configuracionColumnasInicial($fuente);

        return PlantillaDocumento::create([
            'codigo_pld' => $codigo,
            'modulo_pld' => $modulo,
            'nombre_pld' => $nombre,
            'descripcion_pld' => $origen->descripcion_pld,
            'formatos_pld' => $origen->formatos_pld ?: 'pdf,word',
            'orientacion_pld' => $origen->orientacion_pld ?: 'portrait',
            'titulo_documento_pld' => $origen->titulo_documento_pld,
            'subtitulo_documento_pld' => $origen->subtitulo_documento_pld,
            'alineacion_titulo_pld' => $origen->alineacion_titulo_pld ?: 'center',
            'offset_titulo_x_mm_pld' => (int) ($origen->offset_titulo_x_mm_pld ?? 0),
            'tamano_titulo_px_pld' => (int) ($origen->tamano_titulo_px_pld ?? 16),
            'texto_intro_pld' => $origen->texto_intro_pld,
            'texto_cierre_pld' => $origen->texto_cierre_pld,
            'bloques_json_pld' => $origen->bloquesNormalizados(),
            'firmas_json_pld' => $origen->firmas_json_pld ?? [],
            'campos_bd_json_pld' => $origen->campos_bd_json_pld ?? ($fuente['tokens'] ?? []),
            'es_personalizada_pld' => true,
            'fuente_datos_pld' => $fuenteClave,
            'columnas_fuente_json_pld' => $columnasConfig,
            'status_id' => 1,
        ]);
    }

    /**
     * Genera un PDF de vista previa con datos de ejemplo para la plantilla seleccionada.
     */
    public static function generarPdfMuestra(PlantillaDocumento $plantilla)
    {
        ini_set('memory_limit', '512M');
        set_time_limit(120);

        if ($plantilla->es_personalizada_pld) {
            $datos = FuentesDatosReporteService::obtenerDatosParaImpresion($plantilla, [], true);
            $data = array_merge($datos, [
                'formatoGlobal' => self::formatoGlobal(),
                'plantillaDoc' => $plantilla,
                'usarEjemplos' => true,
            ]);

            $pdf = Pdf::loadView('pdf.reporte_personalizado', $data);
            self::prepararPdf($pdf, $plantilla->codigo_pld, null, $plantilla->orientacion_pld ?: null);

            return $pdf->stream('Vista_Previa_' . $plantilla->codigo_pld . '.pdf');
        }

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
     * Emite un reporte PDF dinámico usando la fuente de datos y diseño de una plantilla personalizada.
     */
    public static function emitirPdfPersonalizado(
        PlantillaDocumento $plantilla,
        array $filtros = [],
        bool $descargar = false
    ) {
        ini_set('memory_limit', '512M');
        set_time_limit(120);

        $datos = FuentesDatosReporteService::obtenerDatosParaImpresion($plantilla, $filtros, false);

        $pdf = Pdf::loadView('pdf.reporte_personalizado', array_merge($datos, [
            'formatoGlobal' => self::formatoGlobal(),
            'plantillaDoc' => $plantilla,
            'usarEjemplos' => false,
        ]));

        self::prepararPdf($pdf, $plantilla->codigo_pld, null, $plantilla->orientacion_pld ?: null);

        $nombreArchivo = Str::slug($plantilla->nombre_pld ?: $plantilla->codigo_pld, '_')
            . '_' . now()->format('Ymd_His') . '.pdf';

        return $descargar ? $pdf->download($nombreArchivo) : $pdf->stream($nombreArchivo);
    }

    /**
     * Emite un documento Word (.docx) dinámico a partir de una plantilla personalizada y retorna su ruta temporal.
     */
    public static function emitirWordPersonalizado(PlantillaDocumento $plantilla, array $filtros = []): string
    {
        ini_set('memory_limit', '512M');
        set_time_limit(120);

        $datos = FuentesDatosReporteService::obtenerDatosParaImpresion($plantilla, $filtros, false);

        $phpWord = new PhpWord();
        $cfg = self::configurarPhpWord($phpWord, $plantilla->codigo_pld, $datos['tokensDoc'] ?? []);
        $section = $cfg['section'];
        $formato = $cfg['formato'];
        $colorAcento = self::normalizarColorHexWord($formato->color_acento_fig ?: '#991b1b');

        if (!empty($datos['tieneTabla']) && $plantilla->bloqueVisible('datos_bd')) {
            $columnas = $datos['columnasActivas'] ?? [];
            $filas = $datos['filas'] ?? [];
            $totales = $datos['totales'] ?? [];
            $mostrarIndice = (bool) ($datos['mostrarIndice'] ?? true);
            $mostrarTotales = (bool) ($datos['mostrarTotales'] ?? true);

            $totalColumnas = count($columnas) + ($mostrarIndice ? 1 : 0);
            if ($totalColumnas > 0) {
                $anchoIndice = $mostrarIndice ? 600 : 0;
                $anchoRestante = 10000 - $anchoIndice;
                $anchoCol = (int) floor($anchoRestante / max(1, count($columnas)));

                $table = $section->addTable([
                    'borderSize' => 6,
                    'borderColor' => 'D1D5DB',
                    'cellMargin' => 70,
                    'width' => 5000,
                    'unit' => TblWidth::PERCENT,
                ]);

                // Fila de encabezados
                $table->addRow(null, ['tblHeader' => true, 'cantSplit' => true]);
                if ($mostrarIndice) {
                    $cell = $table->addCell($anchoIndice, ['bgColor' => $colorAcento, 'valign' => 'center']);
                    $cell->addText('#', ['bold' => true, 'color' => 'FFFFFF', 'size' => 9], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
                }

                foreach ($columnas as $col) {
                    $cell = $table->addCell($anchoCol, ['bgColor' => $colorAcento, 'valign' => 'center']);
                    $cell->addText(
                        (string) ($col['etiqueta'] ?? $col['clave']),
                        ['bold' => true, 'color' => 'FFFFFF', 'size' => 9],
                        ['alignment' => self::mapearAlineacionWord($col['alineacion'] ?? 'left'), 'spaceAfter' => 0]
                    );
                }

                if (empty($filas)) {
                    $table->addRow();
                    $cellVacia = $table->addCell(10000, ['gridSpan' => $totalColumnas, 'valign' => 'center']);
                    $cellVacia->addText(
                        'Sin registros en el período seleccionado',
                        ['italic' => true, 'color' => '6B7280', 'size' => 9.5],
                        ['alignment' => Jc::CENTER, 'spaceAfter' => 0]
                    );
                } else {
                    foreach ($filas as $idx => $fila) {
                        $table->addRow(null, ['cantSplit' => true]);
                        $bgRow = ($idx % 2 === 1) ? 'F9FAFB' : 'FFFFFF';

                        if ($mostrarIndice) {
                            $cell = $table->addCell($anchoIndice, ['bgColor' => $bgRow, 'valign' => 'center']);
                            $cell->addText((string) ($idx + 1), ['color' => '374151', 'size' => 8.5], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
                        }

                        foreach ($columnas as $col) {
                            $cClave = $col['clave'];
                            $valor = (string) ($fila[$cClave] ?? '-');
                            $cell = $table->addCell($anchoCol, ['bgColor' => $bgRow, 'valign' => 'center']);
                            $cell->addText(
                                $valor === '' ? ' ' : $valor,
                                ['color' => '1F2937', 'size' => 8.5],
                                ['alignment' => self::mapearAlineacionWord($col['alineacion'] ?? 'left'), 'spaceAfter' => 0]
                            );
                        }
                    }

                    $haySumables = false;
                    foreach ($columnas as $col) {
                        if (!empty($col['sumable'])) {
                            $haySumables = true;
                            break;
                        }
                    }

                    if ($mostrarTotales && $haySumables) {
                        $table->addRow(null, ['cantSplit' => true]);
                        $etiquetaTotalColocada = false;

                        if ($mostrarIndice) {
                            $cell = $table->addCell($anchoIndice, ['bgColor' => 'F3F4F6', 'valign' => 'center']);
                            $cell->addText('TOTAL', ['bold' => true, 'color' => '111827', 'size' => 8.5], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
                            $etiquetaTotalColocada = true;
                        }

                        foreach ($columnas as $col) {
                            $cClave = $col['clave'];
                            $cell = $table->addCell($anchoCol, ['bgColor' => 'F3F4F6', 'valign' => 'center']);

                            if (!empty($col['sumable'])) {
                                $cell->addText(
                                    (string) ($totales[$cClave] ?? '0'),
                                    ['bold' => true, 'color' => '111827', 'size' => 8.5],
                                    ['alignment' => self::mapearAlineacionWord($col['alineacion'] ?? 'right'), 'spaceAfter' => 0]
                                );
                            } elseif (!$etiquetaTotalColocada) {
                                $cell->addText('TOTAL', ['bold' => true, 'color' => '111827', 'size' => 8.5], ['alignment' => Jc::START, 'spaceAfter' => 0]);
                                $etiquetaTotalColocada = true;
                            } else {
                                $cell->addText(' ', ['size' => 8.5], ['spaceAfter' => 0]);
                            }
                        }
                    }
                }
            }
        }

        self::cerrarPhpWord($section, $plantilla, $datos['tokensDoc'] ?? []);

        $tmpBase = tempnam(sys_get_temp_dir(), 'rep_custom_');
        $rutaDocx = $tmpBase . '.docx';
        @unlink($tmpBase);

        $writer = IOFactory::createWriter($phpWord, 'Word2007');
        $writer->save($rutaDocx);

        return $rutaDocx;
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
