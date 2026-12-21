<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferencia;

/**
 * A transfer collection as the Buscar screen lists it.
 *
 * `date` is d/m/Y, as the legacy listing formatted it.
 */
final readonly class RecaudoTransferenciaListed
{
    public function __construct(
        public int $number,
        public int $settlement,
        public string $concept,
        public string $date,
        public string $thirdParty,
        public string $thirdPartyName,
        public float $value,
        public string $status,
        public bool $withoutFinancing,
    ) {
    }

    /**
     * From a row of RecaudoTransferenciaRepository::search() (the one boundary
     * that knows its keys, which are those of the legacy selectDatos()):
     * `fecha` already as d/m/Y and `medio_pago` 2 for the settlements without
     * financing (SSF).
     *
     * @param  array<string, mixed>  $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id_recibos'],
            (int) $row['id_recaudo'],
            (string) $row['concepto'],
            (string) $row['fecha'],
            (string) $row['tercero'],
            (string) $row['nombre'],
            (float) $row['valor'],
            (string) $row['estado'],
            (string) ($row['medio_pago'] ?? '') === '2',
        );
    }

    public function isActive(): bool
    {
        return $this->status === 'S';
    }

    /**
     * @return array{number: int, settlement: int, concept: string, date: string, third_party: string, third_party_name: string, value: float, status: string, status_label: string, without_financing: bool}
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'settlement' => $this->settlement,
            'concept' => $this->concept,
            'date' => $this->date,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'value' => $this->value,
            'status' => $this->status,
            'status_label' => RecaudoTransferencia::STATUSES[$this->status] ?? $this->status,
            'without_financing' => $this->withoutFinancing,
        ];
    }
}
