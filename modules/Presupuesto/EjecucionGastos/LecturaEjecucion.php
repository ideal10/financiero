<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastos;

/**
 * Lo que se leyó de las bases de la red para una ejecución de gastos: los
 * movimientos ya sumados, el catálogo de nombres (con los proyectos de las
 * bases leídas), el nombre de cada base leída y las que no se pudieron abrir.
 * Con esto se arma el árbol de la ejecución general o el de inversión.
 */
final readonly class LecturaEjecucion
{
    /**
     * @param  list<Movimiento>  $movimientos
     * @param  array<string, string>  $unidades  nombre de cada base leída por código
     * @param  list<string>  $sinLeer  las bases que no se pudieron abrir (`código - nombre`)
     */
    public function __construct(
        public array $movimientos,
        public CatalogoEjecucion $catalogo,
        public array $unidades = [],
        public array $sinLeer = [],
    ) {
    }
}
