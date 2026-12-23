<?php

declare(strict_types=1);

namespace Modules\Planeacion\PeriodosGobierno;

/**
 * Los filtros de Buscar periodos de gobierno. Vacíos, no filtran.
 */
final readonly class FiltrosPeriodos
{
    public const int POR_PAGINA = 25;

    /**
     * @param  string  $codigo  el comienzo del id
     * @param  int  $porPagina  0 para todos
     */
    public function __construct(
        public string $codigo = '',
        public string $texto = '',
        public string $estado = '',
        public int $porPagina = self::POR_PAGINA,
        public int $pagina = 1,
    ) {
    }

    /**
     * @param  array<string, mixed>  $entrada
     */
    public static function fromInput(array $entrada): self
    {
        $texto = static fn (string $campo): string => is_scalar($entrada[$campo] ?? null) ? trim((string) $entrada[$campo]) : '';

        return new self(
            $texto('codigo'),
            $texto('texto'),
            in_array($texto('estado'), ['S', 'N'], true) ? $texto('estado') : '',
            $texto('por_pagina') === '' ? self::POR_PAGINA : max(0, (int) $texto('por_pagina')),
            max(1, (int) $texto('pagina')),
        );
    }
}
