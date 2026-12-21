<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos;

/**
 * The filter of Buscar: the text the legacy screen matched, as typed (not
 * trimmed), against the START of the name or of the code
 * (`nombre LIKE 'text%' OR codigo LIKE 'text%'`), so the collation decides
 * case and accents and `%` / `_` act as wildcards.
 */
final readonly class IngresoSearch
{
    public function __construct(public string $text = '')
    {
    }

    /**
     * @param  array<string, mixed>  $input  texto
     */
    public static function fromInput(array $input): self
    {
        return new self(is_scalar($input['texto'] ?? null) ? mb_substr((string) $input['texto'], 0, 200) : '');
    }

    public function label(): string
    {
        return $this->text === '' ? 'Sin filtros' : 'Código o nombre que empieza por: '.$this->text;
    }
}
