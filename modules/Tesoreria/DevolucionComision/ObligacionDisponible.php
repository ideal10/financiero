<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DevolucionComision;

/**
 * A payment order (obligación, `tesoordenpago` movement 201) a commission
 * refund may be made against: its purpose, beneficiary and the value
 * the legacy screen offered (to pay minus withholdings). `settled` es lo que ya se
 * legalizó como gastado y `refunded` lo que ya se devolvió: ninguno de los dos se
 * puede devolver otra vez. `refunds` son los números de esas devoluciones ('3, 8').
 */
final readonly class ObligacionDisponible
{
    public function __construct(
        public string $number,
        public string $purpose,
        public string $thirdParty,
        public string $thirdPartyName,
        public float $value,
        public float $settled = 0.0,
        public float $refunded = 0.0,
        public string $refunds = '',
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  id_orden, conceptorden, tercero, nombre, valor, legalizado, devuelto, devoluciones
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (string) $row['id_orden'],
            (string) $row['conceptorden'],
            (string) $row['tercero'],
            (string) ($row['nombre'] ?? ''),
            (float) $row['valor'],
            round((float) ($row['legalizado'] ?? 0), 2),
            round((float) ($row['devuelto'] ?? 0), 2),
            (string) ($row['devoluciones'] ?? ''),
        );
    }

    /**
     * Lo más que se puede devolver.
     */
    public function balance(): float
    {
        return round($this->value - $this->settled - $this->refunded, 2);
    }

    /**
     * @return array{number: string, purpose: string, third_party: string, third_party_name: string, value: float, settled: float, refunded: float, refunds: string, balance: float}
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'purpose' => $this->purpose,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'value' => $this->value,
            'settled' => $this->settled,
            'refunded' => $this->refunded,
            'refunds' => $this->refunds,
            'balance' => $this->balance(),
        ];
    }
}
