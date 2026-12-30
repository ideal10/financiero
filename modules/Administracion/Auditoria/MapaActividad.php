<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

use DateTimeImmutable;

/**
 * Cuántas acciones hay en cada hora de cada día de la semana, sumando todas las
 * semanas del rango. Van las 168 casillas: la que no tuvo acciones, en cero.
 */
final readonly class MapaActividad
{
    /**
     * @param  list<list<int>>  $days  de lunes a domingo, y en cada uno las 24 horas desde las 00
     */
    private function __construct(public array $days)
    {
    }

    /**
     * @param  list<array{dia: string, hora: int, total: int}>  $perHour  el día en Y-m-d
     */
    public static function of(array $perHour): self
    {
        $days = array_fill(0, 7, array_fill(0, 24, 0));
        foreach ($perHour as ['dia' => $day, 'hora' => $hour, 'total' => $total]) {
            $days[(int) (new DateTimeImmutable($day))->format('N') - 1][$hour] += $total;
        }

        return new self($days);
    }
}
