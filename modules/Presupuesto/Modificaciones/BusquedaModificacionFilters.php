<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Modificaciones;

/**
 * Los filtros del buscador de modificaciones: vigencia (la actual por
 * defecto), tipo de modificación (todas por defecto), estado del acto (sin
 * los anulados por defecto, como la legacy), texto (número o descripción del
 * acto) y página.
 */
final readonly class BusquedaModificacionFilters
{
    public const array PER_PAGE = [25, 50, 100, 250, 500, 1000];

    public function __construct(
        public string $vigencia,
        public ?TipoModificacion $tipo,
        public string $estado,
        public string $texto,
        public int $pagina,
        public int $porPagina,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  vigencia, tipo, estado, texto, page, per_page ('' = todas)
     */
    public static function fromInput(array $input, string $vigenciaActual): self
    {
        $text = fn (string $key): string => trim(is_scalar($input[$key] ?? null) ? (string) $input[$key] : '');
        $vigencia = preg_match('/^\d{4}$/', $text('vigencia')) === 1 ? $text('vigencia') : $vigenciaActual;
        $estado = in_array($text('estado'), [ActoModificable::ACTIVO, ActoModificable::FINALIZADO, ActoModificable::ANULADO], true) ? $text('estado') : '';
        $porPagina = (int) $text('per_page');

        return new self(
            $vigencia,
            TipoModificacion::desde($text('tipo')),
            $estado,
            mb_substr($text('texto'), 0, 100),
            max(1, (int) $text('page')),
            in_array($porPagina, self::PER_PAGE, true) ? $porPagina : ($text('per_page') === '' && array_key_exists('per_page', $input) ? 0 : 25),
        );
    }
}
