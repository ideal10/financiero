<?php

namespace App\Http\Controllers\Almacen\Inventario;

use Modules\Almacen\Inventario\Catalogo;
use Modules\Almacen\Inventario\CatalogoRecorder;

/**
 * Parametrización > Almacén > Bodegas del inventario.
 */
class BodegasController extends CatalogoInventarioController
{
    protected const string BASE = 'parametrizacion/almacen/inventario-bodegas';

    protected const Catalogo CATALOGO = Catalogo::Bodegas;

    protected const string TITULO = 'Buscar Bodegas del Inventario';

    protected const string SCRIPT = 'bodegas.js';

    protected function guardarEn(CatalogoRecorder $recorder, ?int $id, array $input): int
    {
        return $recorder->guardarBodega($id, $input);
    }
}
