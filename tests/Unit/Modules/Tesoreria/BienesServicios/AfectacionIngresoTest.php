<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use Modules\Tesoreria\BienesServicios\AfectacionIngreso;
use Modules\Tesoreria\BienesServicios\IngresoLine;
use mysqli;
use PHPUnit\Framework\TestCase;

final class AfectacionIngresoTest extends TestCase
{
    use IngresoTables;

    private const string BUDGET = 'SELECT cuenta, idrecibo, valor, vigencia, fuente, productoservicio, medio_pago, seccion_presupuestal, vigencia_gasto FROM pptobienesyservicios ORDER BY id';

    public function test_collecting_writes_the_value_without_vat_or_withholdings_under_the_number_of_the_receipt(): void
    {
        $con = $this->collectionDatabase();
        $this->settlement($con, 9, [['01', 1000.5, 190]]);

        $number = $this->recorder($con)->create($this->input(['liquidacion' => '9', 'retenciones' => $this->ica('5')]), $this->guard($con), $this->audit());

        $this->assertSame([['1.1.02.01', (string) $number, '1000.5', '2026', '1.2.1', '53122', 'CSF', '16', '1']], $this->rows($con, self::BUDGET));
        $this->assertStringContainsString('Presupuesto', $this->rows($con, 'SELECT detalle FROM auditoria')[0][0]);
    }

    public function test_editing_replaces_the_rows_and_annulling_keeps_them(): void
    {
        $con = $this->collectionDatabase();
        $number = $this->recorder($con)->create($this->input(), $this->guard($con), $this->audit());
        $con->query("UPDATE tesoingresos_ventas_det SET cuentapres = '1.1.02.09' WHERE codigo = '01'");

        $this->recorder($con)->update($number, $this->input(['concepto' => 'Otro']), $this->guard($con), $this->audit());
        $edited = $this->rows($con, self::BUDGET);
        $this->recorder($con)->annul($number, $this->guard($con), $this->audit());

        $this->assertSame([['1.1.02.09', (string) $number, '1000', '2026', '1.2.1', '53122', 'CSF', '16', '1']], $edited);
        $this->assertSame($edited, $this->rows($con, self::BUDGET));
        $this->assertStringContainsString('1.1.02.09', $this->rows($con, "SELECT detalle FROM auditoria WHERE accion = 'editar'")[0][0]);
    }

    public function test_with_several_sections_it_takes_the_one_that_budgeted_the_rubro_that_year(): void
    {
        $con = $this->collectionDatabase();
        $this->assertSame('16', $this->sectionOf($con), 'Ninguna lo tiene: la primera.');

        $con->query("INSERT INTO ccpetinicialing VALUES ('1.1.02.01', '1.2.1', '21', '2025', 10), ('1.1.02.01', '1.3', '21', '2026', 10)");
        $this->assertSame('16', $this->sectionOf($con), 'De otro año o de otra fuente no cuenta.');

        $con->query("INSERT INTO ccpet_adiciones VALUES ('1.1.02.01', '1.2.1', '21', '2026', 10, 'I', 'S')");
        $this->assertSame('21', $this->sectionOf($con));
    }

    public function test_an_income_without_a_budget_account_is_shown_but_not_written(): void
    {
        $con = $this->collectionDatabase();
        $budget = new AfectacionIngreso($con);

        $rows = $budget->rows([new IngresoLine('02', 'Asesoria', '01', '1.2.1', 5.0, 5.0, 0.0)], '2026');
        $budget->write(7, $rows);

        $this->assertSame(['', '5.00'], [$rows[0]['account'], $rows[0]['value']]);
        $this->assertSame([], $budget->stored(7));
    }

    public function test_an_income_with_several_accounts_is_shared_by_their_percentages(): void
    {
        $con = $this->collectionDatabase();
        $con->query("UPDATE tesoingresos_ventas_det SET porcentaje = '60' WHERE codigo = '01'");
        $con->query("INSERT INTO tesoingresos_ventas_det (codigo, concepto, cuentapres, porcentaje, vigencia) VALUES ('01', '03', '1.1.02.02', '40', '2026'), ('01', '03', '1.1.99', '100', '2025')");

        $rows = (new AfectacionIngreso($con))->rows([new IngresoLine('01', '', '01', '1.2.1', 100.33, 100.33, 0.0)], '2026');

        $this->assertSame(['1.1.02.01' => '60.2', '1.1.02.02' => '40.13'], array_column($rows, 'value', 'account'));
    }

    private function sectionOf(mysqli $con): string
    {
        return (new AfectacionIngreso($con))->rows([new IngresoLine('01', '', '02', '1.2.1', 1.0, 1.0, 0.0)], '2026')[0]['section'];
    }
}
