<?php

namespace App\Models\Bienestar;

use App\Models\Becas\Lapso;
use App\Models\Modulo;
use App\Models\Pnf;
use App\Models\Sede;
use App\Models\Usuario;
use App\Traits\PerteneceASede;
use App\Traits\RegistraAutoria;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class ActividadBienestar extends Model
{
    use PerteneceASede;
    use RegistraAutoria;
    use SoftDeletes;

    public const TIPO_ESPORADICA = 'esporadica';

    public const TIPO_RECURRENTE = 'recurrente';

    public const TIPO_TORNEO = 'torneo';

    public const TIPOS = [
        self::TIPO_ESPORADICA => 'Una sola vez',
        self::TIPO_RECURRENTE => 'Se repite cada semana',
        self::TIPO_TORNEO     => 'Torneo',
    ];

    public const ALCANCE_TODOS = 'todos';

    public const ALCANCE_PROGRAMA_SECCION = 'programa_seccion';

    public const ALCANCE_INTERNO = 'interno';

    public const ALCANCES = [
        self::ALCANCE_TODOS            => 'Abierto a comunidad UPTP y público externo',
        self::ALCANCE_PROGRAMA_SECCION => 'PNF / Sección específica',
        self::ALCANCE_INTERNO          => 'Solo comunidad universitaria UPTP',
    ];

    public const DIAS = [
        1 => 'lunes',
        2 => 'martes',
        3 => 'miercoles',
        4 => 'jueves',
        5 => 'viernes',
        6 => 'sabado',
        7 => 'domingo',
    ];

    public const DIAS_LEGIBLES = [
        'lunes'     => 'Lunes',
        'martes'    => 'Martes',
        'miercoles' => 'Miércoles',
        'jueves'    => 'Jueves',
        'viernes'   => 'Viernes',
        'sabado'    => 'Sábado',
        'domingo'   => 'Domingo',
    ];

    public const MAX_DIAS_RANGO = 366;

    protected $table = 'actividad_bienestar';

    protected $primaryKey = 'id_acb';

    protected $fillable = [
        'mod_id',
        'tab_id',
        'laa_id',
        'sed_id',
        'use_id',
        'nombre_acb',
        'descripcion_acb',
        'lugar_acb',
        'tipo_acb',
        'fecha_inicio_acb',
        'fecha_fin_acb',
        'dias_semana_acb',
        'con_inscripcion_acb',
        'publicar_homepage_acb',
        'alcance_acb',
        'prg_id',
        'seccion_acb',
        'status_id',
    ];

    protected $casts = [
        'mod_id'                => 'integer',
        'tab_id'                => 'integer',
        'laa_id'                => 'integer',
        'sed_id'                => 'integer',
        'use_id'                => 'integer',
        'prg_id'                => 'integer',
        'fecha_inicio_acb'      => 'date',
        'fecha_fin_acb'         => 'date',
        'con_inscripcion_acb'   => 'boolean',
        'publicar_homepage_acb' => 'boolean',
        'status_id'             => 'integer',
    ];

    public function modulo()
    {
        return $this->belongsTo(Modulo::class, 'mod_id', 'id_mod');
    }

    public function tipoActividad()
    {
        return $this->belongsTo(TipoActividadBienestar::class, 'tab_id', 'id_tab');
    }

    public function lapso()
    {
        return $this->belongsTo(Lapso::class, 'laa_id', 'id_laa');
    }

    public function sede()
    {
        return $this->belongsTo(Sede::class, 'sed_id', 'id_sed');
    }

    public function responsable()
    {
        return $this->belongsTo(Usuario::class, 'use_id', 'id_use');
    }

    public function programa()
    {
        return $this->belongsTo(Pnf::class, 'prg_id', 'id_prg');
    }

    public function bloques()
    {
        return $this->hasMany(BloqueActividadBienestar::class, 'acb_id', 'id_acb')
            ->orderBy('hora_inicio_bab')
            ->orderBy('id_bab');
    }

    public function preinscripcionesExternas()
    {
        return $this->hasMany(PreinscripcionExternaActividad::class, 'acb_id', 'id_acb');
    }

    public function scopeDeModulo(Builder $consulta, string $keyMod): Builder
    {
        $modId = static::moduloIdPorClave($keyMod);

        return $modId !== null
            ? $consulta->where($this->qualifyColumn('mod_id'), $modId)
            : $consulta->whereRaw('1 = 0');
    }

    public function scopePublicadasHomepage(Builder $consulta): Builder
    {
        return $consulta
            ->where($this->qualifyColumn('status_id'), 1)
            ->where($this->qualifyColumn('publicar_homepage_acb'), true);
    }

    public static function moduloIdPorClave(string $keyMod): ?int
    {
        static $cache = [];
        $clave = mb_strtolower($keyMod);

        if (array_key_exists($clave, $cache)) {
            return $cache[$clave];
        }

        $id = DB::table('modulo')
            ->whereRaw('LOWER(key_mod) = ?', [$clave])
            ->whereNull('deleted_at')
            ->value('id_mod');

        return $cache[$clave] = ($id === null ? null : (int) $id);
    }

    public function esEsporadica(): bool
    {
        return $this->tipo_acb === self::TIPO_ESPORADICA;
    }

    public function esRecurrente(): bool
    {
        return $this->tipo_acb === self::TIPO_RECURRENTE;
    }

    public function esTorneo(): bool
    {
        return $this->tipo_acb === self::TIPO_TORNEO;
    }

    public function estaActiva(): bool
    {
        return (int) $this->status_id === 1;
    }

    public function usaInscritos(): bool
    {
        return $this->esTorneo() || (bool) $this->con_inscripcion_acb;
    }

    public function tipoLegible(): string
    {
        return self::TIPOS[$this->tipo_acb] ?? ucfirst((string) $this->tipo_acb);
    }

    public function alcanceLegible(): string
    {
        return self::ALCANCES[$this->alcance_acb] ?? ucfirst((string) $this->alcance_acb);
    }

    public static function normalizarDia(?string $dia): ?string
    {
        if ($dia === null || trim($dia) === '') {
            return null;
        }

        $dia = strtr(mb_strtolower(trim($dia), 'UTF-8'), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);

        return in_array($dia, self::DIAS, true) ? $dia : null;
    }

    public static function normalizarDias($dias): array
    {
        $validos = [];

        foreach ((array) $dias as $dia) {
            if ($clave = self::normalizarDia(is_string($dia) ? $dia : null)) {
                $validos[$clave] = true;
            }
        }

        return array_values(array_filter(self::DIAS, fn ($dia) => isset($validos[$dia])));
    }

    public static function diaDeFecha($fecha): string
    {
        return self::DIAS[Carbon::parse($fecha)->dayOfWeekIso];
    }

    public static function listaLegible(array $partes): string
    {
        if (count($partes) <= 1) {
            return (string) ($partes[0] ?? '');
        }

        $ultimo = array_pop($partes);

        return implode(', ', $partes) . ' y ' . $ultimo;
    }

    public function dias(): array
    {
        return self::normalizarDias(explode(',', (string) $this->dias_semana_acb));
    }

    public function diasLegibles(): string
    {
        return self::listaLegible(array_map(fn ($dia) => mb_strtolower(self::DIAS_LEGIBLES[$dia]), $this->dias()));
    }

    public function fechaFinEfectiva(): Carbon
    {
        return $this->esEsporadica()
            ? $this->fecha_inicio_acb->copy()->startOfDay()
            : $this->fecha_fin_acb->copy()->startOfDay();
    }

    public function fechasEntre($desde, $hasta): array
    {
        $inicio = $this->fecha_inicio_acb->copy()->startOfDay();
        $fin = $this->fechaFinEfectiva();
        $desde = Carbon::parse($desde)->startOfDay();
        $hasta = Carbon::parse($hasta)->startOfDay();

        if ($desde->lt($inicio)) {
            $desde = $inicio->copy();
        }

        if ($hasta->gt($fin)) {
            $hasta = $fin->copy();
        }

        $dias = $this->esEsporadica() ? [] : $this->dias();
        $fechas = [];

        for ($dia = $desde->copy(), $i = 0; $dia->lte($hasta) && $i <= self::MAX_DIAS_RANGO; $dia->addDay(), $i++) {
            if ($dias === [] || in_array(self::diaDeFecha($dia), $dias, true)) {
                $fechas[] = $dia->toDateString();
            }
        }

        return $fechas;
    }

    public function fechas(): array
    {
        return $this->fechasEntre($this->fecha_inicio_acb, $this->fechaFinEfectiva());
    }

    public function aplicaEnFecha($fecha): bool
    {
        $fecha = Carbon::parse($fecha)->toDateString();

        return in_array($fecha, $this->fechasEntre($fecha, $fecha), true);
    }

    public function descripcionCuando(): string
    {
        $inicio = $this->fecha_inicio_acb;

        if ($this->esEsporadica()) {
            return self::DIAS_LEGIBLES[self::diaDeFecha($inicio)] . ' ' . $inicio->format('d/m/Y');
        }

        $rango = 'del ' . $inicio->format('d/m/Y') . ' al ' . $this->fecha_fin_acb->format('d/m/Y');

        if ($this->dias() === []) {
            return $inicio->equalTo($this->fecha_fin_acb)
                ? self::DIAS_LEGIBLES[self::diaDeFecha($inicio)] . ' ' . $inicio->format('d/m/Y')
                : ucfirst($rango);
        }

        return ucfirst($this->diasLegibles()) . ', ' . $rango;
    }

    public function seccionLegible(): ?string
    {
        $texto = trim(($this->programa?->nombre_prg ?? '') . ' ' . ($this->seccion_acb ?? ''));

        return $texto === '' ? null : $texto;
    }
}
