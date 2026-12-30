<?php

namespace App\Http\Controllers\Almacen\Inventario;

use Modules\Almacen\Inventario\Catalogo;
use Modules\Almacen\Inventario\CatalogoRecorder;
use Modules\Almacen\Inventario\MetodoValoracion;

/**
 * Parametrización > Almacén > Grupos del inventario: el método de valoración y
 * la cuenta de cada grupo.
 */
class GruposController extends CatalogoInventarioController
{
    protected const string BASE = 'parametrizacion/almacen/inventario-grupos';

    protected const Catalogo CATALOGO = Catalogo::Grupos;

    protected const string TITULO = 'Buscar Grupos del Inventario';

    protected const string SCRIPT = 'grupos.js';

    protected function guardarEn(CatalogoRecorder $recorder, ?int $id, array $input): int
    {
        return $recorder->guardarGrupo($id, $input);
    }

    protected function formOptions(): array
    {
        return [
            'metodos' => array_map(static fn (MetodoValoracion $metodo): array => ['value' => $metodo->value, 'label' => $metodo->label()], MetodoValoracion::cases()),
            'conceptos' => $this->catalog()->conceptosInventario(),
        ];
    }
}
