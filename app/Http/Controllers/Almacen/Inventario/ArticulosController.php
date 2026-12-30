<?php

namespace App\Http\Controllers\Almacen\Inventario;

use Modules\Almacen\Inventario\Catalogo;
use Modules\Almacen\Inventario\CatalogoRecorder;

/**
 * Almacén > Inventario permanente > Artículos.
 */
class ArticulosController extends CatalogoInventarioController
{
    protected const string BASE = 'almacen/inventario/articulos';

    protected const Catalogo CATALOGO = Catalogo::Articulos;

    protected const string TITULO = 'Buscar Artículos del Inventario';

    protected const string SCRIPT = 'articulos.js';

    protected function guardarEn(CatalogoRecorder $recorder, ?int $id, array $input): int
    {
        return $recorder->guardarArticulo($id, $input);
    }

    protected function formOptions(): array
    {
        return [
            'grupos' => array_values(array_filter($this->catalog()->buscar(Catalogo::Grupos, '')['filas'], static fn (array $grupo): bool => $grupo['activo'])),
            'unidades' => $this->catalog()->unidades(),
        ];
    }
}
