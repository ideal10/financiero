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
final readonly class ComparacionTesoreriaEntry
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
        public ComparacionTesoreriaStatus $status,
        public string $voucherType,
    ) {
    }

    /**
     * @return array{document_id: string, date: string, treasury_status: string, bank_account: string, cost_center: string|null, transfer_type: string|null, direction: string|null, concept: string, treasury_amount: float, voucher_status: string, debit: float, credit: float, difference: float, status: string, voucher_type: string}
     */
    public function toArray(): array
    {
        return [
            'document_id' => $this->documentId,
            'date' => $this->date,
            'treasury_status' => $this->treasuryStatus,
            'bank_account' => $this->bankAccount,
            'cost_center' => $this->costCenter,
            'transfer_type' => $this->transferType,
            'direction' => $this->direction,
            'concept' => $this->concept,
            'treasury_amount' => $this->treasuryAmount,
            'voucher_status' => $this->voucherStatus(),
            'debit' => $this->debit,
            'credit' => $this->credit,
            'difference' => $this->difference,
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
}
