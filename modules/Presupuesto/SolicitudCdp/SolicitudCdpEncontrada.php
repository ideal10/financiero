<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SolicitudCdp;

/**
 * A row of the CDP request search.
 */
final readonly class SolicitudCdpEncontrada
{
    /**
     * @param  string  $requestDate  d/m/Y
     * @param  string  $expiryDate  d/m/Y
     * @param  int|null  $cdp  the number of the CDP made from it, null when there is none
     */
    public function __construct(
        public int $id,
        public string $fiscalYear,
        public int $number,
        public string $requestDate,
        public string $expiryDate,
        public string $areaName,
        public string $purpose,
        public float $value,
        public string $status,
        public ?int $cdp = null,
    ) {
    }

    /**
     * @param  array<string, mixed>  $row
     */
    public static function fromRow(array $row): self
    {
        $dmy = static fn (mixed $date): string => is_string($date) && $date !== '' ? date('d/m/Y', (int) strtotime($date)) : '';

        return new self(
            (int) $row['id'],
            (string) $row['vigencia'],
            (int) $row['consecutivo'],
            $dmy($row['fecha_solicitud']),
            $dmy($row['fecha_vencimiento']),
            (string) $row['nombre_area'],
            (string) $row['objeto'],
            round((float) $row['valor'], 2),
            (string) $row['estado'],
            $row['cdp'] === null ? null : (int) $row['cdp'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
