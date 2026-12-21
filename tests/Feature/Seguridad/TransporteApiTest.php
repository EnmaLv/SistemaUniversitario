<?php

namespace Tests\Feature\Seguridad;

use App\Models\Rol;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

class TransporteApiTest extends SeguridadTestCase
{
    public function test_el_conductor_inicia_registra_gps_y_pasajeros_y_finaliza_el_viaje(): void
    {
        $sede = $this->sedeA();
        $rolConductor = Rol::firstOrCreate(
            ['slug_rol' => 'conductor'],
            ['nombre_rol' => 'Conductor', 'descripcion_rol' => 'Conductor de transporte', 'status_id' => 1]
        );
        $conductor = $this->crearUsuario([], 'Secreta123', [], $sede);
        $conductor->roles()->sync([$rolConductor->id_rol]);
        $conductor = $conductor->fresh();

        $pasajeroUsuario = $this->crearUsuario('Paciente', 'Secreta123', [], $sede);
        $pasajero = $pasajeroUsuario->persona;

        $marca = DB::table('marca_vehiculo')->insertGetId(['nombre_mav' => 'Marca prueba', 'created_at' => now(), 'updated_at' => now()], 'id_mav');
        $modelo = DB::table('modelo_vehiculo')->insertGetId(['nombre_mov' => 'Modelo prueba', 'mav_id' => $marca, 'created_at' => now(), 'updated_at' => now()], 'id_mov');
        $combustible = DB::table('tipo_combustible')->insertGetId(['nombre_tcb' => 'Gasoil', 'created_at' => now(), 'updated_at' => now()], 'id_tcb');
        $vehiculo = DB::table('vehiculo_transporte')->insertGetId([
            'placa_vtr' => 'PRB' . random_int(1000, 9999), 'anio_vtr' => 2020, 'capacidad_pasajeros_vtr' => 30,
            'capacidad_tanque_litros_vtr' => 200, 'nivel_combustible_actual_vtr' => 150, 'consumo_urbano_vtr' => 0.3,
            'consumo_carretera_vtr' => 0.2, 'consumo_ralenti_vtr' => 2, 'km_actual_vtr' => 1000,
            'mov_id' => $modelo, 'tcb_id' => $combustible, 'sed_id' => $sede, 'created_at' => now(), 'updated_at' => now(),
        ], 'id_vtr');
        $ruta = DB::table('ruta_transporte')->insertGetId(['nombre_rtr' => 'Ruta prueba', 'distancia_km_rtr' => 12, 'sed_id' => $sede, 'created_at' => now(), 'updated_at' => now()], 'id_rtr');
        $parada = DB::table('parada_transporte')->insertGetId(['nombre_ptr' => 'Parada prueba', 'lat_ptr' => 9.0, 'lng_ptr' => -69.2, 'created_at' => now(), 'updated_at' => now()], 'id_ptr');
        DB::table('ruta_parada_transporte')->insert(['rtr_id' => $ruta, 'ptr_id' => $parada, 'orden_rpt' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $viaje = DB::table('viaje_transporte')->insertGetId([
            'vtr_id' => $vehiculo, 'rtr_id' => $ruta, 'conductor_use_id' => $conductor->id_use,
            'fecha_inicio_vjt' => now(), 'estado_viaje_vjt' => 'programado', 'created_at' => now(), 'updated_at' => now(),
        ], 'id_vjt');

        // Un usuario no conductor recibe 403 al intentar iniciar o consultar posición de un viaje programado
        Sanctum::actingAs($pasajeroUsuario);
        $this->postJson("/api/viajes/{$viaje}/iniciar", ['pasajeros' => 0])->assertForbidden();
        $this->getJson("/api/viajes/{$viaje}/posicion")->assertForbidden();

        Sanctum::actingAs($conductor);

        $this->getJson('/api/mi-viaje-activo')
            ->assertOk()
            ->assertJsonPath('data.id', $viaje)
            ->assertJsonPath('data.bus_ruta.paradas.0.pivot.orden', 1)
            ->assertJsonStructure(['data' => ['vehiculo_id', 'bus_ruta_id', 'conductor_id', 'km_inicio', 'estado', 'vehiculo' => ['placa', 'tipo_combustible']]]);

        $this->postJson("/api/viajes/{$viaje}/iniciar", ['pasajeros' => 0])
            ->assertOk()
            ->assertJsonPath('data.estado', 'en_curso');

        $local = (string) Str::uuid();
        $gps = ['local_id' => $local, 'lat' => 9.01, 'lng' => -69.21, 'velocidad' => 30, 'heading' => 90, 'timestamp' => now()->toIso8601String()];
        $this->postJson("/api/viajes/{$viaje}/gps", $gps)->assertOk()->assertJsonPath('success', true);
        $this->postJson("/api/viajes/{$viaje}/gps", $gps)->assertOk()->assertJsonPath('duplicate', true);
        $this->postJson("/api/viajes/{$viaje}/gps", array_merge($gps, ['local_id' => (string) Str::uuid(), 'lat' => 9.05, 'timestamp' => now()->addMinute()->toIso8601String()]))->assertOk();

        $this->postJson("/api/viajes/{$viaje}/pasajeros", ['cedula' => $pasajero->cedula_per, 'bus_parada_id' => $parada, 'metodo' => 'manual'])
            ->assertOk()
            ->assertJsonPath('data.persona_id', $pasajero->id_per)
            ->assertJsonPath('data.pasajeros_total', 1);

        // Pasajero puede ver posición de viaje en_curso, pero sin litros_gastados ni distancia_km
        Sanctum::actingAs($pasajeroUsuario);
        $this->getJson("/api/viajes/{$viaje}/posicion")
            ->assertOk()
            ->assertJsonMissingPath('litros_gastados')
            ->assertJsonMissingPath('distancia_km');

        Sanctum::actingAs($conductor);
        $this->getJson("/api/viajes/{$viaje}/posicion")
            ->assertOk()
            ->assertJsonStructure(['success', 'latitud', 'longitud', 'velocidad', 'pasajeros', 'estado', 'distancia_km', 'litros_gastados']);

        $this->postJson("/api/viajes/{$viaje}/finalizar")
            ->assertOk()
            ->assertJsonStructure(['data' => ['distancia_km', 'litros_gastados', 'viaje' => ['estado'], 'vehiculo' => ['km_actual', 'nivel_combustible_actual']]]);

        // GPS posterior al cierre retorna 422 VIAJE_NO_ACTIVO para que SyncService limpie la cola
        $this->postJson("/api/viajes/{$viaje}/gps", array_merge($gps, ['local_id' => (string) Str::uuid()]))
            ->assertStatus(422)
            ->assertJsonPath('code', 'VIAJE_NO_ACTIVO');

        $this->assertSame('finalizado', DB::table('viaje_transporte')->where('id_vjt', $viaje)->value('estado_viaje_vjt'));
        $this->assertSame(2, DB::table('log_gps_transporte')->where('vjt_id', $viaje)->count());
        $this->assertSame(1, DB::table('pasajero_viaje_transporte')->where('vjt_id', $viaje)->count());
    }

    public function test_cancelar_viaje_persiste_motivo_y_libera_vehiculo(): void
    {
        $sede = $this->sedeA();
        $rolConductor = Rol::firstOrCreate(
            ['slug_rol' => 'conductor'],
            ['nombre_rol' => 'Conductor', 'descripcion_rol' => 'Conductor de transporte', 'status_id' => 1]
        );
        $conductor = $this->crearUsuario([], 'Secreta123', [], $sede);
        $conductor->roles()->sync([$rolConductor->id_rol]);
        $conductor = $conductor->fresh();

        $marca = DB::table('marca_vehiculo')->insertGetId(['nombre_mav' => 'Marca cancel', 'created_at' => now(), 'updated_at' => now()], 'id_mav');
        $modelo = DB::table('modelo_vehiculo')->insertGetId(['nombre_mov' => 'Modelo cancel', 'mav_id' => $marca, 'created_at' => now(), 'updated_at' => now()], 'id_mov');
        $combustible = DB::table('tipo_combustible')->insertGetId(['nombre_tcb' => 'Gasoil', 'created_at' => now(), 'updated_at' => now()], 'id_tcb');
        $vehiculo = DB::table('vehiculo_transporte')->insertGetId([
            'placa_vtr' => 'CNC' . random_int(1000, 9999), 'anio_vtr' => 2020, 'capacidad_pasajeros_vtr' => 30,
            'capacidad_tanque_litros_vtr' => 200, 'nivel_combustible_actual_vtr' => 150, 'consumo_urbano_vtr' => 0.3,
            'consumo_carretera_vtr' => 0.2, 'consumo_ralenti_vtr' => 2, 'km_actual_vtr' => 1000,
            'estado_operativo_vtr' => 'en_ruta',
            'mov_id' => $modelo, 'tcb_id' => $combustible, 'sed_id' => $sede, 'created_at' => now(), 'updated_at' => now(),
        ], 'id_vtr');
        $ruta = DB::table('ruta_transporte')->insertGetId(['nombre_rtr' => 'Ruta cancel', 'distancia_km_rtr' => 12, 'sed_id' => $sede, 'created_at' => now(), 'updated_at' => now()], 'id_rtr');
        $viaje = DB::table('viaje_transporte')->insertGetId([
            'vtr_id' => $vehiculo, 'rtr_id' => $ruta, 'conductor_use_id' => $conductor->id_use,
            'estado_viaje_vjt' => 'en_curso', 'created_at' => now(), 'updated_at' => now(),
        ], 'id_vjt');

        Sanctum::actingAs($conductor);

        $this->postJson("/api/viajes/{$viaje}/cancelar", ['motivo_cancelacion' => 'Falla mecánica en ruta'])
            ->assertOk()
            ->assertJsonPath('data.estado', 'cancelado');

        $this->assertSame('Falla mecánica en ruta', DB::table('viaje_transporte')->where('id_vjt', $viaje)->value('motivo_cancelacion_vjt'));
        $this->assertSame('disponible', DB::table('vehiculo_transporte')->where('id_vtr', $vehiculo)->value('estado_operativo_vtr'));
    }
}
