<?php

namespace App\Http\Controllers\Admin\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\PlantillaDocumento;
use App\Services\FormatoDocumentoService;
use App\Services\FuentesDatosReporteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PlantillaDocumentoController extends Controller
{
    private const MODULOS_VALIDOS = [
        'administracion',
        'comedor',
        'salud',
        'deportes',
        'psicologia',
        'becas',
        'transporte',
    ];

    public function indexModulo(Request $request, string $modulo)
    {
        $this->autorizarModulo($request, $modulo);

        $plantillas = FormatoDocumentoService::listarPorModulo($modulo);
        $formatoGlobal = FormatoDocumentoService::formatoGlobal();
        $fuentesModulo = FuentesDatosReporteService::catalogoPorModulo($modulo);

        return view('admin.formatos_documentos.index', compact('plantillas', 'modulo', 'formatoGlobal', 'fuentesModulo'));
    }

    public function indexPsicologia(Request $request)
    {
        return $this->indexModulo($request, 'psicologia');
    }

    public function store(Request $request, string $modulo)
    {
        $this->autorizarModulo($request, $modulo);

        $validated = $request->validate([
            'nombre_pld'      => ['required', 'string', 'max:180'],
            'fuente_datos_pld' => ['required', 'string', 'max:80'],
            'orientacion_pld' => ['required', 'in:portrait,landscape'],
            'descripcion_pld' => ['nullable', 'string', 'max:350'],
        ]);

        $fuente = FuentesDatosReporteService::obtenerFuente($modulo, $validated['fuente_datos_pld']);
        if (! $fuente) {
            return back()
                ->withInput()
                ->withErrors(['fuente_datos_pld' => 'La fuente de datos seleccionada no es válida para este módulo.'])
                ->with('error', 'La fuente de datos seleccionada no es válida para este módulo.');
        }

        $descripcion = isset($validated['descripcion_pld']) && trim((string) $validated['descripcion_pld']) !== ''
            ? trim((string) $validated['descripcion_pld'])
            : null;

        $nueva = FormatoDocumentoService::crearPlantillaDesdeCero(
            $modulo,
            trim($validated['nombre_pld']),
            $validated['fuente_datos_pld'],
            $validated['orientacion_pld'],
            $descripcion
        );

        return redirect()
            ->route($this->rutaEdit($nueva), $nueva->id_pld)
            ->with('success', 'Nuevo formato creado. Ahora puedes diseñarlo a tu gusto en la hoja.');
    }

    public function storePsicologia(Request $request)
    {
        return $this->store($request, 'psicologia');
    }

    public function edit(Request $request, int $id)
    {
        $plantilla = PlantillaDocumento::findOrFail($id);

        $this->autorizarModulo($request, $plantilla->modulo_pld);

        return $this->renderEdit($plantilla);
    }

    public function editPsicologia(Request $request, int $id)
    {
        $plantilla = PlantillaDocumento::findOrFail($id);

        if ($plantilla->modulo_pld !== 'psicologia') {
            abort(404);
        }

        $this->autorizarModulo($request, 'psicologia');

        return $this->renderEdit($plantilla);
    }

    private function renderEdit(PlantillaDocumento $plantilla)
    {
        $formatoGlobal = FormatoDocumentoService::formatoGlobal();
        $fuentesModulo = FuentesDatosReporteService::catalogoPorModulo($plantilla->modulo_pld);
        $fuenteActual = null;
        $configColumnas = null;

        if ($plantilla->es_personalizada_pld) {
            $fuenteActual = FuentesDatosReporteService::obtenerFuente(
                $plantilla->modulo_pld,
                $plantilla->fuente_datos_pld
            );
            $configColumnas = $fuenteActual
                ? FuentesDatosReporteService::normalizarConfiguracionColumnas(
                    $plantilla->columnas_fuente_json_pld,
                    $fuenteActual
                )
                : null;
        }

        return view('admin.formatos_documentos.edit', compact(
            'plantilla',
            'formatoGlobal',
            'fuentesModulo',
            'fuenteActual',
            'configColumnas'
        ));
    }

    public function update(Request $request, int $id)
    {
        $plantilla = PlantillaDocumento::findOrFail($id);

        $this->autorizarModulo($request, $plantilla->modulo_pld);

        return $this->guardarActualizacion($request, $plantilla);
    }

    public function updatePsicologia(Request $request, int $id)
    {
        $plantilla = PlantillaDocumento::findOrFail($id);

        if ($plantilla->modulo_pld !== 'psicologia') {
            abort(404);
        }

        $this->autorizarModulo($request, 'psicologia');

        return $this->guardarActualizacion($request, $plantilla);
    }

    public function restaurar(Request $request, int $id)
    {
        $plantilla = PlantillaDocumento::findOrFail($id);

        $this->autorizarModulo($request, $plantilla->modulo_pld);

        FormatoDocumentoService::restaurarPorDefecto($plantilla);

        return redirect()
            ->route($this->rutaEdit($plantilla), $plantilla->id_pld)
            ->with('success', 'La plantilla fue restaurada a su formato original.');
    }

    public function restaurarPsicologia(Request $request, int $id)
    {
        $plantilla = PlantillaDocumento::findOrFail($id);

        if ($plantilla->modulo_pld !== 'psicologia') {
            abort(404);
        }

        $this->autorizarModulo($request, 'psicologia');

        FormatoDocumentoService::restaurarPorDefecto($plantilla);

        return redirect()
            ->route('admin.psicologia.maestros.formatos_documentos.edit', $plantilla->id_pld)
            ->with('success', 'La plantilla clínica fue restaurada a su formato original.');
    }

    public function previewPdf(Request $request, int $id)
    {
        $plantilla = PlantillaDocumento::findOrFail($id);

        $this->autorizarModulo($request, $plantilla->modulo_pld);

        return FormatoDocumentoService::generarPdfMuestra($plantilla);
    }

    public function previewPdfPsicologia(Request $request, int $id)
    {
        $plantilla = PlantillaDocumento::findOrFail($id);

        if ($plantilla->modulo_pld !== 'psicologia') {
            abort(404);
        }

        $this->autorizarModulo($request, 'psicologia');

        return FormatoDocumentoService::generarPdfMuestra($plantilla);
    }

    public function duplicar(Request $request, int $id)
    {
        $plantilla = PlantillaDocumento::findOrFail($id);

        $this->autorizarModulo($request, $plantilla->modulo_pld);

        return $this->ejecutarDuplicado($plantilla);
    }

    public function duplicarPsicologia(Request $request, int $id)
    {
        $plantilla = PlantillaDocumento::findOrFail($id);

        if ($plantilla->modulo_pld !== 'psicologia') {
            abort(404);
        }

        $this->autorizarModulo($request, 'psicologia');

        return $this->ejecutarDuplicado($plantilla);
    }

    private function ejecutarDuplicado(PlantillaDocumento $plantilla)
    {
        $copia = FormatoDocumentoService::duplicarPlantilla($plantilla);

        return redirect()
            ->route($this->rutaEdit($copia), $copia->id_pld)
            ->with('success', 'Formato duplicado correctamente. Ya puedes editar tu copia.');
    }

    public function destroy(Request $request, int $id)
    {
        $plantilla = PlantillaDocumento::findOrFail($id);

        $this->autorizarModulo($request, $plantilla->modulo_pld);

        return $this->ejecutarEliminacion($plantilla);
    }

    public function destroyPsicologia(Request $request, int $id)
    {
        $plantilla = PlantillaDocumento::findOrFail($id);

        if ($plantilla->modulo_pld !== 'psicologia') {
            abort(404);
        }

        $this->autorizarModulo($request, 'psicologia');

        return $this->ejecutarEliminacion($plantilla);
    }

    private function ejecutarEliminacion(PlantillaDocumento $plantilla)
    {
        if (! $plantilla->es_personalizada_pld) {
            return back()->with('error', 'Los formatos base del sistema no pueden eliminarse (puedes restaurarlos a su diseño original).');
        }

        $modulo = $plantilla->modulo_pld;
        $plantilla->delete();

        return redirect()
            ->route(...$this->rutaIndexParams($modulo))
            ->with('success', 'Formato personalizado eliminado correctamente.');
    }

    public function emitir(Request $request, int $id)
    {
        $plantilla = PlantillaDocumento::findOrFail($id);

        $this->autorizarModulo($request, $plantilla->modulo_pld);

        return $this->ejecutarEmision($request, $plantilla);
    }

    public function emitirPsicologia(Request $request, int $id)
    {
        $plantilla = PlantillaDocumento::findOrFail($id);

        if ($plantilla->modulo_pld !== 'psicologia') {
            abort(404);
        }

        $this->autorizarModulo($request, 'psicologia');

        return $this->ejecutarEmision($request, $plantilla);
    }

    private function ejecutarEmision(Request $request, PlantillaDocumento $plantilla)
    {
        if (! $plantilla->es_personalizada_pld) {
            $rutaPreview = $plantilla->modulo_pld === 'psicologia'
                ? 'admin.psicologia.maestros.formatos_documentos.preview_pdf'
                : 'admin.formatos_documentos.preview_pdf';

            return redirect()->route($rutaPreview, $plantilla->id_pld);
        }

        $rangosPermitidos = ['este_mes', 'hoy', 'esta_semana', 'este_anio', 'todo', 'personalizado'];
        $rango = (string) $request->query('rango', 'este_mes');
        if (! in_array($rango, $rangosPermitidos, true)) {
            $rango = 'este_mes';
        }

        $filtros = [
            'rango'        => $rango,
            'fecha_desde'  => $request->query('fecha_desde'),
            'fecha_hasta'  => $request->query('fecha_hasta'),
            'filtro_extra' => $request->query('filtro_extra'),
            'buscar'       => $request->query('buscar'),
        ];

        $formato = strtolower((string) $request->query('formato', 'pdf'));

        if ($formato === 'word') {
            $path = FormatoDocumentoService::emitirWordPersonalizado($plantilla, $filtros);
            $nombreArchivo = (Str::slug((string) $plantilla->nombre_pld) ?: 'reporte') . '_' . date('Y-m-d') . '.docx';

            return response()->download($path, $nombreArchivo)->deleteFileAfterSend(true);
        }

        return FormatoDocumentoService::emitirPdfPersonalizado(
            $plantilla,
            $filtros,
            (bool) $request->boolean('descargar')
        );
    }

    private function guardarActualizacion(Request $request, PlantillaDocumento $plantilla)
    {
        $rules = [
            'titulo_documento_pld'    => ['required', 'string', 'max:255'],
            'subtitulo_documento_pld' => ['nullable', 'string', 'max:255'],
            'alineacion_titulo_pld'   => ['required', 'in:left,center,right'],
            'offset_titulo_x_mm_pld'  => ['required', 'integer', 'min:-45', 'max:45'],
            'tamano_titulo_px_pld'    => ['required', 'integer', 'min:8', 'max:36'],
            'orientacion_pld'         => ['required', 'in:portrait,landscape'],
            'texto_intro_pld'         => ['nullable', 'string', 'max:25000'],
            'texto_cierre_pld'        => ['nullable', 'string', 'max:25000'],
            'bloques_json'            => ['nullable', 'string'],
            'firmas_json'             => ['nullable', 'string'],
        ];

        if ($plantilla->es_personalizada_pld) {
            $rules['nombre_pld'] = ['nullable', 'string', 'max:180'];
            $rules['descripcion_pld'] = ['nullable', 'string', 'max:350'];
            $rules['fuente_datos_pld'] = ['nullable', 'string', 'max:80'];
            $rules['columnas_fuente_json'] = ['nullable', 'string'];
        }

        $validated = $request->validate($rules);

        $fuenteClave = $plantilla->fuente_datos_pld;
        if ($plantilla->es_personalizada_pld && isset($validated['fuente_datos_pld']) && trim((string) $validated['fuente_datos_pld']) !== '') {
            $candidata = trim((string) $validated['fuente_datos_pld']);
            if (FuentesDatosReporteService::obtenerFuente($plantilla->modulo_pld, $candidata)) {
                $fuenteClave = $candidata;
            }
        }

        $requiereDatosBd = ! ($plantilla->es_personalizada_pld && $fuenteClave === 'ninguna');

        $textoIntro  = $this->sanitizarContenidoHtml((string) ($validated['texto_intro_pld'] ?? ''));
        $textoCierre = $this->sanitizarContenidoHtml((string) ($validated['texto_cierre_pld'] ?? ''));

        $bloques = $this->sanitizarBloques(
            $validated['bloques_json'] ?? null,
            $validated['alineacion_titulo_pld'],
            (int) $validated['offset_titulo_x_mm_pld'],
            (int) $validated['tamano_titulo_px_pld'],
            $textoIntro,
            $textoCierre,
            $requiereDatosBd
        );

        foreach ($bloques as $bloque) {
            if (($bloque['tipo'] ?? '') === 'parrafo_intro') {
                $textoIntro = (string) ($bloque['contenido'] ?? $textoIntro);
            } elseif (($bloque['tipo'] ?? '') === 'parrafo_cierre') {
                $textoCierre = (string) ($bloque['contenido'] ?? $textoCierre);
            }
        }

        $firmas = $this->sanitizarFirmas($validated['firmas_json'] ?? null);

        $datosActualizar = [
            'titulo_documento_pld'    => trim($validated['titulo_documento_pld']),
            'subtitulo_documento_pld' => isset($validated['subtitulo_documento_pld']) ? trim((string) $validated['subtitulo_documento_pld']) : null,
            'alineacion_titulo_pld'   => $validated['alineacion_titulo_pld'],
            'offset_titulo_x_mm_pld'  => (int) $validated['offset_titulo_x_mm_pld'],
            'tamano_titulo_px_pld'    => (int) $validated['tamano_titulo_px_pld'],
            'orientacion_pld'         => $validated['orientacion_pld'],
            'texto_intro_pld'         => $textoIntro,
            'texto_cierre_pld'        => $textoCierre,
            'bloques_json_pld'        => $bloques,
            'firmas_json_pld'         => $firmas,
        ];

        if ($plantilla->es_personalizada_pld) {
            if (isset($validated['nombre_pld']) && trim((string) $validated['nombre_pld']) !== '') {
                $datosActualizar['nombre_pld'] = trim((string) $validated['nombre_pld']);
            }
            if (array_key_exists('descripcion_pld', $validated)) {
                $desc = trim((string) ($validated['descripcion_pld'] ?? ''));
                $datosActualizar['descripcion_pld'] = $desc !== '' ? $desc : null;
            }

            $fuenteObj = FuentesDatosReporteService::obtenerFuente($plantilla->modulo_pld, $fuenteClave);
            if ($fuenteObj) {
                $datosActualizar['fuente_datos_pld'] = $fuenteClave;

                $rawCols = null;
                if (isset($validated['columnas_fuente_json']) && is_string($validated['columnas_fuente_json']) && trim($validated['columnas_fuente_json']) !== '') {
                    $decodificada = json_decode($validated['columnas_fuente_json'], true);
                    if (is_array($decodificada)) {
                        $rawCols = $decodificada;
                    }
                } elseif ($fuenteClave === $plantilla->fuente_datos_pld && is_array($plantilla->columnas_fuente_json_pld)) {
                    $rawCols = $plantilla->columnas_fuente_json_pld;
                }

                $datosActualizar['columnas_fuente_json_pld'] = FuentesDatosReporteService::normalizarConfiguracionColumnas($rawCols, $fuenteObj);

                if ($fuenteClave !== $plantilla->fuente_datos_pld && isset($fuenteObj['tokens']) && is_array($fuenteObj['tokens'])) {
                    $datosActualizar['campos_bd_json_pld'] = $fuenteObj['tokens'];
                }
            }
        }

        $plantilla->fill($datosActualizar);

        $plantilla->save();

        return redirect()
            ->route($this->rutaEdit($plantilla), $plantilla->id_pld)
            ->with('success', 'Formato del documento actualizado correctamente.');
    }

    private function sanitizarBloques(
        ?string $rawJson,
        string $alineacionTitulo,
        int $offsetTitulo,
        int $tamanoTitulo = 18,
        string $textoIntroFallback = '',
        string $textoCierreFallback = '',
        bool $requiereDatosBd = true
    ): array {
        $decodificado = is_string($rawJson) && trim($rawJson) !== ''
            ? json_decode($rawJson, true)
            : null;

        if (! is_array($decodificado)) {
            $decodificado = [];
        }

        $tiposPermitidos = [
            'titulo',
            'parrafo_intro',
            'intro',
            'datos_bd',
            'parrafo',
            'subtitulo_seccion',
            'tabla_custom',
            'separador',
            'espacio',
            'parrafo_cierre',
            'firmas',
        ];
        $alineacionesPermitidas = ['left', 'center', 'right', 'justify'];
        $fuentesPermitidas      = ['', 'Helvetica', 'Times New Roman', 'DejaVu Sans', 'Courier'];
        $estilosLineaPermitidos = ['solid', 'dashed', 'dotted'];

        $sanitizados  = [];
        $tieneDatosBd = false;

        foreach ($decodificado as $indice => $bloque) {
            if (! is_array($bloque)) {
                continue;
            }

            $tipo = (string) ($bloque['tipo'] ?? '');
            if (! in_array($tipo, $tiposPermitidos, true)) {
                continue;
            }

            if ($tipo === 'intro') {
                $tipo = 'parrafo_intro';
            }

            $alineacion = (string) ($bloque['alineacion'] ?? 'left');
            if (! in_array($alineacion, $alineacionesPermitidas, true)) {
                $alineacion = 'left';
            }

            $fuente = (string) ($bloque['fuente'] ?? '');
            if (! in_array($fuente, $fuentesPermitidas, true)) {
                $fuente = '';
            }

            $estiloLinea = (string) ($bloque['estilo_linea'] ?? 'solid');
            if (! in_array($estiloLinea, $estilosLineaPermitidos, true)) {
                $estiloLinea = 'solid';
            }

            $color = $this->sanitizarHexColor((string) ($bloque['color'] ?? ''), '#1f2937');
            $fondo = $this->sanitizarHexColor((string) ($bloque['fondo'] ?? ''), '');

            $offsetX        = max(-45, min(45, (int) ($bloque['offset_x_mm'] ?? 0)));
            $anchoPct       = max(30, min(100, (int) ($bloque['ancho_pct'] ?? 100)));
            $margenArriba   = max(0, min(120, (int) ($bloque['margen_arriba_mm'] ?? 0)));
            $margenAbajo    = max(0, min(80, (int) ($bloque['margen_abajo_mm'] ?? 3)));
            $tamanoPx       = max(8, min(36, (int) ($bloque['tamano_px'] ?? ($tipo === 'titulo' ? $tamanoTitulo : 12))));
            $interlineado   = round(max(1.0, min(2.5, (float) ($bloque['interlineado'] ?? 1.45))), 2);
            $anclarAbajo    = (bool) ($bloque['anclar_abajo'] ?? false);
            $altoMm         = max(2, min(120, (int) ($bloque['alto_mm'] ?? 10)));
            $grosorPx       = max(1, min(6, (int) ($bloque['grosor_px'] ?? 1)));
            $negrita        = (bool) ($bloque['negrita'] ?? false);
            $cursiva        = (bool) ($bloque['cursiva'] ?? false);
            $subrayado      = (bool) ($bloque['subrayado'] ?? false);
            $visible        = (bool) ($bloque['visible'] ?? true);

            $contenidoBruto = array_key_exists('contenido', $bloque)
                ? (string) $bloque['contenido']
                : (string) ($bloque['texto'] ?? '');
            $contenido = $this->sanitizarContenidoHtml($contenidoBruto);

            $base = [
                'id'               => '',
                'tipo'             => $tipo,
                'etiqueta'         => mb_substr(trim((string) ($bloque['etiqueta'] ?? '')), 0, 120),
                'visible'          => $visible,
                'obligatorio'      => false,
                'alineacion'       => $alineacion,
                'offset_x_mm'      => $offsetX,
                'ancho_pct'        => $anchoPct,
                'margen_arriba_mm' => $margenArriba,
                'margen_abajo_mm'  => $margenAbajo,
                'tamano_px'        => $tamanoPx,
                'fuente'           => $fuente,
                'negrita'          => $negrita,
                'cursiva'          => $cursiva,
                'subrayado'        => $subrayado,
                'color'            => $color,
                'fondo'            => $fondo,
                'interlineado'     => $interlineado,
                'anclar_abajo'     => $anclarAbajo,
                'alto_mm'          => $altoMm,
                'estilo_linea'     => $estiloLinea,
                'grosor_px'        => $grosorPx,
                'contenido'        => $contenido,
            ];

            if ($tipo === 'datos_bd') {
                if (! $requiereDatosBd) {
                    continue;
                }
                $tieneDatosBd = true;
                $base['id']          = 'datos_bd';
                $base['etiqueta']    = 'Contenido principal desde Base de Datos (Protegido)';
                $base['visible']     = true;
                $base['obligatorio'] = true;
                $base['contenido']   = '';
                $sanitizados[]       = $base;
                continue;
            }

            if ($tipo === 'titulo') {
                $base['id']          = 'encabezado_titulo';
                $base['etiqueta']    = $base['etiqueta'] !== '' ? $base['etiqueta'] : 'Título y subtítulo del documento';
                $base['alineacion']  = in_array($alineacionTitulo, ['left', 'center', 'right'], true) ? $alineacionTitulo : 'center';
                $base['offset_x_mm'] = max(-45, min(45, $offsetTitulo));
                $base['tamano_px']   = max(8, min(36, $tamanoTitulo));
                $base['contenido']   = '';
                $sanitizados[]       = $base;
                continue;
            }

            if ($tipo === 'parrafo_intro') {
                $base['id']        = 'intro';
                $base['etiqueta']  = $base['etiqueta'] !== '' ? $base['etiqueta'] : 'Párrafo introductorio';
                $base['contenido'] = array_key_exists('contenido', $bloque) ? $contenido : $textoIntroFallback;
                $sanitizados[]     = $base;
                continue;
            }

            if ($tipo === 'parrafo_cierre') {
                $base['id']        = 'cierre';
                $base['etiqueta']  = $base['etiqueta'] !== '' ? $base['etiqueta'] : 'Párrafo de cierre';
                $base['contenido'] = array_key_exists('contenido', $bloque) ? $contenido : $textoCierreFallback;
                $sanitizados[]     = $base;
                continue;
            }

            if ($tipo === 'firmas') {
                $base['id']        = 'firmas';
                $base['etiqueta']  = $base['etiqueta'] !== '' ? $base['etiqueta'] : 'Sección de firmas y sellos';
                $base['contenido'] = '';
                $sanitizados[]     = $base;
                continue;
            }

            $id = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) ($bloque['id'] ?? ('blk_' . $tipo . '_' . $indice)));
            if ($id === '') {
                $id = 'blk_' . $tipo . '_' . $indice;
            }

            $etiquetasDefecto = [
                'parrafo'           => 'Párrafo / Cláusula adicional',
                'subtitulo_seccion' => 'Subtítulo de sección',
                'tabla_custom'      => 'Tabla personalizada',
                'separador'         => 'Línea divisoria',
                'espacio'           => 'Espacio en blanco',
            ];

            $base['id']       = $id;
            $base['etiqueta'] = $base['etiqueta'] !== '' ? $base['etiqueta'] : ($etiquetasDefecto[$tipo] ?? 'Bloque personalizado');

            if ($tipo === 'tabla_custom') {
                $base['contenido'] = '';
                $base['tabla']     = $this->sanitizarTablaCustom($bloque['tabla'] ?? null);
            } elseif ($tipo === 'separador' || $tipo === 'espacio') {
                $base['contenido'] = '';
            }

            $sanitizados[] = $base;
        }

        if ($requiereDatosBd && ! $tieneDatosBd) {
            $sanitizados[] = [
                'id'               => 'datos_bd',
                'tipo'             => 'datos_bd',
                'etiqueta'         => 'Contenido principal desde Base de Datos (Protegido)',
                'visible'          => true,
                'obligatorio'      => true,
                'alineacion'       => 'left',
                'offset_x_mm'      => 0,
                'ancho_pct'        => 100,
                'margen_arriba_mm' => 0,
                'margen_abajo_mm'  => 3,
                'tamano_px'        => 11,
                'fuente'           => '',
                'negrita'          => false,
                'cursiva'          => false,
                'subrayado'        => false,
                'color'            => '#1f2937',
                'fondo'            => '',
                'interlineado'     => 1.45,
                'anclar_abajo'     => false,
                'alto_mm'          => 10,
                'estilo_linea'     => 'solid',
                'grosor_px'        => 1,
                'contenido'        => '',
            ];
        }

        return array_values($sanitizados);
    }

    private function sanitizarTablaCustom(mixed $rawTabla): array
    {
        $encabezado = is_array($rawTabla) ? (bool) ($rawTabla['encabezado'] ?? true) : true;
        $filasRaw   = is_array($rawTabla) && isset($rawTabla['filas']) && is_array($rawTabla['filas'])
            ? $rawTabla['filas']
            : [];

        $filasLimpias = [];
        foreach (array_slice($filasRaw, 0, 15) as $fila) {
            if (! is_array($fila)) {
                continue;
            }
            $celdas = [];
            foreach (array_slice($fila, 0, 6) as $celda) {
                $texto = strip_tags((string) $celda);
                $celdas[] = mb_substr(trim($texto), 0, 500);
            }
            if (! empty($celdas)) {
                $filasLimpias[] = $celdas;
            }
        }

        if (empty($filasLimpias)) {
            $filasLimpias = [
                ['Columna 1', 'Columna 2'],
                ['Dato 1', 'Dato 2'],
            ];
        } else {
            $numCols = max(1, min(6, max(array_map('count', $filasLimpias))));
            $filasLimpias = array_map(function (array $fila) use ($numCols) {
                return array_pad(array_slice($fila, 0, $numCols), $numCols, '');
            }, $filasLimpias);
        }

        return [
            'encabezado' => $encabezado,
            'filas'      => $filasLimpias,
        ];
    }

    private function sanitizarContenidoHtml(string $html): string
    {
        $html = mb_substr(trim($html), 0, 25000);
        if ($html === '') {
            return '';
        }

        if (method_exists(FormatoDocumentoService::class, 'sanitizarHtmlRico')) {
            return FormatoDocumentoService::sanitizarHtmlRico($html);
        }

        $limpio = strip_tags($html, '<b><strong><i><em><u><s><span><p><div><br><ul><ol><li><table><thead><tbody><tr><th><td><hr>');
        $limpio = preg_replace('/\son\w+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/iu', '', $limpio) ?? $limpio;
        $limpio = preg_replace('/javascript\s*:/iu', '', $limpio) ?? $limpio;

        return trim($limpio);
    }

    private function sanitizarHexColor(string $valor, string $default): string
    {
        $valor = trim($valor);
        if ($valor === '') {
            return $default;
        }
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $valor)) {
            return strtolower($valor);
        }
        if (preg_match('/^#([0-9a-fA-F])([0-9a-fA-F])([0-9a-fA-F])$/', $valor, $m)) {
            return strtolower('#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3]);
        }

        return $default;
    }

    private function sanitizarFirmas(?string $rawJson): array
    {
        $decodificado = is_string($rawJson) && trim($rawJson) !== ''
            ? json_decode($rawJson, true)
            : null;

        if (! is_array($decodificado)) {
            return [];
        }

        $firmas = [];
        foreach (array_slice($decodificado, 0, 4) as $firma) {
            if (! is_array($firma)) {
                continue;
            }

            $firmas[] = [
                'visible'         => (bool) ($firma['visible'] ?? true),
                'nombre'          => mb_substr(trim((string) ($firma['nombre'] ?? '')), 0, 120),
                'cargo'           => mb_substr(trim((string) ($firma['cargo'] ?? '')), 0, 150),
                'subtitulo'       => mb_substr(trim((string) ($firma['subtitulo'] ?? '')), 0, 120),
                'ancho_linea_pct' => max(40, min(100, (int) ($firma['ancho_linea_pct'] ?? 80))),
            ];
        }

        return $firmas;
    }

    private function autorizarModulo(Request $request, string $modulo): void
    {
        if (! in_array($modulo, self::MODULOS_VALIDOS, true)) {
            abort(404);
        }

        $user = $request->user();

        if (! $user) {
            abort(403);
        }

        if ($modulo === 'psicologia') {
            if (! $user->tieneRol('psicologo')) {
                abort(403, 'Solo los psicólogos pueden gestionar los formatos clínicos de Psicología.');
            }

            return;
        }

        if ($user->esSuperAdmin() || $user->tieneRol([
            'Administrador',
            'administrador',
            'Secretaria',
            'secretaria',
            'Secretaria De Bienestar',
            'secretaria-de-bienestar',
        ])) {
            return;
        }

        if ($user instanceof \App\Models\Usuario) {
            $user->loadMissing('roles');
            $rolesColeccion = $user->roles;
        } else {
            $rolesColeccion = $user->roles()->get(['id_rol', 'slug_rol', 'nombre_rol']);
        }

        $rolesUsuario = $rolesColeccion
            ->flatMap(fn ($rol) => [
                mb_strtolower((string) $rol->slug_rol),
                mb_strtolower((string) $rol->nombre_rol),
            ])
            ->filter()
            ->unique();

        $rolesFinalesNoOperativos = [
            'paciente',
            'estudiante',
            'becario',
            'comunidad',
            'estudiante externo',
            'estudiante-externo',
        ];

        $tieneSoloRolRestringido = $rolesUsuario->isEmpty()
            || $rolesUsuario->every(fn ($rol) => in_array($rol, $rolesFinalesNoOperativos, true));

        if ($tieneSoloRolRestringido) {
            abort(403, 'No tienes permisos operativos para gestionar formatos de documentos.');
        }

        $permisosPorModulo = [
            'becas'      => ['beneficios', 'preguntas', 'criterios', 'jornada', 'solicitud', 'becas', 'solicitudes_becas', 'beneficios_becas'],
            'transporte' => ['bus_marcas', 'bus_modelos', 'bus_tipo_combustibles', 'bus_vehiculos', 'bus_rutas', 'bus_paradas', 'bus_viajes', 'bus_mantenimientos', 'bus_carga_combustibles'],
        ];

        $clavesModuloDb = [
            'becas'      => ['beca', 'becas'],
            'transporte' => ['transporte'],
        ];

        if (isset($permisosPorModulo[$modulo])) {
            $tienePermiso = $user->puedeAlguna($permisosPorModulo[$modulo], 'ver');
            $rolIds = $rolesColeccion->pluck('id_rol')->filter()->all();
            $tieneModuloRol = ! empty($rolIds) && DB::table('rol_modulo')
                ->join('modulo', 'modulo.id_mod', '=', 'rol_modulo.mod_id')
                ->whereIn('rol_modulo.rol_id', $rolIds)
                ->whereIn('modulo.key_mod', $clavesModuloDb[$modulo] ?? [$modulo])
                ->exists();

            if (! $tienePermiso && ! $tieneModuloRol) {
                abort(403, 'No tienes permisos operativos para gestionar los formatos de este módulo.');
            }
        }
    }

    private function rutaEdit(PlantillaDocumento $plantilla): string
    {
        return $plantilla->modulo_pld === 'psicologia'
            ? 'admin.psicologia.maestros.formatos_documentos.edit'
            : 'admin.formatos_documentos.edit';
    }

    private function rutaIndexParams(string $modulo): array
    {
        return $modulo === 'psicologia'
            ? ['admin.psicologia.maestros.formatos_documentos.index']
            : ['admin.formatos_documentos.modulo', $modulo];
    }
}
