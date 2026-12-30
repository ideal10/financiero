<?php

namespace App\Http\Controllers\Almacen\Inventario;

use Modules\Almacen\Inventario\Lado;

/**
 * Almacén > Inventario permanente > Entradas.
 */
class EntradasController extends DocumentosInventarioController
{
    protected const string BASE = 'almacen/inventario/entradas';

    protected const Lado LADO = Lado::Entrada;

    protected const string NOMBRE = 'Entrada de Almacén';

    protected const string PLURAL = 'Entradas de Almacén';
}
