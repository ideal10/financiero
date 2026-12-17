<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionIngresos;

/**
 * One row of the Comparar ... - contabilidad income reports: an income
 * document next to the bank value of its accounting voucher.
 *
 * incomeAmount and difference are rounded as the legacy screen printed them
 * (see IncomeVoucherSource::shownDecimals()); voucherAmount, the debit minus
 * the credit of the voucher's lines, is not. The status was decided on the
 * difference before rounding. paymentMethod (CSF or SSF) belongs to the
 * collections by transfer. voucherCategory and voucherType are what the
 * voucher screen opens the voucher by; a blank category means the row does
 * not open it.
 */
final readonly class IncomeVoucherComparisonEntry
{
    /**
     * @param  string  $date  Y-m-d
     * @param  string  $voucherType  the voucher type code the row opens
     * @param  string  $voucherCategory  the category (`tipo_comprobante.id_cat`) of that type
     */
    public function __construct(
        public string $documentId,
        public string $date,
        public ?string $paymentMethod,
        public string $concept,
        public float $incomeAmount,
        public float $voucherAmount,
        public float $difference,
        public IncomeVoucherComparisonStatus $status,
        public string $voucherType,
        public string $voucherCategory,
    ) {
    }

    /**
     * The amounts also come formatted as the report prints them: two
     * decimals, comma decimal and dot thousands (1.234,00).
     *
     * @return array{document_id: string, date: string, date_formatted: string, payment_method: string|null, concept: string, income_amount: float, income_amount_formatted: string, voucher_amount: float, voucher_amount_formatted: string, difference: float, difference_formatted: string, status: string, voucher_type: string, voucher_category: string}
     */
    public function toArray(): array
    {
        return [
            'document_id' => $this->documentId,
            'date' => $this->date,
            'date_formatted' => self::displayDate($this->date),
            'payment_method' => $this->paymentMethod,
            'concept' => $this->concept,
            'income_amount' => $this->incomeAmount,
            'income_amount_formatted' => self::format($this->incomeAmount),
            'voucher_amount' => $this->voucherAmount,
            'voucher_amount_formatted' => self::format($this->voucherAmount),
            'difference' => $this->difference,
            'difference_formatted' => self::format($this->difference),
            'status' => $this->status->value,
            'voucher_type' => $this->voucherType,
            'voucher_category' => $this->voucherCategory,
        ];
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
