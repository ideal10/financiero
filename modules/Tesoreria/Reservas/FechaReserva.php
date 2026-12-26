<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Reservas;

use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\OrdenCronologico;
use mysqli;

/**
 * Las fechas que puede llevar una reserva: en un periodo que el usuario tenga
 * abierto, en la vigencia del acto, desde la fecha del acto y, si la entidad
 * restringe las fechas, en el orden de las demás (ver OrdenCronologico).
 *
 * Al editar, la fecha que ya tenía se acepta: hay reservas viejas fechadas
 * antes que su acto.
 */
final readonly class FechaReserva
{
    public const string CLOSED = 'La fecha de la reserva está en un periodo que usted no tiene abierto.';

    /**
     * @param  string  $user  el documento del usuario
     */
    public function __construct(private mysqli $connection, private string $user)
    {
    }

    public function isOpen(string $date): bool
    {
        return (new PeriodoCerrado($this->connection))->isOpenFor($this->user, $date);
    }

    /**
     * Por qué la fecha no sirve, o vacío si sirve.
     *
     * @param  int  $number  la reserva que se edita; 0 al crear
     * @param  string  $storedDate  la fecha que tenía, al editar
     */
    public function refusal(string $date, ?ActoAdicion $agreement, int $number = 0, string $storedDate = ''): string
    {
        if (! $this->isOpen($date) || ($storedDate !== '' && ! $this->isOpen($storedDate))) {
            return self::CLOSED;
        }
        if ($date === $storedDate) {
            return '';
        }
        if ($agreement !== null && ! str_starts_with($date, $agreement->fiscalYear.'-')) {
            return "La fecha debe ser de {$agreement->fiscalYear}, la vigencia del acto administrativo.";
        }
        if ($agreement !== null && $date < $agreement->date) {
            return 'La fecha no puede ser anterior a la del acto administrativo ('.implode('/', array_reverse(explode('-', $agreement->date))).').';
        }

        return OrdenCronologico::reservas($this->connection)->refusal($date, $number, $storedDate);
    }
}
