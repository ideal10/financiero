<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

/**
 * A row of the "Recibos general" tab of the cash receipt bank change.
 */
final readonly class ReceiptSummary
{
    public function __construct(
        public int $number,
        public int $settlement,
        public string $type,
        public string $date,
        public string $thirdParty,
        public string $thirdPartyName,
        public float $value,
        public string $concept,
        public string $status,
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  id_recibos, id_recaudo, tipo, fecha, tercero, nombre_tercero, valor, descripcion, estado
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id_recibos'],
            (int) $row['id_recaudo'],
            (string) $row['tipo'],
            (string) $row['fecha'],
            (string) ($row['tercero'] ?? ''),
            (string) ($row['nombre_tercero'] ?? ''),
            (float) $row['valor'],
            trim((string) $row['descripcion']),
            (string) $row['estado'],
        );
    }

    /**
     * @return array{number: int, settlement: int, type: string, date: string, third_party: string, third_party_name: string, value: float, concept: string, status: string, status_label: string}
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'settlement' => $this->settlement,
            'type' => ReceiptType::labelOf($this->type),
            'date' => $this->date,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'value' => $this->value,
            'concept' => $this->concept,
            'status' => $this->status,
            'status_label' => ReceiptBankDetails::statusLabel($this->status),
        ];
    }
}
