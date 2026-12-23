<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\VentaBienesServicios;

use Modules\Tesoreria\Parametrizacion\Anomalia;
use Modules\Tesoreria\Parametrizacion\FiltroListado;
use Modules\Tesoreria\VentaBienesServicios\IngresoVenta;
use PHPUnit\Framework\TestCase;

final class IngresoVentaRepositoryTest extends TestCase
{
    use VentaBienesServiciosTables;

    public function test_search_lists_the_line_of_the_latest_year_its_sources_and_what_is_wrong(): void
    {
        $con = $this->saleDatabase();
        $this->storeConceptAccount($con, '14');
        $this->storeSale($con, '02', 'SIN NADA', 'N', 'sgr');
        $this->storeSale($con, '01', 'ARRIENDO');
        $this->storeSale($con, '03', 'CUENTA VIEJA');
        $this->storeSale($con, '04', 'BORRADO', '');
        $this->storeSaleLine($con, '01', '13', '7.7', '2024');
        $this->storeSaleLine($con, '01', '14', '1.9', '2025');
        $this->storeSaleLine($con, '03', '99', '7.7');
        $con->query("INSERT INTO tesoingresos_ventas_fuentes (codigo, fuente, estado) VALUES ('01', '1.2.1', 'S'), ('03', '1.2.1', 'N')");

        $rows = $this->saleRepository()->search();

        $this->assertEquals(new IngresoVenta('01', 'ARRIENDO', true, 'Normal', '14 - CONVENIOS', '1.9', ['1.2.1']), $rows[0]);
        $this->assertSame(['02', '03'], [$rows[1]->code, $rows[2]->code]);
        $this->assertSame([false, 'SGR', '', ''], [$rows[1]->isActive, $rows[1]->incomeType, $rows[1]->concept, $rows[1]->account]);
        $types = static fn (IngresoVenta $row): array => array_map(static fn (Anomalia $anomalia): string => $anomalia->tipo, $row->anomalias);
        $this->assertSame(['Sin concepto contable', 'Sin rubro de ingresos'], $types($rows[1]));
        $this->assertSame(['Concepto sin cuenta contable', 'Cuenta presupuestal no habilitada', 'Sin fuente'], $types($rows[2]));
        $this->assertSame('99', $rows[2]->concept);
        $this->assertCount(1, $this->saleRepository()->search(FiltroListado::fromInput(['situacion' => 'error'])));
    }

    public function test_an_account_that_asks_for_a_classifier_needs_it(): void
    {
        $con = $this->saleDatabase();
        $this->storeConceptAccount($con, '14');
        $this->storeSale($con, '01', 'ARRIENDO');
        $this->storeSaleLine($con, '01', '14', '1.1.01');
        $con->query("INSERT INTO tesoingresos_ventas_fuentes (codigo, fuente, estado) VALUES ('01', '1.2.1', 'S')");
        $this->assertSame('Sin cuenta clasificadora', $this->saleRepository()->search()[0]->anomalias[0]->tipo);

        $con->query("UPDATE tesoingresos_ventas_det SET cuenta_clasificadora = 'C-1'");
        $this->assertSame([], $this->saleRepository()->search()[0]->anomalias);
    }

    public function test_find_loads_the_active_price_and_sources_and_the_first_line_of_the_latest_year(): void
    {
        $con = $this->saleDatabase();
        $this->storeSale($con, '01', 'ARRIENDO');
        $this->storeSaleLine($con, '01', '13', '1.9', '2024');
        $this->storeSaleLine($con, '01', '14', '1.1.01', '2025');
        $this->storeSaleLine($con, '01', '13', '1.9', '2025');
        $con->query("INSERT INTO tesoingresos_ventas_precios VALUES ('01', 900, '2024-01-01', 'N'), ('01', 1500.5, '2025-01-01', 'S')");
        $con->query("INSERT INTO tesoingresos_ventas_fuentes (codigo, fuente, estado) VALUES ('01', '1.2.1', 'S'), ('01', '9.9', 'N')");

        $this->assertSame([
            'code' => '01',
            'name' => 'ARRIENDO',
            'active' => true,
            'price' => '1500.5',
            'vat' => '',
            'accounted' => 'S',
            'concept' => '14',
            'account' => ['code' => '1.1.01', 'name' => ''],
            'classifier' => '1',
            'classifier_account' => ['code' => '', 'name' => ''],
            'line_count' => 2,
            'sources' => [['code' => '1.2.1', 'name' => 'RECURSOS PROPIOS']],
        ], $this->saleCatalog()->describe($this->saleRepository()->find('01')));
        $this->assertNull($this->saleRepository()->find('99'));
    }

    public function test_the_next_code_has_two_digits_and_ignores_codes_with_letters(): void
    {
        $con = $this->saleDatabase();
        $this->assertSame('01', $this->saleRepository()->nextCode());
        $this->storeSale($con, '09', 'NUEVE');
        $this->storeSale($con, 'P64', 'LETRAS');

        $this->assertSame('10', $this->saleRepository()->nextCode());
    }

    public function test_the_neighbors_follow_the_order_of_the_list(): void
    {
        $con = $this->saleDatabase();
        foreach (['01', '02', '10'] as $code) {
            $this->storeSale($con, $code, 'X');
        }

        $this->assertSame(['previous' => '01', 'next' => '10'], $this->saleRepository()->neighbors('02'));
        $this->assertSame(['previous' => null, 'next' => '02'], $this->saleRepository()->neighbors('01'));
    }
}
