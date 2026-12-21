<?php

namespace App\Support\Deportes;

use App\Models\Bienestar\BloqueActividadBienestar;
use App\Models\Bienestar\InscripcionActividadBienestar;
use App\Models\Bienestar\PreinscripcionExternaActividad;
use App\Models\Deporte\DeporteHorario;
use App\Models\Deporte\InscripcionDeportiva;
use App\Models\Perfil;
use App\Models\Persona;
use App\Support\Auditoria\Bitacora;
use App\Support\Cuentas\Cedula;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ServicioInscripcion
{
    public static function buscarPersona(?string $cedula): ?Persona
    {
        $normalizada = Cedula::normalizar($cedula);

        if ($normalizada === null) {
            return null;
        }

        $variantes = [$normalizada];

        foreach (['V', 'E'] as $prefijo) {
            $variantes[] = $prefijo . $normalizada;
            $variantes[] = $prefijo . '-' . $normalizada;
        }

        return Persona::query()
            ->whereNull('deleted_at')
            ->whereIn('cedula_per', $variantes)
            ->orderBy('id_per')
            ->first();
    }

    public static function personaPorCedula(?string $cedula, string $campo = 'cedula'): Persona
    {
        if (Cedula::normalizar($cedula) === null) {
            throw ValidationException::withMessages([$campo => 'La cédula "' . trim((string) $cedula) . '" no es válida. Escríbela solo con números, por ejemplo 12345678.']);
        }

        $persona = static::buscarPersona($cedula);

        if (! $persona) {
            throw ValidationException::withMessages([$campo => 'No hay ninguna persona registrada con la cédula ' . Cedula::normalizar($cedula) . '. Pide que la registren primero en Personas.']);
        }

        if ((int) $persona->status_id !== 1) {
            throw ValidationException::withMessages([$campo => 'La persona con la cédula ' . $persona->cedula_per . ' está inactiva en el sistema.']);
        }

        return $persona;
    }

    public static function separarCedulas(?string $texto): array
    {
        $resultado = [];

        foreach (preg_split('/[\r\n,;\t]+/u', (string) $texto) ?: [] as $trozo) {
            $trozo = trim($trozo);

            if ($trozo === '') {
                continue;
            }

            if (Cedula::normalizar($trozo) === null && preg_match('/\s/u', $trozo)) {
                foreach (preg_split('/\s+/u', $trozo) ?: [] as $parte) {
                    if (trim($parte) !== '') {
                        $resultado[] = trim($parte);
                    }
                }

                continue;
            }

            $resultado[] = $trozo;
        }

        return $resultado;
    }

    public static function inscribir(
        BloqueActividadBienestar $horario,
        ?string $cedula,
        ?string $observaciones = null,
        string $origen = InscripcionActividadBienestar::ORIGEN_MANUAL
    ): InscripcionDeportiva {
        $persona = static::personaPorCedula($cedula);

        return static::inscribirPersona($horario, $persona, $observaciones, $origen);
    }

    public static function inscribirPersona(
        BloqueActividadBienestar $horario,
        Persona $persona,
        ?string $observaciones = null,
        string $origen = InscripcionActividadBienestar::ORIGEN_MANUAL
    ): InscripcionDeportiva {
        return DB::transaction(function () use ($horario, $persona, $observaciones, $origen) {
            $bloqueado = BloqueActividadBienestar::query()
                ->todasLasSedes()
                ->with([
                    'actividadBienestar' => fn ($q) => $q->todasLasSedes()->with('modulo'),
                    'detalleDeporte.actividadDeportiva',
                ])
                ->whereKey($horario->getKey())
                ->lockForUpdate()
                ->first();

            $actividad = $bloqueado?->actividadBienestar;

            if (! $bloqueado || ! $actividad) {
                throw ValidationException::withMessages(['hde_id' => 'La actividad elegida no existe.']);
            }

            if ($actividad->esTorneo()) {
                throw ValidationException::withMessages(['hde_id' => 'En los torneos no hay inscripción individual: agrega a la persona como integrante de un equipo desde la pantalla del torneo.']);
            }

            if (! $actividad->con_inscripcion_acb) {
                throw ValidationException::withMessages(['hde_id' => 'La actividad "' . $actividad->nombre_acb . '" es abierta: no lleva inscripción. Solo se toma la asistencia el día del evento.']);
            }

            if (! $actividad->estaActiva() || ! $bloqueado->estaActivo()) {
                throw ValidationException::withMessages(['hde_id' => 'La actividad está cancelada o terminada y ya no admite inscripciones.']);
            }

            $existente = InscripcionDeportiva::query()
                ->todasLasSedes()
                ->withTrashed()
                ->where('bab_id', $bloqueado->id_bab)
                ->where('per_id', $persona->id_per)
                ->first();

            if ($existente && ! $existente->trashed() && $existente->estaVigente()) {
                throw ValidationException::withMessages(['cedula' => static::nombre($persona) . ' ya está inscrito(a) en este bloque.']);
            }

            $simultanea = InscripcionDeportiva::query()
                ->todasLasSedes()
                ->with(['bloque' => fn ($q) => $q->todasLasSedes()->with('detalleDeporte.actividadDeportiva')])
                ->where('per_id', $persona->id_per)
                ->where('estado_iab', '!=', InscripcionDeportiva::ESTADO_RETIRADO)
                ->whereHas('bloque', fn ($q) => $q->todasLasSedes()
                    ->where('acb_id', $actividad->id_acb)
                    ->where('id_bab', '!=', $bloqueado->id_bab)
                    ->where('estado_bab', BloqueActividadBienestar::ESTADO_ACTIVO)
                    ->where('hora_inicio_bab', '<', $bloqueado->hora_fin_bab)
                    ->where('hora_fin_bab', '>', $bloqueado->hora_inicio_bab))
                ->first();

            if ($simultanea) {
                $nombreSimultanea = $simultanea->bloque?->detalleDeporte?->actividadDeportiva?->nombre_acd ?? 'otro bloque';
                throw ValidationException::withMessages(['cedula' => static::nombre($persona) . ' ya está inscrito(a) en ' . $nombreSimultanea . ', que ocurre a la misma hora en esta actividad.']);
            }

            $ocupados = InscripcionDeportiva::query()
                ->todasLasSedes()
                ->where('bab_id', $bloqueado->id_bab)
                ->where('estado_iab', '!=', InscripcionDeportiva::ESTADO_RETIRADO)
                ->count();

            if ($bloqueado->cupo_maximo_bab !== null && $ocupados >= $bloqueado->cupo_maximo_bab) {
                throw ValidationException::withMessages(['cedula' => 'Ya no hay cupos: este bloque tiene ' . $ocupados . ' de ' . $bloqueado->cupo_maximo_bab . ' inscritos.']);
            }

            $datos = [
                'fecha_registro_iab' => now()->toDateString(),
                'origen_iab'         => $origen,
                'estado_iab'         => InscripcionDeportiva::ESTADO_INSCRITO,
                'observaciones_iab'  => $observaciones,
                'use_id'             => Auth::id(),
                'status_id'          => 1,
            ];

            if ($existente) {
                if ($existente->trashed()) {
                    $existente->restore();
                }

                $existente->fill($datos)->save();
                $inscripcion = $existente;
            } else {
                $inscripcion = InscripcionDeportiva::create($datos + [
                    'bab_id' => $bloqueado->id_bab,
                    'per_id' => $persona->id_per,
                ]);
            }

            $moduloClave = $actividad->modulo?->key_mod ?? 'deporte';
            $nombreBloque = $bloqueado->detalleDeporte?->actividadDeportiva?->nombre_acd ?? ('bloque #' . $bloqueado->id_bab);

            Bitacora::registrar(
                accion: 'inscripcion_actividad_bienestar',
                modulo: $moduloClave,
                tablaAfectada: 'inscripcion_actividad_bienestar',
                registroId: $inscripcion->id_iab,
                datosModificados: [
                    'bab_id'     => $bloqueado->id_bab,
                    'acb_id'     => $actividad->id_acb,
                    'per_id'     => $persona->id_per,
                    'origen_iab' => $origen,
                    'estado_iab' => InscripcionDeportiva::ESTADO_INSCRITO,
                ],
                observacion: 'Inscripción en "' . $actividad->nombre_acb . '" (' . $nombreBloque . ')',
            );

            return $inscripcion;
        });
    }

    public static function retirar(InscripcionActividadBienestar $inscripcion): void
    {
        $anterior = $inscripcion->estado_iab;

        $inscripcion->estado_iab = InscripcionDeportiva::ESTADO_RETIRADO;
        $inscripcion->save();

        Bitacora::registrar(
            accion: 'retiro_inscripcion_deportiva',
            modulo: 'deporte',
            tablaAfectada: 'inscripcion_actividad_bienestar',
            registroId: $inscripcion->id_iab,
            datosAnteriores: ['estado_iab' => $anterior],
            datosModificados: ['estado_iab' => InscripcionDeportiva::ESTADO_RETIRADO],
        );
    }

    public static function confirmarPreinscripcion(PreinscripcionExternaActividad $preinscripcion): InscripcionDeportiva
    {
        return DB::transaction(function () use ($preinscripcion) {
            $registro = PreinscripcionExternaActividad::query()
                ->todasLasSedes()
                ->with(['actividadBienestar' => fn ($q) => $q->todasLasSedes()])
                ->whereKey($preinscripcion->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $registro->estaPendiente()) {
                throw ValidationException::withMessages(['preinscripcion' => 'Esta preinscripción ya fue procesada anteriormente.']);
            }

            $actividad = $registro->actividadBienestar;

            if (! $actividad || ! $actividad->estaActiva()) {
                throw ValidationException::withMessages(['preinscripcion' => 'La actividad asociada no está activa.']);
            }

            $bloque = $registro->bab_id
                ? DeporteHorario::query()->todasLasSedes()->find($registro->bab_id)
                : DeporteHorario::query()->todasLasSedes()->where('acb_id', $actividad->id_acb)->vigentes()->orderBy('hora_inicio_bab')->first();

            if (! $bloque) {
                throw ValidationException::withMessages(['preinscripcion' => 'No hay un bloque activo disponible para confirmar la inscripción.']);
            }

            $persona = static::buscarPersona($registro->cedula_pea);
            $idPerfilExterno = Perfil::idPorNombre(Perfil::ESTUDIANTE_EXTERNO)
                ?? Perfil::idPorNombre(Perfil::COMUNIDAD)
                ?? DB::table('perfil')->where('status_id', 1)->orderBy('id_perfil')->value('id_perfil');

            $primerNombre = mb_strtoupper(trim((string) $registro->nombres_pea), 'UTF-8');
            $segundoNombre = ! empty($registro->segundo_nombre_pea)
                ? mb_strtoupper(trim((string) $registro->segundo_nombre_pea), 'UTF-8')
                : null;
            $primerApellido = mb_strtoupper(trim((string) $registro->apellidos_pea), 'UTF-8');
            $segundoApellido = ! empty($registro->segundo_apellido_pea)
                ? mb_strtoupper(trim((string) $registro->segundo_apellido_pea), 'UTF-8')
                : null;
            $fechaNacimiento = $registro->fecha_nacimiento_pea
                ? $registro->fecha_nacimiento_pea->format('Y-m-d')
                : null;
            $genero = in_array($registro->genero_pea, ['MASCULINO', 'FEMENINO'], true)
                ? $registro->genero_pea
                : 'MASCULINO';
            $correo = $registro->correo_pea
                ? mb_strtolower(trim((string) $registro->correo_pea))
                : ('externo.' . $registro->cedula_pea . '@visitante.uptp.local');

            if (! $persona) {
                $correoOcupado = DB::table('persona')
                    ->whereRaw('LOWER(correo_per) = ?', [$correo])
                    ->exists();
                if ($correoOcupado) {
                    $correo = 'externo.' . $registro->cedula_pea . '@visitante.uptp.local';
                }

                $persona = Persona::create([
                    'cedula_per'           => $registro->cedula_pea,
                    'fecha_nacimiento_per' => $fechaNacimiento,
                    'nombres_per'          => $primerNombre,
                    'segundo_nombre_per'   => $segundoNombre,
                    'apellidos_per'        => $primerApellido,
                    'segundo_apellido_per' => $segundoApellido,
                    'telefono_per'         => trim((string) $registro->telefono_pea) ?: '',
                    'genero_per'           => $genero,
                    'correo_per'           => $correo,
                    'semestre_per'         => null,
                    'id_perfil'            => $idPerfilExterno,
                    'sed_id'               => $actividad->sed_id,
                    'status_id'            => 1,
                ]);
            } elseif ((int) $persona->id_perfil === (int) $idPerfilExterno) {
                $actualizaciones = [];
                if (empty($persona->segundo_nombre_per) && $segundoNombre !== null) {
                    $actualizaciones['segundo_nombre_per'] = $segundoNombre;
                }
                if (empty($persona->segundo_apellido_per) && $segundoApellido !== null) {
                    $actualizaciones['segundo_apellido_per'] = $segundoApellido;
                }
                if (empty($persona->fecha_nacimiento_per) && $fechaNacimiento !== null) {
                    $actualizaciones['fecha_nacimiento_per'] = $fechaNacimiento;
                }
                if ($actualizaciones !== []) {
                    $persona->update($actualizaciones);
                }
            }

            $obs = 'Preinscripción externa confirmada' . ($registro->institucion_procedencia_pea ? ' (' . $registro->institucion_procedencia_pea . ')' : '');

            $inscripcion = static::inscribirPersona(
                $bloque,
                $persona,
                $obs,
                InscripcionActividadBienestar::ORIGEN_PREINSCRIPCION_CONFIRMADA
            );

            $registro->update([
                'estado_pea'      => PreinscripcionExternaActividad::ESTADO_CONFIRMADA,
                'per_id_generado' => $persona->id_per,
                'bab_id'          => $bloque->id_bab,
            ]);

            Bitacora::registrar(
                accion: 'preinscripcion_externa_confirmada',
                modulo: 'deporte',
                tablaAfectada: 'preinscripcion_externa_actividad',
                registroId: $registro->id_pea,
                datosModificados: [
                    'estado_pea'      => PreinscripcionExternaActividad::ESTADO_CONFIRMADA,
                    'per_id_generado' => $persona->id_per,
                    'iab_id'          => $inscripcion->id_iab,
                ],
            );

            return $inscripcion;
        });
    }

    public static function descartarPreinscripcion(PreinscripcionExternaActividad $preinscripcion): void
    {
        if (! $preinscripcion->estaPendiente()) {
            throw ValidationException::withMessages(['preinscripcion' => 'Solo se pueden descartar preinscripciones pendientes.']);
        }

        $preinscripcion->update([
            'estado_pea' => PreinscripcionExternaActividad::ESTADO_DESCARTADA,
        ]);

        Bitacora::registrar(
            accion: 'preinscripcion_externa_descartada',
            modulo: 'deporte',
            tablaAfectada: 'preinscripcion_externa_actividad',
            registroId: $preinscripcion->id_pea,
            datosModificados: ['estado_pea' => PreinscripcionExternaActividad::ESTADO_DESCARTADA],
        );
    }

    public static function nombre(Persona $persona): string
    {
        return trim(implode(' ', array_filter([
            $persona->nombres_per,
            $persona->segundo_nombre_per,
            $persona->apellidos_per,
            $persona->segundo_apellido_per,
        ], fn ($parte) => $parte !== null && trim((string) $parte) !== '')));
    }
}
