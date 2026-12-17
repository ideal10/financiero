<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use Modules\Tesoreria\CambioBanco\ReceiptType;

/**
 * The filters of the cash receipt search (teso-buscarecibocaja.php): numero,
 * fecha_inicial and fecha_final (Y-m-d), tipo, pagina and por_pagina.
 *
 * As on the legacy screen, the number is a LIKE pattern without wildcards,
 * the dates only filter when both are given, nothing is listed until the
 * number or a date is given (the type alone is not enough), and reversal
 * documents (movement 301) are left out.
 */
final readonly class CashReceiptSearch implements CashReceiptFilters
{
    /**
     * @param  int|null  $perPage  null shows every receipt
     */
    public function __construct(
        public string $number = '',
        public string $dateFrom = '',
        public string $dateTo = '',
        public string $type = '',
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
        $type = $text('tipo');

        return new self(
            $text('numero'),
            self::isDate($text('fecha_inicial')) ? $text('fecha_inicial') : '',
            self::isDate($text('fecha_final')) ? $text('fecha_final') : '',
            in_array($type, ['1', '2', '3'], true) ? $type : '',
            max(1, (int) ($input['pagina'] ?? 1)),
            in_array($perPage, self::PAGE_SIZES, true) ? $perPage : null,
        );
    }

    /**
     * Whether the screen searches at all: it asked to use the filter while
     * the number and both dates were empty.
     */
    public function isFiltered(): bool
    {
        return $this->number !== '' || $this->dateFrom !== '' || $this->dateTo !== '';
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
        $sql = " AND r.tipo_mov != '301'";
        $parameters = [];
        if ($this->number !== '') {
            $sql .= ' AND r.id_recibos LIKE ?';
            $parameters[] = $this->number;
        }
        if ($this->type !== '') {
            $sql .= ' AND r.tipo = ?';
            $parameters[] = $this->type;
        }
        if ($this->hasDateRange()) {
            $sql .= ' AND r.fecha BETWEEN ? AND ?';
            $parameters[] = $this->dateFrom;
            $parameters[] = $this->dateTo;
        }

        return ['sql' => $sql, 'parameters' => $parameters];
    }

    /**
     * The number, the dates (only when both were given, as they only filter
     * then) and the type.
     */
    public function filterLabel(): string
    {
        $filters = [];
        if ($this->number !== '') {
            $filters[] = 'Recibo: '.$this->number;
        }
        if ($this->hasDateRange()) {
            $filters[] = 'Del '.self::displayDate($this->dateFrom).' al '.self::displayDate($this->dateTo);
        }
        if ($this->type !== '') {
            $filters[] = 'Tipo: '.ReceiptType::labelOf($this->type);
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
        return new self($this->number, $this->dateFrom, $this->dateTo, $this->type, 1, null);
    }

    /**
     * A Y-m-d date as d/m/Y, or as it is when it is not one.
     */
    public static function displayDate(string $date): string
    {
        $parts = explode('-', $date);

        return count($parts) === 3 ? "{$parts[2]}/{$parts[1]}/{$parts[0]}" : $date;
    }

    public static function isDate(string $date): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}
