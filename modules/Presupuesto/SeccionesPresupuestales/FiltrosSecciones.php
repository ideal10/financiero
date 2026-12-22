<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SeccionesPresupuestales;

/**
 * Los filtros de Buscar secciones presupuestales. Vacíos, no filtran.
 */
final readonly class FiltrosSecciones
{
    public const int POR_PAGINA = 25;

    /**
     * @param  int  $porPagina  0 para todas
     */
    public function __construct(
        public string $texto = '',
        public string $tipo = '',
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
            $texto('texto'),
            isset(SeccionPresupuestal::TIPOS[$texto('tipo')]) ? $texto('tipo') : '',
            in_array($texto('estado'), ['S', 'N'], true) ? $texto('estado') : '',
            $texto('por_pagina') === '' ? self::POR_PAGINA : max(0, (int) $texto('por_pagina')),
            max(1, (int) $texto('pagina')),
        );
    }
}
