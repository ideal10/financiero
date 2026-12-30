<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario\Migracion;

use Modules\Almacen\Inventario\Control;

/**
 * Lo que haría la migración de una entidad.
 */
final readonly class PlanMigracion
{
    /**
     * @param  array<string, int>  $catalogos  bodegas, grupos y artículos por crear
     * @param  list<array{control: Control, bodega: string, articulo: string, cantidad: int, costo: int, ultimo: string}>  $saldos  los que quedan con algo
     * @param  list<string>  $bloqueos  lo que impide migrar
     * @param  list<string>  $avisos  lo que conviene revisar
     */
    public function __construct(public array $catalogos, public array $saldos, public array $bloqueos, public array $avisos)
    {
    }

    /**
     * @return array{cuantos: int, costo: int} costo en centavos
     */
    public function total(Control $control): array
    {
        $saldos = array_filter($this->saldos, static fn (array $saldo): bool => $saldo['control'] === $control);

        return ['cuantos' => count($saldos), 'costo' => (int) array_sum(array_column($saldos, 'costo'))];
    }
}
