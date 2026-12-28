<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Support\Auditoria\Bitacora;
use App\Support\Seguridad\Bloqueos;
use App\Support\Seguridad\ProteccionLogin;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AuthApiController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email'    => 'required|string|max:255',
            'password' => 'required|string|max:255',
        ]);

        $resultado = ProteccionLogin::intentar(
            (string) $request->input('email'),
            (string) $request->input('password'),
            (string) $request->ip(),
            'api'
        );

        $usuario = $resultado['usuario'];
        if (! $usuario) {
            return response()->json([
                'success' => false,
                'message' => $resultado['mensaje'],
            ], 401);
        }

        Bloqueos::registrarLoginExitoso($usuario, $request);
        Bitacora::registrar(accion: 'login_exitoso', modulo: 'autenticacion', observacion: 'API (token)', usuario: $usuario);

        $usuario->tokens()->where('name', 'flutter-app')->delete();
        $token   = $usuario->createToken('flutter-app')->plainTextToken;
        $persona = $usuario->persona()->first();

        // ✔ FIX: alias para que Flutter reciba id / nombre / slug
        $roles = $usuario->roles()
            ->select(
                'rol.id_rol as id',
                'rol.nombre_rol as nombre',
                'rol.slug_rol as slug'
            )
            ->get();

        $modulos = $this->getModulosPermitidos($usuario);

        return response()->json([
            'success' => true,
            'token'   => $token,
            'usuario' => [
                'id'       => $usuario->id_use,
                'username' => $usuario->username_use,
                'nombre'   => $persona ? trim("{$persona->nombres_per} {$persona->apellidos_per}") : $usuario->username_use,
                'email'    => $persona->correo_per ?? $usuario->username_use,
            ],
            'roles'   => $roles,
            'modulos' => $modulos,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $usuario = $request->user();
        if ($usuario) {
            Bitacora::registrar(accion: 'logout', modulo: 'autenticacion', observacion: 'API (token)', usuario: $usuario);
            $token = method_exists($usuario, 'currentAccessToken') ? $usuario->currentAccessToken() : null;
            if ($token && method_exists($token, 'delete')) {
                $token->delete();
            }
        }
        return response()->json(['success' => true, 'message' => 'Sesión cerrada correctamente.']);
    }

    public function cambiarPassword(Request $request): JsonResponse
    {
        $request->validate([
            'password_actual' => ['required', 'string', 'max:255'],
            'password'        => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ]);

        /** @var Usuario $usuario */
        $usuario = $request->user();

        if (! $usuario->verifyPassword((string) $request->input('password_actual'))) {
            return response()->json([
                'success' => false,
                'message' => 'La contraseña actual no es correcta.',
            ], 422);
        }

        $usuario->password_use = (string) $request->input('password');
        $usuario->debe_cambiar_password_use = false;
        $usuario->password_cambiado_en_use = now();
        $usuario->save();

        Bitacora::registrar(
            accion: 'cambio_password',
            modulo: 'autenticacion',
            observacion: 'API (token)',
            usuario: $usuario
        );

        return response()->json([
            'success' => true,
            'message' => 'Contraseña actualizada correctamente.',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $usuario = $request->user();
        $persona = $usuario->persona()->first();

        // ✔ FIX: mismo alias que en login()
        $roles = $usuario->roles()
            ->select(
                'rol.id_rol as id',
                'rol.nombre_rol as nombre',
                'rol.slug_rol as slug'
            )
            ->get();

        $modulos = $this->getModulosPermitidos($usuario);

        return response()->json([
            'success' => true,
            'usuario' => [
                'id'       => $usuario->id_use,
                'username' => $usuario->username_use,
                'nombre'   => $persona ? trim("{$persona->nombres_per} {$persona->apellidos_per}") : $usuario->username_use,
                'email'    => $persona->correo_per ?? $usuario->username_use,
            ],
            'roles'   => $roles,
            'modulos' => $modulos,
        ]);
    }

    public function modulos(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'modulos' => $this->getModulosPermitidos($request->user()),
        ]);
    }

    private function getModulosPermitidos(Usuario $usuario): array
    {
        $columnas = [
            'modulo.id_mod as id',
            'modulo.key_mod as key',
            'modulo.nombre_mod as nombre',
            'modulo.descripcion_mod as descripcion',
        ];

        if ($usuario->esSuperAdmin()) {
            return Cache::remember('api.modulos_activos', 600, function () use ($columnas) {
                return DB::table('modulo')
                    ->where('status_id', 1)
                    ->whereNull('deleted_at')
                    ->select($columnas)
                    ->get()
                    ->toArray();
            });
        }

        $userId = (int) $usuario->id_use;

        return DB::table('modulo')
            ->where('modulo.status_id', 1)
            ->whereNull('modulo.deleted_at')
            ->where(function ($q) use ($userId) {
                $q->whereExists(function ($sub) use ($userId) {
                    $sub->select(DB::raw(1))
                        ->from('rol_modulo')
                        ->join('usuario_rol', 'usuario_rol.rol_id', '=', 'rol_modulo.rol_id')
                        ->join('rol', 'rol.id_rol', '=', 'usuario_rol.rol_id')
                        ->whereColumn('rol_modulo.mod_id', 'modulo.id_mod')
                        ->where('usuario_rol.use_id', $userId)
                        ->where('usuario_rol.status_id', 1)
                        ->whereNull('usuario_rol.deleted_at')
                        ->where('rol.status_id', 1)
                        ->whereNull('rol.deleted_at')
                        ->where('rol_modulo.status_id', 1)
                        ->whereNull('rol_modulo.deleted_at');
                })->orWhereExists(function ($sub) use ($userId) {
                    $sub->select(DB::raw(1))
                        ->from('usuario_modulo')
                        ->whereColumn('usuario_modulo.mod_id', 'modulo.id_mod')
                        ->where('usuario_modulo.use_id', $userId)
                        ->where('usuario_modulo.status_id', 1)
                        ->whereNull('usuario_modulo.deleted_at');
                });
            })
            ->select($columnas)
            ->get()
            ->toArray();
    }
}