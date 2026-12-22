<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

use App\Query;
use mysqli;

/**
 * What the procurement plan's lines are checked against: the years still
 * open, the procurement methods, the funding sources, the UNSPSC products
 * and the lines a year already has.
 */
final readonly class PaaCatalog
{
    private const int CODES_PER_QUERY = 500;

    public function __construct(private mysqli $connection)
    {
    }

    /**
     * The years not locked, newest first.
     *
     * @return list<string>
     */
    public function fiscalYears(): array
    {
        return array_map(
            static fn (array $row): string => trim((string) $row['anio']),
            Query::select($this->connection, "SELECT anio FROM admbloqueoanio WHERE bloqueado = 'N' ORDER BY anio DESC"),
        );
    }

    /**
     * The procurement methods; `label` is the name to print.
     *
     * @return list<array{code: string, name: string, label: string}>
     */
    public function methods(): array
    {
        return array_map(static fn (array $row): array => [
            'code' => trim((string) $row['codigo']),
            'name' => (string) $row['nombre'],
            'label' => ModalidadSeleccion::label((string) $row['nombre']),
        ], Query::select($this->connection, 'SELECT codigo, nombre FROM plan_modalidad_seleccion ORDER BY CONVERT(codigo, SIGNED)'));
    }

    /**
     * The funding sources; `label` is the name to print.
     *
     * @return list<array{code: string, name: string, label: string}>
     */
    public function sources(): array
    {
        return array_map(static fn (array $row): array => [
            'code' => trim((string) $row['codigo']),
            'name' => trim((string) $row['nombre']),
            'label' => trim((string) $row['nombre']),
        ], Query::select($this->connection, 'SELECT codigo, nombre FROM plan_fuentes_paa ORDER BY CONVERT(codigo, SIGNED)'));
    }

    /**
     * Those of the codes that are an active class or product (levels 4 and
     * 5), as the plan's form accepts them.
     *
     * @param  list<string>  $codes
     * @return array<string, true>
     */
    public function existingProducts(array $codes): array
    {
        $found = [];
        foreach (array_chunk(array_values(array_unique($codes)), self::CODES_PER_QUERY) as $chunk) {
            $rows = Query::select(
                $this->connection,
                "SELECT codigo FROM productospaa WHERE estado = 'S' AND tipo IN ('4', '5') AND codigo IN (".implode(', ', array_fill(0, count($chunk), '?')).')',
                $chunk,
            );
            foreach ($rows as $row) {
                $found[(string) $row['codigo']] = true;
            }
        }

        return $found;
    }

    /**
     * The active classes and products (levels 4 and 5) whose code starts
     * with the text or whose name has it, in code order: a class comes right
     * before its products.
     *
     * @return list<array{code: string, name: string}>
     */
    public function searchProducts(string $text, int $limit): array
    {
        $like = addcslashes(trim($text), '%_\\');

        return array_map(static fn (array $row): array => ['code' => (string) $row['codigo'], 'name' => (string) $row['nombre']], Query::select(
            $this->connection,
            "SELECT codigo, nombre FROM productospaa WHERE estado = 'S' AND tipo IN ('4', '5') AND (codigo LIKE ? OR nombre LIKE ?) ORDER BY codigo LIMIT ".$limit,
            [$like.'%', '%'.$like.'%'],
        ));
    }

    /**
     * The codes with their names, in the given order; the name is '' when
     * the catalog lacks the code.
     *
     * @param  list<string>  $codes
     * @return list<array{code: string, name: string}>
     */
    public function products(array $codes): array
    {
        $names = [];
        foreach (array_chunk($codes, self::CODES_PER_QUERY) as $chunk) {
            $rows = Query::select($this->connection, 'SELECT codigo, nombre FROM productospaa WHERE codigo IN ('.implode(', ', array_fill(0, count($chunk), '?')).')', $chunk);
            $names += array_column($rows, 'nombre', 'codigo');
        }

        return array_map(static fn (string $code): array => ['code' => $code, 'name' => (string) ($names[$code] ?? '')], $codes);
    }

    /**
     * The active lines of a year's plan.
     *
     * @param  int  $exceptId  an entry to leave out: the one being edited
     * @return list<array{number: string, description: string, total: float}>
     */
    public function lines(string $fiscalYear, int $exceptId = 0): array
    {
        return array_map(static fn (array $row): array => [
            'number' => (string) $row['codplan'],
            'description' => (string) $row['descripcion'],
            'total' => (float) $row['valortotalest'],
        ], Query::select($this->connection, "SELECT codplan, descripcion, valortotalest FROM contraplancompras WHERE vigencia = ? AND estado = 'S' AND id <> ? ORDER BY id", [$fiscalYear, $exceptId]));
    }

    /**
     * The validator for those lines in that year.
     *
     * @param  list<LineaPaa>  $lines
     * @param  int  $exceptId  the entry being edited, which does not repeat itself
     */
    public function validator(array $lines, string $fiscalYear, int $exceptId = 0): CarguePaaValidator
    {
        return new CarguePaaValidator(
            array_column($this->methods(), 'code'),
            array_column($this->sources(), 'code'),
            $this->existingProducts(array_merge([], ...array_map(static fn (LineaPaa $line): array => $line->codes, $lines))),
            $this->lines($fiscalYear, $exceptId),
        );
    }
}
