<?php

declare(strict_types=1);

namespace App\Treasury\CashReceipt;

/**
 * The filters of the cash receipt search (teso-buscarecibocaja.php): numero,
 * fecha_inicial and fecha_final (Y-m-d), tipo, pagina and por_pagina.
 *
 * As on the legacy screen, the number is a LIKE pattern without wildcards,
 * the dates only filter when both are given, and nothing is listed until the
 * number or a date is given: the type alone is not enough.
 */
final readonly class CashReceiptSearch
{
    /** The page sizes of the legacy screen; any other value shows every receipt. */
    public const array PAGE_SIZES = [10, 20, 30, 50, 100];

    public const int DEFAULT_PAGE_SIZE = 10;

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

    /**
     * The same search with every receipt on one page, for the Excel file.
     */
    public function allRows(): self
    {
        return new self($this->number, $this->dateFrom, $this->dateTo, $this->type, 1, null);
    }

    private static function isDate(string $date): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}
