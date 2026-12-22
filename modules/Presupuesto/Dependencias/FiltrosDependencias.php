<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Dependencias;

/**
 * Los filtros de Buscar dependencias. Vacíos, no filtran.
 */
final readonly class FiltrosDependencias
{
    public const int POR_PAGINA = 25;

    /**
     * @param  int  $porPagina  0 para todas
     */
    public function __construct(
        public string $texto = '',
        public string $seccion = '',
        public string $vigencia = '',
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
        $porPagina = $texto('por_pagina') === '' ? self::POR_PAGINA : (int) $texto('por_pagina');

        return new self(
            $texto('texto'),
            $texto('seccion'),
            $texto('vigencia'),
            in_array($texto('estado'), ['S', 'N'], true) ? $texto('estado') : '',
            max(0, $porPagina),
            max(1, (int) $texto('pagina')),
        );
    }
}
