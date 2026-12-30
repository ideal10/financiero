<?php

namespace App\Http\Controllers\Almacen\Inventario;

use Modules\Almacen\Inventario\Lado;

/**
 * Almacén > Inventario permanente > Traslados.
 */
class TrasladosController extends DocumentosInventarioController
{
    protected const string BASE = 'almacen/inventario/traslados';

    protected const Lado LADO = Lado::Traslado;

    protected const string NOMBRE = 'Traslado entre Bodegas';

    protected const string PLURAL = 'Traslados entre Bodegas';
}
