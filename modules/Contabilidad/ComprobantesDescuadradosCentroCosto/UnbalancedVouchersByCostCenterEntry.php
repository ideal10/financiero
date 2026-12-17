<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComprobantesDescuadradosCentroCosto;

/**
 * One row of the Comprobantes Descuadrados por Centro de Costo report.
 *
 * voucherCategory and voucherTypeCode are what the voucher screen opens the
 * voucher by; a blank category means the row does not open it, as the legacy
 * screen only did for the cost center rows whose type it found. reflectPage
 * is the legacy page that reflects the voucher again (opened with
 * ?consecutivo={number}); null means the row has no reflect button, and a
 * blank page means the legacy screen had no page for it (see
 * UnbalancedVouchersByCostCenterCalculator).
 */
final readonly class UnbalancedVouchersByCostCenterEntry
{
    public function __construct(
        public UnbalancedCostCenterIssue $issue,
        public string $voucherTypeName,
        public string $voucherTypeCode,
        public string $voucherCategory,
        public string $voucherNumber,
        public string $date,
        public string $concept,
        public string $costCenter,
        public float $debit,
        public float $credit,
        public ?string $reflectPage = null,
        public string $account = '',
        public string $status = '',
    ) {
    }

    /**
     * The concept column as the legacy screen wrote it for each kind of row.
     */
    public function description(): string
    {
        return match ($this->issue) {
            UnbalancedCostCenterIssue::CostCenter => $this->concept,
            UnbalancedCostCenterIssue::BlankAccount => "{$this->concept} - CUENTA NO EXISTE '{$this->account}'",
            UnbalancedCostCenterIssue::NoLines => 'EL COMPROBANTE NO TIENE MOVIMIENTOS - Estado: '.($this->status == 1 ? 'ACTIVO' : 'PASIVO'),
        };
    }

    /**
     * @return array{issue: string, voucher_type_name: string, voucher_type_code: string, voucher_category: string, voucher_number: string, date: string, description: string, cost_center: string, debit: float, credit: float, reflect_page: ?string}
     */
    public function toArray(): array
    {
        return [
            'issue' => $this->issue->value,
            'voucher_type_name' => $this->voucherTypeName,
            'voucher_type_code' => $this->voucherTypeCode,
            'voucher_category' => $this->voucherCategory,
            'voucher_number' => $this->voucherNumber,
            'date' => $this->date,
            'description' => $this->description(),
            'cost_center' => $this->costCenter,
            'debit' => $this->debit,
            'credit' => $this->credit,
            'reflect_page' => $this->reflectPage,
        ];
    }
}
