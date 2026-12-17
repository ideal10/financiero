<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ConciliacionBancaria;

/**
 * A closed bank reconciliation (`conciliacion_cierres`): the account, the
 * dates reconciled, and who closed it and when.
 */
final readonly class CierreConciliacionRecord
{
    /**
     * @param  string  $dateFrom  Y-m-d
     * @param  string  $dateTo  Y-m-d
     * @param  string  $closedAt  Y-m-d H:i:s
     */
    public function __construct(
        public string $account,
        public string $dateFrom,
        public string $dateTo,
        public string $closedBy,
        public string $closedAt,
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  a `conciliacion_cierres` row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (string) $row['cuenta'],
            (string) $row['periodo1'],
            (string) $row['periodo2'],
            (string) $row['usuario'],
            (string) $row['fecha'],
        );
    }

    /**
     * @return array{date_from: string, date_to: string, closed_by: string, closed_at: string}
     */
    public function toArray(): array
    {
        return [
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
            'closed_by' => $this->closedBy,
            'closed_at' => $this->closedAt,
        ];
    }
}
