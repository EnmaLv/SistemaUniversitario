<?php

namespace Tests\Feature\Seguridad;

use App\Models\Bienestar\ActividadBienestar;
use App\Models\Bienestar\InscripcionActividadBienestar;
use App\Models\Bienestar\PersonaUniversidadExterna;
use App\Models\Bienestar\PreinscripcionExternaActividad;
use App\Models\Deporte\DeporteCalendario;
use App\Models\Deporte\EquipoTorneo;
use App\Models\Deporte\IntegranteEquipo;
use App\Models\Deporte\TorneoDeportivo;
use App\Models\Perfil;
use App\Models\Persona;
use App\Models\salud\Cita;
use App\Models\salud\OrientacionCambioPnf;
use App\Support\Deportes\ServicioActividades;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Rol;

class CorreccionesPredefensaPsicologiaTest extends SeguridadTestCase
{
    use DatosDeportes;

    public function test_preinscripcion_externa_en_homepage_aislada_de_persona_hasta_confirmacion(): void
    {
        $coordinador = $this->crearUsuario('Administrador');
        $this->actingAs($coordinador);

        $actividad = ServicioActividades::guardar([
            'nombre_cld'            => 'Jornada Homepage ' . random_int(1000, 999999),
            'tipo_cld'              => DeporteCalendario::TIPO_ESPORADICA,
            'fecha'                 => Carbon::today()->addDays(5)->toDateString(),
            'con_inscripcion_cld'   => true,
            'publicar_homepage_acb' => true,
            'alcance_acb'           => ActividadBienestar::ALCANCE_TODOS,
            'sed_id'                => $this->sedeA(),
        ], [$this->bloque($this->disciplina(), $this->espacio(), '08:00', '10:00', 20)]);

        Auth::guard()->forgetUser();

        $bloque = $this->primerBloque($actividad);
        $cedulaExterna = $this->cedulaInexistente();

        $this->post(route('actividades.publicas.preinscribir', $actividad->id_acb), [
            'bab_id'                      => $bloque->id_bab,
            'nacionalidad_pea'            => 'V',
            'cedula_pea'                  => $cedulaExterna,
            'fecha_nacimiento_pea'        => '2003-04-15',
            'primer_nombre_pea'           => 'María',
            'segundo_nombre_pea'          => 'Alejandra',
            'primer_apellido_pea'         => 'Fernández',
            'segundo_apellido_pea'        => 'Gómez',
            'genero_pea'                  => 'FEMENINO',
            'telefono_pea'                => '04141234567',
            'correo_pea'                  => "maria.{$cedulaExterna}@prueba.test",
            'institucion_procedencia_pea' => 'UCLA',
        ])
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $preinscripcion = PreinscripcionExternaActividad::query()
            ->todasLasSedes()
            ->where('acb_id', $actividad->id_acb)
            ->where('cedula_pea', $cedulaExterna)
            ->first();

        $this->assertNotNull($preinscripcion);
        $this->assertSame(PreinscripcionExternaActividad::ESTADO_PENDIENTE, $preinscripcion->estado_pea);
        $this->assertSame('MARÍA', $preinscripcion->nombres_pea);
        $this->assertSame('ALEJANDRA', $preinscripcion->segundo_nombre_pea);
        $this->assertSame('FERNÁNDEZ', $preinscripcion->apellidos_pea);
        $this->assertSame('GÓMEZ', $preinscripcion->segundo_apellido_pea);
        $this->assertSame('2003-04-15', $preinscripcion->fecha_nacimiento_pea?->format('Y-m-d'));
        $this->assertNull($preinscripcion->per_id_generado);
        $this->assertFalse(
            Persona::query()->todasLasSedes()->where('cedula_per', $cedulaExterna)->exists()
        );

        $this->actingAs($coordinador)
            ->withSession([
                'master_key_validated' => true,
                'ultima_actividad'     => time(),
                'sede_activa'          => $this->sedeA(),
            ])
            ->post(route('admin.deportes.inscripciones.preinscripciones.confirmar', $preinscripcion->id_pea))
            ->assertRedirect(route('admin.deportes.inscripciones.index', ['hde_id' => $bloque->id_bab]))
            ->assertSessionHasNoErrors();

        $persona = Persona::query()->todasLasSedes()->where('cedula_per', $cedulaExterna)->first();

        $this->assertNotNull($persona);
        $this->assertSame(Perfil::idPorNombre(Perfil::ESTUDIANTE_EXTERNO), (int) $persona->id_perfil);
        $this->assertSame('MARÍA', $persona->nombres_per);
        $this->assertSame('ALEJANDRA', $persona->segundo_nombre_per);
        $this->assertSame('FERNÁNDEZ', $persona->apellidos_per);
        $this->assertSame('GÓMEZ', $persona->segundo_apellido_per);
        $this->assertSame('2003-04-15', substr((string) $persona->fecha_nacimiento_per, 0, 10));

        $preinscripcion->refresh();
        $this->assertSame(PreinscripcionExternaActividad::ESTADO_CONFIRMADA, $preinscripcion->estado_pea);
        $this->assertSame($persona->id_per, (int) $preinscripcion->per_id_generado);

        $this->assertTrue(
            InscripcionActividadBienestar::query()
                ->todasLasSedes()
                ->where('bab_id', $bloque->id_bab)
                ->where('per_id', $persona->id_per)
                ->where('origen_iab', InscripcionActividadBienestar::ORIGEN_PREINSCRIPCION_CONFIRMADA)
                ->where('estado_iab', InscripcionActividadBienestar::ESTADO_INSCRITO)
                ->exists()
        );
    }

