<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

/**
 * One budget line of a payment order (`tesoordenpago_det`, movement 201,
 * active) as the disbursement pays it: its budget keys, the account the
 * order credited and the disbursement debits (`tesoordenpago_cuenta.cuenta_cred`
 * of the first row with the same nine keys) and the cost center of its
 * budget section.
 */
final readonly class OrdenPorPagarLinea
{
    public function __construct(
        public string $account,
        public string $accountName,
        public string $source,
        public string $sourceName,
        public string $expenseYear,
        public string $section,
        public string $productService,
        public string $productServiceName,
        public string $indicator,
        public string $paymentMedium,
        public string $bpim,
        public float $value,
        public string $debitAccount,
        public string $costCenter,
        /** `tesoordenpago_det.id_det`. */
        public int $id = 0,
    ) {
    }

    /**
     * @return array{id: int, account: string, account_name: string, source: string, source_name: string, expense_year: string, section: string, product_service: string, product_service_name: string, indicator: string, payment_medium: string, bpim: string, value: float, debit_account: string, cost_center: string}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'account' => $this->account,
            'account_name' => $this->accountName,
            'source' => $this->source,
            'source_name' => $this->sourceName,
            'expense_year' => $this->expenseYear,
            'section' => $this->section,
            'product_service' => $this->productService,
            'product_service_name' => $this->productServiceName,
            'indicator' => $this->indicator,
            'payment_medium' => $this->paymentMedium,
            'bpim' => $this->bpim,
            'value' => $this->value,
            'debit_account' => $this->debitAccount,
            'cost_center' => $this->costCenter,
        ];
    }
}
