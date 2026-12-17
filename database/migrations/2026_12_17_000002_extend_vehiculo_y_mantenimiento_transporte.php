<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $faltantesVehiculo = [
            'numero_unidad_vtr'            => ! Schema::hasColumn('vehiculo_transporte', 'numero_unidad_vtr'),
            'serial_carroceria_vtr'        => ! Schema::hasColumn('vehiculo_transporte', 'serial_carroceria_vtr'),
            'serial_motor_vtr'             => ! Schema::hasColumn('vehiculo_transporte', 'serial_motor_vtr'),
            'tipo_vehiculo_vtr'            => ! Schema::hasColumn('vehiculo_transporte', 'tipo_vehiculo_vtr'),
            'transmision_vtr'              => ! Schema::hasColumn('vehiculo_transporte', 'transmision_vtr'),
            'cilindrada_litros_vtr'        => ! Schema::hasColumn('vehiculo_transporte', 'cilindrada_litros_vtr'),
            'tiene_aire_acondicionado_vtr' => ! Schema::hasColumn('vehiculo_transporte', 'tiene_aire_acondicionado_vtr'),
            'recargo_consumo_aa_pct_vtr'   => ! Schema::hasColumn('vehiculo_transporte', 'recargo_consumo_aa_pct_vtr'),
            'cantidad_ejes_vtr'            => ! Schema::hasColumn('vehiculo_transporte', 'cantidad_ejes_vtr'),
            'cantidad_cauchos_vtr'         => ! Schema::hasColumn('vehiculo_transporte', 'cantidad_cauchos_vtr'),
            'medida_cauchos_vtr'           => ! Schema::hasColumn('vehiculo_transporte', 'medida_cauchos_vtr'),
            'presion_cauchos_psi_vtr'      => ! Schema::hasColumn('vehiculo_transporte', 'presion_cauchos_psi_vtr'),
            'peso_promedio_pasajero_kg_vtr' => ! Schema::hasColumn('vehiculo_transporte', 'peso_promedio_pasajero_kg_vtr'),
        ];

        if (in_array(true, $faltantesVehiculo, true)) {
            Schema::table('vehiculo_transporte', function (Blueprint $table) use ($faltantesVehiculo) {
                if ($faltantesVehiculo['numero_unidad_vtr']) {
                    $table->string('numero_unidad_vtr', 30)->nullable()->after('placa_vtr');
                }
                if ($faltantesVehiculo['serial_carroceria_vtr']) {
                    $table->string('serial_carroceria_vtr', 60)->nullable()->unique()->after('numero_unidad_vtr');
                }
                if ($faltantesVehiculo['serial_motor_vtr']) {
                    $table->string('serial_motor_vtr', 60)->nullable()->unique()->after('serial_carroceria_vtr');
                }
                if ($faltantesVehiculo['tipo_vehiculo_vtr']) {
                    $table->string('tipo_vehiculo_vtr', 30)->default('autobus')->after('serial_motor_vtr');
                }
                if ($faltantesVehiculo['transmision_vtr']) {
                    $table->string('transmision_vtr', 20)->default('manual')->after('tcb_id');
                }
                if ($faltantesVehiculo['cilindrada_litros_vtr']) {
                    $table->decimal('cilindrada_litros_vtr', 5, 2)->nullable()->after('cantidad_cilindros_vtr');
                }
                if ($faltantesVehiculo['tiene_aire_acondicionado_vtr']) {
                    $table->boolean('tiene_aire_acondicionado_vtr')->default(false)->after('cilindrada_litros_vtr');
                }
                if ($faltantesVehiculo['recargo_consumo_aa_pct_vtr']) {
                    $table->decimal('recargo_consumo_aa_pct_vtr', 5, 2)->default(0)->after('tiene_aire_acondicionado_vtr');
                }
                if ($faltantesVehiculo['cantidad_ejes_vtr']) {
                    $table->unsignedSmallInteger('cantidad_ejes_vtr')->default(2)->after('recargo_consumo_aa_pct_vtr');
                }
                if ($faltantesVehiculo['cantidad_cauchos_vtr']) {
                    $table->unsignedSmallInteger('cantidad_cauchos_vtr')->default(6)->after('cantidad_ejes_vtr');
                }
                if ($faltantesVehiculo['medida_cauchos_vtr']) {
                    $table->string('medida_cauchos_vtr', 60)->nullable()->after('cantidad_cauchos_vtr');
                }
                if ($faltantesVehiculo['presion_cauchos_psi_vtr']) {
                    $table->unsignedSmallInteger('presion_cauchos_psi_vtr')->nullable()->after('medida_cauchos_vtr');
                }
                if ($faltantesVehiculo['peso_promedio_pasajero_kg_vtr']) {
                    $table->decimal('peso_promedio_pasajero_kg_vtr', 5, 2)->default(70.00)->after('capacidad_pasajeros_vtr');
                }
            });
        }

        $faltantesMantenimiento = [
            'categoria_servicio_mnv'         => ! Schema::hasColumn('mantenimiento_vehiculo', 'categoria_servicio_mnv'),
            'cambio_cauchos_mnv'             => ! Schema::hasColumn('mantenimiento_vehiculo', 'cambio_cauchos_mnv'),
            'cantidad_cauchos_cambiados_mnv' => ! Schema::hasColumn('mantenimiento_vehiculo', 'cantidad_cauchos_cambiados_mnv'),
            'medida_caucho_colocado_mnv'     => ! Schema::hasColumn('mantenimiento_vehiculo', 'medida_caucho_colocado_mnv'),
            'posicion_cauchos_mnv'           => ! Schema::hasColumn('mantenimiento_vehiculo', 'posicion_cauchos_mnv'),
        ];

        if (in_array(true, $faltantesMantenimiento, true)) {
            Schema::table('mantenimiento_vehiculo', function (Blueprint $table) use ($faltantesMantenimiento) {
                if ($faltantesMantenimiento['categoria_servicio_mnv']) {
                    $table->string('categoria_servicio_mnv', 40)->default('general')->after('tipo_mnv');
                }
                if ($faltantesMantenimiento['cambio_cauchos_mnv']) {
                    $table->boolean('cambio_cauchos_mnv')->default(false)->after('categoria_servicio_mnv');
                }
                if ($faltantesMantenimiento['cantidad_cauchos_cambiados_mnv']) {
                    $table->unsignedSmallInteger('cantidad_cauchos_cambiados_mnv')->nullable()->after('cambio_cauchos_mnv');
                }
                if ($faltantesMantenimiento['medida_caucho_colocado_mnv']) {
                    $table->string('medida_caucho_colocado_mnv', 60)->nullable()->after('cantidad_cauchos_cambiados_mnv');
                }
                if ($faltantesMantenimiento['posicion_cauchos_mnv']) {
                    $table->string('posicion_cauchos_mnv', 190)->nullable()->after('medida_caucho_colocado_mnv');
                }
            });
        }
    }

    public function down(): void
    {
        $vehiculoCols = [
            'numero_unidad_vtr',
            'serial_carroceria_vtr',
            'serial_motor_vtr',
            'tipo_vehiculo_vtr',
            'transmision_vtr',
            'cilindrada_litros_vtr',
            'tiene_aire_acondicionado_vtr',
            'recargo_consumo_aa_pct_vtr',
            'cantidad_ejes_vtr',
            'cantidad_cauchos_vtr',
            'medida_cauchos_vtr',
            'presion_cauchos_psi_vtr',
            'peso_promedio_pasajero_kg_vtr',
        ];

        $existentesVehiculo = array_values(array_filter(
            $vehiculoCols,
            fn (string $col) => Schema::hasColumn('vehiculo_transporte', $col)
        ));

        if ($existentesVehiculo !== []) {
            if (in_array('serial_carroceria_vtr', $existentesVehiculo, true)) {
                try {
                    Schema::table('vehiculo_transporte', fn (Blueprint $table) => $table->dropUnique(['serial_carroceria_vtr']));
                } catch (\Throwable) {
                }
            }
            if (in_array('serial_motor_vtr', $existentesVehiculo, true)) {
                try {
                    Schema::table('vehiculo_transporte', fn (Blueprint $table) => $table->dropUnique(['serial_motor_vtr']));
                } catch (\Throwable) {
                }
            }

            Schema::table('vehiculo_transporte', function (Blueprint $table) use ($existentesVehiculo) {
                $table->dropColumn($existentesVehiculo);
            });
        }

        $mantenimientoCols = [
            'categoria_servicio_mnv',
            'cambio_cauchos_mnv',
            'cantidad_cauchos_cambiados_mnv',
            'medida_caucho_colocado_mnv',
            'posicion_cauchos_mnv',
        ];

        $existentesMantenimiento = array_values(array_filter(
            $mantenimientoCols,
            fn (string $col) => Schema::hasColumn('mantenimiento_vehiculo', $col)
        ));

        if ($existentesMantenimiento !== []) {
            Schema::table('mantenimiento_vehiculo', function (Blueprint $table) use ($existentesMantenimiento) {
                $table->dropColumn($existentesMantenimiento);
            });
        }
    }
};