    public function test_blindaje_de_delegacion_externa_csv_en_torneos(): void
    {
        $admin = $this->crearUsuario('Administrador');

        $this->actingAs($admin)->withSession([
            'master_key_validated' => true,
            'ultima_actividad'     => time(),
            'sede_activa'          => $this->sedeA(),
        ]);

        $nombreTorneo = 'Copa Visitantes ' . random_int(1000, 999999);

        $this->post(route('admin.deportes.torneos.store'), [
            'nombre_tde'       => $nombreTorneo,
            'modalidad_tde'    => 'Mixto',
            'acd_id'           => $this->disciplina(),
            'epd_id'           => $this->espacio(),
            'fecha_inicio_cld' => Carbon::yesterday()->toDateString(),
            'fecha_fin_cld'    => Carbon::tomorrow()->toDateString(),
            'hora_inicio'      => '14:00',
            'hora_fin'         => '17:00',
        ])->assertSessionHasNoErrors();

        $torneo = TorneoDeportivo::query()->todasLasSedes()->where('nombre_tde', $nombreTorneo)->firstOrFail();

        $perfilEstudiante = Perfil::idPorNombre(Perfil::ESTUDIANTE);
        $cedulaInterna = $this->cedulaInexistente();

        $estudianteInterno = Persona::create([
            'nombres_per'   => 'Pedro',
            'apellidos_per' => 'Interno',
            'cedula_per'    => $cedulaInterna,
            'telefono_per'  => '04140001122',
            'genero_per'    => 'MASCULINO',
            'correo_per'    => "interno{$cedulaInterna}@uptp.test",
            'id_perfil'     => $perfilEstudiante,
            'sed_id'        => $this->sedeA(),
            'status_id'     => 1,
        ]);

        $cedulaExterna = $this->cedulaInexistente();

        $csv = implode("\n", [
            'cedula,nombre,apellido,genero,telefono,email,carrera',
            "{$cedulaExterna},Carlos,Visitante,MASCULINO,04145550001,carlos.ext@prueba.test,Informática",
            "{$cedulaInterna},Pedro,Interno,MASCULINO,04140001122,pedro@uptp.test,Veterinaria",
        ]);

        $archivo = UploadedFile::fake()->createWithContent('delegacion.csv', $csv);

        $this->post(route('admin.deportes.torneos.delegaciones.importar', $torneo->id_tde), [
            'nueva_universidad_nombre' => 'Universidad Visitante Nacional',
            'nueva_universidad_siglas' => 'UVN',
            'nombre_equipo_etd'        => 'Delegación UVN',
            'lider_delegacion_etd'     => 'Prof. Ramírez',
            'archivo'                  => $archivo,
        ])
            ->assertRedirect(route('admin.deportes.torneos.show', $torneo->id_tde))
            ->assertSessionHasNoErrors();

        $personaExterna = Persona::query()->todasLasSedes()->where('cedula_per', $cedulaExterna)->first();

        $this->assertNotNull($personaExterna);
        $this->assertSame(Perfil::idPorNombre(Perfil::ESTUDIANTE_EXTERNO), (int) $personaExterna->id_perfil);
        $this->assertFalse(DB::table('user')->where('per_id', $personaExterna->id_per)->exists());

        $vinculoExterno = PersonaUniversidadExterna::query()->where('per_id', $personaExterna->id_per)->first();
        $this->assertNotNull($vinculoExterno);

        $equipo = EquipoTorneo::query()->todasLasSedes()->where('tde_id', $torneo->id_tde)->where('nombre_equipo_etd', 'Delegación UVN')->firstOrFail();
        $this->assertTrue(IntegranteEquipo::query()->todasLasSedes()->where('etd_id', $equipo->id_etd)->where('per_id', $personaExterna->id_per)->exists());

        $this->assertSame($perfilEstudiante, (int) $estudianteInterno->fresh()->id_perfil);
        $this->assertFalse(PersonaUniversidadExterna::query()->where('per_id', $estudianteInterno->id_per)->exists());
        $this->assertFalse(IntegranteEquipo::query()->todasLasSedes()->where('etd_id', $equipo->id_etd)->where('per_id', $estudianteInterno->id_per)->exists());
    }

