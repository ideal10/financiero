<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Ingresos;

/**
 * What Crear and Editar save: the name and the accounting lines. The type is
 * always C (compuesto), the only one the legacy screens offered.
 */
final readonly class IngresoPredialForm
{
    public const string TYPE = 'C';

    /** The width of `tesoingresos_predial.nombre`. */
    public const int NAME_LENGTH = 200;

    /**
     * @param  list<IngresoPredialLinea>  $lines
     */
    public function __construct(
        public string $name,
        public array $lines,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  nombre, lineas (JSON list of IngresoPredialLinea::fromInput() inputs)
     *
     * @throws InvalidIngresoPredial when the name or the lines are missing or a line is incomplete
     */
    public static function fromInput(array $input): self
    {
        $name = is_scalar($input['nombre'] ?? null) ? trim((string) $input['nombre']) : '';
        if ($name === '') {
            throw new InvalidIngresoPredial('Escriba el nombre del ingreso.');
        }
        if (mb_strlen($name) > self::NAME_LENGTH) {
            throw new InvalidIngresoPredial('El nombre del ingreso admite hasta 200 caracteres.');
        }

        $posted = json_decode(is_string($input['lineas'] ?? null) ? $input['lineas'] : '[]', true);
        $lines = array_map(
            static fn (mixed $line): IngresoPredialLinea => IngresoPredialLinea::fromInput(is_array($line) ? $line : []),
            is_array($posted) ? array_values($posted) : [],
        );
        if ($lines === []) {
            throw new InvalidIngresoPredial('Agregue al menos una línea de detalle.');
        }

        return new self($name, $lines);
    }
}
