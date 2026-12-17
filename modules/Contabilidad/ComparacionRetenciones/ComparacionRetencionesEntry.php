<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionRetenciones;

/**
 * One row of the Comparar retenciones - contabilidad report: a payment order
 * (or its disbursement) with its treasury and accounting totals and
 * withholdings.
 *
 * The amounts are kept as computed and shown rounded to whole pesos, as the
 * legacy screens printed them. paymentMethod (CSF or SSF) belongs to the
 * disbursements.
 */
final readonly class ComparacionRetencionesEntry
{
    /**
     * @param  string  $documentId  the obligation number, or the disbursement number
     * @param  string  $date  as the database holds it (Y-m-d)
     * @param  string  $voucherCategory  the voucher type's category, blank when the type does not exist (the row then opens nothing)
     * @param  string  $voucherType  the voucher type code the row opens
     */
    public function __construct(
        public string $documentId,
        public string $date,
        public string $concept,
        public ?string $paymentMethod,
        public float $treasuryTotal,
        public float $voucherTotal,
        public float $treasuryWithholdings,
        public float $voucherWithholdings,
        public ComparacionRetencionesStatus $status,
        public string $voucherCategory,
        public string $voucherType,
    ) {
    }

    /**
     * The amounts also come formatted as the report prints them: whole pesos
     * with two zero decimals, comma decimal and dot thousands (1.234,00).
     *
     * @return array{document_id: string, date: string, concept: string, payment_method: string|null, treasury_total: float, treasury_total_formatted: string, voucher_total: float, voucher_total_formatted: string, treasury_withholdings: float, treasury_withholdings_formatted: string, voucher_withholdings: float, voucher_withholdings_formatted: string, status: string, status_label: string, voucher_category: string, voucher_type: string}
     */
    public function toArray(): array
    {
        return [
            'document_id' => $this->documentId,
            'date' => $this->date,
            'concept' => $this->concept,
            'payment_method' => $this->paymentMethod,
            'treasury_total' => $this->treasuryTotal,
            'treasury_total_formatted' => self::format($this->treasuryTotal),
            'voucher_total' => $this->voucherTotal,
            'voucher_total_formatted' => self::format($this->voucherTotal),
            'treasury_withholdings' => $this->treasuryWithholdings,
            'treasury_withholdings_formatted' => self::format($this->treasuryWithholdings),
            'voucher_withholdings' => $this->voucherWithholdings,
            'voucher_withholdings_formatted' => self::format($this->voucherWithholdings),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'voucher_category' => $this->voucherCategory,
            'voucher_type' => $this->voucherType,
        ];
    }

    /**
     * An amount as the screen shows it, in whole pesos.
     */
    public static function shown(float $amount): float
    {
        return round($amount);
    }

    private static function format(float $amount): string
    {
        return number_format(self::shown($amount), 2, ',', '.');
    }
}
