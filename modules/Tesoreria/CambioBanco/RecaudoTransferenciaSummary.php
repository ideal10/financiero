<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

/**
 * A row of the "Recaudos general" tab of the transfer collection bank change.
 */
final readonly class RecaudoTransferenciaSummary
{
    public function __construct(
        public int $number,
        public int $settlement,
        public string $paymentMedium,
        public string $date,
        public string $thirdParty,
        public string $thirdPartyName,
        public float $value,
        public string $concept,
        public string $status,
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  id_recaudo, idcomp, mediopago, fecha, tercero, nombre_tercero, valortotal, concepto, estado
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id_recaudo'],
            (int) $row['idcomp'],
            (string) $row['mediopago'],
            (string) $row['fecha'],
            (string) $row['tercero'],
            (string) ($row['nombre_tercero'] ?? ''),
            (float) $row['valortotal'],
            trim((string) $row['concepto']),
            (string) $row['estado'],
        );
    }

    /**
     * @return array{number: int, settlement: int, payment_medium: string, date: string, third_party: string, third_party_name: string, value: float, concept: string, status: string, status_label: string}
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'settlement' => $this->settlement,
            'payment_medium' => BancoRecaudoTransferenciaDetails::paymentMediumLabel($this->paymentMedium),
            'date' => $this->date,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'value' => $this->value,
            'concept' => $this->concept,
            'status' => $this->status,
            'status_label' => BancoReciboDetails::statusLabel($this->status),
        ];
    }
}
