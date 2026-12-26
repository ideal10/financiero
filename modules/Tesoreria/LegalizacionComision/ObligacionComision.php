<?php

declare(strict_types=1);

namespace Modules\Tesoreria\LegalizacionComision;

/**
 * La obligación (`tesoordenpago`, movimiento 201) de una comisión: lo que se le
 * entregó al beneficiario, menos lo que ya devolvió.
 */
final readonly class ObligacionComision
{
    /**
     * @param  string  $date  Y-m-d
     * @param  float  $net  lo que se le pagó: el valor menos las retenciones
     * @param  float  $refunded  las devoluciones de comisión que no están anuladas
     */
    public function __construct(
        public string $number,
        public string $date,
        public string $purpose,
        public string $thirdParty,
        public string $thirdPartyName,
        public float $net,
        public float $refunded,
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  id_orden, fecha, conceptorden, tercero, nombre, neto y devuelto
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (string) $row['id_orden'],
            (string) $row['fecha'],
            (string) $row['conceptorden'],
            (string) $row['tercero'],
            (string) ($row['nombre'] ?? ''),
            round((float) $row['neto'], 2),
            round((float) $row['devuelto'], 2),
        );
    }

    /**
     * Lo más que se puede legalizar.
     */
    public function balance(): float
    {
        return round($this->net - $this->refunded, 2);
    }

    /**
     * @return array{number: string, date: string, purpose: string, third_party: string, third_party_name: string, net: float, refunded: float, balance: float}
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'date' => $this->date,
            'purpose' => $this->purpose,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'net' => $this->net,
            'refunded' => $this->refunded,
            'balance' => $this->balance(),
        ];
    }
}
