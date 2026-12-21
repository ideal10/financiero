<?php

declare(strict_types=1);

namespace Modules\Tesoreria\LiquidacionTransferencia;

/**
 * The filters of Buscar and its page: 25 a page by default, null for all (the
 * Excel).
 */
final readonly class LiquidacionTransferenciaSearch
{
    public const int PER_PAGE = 25;

    public function __construct(
        public LiquidacionTransferenciaFilters $filters,
        public int $page = 1,
        public ?int $perPage = self::PER_PAGE,
    ) {
    }

    /**
     * Reads the filters (see LiquidacionTransferenciaFilters::fromInput()), pagina
     * and por_pagina (0 for all).
     *
     * @param  array<array-key, mixed>  $input
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $perPage = (int) $text('por_pagina');

        return new self(
            LiquidacionTransferenciaFilters::fromInput($input),
            max(1, (int) $text('pagina')),
            $text('por_pagina') === '' ? self::PER_PAGE : ($perPage > 0 ? $perPage : null),
        );
    }

    /**
     * Every settlement the filters find, not one page.
     */
    public static function all(LiquidacionTransferenciaFilters $filters): self
    {
        return new self($filters, 1, null);
    }
}
