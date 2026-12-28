<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Reporte;

use Modules\Contabilidad\Exogena\InvalidExogena;
use Modules\Contabilidad\Exogena\TipoValor;

/**
 * Builds the report of a DIAN format: one row per third party and concept,
 * with what each calculated column adds up. It reproduces the legacy report
 * (cont-informeBuscar.php and cont-generarExogenaExcel.php) row by row, given
 * the same accounts (see ExogenaReader::accounts()); its
 * quirks are kept on purpose and listed, each with its test, in
 * docs/es/contabilidad/informacion-exogena.md.
 *
 * Main accounts are those of a column with a limit above zero. The other
 * accounts only count in the vouchers where a main one moved.
 *
 * @phpstan-type Movement array{account: string, thirdParty: string, debit: float, credit: float, voucher: string, isMain: bool, parent: string}
 * @phpstan-type Entry array{column: int, value: float, opening: float, voucher: string, isMain: bool, parent: string}
 * @phpstan-type Row array{concept: string, document: string, account: string, voucher: string, isMain: bool, entries: list<Entry>}
 */
final class ExogenaCalculator
{
    /** The DIAN's code for Colombia. */
    public const int COUNTRY = 169;

    /** How many fixed columns the report fills, by their position. */
    public const int FIXED_COLUMNS = 13;

    /** @var array<string, float> */
    private array $openings = [];

    public function __construct(private readonly ExogenaSource $source)
    {
    }

    /**
     * @throws InvalidExogena when the format is not configured
     */
    public function calculate(string $format, int $year): ExogenaReport
    {
        $columns = $this->source->columns($format);
        if ($columns === []) {
            throw new InvalidExogena("El formato {$format} no está configurado.");
        }

        $this->openings = [];
        $people = $this->source->thirdParties();
        $rows = $this->relocate($this->group($this->movements($this->source->accounts($format), $year, $people)));
        $calculated = array_values(array_filter($columns, static fn (ColumnaReporte $column): bool => $column->isCalculated));

        $shown = [];
        foreach ($rows as $row) {
            $amounts = $this->amounts($row['entries'], $calculated);
            // The hidden columns count too: a row with only them is shown.
            if (array_sum($amounts) != 0) {
                $shown[] = [$row, $amounts];
            }
        }
        usort($shown, static fn (array $a, array $b): int => strcmp($a[0]['document'], $b[0]['document']));

        return new ExogenaReport(
            $format,
            $year,
            array_values(array_map(
                static fn (ColumnaReporte $column, int $position): array => ['name' => $column->name, 'amount' => $position >= self::FIXED_COLUMNS],
                array_filter($columns, static fn (ColumnaReporte $column): bool => $column->isVisible),
                array_keys(array_filter($columns, static fn (ColumnaReporte $column): bool => $column->isVisible)),
            )),
            array_map(fn (array $item): array => $this->cells($columns, $item[0]['concept'], $people[$item[0]['document']], $item[1]), $shown),
        );
    }

    /**
     * The movements of the main accounts, each preceded by the first one of
     * the other accounts with its voucher number, once per account of the
     * format its code starts with.
     *
     * @param  list<CuentaReporte>  $accounts
     * @param  array<array-key, TerceroReporte>  $people
     * @return list<Row>
     */
    private function movements(array $accounts, int $year, array $people): array
    {
        $main = [];
        $secondary = [];
        foreach ($accounts as $account) {
            foreach ($this->source->movements($account->account, $year) as $movement) {
                if ($account->isMain) {
                    $main[] = $movement;
                } else {
                    $secondary[self::key($movement->voucher)] ??= $movement;
                }
            }
        }

        /** @var list<array{MovimientoReporte, bool, string}> $merged */
        $merged = [];
        foreach ($main as $movement) {
            $other = $secondary[self::key($movement->voucher)] ?? null;
            if ($other !== null) {
                $merged[] = [$other, false, $movement->account];
            }
            $merged[] = [$movement, true, ''];
        }

        $rows = [];
        foreach ($accounts as $account) {
            foreach ($merged as [$movement, $isMain, $parent]) {
                if (! str_starts_with($movement->account, $account->account) || ! isset($people[$movement->thirdParty])) {
                    continue;
                }
                $rows[] = [
                    'concept' => $account->concept,
                    'document' => $movement->thirdParty,
                    'account' => $movement->account,
                    'voucher' => $movement->voucher,
                    'isMain' => $isMain,
                    'entries' => [[
                        'column' => $account->column,
                        'value' => $account->type?->of($movement->debit, $movement->credit) ?? 0.0,
                        'opening' => $account->type === TipoValor::Saldo ? $this->opening($movement->account, $movement->thirdParty, $year) : 0.0,
                        'voucher' => $movement->voucher,
                        'isMain' => $isMain,
                        'parent' => $parent,
                    ]],
                ];
            }
        }

        return $rows;
    }

