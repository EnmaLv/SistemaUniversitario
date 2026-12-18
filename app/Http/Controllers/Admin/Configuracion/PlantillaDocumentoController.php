<?php

namespace App\Http\Controllers\Admin\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\PlantillaDocumento;
use App\Services\FormatoDocumentoService;
use Illuminate\Http\Request;

class PlantillaDocumentoController extends Controller
{
    private const MODULOS_VALIDOS = [
        'administracion',
        'comedor',
        'salud',
        'deportes',
        'psicologia',
    ];

    public function indexModulo(Request $request, string $modulo)
    {
        $this->autorizarModulo($request, $modulo);

        $plantillas = FormatoDocumentoService::listarPorModulo($modulo);
        $formatoGlobal = FormatoDocumentoService::formatoGlobal();

        return view('admin.formatos_documentos.index', compact('plantillas', 'modulo', 'formatoGlobal'));
    }

    public function indexPsicologia(Request $request)
    {
        return $this->indexModulo($request, 'psicologia');
    }

    public function edit(Request $request, int $id)
    {
        $plantilla = PlantillaDocumento::findOrFail($id);

        $this->autorizarModulo($request, $plantilla->modulo_pld);

        $formatoGlobal = FormatoDocumentoService::formatoGlobal();

        return view('admin.formatos_documentos.edit', compact('plantilla', 'formatoGlobal'));
    }

    public function editPsicologia(Request $request, int $id)
    {
        $plantilla = PlantillaDocumento::findOrFail($id);

        if ($plantilla->modulo_pld !== 'psicologia') {
            abort(404);
        }

        $this->autorizarModulo($request, 'psicologia');

        $formatoGlobal = FormatoDocumentoService::formatoGlobal();

        return view('admin.formatos_documentos.edit', compact('plantilla', 'formatoGlobal'));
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

    private function guardarActualizacion(Request $request, PlantillaDocumento $plantilla)
    {
        $validated = $request->validate([
            'titulo_documento_pld'    => ['required', 'string', 'max:255'],
            'subtitulo_documento_pld' => ['nullable', 'string', 'max:255'],
            'alineacion_titulo_pld'   => ['required', 'in:left,center,right'],
            'offset_titulo_x_mm_pld'  => ['required', 'integer', 'min:-40', 'max:40'],
            'tamano_titulo_px_pld'    => ['required', 'integer', 'min:12', 'max:26'],
            'orientacion_pld'         => ['required', 'in:portrait,landscape'],
            'texto_intro_pld'         => ['nullable', 'string', 'max:5000'],
            'texto_cierre_pld'        => ['nullable', 'string', 'max:5000'],
            'bloques_json'            => ['nullable', 'string'],
            'firmas_json'             => ['nullable', 'string'],
        ]);

        $bloques = $this->sanitizarBloques(
            $validated['bloques_json'] ?? null,
            $validated['alineacion_titulo_pld'],
            (int) $validated['offset_titulo_x_mm_pld']
        );

        $firmas = $this->sanitizarFirmas($validated['firmas_json'] ?? null);

        $plantilla->fill([
            'titulo_documento_pld'    => trim($validated['titulo_documento_pld']),
            'subtitulo_documento_pld' => isset($validated['subtitulo_documento_pld']) ? trim((string) $validated['subtitulo_documento_pld']) : null,
            'alineacion_titulo_pld'   => $validated['alineacion_titulo_pld'],
            'offset_titulo_x_mm_pld'  => (int) $validated['offset_titulo_x_mm_pld'],
            'tamano_titulo_px_pld'    => (int) $validated['tamano_titulo_px_pld'],
            'orientacion_pld'         => $validated['orientacion_pld'],
            'texto_intro_pld'         => $validated['texto_intro_pld'] ?? '',
            'texto_cierre_pld'        => $validated['texto_cierre_pld'] ?? '',
            'bloques_json_pld'        => $bloques,
            'firmas_json_pld'         => $firmas,
        ]);

        $plantilla->save();

        return redirect()
            ->route($this->rutaEdit($plantilla), $plantilla->id_pld)
            ->with('success', 'Formato del documento actualizado correctamente.');
    }

    private function sanitizarBloques(?string $rawJson, string $alineacionTitulo, int $offsetTitulo): array
    {
        $decodificado = is_string($rawJson) && trim($rawJson) !== ''
            ? json_decode($rawJson, true)
            : null;

        if (! is_array($decodificado)) {
            $decodificado = [];
        }

        $tiposPermitidos = ['titulo', 'parrafo_intro', 'intro', 'datos_bd', 'parrafo', 'firmas'];
        $alineacionesPermitidas = ['left', 'center', 'right', 'justify'];

        $sanitizados = [];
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

            $offsetX = max(-40, min(40, (int) ($bloque['offset_x_mm'] ?? 0)));

            if ($tipo === 'datos_bd') {
                $tieneDatosBd = true;
                $sanitizados[] = [
                    'id'          => 'datos_bd',
                    'tipo'        => 'datos_bd',
                    'etiqueta'    => 'Contenido principal desde Base de Datos (Protegido)',
                    'visible'     => true,
                    'obligatorio' => true,
                    'alineacion'  => 'left',
                    'offset_x_mm' => 0,
                    'contenido'   => '',
                ];
                continue;
            }

            if ($tipo === 'titulo') {
                $sanitizados[] = [
                    'id'          => 'encabezado_titulo',
                    'tipo'        => 'titulo',
                    'etiqueta'    => 'Título y subtítulo del documento',
                    'visible'     => (bool) ($bloque['visible'] ?? true),
                    'obligatorio' => false,
                    'alineacion'  => in_array($alineacionTitulo, ['left', 'center', 'right'], true) ? $alineacionTitulo : 'center',
                    'offset_x_mm' => max(-40, min(40, $offsetTitulo)),
                    'contenido'   => '',
                ];
                continue;
            }

            if ($tipo === 'parrafo_intro') {
                $sanitizados[] = [
                    'id'          => 'intro',
                    'tipo'        => 'parrafo_intro',
                    'etiqueta'    => 'Párrafo introductorio',
                    'visible'     => (bool) ($bloque['visible'] ?? true),
                    'obligatorio' => false,
                    'alineacion'  => $alineacion,
                    'offset_x_mm' => $offsetX,
                    'contenido'   => '',
                ];
                continue;
            }

            if ($tipo === 'firmas') {
                $sanitizados[] = [
                    'id'          => 'firmas',
                    'tipo'        => 'firmas',
                    'etiqueta'    => 'Sección de firmas y sellos',
                    'visible'     => (bool) ($bloque['visible'] ?? true),
                    'obligatorio' => false,
                    'alineacion'  => 'center',
                    'offset_x_mm' => 0,
                    'contenido'   => '',
                ];
                continue;
            }

            $id = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) ($bloque['id'] ?? ('parrafo_' . $indice)));
            if ($id === '') {
                $id = 'parrafo_' . $indice;
            }

