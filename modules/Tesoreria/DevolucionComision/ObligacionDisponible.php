<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DevolucionComision;

/**
 * A payment order (obligación, `tesoordenpago` movement 201) a commission
 * refund may be made against: its purpose, beneficiary and the value
 * the legacy screen offered (to pay minus withholdings).
 */
final readonly class ObligacionDisponible
{
    public function __construct(
        public string $number,
        public string $purpose,
        public string $thirdParty,
        public string $thirdPartyName,
        public float $value,
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  id_orden, conceptorden, tercero, nombre, valor
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (string) $row['id_orden'],
            (string) $row['conceptorden'],
            (string) $row['tercero'],
            (string) ($row['nombre'] ?? ''),
            (float) $row['valor'],
        );
    }

    /**
     * @return array{number: string, purpose: string, third_party: string, third_party_name: string, value: float}
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'purpose' => $this->purpose,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'value' => $this->value,
        ];
    }
}
