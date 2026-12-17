<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

/**
 * A row of the "Recibos general" tab of the internal income bank change.
 */
final readonly class InternalIncomeReceiptSummary
{
    public function __construct(
        public int $number,
        public int $settlement,
        public string $date,
        public string $collectedBy,
        public string $thirdParty,
        public string $thirdPartyName,
        public float $value,
        public string $concept,
        public string $status,
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  id_recibos, id_recaudo, fecha, recaudado, tercero, nombre_tercero, valor, concepto, estado
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id_recibos'],
            (int) $row['id_recaudo'],
            (string) $row['fecha'],
            (string) $row['recaudado'],
            (string) ($row['tercero'] ?? ''),
            (string) ($row['nombre_tercero'] ?? ''),
            (float) $row['valor'],
            trim((string) ($row['concepto'] ?? '')),
            (string) $row['estado'],
        );
    }

    /**
     * @return array{number: int, settlement: int, date: string, collected_by: string, third_party: string, third_party_name: string, value: float, concept: string, status: string, status_label: string}
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'settlement' => $this->settlement,
            'date' => $this->date,
            'collected_by' => $this->collectedBy,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'value' => $this->value,
            'concept' => $this->concept,
            'status' => $this->status,
            'status_label' => ReceiptBankDetails::statusLabel($this->status),
        ];
    }
}
