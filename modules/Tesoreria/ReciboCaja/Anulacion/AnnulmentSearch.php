<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja\Anulacion;

use Modules\Tesoreria\ReciboCaja\CashReceiptFilters;
use Modules\Tesoreria\ReciboCaja\CashReceiptSearch;

/**
 * The filters of Anular recibo de caja › Buscar (teso-anularecibocaja.php):
 * numero, concepto, fecha_inicial and fecha_final (Y-m-d), pagina and
 * por_pagina.
 *
 * As on the legacy screen, the number and the concept are LIKE patterns
 * without wildcards (so the concept only finds the exact text), the dates
 * only filter when both are given, nothing is listed until one of the four
 * is given, and reversal documents (movement 301) are listed too.
 */
final readonly class AnnulmentSearch implements CashReceiptFilters
{
    /**
     * @param  int|null  $perPage  null shows every receipt
     */
    public function __construct(
        public string $number = '',
        public string $concept = '',
        public string $dateFrom = '',
        public string $dateTo = '',
        public int $page = 1,
        public ?int $perPage = self::DEFAULT_PAGE_SIZE,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $perPage = (int) ($input['por_pagina'] ?? self::DEFAULT_PAGE_SIZE);

        return new self(
            $text('numero'),
            $text('concepto'),
            CashReceiptSearch::isDate($text('fecha_inicial')) ? $text('fecha_inicial') : '',
            CashReceiptSearch::isDate($text('fecha_final')) ? $text('fecha_final') : '',
            max(1, (int) ($input['pagina'] ?? 1)),
            in_array($perPage, self::PAGE_SIZES, true) ? $perPage : null,
        );
    }

    /**
     * Whether the screen searches at all: it asked to use the filter while
     * the number, the concept and both dates were empty.
     */
    public function isFiltered(): bool
    {
        return $this->number !== '' || $this->concept !== '' || $this->dateFrom !== '' || $this->dateTo !== '';
    }

    /**
     * Whether the dates filter: only when both are given.
     */
    public function hasDateRange(): bool
    {
        return $this->dateFrom !== '' && $this->dateTo !== '';
    }

    public function conditions(): array
    {
        $sql = '';
        $parameters = [];
        if ($this->number !== '') {
            $sql .= ' AND r.id_recibos LIKE ?';
            $parameters[] = $this->number;
        }
        if ($this->concept !== '') {
            $sql .= ' AND r.descripcion LIKE ?';
            $parameters[] = $this->concept;
        }
        if ($this->hasDateRange()) {
            $sql .= ' AND r.fecha BETWEEN ? AND ?';
            $parameters[] = $this->dateFrom;
            $parameters[] = $this->dateTo;
        }

        return ['sql' => $sql, 'parameters' => $parameters];
    }

    public function filterLabel(): string
    {
        $filters = [];
        if ($this->number !== '') {
            $filters[] = 'Recibo: '.$this->number;
        }
        if ($this->concept !== '') {
            $filters[] = 'Concepto: '.$this->concept;
        }
        if ($this->hasDateRange()) {
            $filters[] = 'Del '.CashReceiptSearch::displayDate($this->dateFrom).' al '.CashReceiptSearch::displayDate($this->dateTo);
        }

        return $filters === [] ? 'Sin filtros' : implode('   ·   ', $filters);
    }

    public function page(): int
    {
        return $this->page;
    }

    public function perPage(): ?int
    {
        return $this->perPage;
    }

    public function allRows(): static
    {
        return new self($this->number, $this->concept, $this->dateFrom, $this->dateTo, 1, null);
    }
}
