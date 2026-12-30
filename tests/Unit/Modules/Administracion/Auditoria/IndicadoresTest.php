<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Auditoria;

use DateTimeImmutable;
use Modules\Administracion\Auditoria\AnulacionesInusuales;
use Modules\Administracion\Auditoria\CasoInusual;
use Modules\Administracion\Auditoria\CicloMensual;
use Modules\Administracion\Auditoria\EdicionesRepetidas;
use Modules\Administracion\Auditoria\HorarioPocoFrecuente;
use Modules\Administracion\Auditoria\LimiteHabitual;
use Modules\Administracion\Auditoria\VolumenInusual;
use PHPUnit\Framework\TestCase;

/**
 * Los criterios de los cuatro indicadores de actividad inusual, sin base de datos.
 */
final class IndicadoresTest extends TestCase
{
    public function test_a_few_huge_days_do_not_raise_the_limit(): void
    {
        $usual = LimiteHabitual::of([10, 10, 12, 12, 14, 14, 500]);

        $this->assertSame(12.0, $usual->usual);
        $this->assertSame(23.0, $usual->limit);
    }

    public function test_equal_days_still_leave_some_margin(): void
    {
        $this->assertSame(8.0, LimiteHabitual::of([5, 5, 5, 5])->limit);
    }

    public function test_the_volume_is_compared_with_the_same_user_only(): void
    {
        $rows = [...self::workDays(1, 30, 5), ...self::workDays(2, 30, 60)];
        $rows[] = self::work(1, '2026-07-15', 60);
        $rows[] = self::work(2, '2026-07-15', 60);

        $cases = self::volume($rows, '2026-05-15');

        $this->assertSame([['2026-07-15', [1], '60 operaciones', 'unas 5 al día']], self::summary($cases));
        $this->assertSame(['usuario_id' => 1], $cases[0]->filters);
        $this->assertSame(
            'Registró 60 operaciones, cuando en un día típico suyo registra unas 5. Superó el umbral esperado para esa fecha, de 13, '
                .'que ya incluye lo que suele hacer cada mes por esos días (Recaudo: 5). Todas son de Recaudo.',
            $cases[0]->reason,
        );
    }

    public function test_the_days_before_the_range_are_history_and_are_not_flagged(): void
    {
        $rows = [...self::workDays(1, 30, 5), self::work(1, '2026-07-15', 60), self::work(1, '2026-07-16', 70)];

        $this->assertSame(['2026-07-16'], array_column(self::volume($rows, '2026-07-16'), 'from'));
    }

    public function test_a_user_without_enough_history_is_reported_instead_of_flagged(): void
    {
        $rows = [...self::workDays(1, 19, 5), self::work(1, '2026-07-15', 200), ...self::workDays(2, 25, 5)];

        $this->assertSame([], self::volume($rows, '2026-05-15'));
        $this->assertSame([1], VolumenInusual::withoutHistory($rows, '2026-05-15', '2026-05-15'));
        $this->assertSame([], VolumenInusual::withoutHistory([...$rows, self::work(1, '2026-07-16', 5)], '2026-05-15', '2026-07-16'));
        $this->assertSame([1], VolumenInusual::withoutHistory([...$rows, self::work(1, '2026-07-16', 5)], '2026-05-20', '2026-07-16'), 'only the comparable days count');
    }

    public function test_few_operations_are_never_an_unusual_volume(): void
    {
        $this->assertSame([], self::volume([...self::workDays(1, 30, 1), self::work(1, '2026-07-15', 19)], '2026-05-15'));
    }

    public function test_what_a_user_does_every_month_is_usual_although_its_date_moves(): void
    {
        $payroll = self::monthlyWork();

        $this->assertSame([], self::volume([...$payroll, self::work(1, '2026-08-20', 52, 'Nomina')], '2026-07-01'));
    }

    public function test_an_extraordinary_increase_is_flagged_in_the_middle_of_its_cycle(): void
    {
        $cases = self::volume([...self::monthlyWork(), self::work(1, '2026-08-20', 120, 'Nomina')], '2026-07-01');

        $this->assertSame(['2026-08-20'], array_column($cases, 'from'));
        $this->assertStringContainsString('(Nomina: 50)', $cases[0]->reason);
    }

