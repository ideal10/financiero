<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionBancoEgresoNomina;

/**
 * One row of the Comparar valor banco - egreso nómina neto report: a payroll
 * disbursement next to the bank credits of its accounting voucher.
 *
 * The amounts are rounded to whole pesos, as the legacy screen compared and
 * printed them. isReversedText marks the rows the legacy screen wrote in red
 * (a reversed disbursement whose voucher is not active). voucherCategory,
 * voucherTypeCode and voucherNumber are what the voucher screen opens the
 * voucher by; a blank category means the row does not open it.
 */
final readonly class ComparacionBancoEgresoNominaEntry
{
    /**
     * @param  string  $paymentMethod  CSF or SSF, as the disbursement stores it
     */
    public function __construct(
        public string $disbursementId,
        public string $date,
        public string $paymentMethod,
        public string $concept,
        public float $treasuryAmount,
        public float $accountingAmount,
        public float $difference,
        public ComparacionBancoEgresoNominaStatus $status,
        public bool $isReversedText,
        public string $voucherCategory,
        public string $voucherTypeCode,
        public string $voucherNumber,
    ) {
    }

    /**
     * @return array{disbursement_id: string, date: string, payment_method: string, concept: string, treasury_amount: float, accounting_amount: float, difference: float, status: string, is_reversed_text: bool, voucher_category: string, voucher_type_code: string, voucher_number: string}
     */
    public function toArray(): array
    {
        return [
            'disbursement_id' => $this->disbursementId,
            'date' => $this->date,
            'payment_method' => $this->paymentMethod,
            'concept' => $this->concept,
            'treasury_amount' => $this->treasuryAmount,
            'accounting_amount' => $this->accountingAmount,
            'difference' => $this->difference,
            'status' => $this->status->value,
            'is_reversed_text' => $this->isReversedText,
            'voucher_category' => $this->voucherCategory,
            'voucher_type_code' => $this->voucherTypeCode,
            'voucher_number' => $this->voucherNumber,
        ];
    }
}
