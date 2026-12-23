<?php

declare(strict_types=1);

namespace Modules\Planeacion\LineasEstrategicas;

/**
 * Los filtros de Buscar líneas estratégicas. Vacíos, no filtran.
 */
final readonly class FiltrosLineas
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
        public int $planId = 0,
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
            (string) preg_replace('/^LE-?/i', '', $texto('codigo')),
            $texto('texto'),
            in_array($texto('estado'), ['S', 'N'], true) ? $texto('estado') : '',
            max(0, (int) $texto('plan')),
            $texto('por_pagina') === '' ? self::POR_PAGINA : max(0, (int) $texto('por_pagina')),
            max(1, (int) $texto('pagina')),
        );
    }
}
