<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotaBancaria;

/**
 * One line of a bank note as the server resolved it: the bank account, the
 * charge with its accounting account and, when the charge has one, its
 * budget line (`pptonotasbanppto`).
 */
final readonly class LineaNotaBancaria
{
    /**
     * @param  array{account: string, source: string, classifier: string}|null  $budget
     */
    public function __construct(
        public string $costCenter,
        public string $document,
        public CuentaBancaria $bankAccount,
        public GastoBancario $charge,
        public float $value,
        public ?array $budget,
    ) {
    }
}
