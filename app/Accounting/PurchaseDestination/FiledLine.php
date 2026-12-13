<?php

declare(strict_types=1);

namespace App\Accounting\PurchaseDestination;

/**
 * A budget line of a filed purchase destination (`ccpetdc_detalle`): the
 * budget line it copies, the purchase destination chosen for it, whether it
 * posts, and its debit and credit accounts (the first pair is stored on the
 * line, the others in `ccpetdc_cuentasadd`).
 */
final readonly class FiledLine
{
    /**
     * @param  string  $filing  the filing's id (`ccpetdc_detalle.consvigencia`)
     * @param  string|null  $creditAccount  the first credit account as stored; the column admits NULL
     * @param  list<array{debit: string, credit: string}>  $accounts  every debit and credit pair, the stored line's first
     */
    public function __construct(
        public string $id,
        public string $fiscalYear,
        public string $filing,
        public BudgetLine $budget,
        public string $destination,
        public string $debitAccount,
        public ?string $creditAccount,
        public string $posting,
        public array $accounts,
    ) {
    }
}
