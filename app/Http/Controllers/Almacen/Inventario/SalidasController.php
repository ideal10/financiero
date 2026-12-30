<?php

namespace App\Http\Controllers\Almacen\Inventario;

use Modules\Almacen\Inventario\Lado;

/**
 * Almacén > Inventario permanente > Salidas.
 */
class SalidasController extends DocumentosInventarioController
{
    protected const string BASE = 'almacen/inventario/salidas';

    protected const Lado LADO = Lado::Salida;

    protected const string NOMBRE = 'Salida de Almacén';

    protected const string PLURAL = 'Salidas de Almacén';
}
