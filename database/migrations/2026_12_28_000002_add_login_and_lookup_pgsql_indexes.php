<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // Índice funcional para acelerar el login por correo (LOWER(username_use))
        if (Schema::hasTable('user') && Schema::hasColumn('user', 'username_use')) {
            DB::statement('CREATE INDEX IF NOT EXISTS "idx_user_lower_username" ON "user" (LOWER("username_use"))');
        }
        if (Schema::hasTable('user') && Schema::hasColumn('user', 'per_id')) {
            DB::statement('CREATE INDEX IF NOT EXISTS "idx_user_per_id" ON "user" ("per_id")');
        }
        if (Schema::hasTable('sede') && Schema::hasColumn('sede', 'status_id')) {
            DB::statement('CREATE INDEX IF NOT EXISTS "idx_sede_status_nombre" ON "sede" ("status_id", "nombre_sed") WHERE "deleted_at" IS NULL');
        }
        if (Schema::hasTable('modulo') && Schema::hasColumn('modulo', 'key_mod')) {
            DB::statement('CREATE INDEX IF NOT EXISTS "idx_modulo_status_key" ON "modulo" ("status_id", "key_mod") WHERE "deleted_at" IS NULL');
        }
        if (Schema::hasTable('vista') && Schema::hasColumn('vista', 'key_vis')) {
            DB::statement('CREATE INDEX IF NOT EXISTS "idx_vista_status_key" ON "vista" ("status_id", "key_vis") WHERE "deleted_at" IS NULL');
        }
        if (Schema::hasTable('tasa_cambio') && Schema::hasColumn('tasa_cambio', 'fecha_vigencia_tca')) {
            DB::statement('CREATE INDEX IF NOT EXISTS "idx_tasa_cambio_nombre_fecha" ON "tasa_cambio" ("nombre_tca", "fecha_vigencia_tca" DESC)');
        }
        if (Schema::hasTable('producto') && Schema::hasColumn('producto', 'cap_id')) {
            DB::statement('CREATE INDEX IF NOT EXISTS "idx_producto_cap_status" ON "producto" ("cap_id", "status_id") WHERE "deleted_at" IS NULL');
        }
        if (Schema::hasTable('receta_ingrediente') && Schema::hasColumn('receta_ingrediente', 'pdt_id')) {
            DB::statement('CREATE INDEX IF NOT EXISTS "idx_receta_ing_pdt_status" ON "receta_ingrediente" ("pdt_id", "status_id")');
        }
        if (Schema::hasTable('plantilla_documento') && Schema::hasColumn('plantilla_documento', 'modulo_pld')) {
            DB::statement('CREATE INDEX IF NOT EXISTS "idx_plantilla_doc_modulo_status" ON "plantilla_documento" ("modulo_pld", "status_id") WHERE "deleted_at" IS NULL');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach ([
            'idx_user_lower_username',
            'idx_user_per_id',
            'idx_sede_status_nombre',
            'idx_modulo_status_key',
            'idx_vista_status_key',
            'idx_tasa_cambio_nombre_fecha',
            'idx_producto_cap_status',
            'idx_receta_ing_pdt_status',
            'idx_plantilla_doc_modulo_status',
        ] as $idx) {
            DB::statement("DROP INDEX IF EXISTS \"{$idx}\"");
        }
    }
};
