<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PuenteAms;

/**
 * One booking cycle of a document, as `ams_registro_contable` keeps it.
 */
final readonly class FilaRegistro
{
    /**
     * @param  array<string, mixed>|null  $reference  what was written; null when only the reversal arrived
     */
    private function __construct(
        public int $id,
        public int $cycle,
        public ?string $key,
        public ?string $hash,
        public ?array $reference,
        public bool $isReversed,
    ) {
    }

    /**
     * @param  array<string, mixed>  $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['ciclo'],
            $row['llave'],
            $row['huella'],
            $row['referencia'] === null ? null : json_decode((string) $row['referencia'], true, flags: JSON_THROW_ON_ERROR),
            $row['reversado_en'] !== null,
        );
    }

    /**
     * Whether the row keeps that reference, with or without more: the previous
     * registries do not have the number of an agreement payment's voucher.
     *
     * @param  array<string, mixed>  $reference
     */
    public function names(array $reference): bool
    {
        return $this->reference !== null && array_intersect_key($this->reference, $reference) === $reference;
    }

    public function isActive(): bool
    {
        return ! $this->isReversed;
    }
}
