<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Chip;

use DateTimeImmutable;
use Modules\Contabilidad\Chip\EntidadChip;
use Modules\Contabilidad\Chip\InvalidChip;
use Modules\Contabilidad\Chip\RangoChip;
use Modules\Contabilidad\Chip\Razonabilidad\RazonabilidadCalculator;
use Modules\Contabilidad\Chip\Saldos;
use Modules\Contabilidad\Chip\SaldosMovimientos\ArchivoSaldosMovimientos;
use Modules\Contabilidad\Chip\SaldosMovimientos\Clasificacion;
use Modules\Contabilidad\Chip\SaldosMovimientos\SaldosMovimientosCalculator;
use Modules\Contabilidad\Chip\SaldosMovimientos\SaldosMovimientosResult;
use Modules\Contabilidad\Chip\ValidarSaldos\ValidarSaldosCalculator;
use Modules\Contabilidad\VariacionesRelativas\PeriodoChip;
use PHPUnit\Framework\TestCase;

final class BalanceChipTest extends TestCase
{
    use InformesChipDatabase;

    public function test_range_uses_day_31_and_the_quarter_before(): void
    {
        $range = self::secondQuarter();

        $this->assertSame(['2025-04-01', '2025-06-31', '2025-03-31'], [$range->from(), $range->to(), $range->dayBefore()]);
        $this->assertSame(['quarter' => 1, 'year' => 2025], $range->previousQuarter());
        $this->assertSame(['quarter' => 4, 'year' => 2024], (new RangoChip(2025, new PeriodoChip(1, '10103', 'Ene-Mar')))->previousQuarter());
        $this->assertSame('2024-06-30', $range->previousYear()->lastDay());
        $this->assertFalse((new RangoChip(2018, new PeriodoChip(1, '10103', 'Ene-Mar')))->hasHistory());
    }

    public function test_roll_up_adds_a_short_account_into_itself(): void
    {
        $balances = new Saldos(['value']);
        $balances->add('11', 'value', 5);
        $balances->add('111005', 'value', 3);
        $balances->rollUp([1, 2]);

        $this->assertEquals(['11' => 13, '111005' => 3, '1' => 8], array_combine(array_column($balances->rows(), 'account'), array_map(static fn (array $row) => $row['amounts']['value'], $balances->rows())));
    }

    public function test_balance_adds_the_network_and_keeps_each_query_s_exclusions(): void
    {
        $db = $this->chipDatabase();
        $this->account('111005', 'Cuenta corriente');
        $this->account('240101', 'Proveedores', 'CREDITO');
        $this->movement(102, '2018-01-01', '111005', 100);
        $this->movement(102, '2018-01-01', '111005', 7000, 0, '07');
        $this->movement(5, '2024-05-01', '111005', 10);
        $this->movement(5, '2025-05-01', '111005', 20, 0, '07');
        /* Type 13 is left out of the period, not of the history. */
        $this->movement(13, '2025-05-01', '111005', 900);
        $this->movement(13, '2024-01-01', '111005', 1);
        $this->movement(5, '2025-05-02', '240101', 0, 30);

        $result = (new SaldosMovimientosCalculator($db, $this->network(2)))->calculate(self::secondQuarter());

        $rows = array_combine(array_column($result->lines, 'account'), $result->lines);
        $this->assertSame(['1', '11', '1110', '111005', '2', '24', '2401', '240101'], array_column($result->lines, 'account'));
        $this->assertEquals([222, 40, 0, 262], [$rows['111005']->opening, $rows['111005']->debits, $rows['111005']->credits, $rows['111005']->closing]);
        $this->assertEquals(['opening' => 222, 'debits' => 40, 'credits' => 60, 'closing' => 202], $result->totals);
    }

    public function test_classification_replaces_the_period_and_is_audited(): void
    {
        $db = $this->chipDatabase();
        $this->account('111005', 'Cuenta corriente');
        $this->account('160501', 'Terrenos');
        $this->movement(5, '2025-05-01', '111005', 100.555);
        $this->movement(5, '2025-05-01', '160501', 50);
        $db->table('chipcarga_det')->insert(['entidad' => 'otra', 'vigencia' => '2025', 'periodo' => '10406', 'cuenta' => '999999', 'saldoinicial' => 1, 'debitos' => 0, 'creditos' => 0, 'saldofinal' => 1, 'saldofincte' => '', 'saldofincteno' => '', 'id_entidad' => '']);
        $range = self::secondQuarter();
        $save = new Clasificacion($db);
        $balance = (new SaldosMovimientosCalculator($db, $this->network()))->calculate($range);

        $result = $save->save($range, $balance, EntidadChip::current($db), new DateTimeImmutable('2026-01-01'), self::auditContext());

        $this->assertSame(['previous' => 1, 'inserted' => 7, 'rejected' => 0], $result);
        $this->assertSame(1, $db->table('chipcarga_cab')->count());
        $this->assertNotContains('999999', array_column($save->saved($range), 'account'));
        $this->assertStringContainsString('999999', (string) $db->table('auditoria')->value('detalle'));

        $save->save($range, $balance, EntidadChip::current($db), new DateTimeImmutable('2026-01-02'), self::auditContext());
        $this->assertSame(7, $db->table('chipcarga_det')->count());
    }

