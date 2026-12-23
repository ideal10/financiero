<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use Modules\Tesoreria\BienesServicios\IngresoLiquidable;
use Modules\Tesoreria\BienesServicios\LiquidacionCatalog;
use Modules\Tesoreria\BienesServicios\RetencionLiquidacion;
use PHPUnit\Framework\TestCase;

final class LiquidacionCatalogTest extends TestCase
{
    use SettlementTables;

    public function test_the_next_number_follows_the_highest(): void
    {
        $con = $this->settlementDatabase();
        $this->assertSame(1, (new LiquidacionCatalog($con))->nextNumber());

        $con->query("INSERT INTO tesobienesservicios VALUES (9, 9, '2026-01-01', '2026', '', 0, '', 'S', '', '1'), (10, 10, '2026-01-01', '2026', '', 0, '', 'S', '', '1')");
        $this->assertSame(11, (new LiquidacionCatalog($con))->nextNumber());
    }

    public function test_each_income_has_its_own_concept_and_parametrization(): void
    {
        $con = $this->settlementDatabase();
        foreach ([
            "INSERT INTO tesoingresos_ventas VALUES
                ('01', 'SOFTWARE', 'S', 'S', '', 'normal', 'S', '01'),
                ('02', 'SIN NADA', 'S', 'S', '', 'normal', 'N', '-1'),
                ('03', 'COMPUESTO', 'C', 'S', '', 'normal', 'N', '-1'),
                ('04', 'OTRO TIPO', 'X', 'S', '', 'normal', 'N', '-1'),
                ('05', 'TERCEROS', 'S', 'S', 'D', 'normal', 'N', '-1'),
                ('06', 'INACTIVO', 'S', 'N', '', 'normal', 'N', '-1')",
            "INSERT INTO tesoingresos_ventas_det (codigo, concepto, cuentapres, vigencia) VALUES ('01', '07', '', '2025'), ('01', '03', '4.1', '2026'), ('03', '09', '4.2', '2026')",
            "INSERT INTO tesoingresos_ventas_fuentes VALUES ('01', '1.2.1', 'S')",
        ] as $sql) {
            $con->query($sql);
        }

        $incomes = (new LiquidacionCatalog($con))->incomes();

        $this->assertSame(
            [['01', true, '03'], ['02', false, ''], ['03', false, '09'], ['04', false, ''], ['05', true, '']],
            array_map(fn (IngresoLiquidable $income): array => [$income->code, $income->isParametrized, $income->accountingConcept], $incomes),
        );
        $this->assertSame(['SOFTWARE', true, '01'], [$incomes[0]->name, $incomes[0]->isTaxed, $incomes[0]->vatCode]);
        $this->assertSame(['03'], array_column((new LiquidacionCatalog($con))->incomes('compu'), 'code'));
    }

    public function test_it_finds_an_income_its_sources_and_its_vat(): void
    {
        $con = $this->settlementDatabase();
        $con->query("INSERT INTO tesoingresos_ventas VALUES ('01', 'SOFTWARE', 'S', 'S', '', 'normal', 'S', '01'), ('02', 'INACTIVO', 'S', 'N', '', 'normal', 'S', '01')");
        $con->query("INSERT INTO tesoingresos_ventas_fuentes VALUES ('01', '1.2.1', 'S'), ('01', '1.3', 'N')");
        $con->query("INSERT INTO ccpet_fuentes_cuipo VALUES ('1.2.1', 'INGRESOS CORRIENTES'), ('1.3', 'OTRA')");
        $con->query("INSERT INTO conceptoscontables VALUES ('01', 'IVA GENERADO', '4', 'IG', '19'), ('01', 'IVA DESCONTABLE', '4', 'IV', '5')");
        $catalog = new LiquidacionCatalog($con);

        $this->assertSame('SOFTWARE', $catalog->saleIncome('01')?->name);
        $this->assertNull($catalog->saleIncome('02'));
        $this->assertSame([['code' => '1.2.1', 'name' => 'INGRESOS CORRIENTES']], $catalog->sources('01'));
        $this->assertSame(['percentage' => '19', 'name' => 'IVA GENERADO'], $catalog->vatConcept('01'));
        $this->assertNull($catalog->vatConcept('02'));
    }

    public function test_it_lists_the_withholdings_and_the_ones_the_screen_added_with_no_value(): void
    {
        $con = $this->settlementDatabase();
        $con->query("INSERT INTO tesoretenciones (id, codigo, nombre, estado, retencion) VALUES (6, '06', 'ESTAMPILLAS', 'S', '2'), (7, '07', 'INACTIVA', 'N', '1')");
        $con->query("INSERT INTO ccpetdc_retenciones VALUES ('', '6', '2'), ('03', '6', '9')");
        $catalog = new LiquidacionCatalog($con);

        $this->assertSame([['id' => '6', 'code' => '06', 'name' => 'ESTAMPILLAS', 'percentage' => '2', 'on_vat' => false]], $catalog->withholdings());
        $this->assertEquals([new RetencionLiquidacion('6', '06 - ESTAMPILLAS', '2', 0.0)], $catalog->defaultWithholdings());
    }
}