            $contenido = (string) ($bloque['contenido'] ?? ($bloque['texto'] ?? ''));

            $sanitizados[] = [
                'id'          => $id,
                'tipo'        => 'parrafo',
                'etiqueta'    => mb_substr(trim((string) ($bloque['etiqueta'] ?? 'Párrafo adicional')), 0, 120),
                'visible'     => (bool) ($bloque['visible'] ?? true),
                'obligatorio' => false,
                'alineacion'  => $alineacion,
                'offset_x_mm' => $offsetX,
                'contenido'   => mb_substr(trim($contenido), 0, 5000),
            ];
        }

        if (! $tieneDatosBd) {
            $sanitizados[] = [
                'id'          => 'datos_bd',
                'tipo'        => 'datos_bd',
                'etiqueta'    => 'Contenido principal desde Base de Datos (Protegido)',
                'visible'     => true,
                'obligatorio' => true,
                'alineacion'  => 'left',
                'offset_x_mm' => 0,
                'contenido'   => '',
            ];
        }

        return array_values($sanitizados);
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
                'visible'   => (bool) ($firma['visible'] ?? true),
                'nombre'    => mb_substr(trim((string) ($firma['nombre'] ?? '')), 0, 120),
                'cargo'     => mb_substr(trim((string) ($firma['cargo'] ?? '')), 0, 150),
                'subtitulo' => mb_substr(trim((string) ($firma['subtitulo'] ?? '')), 0, 120),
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

        if ($user->esSuperAdmin()) {
            return;
        }

        $rolesUsuario = $user->roles()
            ->get(['slug_rol', 'nombre_rol'])
            ->flatMap(fn ($rol) => [
                mb_strtolower((string) $rol->slug_rol),
                mb_strtolower((string) $rol->nombre_rol),
            ])
            ->filter()
            ->unique();

        $rolesFinalesNoOperativos = [
            'paciente',
            'estudiante',
            'comunidad',
            'estudiante externo',
            'estudiante-externo',
        ];

        $tieneSoloRolRestringido = $rolesUsuario->isEmpty()
            || $rolesUsuario->every(fn ($rol) => in_array($rol, $rolesFinalesNoOperativos, true));

        if ($tieneSoloRolRestringido) {
            abort(403, 'No tienes permisos operativos para gestionar formatos de documentos.');
        }
    }

    private function rutaEdit(PlantillaDocumento $plantilla): string
    {
        return $plantilla->modulo_pld === 'psicologia'
            ? 'admin.psicologia.maestros.formatos_documentos.edit'
            : 'admin.formatos_documentos.edit';
    }
}
