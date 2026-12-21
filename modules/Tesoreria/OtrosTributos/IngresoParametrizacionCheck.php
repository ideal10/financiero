<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos;

use App\Query;
use Closure;
use Illuminate\Database\ConnectionInterface;
use mysqli;

/**
 * Reads the parametrization of income codes and diagnoses it
 * (IngresoParametrizacion), for Buscar, the parameter screen and the
 * processes that post with the codes.
 *
 * It reads what each process reads: the lines of the code's latest vigencia,
 * and, when a date is given, the accounts of the concept's latest
 * parametrization dated on or before it.
 */
final readonly class IngresoParametrizacionCheck
{
    private const int CHUNK = 500;

    /**
     * @param  Closure(string, list<mixed>): list<array<string, mixed>>  $select
     */
    public function __construct(private Closure $select)
    {
    }

    public static function forMysqli(mysqli $connection): self
    {
        return new self(static fn (string $sql, array $bindings): array => Query::select($connection, $sql, $bindings));
    }

    public static function forConnection(ConnectionInterface $db): self
    {
        return new self(static fn (string $sql, array $bindings): array => array_map(
            static fn (object $row): array => (array) $row,
            $db->select($sql, $bindings),
        ));
    }

    /**
     * @param  list<string>  $codes
     * @param  string|null  $date  Y-m-d the concept accounts must be in force on, or null for any active account
     * @return array<string, IngresoDiagnostico> by code, as given
     */
    public function diagnose(array $codes, AccountMark $mark = AccountMark::Any, bool $checksBudget = true, ?string $date = null, bool $checksSource = true): array
    {
        $codes = array_values(array_unique(array_map('strval', $codes)));
        $diagnoses = [];
        foreach (array_chunk($codes, self::CHUNK) as $chunk) {
            $diagnoses = array_replace($diagnoses, $this->diagnoseChunk($chunk, $mark, $checksBudget, $date, $checksSource));
        }

        return $diagnoses;
    }

    /**
     * The refusal of the first income that cannot be posted completely, or
     * null when all of them can.
     *
     * @param  list<string>  $codes
     */
    public function refusal(array $codes, AccountMark $mark, bool $checksBudget, ?string $date, bool $checksSource = true): ?string
    {
        foreach ($this->diagnose($codes, $mark, $checksBudget, $date, $checksSource) as $diagnosis) {
            if ($diagnosis->isBlocking()) {
                return $diagnosis->refusal();
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $codes
     * @return array<string, IngresoDiagnostico>
     */
    private function diagnoseChunk(array $codes, AccountMark $mark, bool $checksBudget, ?string $date, bool $checksSource): array
    {
        $in = self::placeholders($codes);
        $headers = [];
        foreach (($this->select)("SELECT codigo, nombre, estado, is_tercero, is_cuenta FROM tesoingresos WHERE codigo IN ({$in})", $codes) as $row) {
            $headers[IngresoRepository::key((string) $row['codigo'])] = $row;
        }

        $lines = [];
        foreach (($this->select)(
            "SELECT d.codigo, d.concepto, d.porcentaje, d.cuentapres, d.cuenta_clasificadora, d.fuente, d.seccion FROM tesoingresos_det d
              WHERE d.codigo IN ({$in}) AND d.vigencia = (SELECT MAX(m.vigencia) FROM tesoingresos_det m WHERE m.codigo = d.codigo) ORDER BY d.id_det",
            $codes,
        ) as $row) {
            $lines[IngresoRepository::key((string) $row['codigo'])][] = IngresoLinea::fromRow($row);
        }

        $allLines = array_merge([], ...array_values($lines));
        $concepts = array_values(array_unique(array_map(static fn (IngresoLinea $line): string => $line->concept, $allLines)));
        $accounts = array_values(array_unique(array_map(static fn (IngresoLinea $line): string => $line->budgetAccount, $allLines)));

        $enabled = $checksBudget ? $this->keys($accounts, 'SELECT codigo FROM cuentasingresosccpetseleccionadas WHERE codigo IN (%s)', 'codigo') : [];
        $classified = $checksBudget ? $this->keys($accounts, "SELECT cuenta FROM ccpetprogramarclasificadores WHERE clasificadores IN ('1', '2', '3') AND cuenta IN (%s)", 'cuenta') : [];
        $sources = $checksBudget && $checksSource ? $this->keys($codes, "SELECT codigo FROM tesoingresos_fuentes WHERE estado = 'S' AND codigo IN (%s)", 'codigo') : [];
        $marks = $this->conceptMarks($concepts, $date);

        $diagnoses = [];
        foreach ($codes as $code) {
            $key = IngresoRepository::key($code);
            $header = $headers[$key] ?? null;
            if ($header === null) {
                $diagnoses[$code] = new IngresoDiagnostico($code, '', ["El ingreso {$code} no existe."]);

                continue;
            }
            if ((string) $header['estado'] === '') {
                $diagnoses[$code] = new IngresoDiagnostico($code, (string) $header['nombre'], ["El ingreso {$code} está inactivo."]);

                continue;
            }
            $diagnoses[$code] = IngresoParametrizacion::diagnose(new IngresoFacts(
                (string) $header['codigo'],
                (string) $header['nombre'],
                $header['is_tercero'] === null ? null : (int) $header['is_tercero'],
                $header['is_cuenta'] === null ? null : (int) $header['is_cuenta'],
                $lines[$key] ?? [],
                isset($sources[$key]),
                $marks,
                $enabled,
                $classified,
            ), $mark, $checksBudget, $checksSource);
        }

        return $diagnoses;
    }

    /**
     * @param  list<string>  $values
     * @param  string  $sql  with one %s for the placeholders
     * @return array<string, true> the column's values, as the collation compares them
     */
    private function keys(array $values, string $sql, string $column): array
    {
        $values = array_values(array_filter($values, static fn (string $value): bool => $value !== ''));
        $keys = [];
        foreach ($values === [] ? [] : ($this->select)(sprintf($sql, self::placeholders($values)), $values) as $row) {
            $keys[IngresoRepository::key((string) $row[$column])] = true;
        }

        return $keys;
    }

    /**
     * @param  list<string>  $concepts
     * @return array<string, array<string, true>> by concept, the marks (the `debito` values) of its active accounts
     */
    private function conceptMarks(array $concepts, ?string $date): array
    {
        $concepts = array_values(array_filter($concepts, static fn (string $concept): bool => $concept !== ''));
        if ($concepts === []) {
            return [];
        }
        $bindings = $concepts;
        $current = '';
        if ($date !== null) {
            $current = "AND d.fechainicial = (SELECT MAX(x.fechainicial) FROM conceptoscontables_det x WHERE x.estado = 'S' AND x.modulo = '4' AND x.tipo = 'C' AND x.cuenta <> '' AND x.codigo = d.codigo AND x.fechainicial <= ?)";
            $bindings[] = $date;
        }
        $marks = [];
        foreach (($this->select)(
            "SELECT DISTINCT d.codigo, d.debito FROM conceptoscontables_det d
              WHERE d.estado = 'S' AND d.modulo = '4' AND d.tipo = 'C' AND d.tipocuenta = 'N' AND d.cuenta <> '' AND d.codigo IN (".self::placeholders($concepts).") {$current}",
            $bindings,
        ) as $row) {
            $key = IngresoRepository::key((string) $row['codigo']);
            $marks[$key][(string) $row['debito']] = true;
            $marks[$key][AccountMark::Any->value] = true;
        }

        return $marks;
    }

    /**
     * @param  list<string>  $values
     */
    private static function placeholders(array $values): string
    {
        return implode(', ', array_fill(0, count($values), '?'));
    }
}
