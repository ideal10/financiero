<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Contraloria;

use Modules\Contabilidad\BalancePrueba\BalancePruebaLine;
use Modules\Contabilidad\Contraloria\Anexo6\ExcelAnexo6;
use Modules\Contabilidad\Contraloria\Anexo6\FiltrosAnexo6;
use Modules\Contabilidad\Contraloria\InvalidContraloria;
use PHPUnit\Framework\TestCase;

final class Anexo6Test extends TestCase
{
    private const array PERIODS = [['id' => 5, 'code' => '10106', 'name' => 'Ene-Jun'], ['id' => 6, 'code' => '10712', 'name' => 'Jul-Dic']];

    public function test_the_half_year_ends_on_day_31_and_each_blank_end_has_its_default(): void
    {
        $filters = FiltrosAnexo6::fromInput(['vigencia' => '2026', 'periodo' => '5', 'cuenta1' => '11'], self::PERIODS);

        $this->assertSame(['2026-01-01', '2026-06-31'], [$filters->dateFrom(), $filters->dateTo()]);
        $this->assertSame(['11', '9999999999999'], $filters->accountRange());
    }

    public function test_the_period_must_be_one_of_the_half_years(): void
    {
        $this->expectException(InvalidContraloria::class);

        FiltrosAnexo6::fromInput(['vigencia' => '2026', 'periodo' => '1'], self::PERIODS);
    }

    /** The bytes cont-formatof01_balanceprueba_excel.php sent. */
    public function test_the_excel_is_the_legacy_file_byte_for_byte(): void
    {
        $cell = "\t\t\t\t\t\t<td style='color:#000000; font-weight:bold;background-color:#0066FF''>";
        $title = "\t\t\t\t\t<td colspan='6' style='color:#000000; font-weight:bold;background-color:";
        $expected = "<table bordercolor=#333333 border=1 >\n"
            ."\t\t\t\t<tr>\t\n{$title}#cccccc' align='center'>MUNICIPIO - 800</td>\n\t\t\t\t</tr>\n"
            ."\t\t\t\t<tr>\t\n{$title}#81F7F3' align='center'>BALANCE DE PRUEBA ANEXO INFORME CONTRALORIA DEPARTAMENTAL</td>\n\t\t\t\t</tr>\n"
            ."\t\t\t\t<tr>\n{$title}#ccddee' align='center' >BALANCE DE PRUEBA Periodo: 01/01/2026 - 31/06/2026</td>\n\t\t\t\t</tr><tr>\n"
            ."\t\t\t\t\t\t<td style='color:#000000; font-weight:bold;background-color:#0066FF'>CUENTA</td>\n"
            ."{$cell}NOMBRE CUENTA</td>\n{$cell}SALDO INICIAL</td>\n{$cell}DEBITOS</td>\n{$cell}CREDITOS</td>\n{$cell}SALDO FINAL</td>\n"
            ."\t\t\t\t\t</tr><tr><td > 1 </td><td>ACTIVOS & &lt;x></td><td >1234.57</td><td >2</td><td >0</td><td>1236.57</td></tr>\n\n\t";

        $this->assertSame($expected, ExcelAnexo6::build('MUNICIPIO', '800', '01/01/2026', '31/06/2026', [new BalancePruebaLine('1', 'ACTIVOS & <x>', 1234.5678, 2.0, 0.0, 1236.5678)]));
    }
}
