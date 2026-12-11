<?php

declare(strict_types=1);

namespace App\Treasury\CashReceipt;

use App\Query;
use mysqli;

/**
 * The queries a cash receipt is saved with, run as the Recibo de Caja screen
 * ran them, with the two pieces of state the legacy screen carried between
 * them:
 *
 * - the id of the last insert (mysqli_insert_id()), which a SELECT or an
 *   UPDATE resets to 0: the property tax receipt reads it as its voucher id;
 * - the causation date (`$_POST['fechacausa']`): the latest date of a
 *   concept's parametrization before the receipt's, kept from the previous
 *   concept when a concept has none.
 */
final class CashReceiptLedger
{
    private int $lastInsertId = 0;

    private string $causationDate = '';

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @param  list<scalar|null>  $parameters
     * @return list<array<string, mixed>>
     */
    public function select(string $sql, array $parameters = []): array
    {
        $rows = Query::select($this->connection, $sql, $parameters);
        $this->lastInsertId = 0;

        return $rows;
    }

    /**
     * @param  list<scalar|null>  $parameters
     * @return int the id it was given
     */
    public function insert(string $sql, array $parameters): int
    {
        Query::execute($this->connection, $sql, $parameters);
        $this->lastInsertId = (int) $this->connection->insert_id;

        return $this->lastInsertId;
    }

    /**
     * @param  list<scalar|null>  $parameters
     */
    public function update(string $sql, array $parameters): void
    {
        Query::execute($this->connection, $sql, $parameters);
        $this->lastInsertId = 0;
    }

    public function lastInsertId(): int
    {
        return $this->lastInsertId;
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
     * A line of the receipt's voucher. Amounts go as the legacy screen
     * wrote them into the SQL: PHP numbers or strings, cast to text.
     */
    public function voucherLine(PostingContext $context, string $account, string $costCenter, string $detail, int|float|string|null $debit, int|float|string|null $credit, string $cheque = ''): void
    {
        $this->insert(
            "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, '1', ?)",
            [$context->voucher(), $account, $context->thirdParty, $costCenter, $detail, $cheque, self::text($debit), self::text($credit), $context->fiscalYear],
        );
    }

    /**
     * A line of the receipt's budget execution (`pptorecibocajappto`). The
     * columns a legacy insert left out took their implicit default, an
     * empty string, which is what they get here.
     */
    public function budgetLine(PostingContext $context, string $account, int|float|string|null $value, string $budgetType, string $income, string $source, string $section, string $productOrService = ''): void
    {
        $this->insert(
            "INSERT INTO pptorecibocajappto (cuenta, idrecibo, valor, vigencia, tipo, ingreso, fuente, productoservicio, seccion_presupuestal, medio_pago, vigencia_gasto)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'CSF', '1')",
            [$account, $context->number, self::text($value), $context->fiscalYear, $budgetType, $income, $source, $productOrService, $section],
        );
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
