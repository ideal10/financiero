<?php

declare(strict_types=1);

namespace App\Accounting\TrialBalance;

/**
 * One account of the trial balance.
 */
final readonly class TrialBalanceLine
{
    public function __construct(
        public string $accountCode,
        public string $accountName,
        public float $openingBalance,
        public float $debits,
        public float $credits,
        public float $closingBalance,
    ) {
    }
}
