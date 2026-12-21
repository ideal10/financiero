<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Reservas;

/**
 * The changes Ver posts for a stored, active reserve collection: the
 * date, the concept and the value of each line (by `tesoreservas_det.id`;
 * a line not posted keeps its value). The agreement and the fiscal year are
 * not edited: another agreement is another collection.
 */
final readonly class ReservaEdicion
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
     * @param  array<string, mixed>  $input  reserva, fecha (Y-m-d), concepto, valores (JSON object line id => valor)
     *
     * @throws InvalidReserva when a field is missing or a value is not a number
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        if (preg_match('/^\d+$/', $text('reserva')) !== 1 || preg_match('/^\d{4}-\d{2}-\d{2}$/', $text('fecha')) !== 1 || $text('concepto') === '') {
            throw new InvalidReserva(Reserva::MISSING_DATA);
        }

        return new self((int) $text('reserva'), $text('fecha'), (string) $input['concepto'], Reserva::postedValues($input));
    }
}
