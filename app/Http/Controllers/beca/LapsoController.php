<?php

namespace App\Http\Controllers\beca;

use App\Http\Controllers\Controller;
use App\Models\Becas\Lapso;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LapsoController extends Controller
{
    public function index(Request $request)
    {
        $buscar = trim((string) $request->input('q', ''));

        $lapsos = Lapso::query()
            ->when($buscar !== '', fn ($q) => $q->whereRaw('LOWER(codigo_laa) LIKE ?', ['%' . mb_strtolower($buscar) . '%']))
            ->orderByDesc('es_actual_laa')
            ->orderByDesc('fecha_inicio_laa')
            ->paginate(10)
            ->withQueryString();

        return view('admin.maestros.lapsos.index', compact('lapsos', 'buscar'));
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);

        DB::transaction(function () use ($datos, $request) {
            $esActual = $request->boolean('es_actual_laa') || ! Lapso::where('es_actual_laa', true)->exists();

            if ($esActual) {
                Lapso::where('es_actual_laa', true)->update(['es_actual_laa' => false]);
            }

            Lapso::create([
                'codigo_laa'              => trim($datos['codigo_laa']),
                'fecha_inicio_laa'        => $datos['fecha_inicio_laa'],
                'fecha_fin_laa'           => $datos['fecha_fin_laa'],
                'es_actual_laa'           => $esActual,
                'permite_solicitudes_laa' => $request->boolean('permite_solicitudes_laa', true),
            ]);
        });

        return redirect()->route('admin.maestros.lapsos.index')
            ->with('success', 'Lapso académico registrado correctamente.');
    }

    public function update(Request $request, Lapso $lapso)
    {
        $datos = $this->validar($request, $lapso);

        DB::transaction(function () use ($datos, $request, $lapso) {
            $esActual = $request->boolean('es_actual_laa', (bool) $lapso->es_actual_laa);

            if ($esActual && ! $lapso->es_actual_laa) {
                Lapso::where('es_actual_laa', true)->update(['es_actual_laa' => false]);
            }

            $lapso->update([
                'codigo_laa'              => trim($datos['codigo_laa']),
                'fecha_inicio_laa'        => $datos['fecha_inicio_laa'],
                'fecha_fin_laa'           => $datos['fecha_fin_laa'],
                'es_actual_laa'           => $esActual,
                'permite_solicitudes_laa' => $request->boolean('permite_solicitudes_laa'),
            ]);
        });

        return redirect()->route('admin.maestros.lapsos.index')
            ->with('success', 'Lapso académico actualizado correctamente.');
    }

    public function activar(Lapso $lapso)
    {
        DB::transaction(function () use ($lapso) {
            Lapso::where('es_actual_laa', true)->update(['es_actual_laa' => false]);
            $lapso->update(['es_actual_laa' => true]);
        });

        return redirect()->route('admin.maestros.lapsos.index')
            ->with('success', 'Ahora el lapso activo del sistema es ' . $lapso->codigo_laa . '.');
    }

    public function avanzar(Request $request)
    {
        $request->validate([
            'codigo'       => 'required|string|max:20|unique:lapso_academico,codigo_laa',
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date|after_or_equal:fecha_inicio',
        ], [
            'codigo.required'          => 'El código del lapso es obligatorio.',
            'codigo.unique'            => 'Este código de lapso ya existe en el historial.',
            'fecha_inicio.required'    => 'La fecha de inicio es obligatoria.',
            'fecha_fin.required'       => 'La fecha de finalización es obligatoria.',
            'fecha_fin.after_or_equal' => 'La fecha de finalización debe ser igual o posterior a la fecha de inicio.',
        ]);

        DB::transaction(function () use ($request) {
            Lapso::where('es_actual_laa', true)->update(['es_actual_laa' => false]);

            Lapso::create([
                'codigo_laa'              => trim($request->codigo),
                'fecha_inicio_laa'        => $request->fecha_inicio,
                'fecha_fin_laa'           => $request->fecha_fin,
                'es_actual_laa'           => true,
                'permite_solicitudes_laa' => true,
            ]);
        });

        return redirect()->back()->with('success', 'El lapso académico ha sido avanzado exitosamente. Ahora el sistema opera bajo el lapso ' . $request->codigo . '.');
    }

    private function validar(Request $request, ?Lapso $lapso = null): array
    {
        $uniqueRule = 'unique:lapso_academico,codigo_laa' . ($lapso ? ',' . $lapso->id_laa . ',id_laa' : '');

        return $request->validate([
            'codigo_laa'              => ['required', 'string', 'max:20', $uniqueRule],
            'fecha_inicio_laa'        => ['required', 'date'],
            'fecha_fin_laa'           => ['required', 'date', 'after_or_equal:fecha_inicio_laa'],
            'permite_solicitudes_laa' => ['nullable', 'boolean'],
            'es_actual_laa'           => ['nullable', 'boolean'],
        ], [
            'codigo_laa.required'              => 'El código del lapso es obligatorio.',
            'codigo_laa.unique'                => 'Ya existe un lapso con ese código.',
            'fecha_inicio_laa.required'        => 'La fecha de inicio es obligatoria.',
            'fecha_fin_laa.required'           => 'La fecha de fin es obligatoria.',
            'fecha_fin_laa.after_or_equal'     => 'La fecha de fin debe ser igual o posterior a la de inicio.',
        ]);
    }
}
