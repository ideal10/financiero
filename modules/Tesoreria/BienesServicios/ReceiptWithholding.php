<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

/**
 * A withholding of a goods and services receipt: either one the settlement
 * already had (type L, which the screen did not let the user remove) or one
 * added on the receipt (type N).
 *
 * The code is the withholding's `tesoretenciones.id` padded to two digits,
 * as the legacy screen built it, even though it is then used as the
 * withholding's code.
 */
final readonly class ReceiptWithholding
{
    public const string FROM_SETTLEMENT = 'L';

    public const string ADDED = 'N';

    public function __construct(
        public string $code,
        public string $name,
        public string $percentage,
        public float $value,
        public string $type,
    ) {
    }

    /**
     * The id padded as the legacy screen did: an id of one character gets a
     * leading zero.
     */
    public static function codeFor(string $id): string
    {
        return strlen($id) > 1 ? $id : '0'.$id;
    }

    public function isFromSettlement(): bool
    {
        return $this->type === self::FROM_SETTLEMENT;
    }

    /**
     * @param  array<string, mixed>  $input  as toArray() gives it
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? (string) $input[$key] : '';

        return new self(
            $text('code'),
            $text('name'),
            $text('percentage'),
            is_numeric($input['value'] ?? null) ? (float) $input['value'] : 0.0,
            $text('type') === self::FROM_SETTLEMENT ? self::FROM_SETTLEMENT : self::ADDED,
        );
    }

    /**
     * @return array{code: string, name: string, percentage: string, value: float, type: string}
     */
    public function toArray(): array
    {
        return ['code' => $this->code, 'name' => $this->name, 'percentage' => $this->percentage, 'value' => $this->value, 'type' => $this->type];
    }
}
