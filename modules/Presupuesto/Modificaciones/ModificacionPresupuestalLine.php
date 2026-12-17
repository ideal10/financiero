<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Modificaciones;

/**
 * One budget item (rubro) of a budget modification. For an addition or a
 * reduction the amount is on the income or the expense side; for a transfer,
 * on the credit (income) or counter-credit (expense) side.
 */
final readonly class ModificacionPresupuestalLine
{
    public function __construct(
        public string $item,
        public string $itemName,
        public string $sourceCode,
        public string $sourceName,
        public float $income,
        public float $expense,
    ) {
    }
}