    public function test_cambio_pnf_sin_cancelacion_y_con_exposicion_de_motivos_al_no_asistir(): void
    {
        $psicologo = $this->crearUsuario('Psicólogo');
        $estudiante = $this->crearUsuario('Paciente', 'Secreta123', [], $this->sedeA(), Perfil::ESTUDIANTE);

        $fecha = now()->addDays(2)->toDateString();
        $lapso = Cita::lapsoActivo();

        if (! $lapso || (! empty($lapso->fecha_fin_laa) && Carbon::parse($lapso->fecha_fin_laa)->lt(Carbon::parse($fecha)))) {
            DB::table('lapso_academico')->insertGetId([
                'codigo_laa'              => 'LAP-' . random_int(1000, 9999),
                'fecha_inicio_laa'        => now()->subDay()->toDateString(),
                'fecha_fin_laa'           => now()->addDays(15)->toDateString(),
                'es_actual_laa'           => true,
                'permite_solicitudes_laa' => true,
                'status_id'               => 1,
                'created_at'              => now(),
                'updated_at'              => now(),
            ], 'id_laa');
        }

        $programaDestinoId = DB::table('programa')->where('status_id', 1)->value('id_prg');

        if (! $programaDestinoId) {
            $programaDestinoId = DB::table('programa')->insertGetId([
                'codigo_prg' => 'PNF-' . random_int(100, 999),
                'nombre_prg' => 'PNF Informática Pruebas',
                'status_id'  => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_prg');
        }

        $this->actingAs($estudiante)
            ->post(route('admin.psicologia.maestros.cambio_pnf.store'), [
                'psicologo_id'          => $psicologo->id_use,
                'prg_destino_id'        => (int) $programaDestinoId,
                'motivo_estudiante_ocp' => 'Solicito orientación vocacional para cambio de PNF.',
                'fecha_solicitada'      => $fecha,
                'bloque'                => 'Lunes 09:00 - 10:00',
            ])
            ->assertSessionHasNoErrors();

        $ocp = OrientacionCambioPnf::query()
            ->where('estudiante_use_id', $estudiante->id_use)
            ->latest('id_ocp')
            ->firstOrFail();

        $cita = Cita::query()->where('ocp_id', $ocp->id_ocp)->firstOrFail();

        $this->assertFalse((bool) $ocp->requiere_exposicion_motivos_ocp);
        $this->assertSame('cambio_pnf', $cita->tipo_cita_cps);

        $this->actingAs($estudiante)
            ->patch(route('admin.psicologia.maestros.citas.cancel', $cita->id_cps))
            ->assertForbidden();

        $this->assertSame('pendiente', $cita->fresh()->estado_cita_cps);

        $this->actingAs($psicologo)
            ->patchJson(route('admin.psicologia.maestros.citas.accept', $cita->id_cps), [
                'fecha'  => $fecha,
                'hora'   => '09:00',
                'bloque' => 'Lunes 09:00 - 10:00',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertSame('confirmada', $cita->fresh()->estado_cita_cps);

        $this->actingAs($psicologo)
            ->patchJson(route('admin.psicologia.maestros.citas.no_asistio', $cita->id_cps))
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertSame('no_asistio', $cita->fresh()->estado_cita_cps);
        $this->assertTrue((bool) $ocp->fresh()->requiere_exposicion_motivos_ocp);
    }

    public function test_transferencia_de_poder_administrativo_con_logout_inmediato(): void
    {
        Rol::firstOrCreate(
            ['slug_rol' => 'obrero'],
            ['nombre_rol' => 'Obrero', 'descripcion_rol' => 'Personal obrero', 'status_id' => 1]
        );

        $saliente = $this->crearUsuario(['Administrador', 'Obrero'], 'Secreta123', [], $this->sedeA(), Perfil::OBRERO);
        $sucesor = $this->crearUsuario([], 'Secreta123', [], $this->sedeA(), Perfil::DOCENTE);

        $this->actingAs($saliente)
            ->withSession([
                'master_key_validated' => true,
                'ultima_actividad'     => time(),
                'sede_activa'          => $this->sedeA(),
            ])
            ->post(route('admin.configuracion.transferencia_poder.transferir'), [
                'destino_use_id'          => $sucesor->id_use,
                'master_key_actual'       => 'Llave12345',
                'confirmar_transferencia' => '1',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertGuest();

        $sucesorActualizado = $sucesor->fresh(['roles']);
        $salienteActualizado = $saliente->fresh(['roles']);

        $this->assertTrue($sucesorActualizado->tieneRol('Administrador'));
        $this->assertFalse($salienteActualizado->tieneRol('Administrador'));
        $this->assertTrue($salienteActualizado->tieneRol('Obrero'));
        $this->assertNull(DB::table('user')->where('id_use', $saliente->id_use)->value('master_key_use'));
    }

    public function test_chat_tiempo_real_filtro_estudiantes_y_edicion_eliminacion_mensajes(): void
    {
        $admin = $this->crearUsuario('Administrador');
        $psicologo = $this->crearUsuario('Psicólogo');
        $estudiante = $this->crearUsuario('Paciente', 'Secreta123', [], $this->sedeA(), Perfil::ESTUDIANTE);
        $cedulaEst = $estudiante->persona->cedula_per;

        $this->actingAs($admin);

        $listaInicial = $this->getJson(route('chat.contactos'))->assertOk()->json();
        $idsIniciales = collect($listaInicial)->where('es_grupo', false)->pluck('id')->all();
        $this->assertNotContains($estudiante->id_use, $idsIniciales);

        $busquedaCedula = $this->getJson(route('chat.buscarUsuarios', ['q' => $cedulaEst]))->assertOk()->json();
        $this->assertTrue(collect($busquedaCedula)->contains('id', $estudiante->id_use));

        $enviado = $this->postJson(route('chat.enviar', $psicologo->id_use), [
            'body' => 'Mensaje original de prueba',
        ])->assertOk()->json();

        $this->assertSame('sent', $enviado['status']);
        $this->assertFalse($enviado['is_edited']);
        $this->assertFalse($enviado['is_deleted']);

        $this->actingAs($psicologo);
        $resumen = $this->getJson(route('chat.resumen_no_leidos'))->assertOk()->json();
        $this->assertGreaterThanOrEqual(1, (int) $resumen['total_unread']);
        $this->assertSame($enviado['id'], $resumen['latest']['id']);

        $this->patchJson(route('chat.mensaje.editar', $enviado['id']), ['body' => 'Intento ajeno'])->assertForbidden();
        $this->deleteJson(route('chat.mensaje.eliminar', $enviado['id']))->assertForbidden();

        $this->actingAs($admin);
        $editado = $this->patchJson(route('chat.mensaje.editar', $enviado['id']), [
            'body' => 'Mensaje corregido en vivo',
        ])->assertOk()->json();
        $this->assertSame('Mensaje corregido en vivo', $editado['body']);
        $this->assertTrue($editado['is_edited']);

        $eliminado = $this->deleteJson(route('chat.mensaje.eliminar', $enviado['id']))->assertOk()->json();
        $this->assertTrue($eliminado['is_deleted']);
        $this->assertSame('Este mensaje fue eliminado', $eliminado['body']);
    }
}
