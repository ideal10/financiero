<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

use DateTimeImmutable;

/**
 * Cuántas acciones hubo cada día y de qué tipo, para la vista por fecha del
 * mapa de actividad.
 */
final readonly class CalendarioActividad
{
    /**
     * @param  list<array{dia: string, accion: string, total: int}>  $totals  el día en Y-m-d; en cada uno, de más a menos
     * @return array<string, array{total: int, acciones: array<string, int>}> por día; el que no está no tuvo acciones
     */
    public static function of(array $totals): array
    {
        $days = [];
        foreach ($totals as ['dia' => $day, 'accion' => $action, 'total' => $total]) {
            $days[$day] ??= ['total' => 0, 'acciones' => []];
            $days[$day]['total'] += $total;
            $days[$day]['acciones'][Desglose::Accion->label($action)] = $total;
        }

        return $days;
    }

    /**
     * Las semanas del rango, cada una con sus siete fechas desde el lunes; null
     * en las que quedan fuera.
     *
     * @param  string  $from  Y-m-d
     * @param  string  $to  Y-m-d
     * @return list<list<string|null>>
     */
    public static function weeks(string $from, string $to): array
    {
        $first = new DateTimeImmutable($from);
        $weeks = [];
        for ($monday = $first->modify('-'.((int) $first->format('N') - 1).' days'); $monday->format('Y-m-d') <= $to; $monday = $monday->modify('+1 week')) {
            $weeks[] = array_map(static function (int $day) use ($monday, $from, $to): ?string {
                $date = $monday->modify("+{$day} days")->format('Y-m-d');

                return $date < $from || $date > $to ? null : $date;
            }, range(0, 6));
        }

        return $weeks;
    }
}
