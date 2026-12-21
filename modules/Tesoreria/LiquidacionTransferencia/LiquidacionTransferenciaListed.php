<?php

declare(strict_types=1);

namespace Modules\Tesoreria\LiquidacionTransferencia;

/**
 * A transfer settlement as the Buscar screen lists it.
 *
 * `date` is d/m/Y, as the legacy listing formatted it.
 */
final readonly class LiquidacionTransferenciaListed
{
    public function __construct(
        public int $number,
        public string $concept,
        public string $thirdParty,
        public string $thirdPartyName,
        public string $date,
        public string $payment,
        public float $value,
        public string $status,
        public ?int $collection,
    ) {
    }

    /**
     * From a row of LiquidacionTransferenciaRepository::search() (the one
     * boundary that knows its keys): `fecha` already as d/m/Y, `medio_pago` 1
     * for CSF and `recaudo` the number of the active collection or null.
     *
     * @param  array<string, mixed>  $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id_recaudo'],
            (string) $row['concepto'],
            (string) $row['tercero'],
            (string) $row['nombre'],
            (string) $row['fecha'],
            (int) $row['medio_pago'] === 1 ? 'CSF' : 'SSF',
            (float) $row['valor'],
            (string) $row['estado'],
            $row['recaudo'] === null ? null : (int) $row['recaudo'],
        );
    }

    public function isAnnulled(): bool
    {
        return in_array($this->status, [LiquidacionTransferencia::ANNULLED, LiquidacionTransferencia::REVERSED], true);
    }

    /**
     * @return array{number: int, concept: string, third_party: string, third_party_name: string, date: string, payment: string, value: float, status: string, status_label: string, collection: int|null}
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'concept' => $this->concept,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'date' => $this->date,
            'payment' => $this->payment,
            'value' => $this->value,
            'status' => $this->status,
            'status_label' => LiquidacionTransferencia::statusLabel($this->status, $this->collection),
            'collection' => $this->collection,
        ];
    }
}
