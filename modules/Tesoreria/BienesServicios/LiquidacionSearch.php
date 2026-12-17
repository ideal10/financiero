<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

/**
 * The filters of the Buscar screen: numero, concepto, fecha_inicial and
 * fecha_final (Y-m-d). As on the legacy screen, the number and the concept are
 * LIKE patterns without wildcards added, they replace the dates, and giving
 * both finds nothing.
 */
final readonly class LiquidacionSearch
{
    public function __construct(
        public string $number = '',
        public string $concept = '',
        public string $dateFrom = '',
        public string $dateTo = '',
    ) {
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? (string) $input[$key] : '';

        return new self($text('numero'), $text('concepto'), $text('fecha_inicial'), $text('fecha_final'));
    }
}
