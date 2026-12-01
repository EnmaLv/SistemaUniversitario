<?php

namespace App\Models\salud;

use App\Models\Persona;
use App\Models\Usuario;
use App\Traits\PerteneceASedePorRelacion;
use App\Traits\RegistraAutoria;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class Consulta extends Model
{
    use PerteneceASedePorRelacion;
    use RegistraAutoria;
    use SoftDeletes;

    protected $relacionSede = 'consultorio';

    protected $table = 'consulta_medica';

    protected $primaryKey = 'id_cme';

    /** Modalidades de atención */
    public const TIPO_CONSULTA   = 'consulta';
    public const TIPO_ENFERMERIA = 'enfermeria';
    public const TIPO_EMERGENCIA = 'emergencia';

    public const TIPOS_ATENCION = [
        self::TIPO_CONSULTA,
        self::TIPO_ENFERMERIA,
        self::TIPO_EMERGENCIA,
    ];

    public const TIPOS_ENFERMERA = [
        self::TIPO_ENFERMERIA,
        self::TIPO_EMERGENCIA,
    ];

    public const ETIQUETAS_TIPO_ATENCION = [
        self::TIPO_CONSULTA   => 'Consulta médica',
        self::TIPO_ENFERMERIA => 'Atención de enfermería',
        self::TIPO_EMERGENCIA => 'Emergencia / Urgencia',
    ];

    /** Estados de la receta asociada */
    public const RECETA_ABIERTA = 1;
    public const RECETA_CERRADA = 2;

    /** Filtros de estado disponibles en el listado */
    public const FILTRO_PENDIENTE  = 'pendiente';
    public const FILTRO_COMPLETADO = 'completado';

    /** Filtros de estado disponibles en estadísticas */
    public const ESTADOS_REPORTE = [
        'con_receta',
        'sin_receta',
        'completado',
        'sin_dispensacion',
        'con_pendientes',
    ];

    /** Relaciones a cargar según la pantalla */
    public const CARGA_RECETACION = [
        'paciente',
        'medico',
        'receta.detalles.producto',
        'receta.detalles.unidad',
    ];

    public const CARGA_DISPENSACION = [
        'paciente',
        'medico',
        'consultorio',
        'enfermedades',
        'receta.detalles.producto.unidad',
        'receta.detalles.unidad',
        'receta.detalles.dispensaciones.lote',
        'receta.detalles.dispensaciones.usuario.persona',
    ];

    public const CARGA_HISTORICO = [
        'paciente',
        'medico',
        'consultorio',
        'enfermedades',
        'receta.paciente',
        'receta.medico',
        'receta.detalles.producto',
        'receta.detalles.unidad',
        'receta.detalles.dispensaciones.lote',
        'receta.detalles.dispensaciones.sede',
        'receta.detalles.dispensaciones.usuario.persona',
    ];

    public const CARGA_RECIPE = [
        'paciente',
        'medico',
        'consultorio',
        'receta.detalles.producto',
        'receta.detalles.unidad',
    ];

    protected $attributes = [
        'tipo_atencion_cme' => self::TIPO_CONSULTA,
    ];

    protected $fillable = [
        'paciente_per_id',
        'medico_per_id',
        'csr_id',
        'fecha_cme',
        'tipo_atencion_cme',
        'motivo_cme',
        'motivo_emergencia_cme',
        'observaciones_cme',
        'diagnostico_cme',
        'motivo_registro_tardio_cme',
        'use_id',
        'status_id',
    ];

    protected $casts = [
        'fecha_cme'         => 'date',
        'tipo_atencion_cme' => 'string',
    ];

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'paciente_per_id', 'id_per');
    }

    public function medico(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'medico_per_id', 'id_per');
    }

    public function consultorio(): BelongsTo
    {
        return $this->belongsTo(Consultorio::class, 'csr_id', 'id_csr');
    }

    public function enfermedades(): BelongsToMany
    {
        return $this->belongsToMany(Enfermedad::class, 'consulta_enfermedad', 'cme_id', 'efm_id', 'id_cme', 'id_efm')
            ->withTimestamps();
    }

    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'use_id', 'id_use');
    }

    public function receta(): HasOne
    {
        return $this->hasOne(RecetasMedica::class, 'cme_id', 'id_cme');
    }

    public function fechaRegistro(): string
    {
        return ($this->created_at ?? now())->toDateString();
    }

    public function esRegistroTardio(): bool
    {
        return $this->fecha_cme !== null && $this->fecha_cme->toDateString() !== $this->fechaRegistro();
    }

    public function tipoAtencion(): string
    {
        return $this->tipo_atencion_cme ?: self::TIPO_CONSULTA;
    }

    public function esConsultaMedica(): bool
    {
        return $this->tipoAtencion() === self::TIPO_CONSULTA;
    }

    public function esAtencionEnfermeria(): bool
    {
        return $this->tipoAtencion() === self::TIPO_ENFERMERIA;
    }

    public function esEmergencia(): bool
    {
        return $this->tipoAtencion() === self::TIPO_EMERGENCIA;
    }

    public function getTipoAtencionLabelAttribute(): string
    {
        return self::ETIQUETAS_TIPO_ATENCION[$this->tipoAtencion()] ?? self::ETIQUETAS_TIPO_ATENCION[self::TIPO_CONSULTA];
    }

    public function requiereRecetacion(): bool
    {
        return $this->esConsultaMedica();
    }

    public function requiereDispensacion(): bool
    {
        return !$this->esAtencionEnfermeria();
    }

    public function tieneRecetaMedica(): bool
    {
        if (!$this->esConsultaMedica()) {
            return false;
        }

        if (!$this->relationLoaded('receta')) {
            $this->load('receta');
        }

        return $this->receta !== null && !$this->receta->esOrdenEmergencia();
    }

    public function tieneRecipeImprimible(): bool
    {
        return $this->tieneRecetaMedica();
    }

    /**
     * Garantiza la orden interna de dispensación (sin récipe imprimible) para emergencias.
     */
    public function obtenerOCrearOrdenEmergencia(?int $usuarioId = null): RecetasMedica
    {
        if (!$this->relationLoaded('receta')) {
            $this->load('receta');
        }

        if ($this->receta) {
            return $this->receta;
        }

        $receta = $this->receta()->create([
            'paciente_per_id'         => $this->pacienteIdParaReceta(),
            'medico_per_id'           => $this->medicoIdParaReceta($usuarioId),
            'fecha_emision_rme'       => $this->fecha_cme?->toDateString() ?? now()->toDateString(),
            'fecha_vigencia_rme'      => null,
            'descripcion_rme'         => $this->motivo_emergencia_cme ?: $this->motivo_cme,
            'estado_rme'              => self::RECETA_ABIERTA,
            'es_orden_emergencia_rme' => true,
        ]);

        $this->setRelation('receta', $receta);

        return $receta;
    }

    public function getPasoActualAttribute(): string
    {
        if ($this->esAtencionEnfermeria()) {
            return 'completa';
        }

        if (!$this->relationLoaded('receta')) {
            $this->load('receta');
        }

        if ($this->esEmergencia()) {
            return $this->receta && (int) $this->receta->estado_rme === self::RECETA_CERRADA
                ? 'completa'
                : 'dispensacion';
        }

        if (!$this->receta) {
            return 'receta';
        }

        return (int) $this->receta->estado_rme === self::RECETA_CERRADA ? 'completa' : 'dispensacion';
    }

    /**
     * Indica si la receta de la consulta ya tiene entregas registradas.
     */
    public function tieneDispensaciones(): bool
    {
        if (!$this->receta) {
            return false;
        }

        return Dispensacion::where('rme_id', $this->receta->id_rme)->exists();
    }

    /**
     * Una consulta solo es editable mientras no tenga entregas.
     */
    public function esEditable(): bool
    {
        return !$this->tieneDispensaciones();
    }

    /**
     * ID del paciente que se usará en la receta.
     */
    public function pacienteIdParaReceta(): ?int
    {
        return $this->paciente_per_id ?? $this->paciente?->id_per;
    }

    /**
     * ID del médico que se usará en la receta.
     */
    public function medicoIdParaReceta(?int $usuarioFallback = null): ?int
    {
        return $this->medico_per_id
            ?? $this->medico?->id_per
            ?? $usuarioFallback;
    }

    public static function crear(array $data, int $creadoPor): self
    {
        return self::create(array_merge($data, ['use_id' => $creadoPor]));
    }

    /**
     * Registra una consulta nueva junto con sus enfermedades (y orden interna si es emergencia).
     */
    public static function registrar(array $data, array $enfermedadesIds, int $creadoPor): self
    {
        return DB::transaction(function () use ($data, $enfermedadesIds, $creadoPor) {
            $consulta = self::crear($data, $creadoPor);

            if (!empty($enfermedadesIds)) {
                $consulta->enfermedades()->attach($enfermedadesIds);
            }

            if ($consulta->esEmergencia()) {
                $consulta->obtenerOCrearOrdenEmergencia($consulta->medico_per_id);
            }

            return $consulta;
        });
    }

    /**
     * Actualiza la consulta, sus enfermedades y mantiene la receta/orden sincronizada.
     */
    public function actualizarConEnfermedades(array $data, array $enfermedadesIds): void
    {
        DB::transaction(function () use ($data, $enfermedadesIds) {
            $this->update($data);
            $this->enfermedades()->sync($enfermedadesIds);
            $this->sincronizarReceta();
        });
    }

    /**
     * Copia paciente y médico de la consulta a la receta/orden (y crea la orden si pasa a emergencia).
     */
    public function sincronizarReceta(): void
    {
        if (!$this->relationLoaded('receta')) {
            $this->load('receta');
        }

        if ($this->esEmergencia() && !$this->receta) {
            $this->obtenerOCrearOrdenEmergencia($this->medico_per_id);
            return;
        }

        if (!$this->receta) {
            return;
        }

        $datos = [
            'paciente_per_id' => $this->paciente_per_id,
            'medico_per_id'   => $this->medico_per_id,
        ];

        if ($this->receta->esOrdenEmergencia()) {
            $datos['descripcion_rme'] = $this->motivo_emergencia_cme ?: $this->motivo_cme;
        }

        $this->receta->update($datos);
    }

    public static function listar(
        ?string $buscar = null,
        ?int $consultorioId = null,
        ?int $medicoId = null,
        ?string $rangoFechas = null,
        ?string $estado = null,
        ?string $tipoAtencion = null
    ): LengthAwarePaginator {
        return self::with(['paciente', 'medico', 'consultorio', 'receta.detalles.dispensaciones'])
            ->buscarPaciente($buscar)
            ->delConsultorio($consultorioId)
            ->delMedico($medicoId)
            ->enRangoFechas($rangoFechas)
            ->conEstadoFlujo($estado)
            ->conTipoAtencion($tipoAtencion)
            ->latest('consulta_medica.fecha_cme')
            ->latest('consulta_medica.id_cme')
            ->paginate(10)
            ->withQueryString();
    }

    public function scopeBuscarPaciente(Builder $query, ?string $buscar): Builder
    {
        if (!$buscar) {
            return $query;
        }

        return $query->whereHas('paciente', function ($q) use ($buscar) {
            $q->where('nombres_per', 'like', "%{$buscar}%")
                ->orWhere('apellidos_per', 'like', "%{$buscar}%")
                ->orWhere('cedula_per', 'like', "%{$buscar}%");
        });
    }

    /**
     * Rango con formato "Y-m-d to Y-m-d" (flatpickr) o una sola fecha.
     */
    public function scopeEnRangoFechas(Builder $query, ?string $rangoFechas): Builder
    {
        if (!$rangoFechas) {
            return $query;
        }

        $fechas = explode(' to ', $rangoFechas);

        return count($fechas) === 2
            ? $query->whereBetween('consulta_medica.fecha_cme', [$fechas[0], $fechas[1]])
            : $query->whereDate('consulta_medica.fecha_cme', $fechas[0]);
    }

    public function scopeConTipoAtencion(Builder $query, ?string $tipo): Builder
    {
        if (!$tipo || !in_array($tipo, self::TIPOS_ATENCION, true)) {
            return $query;
        }

        return $query->where('consulta_medica.tipo_atencion_cme', $tipo);
    }

    /**
     * Estado del flujo usado en el listado (pendiente / completado).
     */
    public function scopeConEstadoFlujo(Builder $query, ?string $estado): Builder
    {
        return match ($estado) {
            self::FILTRO_PENDIENTE => $query
                ->where('consulta_medica.tipo_atencion_cme', '!=', self::TIPO_ENFERMERIA)
                ->where(function ($sub) {
                    $sub->doesntHave('receta')
                        ->orWhereHas('receta', fn($r) => $r->where('receta_medica.estado_rme', self::RECETA_ABIERTA));
                }),
            self::FILTRO_COMPLETADO => $query->where(function ($sub) {
                $sub->where('consulta_medica.tipo_atencion_cme', self::TIPO_ENFERMERIA)
                    ->orWhereHas('receta', fn($r) => $r->where('receta_medica.estado_rme', self::RECETA_CERRADA));
            }),
            default => $query,
        };
    }

    public function scopeDelPeriodo($query, ?string $inicio, ?string $fin)
    {
        if ($inicio && $fin) {
            $query->whereBetween('consulta_medica.fecha_cme', [$inicio, $fin]);
        }
        return $query;
    }

    public function scopeDelMedico($query, ?int $medicoId)
    {
        if ($medicoId) {
            $query->where('consulta_medica.medico_per_id', $medicoId);
        }
        return $query;
    }

    public function scopeDelConsultorio($query, ?int $consultorioId)
    {
        if ($consultorioId) {
            $query->where('consulta_medica.csr_id', $consultorioId);
        }
        return $query;
    }

    public function scopeConEnfermedades($query, array $enfermedadIds)
    {
        if (!empty($enfermedadIds)) {
            $query->whereHas('enfermedades', fn($q) => $q->whereIn('enfermedad.id_efm', $enfermedadIds));
        }
        return $query;
    }

    public function scopeConEstadoReceta($query, ?string $estado)
    {
        if (!$estado) {
            return $query;
        }

        $detalleConPendiente = function ($d) {
            $d->whereColumn('detalle_receta_medica.cantidad_drm', '<', 'detalle_receta_medica.cantidad_prescrita_drm');
        };

        return match ($estado) {
            // Tiene receta médica real (excluye órdenes internas de emergencia)
            'con_receta' => $query->whereHas(
                'receta',
                fn($r) => $r->where('receta_medica.es_orden_emergencia_rme', false)
            ),

            // No tiene receta médica real
            'sin_receta' => $query->where(function ($sub) {
                $sub->doesntHave('receta')
                    ->orWhereHas('receta', fn($r) => $r->where('receta_medica.es_orden_emergencia_rme', true));
            }),

            // Receta completamente dispensada: ≥1 detalle y ninguno pendiente
            'completado' => $query->whereHas('receta', function ($r) use ($detalleConPendiente) {
                $r->where('receta_medica.es_orden_emergencia_rme', false)
                    ->has('detalles')
                    ->whereDoesntHave('detalles', $detalleConPendiente);
            }),

            // Receta emitida pero sin ninguna dispensación
            'sin_dispensacion' => $query->whereHas('receta', function ($r) {
                $r->where('receta_medica.es_orden_emergencia_rme', false)
                    ->whereDoesntHave('detalles.dispensaciones');
            }),

            // Todo lo que NO está completado (catch-all)
            'con_pendientes' => $query->whereDoesntHave('receta', function ($r) use ($detalleConPendiente) {
                $r->where('receta_medica.es_orden_emergencia_rme', false)
                    ->has('detalles')
                    ->whereDoesntHave('detalles', $detalleConPendiente);
            }),

            default => $query,
        };
    }

    public function scopeConPacienteFiltros($query, ?string $perfil, ?string $pnf)
    {
        if (!$perfil && !$pnf) {
            return $query;
        }

        return $query->whereHas('paciente', function ($u) use ($perfil, $pnf) {
            if ($perfil) {
                $u->whereHas('perfil', fn($p) => $p->where('nombre_perfil', $perfil));
            }
            if ($pnf) {
                $u->whereHas('personaPnf.pnf', fn($p) => $p->where('nombre_prg', $pnf));
            }
        });
    }

    public const CARGA_CONSTANCIA = ['paciente', 'medico', 'consultorio'];

    public function numeroConstancia(): string
    {
        return sprintf(
            'CS-%s-%06d',
            $this->fecha_cme?->format('Y') ?? now()->format('Y'),
            $this->id_cme
        );
    }

    /**
     * PNF del paciente, o null si no es estudiante.
     */
    public function programaDelPaciente(): ?string
    {
        $personaPnf = $this->paciente?->personaPnf;

        if ($personaPnf instanceof \Illuminate\Support\Collection) {
            $personaPnf = $personaPnf->first();
        }

        return $personaPnf?->pnf?->nombre_prg;
    }
}
