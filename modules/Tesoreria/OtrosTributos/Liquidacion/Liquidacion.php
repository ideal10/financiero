<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos\Liquidacion;

/**
 * Una liquidación de otros tributos guardada (`tesorecaudos`), con sus
 * ingresos, su comprobante contable y el recibo de caja activo que la cobra.
 * `status`: S activa, P pagada, N anulada, R reversada.
 */
final readonly class Liquidacion
{
    public const string ACTIVE = 'S';

    public const string PAID = 'P';

    public const string ANNULLED = 'N';

    public const string REVERSED = 'R';

    /**
     * @param  int|null  $receipt  el recibo de caja activo que la cobra
     * @param  string  $invoice  el número de la factura electrónica; vacío si no se ha registrado
     * @param  list<LiquidacionLine>  $lines
     * @param  list<array{account: string, name: string, detail: string, debit: float, credit: float}>  $accountingEntries
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $fiscalYear,
        public string $concept,
        public string $thirdParty,
        public string $thirdPartyName,
        public string $total,
        public string $status,
        public ?int $receipt,
        public string $invoice,
        public string $reversalDate,
        public string $reversalConcept,
        public array $lines,
        public array $accountingEntries = [],
    ) {
    }

    /**
     * @param  array<string, mixed>|object  $row  id_recaudo, fecha, vigencia, concepto, tercero, nombre, total, estado, recibo, factura, fecha_reversion y concepto_reversion
     * @param  list<LiquidacionLine>  $lines
     * @param  list<array{account: string, name: string, detail: string, debit: float, credit: float}>  $accountingEntries
     */
    public static function fromRow(array|object $row, array $lines, array $accountingEntries): self
    {
        $row = (array) $row;

        return new self(
            (int) $row['id_recaudo'],
            (string) $row['fecha'],
            (string) $row['vigencia'],
            (string) $row['concepto'],
            (string) $row['tercero'],
            (string) $row['nombre'],
            (string) $row['total'],
            (string) $row['estado'],
            $row['recibo'] === null ? null : (int) $row['recibo'],
            (string) $row['factura'],
            (string) $row['fecha_reversion'],
            (string) $row['concepto_reversion'],
            $lines,
            $accountingEntries,
        );
    }

    /**
     * Anulada y reversada van primero; pagada es la que está en P o tiene un
     * recibo de caja activo.
     */
    public static function statusLabel(string $status, ?int $receipt): string
    {
        return match (true) {
            $status === self::REVERSED => 'Reversada',
            $status === self::ANNULLED => 'Anulada',
            $receipt !== null, $status === self::PAID => 'Pagada',
            $status === self::ACTIVE => 'Pendiente de recaudo',
            default => $status,
        };
    }

    /**
     * Si se puede cambiar o anular: activa y sin recibo de caja.
     */
    public function canChange(): bool
    {
        return $this->status === self::ACTIVE && $this->receipt === null;
    }

    /**
     * `collection` es el recibo de caja: así lo llaman las vistas comunes de
     * Tesorería.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'date' => $this->date,
            'fiscal_year' => $this->fiscalYear,
            'concept' => $this->concept,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'total' => (float) $this->total,
            'status' => $this->status,
            'status_label' => self::statusLabel($this->status, $this->receipt),
            'collection' => $this->receipt,
            'invoice' => $this->invoice,
            'reversal_date' => $this->status === self::REVERSED ? $this->reversalDate : '',
            'reversal_concept' => $this->status === self::REVERSED ? $this->reversalConcept : '',
            'lines' => array_map(static fn (LiquidacionLine $line): array => $line->toArray(), $this->lines),
            'accounting_entries' => $this->accountingEntries,
            'debit_total' => round(array_sum(array_column($this->accountingEntries, 'debit')), 2),
            'credit_total' => round(array_sum(array_column($this->accountingEntries, 'credit')), 2),
        ];
    }
}
