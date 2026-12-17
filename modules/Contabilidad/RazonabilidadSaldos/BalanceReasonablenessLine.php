<?php

declare(strict_types=1);

namespace Modules\Contabilidad\RazonabilidadSaldos;

/**
 * One account of the Razonabilidad Saldos Finales report.
 *
 * The amounts are the ones the legacy screen read back from its temporary
 * table: PHP's text of the float, with 14 significant digits. isDetail marks
 * the accounts of the report's level (nine digits on every entity), which the
 * legacy screen showed in plain type, checked against their nature and let
 * open in the account ledger; the others are their parents, in bold.
 * chipBalance is the `cuentasaldos` closing balance the legacy Excel set
 * beside the opening balance, null when there is none.
 */
final readonly class BalanceReasonablenessLine
{
    public function __construct(
        public string $account,
        public string $name,
        public float $openingBalance,
        public float $closingBalance,
        public bool $isDetail,
        public bool $needsReview,
        public ?string $chipBalance = null,
    ) {
    }

    /**
     * @return array{account: string, name: string, closing_balance: float, detail: bool, needs_review: bool}
     */
    public function toArray(): array
    {
        return [
            'account' => $this->account,
            'name' => $this->name,
            'closing_balance' => $this->closingBalance,
            'detail' => $this->isDetail,
            'needs_review' => $this->needsReview,
        ];
    }
}
