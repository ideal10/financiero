<?php

declare(strict_types=1);

namespace Modules\Tesoreria\LiquidacionTransferencia;

use Modules\Tesoreria\IngresosInternos\LiquidacionDetail;

/**
 * A transfer settlement (`tesorecaudotransferencialiquidar`, movement 101) as
 * Ver and the PDF show it: its header, its income lines and the active
 * collection that collects it, if any.
 *
 * - `status`: S active, P paid (collected), N annulled, R reversed.
 * - `collection`: the number of the first active collection
 *   (`tesorecaudotransferencia`, movement 101, estado S) whose `idcomp` is the
 *   settlement, null when there is none.
 * - The settlement does not store whether it is accounted (causación
 *   contable): a settlement that is not carries "ESTE DOCUMENTO NO REQUIERE
 *   CAUSACION CONTABLE - " in front of its concept, which is how Ver reads it.
 * - `medio_pago` 1 is CSF (with financing); any other value is SSF.
 *
 * The total and the lines' values are the decimal text of the database, never
 * floats, so a settlement saved again keeps its digits.
 */
final readonly class LiquidacionTransferencia
{
    public const string ACTIVE = 'S';

    public const string PAID = 'P';

    public const string ANNULLED = 'N';

    public const string REVERSED = 'R';

    /** What Crear puts in front of the concept of a settlement without accounting. */
    public const string NO_ACCOUNTING_PREFIX = 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - ';

    /**
     * @param  list<LiquidacionTransferenciaLine>  $lines
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $fiscalYear,
        public string $concept,
        public string $thirdParty,
        public string $thirdPartyName,
        public string $total,
        public int $paymentMedium,
        public string $status,
        public ?int $collection,
        public array $lines,
    ) {
    }

    /**
     * From a settlement row (the one boundary that knows its columns):
     * `id_recaudo`, `fecha`, `vigencia`, `concepto`, `tercero`, `total` as text,
     * `medio_pago`, `estado` and `recaudo` (the collection's number or null).
     *
     * @param  array<string, mixed>|object  $row
     * @param  list<LiquidacionTransferenciaLine>  $lines
     */
    public static function fromRow(array|object $row, string $thirdPartyName, array $lines): self
    {
        $row = (array) $row;

        return new self(
            (int) $row['id_recaudo'],
            (string) $row['fecha'],
            (string) $row['vigencia'],
            (string) $row['concepto'],
            (string) $row['tercero'],
            $thirdPartyName,
            (string) $row['total'],
            (int) $row['medio_pago'],
            (string) $row['estado'],
            $row['recaudo'] === null ? null : (int) $row['recaudo'],
            $lines,
        );
    }

    /**
     * What the badge of a settlement reads: reversed and annulled first, then
     * paid (it is collected, or its state says so) and active.
     */
    public static function statusLabel(string $status, ?int $collection): string
    {
        return match (true) {
            $status === self::REVERSED => 'Reversado',
            $status === self::ANNULLED => 'Anulado',
            $collection !== null, $status === self::PAID => 'Pagado',
            $status === self::ACTIVE => 'Activo',
            default => $status,
        };
    }

    /**
     * Whether it is booked in accounting: its concept has no "does not require
     * accounting" prefix.
     */
    public function isAccounted(): bool
    {
        return ! str_starts_with($this->concept, self::NO_ACCOUNTING_PREFIX);
    }

    /**
     * The concept without the "does not require accounting" prefix.
     */
    public function baseConcept(): string
    {
        return $this->isAccounted() ? $this->concept : substr($this->concept, strlen(self::NO_ACCOUNTING_PREFIX));
    }

    /**
     * Whether it is collected in a bank account (CSF) and not in a payment medium (SSF).
     */
    public function withFunds(): bool
    {
        return $this->paymentMedium === 1;
    }

    public function paymentLabel(): string
    {
        return $this->withFunds() ? 'CSF' : 'SSF';
    }

    /**
     * Whether an active collection collects it.
     */
    public function isCollected(): bool
    {
        return $this->collection !== null;
    }

    /**
     * Whether it may be changed or annulled: active and not collected.
     */
    public function canChange(): bool
    {
        return $this->status === self::ACTIVE && ! $this->isCollected();
    }

    /**
     * The settlement as its PDF prints it (see LiquidacionPdf).
     */
    public function toPdfDetail(): LiquidacionDetail
    {
        $parts = explode('-', $this->date);

        return new LiquidacionDetail(
            (string) $this->number,
            count($parts) === 3 ? $parts[2].'/'.$parts[1].'/'.$parts[0] : $this->date,
            $this->fiscalYear,
            $this->status,
            $this->concept,
            $this->thirdParty,
            $this->thirdPartyName,
            $this->paymentLabel(),
            (float) $this->total,
            array_map(static fn (LiquidacionTransferenciaLine $line): array => [
                'code' => $line->income,
                'name' => $line->incomeName,
                'value' => (float) $line->value,
            ], $this->lines),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'date' => $this->date,
            'concept' => $this->concept,
            'base_concept' => $this->baseConcept(),
            'accounted' => $this->isAccounted(),
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'payment' => $this->paymentLabel(),
            'total' => (float) $this->total,
            'status' => $this->status,
            'status_label' => self::statusLabel($this->status, $this->collection),
            'collection' => $this->collection,
            'can_change' => $this->canChange(),
            'lines' => array_map(static fn (LiquidacionTransferenciaLine $line): array => $line->toArray(), $this->lines),
        ];
    }
}
