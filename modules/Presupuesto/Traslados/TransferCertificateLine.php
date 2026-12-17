<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Traslados;

/**
 * One budget line of a transfer: its CCPET account with the complementary
 * classifiers, and the amount it is credited or counter-credited.
 */
final readonly class TransferCertificateLine
{
    public function __construct(
        public string $expenseType,
        public string $budgetSection,
        public string $paymentMethod,
        public string $expenseValidity,
        public string $project,
        public string $programmatic,
        public string $account,
        public string $fundingSource,
        public float $credit,
        public float $counterCredit,
    ) {
    }
}
