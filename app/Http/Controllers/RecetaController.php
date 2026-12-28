<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\Receta;
use App\Models\RecetaIngrediente;
use App\Models\TipoProducto;
use App\Models\Unidad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RecetaController extends Controller
{
    private function productosAlimento()
    {
        return Producto::activos()
            ->whereIn('id_pdt', TipoProducto::idsProductosDeTipo(TipoProducto::ALIMENTO))
            ->orderBy('nombre_pdt')
            ->get();
    }

    public function index(Request $request)
    {
        $buscar = $request->input('buscar');
        $estado = $request->input('estado', 1);

        $query = Receta::with(['recetaIngredientes.producto', 'recetaIngredientes.unidad']);

        if ($buscar) {
            $query->where(function ($q) use ($buscar) {
                $q->where('nombre_rct', 'like', "%{$buscar}%")
                    ->orWhere('descripcion_rct', 'like', "%{$buscar}%")
                    ->orWhereHas('recetaIngredientes.producto', function ($pq) use ($buscar) {
                        $pq->where('nombre_pdt', 'like', "%{$buscar}%");
                    });
            });
        }

        if ($estado !== null && $estado !== '') {
            $query->where('status_id', (int) $estado === 1 ? Receta::STATUS_ACTIVO : Receta::STATUS_INACTIVO);
        } else {
            $query->where('status_id', Receta::STATUS_ACTIVO);
        }

        $recetas = $query->orderBy('id_rct', 'desc')->paginate(10)->withQueryString();

        return view('admin.maestros.recetas.index', compact('recetas', 'buscar', 'estado'));
    }

    public function create()
    {
        $productos = $this->productosAlimento();
        $unidades = Cache::remember('catalogo.unidades_medida', 600, fn () => Unidad::orderBy('nombre_unm')->get());

        return view('admin.maestros.recetas.create', compact('productos', 'unidades'));
    }

    public function store(Request $request)
    {
        $idsAlimento = TipoProducto::idsProductosDeTipo(TipoProducto::ALIMENTO);

        $validated = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:255',
                'unique:receta,nombre_rct',
            ],
            'descripcion' => 'nullable|string',
            'producto_id' => 'required|array|min:1',
            'producto_id.*' => [
                'required',
                'distinct',
                Rule::exists('producto', 'id_pdt')
                    ->whereIn('id_pdt', $idsAlimento)
                    ->whereNull('deleted_at'),
            ],
            'cantidad_porcion_rci' => 'required|array|min:1',
            'cantidad_porcion_rci.*' => 'required|numeric|min:0.0001',
            'unidad_id' => 'required|array|min:1',
            'unidad_id.*' => 'required|exists:unidad_medida,id_unm',
        ], [
            'nombre.unique' => 'Ya existe una receta con este nombre.',
            'producto_id.required' => 'Debe agregar al menos un ingrediente a la receta.',
            'producto_id.min' => 'Debe agregar al menos un ingrediente a la receta.',
            'producto_id.*.distinct' => 'No puede repetir el mismo ingrediente en la receta.',
            'cantidad_porcion_rci.*.min' => 'La cantidad de cada ingrediente debe ser mayor a 0.',
        ]);

        DB::beginTransaction();
        try {
            $receta = new Receta();
            $receta->nombre_rct = $validated['nombre'];
            $receta->descripcion_rct = $validated['descripcion'] ?? null;
            $receta->status_id = Receta::STATUS_ACTIVO;
            $receta->save();

            $unidadesMap = Unidad::whereIn('id_unm', $validated['unidad_id'])->get()->keyBy('id_unm');
            $ahora = now();
            $usuarioId = Auth::id();
            $filas = [];

            foreach ($validated['producto_id'] as $index => $productoId) {
                $cantidad = (float) ($validated['cantidad_porcion_rci'][$index] ?? 0);
                $unidadId = $validated['unidad_id'][$index] ?? null;
                $unidad = $unidadesMap->get($unidadId);

                if ($cantidad <= 0 || ! $unidad) {
                    continue;
                }

                $filas[] = [
                    'rct_id'                  => $receta->id_rct,
                    'pdt_id'                  => $productoId,
                    'cantidad_porcion_rci'    => $cantidad,
                    'cantidad_convertida_rci' => $cantidad * $unidad->factor_conversion_unm,
                    'unm_id'                  => $unidadId,
                    'status_id'               => RecetaIngrediente::STATUS_ACTIVO,
                    'created_id'              => $usuarioId,
                    'updated_id'              => $usuarioId,
                    'created_at'              => $ahora,
                    'updated_at'              => $ahora,
                ];
            }

            if ($filas !== []) {
                DB::table('receta_ingrediente')->insert($filas);
            }

            DB::commit();

            $from = $request->input('from');
            if ($from) {
                return redirect($from . '?rct_id=' . $receta->id_rct)
                    ->with('success', 'Receta e ingredientes registrados exitosamente.');
            }

            return redirect()->route('admin.maestros.recetas.index')
                ->with('success', 'Receta e ingredientes registrados exitosamente.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Error al guardar la receta: ' . \App\Support\Seguridad\MensajeError::de($e));
        }
    }

    public function edit($id)
    {
        $receta = Receta::with(['recetaIngredientes.producto', 'recetaIngredientes.unidad'])
            ->findOrFail($id);
        $productos = $this->productosAlimento();
        $unidades = Cache::remember('catalogo.unidades_medida', 600, fn () => Unidad::orderBy('nombre_unm')->get());

        return view('admin.maestros.recetas.edit', compact('receta', 'productos', 'unidades'));
    }

    public function update(Request $request, Receta $receta)
    {
        $idsAlimento = TipoProducto::idsProductosDeTipo(TipoProducto::ALIMENTO);

        $validated = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:255',
                Rule::unique('receta', 'nombre_rct')->ignore($receta->id_rct, 'id_rct'),
            ],
            'descripcion' => 'nullable|string',
            'producto_id' => 'required|array|min:1',
            'producto_id.*' => [
                'required',
                'distinct',
                Rule::exists('producto', 'id_pdt')
                    ->whereIn('id_pdt', $idsAlimento)
                    ->whereNull('deleted_at'),
            ],
            'cantidad_porcion_rci' => 'required|array|min:1',
            'cantidad_porcion_rci.*' => 'required|numeric|min:0.0001',
            'unidad_id' => 'required|array|min:1',
            'unidad_id.*' => 'required|exists:unidad_medida,id_unm',
        ], [
            'nombre.unique' => 'Ya existe una receta con este nombre.',
            'producto_id.required' => 'La receta debe conservar al menos un ingrediente.',
            'producto_id.min' => 'La receta debe conservar al menos un ingrediente.',
            'producto_id.*.distinct' => 'No puede repetir el mismo ingrediente en la receta.',
            'cantidad_porcion_rci.*.min' => 'La cantidad de cada ingrediente debe ser mayor a 0.',
        ]);

        DB::beginTransaction();
        try {
            $receta->nombre_rct = $validated['nombre'];
            $receta->descripcion_rct = $validated['descripcion'] ?? null;
            $receta->save();

            RecetaIngrediente::where('rct_id', $receta->id_rct)->delete();

            $unidadesMap = Unidad::whereIn('id_unm', $validated['unidad_id'])->get()->keyBy('id_unm');
            $ahora = now();
            $usuarioId = Auth::id();
            $filas = [];

            foreach ($validated['producto_id'] as $index => $productoId) {
                $cantidad = (float) ($validated['cantidad_porcion_rci'][$index] ?? 0);
                $unidadId = $validated['unidad_id'][$index] ?? null;
                $unidad = $unidadesMap->get($unidadId);

                if ($cantidad <= 0 || ! $unidad) {
                    continue;
                }

                $filas[] = [
                    'rct_id'                  => $receta->id_rct,
                    'pdt_id'                  => $productoId,
                    'cantidad_porcion_rci'    => $cantidad,
                    'cantidad_convertida_rci' => $cantidad * $unidad->factor_conversion_unm,
                    'unm_id'                  => $unidadId,
                    'status_id'               => RecetaIngrediente::STATUS_ACTIVO,
                    'created_id'              => $usuarioId,
                    'updated_id'              => $usuarioId,
                    'created_at'              => $ahora,
                    'updated_at'              => $ahora,
                ];
            }

            if ($filas !== []) {
                DB::table('receta_ingrediente')->insert($filas);
            }

            DB::commit();

            return redirect()
                ->route('admin.maestros.recetas.index')
                ->with('success', 'Receta e ingredientes actualizados exitosamente.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Error al actualizar la receta: ' . \App\Support\Seguridad\MensajeError::de($e));
        }
    }

    public function destroy($id)
    {
        Receta::eliminarReceta($id);

        return redirect()->route('admin.maestros.recetas.index')
            ->with('success', 'Receta inactivada exitosamente.');
    }

    public function activar($id)
    {
        Receta::activarReceta($id);

        return redirect()->route('admin.maestros.recetas.index')
            ->with('success', 'Receta activada exitosamente.');
    }
}
