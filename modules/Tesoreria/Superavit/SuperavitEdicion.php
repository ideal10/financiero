<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Superavit;

/**
 * Lo que Ver cambia de un superávit guardado: la fecha, el concepto y el valor
 * de cada línea (por `tesosuperavit_det.id`; la que no se envía queda igual).
 * El acto no se cambia: otro acto es otro superávit.
 */
final readonly class SuperavitEdicion
{
    /**
     * @param  array<int, float>  $values  el valor por id de la línea
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $concept,
        public array $values = [],
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  superavit, fecha (Y-m-d), concepto, valores (JSON id de la línea => valor)
     *
     * @throws InvalidSuperavit si falta un dato o un valor no es un número
     */
    public static function fromInput(array $input): self
    {
        $number = Superavit::text($input, 'superavit');
        if (! ctype_digit($number)) {
            throw new InvalidSuperavit(Superavit::MISSING_DATA);
        }

        return new self((int) $number, Superavit::date($input), Superavit::concept($input), Superavit::values($input));
    }
}
