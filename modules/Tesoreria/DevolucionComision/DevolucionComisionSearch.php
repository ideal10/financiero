<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DevolucionComision;

/**
 * The filters of the Buscar screen, as teso-devolucion-comision-buscar.php
 * posted them: a text (refund number, obligation or beneficiary document),
 * the date range (used only when both dates are given) and the page.
 */
final readonly class DevolucionComisionSearch
{
    /** The page sizes the screen offers; null lists every refund. */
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

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return [
            'texto' => $this->text,
            'fecha_inicial' => $this->dateFrom,
            'fecha_final' => $this->dateTo,
        ];
    }
}
