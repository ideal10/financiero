<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Comprobante;

/**
 * The header of an accounting voucher (`comprobante_cab`).
 */
final readonly class CabeceraComprobante
{
    /**
     * @param  string  $status  '1' active, '0' annulled
     */
    public function __construct(
        public string $number,
        public string $type,
        public string $date,
        public string $concept,
        public string $status,
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  a `comprobante_cab` row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (string) $row['numerotipo'],
            (string) $row['tipo_comp'],
            (string) $row['fecha'],
            (string) $row['concepto'],
            (string) $row['estado'],
        );
    }
}
