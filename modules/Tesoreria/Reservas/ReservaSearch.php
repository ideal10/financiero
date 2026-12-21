<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Reservas;

/**
 * The filters of the Buscar screen, as teso-buscaReservas-ccpet.php posted
 * them: the collection's number (the legacy field was labelled "ID
 * acuerdo"), the agreement id (labelled "Numero acuerdo"), the date range
 * (used only when both dates are given) and the page.
 */
final readonly class ReservaSearch
{
    /** The page sizes the legacy screen offered; null lists every collection. */
    public const array PAGE_SIZES = [10, 20, 30, 50, 100];

    public const int DEFAULT_PAGE_SIZE = 10;

    public function __construct(
        public string $number = '',
        public string $agreement = '',
        public string $dateFrom = '',
        public string $dateTo = '',
        public int $page = 1,
        public ?int $perPage = self::DEFAULT_PAGE_SIZE,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  numero, acuerdo, fecha_inicial, fecha_final, pagina, por_pagina ('' for all)
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $date = fn (string $key): string => preg_match('/^\d{4}-\d{2}-\d{2}$/', $text($key)) === 1 ? $text($key) : '';
        $perPage = $text('por_pagina');

        return new self(
            $text('numero'),
            $text('acuerdo'),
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
}
