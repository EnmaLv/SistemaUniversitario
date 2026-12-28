<?php

namespace App\Models;

use App\Traits\RegistraAutoria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Perfil extends Model
{
    use RegistraAutoria;
    use SoftDeletes;

    public const USUARIO = 'Usuario';
    public const ESTUDIANTE = 'Estudiante';
    public const DOCENTE = 'Docente';
    public const OBRERO = 'Obrero';
    public const ADMINISTRATIVO = 'Administrativo';
    public const COMUNIDAD = 'Comunidad universitaria';
    public const ADMINISTRADOR = 'Administrador';
    public const ESTUDIANTE_EXTERNO = 'Estudiante externo';

    public const NOMBRES = [
        self::USUARIO,
        self::ESTUDIANTE,
        self::DOCENTE,
        self::OBRERO,
        self::ADMINISTRATIVO,
        self::COMUNIDAD,
        self::ESTUDIANTE_EXTERNO,
    ];

    public const INTERNOS = [self::USUARIO, self::ADMINISTRADOR];

    public const PROHIBIDOS_SALUD_PSICOLOGIA = [
        self::ESTUDIANTE,
        self::DOCENTE,
        self::ADMINISTRATIVO,
        self::ESTUDIANTE_EXTERNO,
    ];

    public const PERMITIDOS_SALUD_PSICOLOGIA = [
        self::COMUNIDAD,
        self::OBRERO,
    ];

    protected $table = 'perfil';
    protected $primaryKey = 'id_perfil';
    public $timestamps = true;

    protected $fillable = ['nombre_perfil', 'status_id'];

    private const CLAVE_CACHE_IDS = 'catalogo.perfil_ids_por_nombre';

    private static ?array $cacheIds = null;

    protected static function booted(): void
    {
        static::saved(fn () => self::limpiarCache());
        static::deleted(fn () => self::limpiarCache());
        static::restored(fn () => self::limpiarCache());
    }

    public static function idsPorNombre(): array
    {
        if (self::$cacheIds === null) {
            self::$cacheIds = Cache::remember(self::CLAVE_CACHE_IDS, 600, function (): array {
                $mapa = [];

                foreach (DB::table('perfil')->whereNull('deleted_at')->orderBy('id_perfil')->get(['id_perfil', 'nombre_perfil']) as $perfil) {
                    $clave = self::normalizar($perfil->nombre_perfil);
                    $mapa[$clave] ??= (int) $perfil->id_perfil;
                }

                return $mapa;
            });
        }

        return self::$cacheIds;
    }

    public static function idPorNombre(string $nombre): ?int
    {
        return self::idsPorNombre()[self::normalizar($nombre)] ?? null;
    }

    public static function idEstudiante(): ?int
    {
        return self::idPorNombre(self::ESTUDIANTE);
    }

    public static function esEstudiante(int|string|null $idPerfil): bool
    {
        return $idPerfil !== null && $idPerfil !== '' && (int) $idPerfil === self::idEstudiante();
    }

    public static function esEstudianteExterno(int|string|null $idPerfil): bool
    {
        if ($idPerfil === null || $idPerfil === '') {
            return false;
        }

        $idExterno = self::idPorNombre(self::ESTUDIANTE_EXTERNO);

        return $idExterno !== null && (int) $idPerfil === $idExterno;
    }

    public static function idsInternos(): array
    {
        return array_values(array_filter(array_map(fn ($nombre) => self::idPorNombre($nombre), self::INTERNOS)));
    }

    public static function idsPermitidosSaludPsicologia(): array
    {
        return array_values(array_filter(array_map(fn ($nombre) => self::idPorNombre($nombre), self::PERMITIDOS_SALUD_PSICOLOGIA)));
    }

    public static function idsProhibidosSaludPsicologia(): array
    {
        return array_values(array_filter(array_map(fn ($nombre) => self::idPorNombre($nombre), self::PROHIBIDOS_SALUD_PSICOLOGIA)));
    }

    public static function esPerfilPermitidoSaludPsicologia(int|string|null $idPerfil): bool
    {
        if ($idPerfil === null || $idPerfil === '') {
            return false;
        }

        return in_array((int) $idPerfil, self::idsPermitidosSaludPsicologia(), true);
    }

    public static function esPerfilProhibidoSaludPsicologia(int|string|null $idPerfil): bool
    {
        if ($idPerfil === null || $idPerfil === '') {
            return false;
        }

        return in_array((int) $idPerfil, self::idsProhibidosSaludPsicologia(), true)
            || in_array((int) $idPerfil, self::idsInternos(), true);
    }

    public static function limpiarCache(): void
    {
        self::$cacheIds = null;
        Cache::forget(self::CLAVE_CACHE_IDS);
    }

    public static function normalizar(string $nombre): string
    {
        return preg_replace('/\s+/', ' ', mb_strtolower(trim(Str::ascii($nombre))));
    }

    public function scopeComunidad($consulta)
    {
        return $consulta->where('status_id', 1)->whereNotIn('id_perfil', self::idsInternos());
    }

    public function scopeSaludPsicologia($consulta)
    {
        return $consulta->where('status_id', 1)->whereIn('id_perfil', self::idsPermitidosSaludPsicologia());
    }
}
