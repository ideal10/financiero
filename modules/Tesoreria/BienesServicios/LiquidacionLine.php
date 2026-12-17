<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

/**
 * One income of a goods and services settlement, as the Agregar button of
 * teso-liquidabienesservicios.php computed it: the value typed is the total,
 * VAT included when the income is taxed, so the VAT is taken out of it and the
 * line keeps the net value.
 */
final readonly class LiquidacionLine
{
    /**
     * @param  string  $accountingConcept  the income's accounting concept
     *                                     (conceptoscontables `C`), which
     *                                     gives the voucher accounts
     * @param  string  $vatCode  the VAT concept (conceptoscontables `IG`)
     * @param  string  $causation  the Causación contable chosen when the line
     *                             was added (1 Si, 2 No); the voucher follows
     *                             the settlement's, not this one
     */
    public function __construct(
        public string $incomeCode,
        public string $incomeName,
        public string $costCenter,
        public string $source,
        public float $netValue,
        public float $vatValue,
        public float $totalValue,
        public string $vatCode,
        public float $vatPercentage,
        public string $vatName,
        public string $accountingConcept,
        public string $causation,
    ) {
    }

    /**
     * Takes the VAT out of the value typed. With a taxed income the VAT is
     * value / (1 + rate) × rate, rounded to cents, at the rate of the VAT
     * concept (0 when the concept does not exist); otherwise there is none.
     *
     * @param  array{percentage: string, name: string}|null  $vatConcept
     */
    public static function calculate(
        string $incomeCode,
        string $incomeName,
        string $costCenter,
        string $source,
        string $value,
        string $vatCode,
        string $accountingConcept,
        string $causation,
        bool $isTaxed,
        ?array $vatConcept,
    ): self {
        $value = str_replace(',', '', $value);
        $total = (float) $value;
        $percentage = 0.0;
        $name = '';
        $vat = 0.0;
        if ($isTaxed) {
            $percentage = ($vatConcept['percentage'] ?? '') !== '' ? (float) $vatConcept['percentage'] : 0.0;
            $name = (string) ($vatConcept['name'] ?? '');
            $vat = round(($total / (($percentage + 100) / 100)) * ($percentage / 100), 2);
        }

        return new self($incomeCode, $incomeName, $costCenter, $source, $total - $vat, $vat, $total, $vatCode, $percentage, $name, $accountingConcept, $causation);
    }

    /**
     * @param  array<string, mixed>  $input  as toArray() gives it
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? (string) $input[$key] : '';
        $number = fn (string $key): float => is_numeric($input[$key] ?? null) ? (float) $input[$key] : 0.0;

        return new self(
            $text('income_code'),
            $text('income_name'),
            $text('cost_center'),
            $text('source'),
            $number('net_value'),
            $number('vat_value'),
            $number('total_value'),
            $text('vat_code'),
            $number('vat_percentage'),
            $text('vat_name'),
            $text('accounting_concept'),
            $text('causation'),
        );
    }

    /**
     * @return array{income_code: string, income_name: string, cost_center: string, source: string, net_value: float, vat_value: float, total_value: float, vat_code: string, vat_percentage: float, vat_name: string, accounting_concept: string, causation: string}
     */
    public function toArray(): array
    {
        return [
            'income_code' => $this->incomeCode,
            'income_name' => $this->incomeName,
            'cost_center' => $this->costCenter,
            'source' => $this->source,
            'net_value' => $this->netValue,
            'vat_value' => $this->vatValue,
            'total_value' => $this->totalValue,
            'vat_code' => $this->vatCode,
            'vat_percentage' => $this->vatPercentage,
            'vat_name' => $this->vatName,
            'accounting_concept' => $this->accountingConcept,
            'causation' => $this->causation,
        ];
    }
}
