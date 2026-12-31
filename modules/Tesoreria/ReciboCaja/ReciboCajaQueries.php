<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use Modules\Contabilidad\Comprobante\ComprobanteLine;
use App\Query;
use mysqli;

/**
 * The queries a cash receipt is saved with, run as the Recibo de Caja screen
 * ran them, with the piece of state the legacy screen carried between them:
 * the causation date (`$_POST['fechacausa']`), the latest date of a
 * concept's parametrization before the receipt's, kept from the previous
 * concept when a concept has none.
 *
 * The voucher lines are not inserted here: they are collected, and the
 * recorder writes the whole voucher through VoucherStore once the posting
 * is done.
 */
final class ReciboCajaQueries
{
    private string $causationDate = '';

    /** @var list<ComprobanteLine> */
    private array $voucherLines = [];

    /** @var list<array{account: string, source: string, section: string, medium: string, expenseValidity: string, value: string, product: string, type: string, income: string}> */
    private array $budgetLines = [];

    /**
     * @param  bool  $isDraft  para la vista previa de Crear: reúne las líneas del comprobante y del presupuesto, y no escribe nada
     */
    public function __construct(private readonly mysqli $connection, private readonly bool $isDraft = false)
    {
    }

    /**
     * @param  list<scalar|null>  $parameters
     * @return list<array<string, mixed>>
     */
    public function select(string $sql, array $parameters = []): array
    {
        return Query::select($this->connection, $sql, $parameters);
    }

    /**
     * @param  list<scalar|null>  $parameters
     * @return int the id it was given
     */
    public function insert(string $sql, array $parameters): int
    {
        if ($this->isDraft) {
            return 0;
        }
        Query::execute($this->connection, $sql, $parameters);

        return (int) $this->connection->insert_id;
    }

    /**
     * @param  list<scalar|null>  $parameters
     */
    public function update(string $sql, array $parameters): void
    {
        if ($this->isDraft) {
            return;
        }
        Query::execute($this->connection, $sql, $parameters);
    }

    /**
     * Moves the causation date to the latest parametrization of the concept
     * dated strictly before $date (ORDER BY fechainicial ASC, the last row
     * read) and returns it; it stays as it was when there is none.
     */
    public function causationDate(string $concept, string $type, string $date): string
    {
        $rows = $this->select(
            "SELECT fechainicial FROM conceptoscontables_det
              WHERE codigo = ? AND modulo = '4' AND tipo = ? AND fechainicial < ? AND cuenta != ''
              ORDER BY fechainicial ASC",
            [$concept, $type, $date],
        );
        if ($rows !== []) {
            $this->causationDate = (string) $rows[array_key_last($rows)]['fechainicial'];
        }

        return $this->causationDate;
    }

    /**
     * The active accounts of a concept at the causation date.
     *
     * @return list<array{cuenta: string, cc: string, tipocuenta: string, debito: string, credito: string}>
     */
    public function conceptAccounts(string $concept, string $type, bool $accountDescending = false): array
    {
        $order = $accountDescending ? ' ORDER BY cuenta DESC' : '';

        return self::accounts($this->select(
            "SELECT cuenta, cc, tipocuenta, debito, credito FROM conceptoscontables_det
              WHERE estado = 'S' AND modulo = '4' AND codigo = ? AND tipo = ? AND fechainicial = ?{$order}",
            [$concept, $type, $this->causationDate],
        ));
    }

    /**
     * Adds a line to the receipt's voucher. Amounts go as the legacy screen
     * wrote them into the SQL: PHP numbers or strings, cast to text.
     */
    public function voucherLine(ContabilizacionContext $context, string $account, string $costCenter, string $detail, int|float|string|null $debit, int|float|string|null $credit, string $cheque = ''): void
    {
        $this->voucherLines[] = new ComprobanteLine($account, $context->thirdParty, $costCenter, $detail, self::text($debit), self::text($credit), cheque: $cheque);
    }

    /**
     * @return list<ComprobanteLine> the voucher lines added so far
     */
    public function voucherLines(): array
    {
        return $this->voucherLines;
    }

