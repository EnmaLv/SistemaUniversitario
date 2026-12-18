<?php

namespace App\Http\Controllers\Admin\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\FormatoImpresionGlobal;
use App\Services\FormatoDocumentoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class FormatoImpresionGlobalController extends Controller
{
    public function index(Request $request)
    {
        $this->autorizarAdministracion($request);

        $formato = FormatoImpresionGlobal::actual();

        return view('admin.configuracion.formato_impresion.index', compact('formato'));
    }

    public function update(Request $request)
    {
        $this->autorizarAdministracion($request);

        $formato = FormatoImpresionGlobal::actual();

        $validated = $request->validate([
            'modo_encabezado_fig'     => ['required', 'in:cintillo,membrete'],
            'linea1_membrete_fig'     => ['nullable', 'string', 'max:255'],
            'linea2_membrete_fig'     => ['nullable', 'string', 'max:255'],
            'linea3_membrete_fig'     => ['nullable', 'string', 'max:255'],
            'alto_encabezado_mm_fig'  => ['required', 'integer', 'min:12', 'max:35'],
            'modo_pie_fig'            => ['required', 'in:texto,imagen,ambos'],
            'pie_texto_fig'           => ['nullable', 'string', 'max:500'],
            'mostrar_paginacion_fig'  => ['nullable', 'boolean'],
            'tamano_papel_fig'        => ['required', 'in:letter,a4'],
            'margen_superior_mm_fig'  => ['required', 'integer', 'min:8', 'max:45'],
            'margen_inferior_mm_fig'  => ['required', 'integer', 'min:8', 'max:45'],
            'margen_izquierdo_mm_fig' => ['required', 'integer', 'min:8', 'max:35'],
            'margen_derecho_mm_fig'   => ['required', 'integer', 'min:8', 'max:35'],
            'color_acento_fig'        => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'fuente_fig'              => ['required', 'string', 'max:60'],
            'cintillo_file'           => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:3072'],
            'logo_izq_file'           => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:3072'],
            'logo_der_file'           => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:3072'],
            'pie_imagen_file'         => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:3072'],
        ], [
            'cintillo_file.mimes'   => 'El cintillo debe ser una imagen PNG o JPG válida.',
            'logo_izq_file.mimes'   => 'El logo izquierdo debe ser una imagen PNG o JPG válida.',
            'logo_der_file.mimes'   => 'El logo derecho debe ser una imagen PNG o JPG válida.',
            'pie_imagen_file.mimes' => 'La imagen del pie de página debe ser PNG o JPG.',
            'color_acento_fig.regex' => 'El color institucional debe tener formato hexadecimal (#RRGGBB).',
        ]);

        $formato->fill([
            'modo_encabezado_fig'     => $validated['modo_encabezado_fig'],
            'linea1_membrete_fig'     => $validated['linea1_membrete_fig'] ?? '',
            'linea2_membrete_fig'     => $validated['linea2_membrete_fig'] ?? '',
            'linea3_membrete_fig'     => $validated['linea3_membrete_fig'] ?? '',
            'alto_encabezado_mm_fig'  => (int) $validated['alto_encabezado_mm_fig'],
            'modo_pie_fig'            => $validated['modo_pie_fig'],
            'pie_texto_fig'           => $validated['pie_texto_fig'] ?? '',
            'mostrar_paginacion_fig'  => $request->boolean('mostrar_paginacion_fig'),
            'tamano_papel_fig'        => $validated['tamano_papel_fig'],
            'margen_superior_mm_fig'  => (int) $validated['margen_superior_mm_fig'],
            'margen_inferior_mm_fig'  => (int) $validated['margen_inferior_mm_fig'],
            'margen_izquierdo_mm_fig' => (int) $validated['margen_izquierdo_mm_fig'],
            'margen_derecho_mm_fig'   => (int) $validated['margen_derecho_mm_fig'],
            'color_acento_fig'        => strtoupper($validated['color_acento_fig']),
            'fuente_fig'              => $validated['fuente_fig'],
        ]);

        $imagenes = [
            'cintillo_file'   => ['columna' => 'cintillo_path_fig', 'prefijo' => 'cintillo'],
            'logo_izq_file'   => ['columna' => 'logo_izq_path_fig', 'prefijo' => 'logo_izq'],
            'logo_der_file'   => ['columna' => 'logo_der_path_fig', 'prefijo' => 'logo_der'],
            'pie_imagen_file' => ['columna' => 'pie_imagen_path_fig', 'prefijo' => 'pie'],
        ];

        $directorio = public_path('img/formatos');

        foreach ($imagenes as $input => $meta) {
            if (! $request->hasFile($input)) {
                continue;
            }

            if (! File::isDirectory($directorio)) {
                File::makeDirectory($directorio, 0755, true);
            }

            $archivo = $request->file($input);
            $extension = strtolower($archivo->getClientOriginalExtension() ?: 'png');
            $nombreArchivo = $meta['prefijo'] . '_' . time() . '_' . Str::lower(Str::random(6)) . '.' . $extension;
            $archivo->move($directorio, $nombreArchivo);

            $formato->{$meta['columna']} = 'img/formatos/' . $nombreArchivo;
        }

        $formato->save();

        return redirect()
            ->route('admin.configuracion.formato_impresion.index')
            ->with('success', 'Formato institucional de impresión actualizado correctamente.');
    }

    public function restaurar(Request $request)
    {
        $this->autorizarAdministracion($request);

        $formato = FormatoImpresionGlobal::actual();

        $formato->fill(FormatoImpresionGlobal::defaults());
        $formato->save();

        return redirect()
            ->route('admin.configuracion.formato_impresion.index')
            ->with('success', 'Formato institucional restaurado a los valores originales.');
    }

    public function previewPdf(Request $request)
    {
        $this->autorizarAdministracion($request);

        $plantilla = FormatoDocumentoService::obtenerPlantilla('compras_detalle');

        return FormatoDocumentoService::generarPdfMuestra($plantilla);
    }

    private function autorizarAdministracion(Request $request): void
    {
        $user = $request->user();

        if (! $user || (! $user->esSuperAdmin() && ! $user->tieneRol(['Administrador', 'administrador']))) {
            abort(403, 'Solo el área de Administración puede modificar el formato institucional global.');
        }
    }
}
