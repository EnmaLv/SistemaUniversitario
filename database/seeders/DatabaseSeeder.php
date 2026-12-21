<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            EnfermedadesSeeder::class,
            DepartamentoSeeder::class,
            UnidadSeeder::class,
            ModulosSeeder::class,
            LapsoAcademicoSeeder::class,
            TipoActividadBienestarSeeder::class,
            TipoProductoSeeder::class,
            CategoriaSeeder::class,
            SedeSeeder::class,
            RecetaSeeder::class,
            EstadoSeeder::class,
            MunicipioSeeder::class,
            LocalidadSeeder::class,
            PerfilSeeder::class,
            PnfSeeder::class,
            PersonaSeeder::class,
            DeporteRolSeeder::class,
            DeporteSeeder::class,
            ProductoSeeder::class,
            RecetaIngredienteSeeder::class,
            PrecioProductoSeeder::class,
            EnvasePrimarioSeeder::class,
            CategoriaMedicamentoSeeder::class,
            RolModuloSeeder::class,
            JornadaBecaSeeder::class,
            BecaPreguntaSeeder::class,
            GrupoHorarioSeeder::class,
            AvanceSesionSeeder::class,
            NotaEvolucionSeeder::class,
            EstadoAnimoSeeder::class,
            PlantillaGlobalSeeder::class,
            PlantillaDocumentoSeeder::class,
            PrioridadesSeeder::class,
            UnidadDosisSeeder::class,
            MedicamentoSeeder::class,
            ConsultorioSeeder::class,
            HorarioConsultoriosSeeder::class,
            MarcaSeeder::class,
            TipoCombustibleSeeder::class,
            ModeloSeeder::class,
            VehiculoSeeder::class,
            BusParadaSeeder::class,
        ]);
        \App\Models\Proveedor::factory(1)->create();
        $this->call(InventarioInicialSeeder::class);
        \Illuminate\Support\Facades\Artisan::call('inventario:recalcular-totales');
        $this->call(PermisosSeeder::class);
    }
}
