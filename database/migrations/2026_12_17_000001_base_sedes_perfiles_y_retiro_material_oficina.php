<?php

use App\Models\Perfil;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('programa') && ! Schema::hasColumn('programa', 'correo_coordinacion_prg')) {
            Schema::table('programa', function (Blueprint $table) {
                $table->string('correo_coordinacion_prg', 255)->nullable();
            });
        }

        if (! Schema::hasTable('psicologo_sede')) {
            Schema::create('psicologo_sede', function (Blueprint $table) {
                $table->id('id_pss');
                $table->foreignId('psicologo_use_id')->constrained('user', 'id_use')->cascadeOnDelete()->cascadeOnUpdate();
                $table->foreignId('sed_id')->constrained('sede', 'id_sed')->cascadeOnDelete()->cascadeOnUpdate();
                $table->timestamps();
                $table->auditoria();
                $table->unique(['psicologo_use_id', 'sed_id'], 'psicologo_sede_unico');
            });
        }

        if (Schema::hasTable('sede')) {
            $existeMaizal = DB::table('sede')
                ->whereRaw('LOWER(nombre_sed) = ?', ['el maizal'])
                ->exists();

            if (! $existeMaizal) {
                $ahora = now();
                $datosSede = [
                    'nombre_sed'    => 'El Maizal',
                    'direccion_sed' => 'Sector El Maizal, Municipio Simón Planas (Editable)',
                    'telefono_sed'  => '0424-0000000',
                    'uni_id'        => Schema::hasTable('universidad') ? DB::table('universidad')->value('id_uni') : null,
                    'status_id'     => 1,
                    'created_at'    => $ahora,
                    'updated_at'    => $ahora,
                ];

                if (Schema::hasColumn('sede', 'es_principal_sed')) {
                    $datosSede['es_principal_sed'] = false;
                }

                DB::table('sede')->insertGetId($datosSede, 'id_sed');
            }
        }

        if (Schema::hasTable('perfil')) {
            $existeExterno = DB::table('perfil')
                ->whereRaw('LOWER(nombre_perfil) = ?', ['estudiante externo'])
                ->exists();

            if (! $existeExterno) {
                $ahora = now();
                DB::table('perfil')->insert([
                    'nombre_perfil' => 'Estudiante externo',
                    'status_id'     => 1,
                    'created_at'    => $ahora,
                    'updated_at'    => $ahora,
                ]);
            }

            Perfil::limpiarCache();
        }

        if (Schema::hasTable('tipo_producto')) {
            $ahora = now();
            DB::table('tipo_producto')
                ->whereRaw('LOWER(nombre_tpr) = ?', ['material de oficina'])
                ->update([
                    'status_id'  => 2,
                    'deleted_at' => $ahora,
                    'updated_at' => $ahora,
                ]);
        }

        if (Schema::hasTable('vista')) {
            $vistaExiste = DB::table('vista')
                ->where('key_vis', 'implementos_materiales')
                ->exists();

            if ($vistaExiste) {
                $datosVista = [];

                if (Schema::hasColumn('vista', 'nombre_vis')) {
                    $datosVista['nombre_vis'] = 'Implementos deportivos';
                }

                if (Schema::hasColumn('vista', 'descripcion_vis')) {
                    $datosVista['descripcion_vis'] = 'Catálogo de implementos deportivos';
                }

                if (Schema::hasColumn('vista', 'updated_at')) {
                    $datosVista['updated_at'] = now();
                }

                if ($datosVista !== []) {
                    DB::table('vista')
                        ->where('key_vis', 'implementos_materiales')
                        ->update($datosVista);
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('vista') && DB::table('vista')->where('key_vis', 'implementos_materiales')->exists()) {
            $datosVista = [];

            if (Schema::hasColumn('vista', 'nombre_vis')) {
                $datosVista['nombre_vis'] = 'Implementos y materiales';
            }

            if (Schema::hasColumn('vista', 'updated_at')) {
                $datosVista['updated_at'] = now();
            }

            if ($datosVista !== []) {
                DB::table('vista')
                    ->where('key_vis', 'implementos_materiales')
                    ->update($datosVista);
            }
        }

        if (Schema::hasTable('tipo_producto')) {
            DB::table('tipo_producto')
                ->whereRaw('LOWER(nombre_tpr) = ?', ['material de oficina'])
                ->update([
                    'status_id'  => 1,
                    'deleted_at' => null,
                    'updated_at' => now(),
                ]);
        }

        if (Schema::hasTable('perfil')) {
            $idExterno = DB::table('perfil')
                ->whereRaw('LOWER(nombre_perfil) = ?', ['estudiante externo'])
                ->value('id_perfil');

            if ($idExterno !== null) {
                $enUsoPersona = Schema::hasTable('persona')
                    && DB::table('persona')->where('id_perfil', $idExterno)->exists();
                $enUsoUsuario = Schema::hasTable('user')
                    && DB::table('user')->where('id_perfil', $idExterno)->exists();

                if (! $enUsoPersona && ! $enUsoUsuario) {
                    DB::table('perfil')->where('id_perfil', $idExterno)->delete();
                }
            }

            Perfil::limpiarCache();
        }

        if (Schema::hasTable('sede')) {
            $idMaizal = DB::table('sede')
                ->whereRaw('LOWER(nombre_sed) = ?', ['el maizal'])
                ->value('id_sed');

            if ($idMaizal !== null) {
                $enUsoPersona = Schema::hasTable('persona')
                    && DB::table('persona')->where('sed_id', $idMaizal)->exists();

                if (! $enUsoPersona) {
                    DB::table('sede')->where('id_sed', $idMaizal)->delete();
                }
            }
        }

        Schema::dropIfExists('psicologo_sede');

        if (Schema::hasTable('programa') && Schema::hasColumn('programa', 'correo_coordinacion_prg')) {
            Schema::table('programa', function (Blueprint $table) {
                $table->dropColumn('correo_coordinacion_prg');
            });
        }
    }
};
