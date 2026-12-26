<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use Modules\Tesoreria\BienesServicios\IngresoLiquidable;
use Modules\Tesoreria\BienesServicios\RubrosVenta;
use PHPUnit\Framework\TestCase;

final class RubrosVentaTest extends TestCase
{
    use RubroTables;

    public function test_an_income_is_found_by_its_rubro_with_any_section_of_the_cost_centers(): void
    {
        foreach (['1.1.02.01-1.2.1-16-1-CSF', '1.1.02.01-1.2.1-21-1-CSF', '01-1.2.1', ' 1.1.02.01-1.2.1-16-1-csf '] as $term) {
            $this->assertSame(['01'], $this->search($term), $term);
        }
        foreach (['1.1.02.01-1.2.1-16-1-SSF', '1.1.02.01-1.2.1-99', '1.1.99'] as $term) {
            $this->assertSame([], $this->search($term), $term);
        }
    }

    public function test_those_found_by_name_stay_and_carry_their_rubros(): void
    {
        $this->database();
        $found = (new RubrosVenta($this->throwawayConnection()))->search(self::incomes(), self::incomes(), '');

        $this->assertSame(['01', '02'], array_column($found, 'code'));
        $this->assertSame([['1.1.02.01-1.2.1-{seccion}-1-CSF'], []], array_map(static fn (array $income): array => array_column($income['rubros'], 'rubro'), $found));
    }

    /**
     * @return list<string> los códigos encontrados
     */
    private function search(string $term): array
    {
        $this->database();

        return array_column((new RubrosVenta($this->throwawayConnection()))->search(self::incomes(), [], $term), 'code');
    }

    /**
     * @return list<IngresoLiquidable>
     */
    private static function incomes(): array
    {
        return [new IngresoLiquidable('01', 'Software', 'S', true, '01', '03', true), new IngresoLiquidable('02', 'Sin parámetros', 'S', false, '', '', false)];
    }

    private function database(): void
    {
        $con = $this->rubroDatabase();
        $con->query('DELETE FROM centrocostos_seccionpresupuestal');
        $con->query("INSERT INTO centrocostos_seccionpresupuestal (id_sp, id_cc) VALUES (16, '01'), (21, '02')");
        $con->query('DELETE FROM tesoingresos_ventas_fuentes');
        $con->query("INSERT INTO tesoingresos_ventas_fuentes VALUES ('01', '1.2.1', 'S'), ('01', '1.9.9', 'N')");
    }
}
