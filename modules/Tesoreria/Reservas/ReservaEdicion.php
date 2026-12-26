<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Reservas;

/**
 * Lo que Ver cambia de una reserva guardada: la fecha, el concepto y el valor
 * de cada línea (por `tesoreservas_det.id`; la que no se envía queda igual).
 * El acto no se cambia: otro acto es otra reserva.
 */
final readonly class ReservaEdicion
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
     * @param  array<string, mixed>  $input  reserva, fecha (Y-m-d), concepto, valores (JSON id de la línea => valor)
     *
     * @throws InvalidReserva si falta un dato o un valor no es un número
     */
    public static function fromInput(array $input): self
    {
        $number = Reserva::text($input, 'reserva');
        if (! ctype_digit($number)) {
            throw new InvalidReserva(Reserva::MISSING_DATA);
        }

        return new self((int) $number, Reserva::date($input), Reserva::concept($input), Reserva::values($input));
    }
}