    /**
     * One row per third party and concept. A voucher adds once to a third
     * party's column, but the movement that opens the row is not remembered:
     * another one with its number still adds.
     *
     * @param  list<Row>  $movements
     * @return list<Row>
     */
    private function group(array $movements): array
    {
        $rows = [];
        $index = [];
        $added = [];
        foreach ($movements as $movement) {
            $key = self::key($movement['document']).'|'.self::key($movement['concept']);
            if (! isset($index[$key])) {
                $index[$key] = count($rows);
                $rows[] = $movement;

                continue;
            }
            $row = &$rows[$index[$key]];
            $entry = $movement['entries'][0];
            // Without the concept: a voucher another concept of the third party already added does not count again.
            $voucher = "{$row['document']}|{$entry['column']}|".(int) $entry['isMain'].'|'.self::key($entry['voucher']);
            if (! isset($added[$voucher])) {
                $row['entries'][] = $entry;
                $added[$voucher] = true;
            }
            unset($row);
        }

        return $rows;
    }

    /**
     * Moves the entries that do not belong to their row to the row of the
     * same third party opened by the main account they came with.
     *
     * @param  list<Row>  $rows
     * @return list<Row>
     */
    private function relocate(array $rows): array
    {
        $first = [];
        foreach ($rows as $index => $row) {
            $first[$row['document'].'|'.self::key($row['account'])] ??= $index;
        }

        foreach (array_keys($rows) as $index) {
            $row = $rows[$index];
            usort($row['entries'], static fn (array $a, array $b): int => strcmp((string) $a['column'], (string) $b['column']));
            $kept = [];
            $moved = [];
            foreach ($row['entries'] as $entry) {
                if ($entry['isMain'] || ($row['isMain'] && self::key($entry['voucher']) !== self::key($row['voucher']))) {
                    $kept[] = $entry;
                } else {
                    $moved[] = $entry;
                }
            }

            $parent = $kept === []
                ? $moved[0]['parent'] ?? ''
                : (array_values(array_filter($kept, static fn (array $entry): bool => ! $entry['isMain']))[0]['parent'] ?? '');
            $target = $parent === '' ? null : $first[$row['document'].'|'.self::key($parent)] ?? null;
            // An entry with nowhere to go, or whose row is this same one, is lost.
            if ($moved !== [] && $target !== null) {
                $rows[$target]['entries'] = [...$rows[$target]['entries'], ...$moved];
            }
            $rows[$index]['entries'] = $kept;
        }

        return $rows;
    }

    /**
     * What each calculated column adds up. When the main columns add up to
     * zero, all of them are left with their prior balance alone; of several
     * accounts in a column, only the last one's prior balance counts.
     *
     * @param  list<Entry>  $entries
     * @param  list<ColumnaReporte>  $columns
     * @return array<int, float> by column id
     */
    private function amounts(array $entries, array $columns): array
    {
        $values = array_fill_keys(array_map(static fn (ColumnaReporte $column): int => $column->id, $columns), 0.0);
        $openings = $values;
        foreach ($entries as $entry) {
            if (isset($values[$entry['column']])) {
                $values[$entry['column']] += $entry['value'];
                $openings[$entry['column']] = $entry['opening'];
            }
        }

        $main = 0.0;
        foreach ($columns as $column) {
            $main += $column->limit !== 0 ? $values[$column->id] : 0;
        }

        $amounts = [];
        foreach ($values as $id => $value) {
            $amounts[$id] = $openings[$id] + ($main == 0 ? 0 : $value);
        }

        return $amounts;
    }

    /**
     * The fixed columns are filled by their position, not by their name.
     *
     * @param  list<ColumnaReporte>  $columns
     * @param  array<int, float>  $amounts
     * @return list<string|float>
     */
    private function cells(array $columns, string $concept, TerceroReporte $person, array $amounts): array
    {
        $fixed = [
            $concept, $person->documentType, $person->document, $person->checkDigit, $person->firstSurname, $person->secondSurname, $person->firstName,
            $person->otherNames, $person->companyName, $person->address, $person->department, $person->municipality, (string) self::COUNTRY,
        ];
        $cells = [];
        foreach ($columns as $position => $column) {
            if ($column->isVisible) {
                $cells[] = $fixed[$position] ?? $amounts[$column->id] ?? 0.0;
            }
        }

        return $cells;
    }

    private function opening(string $account, string $thirdParty, int $year): float
    {
        return $this->openings["{$account}|{$thirdParty}"] ??= $this->source->openingBalance($account, $thirdParty, $year);
    }

    /**
     * The legacy report compared codes with `==`, for which '01' and '1' are
     * the same number.
     */
    private static function key(string $code): string
    {
        return is_numeric($code) && strlen($code) <= 15 ? 'n'.(float) $code : 's'.$code;
    }
}
