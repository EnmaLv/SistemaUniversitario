<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tipo_actividad_bienestar')) {
            Schema::create('tipo_actividad_bienestar', function (Blueprint $table) {
                $table->id('id_tab');
                $table->foreignId('mod_id')->constrained('modulo', 'id_mod')->restrictOnDelete()->cascadeOnUpdate();
                $table->string('nombre_tab', 120);
                $table->string('codigo_tab', 50);
                $table->text('descripcion_tab')->nullable();
                $table->timestamps();
                $table->auditoria();

                $table->unique(['mod_id', 'codigo_tab'], 'tipo_actividad_bienestar_mod_codigo_uq');
            });
        }

        if (! Schema::hasTable('actividad_bienestar')) {
            Schema::create('actividad_bienestar', function (Blueprint $table) {
                $table->id('id_acb');
                $table->foreignId('mod_id')->constrained('modulo', 'id_mod')->restrictOnDelete()->cascadeOnUpdate();
                $table->foreignId('tab_id')->nullable()->constrained('tipo_actividad_bienestar', 'id_tab')->nullOnDelete()->cascadeOnUpdate();
                $table->foreignId('laa_id')->nullable()->constrained('lapso_academico', 'id_laa')->nullOnDelete()->cascadeOnUpdate();
                $table->foreignId('sed_id')->constrained('sede', 'id_sed')->restrictOnDelete()->cascadeOnUpdate();
                $table->foreignId('use_id')->constrained('user', 'id_use')->restrictOnDelete()->cascadeOnUpdate();
                $table->string('nombre_acb', 255);
                $table->text('descripcion_acb')->nullable();
                $table->string('lugar_acb', 255)->nullable();
                $table->string('tipo_acb', 25)->default('esporadica');
                $table->date('fecha_inicio_acb');
                $table->date('fecha_fin_acb');
                $table->string('dias_semana_acb', 80)->nullable();
                $table->boolean('con_inscripcion_acb')->default(true);
                $table->boolean('publicar_homepage_acb')->default(false);
                $table->string('alcance_acb', 30)->default('todos');
                $table->foreignId('prg_id')->nullable()->constrained('programa', 'id_prg')->nullOnDelete()->cascadeOnUpdate();
                $table->string('seccion_acb', 50)->nullable();
                $table->timestamps();
                $table->auditoria();

                $table->index(['mod_id', 'tipo_acb', 'fecha_inicio_acb', 'fecha_fin_acb'], 'actividad_bienestar_mod_tipo_fechas_idx');
            });
        }

        if (! Schema::hasTable('bloque_actividad_bienestar')) {
            Schema::create('bloque_actividad_bienestar', function (Blueprint $table) {
                $table->id('id_bab');
                $table->foreignId('acb_id')->constrained('actividad_bienestar', 'id_acb')->cascadeOnDelete()->cascadeOnUpdate();
                $table->string('dia_semana_bab', 20)->nullable();
                $table->date('fecha_especifica_bab')->nullable();
                $table->time('hora_inicio_bab');
                $table->time('hora_fin_bab');
                $table->integer('cupo_maximo_bab')->nullable();
                $table->text('observaciones_bab')->nullable();
                $table->string('estado_bab', 25)->default('activo');
                $table->string('motivo_cancelacion_bab', 255)->nullable();
                $table->foreignId('use_id')->constrained('user', 'id_use')->restrictOnDelete()->cascadeOnUpdate();
                $table->timestamps();
                $table->auditoria();
            });
        }

        if (! Schema::hasTable('bloque_actividad_deporte')) {
            Schema::create('bloque_actividad_deporte', function (Blueprint $table) {
                $table->id('id_bad');
                $table->foreignId('bab_id')->unique()->constrained('bloque_actividad_bienestar', 'id_bab')->cascadeOnDelete()->cascadeOnUpdate();
                $table->foreignId('acd_id')->constrained('actividad_deportiva', 'id_acd')->restrictOnDelete()->cascadeOnUpdate();
                $table->foreignId('epd_id')->constrained('espacio_deportivo', 'id_epd')->restrictOnDelete()->cascadeOnUpdate();
                $table->timestamps();
                $table->auditoria();

                $table->index('epd_id', 'bloque_actividad_deporte_epd_idx');
            });
        }

        if (! Schema::hasTable('inscripcion_actividad_bienestar')) {
            Schema::create('inscripcion_actividad_bienestar', function (Blueprint $table) {
                $table->id('id_iab');
                $table->foreignId('bab_id')->constrained('bloque_actividad_bienestar', 'id_bab')->cascadeOnDelete()->cascadeOnUpdate();
                $table->foreignId('per_id')->constrained('persona', 'id_per')->restrictOnDelete()->cascadeOnUpdate();
                $table->date('fecha_registro_iab');
                $table->string('origen_iab', 30)->default('manual');
                $table->string('estado_iab', 25)->default('inscrito');
                $table->text('observaciones_iab')->nullable();
                $table->foreignId('use_id')->nullable()->constrained('user', 'id_use')->nullOnDelete()->cascadeOnUpdate();
                $table->timestamps();
                $table->auditoria();

                $table->unique(['bab_id', 'per_id'], 'inscripcion_actividad_bienestar_bab_per_uq');
            });
        }

        if (! Schema::hasTable('preinscripcion_externa_actividad')) {
            Schema::create('preinscripcion_externa_actividad', function (Blueprint $table) {
                $table->id('id_pea');
                $table->foreignId('acb_id')->constrained('actividad_bienestar', 'id_acb')->cascadeOnDelete()->cascadeOnUpdate();
                $table->foreignId('bab_id')->nullable()->constrained('bloque_actividad_bienestar', 'id_bab')->cascadeOnDelete()->cascadeOnUpdate();
                $table->string('nacionalidad_pea', 1)->default('V');
                $table->string('cedula_pea', 15);
                $table->string('nombres_pea', 150);
                $table->string('apellidos_pea', 150);
                $table->string('genero_pea', 25)->default('NO DEFINIDO');
                $table->string('telefono_pea', 40);
                $table->string('correo_pea', 190)->nullable();
                $table->string('institucion_procedencia_pea', 190)->nullable();
                $table->string('estado_pea', 25)->default('pendiente');
                $table->foreignId('per_id_generado')->nullable()->constrained('persona', 'id_per')->nullOnDelete()->cascadeOnUpdate();
                $table->string('ip_origen_pea', 45)->nullable();
                $table->timestamps();
                $table->auditoria();

                $table->unique(['acb_id', 'cedula_pea'], 'preinscripcion_externa_acb_cedula_uq');
            });
        }

        if (! Schema::hasTable('sesion_actividad_bienestar')) {
            Schema::create('sesion_actividad_bienestar', function (Blueprint $table) {
                $table->id('id_sab');
                $table->foreignId('bab_id')->constrained('bloque_actividad_bienestar', 'id_bab')->cascadeOnDelete()->cascadeOnUpdate();
                $table->date('fecha_sab');
                $table->boolean('cerrada_sab')->default(false);
                $table->text('observaciones_sab')->nullable();
                $table->foreignId('cerrada_por_use_id')->nullable()->constrained('user', 'id_use')->nullOnDelete()->cascadeOnUpdate();
                $table->timestamp('cerrada_en_sab')->nullable();
                $table->timestamps();
                $table->auditoria();

                $table->unique(['bab_id', 'fecha_sab'], 'sesion_actividad_bienestar_bab_fecha_uq');
            });
        }

        if (! Schema::hasTable('asistencia_actividad_bienestar')) {
            Schema::create('asistencia_actividad_bienestar', function (Blueprint $table) {
                $table->id('id_aab');
                $table->foreignId('sab_id')->constrained('sesion_actividad_bienestar', 'id_sab')->cascadeOnDelete()->cascadeOnUpdate();
                $table->foreignId('per_id')->constrained('persona', 'id_per')->restrictOnDelete()->cascadeOnUpdate();
                $table->foreignId('iab_id')->nullable()->constrained('inscripcion_actividad_bienestar', 'id_iab')->nullOnDelete()->cascadeOnUpdate();
                $table->foreignId('ied_id')->nullable()->constrained('integrante_equipo_deporte', 'id_ied')->nullOnDelete()->cascadeOnUpdate();
                $table->foreignId('prg_id')->nullable()->constrained('programa', 'id_prg')->nullOnDelete()->cascadeOnUpdate();
                $table->string('semestre_aab', 30)->nullable();
                $table->string('estado_aab', 20)->default('presente');
                $table->timestamps();
                $table->auditoria();

                $table->unique(['sab_id', 'per_id'], 'asistencia_actividad_bienestar_sab_per_uq');
            });
        }

        if (! Schema::hasTable('persona_universidad_externa')) {
            Schema::create('persona_universidad_externa', function (Blueprint $table) {
                $table->id('id_pue');
                $table->foreignId('per_id')->unique()->constrained('persona', 'id_per')->cascadeOnDelete()->cascadeOnUpdate();
                $table->foreignId('uni_id')->constrained('universidad', 'id_uni')->restrictOnDelete()->cascadeOnUpdate();
                $table->string('carrera_externa_pue', 190)->nullable();
                $table->string('lider_delegacion_pue', 190)->nullable();
                $table->timestamps();
                $table->auditoria();
            });
        }

        $this->sembrarTiposIniciales();
        $mapaBloques = $this->migrarDatosDeportes();
        $this->adaptarTorneosYEquipos($mapaBloques);

        Schema::dropIfExists('asistencia_deportiva');
        Schema::dropIfExists('sesion_asistencia_deportiva');
        Schema::dropIfExists('inscripcion_deportiva');
        Schema::dropIfExists('horario_deportivo');
        Schema::dropIfExists('calendario_deportivo');
    }

    public function down(): void
    {
        if (! Schema::hasTable('calendario_deportivo')) {
            Schema::create('calendario_deportivo', function (Blueprint $table) {
                $table->id('id_cld');
                $table->string('nombre_cld');
                $table->text('descripcion_cld')->nullable();
                $table->date('fecha_inicio_cld');
                $table->date('fecha_fin_cld');
                $table->string('tipo_cld', 20)->default('esporadica');
                $table->string('dias_semana_cld', 80)->nullable();
                $table->string('seccion_cld', 50)->nullable();
                $table->boolean('con_inscripcion_cld')->default(true);
                $table->foreignId('prg_id')->nullable()->constrained('programa', 'id_prg')->nullOnDelete()->cascadeOnUpdate();
                $table->foreignId('sed_id')->constrained('sede', 'id_sed')->restrictOnDelete()->cascadeOnUpdate();
                $table->foreignId('use_id')->constrained('user', 'id_use')->restrictOnDelete()->cascadeOnUpdate();
                $table->timestamps();
                $table->auditoria();
            });
        }

        if (! Schema::hasTable('horario_deportivo')) {
            Schema::create('horario_deportivo', function (Blueprint $table) {
                $table->id('id_hde');
                $table->string('dia_semana_hde', 20)->nullable();
                $table->date('fecha_especifica_hde')->nullable();
                $table->time('hora_inicio_hde');
                $table->time('hora_fin_hde');
                $table->integer('cupo_maximo_hde')->nullable();
                $table->text('observaciones_hde')->nullable();
                $table->string('estado_hde', 20)->default('activo');
                $table->text('motivo_cancelacion_hde')->nullable();
                $table->foreignId('cld_id')->constrained('calendario_deportivo', 'id_cld')->cascadeOnDelete()->cascadeOnUpdate();
                $table->foreignId('acd_id')->constrained('actividad_deportiva', 'id_acd')->restrictOnDelete()->cascadeOnUpdate();
                $table->foreignId('epd_id')->constrained('espacio_deportivo', 'id_epd')->restrictOnDelete()->cascadeOnUpdate();
                $table->foreignId('use_id')->constrained('user', 'id_use')->restrictOnDelete()->cascadeOnUpdate();
                $table->timestamps();
                $table->auditoria();
            });
        }

        if (! Schema::hasTable('inscripcion_deportiva')) {
            Schema::create('inscripcion_deportiva', function (Blueprint $table) {
                $table->id('id_ide');
                $table->date('fecha_registro_ide');
                $table->string('estado_ide', 20)->default('inscrito');
                $table->text('observaciones_ide')->nullable();
                $table->foreignId('hde_id')->constrained('horario_deportivo', 'id_hde')->cascadeOnDelete()->cascadeOnUpdate();
                $table->foreignId('per_id')->constrained('persona', 'id_per')->restrictOnDelete()->cascadeOnUpdate();
                $table->foreignId('use_id')->nullable()->constrained('user', 'id_use')->restrictOnDelete()->cascadeOnUpdate();
                $table->timestamps();
                $table->auditoria();
                $table->unique(['hde_id', 'per_id']);
            });
        }

        if (! Schema::hasTable('sesion_asistencia_deportiva')) {
            Schema::create('sesion_asistencia_deportiva', function (Blueprint $table) {
                $table->id('id_sad');
                $table->foreignId('hde_id')->constrained('horario_deportivo', 'id_hde')->cascadeOnDelete()->cascadeOnUpdate();
                $table->date('fecha_sad');
                $table->boolean('cerrada_sad')->default(false);
                $table->timestamp('cerrada_en_sad')->nullable();
                $table->foreignId('cerrada_por_use_id')->nullable()->constrained('user', 'id_use')->restrictOnDelete()->cascadeOnUpdate();
                $table->timestamps();
                $table->auditoria();
                $table->unique(['hde_id', 'fecha_sad']);
            });
        }

        if (! Schema::hasTable('asistencia_deportiva')) {
            Schema::create('asistencia_deportiva', function (Blueprint $table) {
                $table->id('id_asd');
                $table->foreignId('sad_id')->constrained('sesion_asistencia_deportiva', 'id_sad')->cascadeOnDelete()->cascadeOnUpdate();
                $table->foreignId('per_id')->constrained('persona', 'id_per')->restrictOnDelete()->cascadeOnUpdate();
                $table->foreignId('ide_id')->nullable()->constrained('inscripcion_deportiva', 'id_ide')->nullOnDelete()->cascadeOnUpdate();
                $table->foreignId('ied_id')->nullable()->constrained('integrante_equipo_deporte', 'id_ied')->nullOnDelete()->cascadeOnUpdate();
                $table->string('estado_asd', 20)->default('presente');
                $table->timestamps();
                $table->auditoria();
                $table->unique(['sad_id', 'per_id']);
            });
        }

        if (Schema::hasTable('equipo_torneo_deportivo')) {
            Schema::table('equipo_torneo_deportivo', function (Blueprint $table) {
                if (Schema::hasColumn('equipo_torneo_deportivo', 'uni_id')) {
                    $table->dropForeign(['uni_id']);
                    $table->dropColumn('uni_id');
                }
                if (Schema::hasColumn('equipo_torneo_deportivo', 'lider_delegacion_etd')) {
                    $table->dropColumn('lider_delegacion_etd');
                }
            });
        }

        if (Schema::hasTable('torneo_deportivo')) {
            Schema::table('torneo_deportivo', function (Blueprint $table) {
                if (Schema::hasColumn('torneo_deportivo', 'bab_id')) {
                    $table->dropForeign(['bab_id']);
                    $table->dropColumn('bab_id');
                }
                if (! Schema::hasColumn('torneo_deportivo', 'hde_id')) {
                    $table->foreignId('hde_id')->nullable()->constrained('horario_deportivo', 'id_hde')->restrictOnDelete()->cascadeOnUpdate();
                }
            });
        }

        Schema::dropIfExists('persona_universidad_externa');
        Schema::dropIfExists('asistencia_actividad_bienestar');
        Schema::dropIfExists('sesion_actividad_bienestar');
        Schema::dropIfExists('preinscripcion_externa_actividad');
        Schema::dropIfExists('inscripcion_actividad_bienestar');
        Schema::dropIfExists('bloque_actividad_deporte');
        Schema::dropIfExists('bloque_actividad_bienestar');
        Schema::dropIfExists('actividad_bienestar');
        Schema::dropIfExists('tipo_actividad_bienestar');
    }

    private function sembrarTiposIniciales(): void
    {
        if (! Schema::hasTable('modulo')) {
            return;
        }

        $modulos = DB::table('modulo')->whereNull('deleted_at')->get(['id_mod', 'key_mod']);
        $ahora = now();

        $definiciones = [
            'psicologia' => [
                'taller'             => 'Taller',
                'charla'             => 'Charla',
                'orientacion_grupal' => 'Orientación grupal',
                'jornada'            => 'Jornada preventiva',
            ],
            'deporte' => [
                'entrenamiento'    => 'Entrenamiento',
                'evento_deportivo' => 'Evento deportivo',
                'recreacion'       => 'Actividad recreativa',
                'torneo'           => 'Torneo',
            ],
        ];

        foreach ($modulos as $modulo) {
            $clave = mb_strtolower((string) $modulo->key_mod);
            $tipos = $definiciones[$clave] ?? ['evento_general' => 'Actividad general'];

            foreach ($tipos as $codigo => $nombre) {
                $existe = DB::table('tipo_actividad_bienestar')
                    ->where('mod_id', $modulo->id_mod)
                    ->where('codigo_tab', $codigo)
                    ->exists();

                if (! $existe) {
                    DB::table('tipo_actividad_bienestar')->insert([
                        'mod_id'     => $modulo->id_mod,
                        'nombre_tab' => $nombre,
                        'codigo_tab' => $codigo,
                        'status_id'  => 1,
                        'created_at' => $ahora,
                        'updated_at' => $ahora,
                    ]);
                }
            }
        }
    }

    private function migrarDatosDeportes(): array
    {
        $mapaBloques = [];

        if (! Schema::hasTable('calendario_deportivo') || ! DB::table('calendario_deportivo')->exists()) {
            return $mapaBloques;
        }

        $modDeporteId = DB::table('modulo')->whereRaw('LOWER(key_mod) = ?', ['deporte'])->value('id_mod');

        if (! $modDeporteId) {
            $modDeporteId = DB::table('modulo')->insertGetId([
                'key_mod'         => 'deporte',
                'nombre_mod'      => 'Deporte',
                'descripcion_mod' => 'Módulo de deporte',
                'status_id'       => 1,
                'created_at'      => now(),
                'updated_at'      => now(),
            ], 'id_mod');

            $this->sembrarTiposIniciales();
        }

        $tiposDeporte = DB::table('tipo_actividad_bienestar')
            ->where('mod_id', $modDeporteId)
            ->pluck('id_tab', 'codigo_tab')
            ->all();

        $lapsoActivoId = Schema::hasTable('lapso_academico')
            ? DB::table('lapso_academico')
                ->where('status_id', 1)
                ->where('es_actual_laa', true)
                ->whereNull('deleted_at')
                ->orderByDesc('id_laa')
                ->value('id_laa')
            : null;

        $mapaCalendarios = [];

        foreach (DB::table('calendario_deportivo')->orderBy('id_cld')->get() as $cld) {
            $tabId = match ($cld->tipo_cld ?? 'esporadica') {
                'torneo'     => $tiposDeporte['torneo'] ?? null,
                'recurrente' => $tiposDeporte['entrenamiento'] ?? null,
                default      => $tiposDeporte['evento_deportivo'] ?? null,
            };

            $mapaCalendarios[$cld->id_cld] = DB::table('actividad_bienestar')->insertGetId([
                'mod_id'                => $modDeporteId,
                'tab_id'                => $tabId,
                'laa_id'                => $lapsoActivoId,
                'sed_id'                => $cld->sed_id,
                'use_id'                => $cld->use_id,
                'nombre_acb'            => $cld->nombre_cld,
                'descripcion_acb'       => $cld->descripcion_cld,
                'lugar_acb'             => null,
                'tipo_acb'              => $cld->tipo_cld ?? 'esporadica',
                'fecha_inicio_acb'      => $cld->fecha_inicio_cld,
                'fecha_fin_acb'         => $cld->fecha_fin_cld,
                'dias_semana_acb'       => $cld->dias_semana_cld ?? null,
                'con_inscripcion_acb'   => (bool) ($cld->con_inscripcion_cld ?? true),
                'publicar_homepage_acb' => false,
                'alcance_acb'           => 'todos',
                'prg_id'                => $cld->prg_id ?? null,
                'seccion_acb'           => $cld->seccion_cld ?? null,
                'status_id'             => $cld->status_id ?? 1,
                'created_at'            => $cld->created_at,
                'updated_at'            => $cld->updated_at,
                'deleted_at'            => $cld->deleted_at,
                'created_id'            => $cld->created_id,
                'updated_id'            => $cld->updated_id,
            ], 'id_acb');
        }

        if (Schema::hasTable('horario_deportivo')) {
            foreach (DB::table('horario_deportivo')->orderBy('id_hde')->get() as $hde) {
                $acbId = $mapaCalendarios[$hde->cld_id] ?? null;
                if (! $acbId) {
                    continue;
                }

                $babId = DB::table('bloque_actividad_bienestar')->insertGetId([
                    'acb_id'                 => $acbId,
                    'dia_semana_bab'         => $hde->dia_semana_hde,
                    'fecha_especifica_bab'   => $hde->fecha_especifica_hde,
                    'hora_inicio_bab'        => $hde->hora_inicio_hde,
                    'hora_fin_bab'           => $hde->hora_fin_hde,
                    'cupo_maximo_bab'        => $hde->cupo_maximo_hde,
                    'observaciones_bab'      => $hde->observaciones_hde,
                    'estado_bab'             => $hde->estado_hde ?? 'activo',
                    'motivo_cancelacion_bab' => $hde->motivo_cancelacion_hde !== null ? mb_substr((string) $hde->motivo_cancelacion_hde, 0, 255) : null,
                    'use_id'                 => $hde->use_id,
                    'status_id'              => $hde->status_id ?? 1,
                    'created_at'             => $hde->created_at,
                    'updated_at'             => $hde->updated_at,
                    'deleted_at'             => $hde->deleted_at,
                    'created_id'             => $hde->created_id,
                    'updated_id'             => $hde->updated_id,
                ], 'id_bab');

                $mapaBloques[$hde->id_hde] = $babId;

                DB::table('bloque_actividad_deporte')->insert([
                    'bab_id'     => $babId,
                    'acd_id'     => $hde->acd_id,
                    'epd_id'     => $hde->epd_id,
                    'status_id'  => $hde->status_id ?? 1,
                    'created_at' => $hde->created_at,
                    'updated_at' => $hde->updated_at,
                    'deleted_at' => $hde->deleted_at,
                    'created_id' => $hde->created_id,
                    'updated_id' => $hde->updated_id,
                ]);
            }
        }

        $mapaInscripciones = [];

        if (Schema::hasTable('inscripcion_deportiva')) {
            foreach (DB::table('inscripcion_deportiva')->orderBy('id_ide')->get() as $ide) {
                $babId = $mapaBloques[$ide->hde_id] ?? null;
                if (! $babId) {
                    continue;
                }

                $mapaInscripciones[$ide->id_ide] = DB::table('inscripcion_actividad_bienestar')->insertGetId([
                    'bab_id'             => $babId,
                    'per_id'             => $ide->per_id,
                    'fecha_registro_iab' => $ide->fecha_registro_ide,
                    'origen_iab'         => 'manual',
                    'estado_iab'         => $ide->estado_ide ?? 'inscrito',
                    'observaciones_iab'  => $ide->observaciones_ide,
                    'use_id'             => $ide->use_id,
                    'status_id'          => $ide->status_id ?? 1,
                    'created_at'         => $ide->created_at,
                    'updated_at'         => $ide->updated_at,
                    'deleted_at'         => $ide->deleted_at,
                    'created_id'         => $ide->created_id,
                    'updated_id'         => $ide->updated_id,
                ], 'id_iab');
            }
        }

        $mapaSesiones = [];

        if (Schema::hasTable('sesion_asistencia_deportiva')) {
            foreach (DB::table('sesion_asistencia_deportiva')->orderBy('id_sad')->get() as $sad) {
                $babId = $mapaBloques[$sad->hde_id] ?? null;
                if (! $babId) {
                    continue;
                }

                $mapaSesiones[$sad->id_sad] = DB::table('sesion_actividad_bienestar')->insertGetId([
                    'bab_id'             => $babId,
                    'fecha_sab'          => $sad->fecha_sad,
                    'cerrada_sab'        => (bool) $sad->cerrada_sad,
                    'observaciones_sab'  => null,
                    'cerrada_por_use_id' => $sad->cerrada_por_use_id,
                    'cerrada_en_sab'     => $sad->cerrada_en_sad,
                    'status_id'          => $sad->status_id ?? 1,
                    'created_at'         => $sad->created_at,
                    'updated_at'         => $sad->updated_at,
                    'deleted_at'         => $sad->deleted_at,
                    'created_id'         => $sad->created_id,
                    'updated_id'         => $sad->updated_id,
                ], 'id_sab');
            }
        }

        if (Schema::hasTable('asistencia_deportiva')) {
            $programasPorPersona = DB::table('persona_programa')
                ->whereNull('deleted_at')
                ->orderBy('id_pep')
                ->pluck('prg_id', 'per_id');

            $semestresPorPersona = DB::table('persona')
                ->pluck('semestre_per', 'id_per');

            foreach (DB::table('asistencia_deportiva')->orderBy('id_asd')->get() as $asd) {
                $sabId = $mapaSesiones[$asd->sad_id] ?? null;
                if (! $sabId) {
                    continue;
                }

                DB::table('asistencia_actividad_bienestar')->insert([
                    'sab_id'       => $sabId,
                    'per_id'       => $asd->per_id,
                    'iab_id'       => $asd->ide_id ? ($mapaInscripciones[$asd->ide_id] ?? null) : null,
                    'ied_id'       => $asd->ied_id ?? null,
                    'prg_id'       => $programasPorPersona[$asd->per_id] ?? null,
                    'semestre_aab' => $semestresPorPersona[$asd->per_id] ?? null,
                    'estado_aab'   => $asd->estado_asd ?? 'presente',
                    'status_id'    => $asd->status_id ?? 1,
                    'created_at'   => $asd->created_at,
                    'updated_at'   => $asd->updated_at,
                    'deleted_at'   => $asd->deleted_at,
                    'created_id'   => $asd->created_id,
                    'updated_id'   => $asd->updated_id,
                ]);
            }
        }

        return $mapaBloques;
    }

    private function adaptarTorneosYEquipos(array $mapaBloques): void
    {
        if (Schema::hasTable('torneo_deportivo')) {
            if (! Schema::hasColumn('torneo_deportivo', 'bab_id')) {
                Schema::table('torneo_deportivo', function (Blueprint $table) {
                    $table->unsignedBigInteger('bab_id')->nullable()->after('estado_tde');
                });
            }

            if (Schema::hasColumn('torneo_deportivo', 'hde_id')) {
                foreach (DB::table('torneo_deportivo')->get(['id_tde', 'hde_id']) as $torneo) {
                    $babId = $mapaBloques[$torneo->hde_id] ?? null;
                    if ($babId) {
                        DB::table('torneo_deportivo')
                            ->where('id_tde', $torneo->id_tde)
                            ->update(['bab_id' => $babId]);
                    }
                }

                Schema::table('torneo_deportivo', function (Blueprint $table) {
                    $table->dropForeign(['hde_id']);
                    $table->dropColumn('hde_id');
                });
            }

            Schema::table('torneo_deportivo', function (Blueprint $table) {
                $table->unsignedBigInteger('bab_id')->nullable(false)->change();
                $table->foreign('bab_id')->references('id_bab')->on('bloque_actividad_bienestar')->restrictOnDelete()->cascadeOnUpdate();
            });
        }

        if (Schema::hasTable('equipo_torneo_deportivo')) {
            Schema::table('equipo_torneo_deportivo', function (Blueprint $table) {
                if (! Schema::hasColumn('equipo_torneo_deportivo', 'uni_id')) {
                    $table->foreignId('uni_id')->nullable()->after('prg_id')->constrained('universidad', 'id_uni')->nullOnDelete()->cascadeOnUpdate();
                }

                if (! Schema::hasColumn('equipo_torneo_deportivo', 'lider_delegacion_etd')) {
                    $table->string('lider_delegacion_etd', 190)->nullable()->after('uni_id');
                }
            });
        }
    }
};