    public function test_the_cycle_of_a_function_does_not_hide_another_one(): void
    {
        $cases = self::volume([...self::monthlyWork(), self::work(1, '2026-08-20', 50, 'Nomina'), self::work(1, '2026-08-20', 60, 'Contratos')], '2026-07-01');

        $this->assertSame(['2026-08-20'], array_column($cases, 'from'));
        $this->assertStringContainsString('La mayor parte es de Contratos (60).', $cases[0]->reason);
        $this->assertCount(1, self::volume([...self::monthlyWork(), self::work(1, '2026-08-12', 50, 'Nomina')], '2026-07-01'), 'nor at another time of the month');
    }

    public function test_the_months_before_the_comparable_volume_count_for_the_cycle_only(): void
    {
        $rows = [self::work(1, '2026-03-14', 50, 'Nomina'), self::work(1, '2026-04-16', 50, 'Nomina'), self::work(1, '2026-05-14', 50, 'Nomina'), ...self::workDays(1, 25, 5)];

        $this->assertSame([], self::volume([...$rows, self::work(1, '2026-06-15', 50, 'Nomina')], '2026-05-15'));
        $this->assertSame([], self::volume([...array_slice($rows, 0, 22), self::work(1, '2026-06-15', 200, 'Nomina')], '2026-05-15'), 'nineteen comparable days');
    }

    public function test_a_month_closing_is_compared_with_the_other_closings(): void
    {
        $rows = [];
        for ($date = new DateTimeImmutable('2026-05-15'); $date < new DateTimeImmutable('2026-08-10'); $date = $date->modify('+1 day')) {
            $number = (int) $date->format('j');
            // Cada cierre es de una función distinta: lo que se repite es la época, no el proceso.
            $rows[] = self::work(1, $date->format('Y-m-d'), $number >= 25 || $number <= 5 ? 50 : 5, 'Proceso '.$date->format('W'));
        }

        $this->assertSame([], self::volume($rows, '2026-08-01'));
        $this->assertCount(1, self::volume([...$rows, self::work(1, '2026-08-15', 200)], '2026-08-10'));
    }

    public function test_a_cycle_needs_two_months_and_half_of_them(): void
    {
        $totals = static fn (array $days): array => array_combine(array_map(CicloMensual::number(...), array_keys($days)), $days);

        $this->assertSame(0, CicloMensual::usual([], '2026-08-20'));
        $this->assertSame(0, CicloMensual::usual($totals(['2026-07-22' => 50]), '2026-08-20'), 'one month');
        $this->assertSame(40, CicloMensual::usual($totals(['2026-06-24' => 40, '2026-07-16' => 90]), '2026-08-20'), 'what both reached');
        $this->assertSame(1, CicloMensual::usual($totals(['2026-04-20' => 1, '2026-06-10' => 1, '2026-07-20' => 90]), '2026-08-20'), 'not the single peak');
        $this->assertSame(30, CicloMensual::usual($totals(['2026-02-28' => 30, '2026-04-30' => 30]), '2026-05-31'), 'the last day of shorter months');
    }

    public function test_the_time_of_the_month_goes_around_the_closing(): void
    {
        $this->assertTrue(CicloMensual::sameTime('2026-06-30', '2026-08-02'));
        $this->assertFalse(CicloMensual::sameTime('2026-06-30', '2026-08-10'));
    }

    public function test_the_typical_quantity_is_never_a_false_decimal(): void
    {
        $this->assertSame(['1', 'unas 21', '3 o 4', '1 o 2'], array_map(CasoInusual::typical(...), [1.0, 21.0, 3.5, 1.5]));
    }

    public function test_the_annulments_must_exceed_the_limit_and_the_usual_share(): void
    {
        $history = self::days(1, 30, 10, annulled: 1);

        $cases = AnulacionesInusuales::find([...$history, self::day(1, '2026-07-15', 12, 6)], '2026-05-15', weeks: false);
        $this->assertSame([['2026-07-15', [1], '6 anulaciones', '10% de sus operaciones']], self::summary($cases));
        $this->assertSame(['usuario_id' => 1, 'accion' => 'anular'], $cases[0]->filters);

        $this->assertSame([], AnulacionesInusuales::find([...$history, self::day(1, '2026-07-15', 60, 6)], '2026-05-15', weeks: false), 'the usual share of a busier day');
        $this->assertSame([], AnulacionesInusuales::find([...$history, self::day(1, '2026-07-15', 4, 4)], '2026-05-15', weeks: false), 'too few');
    }

