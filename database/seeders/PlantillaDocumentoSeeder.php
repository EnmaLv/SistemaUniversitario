<?php

namespace Database\Seeders;

use App\Models\FormatoImpresionGlobal;
use App\Services\FormatoDocumentoService;
use Illuminate\Database\Seeder;

class PlantillaDocumentoSeeder extends Seeder
{
    public function run(): void
    {
        FormatoImpresionGlobal::actual();
        FormatoDocumentoService::asegurarCatalogo();
    }
}
