<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

use DateTimeImmutable;

/**
 * La actividad en horas en que casi nunca la hay en la entidad: las que
 * tuvieron registros en menos del 5% de los días anteriores del mismo tipo
 * (hábil, o fin de semana). No hay un horario fijo escrito: sale de los
 * registros.
 *
 * Todas las horas raras de un usuario en un día son un solo caso, y no se señala
 * a quien ya ha trabajado en esa hora varios días.
 */
final readonly class HorarioPocoFrecuente
{
    public const float MAX_SHARE = 0.05;

    /** Los días anteriores del mismo tipo que hacen falta para saber qué horas son raras. */
    public const int MIN_DAYS = 30;

    /** Con estos días anteriores en la misma hora, ya es habitual en el usuario. */
    private const int USER_HABIT = 3;

    /**
     * @param  list<array{usuario_id: int, dia: string, hora: int, total: int}>  $all  los de toda la entidad, en orden, con el historial anterior a $from
     * @param  list<array{usuario_id: int, dia: string, hora: int, total: int}>  $searched  los que cumplen los filtros, que son los que se señalan
     * @param  string  $from  desde qué día se señala, en Y-m-d
     * @return list<CasoInusual>
     */
    public static function find(array $all, array $searched, string $from): array
    {
        if ($all === []) {
            return [];
        }
        $byDay = self::byDay($all);
        $toCheck = self::byDay($searched);
        $daysOf = ['habil' => 0, 'fin' => 0];
        $activeDays = [];
        $userDays = [];
        $cases = [];
        $last = new DateTimeImmutable((string) array_key_last($byDay));
        for ($date = new DateTimeImmutable((string) array_key_first($byDay)); $date <= $last; $date = $date->modify('+1 day')) {
            $day = $date->format('Y-m-d');
            $type = $date->format('N') > '5' ? 'fin' : 'habil';
            if ($day >= $from && $daysOf[$type] >= self::MIN_DAYS) {
                $found = [];
                foreach ($toCheck[$day] ?? [] as ['usuario_id' => $userId, 'hora' => $hour, 'total' => $total]) {
                    $active = $activeDays[$type][$hour] ?? 0;
                    if ($active / $daysOf[$type] < self::MAX_SHARE && ($userDays[$userId][$type][$hour] ?? 0) < self::USER_HABIT) {
                        $found[$userId][$hour] = ['total' => $total, 'dias' => $active];
                    }
                }
                foreach ($found as $userId => $hours) {
                    $cases[] = self::case($day, $userId, $hours, $type, $daysOf[$type]);
                }
            }
            $hoursOfDay = [];
            foreach ($byDay[$day] ?? [] as ['usuario_id' => $userId, 'hora' => $hour]) {
                $hoursOfDay[$hour] = true;
                $userDays[$userId][$type][$hour] = ($userDays[$userId][$type][$hour] ?? 0) + 1;
            }
            foreach (array_keys($hoursOfDay) as $hour) {
                $activeDays[$type][$hour] = ($activeDays[$type][$hour] ?? 0) + 1;
            }
            // Un día entre semana sin nada es un festivo: no dice nada de sus horas.
            if ($type === 'fin' || $hoursOfDay !== []) {
                $daysOf[$type]++;
            }
        }

        return $cases;
    }

    /**
     * @param  non-empty-array<int, array{total: int, dias: int}>  $hours  por hora: sus registros y los días anteriores en que hubo actividad en ella
     */
    private static function case(string $day, int $userId, array $hours, string $type, int $days): CasoInusual
    {
        ksort($hours);
        $total = array_sum(array_column($hours, 'total'));
        $operations = number_format($total).($total === 1 ? ' operación' : ' operaciones');
        $most = max(array_column($hours, 'dias'));
        $one = count($hours) === 1;
        $dayType = $type === 'fin' ? 'días de fin de semana' : 'días hábiles';

        return new CasoInusual(
            $day,
            $day,
            [$userId],
            $operations,
            match (true) {
                $most === 0 => "Ningún día de {$days}",
                $one => "{$most} de {$days} días",
                default => "Hasta {$most} de {$days} días",
            },
            "Registró {$operations} ".($type === 'fin' ? 'un fin de semana' : 'un día hábil').', '.self::ranges(array_keys($hours)).'. '.match (true) {
                $most === 0 => 'Nadie había registrado nada '.($one ? 'a esa hora' : 'a esas horas')." en los {$days} {$dayType} anteriores.",
                $one => "En toda la entidad, a esa hora solo hubo actividad en {$most} de los {$days} {$dayType} anteriores.",
                default => "En toda la entidad, a cada una de esas horas solo hubo actividad en {$most} o menos de los {$days} {$dayType} anteriores.",
            },
            ['usuario_id' => $userId, 'horas' => implode(',', array_keys($hours))],
        );
    }

    /**
     * Las horas seguidas, juntas: "de 14:00 a 15:59 y de 19:00 a 22:59".
     *
     * @param  non-empty-list<int>  $hours  en orden
     */
    private static function ranges(array $hours): string
    {
        $ranges = [];
        foreach ($hours as $hour) {
            $last = array_key_last($ranges);
            if ($last !== null && $ranges[$last][1] === $hour - 1) {
                $ranges[$last][1] = $hour;
            } else {
                $ranges[] = [$hour, $hour];
            }
        }
        $texts = array_map(static fn (array $range): string => sprintf('de %02d:00 a %02d:59', ...$range), $ranges);
        $end = array_pop($texts);

        return $texts === [] ? $end : implode(', ', $texts).' y '.$end;
    }

    /**
     * @param  list<array{usuario_id: int, dia: string, hora: int, total: int}>  $rows
     * @return array<string, list<array{usuario_id: int, dia: string, hora: int, total: int}>>
     */
    private static function byDay(array $rows): array
    {
        $days = [];
        foreach ($rows as $row) {
            $days[$row['dia']][] = $row;
        }

        return $days;
    }
}
