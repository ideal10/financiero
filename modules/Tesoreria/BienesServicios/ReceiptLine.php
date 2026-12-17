<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

/**
 * One income of the settlement a goods and services receipt collects, as
 * teso-ingresoBienesServicios.php loaded it from `tesobienesservicios_det`:
 * the net value, the value with VAT and the VAT the screen carried for the
 * line (see ReceiptCatalog::settlement() for why that VAT may belong to
 * another line).
 */
final readonly class ReceiptLine
{
    public function __construct(
        public string $incomeCode,
        public string $incomeName,
        public string $costCenter,
        public string $source,
        public float $value,
        public float $total,
        public float $vat,
    ) {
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
            $number('value'),
            $number('total'),
            $number('vat'),
        );
    }

    /**
     * @return array{income_code: string, income_name: string, cost_center: string, source: string, value: float, total: float, vat: float}
     */
    public function toArray(): array
    {
        return [
            'income_code' => $this->incomeCode,
            'income_name' => $this->incomeName,
            'cost_center' => $this->costCenter,
            'source' => $this->source,
            'value' => $this->value,
            'total' => $this->total,
            'vat' => $this->vat,
        ];
    }
}
