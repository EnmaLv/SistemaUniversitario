<?php

namespace App\Http\Controllers;

use App\Models\TipoProducto;
use Illuminate\Http\Request;

class ImplementoMaterialController extends ProductoPorTipoController
{
    public const DEPORTIVO = 'deportivo';

    protected function tipos(): array
    {
        return [
            self::DEPORTIVO => [
                'nombre'   => TipoProducto::IMPLEMENTO_DEPORTIVO,
                'etiqueta' => 'Implemento deportivo',
                'filtro'   => 'Deportivo',
                'icono'    => 'fa-futbol',
                'ayuda'    => 'Balones, raquetas, mallas, petos, conos…',
                'ejemplo'  => 'Ej: Balón de fútbol N.º 5',
            ],
        ];
    }

    protected function config(): array
    {
        return [
            'ruta'        => 'admin.deportes.implementos',
            'url'         => 'admin/deportes/implementos',
            'plural'      => 'Implementos deportivos',
            'nuevo'       => 'Nuevo implemento deportivo',
            'icono'       => 'fa-futbol',
            'descripcion' => 'Registra los implementos deportivos que se prestan; aquí ves su precio y cuántos hay.',
            'vacio'       => 'Todavía no hay implementos deportivos registrados. Pulsa "Nuevo implemento deportivo" para agregar el primero; luego podrás comprarlo en Compras.',
        ];
    }

    public function redirigirMaterialOficina(Request $request, $producto = null)
    {
        return redirect()->route('admin.deportes.implementos.index');
    }
}
