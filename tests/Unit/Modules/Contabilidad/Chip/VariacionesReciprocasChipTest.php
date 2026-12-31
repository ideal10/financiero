<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Chip;

use DateTimeImmutable;
use Modules\Contabilidad\Chip\EntidadChip;
use Modules\Contabilidad\Chip\RangoChip;
use Modules\Contabilidad\Chip\Reciprocas\ArchivoReciprocas;
use Modules\Contabilidad\Chip\Reciprocas\ReciprocasCalculator;
use Modules\Contabilidad\Chip\VariacionesTrimestrales\ArchivoVariaciones;
use Modules\Contabilidad\Chip\VariacionesTrimestrales\Notas;
use Modules\Contabilidad\Chip\VariacionesTrimestrales\VariacionesCalculator;
use Modules\Contabilidad\Chip\VariacionesTrimestrales\VariacionesSpreadsheet;
use PHPUnit\Framework\TestCase;

final class VariacionesReciprocasChipTest extends TestCase
{
    use InformesChipDatabase;

    public function test_variations_compare_with_the_loaded_quarter_of_the_year_before(): void
    {
        $db = $this->chipDatabase();
        $this->account('111005', 'Cuenta corriente');
        $this->account('240101', 'Proveedores', 'CREDITO');
        $this->account('310902', 'Déficit');
        $this->movement(5, '2025-05-01', '111005', 150);
        $this->movement(5, '2025-05-01', '240101', 0, 40);
        $this->movement(5, '2025-05-01', '310902', 0, 10);
        /* Vouchers of the year before only decide which accounts show. */
        $this->movement(5, '2024-05-01', '111005', 999);
        $this->loaded('111005', '100', 2, 2024);

        $result = (new VariacionesCalculator($db, $this->network()))->calculate(self::secondQuarter());

        $rows = array_combine(array_column($result->lines, 'account'), $result->lines);
        $this->assertEquals([100, 1149, 1049, 1049, true], [$rows['111005']->previous, $rows['111005']->current, $rows['111005']->variation, $rows['111005']->percentage, $rows['111005']->isSignificant]);
        $this->assertEquals(40, $rows['240101']->current);
        $this->assertEquals(10, $rows['310902']->current);
        /* Without a previous balance PHP 8 stopped the legacy page; now there is no percentage. */
        $this->assertNull($rows['240101']->percentage);
        $this->assertTrue($rows['240101']->isSignificant);

        /* The Excel has the figures of the screen. */
        $sheet = (new VariacionesSpreadsheet($result))->build()->getActiveSheet();
        $row = array_search('111005', array_column($result->lines, 'account'), true) + 3;
        $this->assertEquals([1049, 1049], [$sheet->getCell("E{$row}")->getValue(), $sheet->getCell("F{$row}")->getValue()]);
    }

    public function test_variations_list_an_account_missing_from_the_chart_that_moved_in_one_year(): void
    {
        $db = $this->chipDatabase();
        $this->movement(5, '2025-05-01', '371005', 8);

        $result = (new VariacionesCalculator($db, $this->network()))->calculate(self::secondQuarter());

        $this->assertSame(['3', '37', '3710', '371005'], array_column($result->lines, 'account'));
    }

    public function test_variations_add_each_earlier_movement_once(): void
    {
        $db = $this->chipDatabase();
        $this->account('111005', 'Cuenta corriente');
        /* One amount per stretch, so any left out or counted twice shows. */
        $this->movement(102, '2017-12-31', '111005', 1);
        $this->movement(5, '2017-12-31', '111005', 10);
        $this->movement(5, '2018-01-01', '111005', 100);
        $this->movement(5, '2024-03-31', '111005', 1000);
        $this->movement(5, '2024-04-01', '111005', 10000);
        $this->movement(5, '2025-03-31', '111005', 100000);
        $this->movement(5, '2025-04-01', '111005', 1000000);
        $this->movement(5, '2025-07-01', '111005', 10000000);
        $current = function (int $year) use ($db): float {
            $lines = (new VariacionesCalculator($db, $this->network()))->calculate(new RangoChip($year, self::secondQuarter()->period))->lines;

            return array_column($lines, 'current', 'account')['111005'];
        };

        $this->assertSame(1111101.0, $current(2025));
        $this->assertSame(11101.0, $current(2024));
        /* The year before 2018 has no earlier movements to share. */
        $this->assertSame(101.0, $current(2018));
    }

