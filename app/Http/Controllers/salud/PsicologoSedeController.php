<?php

namespace App\Http\Controllers\salud;

use App\Http\Controllers\Controller;
use App\Models\Bitacora as BitacoraModelo;
use App\Models\PsicologoSede;
use App\Models\Sede;
use App\Models\Usuario;
use App\Support\Auditoria\Bitacora;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PsicologoSedeController extends Controller
{
    public function index(Request $request)
    {
        $usuario = auth()->user();

        if (! $usuario || (! $usuario->esSuperAdmin() && ! $usuario->puede('psicologo_sede', 'ver'))) {
            abort(403, 'No tiene permisos para gestionar excepciones multisede de psicólogos.');
        }

        $buscar = trim((string) $request->input('buscar', ''));

        $query = Usuario::query()
            ->with(['persona.sede', 'sedesAutorizadas', 'roles'])
            ->whereHas('persona', fn ($q) => $q->where('status_id', 1))
            ->whereHas('roles', function ($q) {
                $q->whereRaw('LOWER(slug_rol) = ?', ['psicologo'])
                    ->orWhereRaw('LOWER(nombre_rol) LIKE ?', ['%psicolog%'])
                    ->orWhereRaw('LOWER(nombre_rol) LIKE ?', ['%psicólog%']);
            });

        if ($buscar !== '') {
            $termino = '%' . mb_strtolower($buscar, 'UTF-8') . '%';
            $query->where(function ($q) use ($termino) {
                $q->whereRaw('LOWER(username_use) LIKE ?', [$termino])
                    ->orWhereHas('persona', function ($sub) use ($termino) {
                        $sub->whereRaw('LOWER(cedula_per) LIKE ?', [$termino])
                            ->orWhereRaw('LOWER(nombres_per) LIKE ?', [$termino])
                            ->orWhereRaw('LOWER(apellidos_per) LIKE ?', [$termino])
                            ->orWhereRaw("LOWER(TRIM(CONCAT(COALESCE(nombres_per, ''), ' ', COALESCE(apellidos_per, '')))) LIKE ?", [$termino]);
                    });
            });
        }

        $psicologos = $query
            ->orderBy('id_use')
            ->paginate(15)
            ->withQueryString();

        $sedes = Sede::where('status_id', 1)
            ->orderBy('nombre_sed')
            ->get(['id_sed', 'nombre_sed', 'es_principal_sed']);

        $puedeEditar = $usuario->esSuperAdmin()
            || $usuario->puede('psicologo_sede', 'editar')
            || $usuario->puede('psicologo_sede', 'crear');

        return view('admin.psicologia.maestros.sedes_excepcion.index', compact(
            'psicologos',
            'sedes',
            'buscar',
            'puedeEditar'
        ));
    }

    public function update(Request $request, int $psicologo)
    {
        $usuario = auth()->user();

        if (
            ! $usuario
            || (! $usuario->esSuperAdmin() && ! $usuario->puede('psicologo_sede', 'editar') && ! $usuario->puede('psicologo_sede', 'crear'))
        ) {
            abort(403, 'No tiene permisos para actualizar excepciones multisede.');
        }

        $validated = $request->validate([
            'sedes'   => 'nullable|array',
            'sedes.*' => 'integer|exists:sede,id_sed',
        ]);

        $psicologoUsuario = Usuario::with('persona')->findOrFail($psicologo);
        $sedeBaseId = (int) ($psicologoUsuario->persona?->sed_id ?? 0);

        $sedesNuevas = collect($validated['sedes'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0 && $id !== $sedeBaseId)
            ->unique()
            ->values()
            ->all();

        $anteriores = PsicologoSede::where('psicologo_use_id', $psicologoUsuario->id_use)
            ->where('status_id', 1)
            ->pluck('sed_id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        DB::transaction(function () use ($psicologoUsuario, $sedesNuevas, $usuario) {
            foreach ($sedesNuevas as $sedeId) {
                $registro = PsicologoSede::withTrashed()->firstOrNew([
                    'psicologo_use_id' => $psicologoUsuario->id_use,
                    'sed_id'           => $sedeId,
                ]);

                $registro->status_id = 1;
                $registro->deleted_at = null;
                $registro->updated_id = $usuario->id_use;
                if (! $registro->exists) {
                    $registro->created_id = $usuario->id_use;
                }
                $registro->save();
            }

            $sobrantes = PsicologoSede::where('psicologo_use_id', $psicologoUsuario->id_use)
                ->when($sedesNuevas !== [], fn ($q) => $q->whereNotIn('sed_id', $sedesNuevas))
                ->get();

            foreach ($sobrantes as $sobrante) {
                $sobrante->status_id = 2;
                $sobrante->updated_id = $usuario->id_use;
                $sobrante->save();
                $sobrante->delete();
            }
        });

        Bitacora::registrar(
            'actualizar_sedes_excepcion_psicologo',
            'psicologia',
            'psicologo_sede',
            $psicologoUsuario->id_use,
            ['sedes_ids' => $anteriores],
            ['sedes_ids' => $sedesNuevas],
            BitacoraModelo::NIVEL_INFO,
            'Actualización de sedes adicionales por excepción para psicólogo'
        );

        return redirect()
            ->route('admin.psicologia.maestros.sedes_excepcion.index', $request->only('buscar'))
            ->with('success', 'Sedes adicionales del psicólogo actualizadas correctamente.');
    }
}
