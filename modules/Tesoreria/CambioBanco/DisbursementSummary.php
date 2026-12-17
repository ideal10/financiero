<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

/**
 * A row of the "Pagos general" tab: an active disbursement whose bank can
 * be changed.
 */
final readonly class DisbursementSummary
{
    public function __construct(
        public int $number,
        public int $paymentOrder,
        public string $date,
        public string $thirdParty,
        public string $thirdPartyName,
        public float $value,
        public string $concept,
        public string $status,
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  id_egreso, id_orden, fecha, tercero, nombre_tercero, valorpago, concepto, estado
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id_egreso'],
            (int) $row['id_orden'],
            (string) $row['fecha'],
            (string) $row['tercero'],
            (string) ($row['nombre_tercero'] ?? ''),
            (float) $row['valorpago'],
            trim((string) $row['concepto']),
            (string) $row['estado'],
        );
    }

    /**
     * @return array{number: int, payment_order: int, date: string, third_party: string, third_party_name: string, value: float, concept: string, status: string}
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'payment_order' => $this->paymentOrder,
            'date' => $this->date,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'value' => $this->value,
            'concept' => $this->concept,
            'status' => $this->status,
        ];
    }
}
