<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Superavit;

/**
 * The changes the Editar screen posts for a stored surplus: the date, the
 * concept and the value of each line (by `tesosuperavit_det.id`; a line
 * not posted keeps its value). The agreement and the fiscal year are not
 * edited: another agreement is another surplus.
 */
final readonly class SuperavitEdicion
{
    /**
     * @param  array<int, float>  $values  value by line id
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $concept,
        public array $values = [],
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  superavit, fecha (Y-m-d), concepto, valores (JSON object line id => valor)
     *
     * @throws InvalidSuperavit when a field is missing or a value is not a number
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        if (preg_match('/^\d+$/', $text('superavit')) !== 1 || preg_match('/^\d{4}-\d{2}-\d{2}$/', $text('fecha')) !== 1 || $text('concepto') === '') {
            throw new InvalidSuperavit(Superavit::MISSING_DATA);
        }

        $values = [];
        $posted = json_decode(is_string($input['valores'] ?? null) ? $input['valores'] : '{}', true);
        foreach (is_array($posted) ? $posted : [] as $id => $value) {
            if (! is_numeric($value)) {
                throw new InvalidSuperavit(Superavit::NEGATIVE);
            }
            $values[(int) $id] = (float) $value;
        }

        return new self((int) $text('superavit'), $text('fecha'), (string) $input['concepto'], $values);
    }
}
