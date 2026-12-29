<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Contraloria\CuentasBancarias;

/** One bank account of the F03, in the order of the file's columns. */
final readonly class CuentaBancariaF03
{
    public function __construct(
        public string $bank,
        public string $account,
        public string $number,
        public string $purpose,
        public float $income,
        public float $ledgerBalance,
        public float $statementBalance,
    ) {
    }

    /**
     * The eight columns: the legacy report gave the books of accounting as the
     * treasury book too.
     *
     * @return array{0: string, 1: string, 2: string, 3: string, 4: float, 5: float, 6: float, 7: float}
     */
    public function cells(): array
    {
        return [$this->bank, $this->account, $this->number, $this->purpose, $this->income, $this->ledgerBalance, $this->statementBalance, $this->ledgerBalance];
    }
}
