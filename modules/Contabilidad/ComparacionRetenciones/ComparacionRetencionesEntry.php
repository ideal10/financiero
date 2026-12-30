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
     * @return array{document_id: string, date: string, concept: string, payment_method: string|null, treasury_total: float, voucher_total: float, treasury_withholdings: float, voucher_withholdings: float, status: string, status_label: string, voucher_category: string, voucher_type: string}
     */
    public function toArray(): array
    {
        return [
            'document_id' => $this->documentId,
            'date' => $this->date,
            'concept' => $this->concept,
            'payment_method' => $this->paymentMethod,
            'treasury_total' => self::shown($this->treasuryTotal),
            'voucher_total' => self::shown($this->voucherTotal),
            'treasury_withholdings' => self::shown($this->treasuryWithholdings),
            'voucher_withholdings' => self::shown($this->voucherWithholdings),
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
}
