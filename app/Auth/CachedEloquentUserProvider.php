<?php

namespace App\Auth;

use App\Models\Usuario;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Support\Facades\Cache;

class CachedEloquentUserProvider extends EloquentUserProvider
{
    public function retrieveById($identifier)
    {
        $user = parent::retrieveById($identifier);

        if ($user instanceof Usuario) {
            $this->hidratarRelaciones($user);
        }

        return $user;
    }

    public function retrieveByToken($identifier, #[\SensitiveParameter] $token)
    {
        $user = parent::retrieveByToken($identifier, $token);

        if ($user instanceof Usuario) {
            $this->hidratarRelaciones($user);
        }

        return $user;
    }

    protected function hidratarRelaciones(Usuario $user): void
    {
        $datos = Cache::remember(
            Usuario::claveCacheHidratacion((int) $user->id_use),
            300,
            static function () use ($user): array {
                $user->load(['persona', 'perfil', 'roles']);

                return [
                    'persona' => $user->getRelation('persona'),
                    'perfil'  => $user->getRelation('perfil'),
                    'roles'   => $user->getRelation('roles'),
                ];
            }
        );

        $user->setRelation('persona', $datos['persona'] ?? null);
        $user->setRelation('perfil', $datos['perfil'] ?? null);
        $user->setRelation('roles', $datos['roles'] ?? $user->newCollection());
    }
}
