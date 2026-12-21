<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferenciaSgr;

use DateTimeImmutable;

/**
 * The filters of Buscar, as teso-buscarecaudotransferenciasgr.php had them:
 * the number and the concept, each a LIKE pattern taken as typed (so "1"
 * also finds 10, 11, 21…); 25 a page by default (the legacy page listed
 * every collection), null for all. The date range (both ends included) is
 * new; the screen opens it on this year up to today. Without both ends, or
 * with an invalid one, there is no date filter.
 */
final readonly class RecaudoSgrSearch
{
    public const int PER_PAGE = 25;

    public function __construct(
        public string $number = '',
        public string $concept = '',
        public int $page = 1,
        public ?int $perPage = self::PER_PAGE,
        public string $from = '',
        public string $to = '',
    ) {
    }

    /**
     * Reads numero, concepto, fecha_inicial, fecha_final (Y-m-d), pagina and
     * por_pagina (0 for all).
     *
     * @param  array<array-key, mixed>  $input
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $date = function (string $key) use ($text): string {
            $value = $text($key);
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

            return $parsed !== false && $parsed->format('Y-m-d') === $value ? $value : '';
        };
        $from = $date('fecha_inicial');
        $to = $date('fecha_final');
        if ($from === '' || $to === '') {
            $from = $to = '';
        }
        $perPage = (int) $text('por_pagina');

        return new self(
            $text('numero'),
            $text('concepto'),
            max(1, (int) $text('pagina')),
            $text('por_pagina') === '' ? self::PER_PAGE : ($perPage > 0 ? $perPage : null),
            $from,
            $to,
        );
    }
}