    public function test_a_week_is_flagged_only_for_what_no_day_already_explains(): void
    {
        $history = self::days(1, 70, 10, annulled: 0);
        // 27 a 31 de julio, de lunes a viernes.
        $spread = array_map(static fn (int $user): array => self::day($user, '2026-07-28', 10, 4), [11, 12, 13, 14]);
        $this->assertSame([['2026-07-28', [], '16 anulaciones', '0 a la semana']], self::summary(AnulacionesInusuales::find([...$history, ...$spread], '2026-07-27', weeks: true)));
        $this->assertSame([], AnulacionesInusuales::find([...$history, ...$spread], '2026-07-27', weeks: false));

        $oneUser = AnulacionesInusuales::find([...$history, self::day(1, '2026-07-28', 20, 16)], '2026-07-27', weeks: true);
        $this->assertSame([[1]], array_column($oneUser, 'userIds'), 'once, as the day of that user');
    }

    public function test_a_rare_hour_comes_from_the_history_and_is_one_case_per_user_and_day(): void
    {
        $all = self::officeHours('2026-05-15', '2026-07-15');
        $night = [
            ['usuario_id' => 7, 'dia' => '2026-07-15', 'hora' => 20, 'total' => 3],
            ['usuario_id' => 7, 'dia' => '2026-07-15', 'hora' => 21, 'total' => 2],
            ['usuario_id' => 7, 'dia' => '2026-07-15', 'hora' => 23, 'total' => 1],
        ];

        $cases = HorarioPocoFrecuente::find([...$all, ...$night], [...$all, ...$night], '2026-05-15');

        $this->assertSame([['2026-07-15', [7], '6 operaciones', 'Ningún día de 43']], self::summary($cases));
        $this->assertSame(
            'Registró 6 operaciones un día hábil, de 20:00 a 21:59 y de 23:00 a 23:59. Nadie había registrado nada a esas horas en los 43 días hábiles anteriores.',
            $cases[0]->reason,
        );
        $this->assertSame(['usuario_id' => 7, 'horas' => '20,21,23'], $cases[0]->filters);
        $this->assertSame([], HorarioPocoFrecuente::find([...$all, ...$night], $all, '2026-05-15'), 'only what the filters bring');
    }

    public function test_without_a_month_of_history_no_hour_is_rare(): void
    {
        $all = [...self::officeHours('2026-05-15', '2026-06-05'), ['usuario_id' => 7, 'dia' => '2026-06-05', 'hora' => 22, 'total' => 3]];

        $this->assertSame([], HorarioPocoFrecuente::find($all, $all, '2026-05-15'));
        $this->assertSame([], HorarioPocoFrecuente::find([], [], '2026-05-15'));
    }

    public function test_an_hour_the_user_already_worked_several_days_is_not_flagged_again(): void
    {
        $all = self::officeHours('2026-05-15', '2026-12-15');
        foreach (['2026-10-05', '2026-10-06', '2026-10-07', '2026-10-08'] as $day) {
            $all[] = ['usuario_id' => 7, 'dia' => $day, 'hora' => 21, 'total' => 1];
        }
        usort($all, static fn (array $one, array $other): int => $one['dia'] <=> $other['dia']);

        $cases = HorarioPocoFrecuente::find($all, $all, '2026-05-15');
        $this->assertSame(['2026-10-05', '2026-10-06', '2026-10-07'], array_column($cases, 'from'));
        $this->assertStringContainsString('En toda la entidad, a esa hora solo hubo actividad en 1 de los ', $cases[1]->reason);
        $this->assertStringStartsWith('1 de ', $cases[1]->usual);
    }

    public function test_the_edits_are_compared_with_those_of_their_function(): void
    {
        $edited = [];
        for ($i = 1; $i <= 12; $i++) {
            $edited[] = self::edits('Certificado', (string) $i, sprintf('2026-06-%02d', $i), 1);
            $edited[] = self::edits('Nomina', (string) $i, sprintf('2026-06-%02d', $i), 40);
        }
        $edited[] = self::edits('CERTIFICADO', '30', '2026-06-20', 8);
        $edited[] = self::edits('Nomina', '30', '2026-06-20', 41);

        $found = EdicionesRepetidas::find($edited, $edited, '');

        $this->assertSame([['2026-06-20', [3, 4], '8 ediciones en 1 h 15 min', '1 edición al día']], self::summary($found['casos']));
        $this->assertSame(
            'CERTIFICADO, consecutivo 30: se editó 8 veces en el día, cuando un registro típico de esa función recibe 1 edición. Superó el umbral esperado de 4.',
            $found['casos'][0]->reason,
        );
        $this->assertSame(['modulo' => 5, 'funcion' => 'CERTIFICADO', 'consecutivo' => '30', 'accion' => 'editar'], $found['casos'][0]->filters);
        $this->assertSame(10, $found['sin_historial'], 'the first ten records of Nomina, when there was not enough to compare them with');
    }

