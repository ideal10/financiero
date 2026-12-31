<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

use DateTimeImmutable;

/**
 * Los días en que un usuario registró muchas más operaciones de las que se
 * esperaban de él en esa fecha. Nunca se compara con otro usuario: cada función
 * registra cantidades distintas.
 *
 * Lo esperado tiene dos partes. Una es lo que suele hacer cada mes por esos días,
 * función por función (CicloMensual). La otra es lo demás, comparado con lo demás
 * de sus días anteriores: de todos, de los de la misma época del mes y de los de
 * su tipo, hábil o fin de semana, y vale el límite más alto. Así la nómina de fin
 * de mes no se señala, pero sí el doble de ella, u otra cosa grande hecha el
 * mismo día.
 *
 * Solo cuentan los días con actividad, así que las ausencias no bajan lo
 * habitual.
 */
final readonly class VolumenInusual
{
    /** Los días anteriores con actividad que hacen falta para saber qué es habitual en alguien. */
    public const int MIN_DAYS = 20;

    /** Por debajo no se señala, aunque sea mucho para quien casi no registra. */
    public const int MIN_OPERATIONS = 20;

    /** Los días parecidos (misma época del mes, o fin de semana) que hacen falta para compararse con ellos. */
    private const int MIN_SIMILAR_DAYS = 10;

    /** Desde cuántas operaciones de un ciclo se nombra su función al explicar un caso. */
    private const int MIN_TO_NAME = 5;

    /**
     * @param  list<array{usuario_id: int, dia: string, funcion: string, total: int}>  $rows  por día, con todo el historial
     * @param  string  $since  desde qué día es comparable el volumen, en Y-m-d; lo anterior solo cuenta para los ciclos de cada función
     * @param  string  $from  desde qué día se señala, en Y-m-d
     * @return list<CasoInusual>
     */
    public static function find(array $rows, string $since, string $from): array
    {
        $cases = [];
        $history = [];
        $byFunction = [];
        foreach (self::byDay($rows) as ['usuario_id' => $userId, 'dia' => $day, 'funciones' => $functions]) {
            $cycles = [];
            foreach ($functions as $key => ['total' => $total]) {
                $cycles[$key] = min($total, CicloMensual::usual($byFunction[$userId][$key] ?? [], $day));
                $byFunction[$userId][$key][CicloMensual::number($day)] = $total;
            }
            if ($day < $since) {
                continue;
            }
            $total = array_sum(array_column($functions, 'total'));
            $explained = array_sum($cycles);
            $past = $history[$userId] ?? [];
            if ($day >= $from && $total >= self::MIN_OPERATIONS && count($past) >= self::MIN_DAYS) {
                $threshold = $explained + self::limit($past, $day);
                if ($total > $threshold) {
                    $cases[] = self::case($userId, $day, $total, $threshold, LimiteHabitual::of(array_column($past, 'total'))->usual, $functions, $cycles);
                }
            }
            $history[$userId][] = ['dia' => $day, 'total' => $total, 'resto' => $total - $explained];
        }

        return $cases;
    }

    /**
     * Los que tienen actividad desde $from, pero ningún día con historial suficiente para compararlo.
     *
     * @param  list<array{usuario_id: int, dia: string, ...}>  $rows  por día
     * @return list<int>
     */
    public static function withoutHistory(array $rows, string $since, string $from): array
    {
        $days = [];
        $evaluable = [];
        foreach ($rows as ['usuario_id' => $userId, 'dia' => $day]) {
            if ($day < $since) {
                continue;
            }
            $days[$userId][$day] = true;
            if ($day >= $from) {
                $evaluable[$userId] = ($evaluable[$userId] ?? false) || count($days[$userId]) > self::MIN_DAYS;
            }
        }

        return array_keys(array_filter($evaluable, static fn (bool $any): bool => ! $any));
    }

    /**
     * Hasta dónde llega lo normal en lo que no es de un ciclo.
     *
     * @param  non-empty-list<array{dia: string, total: int, resto: int}>  $past
     */
    private static function limit(array $past, string $day): float
    {
        $weekend = self::isWeekend($day);
        $limits = [LimiteHabitual::of(array_column($past, 'resto'))->limit];
        foreach ([
            static fn (array $other): bool => CicloMensual::sameTime($other['dia'], $day),
            static fn (array $other): bool => self::isWeekend($other['dia']) === $weekend,
        ] as $isSimilar) {
            $similar = array_column(array_filter($past, $isSimilar), 'resto');
            if (count($similar) >= self::MIN_SIMILAR_DAYS) {
                $limits[] = LimiteHabitual::of($similar)->limit;
            }
        }

        return max($limits);
    }

    /**
     * @param  non-empty-array<string, array{nombre: string, total: int}>  $functions
     * @param  array<string, int>  $cycles  lo que explica el ciclo de cada función
     */
    private static function case(int $userId, string $day, int $total, float $threshold, float $usual, array $functions, array $cycles): CasoInusual
    {
        $typical = CasoInusual::typical($usual);
        arsort($cycles);
        $named = array_filter($cycles, static fn (int $operations): bool => $operations >= self::MIN_TO_NAME);
        $cycle = $named === [] ? '' : ', que ya incluye lo que suele hacer cada mes por esos días ('
            .implode(', ', array_map(static fn (int|string $key): string => self::name($functions[$key]['nombre']).': '.$named[$key], array_keys($named))).')';
        uasort($functions, static fn (array $one, array $other): int => $other['total'] <=> $one['total']);
        $main = $functions[array_key_first($functions)];

        return new CasoInusual(
            $day,
            $day,
            [$userId],
            number_format($total).' operaciones',
            $typical.' al día',
            'Registró '.number_format($total)." operaciones, cuando en un día típico suyo registra {$typical}. Superó el umbral esperado para esa fecha, de "
                .number_format(floor($threshold)).$cycle.'. '.(count($functions) === 1 ? 'Todas son de ' : 'La mayor parte es de ').self::name($main['nombre'])
                .(count($functions) === 1 ? '.' : " ({$main['total']})."),
            ['usuario_id' => $userId],
        );
    }

    private static function name(string $function): string
    {
        return $function === '' ? 'una función sin nombre' : $function;
    }

    private static function isWeekend(string $day): bool
    {
        return (new DateTimeImmutable($day))->format('N') > '5';
    }

    /**
     * Lo de cada usuario en cada día. Mayúsculas y tildes no separan una función
     * en dos, igual que en los filtros.
     *
     * @param  list<array{usuario_id: int, dia: string, funcion: string, total: int}>  $rows
     * @return array<string, array{usuario_id: int, dia: string, funciones: non-empty-array<string, array{nombre: string, total: int}>}>
     */
    private static function byDay(array $rows): array
    {
        $days = [];
        foreach ($rows as ['usuario_id' => $userId, 'dia' => $day, 'funcion' => $function, 'total' => $total]) {
            $days["{$day}|{$userId}"] ??= ['usuario_id' => $userId, 'dia' => $day, 'funciones' => []];
            $functions = &$days["{$day}|{$userId}"]['funciones'];
            $key = AuditoriaRepository::folded($function);
            $functions[$key] = ['nombre' => $function, 'total' => ($functions[$key]['total'] ?? 0) + $total];
            unset($functions);
        }

        return $days;
    }
}
