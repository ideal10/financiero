<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Catalogo;

use Modules\Contabilidad\Exogena\InvalidExogena;

/**
 * What Crear and Ver save of a format, a concept or a calculated column.
 */
final readonly class CatalogoForm
{
    /** The width of `formato` and `codigo`. */
    public const int CODE_LENGTH = 20;

    public const int NAME_LENGTH = 500;

    private function __construct(public string $format, public string $code, public string $name)
    {
    }

    /**
     * Column names keep the legacy `ucwords()`.
     *
     * @param  array<string, mixed>  $input  formato, codigo, nombre
     *
     * @throws InvalidExogena with the first field that fails
     */
    public static function fromInput(Catalogo $catalog, array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $format = $catalog === Catalogo::Columnas ? '' : $text('formato');
        $code = $catalog === Catalogo::Conceptos ? $text('codigo') : '';
        $name = $text('nombre');

        if ($catalog !== Catalogo::Columnas && $format === '') {
            throw new InvalidExogena($catalog === Catalogo::Formatos ? 'Escriba el código del formato.' : 'Escoja el formato.');
        }
        if ($catalog === Catalogo::Conceptos && $code === '') {
            throw new InvalidExogena('Escriba el código del concepto.');
        }
        if (mb_strlen($format) > self::CODE_LENGTH || mb_strlen($code) > self::CODE_LENGTH) {
            throw new InvalidExogena('El código admite hasta '.self::CODE_LENGTH.' caracteres.');
        }
        if ($name === '') {
            throw new InvalidExogena('Escriba el nombre.');
        }
        if (mb_strlen($name) > self::NAME_LENGTH) {
            throw new InvalidExogena('El nombre admite hasta '.self::NAME_LENGTH.' caracteres.');
        }

        return new self($format, $code, $catalog === Catalogo::Columnas ? ucwords($name) : $name);
    }
}