    public function test_a_reference_that_is_always_the_same_is_not_a_record(): void
    {
        $edited = [];
        for ($i = 1; $i <= 15; $i++) {
            $edited[] = self::edits('Tercero', '1', sprintf('2026-06-%02d', $i), $i === 15 ? 30 : 1);
        }

        $this->assertSame(['casos' => [], 'sin_historial' => 0], EdicionesRepetidas::find($edited, $edited, ''));
    }

    /**
     * @param  list<array{usuario_id: int, dia: string, funcion: string, total: int}>  $rows
     * @return list<CasoInusual>
     */
    private static function volume(array $rows, string $from): array
    {
        usort($rows, static fn (array $one, array $other): int => $one['dia'] <=> $other['dia']);

        return VolumenInusual::find($rows, '2026-05-15', $from);
    }

    /**
     * @return array{usuario_id: int, dia: string, funcion: string, total: int}
     */
    private static function work(int $user, string $day, int $total, string $function = 'Recaudo'): array
    {
        return ['usuario_id' => $user, 'dia' => $day, 'funcion' => $function, 'total' => $total];
    }

    /**
     * @return list<array{usuario_id: int, dia: string, funcion: string, total: int}>
     */
    private static function workDays(int $user, int $count, int $total): array
    {
        return array_map(static fn (array $day): array => self::work($user, $day['dia'], $day['total']), self::days($user, $count, $total));
    }

    /**
     * Unas pocas operaciones cada día y, una vez al mes, una nómina de 50 en una fecha que se mueve.
     *
     * @return list<array{usuario_id: int, dia: string, funcion: string, total: int}>
     */
    private static function monthlyWork(): array
    {
        return [
            ...self::workDays(1, 90, 5),
            self::work(1, '2026-05-26', 50, 'Nomina'),
            self::work(1, '2026-06-24', 50, 'Nomina'),
            self::work(1, '2026-07-23', 50, 'Nomina'),
        ];
    }

    /**
     * @return array{usuario_id: int, dia: string, total: int, anuladas: int}
     */
    private static function day(int $user, string $day, int $total, int $annulled = 0): array
    {
        return ['usuario_id' => $user, 'dia' => $day, 'total' => $total, 'anuladas' => $annulled];
    }

    /**
     * Días seguidos iguales, desde el 15 de mayo.
     *
     * @return list<array{usuario_id: int, dia: string, total: int, anuladas: int}>
     */
    private static function days(int $user, int $count, int $total, int $annulled = 0): array
    {
        return array_map(
            static fn (int $i): array => self::day($user, (new DateTimeImmutable('2026-05-15'))->modify("+{$i} days")->format('Y-m-d'), $total, $annulled),
            range(0, $count - 1),
        );
    }

    /**
     * Un usuario que trabaja a las 9 y a las 15, de lunes a viernes.
     *
     * @return list<array{usuario_id: int, dia: string, hora: int, total: int}>
     */
    private static function officeHours(string $from, string $to): array
    {
        $rows = [];
        for ($date = new DateTimeImmutable($from); $date <= new DateTimeImmutable($to); $date = $date->modify('+1 day')) {
            if ($date->format('N') <= '5') {
                foreach ([9, 15] as $hour) {
                    $rows[] = ['usuario_id' => 1, 'dia' => $date->format('Y-m-d'), 'hora' => $hour, 'total' => 4];
                }
            }
        }

        return $rows;
    }

    /**
     * @return array{modulo_id: int, funcion: string, consecutivo: string, dia: string, total: int, minutos: int, usuarios: list<int>}
     */
    private static function edits(string $function, string $reference, string $day, int $total): array
    {
        return ['modulo_id' => 5, 'funcion' => $function, 'consecutivo' => $reference, 'dia' => $day, 'total' => $total, 'minutos' => 75, 'usuarios' => [3, 4]];
    }

    /**
     * @param  list<CasoInusual>  $cases
     * @return list<array{string, list<int>, string, string}>
     */
    private static function summary(array $cases): array
    {
        return array_map(static fn (CasoInusual $case): array => [$case->from, $case->userIds, $case->found, $case->usual], $cases);
    }
}
