<?php

namespace App\Http\Controllers;

use App\Models\Bienestar\TipoActividadBienestar;
use App\Models\Modulo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TipoActividadBienestarController extends Controller
{
    public function index(Request $request)
    {
        $buscar = trim((string) $request->input('q', ''));
        $modId = (string) $request->input('mod_id', '');

        $tipos = TipoActividadBienestar::query()
            ->with('modulo')
            ->when($buscar !== '', fn ($q) => $q->whereRaw('LOWER(nombre_tab) LIKE ?', ['%' . mb_strtolower($buscar) . '%']))
            ->when($modId !== '', fn ($q) => $q->where('mod_id', (int) $modId))
            ->orderBy('mod_id')
            ->orderBy('nombre_tab')
            ->paginate(12)
            ->withQueryString();

        $modulos = Modulo::query()
            ->where('status_id', 1)
            ->orderBy('nombre_mod')
            ->get(['id_mod', 'nombre_mod', 'key_mod']);

        return view('admin.maestros.tipos_actividad.index', compact('tipos', 'modulos', 'buscar', 'modId'));
    }

    public function store(Request $request)
    {
        $codigo = $this->normalizarCodigo($request->input('codigo_tab'), $request->input('nombre_tab'));
        $request->merge(['codigo_tab' => $codigo]);

        $datos = $this->validar($request);

        TipoActividadBienestar::create([
            'mod_id'     => (int) $datos['mod_id'],
            'nombre_tab' => trim($datos['nombre_tab']),
            'codigo_tab' => $datos['codigo_tab'],
            'status_id'  => 1,
        ]);

        return redirect()->route('admin.maestros.tipos_actividad.index')
            ->with('success', 'Tipo de actividad registrado correctamente.');
    }

    public function update(Request $request, TipoActividadBienestar $tipoActividad)
    {
        $codigo = $this->normalizarCodigo($request->input('codigo_tab'), $request->input('nombre_tab'));
        $request->merge(['codigo_tab' => $codigo]);

        $datos = $this->validar($request, $tipoActividad);

        $tipoActividad->update([
            'mod_id'     => (int) $datos['mod_id'],
            'nombre_tab' => trim($datos['nombre_tab']),
            'codigo_tab' => $datos['codigo_tab'],
        ]);

        return redirect()->route('admin.maestros.tipos_actividad.index')
            ->with('success', 'Tipo de actividad actualizado correctamente.');
    }

    public function destroy(TipoActividadBienestar $tipoActividad)
    {
        $tipoActividad->update(['status_id' => 2]);

        return redirect()->route('admin.maestros.tipos_actividad.index')
            ->with('success', 'Tipo de actividad desactivado.');
    }

    public function activar(TipoActividadBienestar $tipoActividad)
    {
        $tipoActividad->update(['status_id' => 1]);

        return redirect()->route('admin.maestros.tipos_actividad.index')
            ->with('success', 'Tipo de actividad activado.');
    }

    private function normalizarCodigo(?string $codigo, ?string $nombre): string
    {
        $base = trim((string) $codigo) !== '' ? $codigo : (string) $nombre;

        return Str::slug($base, '_');
    }

    private function validar(Request $request, ?TipoActividadBienestar $tipo = null): array
    {
        return $request->validate([
            'mod_id'     => ['required', 'integer', 'exists:modulo,id_mod'],
            'nombre_tab' => ['required', 'string', 'max:120'],
            'codigo_tab' => [
                'required',
                'string',
                'max:60',
                Rule::unique('tipo_actividad_bienestar', 'codigo_tab')
                    ->where(fn ($q) => $q->where('mod_id', (int) $request->input('mod_id')))
                    ->ignore($tipo?->id_tab, 'id_tab'),
            ],
        ], [
            'mod_id.required'     => 'Selecciona el módulo.',
            'nombre_tab.required' => 'El nombre es obligatorio.',
            'codigo_tab.unique'   => 'Ya existe un tipo de actividad con ese código en el módulo seleccionado.',
        ]);
    }
}
