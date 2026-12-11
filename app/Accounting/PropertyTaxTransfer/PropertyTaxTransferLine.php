<?php

declare(strict_types=1);

namespace App\Accounting\PropertyTaxTransfer;

/**
 * One line of the transfer voucher, as the legacy screen wrote it to
 * `comprobante_det`.
 */
final readonly class PropertyTaxTransferLine
{
    public function __construct(
        public string $account,
        public string $thirdParty,
        public string $costCenter,
        public float $debit,
        public float $credit,
    ) {
    }

    /**
     * @return array{account: string, third_party: string, cost_center: string, debit: float, credit: float}
     */
    public function toArray(): array
    {
        return [
            'account' => $this->account,
            'third_party' => $this->thirdParty,
            'cost_center' => $this->costCenter,
            'debit' => $this->debit,
            'credit' => $this->credit,
        ];
    }
}
