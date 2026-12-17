<?php

namespace App\Http\Controllers\Admin\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\Perfil;
use App\Models\Rol;
use App\Models\Usuario;
use App\Support\Auditoria\Bitacora;
use App\Support\Auditoria\CambiosPermisos;
use App\Support\Permisos\VersionPermisos;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TransferenciaPoderController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(\App\Http\Middleware\RequireMasterKey::class);
    }

    public function index()
    {
        $actual = $this->autorizarAdministradorTitular();

        $candidatos = $this->candidatosElegiblesQuery($actual->id_use)
            ->orderBy('username_use')
            ->get()
            ->map(function (Usuario $candidato) {
                return [
                    'id_use'           => (int) $candidato->id_use,
                    'username_use'     => $candidato->username_use,
                    'nombre_completo'  => $candidato->nombre_completo,
                    'cedula'           => optional($candidato->persona)->cedula_per ?? 'Sin cédula',
                    'perfil'           => optional($candidato->perfil)->nombre_perfil ?? 'Sin perfil',
                    'roles'            => $candidato->roles->pluck('nombre_rol')->values()->all(),
                    'tiene_master_key' => ! empty($candidato->getOriginal('master_key_use')),
                ];
            })
            ->values();

        return view('admin.configuracion.transferencia_poder.index', compact('candidatos'));
    }

    public function transferir(Request $request)
    {
        $actual = $this->autorizarAdministradorTitular();
        $actual->loadMissing(['persona', 'roles']);

        $request->validate([
            'destino_use_id'           => ['required', 'integer', 'exists:user,id_use', 'different:' . $actual->id_use],
            'master_key_actual'        => ['required', 'string'],
            'nueva_master_key_destino' => ['nullable', 'string', 'min:8', 'confirmed'],
            'confirmar_transferencia'  => ['accepted'],
        ], [
            'destino_use_id.required'            => 'Debes seleccionar al empleado sucesor.',
            'destino_use_id.exists'              => 'El usuario seleccionado no existe.',
            'destino_use_id.different'           => 'No puedes transferir el cargo a tu propia cuenta.',
            'master_key_actual.required'         => 'Ingresa tu llave maestra actual para confirmar.',
            'nueva_master_key_destino.min'       => 'La llave maestra del sucesor debe tener al menos 8 caracteres.',
            'nueva_master_key_destino.confirmed' => 'La confirmación de la llave maestra del sucesor no coincide.',
            'confirmar_transferencia.accepted'   => 'Debes confirmar que entiendes que perderás el rol de Administrador y se cerrará tu sesión.',
        ]);

        if (! $actual->verifyMasterKey($request->input('master_key_actual'))) {
            return back()
                ->withErrors(['master_key_actual' => 'La llave maestra actual es incorrecta.'])
                ->withInput();
        }

        $destino = $this->candidatosElegiblesQuery($actual->id_use)
            ->where('id_use', (int) $request->input('destino_use_id'))
            ->first();

        if (! $destino) {
            return back()
                ->withErrors(['destino_use_id' => 'El usuario seleccionado no corresponde a personal interno activo elegible.'])
                ->withInput();
        }

        $tieneLlaveDestino = ! empty($destino->getOriginal('master_key_use'));
        if (! $tieneLlaveDestino && ! $request->filled('nueva_master_key_destino')) {
            return back()
                ->withErrors(['nueva_master_key_destino' => 'El sucesor no tiene llave maestra configurada; debes asignarle una de al menos 8 caracteres.'])
                ->withInput();
        }

        if ($request->filled('nueva_master_key_destino')) {
            $destino->master_key_use = $request->input('nueva_master_key_destino');
        }

        DB::transaction(function () use ($actual, $destino) {
            $adminRol = Rol::where('nombre_rol', 'Administrador')
                ->orWhere('slug_rol', 'administrador')
                ->firstOrFail();

            $ahora = now();

            $filaRolDestino = DB::table('usuario_rol')
                ->where('use_id', $destino->id_use)
                ->where('rol_id', $adminRol->id_rol)
                ->first();

            $rolOtorgado = false;
            if ($filaRolDestino) {
                if ((int) $filaRolDestino->status_id !== 1 || $filaRolDestino->deleted_at !== null) {
                    DB::table('usuario_rol')
                        ->where('id_usr', $filaRolDestino->id_usr)
                        ->update([
                            'status_id'  => 1,
                            'deleted_at' => null,
                            'updated_id' => $actual->id_use,
                            'updated_at' => $ahora,
                        ]);
                    $rolOtorgado = true;
                }
            } else {
                $destino->roles()->attach($adminRol->id_rol, [
                    'status_id'  => 1,
                    'created_id' => $actual->id_use,
                    'updated_id' => $actual->id_use,
                ]);
                $rolOtorgado = true;
            }

            $idPerfilAdmin = Perfil::idPorNombre(Perfil::ADMINISTRADOR);
            $destino->id_perfil = $idPerfilAdmin ?? $destino->id_perfil;
            $destino->save();

            $rolesRetirados = $actual->roles()->detach($adminRol->id_rol);

            $idPerfilUsuario = Perfil::idPorNombre(Perfil::USUARIO);
            $nuevoPerfilSaliente = (int) $actual->id_perfil;

            if ($idPerfilAdmin !== null && (int) $actual->id_perfil === $idPerfilAdmin) {
                $perfilPersona = $actual->persona ? (int) $actual->persona->id_perfil : null;
                if ($perfilPersona && $perfilPersona !== $idPerfilAdmin) {
                    $nuevoPerfilSaliente = $perfilPersona;
                } elseif ($idPerfilUsuario !== null) {
                    $nuevoPerfilSaliente = $idPerfilUsuario;
                }
            }

            DB::table('user')
                ->where('id_use', $actual->id_use)
                ->update([
                    'id_perfil'      => $nuevoPerfilSaliente,
                    'master_key_use' => null,
                    'updated_id'     => $actual->id_use,
                    'updated_at'     => $ahora,
                ]);

            if ($rolOtorgado) {
                CambiosPermisos::rolesUsuario($destino, ['attached' => [$adminRol->id_rol]], 'roles_usuario_actualizados');
            }

            if ($rolesRetirados > 0) {
                CambiosPermisos::rolesUsuario($actual, ['detached' => [$adminRol->id_rol]], 'roles_usuario_actualizados');
            }

            Bitacora::registrar(
                accion: 'transferencia_poder_administrador',
                modulo: 'administracion',
                tablaAfectada: 'usuario_rol',
                registroId: $destino->id_use,
                datosAnteriores: ['admin_saliente_id' => $actual->id_use],
                datosModificados: ['nuevo_admin_id' => $destino->id_use],
                observacion: 'Transferencia total del cargo de Administrador y cierre inmediato de sesión.',
                usuario: $actual,
            );
        });

        VersionPermisos::invalidar();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'Poder administrativo transferido correctamente. Tu sesión fue cerrada para actualizar tus permisos.');
    }

    private function autorizarAdministradorTitular(): Usuario
    {
        $usuario = Auth::user();

        $esTitular = $usuario instanceof Usuario
            && $usuario->roles()
                ->where(function ($query) {
                    $query->where('nombre_rol', 'Administrador')
                        ->orWhere('slug_rol', 'administrador');
                })
                ->exists();

        if (! $esTitular) {
            abort(403, 'Solo un Administrador titular puede transferir su cargo.');
        }

        return $usuario;
    }

    private function candidatosElegiblesQuery(int $actualId): Builder
    {
        $perfilesExcluidos = array_values(array_filter([
            Perfil::idPorNombre(Perfil::ESTUDIANTE),
            Perfil::idPorNombre(Perfil::COMUNIDAD),
            Perfil::idPorNombre(Perfil::ESTUDIANTE_EXTERNO),
        ]));

        return Usuario::with(['persona', 'perfil', 'roles'])
            ->where('status_id', 1)
            ->whereNull('deleted_at')
            ->where('bloqueado_use', false)
            ->where('id_use', '!=', $actualId)
            ->when($perfilesExcluidos !== [], fn (Builder $q) => $q->whereNotIn('id_perfil', $perfilesExcluidos))
            ->whereHas('persona', function (Builder $q) use ($perfilesExcluidos) {
                $q->where('status_id', 1)
                    ->whereNull('deleted_at');

                if ($perfilesExcluidos !== []) {
                    $q->whereNotIn('id_perfil', $perfilesExcluidos);
                }
            });
    }
}
