<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Informe;

use Modules\Tesoreria\Informe\InformeTesoreria;
use PHPUnit\Framework\TestCase;

/**
 * Los informes del grupo Predial.
 */
final class InformesPredialTest extends TestCase
{
    use InformeTables;

    private const string RECEIPTS = 'id_recibos INT, id_recaudo INT, tipo VARCHAR(1), fecha DATE, estado VARCHAR(1)';

    public function test_the_property_tax_of_each_year_adds_up_to_what_was_paid(): void
    {
        $this->informeDatabase([
            'tesoreciboscaja' => [self::RECEIPTS, ["1, 11, '1', '2026-02-01', 'S'", "2, 568, '1', '2026-02-02', 'S'", "3, 11, '1', '2026-02-03', 'N'", "4, 11, '3', '2026-02-03', 'S'"]],
            // El NIT de la segunda está con dígito de verificación.
            'tesoliquidapredial' => ['idpredial INT, codigocatastral VARCHAR(30), tercero VARCHAR(30)', ["11, '0101', '51'", "568, '0202', '900-3'"]],
            'tesoliquidapredial_det' => ['idpredial INT, vigliquidada INT, avaluo DOUBLE, predial DOUBLE, bomberil DOUBLE, medioambiente DOUBLE, intpredial DOUBLE, intbomb DOUBLE, intmedioambiente DOUBLE, totaliquidavig DOUBLE',
                ['11, 2025, 9000, 100, 5, 10, 20, 1, 2, 130', '11, 2026, 9500, 110, 6, 11, 0, 0, 0, 120', '568, 2026, 7000, 50, 0, 0, 0, 0, 0, 50']],
            'tesoliquidapredial_desc' => ['id_predial INT, vigencia INT, descuentointpredial DOUBLE, descuentointbomberil DOUBLE, descuentointambiental DOUBLE', ['11, 2025, 8, 0, 0', '11, 2025, 2, 0, 0']],
        ]);

        $tables = $this->report(InformeTesoreria::Predial);
        // Las liquidaciones que una entidad excluía cuentan en las demás.
        $this->assertSame([
            [1, 'ANA RUIZ', '2025', 9000.0, 100.0, 5.0, 10.0, 13.0, 2.0, 130.0],
            [1, 'ANA RUIZ', '2026', 9500.0, 110.0, 6.0, 11.0, 0.0, -7.0, 120.0],
            [2, 'PROVEEDOR SAS', '2026', 7000.0, 50.0, 0.0, 0.0, 0.0, 0.0, 50.0],
        ], self::cells($tables['detalle'], 0, 4, 5, 6, 7, 8, 9, 10, 11, 12));
        $this->assertSame([260.0, 11.0, 21.0, 13.0, -5.0, 300.0], $tables['detalle']->totals);
        $this->assertEquals([['2025', 1, 130.0], ['2026', 2, 170.0]], self::cells($tables['vigencias'], 0, 1, 7));
        $this->assertSame([[2]], self::cells($this->report(InformeTesoreria::Predial, ['texto' => '0202'])['detalle'], 0));
    }

    public function test_a_prescription_is_worth_the_tax_of_its_year(): void
    {
        $this->informeDatabase([
            'tesoprescripciones' => ['id INT, fecha DATE, resolucion VARCHAR(20), cedulacatastral VARCHAR(30), estado VARCHAR(1)', ["1, '2026-02-01', 'R-1', '0101', 'S'", "2, '2026-02-01', 'R-2', '0101', 'N'"]],
            'tesoprescripciones_det' => ['id INT, vigencia INT, avaluo DOUBLE', ['1, 2018, 10000', '1, 2019, 20000', '2, 2018, 10000']],
            'tesoprediosavaluos' => ['vigencia INT, codigocatastral VARCHAR(30), tasa DOUBLE, tasa_bomberil DOUBLE', ["2018, '0101', 10, 3", "2019, '0101', 10, 0"]],
            'tesopredios' => ['cedulacatastral VARCHAR(30), direccion VARCHAR(100)', ["'0101', 'CALLE 1'"]],
            'tesoingresos_predial_det' => ['codigo VARCHAR(2), modulo VARCHAR(2), estado VARCHAR(1), concepto VARCHAR(2), vigencia INT, porcentaje DOUBLE', ["'01', '4', 'S', '26', 2018, 9", "'01', '4', 'S', '26', 2020, 5"]],
        ]);

        // 2019 no tiene tasa bomberil en el predio: usa la última parametrizada.
        $this->assertSame([['CALLE 1', '2018', 100.0, 3.0, 103.0], ['CALLE 1', '2019', 200.0, 10.0, 210.0]], self::cells($this->report(InformeTesoreria::Prescripciones)['detalle'], 4, 5, 7, 8, 9));
    }

    public function test_the_environmental_surcharge_on_either_side(): void
    {
        $this->informeDatabase([
            'tesoreciboscaja' => [self::RECEIPTS, ["1, 11, '1', '2026-02-01', 'S'", "2, 11, '1', '2026-02-02', 'S'", "3, 11, '1', '2026-03-03', 'S'", "4, 11, '1', '2026-03-03', 'S'", "5, 11, '1', '2026-03-03', 'N'"]],
            'tesoliquidapredial' => ['idpredial INT, tercero VARCHAR(30)', ["11, '51'"]],
            // The budget lines of an annulled receipt (5) stay and do not count.
            'pptorecibocajappto' => ['idrecibo INT, cuenta VARCHAR(30), valor DOUBLE', ["5, '1.1.01.01.014.01', 900", "1, '1.1.01.01.014.01', 100", "2, '1.1.01.01.014.01', 50", "1, '1.1.02', 7"]],
            'comprobante_det' => ['tipo_comp INT, numerotipo INT, cuenta VARCHAR(20), valcredito DOUBLE', ["5, 1, '24071901', 100.4", "5, 3, '24071901', 30", "6, 2, '24071901', 50"]],
        ]);

        $all = $this->report(InformeTesoreria::SobretasaAmbiental);
        $this->assertSame([[1, 100.0, 100.4, -0.4], [2, 50.0, 0.0, 50.0], [3, 0.0, 30.0, -30.0]], self::cells($all['detalle'], 0, 4, 5, 6));
        $this->assertEquals([['2026-02', 2], ['2026-03', 1]], self::cells($all['meses'], 0, 1));
        $this->assertSame([[2], [3]], self::cells($this->report(InformeTesoreria::SobretasaAmbiental, ['solo' => '1'])['detalle'], 0));
    }
}
