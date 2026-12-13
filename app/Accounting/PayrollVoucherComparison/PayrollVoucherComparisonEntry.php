<?php

declare(strict_types=1);

namespace App\Accounting\PayrollVoucherComparison;

/**
 * One row of the Comparar liquidación de nómina and egreso de nómina -
 * contabilidad reports: a payroll document next to the bank value of its
 * accounting voucher.
 *
 * documentLabel is the number the screen prints ("12 (34)": the document and
 * the one it comes from or goes with); voucherNumber is the number the voucher
 * double click opens, which is not always the one the voucher was read by (see
 * PayrollVoucherComparisonCalculator). payrollAmount and difference are
 * rounded to cents as the legacy screen printed them; voucherAmount, the debit
 * minus the credit of the voucher's lines, is not. The status was decided on
 * the difference before rounding. voucherCategory and voucherType are what the
 * voucher screen opens the voucher by; a blank category means the row does
 * not open it.
 */
final readonly class PayrollVoucherComparisonEntry
{
    /**
     * @param  string  $date  Y-m-d
     * @param  string  $concept  as printed: the voucher's and, in the 2026 sources, " - " and the third party
     * @param  string  $voucherType  the voucher type code the row opens
     * @param  string  $voucherCategory  the category (`tipo_comprobante.id_cat`) of that type
     * @param  string  $voucherNumber  the number of the voucher the row opens
     */
    public function __construct(
        public string $documentLabel,
        public string $date,
        public string $concept,
        public float $payrollAmount,
        public float $voucherAmount,
        public float $difference,
        public PayrollVoucherComparisonStatus $status,
        public string $voucherType,
        public string $voucherCategory,
        public string $voucherNumber,
    ) {
    }

    /**
     * The amounts also come formatted as the report prints them: two
     * decimals, comma decimal and dot thousands (1.234,00).
     *
     * @return array{document_label: string, date: string, date_formatted: string, concept: string, payroll_amount: float, payroll_amount_formatted: string, voucher_amount: float, voucher_amount_formatted: string, difference: float, difference_formatted: string, status: string, voucher_type: string, voucher_category: string, voucher_number: string}
     */
    public function toArray(): array
    {
        return [
            'document_label' => $this->documentLabel,
            'date' => $this->date,
            'date_formatted' => self::displayDate($this->date),
            'concept' => $this->concept,
            'payroll_amount' => $this->payrollAmount,
            'payroll_amount_formatted' => self::format($this->payrollAmount),
            'voucher_amount' => $this->voucherAmount,
            'voucher_amount_formatted' => self::format($this->voucherAmount),
            'difference' => $this->difference,
            'difference_formatted' => self::format($this->difference),
            'status' => $this->status->value,
            'voucher_type' => $this->voucherType,
            'voucher_category' => $this->voucherCategory,
            'voucher_number' => $this->voucherNumber,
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