    public function test_notes_are_saved_with_audit_and_make_the_files(): void
    {
        $db = $this->chipDatabase();
        $notas = new Notas($db);
        $range = self::secondQuarter();

        $notas->save($range, '111005', 'Ingresó el SGP', 1049.5, 'admin', new DateTimeImmutable(), self::auditContext());

        $this->assertSame('Ingresó el SGP', $notas->find($range, '111005'));
        $files = new ArchivoVariaciones($range, new EntidadChip('800', 'Alcaldía', '210000000'), $notas->ofPeriod($range));
        $this->assertSame(
            "S;210000000;10406;2025;CGN2016C01_VARIACIONES_TRIMESTRALES_SIGNIFICATIVAS\r\nD;1.1.10.05;Ingresó el SGP;1049.5\r\n",
            $files->csv(),
        );
        $this->assertSame(str_replace(';', "\t", $files->csv()), $files->txt());
        $this->assertSame('adminVARIACIONES-TRIMESTRALES-10406.csv', $files->csvName('admin'));

        $notas->clear($range, '111005', self::auditContext());

        $this->assertNull($notas->find($range, '111005'));
        $this->assertSame(['crear', 'eliminar'], $db->table('auditoria')->orderBy('accion')->pluck('accion')->all());
    }

    public function test_reciprocals_add_each_detail_account_once(): void
    {
        $db = $this->chipDatabase();
        $this->account('111005', 'Cuenta corriente');
        $this->account('240101', 'Proveedores', 'CREDITO');
        $db->table('ccpet_chip')->insert([['codigo' => '11100000', 'nit' => '899:1'], ['codigo' => '22200000', 'nit' => '900']]);
        $db->table('cuentasreciprocas')->insert([
            ['cuenta' => 111005, 'tercero' => '11100000', 'valor' => 50, 'estado' => 'S'],
            ['cuenta' => 240101, 'tercero' => '22200000', 'valor' => 0, 'estado' => 'S'],
        ]);
        $this->movement(5, '2025-05-01', '240101', 0, 7, '01', '900');
        $this->movement(5, '2025-05-01', '240101', 0, 1000, '01', '111');

        $report = (new ReciprocasCalculator($db, $this->network(), false))->calculate(self::secondQuarter());

        $rows = array_combine(array_column($report['data'], 'comprobante'), $report['data']);
        /* 50 typed and 7 of vouchers; on PHP 8 the legacy screen reported three times each. */
        $this->assertEquals([50, 50, 0], [$rows['111005']['saldo'], $rows['111005']['saldo_chip'], $rows['111005']['tipo']]);
        $this->assertEquals([7, 7], [$rows['240101']['saldo'], $rows['240101']['saldo_chip']]);
        $this->assertSame(43, $report['total']);
    }

    public function test_accumulated_reciprocals_list_the_rows_once_and_ignore_the_third_party(): void
    {
        $db = $this->chipDatabase();
        $db->table('cuentasreciprocas')->insert(['cuenta' => 240101, 'tercero' => '22200000', 'valor' => 0, 'estado' => 'S']);
        $this->movement(5, '2025-05-01', '240101', 0, 7, '01', '900');
        $this->movement(5, '2025-05-01', '240101', 0, 3, '01', '111');

        $report = (new ReciprocasCalculator($db, $this->network(), true))->calculate(self::secondQuarter());

        $this->assertSame(['240101'], array_column($report['data'], 'comprobante'));
        $this->assertEquals([10], array_column($report['data'], 'saldo_chip'));
        $this->assertSame(10, $report['total']);
    }

    public function test_cgn_file_writes_numbers_as_javascript_did(): void
    {
        $rows = [
            ['comprobante' => '24', 'tercero' => '', 'saldo_chip' => 5.0, 'tipo' => 0],
            ['comprobante' => '240101', 'tercero' => '222', 'saldo_chip' => 2035535559.0, 'tipo' => 0],
            ['comprobante' => '160501', 'tercero' => '333', 'saldo_chip' => -10.25, 'tipo' => 1],
        ];

        $this->assertSame(
            "S\t210000000\t10406\t2025\tCGN2015_002_OPERACIONES_RECIPROCAS_CONVERGENCIA\nD\t2.4.01.01\t222\t2035535559\t0\nD\t1.6.05.01\t333\t0\t-10.25\n",
            (new ArchivoReciprocas(self::secondQuarter(), new EntidadChip('800', 'x', '210000000'), $rows))->txt(),
        );
    }
}
