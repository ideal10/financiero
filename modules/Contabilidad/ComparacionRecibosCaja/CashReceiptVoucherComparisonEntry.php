<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionRecibosCaja;

/**
 * One row of the Comparar recibo de ingreso and recaudo servicios públicos -
 * contabilidad reports: a cash receipt next to the debit of its accounting
 * voucher.
 *
 * The amounts are rounded to whole pesos, as the legacy screens compared and
 * printed them. voucherAmount is the voucher's debit only (the cash receipts'
 * difference also adds the voucher's credit, which the screen does not show).
 * isAnnulledText marks the rows the legacy public services screen wrote in
 * red text (a receipt annulled in treasury), whatever their colour.
 * voucherCategory and voucherType are what the voucher screen opens the
 * voucher by; a blank category means the row does not open it.
 */
final readonly class CashReceiptVoucherComparisonEntry
{
    /**
     * @param  string  $treasuryStatus  the receipt's own status (S, N...)
     * @param  bool  $isVoucherActive  the voucher exists and its status is 1 (the legacy S, else N)
     * @param  string  $voucherType  the voucher type code the row opens
     * @param  string  $voucherCategory  the category (`tipo_comprobante.id_cat`) of that type
     */
    public function __construct(
        public string $documentId,
        public string $concept,
        public string $treasuryStatus,
        public bool $isVoucherActive,
        public float $treasuryAmount,
        public float $voucherAmount,
        public float $difference,
        public CashReceiptVoucherComparisonStatus $status,
        public bool $isAnnulledText,
        public string $voucherType,
        public string $voucherCategory,
    ) {
    }

    /**
     * The amounts also come formatted as the report prints them: two
     * decimals, comma decimal and dot thousands (1.234,00).
     *
     * @return array{document_id: string, concept: string, treasury_status: string, voucher_status: string, treasury_amount: float, treasury_amount_formatted: string, voucher_amount: float, voucher_amount_formatted: string, difference: float, difference_formatted: string, status: string, is_annulled_text: bool, voucher_type: string, voucher_category: string}
     */
    public function toArray(): array
    {
        return [
            'document_id' => $this->documentId,
            'concept' => $this->concept,
            'treasury_status' => $this->treasuryStatus,
            'voucher_status' => $this->voucherStatus(),
            'treasury_amount' => $this->treasuryAmount,
            'treasury_amount_formatted' => self::format($this->treasuryAmount),
            'voucher_amount' => $this->voucherAmount,
            'voucher_amount_formatted' => self::format($this->voucherAmount),
            'difference' => $this->difference,
            'difference_formatted' => self::format($this->difference),
            'status' => $this->status->value,
            'is_annulled_text' => $this->isAnnulledText,
            'voucher_type' => $this->voucherType,
            'voucher_category' => $this->voucherCategory,
        ];
    }

    /**
     * The accounting status as the legacy screens read it: S or N.
     */
    public function voucherStatus(): string
    {
        return $this->isVoucherActive ? 'S' : 'N';
    }

    private static function format(float $amount): string
    {
        return number_format($amount, 2, ',', '.');
    }
}
