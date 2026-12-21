<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReversionLiquidacion;

/**
 * The filters of Buscar and of Crear's list of pending liquidations: a text
 * (the liquidation's number, the start of the third party's document or a
 * piece of the concept), the date range (used only when both dates are
 * given) and the page.
 */
final readonly class ReversionSearch
{
    /** The page sizes the screens offer; null lists every row. */
    public const array PAGE_SIZES = [25, 50, 100, 250, 500, 1000];

    public const int DEFAULT_PAGE_SIZE = 25;

    public function __construct(
        public string $text = '',
        public string $dateFrom = '',
        public string $dateTo = '',
        public int $page = 1,
        public ?int $perPage = self::DEFAULT_PAGE_SIZE,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  texto, fecha_inicial, fecha_final, pagina, por_pagina ('' for all)
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $date = fn (string $key): string => preg_match('/^\d{4}-\d{2}-\d{2}$/', $text($key)) === 1 ? $text($key) : '';
        $perPage = $text('por_pagina');

        return new self(
            $text('texto'),
            $date('fecha_inicial'),
            $date('fecha_final'),
            max(1, (int) $text('pagina')),
            $perPage === '' ? null : (in_array((int) $perPage, self::PAGE_SIZES, true) ? (int) $perPage : self::DEFAULT_PAGE_SIZE),
        );
    }

    public function filtersByDate(): bool
    {
        return $this->dateFrom !== '' && $this->dateTo !== '';
    }

    /** How many pages $total rows fill, at least one. */
    public function pages(int $total): int
    {
        return $this->perPage === null ? 1 : max(1, (int) ceil($total / $this->perPage));
    }
}
