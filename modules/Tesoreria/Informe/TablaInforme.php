<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Informe;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Una tabla de un informe, con sus grupos y totales. La pantalla, el PDF y el
 * Excel salen de aquí, así que muestran lo mismo.
 */
final readonly class TablaInforme
{
    public const string TEXT = 'text';

    public const string CODE = 'code';

    public const string NUMBER = 'number';

    public const string DATE = 'date';

    public const string AMOUNT = 'amount';

    /**
     * @param  string  $name  el de su pestaña
     * @param  list<array{title: string, type: string, pdf?: float, excel: int}>  $columns  los anchos del PDF (mm; sin él, lo que sobre) y del Excel. Los totales van bajo las últimas
     * @param  list<array{title: string, rows: list<array{cells: list<string|int|float>, path: string}>, totals: list<float>}>  $groups  sin título, sin subtotal
     * @param  list<float>  $totals
     * @param  bool  $hasPdf  si cabe en una hoja; si no, solo tiene Excel
     */
    public function __construct(public string $key, public string $name, public array $columns, public array $groups, public array $totals, public bool $hasPdf = true)
    {
    }

    /**
     * Una tabla sin grupos. Suma sus últimas columnas de valor, hasta la primera
     * que no lo sea o que diga `total: false` (un avalúo, p. ej., no se suma).
     *
     * @param  list<array{title: string, type: string, pdf?: float, excel: int, total?: bool}>  $columns
     * @param  list<array{cells: list<string|int|float>, path: string}>  $rows
     */
    public static function simple(string $key, string $name, array $columns, array $rows, bool $hasPdf = true): self
    {
        $totals = [];
        for ($i = count($columns) - 1; $i >= 0 && $columns[$i]['type'] === self::AMOUNT && ($columns[$i]['total'] ?? true); $i--) {
            array_unshift($totals, round(array_sum(array_map(static fn (array $row): float => (float) $row['cells'][$i], $rows)), 2) + 0.0);
        }

        return new self($key, $name, $columns, [['title' => '', 'rows' => $rows, 'totals' => []]], $totals, $hasPdf);
    }

    /**
     * Una tabla que junta las líneas con los mismos textos y suma sus números,
     * ordenada por la primera columna.
     *
     * @param  list<array{title: string, type: string, pdf?: float, excel: int}>  $columns
     * @param  iterable<list<string|int|float>>  $lines
     */
    public static function resumen(string $key, string $name, array $columns, iterable $lines): self
    {
        $isSum = array_map(static fn (array $column): bool => in_array($column['type'], [self::NUMBER, self::AMOUNT], true), $columns);
        $found = [];
        foreach ($lines as $line) {
            $label = implode("\0", array_filter($line, static fn (int $i): bool => ! $isSum[$i], ARRAY_FILTER_USE_KEY));
            foreach ($line as $i => $cell) {
                $found[$label][$i] = $isSum[$i] ? round(($found[$label][$i] ?? 0) + $cell, 2) : $cell;
            }
        }
        ksort($found, SORT_NATURAL | SORT_FLAG_CASE);

        return self::simple($key, $name, $columns, array_map(static fn (array $cells): array => ['cells' => $cells, 'path' => ''], array_values($found)));
    }

    public function count(): int
    {
        return array_sum(array_map(static fn (array $group): int => count($group['rows']), $this->groups));
    }

    /**
     * @return array{key: string, name: string, columns: list<array{title: string, type: string}>, groups: list<array{title: string, rows: list<array{cells: list<string|int|float>, path: string}>, totals: list<float>}>, totals: list<float>, pdf: bool}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'name' => $this->name,
            'columns' => array_map(static fn (array $column): array => ['title' => $column['title'], 'type' => $column['type']], $this->columns),
            'groups' => $this->groups,
            'totals' => $this->totals,
            'pdf' => $this->hasPdf,
        ];
    }

    public function pdf(Issuer $issuer, EncabezadoInforme $heading, ?string $logoPath, string $printedBy, string $ipAddress, string $printedAt): ListingPdf
    {
        $rows = [];
        foreach ($this->groups as $group) {
            if ($group['title'] !== '') {
                $rows[] = ['cells' => [$group['title']], 'kind' => ListingSpreadsheet::GROUP];
            }
            foreach ($group['rows'] as $row) {
                $rows[] = array_map($this->text(...), $row['cells'], array_column($this->columns, 'type'));
            }
            if ($group['title'] !== '') {
                $rows[] = ['cells' => $this->subtotal(array_map(self::money(...), $group['totals'])), 'kind' => ListingSpreadsheet::SUBTOTAL];
            }
        }

        return new ListingPdf(
            $issuer,
            $heading->title,
            ['Informe' => $this->name, ...$heading->fields()],
            array_map(static fn (array $column): array => array_filter([
                'label' => $column['title'],
                'width' => $column['pdf'] ?? null,
                'align' => match ($column['type']) {
                    self::AMOUNT => 'R',
                    self::TEXT => 'L',
                    default => 'C',
                },
            ], static fn (mixed $value): bool => $value !== null), $this->columns),
            $rows,
            totals: ['label' => 'TOTAL', 'values' => array_map(self::money(...), $this->totals)],
            summary: [
                ['label' => 'Filtros', 'value' => $heading->filters],
                ...($heading->words === '' ? [] : [['label' => 'Valor en letras', 'value' => $heading->words]]),
            ],
            logoPath: $logoPath,
            printedBy: $printedBy,
            ipAddress: $ipAddress,
            printedAt: $printedAt,
            blankSignature: 'ELABORÓ',
        );
    }

    /**
     * @param  list<string>  $notes  los avisos del informe
     */
    public function spreadsheet(Issuer $issuer, EncabezadoInforme $heading, array $notes, string $logoPath, string $generatedAt): Spreadsheet
    {
        $rows = [];
        foreach ($this->groups as $group) {
            if ($group['title'] !== '') {
                $rows[] = ListingSpreadsheet::row([$group['title']], ListingSpreadsheet::GROUP);
            }
            foreach ($group['rows'] as $row) {
                $rows[] = ListingSpreadsheet::row($row['cells']);
            }
            if ($group['title'] !== '') {
                $rows[] = ListingSpreadsheet::row($this->subtotal($group['totals']), ListingSpreadsheet::SUBTOTAL);
            }
        }
        $first = count($this->columns) - count($this->totals);

        return (new ListingSpreadsheet(
            $issuer,
            $heading->title,
            "{$this->name}   ·   {$heading->period()}   ·   {$heading->filters}",
            array_map(static fn (array $column): array => ['title' => $column['title'], 'width' => $column['excel'], 'type' => $column['type']], $this->columns),
            $rows,
            $generatedAt,
            totals: ['label' => 'TOTAL', 'values' => array_combine(range($first, $first + count($this->totals) - 1), $this->totals)],
            notes: [...($heading->words === '' ? [] : ["Valor en letras: {$heading->words}"]), ...$notes],
            logoPath: $logoPath,
            sheetName: $this->name,
            subject: 'Tesorería',
        ))->build();
    }

    /**
     * @template T of string|float
     *
     * @param  list<T>  $totals
     * @return list<string|T>
     */
    private function subtotal(array $totals): array
    {
        return ['Subtotal', ...array_fill(0, count($this->columns) - count($totals) - 1, ''), ...$totals];
    }

    private function text(string|int|float $value, string $type): string
    {
        return match ($type) {
            self::AMOUNT => self::money((float) $value),
            self::DATE => EncabezadoInforme::date((string) $value),
            default => (string) $value,
        };
    }

    private static function money(float $value): string
    {
        return number_format($value, 2);
    }
}
