<?php

declare(strict_types=1);

namespace App\Accounting\PropertyTaxTransfer;

use InvalidArgumentException;

/**
 * What a transfer of the property tax and fire levy balances covers, as the
 * Cierre Predial y Bomberil screen asks for it: the fiscal year (January 1
 * to December 31) and the cost center, matched with LIKE as the legacy
 * screen did.
 */
final readonly class PropertyTaxTransferCriteria
{
    public function __construct(
        public string $fiscalYear,
        public string $costCenter,
    ) {
        if (preg_match('/^\d{4}$/', $fiscalYear) !== 1) {
            throw new InvalidArgumentException("Not a fiscal year: {$fiscalYear}");
        }
    }

    public function firstDay(): string
    {
        return $this->fiscalYear.'-01-01';
    }

    /**
     * The last day of the year, which the transfer voucher is dated on.
     */
    public function lastDay(): string
    {
        return $this->fiscalYear.'-12-31';
    }
}
