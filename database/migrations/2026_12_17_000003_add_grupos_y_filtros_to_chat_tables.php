<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->unsignedBigInteger('user_one_id')->nullable()->change();
            $table->unsignedBigInteger('user_two_id')->nullable()->change();
            $table->boolean('es_grupo')->default(false);
            $table->string('nombre_grupo', 150)->nullable();
            $table->string('descripcion_grupo', 255)->nullable();
            $table->string('tipo_grupo', 40)->nullable();
            $table->foreignId('mod_id')->nullable()->constrained('modulo', 'id_mod')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('sed_id')->nullable()->constrained('sede', 'id_sed')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('creado_por_use_id')->nullable()->constrained('user', 'id_use')->nullOnDelete()->cascadeOnUpdate();
        });

        Schema::create('conversation_participants', function (Blueprint $table) {
            $table->id('id_cpa');
            $table->foreignId('conversation_id')->constrained('conversations', 'id')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('use_id')->constrained('user', 'id_use')->cascadeOnDelete()->cascadeOnUpdate();
            $table->boolean('es_admin_grupo')->default(false);
            $table->timestamp('ultimo_leido_at')->nullable();
            $table->timestamps();

            $table->unique(['conversation_id', 'use_id'], 'conv_participant_unico');
        });

        $ahora = now();

        DB::table('conversations')
            ->whereNotNull('user_one_id')
            ->whereNotNull('user_two_id')
            ->orderBy('id')
            ->chunk(200, function ($conversaciones) use ($ahora) {
                $filas = [];
                foreach ($conversaciones as $conv) {
                    $filas[] = [
                        'conversation_id' => $conv->id,
                        'use_id'          => $conv->user_one_id,
                        'es_admin_grupo'  => false,
                        'ultimo_leido_at' => null,
                        'created_at'      => $ahora,
                        'updated_at'      => $ahora,
                    ];
                    if ((int) $conv->user_two_id !== (int) $conv->user_one_id) {
                        $filas[] = [
                            'conversation_id' => $conv->id,
                            'use_id'          => $conv->user_two_id,
                            'es_admin_grupo'  => false,
                            'ultimo_leido_at' => null,
                            'created_at'      => $ahora,
                            'updated_at'      => $ahora,
                        ];
                    }
                }

                if (!empty($filas)) {
                    DB::table('conversation_participants')->insertOrIgnore($filas);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversation_participants');

        Schema::table('conversations', function (Blueprint $table) {
            $table->dropForeign(['mod_id']);
            $table->dropForeign(['sed_id']);
            $table->dropForeign(['creado_por_use_id']);
            $table->dropColumn([
                'es_grupo',
                'nombre_grupo',
                'descripcion_grupo',
                'tipo_grupo',
                'mod_id',
                'sed_id',
                'creado_por_use_id',
            ]);
        });
    }
};
