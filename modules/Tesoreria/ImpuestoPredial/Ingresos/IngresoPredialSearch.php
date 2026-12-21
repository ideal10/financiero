<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Ingresos;

/**
 * The filter of Buscar: the text the legacy screen matched, as typed (not
 * trimmed), against "codigo nombre" with SQL LIKE '%text%', so the
 * collation decides case and accents and `%` / `_` act as wildcards.
 */
final readonly class IngresoPredialSearch
{
    public function __construct(public string $text = '')
    {
    }

    /**
     * @param  array<string, mixed>  $input  texto
     */
    public static function fromInput(array $input): self
    {
        return new self(is_scalar($input['texto'] ?? null) ? (string) $input['texto'] : '');
    }

    public function label(): string
    {
        return $this->text === '' ? 'Sin filtros' : 'Código o nombre: '.$this->text;
    }
}
