<?php

namespace App\Support\Inventario;

use App\Models\ExchangeRates;
use App\Models\Producto;
use App\Support\Seguridad\MensajeError;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ServicioTasaDolar
{
    public const URL_API = 'https://ve.dolarapi.com/v1/dolares/oficial';

    public static function asegurarActualizadaHoy(): ?ExchangeRates
    {
        if (app()->runningUnitTests()) {
            return null;
        }

        $hoy = Carbon::today()->toDateString();
        $cacheOk = "tasa_dolar_ok_{$hoy}";
        $cacheFallo = "tasa_dolar_fallo_{$hoy}";

        if (Cache::has($cacheOk) || Cache::has($cacheFallo)) {
            return null;
        }

        $existente = ExchangeRates::query()
            ->where('nombre_tca', 'Oficial')
            ->where('fecha_vigencia_tca', $hoy)
            ->first();

        if ($existente) {
            Cache::put($cacheOk, true, now()->endOfDay());

            return $existente;
        }

        $lock = Cache::lock("tasa_dolar_sync_{$hoy}", 15);

        if (! $lock->get()) {
            return null;
        }

        try {
            $existente = ExchangeRates::query()
                ->where('nombre_tca', 'Oficial')
                ->where('fecha_vigencia_tca', $hoy)
                ->first();

            if ($existente) {
                Cache::put($cacheOk, true, now()->endOfDay());

                return $existente;
            }

            $tasa = static::sincronizarDesdeApi($hoy);

            if ($tasa) {
                Cache::put($cacheOk, true, now()->endOfDay());

                return $tasa;
            }

            Cache::put($cacheFallo, true, now()->addMinutes(30));

            return null;
        } finally {
            optional($lock)->release();
        }
    }

    public static function forzarActualizacion(): ?ExchangeRates
    {
        $hoy = Carbon::today()->toDateString();
        $tasa = static::sincronizarDesdeApi($hoy);

        if ($tasa) {
            Cache::put("tasa_dolar_ok_{$hoy}", true, now()->endOfDay());
            Cache::forget("tasa_dolar_fallo_{$hoy}");
        }

        return $tasa;
    }

    protected static function sincronizarDesdeApi(string $hoy): ?ExchangeRates
    {
        try {
            $cliente = Http::timeout(4)->connectTimeout(2);

            if (app()->environment('local') && PHP_OS_FAMILY === 'Windows' && ! ini_get('curl.cainfo') && ! ini_get('openssl.cafile')) {
                $cliente = $cliente->withoutVerifying();
            }

            $response = $cliente->get(self::URL_API);

            if (! $response->ok()) {
                Log::warning('No se pudo obtener la tasa del dólar automáticamente.', [
                    'status' => $response->status(),
                ]);

                return null;
            }

            $data = $response->json();
            $promedio = isset($data['promedio']) ? (float) $data['promedio'] : 0.0;

            if ($promedio <= 0) {
                Log::warning('La API de tasa devolvió un promedio inválido.', ['data' => $data]);

                return null;
            }

            $anterior = ExchangeRates::query()
                ->where('nombre_tca', 'Oficial')
                ->where('fecha_vigencia_tca', '<', $hoy)
                ->orderByDesc('fecha_vigencia_tca')
                ->orderByDesc('id_tca')
                ->first();

            $variacion = 'igual';
            if ($anterior && (float) $anterior->promedio_tca > 0) {
                if ($promedio > (float) $anterior->promedio_tca) {
                    $variacion = 'subio';
                } elseif ($promedio < (float) $anterior->promedio_tca) {
                    $variacion = 'bajo';
                }
            }

            return DB::transaction(function () use ($hoy, $data, $promedio, $variacion) {
                $tasa = ExchangeRates::updateOrCreate(
                    [
                        'nombre_tca'         => 'Oficial',
                        'fecha_vigencia_tca' => $hoy,
                    ],
                    [
                        'fuente_tca'    => $data['fuente'] ?? 'oficial',
                        'promedio_tca'  => $promedio,
                        'variacion_tca' => $variacion,
                    ]
                );

                static::recalcularPrecios($tasa);

                return $tasa;
            });
        } catch (\Throwable $e) {
            Log::warning('Error al sincronizar la tasa del dólar.', [
                'error' => MensajeError::de($e),
            ]);

            return null;
        }
    }

    protected static function recalcularPrecios(ExchangeRates $tasa): void
    {
        $productos = Producto::with('precioProducto')->get();

        foreach ($productos as $producto) {
            if (! $producto->precioProducto) {
                continue;
            }

            $precioUSD = $producto->precioProducto->precio_usd_ppr
                ?? $producto->precioProducto->costo_usd_ppr;

            if (! $precioUSD || $precioUSD <= 0) {
                continue;
            }

            $margen = $producto->precioProducto->margen_ppr ?? 0;

            $precioBs = round(
                $precioUSD * (1 + $margen / 100) * $tasa->promedio_tca,
                2
            );

            DB::table('producto')
                ->where('id_pdt', $producto->id_pdt)
                ->update([
                    'precio_compra_pdt' => $precioBs,
                    'updated_at'        => now(),
                ]);
        }
    }
}
