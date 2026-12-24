<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Superavit;

use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\OrdenCronologico;
use mysqli;

/**
 * Las fechas que puede llevar un superávit: en un periodo que el usuario tenga
 * abierto, en la vigencia del acto, desde la fecha del acto y, si la entidad
 * restringe las fechas, en el orden de los demás (ver OrdenCronologico).
 *
 * Al editar, la fecha que ya tenía se acepta: hay superávit viejos fechados
 * antes que su acto.
 */
final readonly class FechaSuperavit
{
    public const string CLOSED = 'La fecha del superávit está en un periodo que usted no tiene abierto.';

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
     * @param  int  $number  el superávit que se edita; 0 al crear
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

        return OrdenCronologico::superavit($this->connection)->refusal($date, $number, $storedDate);
    }
}
