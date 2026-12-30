<?php

declare(strict_types=1);

namespace Modules\Almacen\SolicitudPaa;

/**
 * What the requests' search screens filter by.
 */
final readonly class SolicitudPaaSearch
{
    private const int DEFAULT_PER_PAGE = 25;

    /**
     * @param  string  $fiscalYear  '' for every year
     * @param  string  $text  in the entry's number or description, the request's number or the name of the employee or user who asked
     * @param  ?int  $requesterId  only the requests of that user; null for everybody's
     * @param  ?int  $perPage  null for every row
     */
    public function __construct(
        public string $fiscalYear = '',
        public ?TipoSolicitudPaa $type = null,
        public ?EstadoSolicitudPaa $status = null,
        public string $text = '',
        public ?int $requesterId = null,
        public int $page = 1,
        public ?int $perPage = self::DEFAULT_PER_PAGE,
    ) {
    }

    /**
     * Reads vigencia, tipo, estado, texto, pagina and por_pagina (empty
     * or "0" for every row).
     *
     * @param  array<array-key, mixed>  $input
     * @param  ?int  $requesterId  who may see only their own; it never comes from the request
     */
    public static function fromInput(array $input, ?int $requesterId): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $perPage = $text('por_pagina');

        return new self(
            $text('vigencia'),
            TipoSolicitudPaa::tryFrom($text('tipo')),
            EstadoSolicitudPaa::tryFrom($text('estado')),
            $text('texto'),
            $requesterId,
            max(1, (int) $text('pagina')),
            isset($input['por_pagina']) && (int) $perPage === 0 ? null : ((int) $perPage ?: self::DEFAULT_PER_PAGE),
        );
    }
}
