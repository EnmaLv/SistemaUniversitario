<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('viaje_transporte', function (Blueprint $table) {
            $table->timestamp('fecha_fin_vjt')->nullable()->after('fecha_inicio_vjt');
            $table->string('motivo_cancelacion_vjt', 500)->nullable()->after('motivo_desvio_vjt');
        });
    }

    public function down(): void
    {
        Schema::table('viaje_transporte', function (Blueprint $table) {
            $table->dropColumn(['fecha_fin_vjt', 'motivo_cancelacion_vjt']);
        });
    }
};