    public function test_an_empty_balance_is_not_saved(): void
    {
        $db = $this->chipDatabase();

        $this->expectException(InvalidChip::class);
        (new Clasificacion($db))->save(self::secondQuarter(), SaldosMovimientosResult::of([], 6), EntidadChip::current($db), new DateTimeImmutable(), self::auditContext());
    }

    public function test_current_and_not_current_accounts(): void
    {
        $this->assertTrue(Clasificacion::isCurrent('111005'));
        $this->assertTrue(Clasificacion::isCurrent('240101'));
        foreach (['160501', '270101', '310101', '990505', '197005'] as $account) {
            $this->assertFalse(Clasificacion::isCurrent($account), $account);
        }
    }

    public function test_files_keep_the_legacy_bytes_and_chip_signs(): void
    {
        $saved = [
            ['account' => '11', 'opening' => '1', 'debits' => '1', 'credits' => '0', 'closing' => '2'],
            ['account' => '111005', 'opening' => '100.555', 'debits' => '10', 'credits' => '0.5', 'closing' => '110.055'],
            ['account' => '240101', 'opening' => '-30', 'debits' => '0', 'credits' => '5', 'closing' => '-35'],
            ['account' => '310101', 'opening' => '0', 'debits' => '0', 'credits' => '0', 'closing' => '0'],
        ];
        $entity = new EntidadChip('800', 'Alcaldía', '210000000');
        $files = new ArchivoSaldosMovimientos(self::secondQuarter(), $entity, $saved, true);

        $this->assertSame(
            "S;210000000;10406;2025;CGN2015_001_SALDOS_Y_MOVIMIENTOS_CONVERGENCIA\r\n"
            ."D;1.1.10.05;100.56;10;0.5;110.06;110.06;0\r\n"
            ."D;2.4.01.01;30;0;5;35;35;0\r\n"
            ."D;3.1.01.01;0;0;0;0;0;0\r\n",
            $files->csv(),
        );
        $this->assertSame(str_replace(';', "\t", $files->csv()), $files->txt());
        $this->assertSame('adminchip-10406.csv', $files->csvName('admin'));
        $this->assertStringContainsString('D;2.4.01.01;-30;0;5;-35;-35;0', (new ArchivoSaldosMovimientos(self::secondQuarter(), $entity, $saved, false))->csv());
    }

    public function test_razonabilidad_flags_balances_against_their_nature(): void
    {
        $db = $this->chipDatabase();
        $this->account('111005', 'Cuenta corriente');
        $this->account('240101', 'Proveedores', 'CREDITO');
        $this->movement(5, '2025-05-01', '111005', 0, 10);
        /* The centres of other entities count here. */
        $this->movement(102, '2018-01-01', '240101', 40, 0, '07');
        $this->loaded('111005 ', '12.5 ', 1, 2025);

        $lines = (new RazonabilidadCalculator($db, $this->network()))->calculate(self::secondQuarter());

        $rows = array_combine(array_column($lines, 'account'), $lines);
        $this->assertTrue($rows['111005']->needsReview);
        $this->assertSame(12.5, $rows['111005']->chip);
        $this->assertTrue($rows['240101']->needsReview);
        $this->assertFalse($rows['11']->needsReview);
    }

    public function test_validar_saldos_compares_with_the_loaded_quarter(): void
    {
        $db = $this->chipDatabase();
        $this->account('111005', 'Cuenta corriente');
        $this->account('240101', 'Proveedores', 'CREDITO');
        $this->movement(102, '2018-01-01', '111005', 100);
        $this->movement(102, '2018-01-01', '240101', 0, 60);
        $this->loaded('111005 ', '80 ', 1, 2025);
        $this->loaded('240101', '60', 1, 2025);

        $result = (new ValidarSaldosCalculator($db, $this->network()))->calculate(self::secondQuarter());

        $rows = [];
        foreach ($result->lines as $line) {
            $rows[rtrim($line->account)] = $line;
        }
        /* The loaded code, with its trailing space, names the row the vouchers add to. */
        $this->assertSame('111005 ', $rows['111005']->account);
        $this->assertEquals([100, 80, 20, true], [$rows['111005']->opening, $rows['111005']->chip, $rows['111005']->difference, $rows['111005']->differs]);
        /* A credit account: the CHIP shows without sign; opposite signs are added for the difference. */
        $this->assertEquals([-60, 60, 0], [$rows['240101']->opening, $rows['240101']->chip, $rows['240101']->difference]);
        /* The empty account of the legacy array stays. */
        $this->assertArrayHasKey('', $rows);
        $this->assertEquals(40, $result->totalOpening);
    }
}
