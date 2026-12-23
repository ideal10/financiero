<?php

declare(strict_types=1);

namespace Modules\Tesoreria\IngresosInternos;

/**
 * Una liquidación de ingresos internos guardada (`tesosinrecaudos`,
 * movimiento 101), con sus ingresos, su comprobante contable y el recaudo
 * activo que la cobra.
 *
 * - `status`: S activa, P pagada, N anulada, R reversada.
 * - La causación contable no tiene columna: una liquidación sin causación
 *   lleva NO_ACCOUNTING_PREFIX al comienzo del concepto.
 * - `medio_pago` 1 es CSF y cualquier otro valor, también vacío, es SSF, como
 *   lo leía la página vieja.
 */
final readonly class Liquidacion
{
    public const string ACTIVE = 'S';

    public const string PAID = 'P';

    public const string ANNULLED = 'N';

    public const string REVERSED = 'R';

    public const string NO_ACCOUNTING_PREFIX = 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - ';

    /**
     * @param  int|null  $collection  el recaudo de ingresos internos activo que la cobra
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
        public bool $withFunds,
        public string $status,
        public ?int $collection,
        public array $lines,
        public array $accountingEntries = [],
        public string $paymentMedium = '',
    ) {
    }

    /**
     * @param  array<string, mixed>|object  $row  id_recaudo, fecha, vigencia, concepto, tercero, nombre, total, medio_pago, estado y recaudo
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
            self::isWithFunds((string) $row['medio_pago']),
            (string) $row['estado'],
            $row['recaudo'] === null ? null : (int) $row['recaudo'],
            $lines,
            $accountingEntries,
            (string) $row['medio_pago'],
        );
    }

    public static function isWithFunds(string $paymentMedium): bool
    {
        return $paymentMedium === '1';
    }

    /**
     * Anulada y reversada van primero; pagada es la que está en P o tiene un
     * recaudo activo.
     */
    public static function statusLabel(string $status, ?int $collection): string
    {
        return match (true) {
            $status === self::REVERSED => 'Reversada',
            $status === self::ANNULLED => 'Anulada',
            $collection !== null, $status === self::PAID => 'Pagada',
            $status === self::ACTIVE => 'Pendiente de recaudo',
            default => $status,
        };
    }

    public function isAccounted(): bool
    {
        return ! str_starts_with($this->concept, self::NO_ACCOUNTING_PREFIX);
    }

    /**
     * El concepto sin el aviso de "no requiere causación". La página vieja
     * lo repetía cada vez que se guardaba, así que se quitan todos.
     */
    public static function withoutPrefix(string $concept): string
    {
        while (str_starts_with($concept, self::NO_ACCOUNTING_PREFIX)) {
            $concept = substr($concept, strlen(self::NO_ACCOUNTING_PREFIX));
        }

        return $concept;
    }

    /**
     * Si se puede cambiar o anular: activa y sin recaudo.
     */
    public function canChange(): bool
    {
        return $this->status === self::ACTIVE && $this->collection === null;
    }

    /**
     * Si se recauda en un medio de pago (SSF) y no en un banco. Las viejas, sin
     * medio de pago, se recaudaron en un banco y como CSF en el presupuesto.
     */
    public function isCollectedInMedium(): bool
    {
        return $this->paymentMedium === '2';
    }

    /**
     * La liquidación como la muestra su recaudo: con el medio de pago con que
     * se recauda.
     *
     * @return array<string, mixed>
     */
    public function toCollect(): array
    {
        return ['payment' => $this->isCollectedInMedium() ? 'SSF' : 'CSF', 'in_medium' => $this->isCollectedInMedium()] + $this->toArray();
    }

    public function paymentLabel(): string
    {
        return $this->withFunds ? 'CSF' : 'SSF';
    }

    /**
     * Como la imprime LiquidacionPdf.
     */
    public function toPdfDetail(): LiquidacionDetail
    {
        return new LiquidacionDetail(
            (string) $this->number,
            implode('/', array_reverse(explode('-', $this->date))),
            $this->fiscalYear,
            $this->status,
            $this->concept,
            $this->thirdParty,
            $this->thirdPartyName,
            $this->paymentLabel(),
            (float) $this->total,
            array_map(static fn (LiquidacionLine $line): array => [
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
            'fiscal_year' => $this->fiscalYear,
            'concept' => self::withoutPrefix($this->concept),
            'accounted' => $this->isAccounted(),
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'payment' => $this->paymentLabel(),
            'total' => (float) $this->total,
            'status' => $this->status,
            'status_label' => self::statusLabel($this->status, $this->collection),
            'collection' => $this->collection,
            'lines' => array_map(static fn (LiquidacionLine $line): array => $line->toArray(), $this->lines),
            'accounting_entries' => $this->accountingEntries,
            'debit_total' => round(array_sum(array_column($this->accountingEntries, 'debit')), 2),
            'credit_total' => round(array_sum(array_column($this->accountingEntries, 'credit')), 2),
        ];
    }
}
