<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Comprobante;

use InvalidArgumentException;

/**
 * Which voucher: its type (`tipo_comp`) and its number within the type
 * (`numerotipo`). The lines name their voucher with the text "type number"
 * (`comprobante_det.id_comp`), not with the header's own `id_comp`.
 */
final readonly class ComprobanteKey
{
    /** A reversal voucher's type is the original's plus this, with the same number. */
    public const int REVERSAL_TYPE_OFFSET = 2000;

    public function __construct(public int $type, public int $number)
    {
        if ($type <= 0 || $number <= 0) {
            throw new InvalidArgumentException("Invalid voucher key {$type} {$number}.");
        }
    }

    /**
     * The key of a line's `id_comp` ("type number").
     */
    public static function fromLineVoucherId(string $voucherId): self
    {
        if (preg_match('/^(\d+) (\d+)$/', trim($voucherId), $parts) !== 1) {
            throw new InvalidArgumentException("Invalid voucher id '{$voucherId}'.");
        }

        return new self((int) $parts[1], (int) $parts[2]);
    }

    /**
     * What the lines store in `comprobante_det.id_comp`.
     */
    public function lineVoucherId(): string
    {
        return "{$this->type} {$this->number}";
    }

    /**
     * The key of this voucher's reversal: the type plus 2000, the same number.
     */
    public function reversal(): self
    {
        return new self($this->type + self::REVERSAL_TYPE_OFFSET, $this->number);
    }

    public function equals(self $other): bool
    {
        return $this->type === $other->type && $this->number === $other->number;
    }
}
