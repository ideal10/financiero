<?php

declare(strict_types=1);

namespace App\Accounting\PropertyTaxTransfer;

/**
 * One transfer of the screen: the issuing account whose balance moves and
 * the receiving account it moves to. Either is blank when its `dominios`
 * row is missing or empty.
 */
final readonly class PropertyTaxTransferAccounts
{
    public function __construct(
        public string $issuingAccount,
        public string $receivingAccount,
    ) {
    }
}
