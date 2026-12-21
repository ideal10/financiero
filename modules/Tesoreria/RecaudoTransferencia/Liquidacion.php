<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferencia;

/**
 * A transfer settlement (`tesorecaudotransferencialiquidar`, movement 101):
 * what a transfer collection collects. `withFunds` is the legacy `medio_pago`
 * of 1 (CSF, collected in a bank account); any other value (2 and the 0 of the
 * oldest rows) is SSF, collected in a payment medium.
 *
 * The total is the decimal text of the database, never a float.
 */
final readonly class Liquidacion
{
    public const string PENDING = 'S';

    public const string PAID = 'P';

    /**
     * @param  list<LiquidacionLine>  $lines
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $thirdParty,
        public string $thirdPartyName,
        public string $concept,
        public string $total,
        public int $paymentMedium,
        public string $status,
        public array $lines,
    ) {
    }

    /**
     * From a settlement row (the one boundary that knows its columns):
     * `id_recaudo`, `fecha`, `tercero`, `concepto`, `total` as text,
     * `medio_pago` and `estado`.
     *
     * @param  array<string, mixed>|object  $row
     * @param  list<LiquidacionLine>  $lines
     */
    public static function fromRow(array|object $row, string $thirdPartyName, array $lines): self
    {
        $row = (array) $row;

        return new self(
            (int) $row['id_recaudo'],
            (string) $row['fecha'],
            (string) $row['tercero'],
            $thirdPartyName,
            (string) $row['concepto'],
            (string) $row['total'],
            (int) $row['medio_pago'],
            (string) $row['estado'],
            $lines,
        );
    }

    /**
     * Whether it is collected in a bank account (CSF) and not in a payment medium (SSF).
     */
    public function withFunds(): bool
    {
        return $this->paymentMedium === 1;
    }

    /**
     * Whether the collection is read back from a payment medium: the legacy
     * screens looked a bank up for any value but 2.
     */
    public function isCollectedInMedium(): bool
    {
        return $this->paymentMedium === 2;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'date' => $this->date,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'concept' => $this->concept,
            'total' => (float) $this->total,
            'with_funds' => $this->withFunds(),
            'status' => $this->status,
            'lines' => array_map(fn (LiquidacionLine $line): array => $line->toArray(), $this->lines),
        ];
    }
}
