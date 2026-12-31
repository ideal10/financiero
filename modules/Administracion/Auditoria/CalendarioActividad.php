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
    /** Las semanas de una franja; un rango más largo sigue en otra, debajo. */
    private const int WEEKS_PER_STRIP = 53;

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

    /**
     * El calendario del PDF y del Excel: franjas de semanas, cada una con el mes
     * que empieza en ella y el año, o '' si siguen los de la anterior.
     *
     * @param  string  $from  Y-m-d
     * @param  string  $to  Y-m-d
     * @return list<list<array{anio: string, mes: string, dias: list<string|null>}>>
     */
    public static function strips(string $from, string $to): array
    {
        return array_map(static function (array $weeks): array {
            $last = array_map(static fn (array $days): string => (string) array_last(array_filter($days)), $weeks);

            return array_map(static function (int $column, array $days) use ($last): array {
                $date = $last[$column];
                $previous = $last[$column - 1] ?? '';
                $startsYear = substr($previous, 0, 4) !== substr($date, 0, 4);
                // Un rango que empieza en la última semana de un año: los dos años se montarían.
                $fits = str_starts_with($last[$column + 1] ?? $date, substr($date, 0, 4));

                return [
                    'anio' => $startsYear && $fits ? substr($date, 0, 4) : '',
                    'mes' => substr($previous, 0, 7) !== substr($date, 0, 7) ? LineaTiempo::MONTHS[(int) substr($date, 5, 2) - 1] : '',
                    'dias' => $days,
                ];
            }, array_keys($weeks), $weeks);
        }, array_chunk(self::weeks($from, $to), self::WEEKS_PER_STRIP));
    }
}
