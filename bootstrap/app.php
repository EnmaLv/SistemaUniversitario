<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Configuration\Exceptions;
use App\Http\Middleware\CerrarSesionPorInactividad;
use App\Http\Middleware\CheckTasaActualizada;
use App\Http\Middleware\IgnorarTasaHoy;
use App\Http\Middleware\RegistrarActividad;
use App\Http\Middleware\VerificarUsuarioBloqueado;
use App\Support\Seguridad\AccesosDenegados;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {

        $middleware->append(IgnorarTasaHoy::class);
        $middleware->append(\App\Http\Middleware\CabecerasSeguridad::class);

        $middleware->web(append: [
            CheckTasaActualizada::class,
            CerrarSesionPorInactividad::class,
            VerificarUsuarioBloqueado::class,
            \App\Http\Middleware\EstablecerSedeActiva::class,
            \App\Http\Middleware\SincronizarModuloActivo::class,
            \App\Http\Middleware\ExigirCambioPassword::class,
            RegistrarActividad::class,
        ]);

        $middleware->api(append: [
            VerificarUsuarioBloqueado::class . ':sanctum',
            \App\Http\Middleware\ExigirCambioPassword::class . ':sanctum',
            RegistrarActividad::class,
        ]);

        $proxies = env('TRUSTED_PROXIES', '*');
        $middleware->trustProxies(
            at: $proxies === '*'
                ? '*'
                : array_values(array_filter(array_map('trim', explode(',', (string) $proxies))))
        );

        $middleware->alias([
            'tasa.actualizada' => CheckTasaActualizada::class,
            'permiso.api' => \App\Http\Middleware\VerificarPermisoApi::class,
            'rol.psicologo' => \App\Http\Middleware\ExigirRolPsicologo::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No autenticado.',
                ], 401);
            }

            return null;
        });

        $exceptions->render(function (\Illuminate\Validation\ValidationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                    'errors'  => $e->errors(),
                ], $e->status);
            }

            return null;
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            $respuesta = AccesosDenegados::responder($e, $request);
            if ($respuesta !== null) {
                return $respuesta;
            }

            if ($request->is('api/*')) {
                $status = $e->getStatusCode();
                $message = ($status >= 500 && ! config('app.debug'))
                    ? 'Error interno del servidor.'
                    : ($e->getMessage() ?: 'Error en la solicitud.');

                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], $status, $e->getHeaders());
            }

            return null;
        });
    })
    ->create();