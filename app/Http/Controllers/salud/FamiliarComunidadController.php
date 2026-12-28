<?php

namespace App\Http\Controllers\salud;

use App\Http\Controllers\Controller;
use App\Models\Bitacora as BitacoraModelo;
use App\Models\FamiliarComunidad;
use App\Support\Auditoria\Bitacora;
use App\Support\Sedes\SedeActiva;
use Illuminate\Http\Request;

class FamiliarComunidadController extends Controller
{
    public function index(Request $request)
    {
        $usuario = auth()->user();

        if (
            ! $usuario
            || (! $usuario->esSuperAdmin() && ! $usuario->esPsicologo() && ! $usuario->puede('familiares_comunidad', 'ver'))
        ) {
            abort(403, 'No tiene permisos para consultar los vínculos familiares de comunidad universitaria.');
        }

        $estado = (string) $request->input('estado', '');
        $buscar = trim((string) $request->input('buscar', ''));
        $sedeId = SedeActiva::id();

        $baseQuery = FamiliarComunidad::query()
            ->with([
                'familiar.sede',
                'familiar.condicionAtencion',
                'familiar.representantes',
                'titular.perfil',
                'titular.sede',
                'autorizadoPor.persona',
            ])
            ->where('status_id', 1)
            ->when($sedeId, function ($q, $sede) {
                $q->whereHas('familiar', fn ($sub) => $sub->where('sed_id', (int) $sede));
            });

        $statsConteos = (clone $baseQuery)
            ->selectRaw(
                "COUNT(*) AS todos,
                 COUNT(*) FILTER (WHERE estado_autorizacion_fco = ?) AS pendiente,
                 COUNT(*) FILTER (WHERE estado_autorizacion_fco = ?) AS autorizado,
                 COUNT(*) FILTER (WHERE estado_autorizacion_fco = ?) AS rechazado",
                [
                    FamiliarComunidad::ESTADO_PENDIENTE,
                    FamiliarComunidad::ESTADO_AUTORIZADO,
                    FamiliarComunidad::ESTADO_RECHAZADO,
                ]
            )
            ->first();

        $conteos = [
            'todos'      => (int) ($statsConteos->todos ?? 0),
            'pendiente'  => (int) ($statsConteos->pendiente ?? 0),
            'autorizado' => (int) ($statsConteos->autorizado ?? 0),
            'rechazado'  => (int) ($statsConteos->rechazado ?? 0),
        ];

        $query = clone $baseQuery;

        if (array_key_exists($estado, FamiliarComunidad::ESTADOS)) {
            $query->where('estado_autorizacion_fco', $estado);
        }

        if ($buscar !== '') {
            $termino = '%' . mb_strtolower($buscar, 'UTF-8') . '%';
            $query->where(function ($q) use ($termino) {
                $q->whereHas('familiar', function ($sub) use ($termino) {
                    $sub->whereRaw('LOWER(cedula_per) LIKE ?', [$termino])
                        ->orWhereRaw('LOWER(nombres_per) LIKE ?', [$termino])
                        ->orWhereRaw('LOWER(apellidos_per) LIKE ?', [$termino])
                        ->orWhereRaw("LOWER(TRIM(CONCAT(COALESCE(nombres_per, ''), ' ', COALESCE(apellidos_per, '')))) LIKE ?", [$termino]);
                })->orWhereHas('titular', function ($sub) use ($termino) {
                    $sub->whereRaw('LOWER(cedula_per) LIKE ?', [$termino])
                        ->orWhereRaw('LOWER(nombres_per) LIKE ?', [$termino])
                        ->orWhereRaw('LOWER(apellidos_per) LIKE ?', [$termino])
                        ->orWhereRaw("LOWER(TRIM(CONCAT(COALESCE(nombres_per, ''), ' ', COALESCE(apellidos_per, '')))) LIKE ?", [$termino]);
                });
            });
        }

        $familiares = $query
            ->orderByRaw("CASE WHEN estado_autorizacion_fco = 'pendiente' THEN 0 WHEN estado_autorizacion_fco = 'autorizado' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $puedeAutorizar = $usuario->esSuperAdmin()
            || $usuario->puede('familiares_comunidad', 'activar')
            || $usuario->puede('familiares_comunidad', 'editar');

        return view('admin.psicologia.maestros.familiares.index', compact(
            'familiares',
            'conteos',
            'estado',
            'buscar',
            'puedeAutorizar'
        ));
    }

    public function autorizar(Request $request, int $id)
    {
        $usuario = auth()->user();

        if (
            ! $usuario
            || (! $usuario->esSuperAdmin() && ! $usuario->puede('familiares_comunidad', 'activar') && ! $usuario->puede('familiares_comunidad', 'editar'))
        ) {
            abort(403, 'No tiene permisos para autorizar vínculos familiares.');
        }

        $validated = $request->validate([
            'observacion_fco' => 'nullable|string|max:1000',
        ]);

        $vinculo = FamiliarComunidad::with(['familiar', 'titular'])->findOrFail($id);
        $anteriores = $vinculo->toArray();

        $vinculo->fill([
            'estado_autorizacion_fco' => FamiliarComunidad::ESTADO_AUTORIZADO,
            'autorizado_por_use_id'   => $usuario->id_use,
            'autorizado_en_fco'       => now(),
            'observacion_fco'         => $validated['observacion_fco'] ?? $vinculo->observacion_fco,
        ])->save();

        Bitacora::registrar(
            'autorizar_familiar_comunidad',
            'psicologia',
            'familiar_comunidad',
            $vinculo->id_fco,
            $anteriores,
            $vinculo->fresh()->toArray(),
            BitacoraModelo::NIVEL_INFO,
            'Autorización de vínculo familiar de comunidad universitaria'
        );

        return redirect()
            ->route('admin.psicologia.maestros.familiares.index', $request->only(['estado', 'buscar']))
            ->with('success', 'Vínculo familiar autorizado correctamente.');
    }

    public function rechazar(Request $request, int $id)
    {
        $usuario = auth()->user();

        if (
            ! $usuario
            || (! $usuario->esSuperAdmin() && ! $usuario->puede('familiares_comunidad', 'activar') && ! $usuario->puede('familiares_comunidad', 'editar'))
        ) {
            abort(403, 'No tiene permisos para rechazar vínculos familiares.');
        }

        $validated = $request->validate([
            'observacion_fco' => 'required|string|min:3|max:1000',
        ], [
            'observacion_fco.required' => 'Debe indicar el motivo del rechazo del vínculo familiar.',
            'observacion_fco.min'      => 'El motivo del rechazo debe tener al menos 3 caracteres.',
        ]);

        $vinculo = FamiliarComunidad::with(['familiar', 'titular'])->findOrFail($id);
        $anteriores = $vinculo->toArray();

        $vinculo->fill([
            'estado_autorizacion_fco' => FamiliarComunidad::ESTADO_RECHAZADO,
            'autorizado_por_use_id'   => $usuario->id_use,
            'autorizado_en_fco'       => now(),
            'observacion_fco'         => $validated['observacion_fco'],
        ])->save();

        Bitacora::registrar(
            'rechazar_familiar_comunidad',
            'psicologia',
            'familiar_comunidad',
            $vinculo->id_fco,
            $anteriores,
            $vinculo->fresh()->toArray(),
            BitacoraModelo::NIVEL_ADVERTENCIA,
            'Rechazo de vínculo familiar de comunidad universitaria'
        );

        return redirect()
            ->route('admin.psicologia.maestros.familiares.index', $request->only(['estado', 'buscar']))
            ->with('success', 'Vínculo familiar marcado como rechazado.');
    }
}
