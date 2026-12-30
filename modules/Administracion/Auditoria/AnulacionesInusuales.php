<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

use DateTimeImmutable;

/**
 * Las concentraciones de anulaciones: el día de un usuario que anuló más de lo
 * suyo, o la semana en que se anuló más de lo usual entre todos.
 *
 * El día debe superar también su proporción: quien hizo el doble de operaciones
 * puede anular el doble sin que sea raro. La semana no cuenta los días ya
 * señalados, para no repetir la misma alerta.
 */
final readonly class AnulacionesInusuales
{
    public const int MIN_PER_DAY = 5;

    private const int MIN_PER_WEEK = 10;

    private const int MIN_WEEKS = 8;

    /**
     * @param  list<array{usuario_id: int, dia: string, total: int, anuladas: int}>  $days  en orden, con el historial anterior a $from
     * @param  string  $from  desde qué día se señala, en Y-m-d
     * @param  bool  $weeks  si también se comparan las semanas; no con un solo usuario
     * @return list<CasoInusual>
     */
    public static function find(array $days, string $from, bool $weeks): array
    {
        $cases = [];
        $history = [];
        $flagged = [];
        foreach ($days as $i => ['usuario_id' => $userId, 'dia' => $day, 'total' => $total, 'anuladas' => $annulled]) {
            $past = $history[$userId] ?? ['total' => 0, 'anuladas' => []];
            if ($day >= $from && $annulled >= self::MIN_PER_DAY && count($past['anuladas']) >= VolumenInusual::MIN_DAYS) {
                $usual = LimiteHabitual::of($past['anuladas']);
                $share = array_sum($past['anuladas']) / $past['total'];
                if ($annulled > $usual->limit && $annulled / $total >= 2 * $share) {
                    $flagged[$i] = true;
                    $cases[] = new CasoInusual(
                        $day,
                        $day,
                        [$userId],
                        number_format($annulled).' anulaciones',
                        self::percentage($share).' de sus operaciones',
                        'Anuló el '.self::percentage($annulled / $total).' de lo que registró ese día y superó su límite habitual de '.CasoInusual::number(floor($usual->limit)).' anulaciones diarias.',
                        ['usuario_id' => $userId, 'accion' => 'anular'],
                    );
                }
            }
            $history[$userId]['total'] = $past['total'] + $total;
            $history[$userId]['anuladas'] = [...$past['anuladas'], $annulled];
        }

        return $weeks ? [...$cases, ...self::weeks($days, $from, $flagged)] : $cases;
    }

    /**
     * @param  list<array{usuario_id: int, dia: string, total: int, anuladas: int}>  $days
     * @param  array<int, true>  $flagged  las posiciones de $days ya señaladas
     * @return list<CasoInusual>
     */
    private static function weeks(array $days, string $from, array $flagged): array
    {
        $weeks = [];
        foreach ($days as $i => ['dia' => $day, 'anuladas' => $annulled]) {
            $monday = (new DateTimeImmutable($day))->modify('monday this week')->format('Y-m-d');
            $weeks[$monday] ??= ['total' => 0, 'dentro' => 0, 'dias' => []];
            $weeks[$monday]['total'] += $annulled;
            if ($day >= $from) {
                $weeks[$monday]['dentro'] += isset($flagged[$i]) ? 0 : $annulled;
                $weeks[$monday]['dias'][] = $day;
            }
        }

        $cases = [];
        $past = [];
        foreach ($weeks as ['total' => $total, 'dentro' => $inside, 'dias' => $inRange]) {
            if ($inside >= self::MIN_PER_WEEK && count($past) >= self::MIN_WEEKS) {
                $usual = LimiteHabitual::of($past);
                if ($inside > $usual->limit) {
                    $cases[] = new CasoInusual(
                        $inRange[0],
                        $inRange[count($inRange) - 1],
                        [],
                        number_format($inside).' anulaciones',
                        CasoInusual::number($usual->usual).' a la semana',
                        'Entre todos se superó el límite habitual de '.CasoInusual::number(floor($usual->limit)).' anulaciones semanales, según las '.count($past).' semanas anteriores.',
                        ['accion' => 'anular'],
                    );
                }
            }
            $past[] = $total;
        }

        return $cases;
    }

    private static function percentage(float $share): string
    {
        return round($share * 100).'%';
    }
}
