<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferencia;

/**
 * The filters of Buscar and its page, as the legacy screen searched: the
 * date range, the collection's number, its settlement, the contributor's
 * document and a free text matched against the concept and the number
 * (see RecaudoTransferenciaFilters). 25 a page by default, null for all (the
 * Excel).
 */
final readonly class RecaudoTransferenciaSearch
{
    public const int PER_PAGE = 25;

    public function __construct(
        public RecaudoTransferenciaFilters $filters,
        public int $page = 1,
        public ?int $perPage = self::PER_PAGE,
    ) {
    }

    /**
     * Reads fecha_inicial, fecha_final, codigo, liquidacion, documento,
     * buscar, pagina and por_pagina (0 for all).
     *
     * @param  array<array-key, mixed>  $input
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $perPage = (int) $text('por_pagina');

        return new self(
            RecaudoTransferenciaFilters::fromInput($input),
            max(1, (int) $text('pagina')),
            $text('por_pagina') === '' ? self::PER_PAGE : ($perPage > 0 ? $perPage : null),
        );
    }

    /**
     * Every collection the filters find, not one page.
     */
    public static function all(RecaudoTransferenciaFilters $filters): self
    {
        return new self($filters, 1, null);
    }
}
