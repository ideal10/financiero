<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use Modules\Tesoreria\BienesServicios\AfectacionIngreso;
use Modules\Tesoreria\BienesServicios\IngresoLine;
use Modules\Tesoreria\BienesServicios\RubrosIngreso;
use PHPUnit\Framework\TestCase;

final class RubrosIngresoTest extends TestCase
{
    use RubroTables;

    public function test_each_income_has_the_rubro_of_its_latest_year(): void
    {
        $this->rubroDatabase();

        $rows = $this->rubros([new IngresoLine('01', 'Software', '01', '1.2.1', 1000.0, 1190.0, 190.0)]);

        $this->assertSame([[
            'income' => '01', 'income_name' => 'Software',
            'rubro' => '1.1.02.01-1.2.1-16-1-CSF', 'rubro_name' => 'SOFTWARE  -1.2.1-RECURSOS PROPIOS',
            'source' => '1.2.1', 'source_name' => 'RECURSOS PROPIOS', 'value' => 1000.0,
        ]], $rows);
    }

    public function test_an_income_without_a_budget_account_has_no_rubro(): void
    {
        $this->rubroDatabase();

        $rows = $this->rubros([new IngresoLine('02', 'Asesoria', '01', '1.2.1', 5.0, 5.0, 0.0)]);

        $this->assertSame(['', '', 5.0], [$rows[0]['rubro'], $rows[0]['rubro_name'], $rows[0]['value']]);
        $this->assertSame([], $this->rubros([]));
    }

    /**
     * @param  list<IngresoLine>  $lines
     * @return list<array<string, mixed>>
     */
    private function rubros(array $lines): array
    {
        return (new RubrosIngreso($this->throwawayConnection()))->rows((new AfectacionIngreso($this->con ?? $this->fail('Falta la base.')))->rows($lines, '2026'));
    }
}