    /**
     * @param  list<ComprobanteLine>  $lines
     */
    public function replaceVoucherLines(array $lines): void
    {
        $this->voucherLines = $lines;
    }

    /**
     * A line of the receipt's budget execution. It is collected like the
     * voucher lines, and saveBudget() writes it, so a payment for less than
     * the settlement can reduce it first (scaleBudget()).
     */
    public function budgetLine(ContabilizacionContext $context, string $account, int|float|string|null $value, string $budgetType, string $income, string $source, string $section, string $productOrService = ''): void
    {
        $this->budgetLines[] = ['account' => $account, 'source' => $source, 'section' => $section, 'medium' => 'CSF', 'expenseValidity' => '1', 'value' => self::text($value), 'product' => $productOrService, 'type' => $budgetType, 'income' => $income];
    }

    /**
     * Writes the budget lines (`pptorecibocajappto`), in the order they were
     * added. The columns a legacy insert left out took their implicit
     * default, an empty string, which is what they get here.
     */
    public function saveBudget(ContabilizacionContext $context): void
    {
        foreach ($this->budgetLines as $line) {
            $this->insert(
                'INSERT INTO pptorecibocajappto (cuenta, idrecibo, valor, vigencia, tipo, ingreso, fuente, productoservicio, seccion_presupuestal, medio_pago, vigencia_gasto)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$line['account'], $context->number, $line['value'], $context->fiscalYear, $line['type'], $line['income'], $line['source'], $line['product'], $line['section'], $line['medium'], $line['expenseValidity']],
            );
        }
    }

    /**
     * Reduce el presupuesto a lo que entró: cada rubro en la misma proporción, al
     * centavo, y el más grande se lleva el redondeo.
     */
    public function scaleBudget(float $received, float $total): void
    {
        if ($this->budgetLines === [] || $total <= 0) {
            return;
        }
        $before = array_map(static fn (array $line): float => (float) $line['value'], $this->budgetLines);
        $after = array_map(static fn (float $value): float => round($value * $received / $total, 2), $before);
        $largest = (int) array_search(max($before), $before, true);
        $after[$largest] += round(array_sum($before) * $received / $total, 2) - array_sum($after);
        foreach ($after as $index => $value) {
            $this->budgetLines[$index]['value'] = self::text(round($value, 2));
        }
    }

    /**
     * Las filas del presupuesto que se han agregado, como las lee
     * Modules\Tesoreria\IngresosInternos\RubroLiquidacion::budget().
     *
     * @return list<array{account: string, source: string, section: string, medium: string, expenseValidity: string, value: string, product: string, type: string, income: string}>
     */
    public function budgetLines(): array
    {
        return $this->budgetLines;
    }

    /**
     * round() as the legacy screen called it without strict types: a numeric
     * string or null is taken as a number, anything else fails as it did.
     */
    public static function round(int|float|string|null $value, int $precision = 0): float
    {
        return round(self::number($value), $precision);
    }

    /**
     * abs() as the legacy screen called it without strict types.
     */
    public static function abs(int|float|string|null $value): int|float
    {
        return abs(self::number($value));
    }

    /**
     * @throws \TypeError for a non-numeric string, as PHP 8 did
     */
    public static function number(int|float|string|null $value): int|float
    {
        if ($value === null) {
            return 0;
        }
        if (is_string($value)) {
            if (! is_numeric($value)) {
                throw new \TypeError("Unsupported numeric value: {$value}");
            }

            return $value + 0;
        }

        return $value;
    }

    /**
     * A value as interpolating it into the SQL wrote it.
     */
    public static function text(int|float|string|null $value): string
    {
        return (string) $value;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array{cuenta: string, cc: string, tipocuenta: string, debito: string, credito: string}>
     */
    private static function accounts(array $rows): array
    {
        return array_map(fn (array $row): array => [
            'cuenta' => (string) $row['cuenta'],
            'cc' => (string) $row['cc'],
            'tipocuenta' => (string) $row['tipocuenta'],
            'debito' => (string) $row['debito'],
            'credito' => (string) $row['credito'],
        ], $rows);
    }
}
