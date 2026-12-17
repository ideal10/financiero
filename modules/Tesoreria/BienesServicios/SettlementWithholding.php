<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

/**
 * A withholding of a goods and services settlement: the withholding
 * (`tesoretenciones.id`), its "código - nombre", the percentage and the value
 * the user typed. The value is not computed from the percentage, as on the
 * legacy screen.
 */
final readonly class SettlementWithholding
{
    public function __construct(
        public string $id,
        public string $name,
        public string $percentage,
        public float $value,
    ) {
    }

    /**
     * The withholding code the voucher uses: the first two characters of the
     * name, as the legacy screen took them.
     */
    public function code(): string
    {
        return substr($this->name, 0, 2);
    }

    /**
     * @param  array<string, mixed>  $input  as toArray() gives it
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';

        return new self($text('id'), $text('name'), $text('percentage'), is_numeric($input['value'] ?? null) ? (float) $input['value'] : 0.0);
    }

    /**
     * @return array{id: string, name: string, percentage: string, value: float}
     */
    public function toArray(): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'percentage' => $this->percentage, 'value' => $this->value];
    }
}
