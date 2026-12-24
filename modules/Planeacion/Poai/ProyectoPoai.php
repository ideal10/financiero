<?php

declare(strict_types=1);

namespace Modules\Planeacion\Poai;

/**
 * Un proyecto del POAI con sus recursos, para su subtotal.
 */
final readonly class ProyectoPoai
{
    /**
     * @param  non-empty-list<RenglonPoai>  $renglones
     */
    public function __construct(public array $renglones)
    {
    }

    /** El proyecto y su dependencia, que son los mismos en todos sus recursos. */
    public function datos(): RenglonPoai
    {
        return $this->renglones[0];
    }

    public function total(): float
    {
        return round(array_sum(array_map(static fn (RenglonPoai $renglon): float => $renglon->valor, $this->renglones)), 2);
    }
}
