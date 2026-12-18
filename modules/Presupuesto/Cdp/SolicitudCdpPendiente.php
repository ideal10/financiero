<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

/**
 * A CDP request (`plan_solicitud_cdp`) as the CDP-from-request screen lists
 * it: `id` is what the CDP is linked by, `number` what staff read.
 */
final readonly class SolicitudCdpPendiente
{
    /** `plan_solicitud_cdp.estado` of a request waiting for its CDP. */
    public const string PENDING = 'S';

    /** `plan_solicitud_cdp.estado` once its CDP is made. */
    public const string APPROVED = 'A';

    /**
     * @param  string  $requestDate  Y-m-d
     * @param  string  $expiryDate  Y-m-d
     */
    public function __construct(
        public int $id,
        public int $number,
        public string $fiscalYear,
        public string $requestDate,
        public string $expiryDate,
        public string $areaCode,
        public string $areaName,
        public string $purpose,
        public string $state,
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  a `plan_solicitud_cdp` row with `nombrearea`
     */
    public static function fromRow(array $row): self
    {
        $text = static fn (string $column): string => (string) ($row[$column] ?? '');

        return new self(
            id: (int) ($row['id'] ?? 0),
            number: (int) ($row['consecutivo'] ?? 0),
            fiscalYear: $text('vigencia'),
            requestDate: $text('fecha_solicitud'),
            expiryDate: $text('fecha_vencimiento'),
            areaCode: $text('id_area_solicitante'),
            areaName: $text('nombrearea'),
            purpose: $text('objeto'),
            state: $text('estado'),
        );
    }

    public function isPending(): bool
    {
        return $this->state === self::PENDING;
    }

    /**
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
