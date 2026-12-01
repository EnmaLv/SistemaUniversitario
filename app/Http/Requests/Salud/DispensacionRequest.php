<?php

namespace App\Http\Requests\Salud;

use App\Models\salud\Consulta;
use App\Services\Salud\DispensacionService;
use App\Services\Salud\RecetaService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Paso 3: registrar la dispensación de medicamentos (consulta médica o emergencia).
 */
class DispensacionRequest extends FormRequest
{
    private const VALORES_CHECKBOX = '0,1,on,off,true,false';

    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->puedeDispensar();
    }

    public function rules(): array
    {
        /** @var Consulta|null $consulta */
        $consulta = $this->route('consulta');

        if ($consulta instanceof Consulta && $consulta->esEmergencia()) {
            return [
                'emergencia_items'                 => ['nullable', 'array', 'max:50'],
                'emergencia_items.*.producto_id'   => ['required', 'integer', 'distinct', 'exists:producto,id_pdt'],
                'emergencia_items.*.cantidad'      => ['required', 'numeric', 'min:0.01', 'max:999999'],
                'emergencia_items.*.observaciones' => ['nullable', 'string', 'max:255'],
            ];
        }

        return [
            'items'                       => ['nullable', 'array'],
            'items.*'                     => ['array'],
            'items.*.dispensar'           => ['nullable', 'in:' . self::VALORES_CHECKBOX],
            'items.*.cantidad'            => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'items.*.cantidad_inventario' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'items.*.observaciones'       => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Valida los ítems contra los detalles reales de la receta o el stock disponible en emergencia.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var Consulta|null $consulta */
            $consulta = $this->route('consulta');

            if (!$consulta instanceof Consulta) {
                return;
            }

            if ($consulta->esEmergencia()) {
                $this->validarEmergencia($validator, $consulta);
                return;
            }

            $receta = $consulta->receta;

            // Sin receta: el controlador responde con su propio mensaje
            if (!$receta) {
                return;
            }

            $detalles = $receta->detalles()->with('producto.unidad')->get()->keyBy('id_drm');
            $servicio = app(DispensacionService::class);

            foreach ($this->input('items', []) as $detalleId => $item) {
                $detalle = $detalles->get((int) $detalleId);

                if (!$detalle) {
                    $validator->errors()->add(
                        "items.{$detalleId}",
                        'Uno de los medicamentos enviados no pertenece a esta receta.'
                    );
                    continue;
                }

                if (!DispensacionService::marcadoParaDispensar($item)) {
                    continue;
                }

                $nombre    = $detalle->producto->nombre_pdt ?? 'medicamento';
                $cantidad  = (float) ($item['cantidad'] ?? 0);
                $pendiente = (float) $detalle->cantidad_pendiente;

                if ($cantidad <= 0) {
                    $validator->errors()->add(
                        "items.{$detalleId}.cantidad",
                        "Indique una cantidad mayor a 0 para {$nombre}."
                    );
                    continue;
                }

                if ($pendiente <= 0) {
                    $validator->errors()->add(
                        "items.{$detalleId}.cantidad",
                        "{$nombre} ya fue entregado en su totalidad."
                    );
                    continue;
                }

                if ($cantidad > $pendiente) {
                    $validator->errors()->add(
                        "items.{$detalleId}.cantidad",
                        "La cantidad de {$nombre} ({$cantidad}) supera lo pendiente ({$pendiente})."
                    );
                    continue;
                }

                if ($servicio->cantidadInventario($detalle, $cantidad, $item['cantidad_inventario'] ?? null) === null) {
                    $validator->errors()->add(
                        "items.{$detalleId}.cantidad_inventario",
                        "{$nombre} se recetó en " . mb_strtolower((string) $detalle->unidad_prescrita_drm)
                            . ', que no se puede convertir automáticamente: indique la cantidad a descontar del inventario.'
                    );
                }
            }
        });
    }

    private function validarEmergencia(Validator $validator, Consulta $consulta): void
    {
        if ($consulta->receta && (int) $consulta->receta->estado_rme === Consulta::RECETA_CERRADA) {
            $validator->errors()->add('emergencia_items', 'Esta emergencia ya fue dispensada y cerrada.');
            return;
        }

        $items = $this->input('emergencia_items', []);
        if (empty($items)) {
            return;
        }

        $servicio      = app(DispensacionService::class);
        $recetaService = app(RecetaService::class);
        $sedeId        = DispensacionService::sedeDelUsuario(auth()->user());

        $ids = collect($items)->pluck('producto_id')->map(fn($id) => (int) $id)->unique();
        $validos = $recetaService->productosSaludQuery()
            ->with('unidad')
            ->whereIn('id_pdt', $ids)
            ->get()
            ->keyBy('id_pdt');

        foreach ($items as $i => $item) {
            $n          = is_numeric($i) ? (int) $i + 1 : $i;
            $productoId = (int) ($item['producto_id'] ?? 0);
            $producto   = $validos->get($productoId);

            if (!$producto) {
                $validator->errors()->add(
                    "emergencia_items.{$i}.producto_id",
                    "Insumo #{$n}: el producto no está activo o no pertenece al área de salud."
                );
                continue;
            }

            if (!$producto->unm_id) {
                $validator->errors()->add(
                    "emergencia_items.{$i}.producto_id",
                    "Insumo #{$n}: el producto no tiene unidad de inventario configurada."
                );
                continue;
            }

            $stock    = $servicio->stockDisponibleEnSede($productoId, $sedeId);
            $cantidad = round((float) ($item['cantidad'] ?? 0), 2);

            if ($stock <= 0) {
                $validator->errors()->add(
                    "emergencia_items.{$i}.producto_id",
                    "{$producto->nombre_pdt}: no tiene existencias vigentes en la sede."
                );
                continue;
            }

            if ($cantidad > $stock) {
                $validator->errors()->add(
                    "emergencia_items.{$i}.cantidad",
                    "La cantidad de {$producto->nombre_pdt} ({$cantidad}) supera el stock disponible en la sede ({$stock})."
                );
            }
        }
    }

    public function messages(): array
    {
        return [
            'emergencia_items.*.producto_id.required' => 'Seleccione el medicamento o insumo.',
            'emergencia_items.*.producto_id.distinct' => 'No repita el mismo medicamento o insumo en la lista.',
            'emergencia_items.*.producto_id.exists'   => 'El medicamento o insumo seleccionado no existe.',
            'emergencia_items.*.cantidad.required'    => 'Indique la cantidad a dispensar.',
            'emergencia_items.*.cantidad.min'         => 'La cantidad debe ser mayor a 0.',
        ];
    }

    public function attributes(): array
    {
        return [
            'items.*.dispensar'              => 'dispensar',
            'items.*.cantidad'               => 'cantidad',
            'items.*.cantidad_inventario'    => 'cantidad a descontar del inventario',
            'items.*.observaciones'          => 'observaciones',
            'emergencia_items.*.producto_id' => 'medicamento o insumo',
            'emergencia_items.*.cantidad'    => 'cantidad a dispensar',
            'emergencia_items.*.observaciones' => 'observaciones',
        ];
    }

    /**
     * Ítems indexados por ID de detalle.
     */
    public function itemsDispensacion(): array
    {
        return $this->validated('items') ?? [];
    }

    /**
     * Ítems libres de emergencia (producto_id, cantidad, observaciones).
     */
    public function itemsEmergencia(): array
    {
        return array_values($this->validated('emergencia_items') ?? []);
    }
}
