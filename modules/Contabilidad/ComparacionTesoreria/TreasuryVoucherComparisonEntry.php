<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionTesoreria;

/**
 * One row of the Comparar ... - contabilidad reports: a treasury document
 * next to the debit and credit of its accounting voucher.
 *
 * The amounts are not rounded: they are printed as the legacy screens did.
 * costCenter belongs to the third party payments and other disbursements;
 * transferType and direction (SALIDA or ENTRADA, from the transfer's origin)
 * to the bank transfers.
 */
final readonly class TreasuryVoucherComparisonEntry
{
    /**
     * @param  string  $date  Y-m-d
     * @param  string  $treasuryStatus  the document's own status (S, N...)
     * @param  bool  $isVoucherActive  the voucher exists and its status is not zero (the legacy S, else N)
     * @param  string  $voucherType  the voucher type the row opens
     */
    public function __construct(
        public string $documentId,
        public string $date,
        public string $treasuryStatus,
        public string $bankAccount,
        public ?string $costCenter,
        public ?string $transferType,
        public ?string $direction,
        public string $concept,
        public float $treasuryAmount,
        public bool $isVoucherActive,
        public float $debit,
        public float $credit,
        public float $difference,
        public TreasuryVoucherComparisonStatus $status,
        public string $voucherType,
    ) {
    }

    /**
     * The amounts also come formatted as the report prints them: two
     * decimals, comma decimal and dot thousands (1.234,00).
     *
     * @return array{document_id: string, date: string, date_formatted: string, treasury_status: string, bank_account: string, cost_center: string|null, transfer_type: string|null, direction: string|null, concept: string, treasury_amount: float, treasury_amount_formatted: string, voucher_status: string, debit: float, debit_formatted: string, credit: float, credit_formatted: string, difference: float, difference_formatted: string, status: string, voucher_type: string}
     */
    public function toArray(): array
    {
        return [
            'document_id' => $this->documentId,
            'date' => $this->date,
            'date_formatted' => self::displayDate($this->date),
            'treasury_status' => $this->treasuryStatus,
            'bank_account' => $this->bankAccount,
            'cost_center' => $this->costCenter,
            'transfer_type' => $this->transferType,
            'direction' => $this->direction,
            'concept' => $this->concept,
            'treasury_amount' => $this->treasuryAmount,
            'treasury_amount_formatted' => self::format($this->treasuryAmount),
            'voucher_status' => $this->voucherStatus(),
            'debit' => $this->debit,
            'debit_formatted' => self::format($this->debit),
            'credit' => $this->credit,
            'credit_formatted' => self::format($this->credit),
            'difference' => $this->difference,
            'difference_formatted' => self::format($this->difference),
            'status' => $this->status->value,
            'voucher_type' => $this->voucherType,
        ];
    }

    /**
     * The accounting status as the legacy screens showed it: S or N.
     */
    public function voucherStatus(): string
    {
        return $this->isVoucherActive ? 'S' : 'N';
    }

    public static function displayDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }

    private static function format(float $amount): string
    {
        return number_format($amount, 2, ',', '.');
    }
}
