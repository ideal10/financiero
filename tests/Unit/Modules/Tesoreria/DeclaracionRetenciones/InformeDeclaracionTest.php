<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\DeclaracionRetenciones;

use Modules\Tesoreria\DeclaracionRetenciones\InvalidDeclaracion;
use Modules\Tesoreria\DeclaracionRetenciones\Movimiento;
use Modules\Tesoreria\DeclaracionRetenciones\TipoInforme;
use PHPUnit\Framework\TestCase;

final class InformeDeclaracionTest extends TestCase
{
    use DeclarationTables;

    public function test_withholdings_come_from_the_active_documents_of_the_period(): void
    {
        $report = $this->report($this->declarationDatabase(), TipoInforme::Documento, ['clase' => 'R']);

        $this->assertSame([
            'R-09 Obligacion 10 100/1000 123-45',
            'R-08 Obligacion 10 40/1000 123-45',
            'R-08 Obligacion 11 20/500 Pendiente de pago',
            // Traía el documento y la base vacíos, y leía la parametrización con el id como si fuera el código.
            'R-08 EgresoNoPresupuestal 7 8/200 678-90',
            'R-18 Nomina 5 33/0 123-45',
        ], array_map(static fn (string $line): string => str_replace('Nómina pagada desde varias cuentas', '123-45', $line), $this->lines($report)));
        $this->assertSame([], $report->found->notices);
    }

    public function test_a_shared_withholding_declares_only_the_part_of_the_destination(): void
    {
        $con = $this->declarationDatabase();

        $this->assertSame(['R-09 Obligacion 10 60/1000 123-45'], $this->lines($this->report($con, TipoInforme::Documento, ['destino' => 'D', 'clase' => 'R'])));
        $this->assertSame(['R-09 Obligacion 10 40/1000 123-45'], $this->lines($this->report($con, TipoInforme::Documento, ['destino' => 'M', 'clase' => 'R'])));
    }

    public function test_withholdings_accounted_on_the_payment_use_its_date_and_count_a_split_obligation_once(): void
    {
        $con = $this->declarationDatabase('2');
        $con->query("INSERT INTO tesoegresos VALUES (51, 10, '2026-04-20', '900', '678-90', 'S', '201')");
        $con->query('INSERT INTO tesoegresos_det VALUES (50, 10), (51, 10)');

        $this->assertSame(['R-08 Egreso 51 40/1000 678-90'], $this->lines($this->report($con, TipoInforme::Banco, ['fecha_inicial' => '2026-04-01', 'fecha_final' => '2026-04-30', 'conceptos' => ['R-08']])));
        $this->assertSame(['R-08 EgresoNoPresupuestal 7 8/200 678-90'], $this->lines($this->report($con, TipoInforme::Banco, ['conceptos' => ['R-08']])));
    }

    public function test_incomes_are_the_valid_receipts_each_with_its_account(): void
    {
        $report = $this->report($this->declarationDatabase(), TipoInforme::Documento, ['clase' => 'I']);

        $this->assertSame([
            'I-90 ReciboCaja 30 500/500 123-45',
            'I-90 RecaudoInterno 40 300/300 Caja',
            // Las transferencias salían en una sola fila, con el tercero y el banco de cualquiera.
            'I-90 RecaudoTransferencia 60 70/70 123-45',
            'I-90 RecaudoTransferencia 61 80/80 678-90',
        ], $this->lines($report));
        $this->assertSame('901', $report->found->movements[0]->thirdParty, 'el contribuyente del recibo, no el de la liquidación');
        $this->assertCount(1, $report->found->notices);
        $this->assertStringContainsString('I-92 - SIN CUENTA: hay $45.00 que no se incluyen', $report->found->notices[0]);
    }

    /** El recaudo de cada concepto no se puede partir entre las cuentas: el informe lo dice. */
    public function test_a_receipt_in_several_accounts_does_not_name_just_one(): void
    {
        $con = $this->declarationDatabase();
        $con->query("INSERT INTO tesoreciboscaja_cuentas (id_recibo, orden, cuenta, numero, valor) VALUES (30, 1, '11100501', '123-45', 400), (30, 2, '11100502', '678-90', 100)");

        $this->assertContains('I-90 ReciboCaja 30 500/500 Recaudado en varias cuentas', $this->lines($this->report($con, TipoInforme::Documento, ['clase' => 'I'])));
    }

    public function test_payroll_discounts_are_not_multiplied_by_the_payments_of_the_payroll(): void
    {
        $con = $this->declarationDatabase();

        $this->assertSame(['D-07 Nomina 5 10/10 678-90', 'D-07 Nomina 5 15/15 678-90'], $this->lines($this->report($con, TipoInforme::Banco, ['destino' => 'NO'])));

        $con->query("DELETE FROM tesoegresosnomina WHERE tercero = '700'");
        $this->assertStringEndsWith('123-45', $this->lines($this->report($con, TipoInforme::Banco, ['destino' => 'NO']))[0], 'la única cuenta de la nómina');

        $con->query("UPDATE tesoegresosnomina SET estado = 'N'");
        $this->assertStringEndsWith('Pendiente de pago', $this->lines($this->report($con, TipoInforme::Banco, ['destino' => 'NO']))[0]);
    }

    public function test_the_three_tables_of_the_same_filters_add_up_to_the_same(): void
    {
        $con = $this->declarationDatabase();
        $byDocument = $this->report($con, TipoInforme::Documento);
        $byBank = $this->report($con, TipoInforme::Banco);

        foreach ([...$byDocument->tables, ...$byBank->tables] as $table) {
            $this->assertSame([$byDocument->found->base(), $byDocument->found->value()], $table->totals);
            foreach ($table->groups as $group) {
                if ($group['title'] !== '') {
                    $this->assertEqualsWithDelta($group['totals'][1], array_sum(array_map(static fn (array $row): float => (float) end($row['cells']), $group['rows'])), 0.001);
                }
            }
        }
        $this->assertSame(
            ['123-45 - BANCO UNO', '678-90 - BANCO DOS', 'Caja', 'Nómina pagada desde varias cuentas', 'Pendiente de pago'],
            array_column($byBank->table('cuentas')->groups, 'title'),
        );
        $this->assertSame('/tesoreria/pagos/obligaciones/ver/10', $byDocument->table('documentos')->groups[0]['rows'][0]['path']);
        $this->assertSame('documentos', $byDocument->table('../otra')->key);
    }

    public function test_payments_name_the_concept_they_paid(): void
    {
        $con = $this->declarationDatabase();
        // Hasta el 3 de diciembre de 2025 se guardaba el id (8 es la 09); desde el 4, el código.
        $con->query("INSERT INTO tesopagotercerosvigant VALUES (70, '900', '2025-12-03', 5, 'POR ID', 'S', '11100501'), (71, '900', '2025-12-04', 6, 'POR CODIGO', 'S', '11100501'), (72, '900', '2025-12-05', 6, 'ANULADO', 'N', '11100501')");
        $con->query("INSERT INTO tesopagotercerosvigant_det VALUES (70, '8', 'R', 5), (71, '08', 'R', 6), (71, '90', 'I', 7), (72, '08', 'R', 6)");
        $con->query("INSERT INTO tesopagoterceros VALUES (80, '900', '2025-12-10', 'DIAN', 'S', '11100502'), (81, '900', '2025-12-10', 'ANULADO', 'N', '11100502')");
        $con->query("INSERT INTO tesopagoterceros_det VALUES (80, '22', 'R', '', 10), (80, '22', 'R', '', 2), (80, '90', 'I', 'D', 3), (80, '8', 'R', 'M', 4), (81, '22', 'R', '', 1)");
        $dates = ['fecha_inicial' => '2025-12-01', 'fecha_final' => '2025-12-31'];

        $this->assertEqualsCanonicalizing([
            'R-09 EgresoNoPresupuestal 70 5/0 123-45',
            'R-08 EgresoNoPresupuestal 71 6/0 123-45',
            'I-90 EgresoNoPresupuestal 71 7/0 123-45',
            'R-08 PagoTerceros 80 12/0 678-90',
            // Los ingresos pagados no salían nunca.
            'I-90 PagoTerceros 80 3/0 678-90',
            'R-09 PagoTerceros 80 4/0 678-90',
        ], $this->lines($this->report($con, TipoInforme::Pagos, $dates)));
        $departmental = $this->report($con, TipoInforme::Pagos, [...$dates, 'destino' => 'D']);
        $this->assertSame(15.0, $departmental->found->value(), 'sin la parte municipal que pagó el 80');
        $this->assertSame([15.0], $departmental->table('documentos')->totals);
    }

    public function test_hostile_filters_do_not_reach_the_queries(): void
    {
        $con = $this->declarationDatabase();
        $all = $this->report($con, TipoInforme::Documento)->found->value();

        $this->assertSame($all, $this->report($con, TipoInforme::Documento, ['destino' => "' OR 1=1 -- ", 'clase' => "R'"])->found->value());
        $this->expectException(InvalidDeclaracion::class);
        $this->report($con, TipoInforme::Documento, ['conceptos' => ["R-08' OR '1'='1"]]);
    }

    public function test_the_third_party_name_is_read_at_once_and_left_as_text(): void
    {
        $report = $this->report($this->declarationDatabase(), TipoInforme::Documento, ['conceptos' => ['R-08']]);
        $row = $report->table('documentos')->groups[0]['rows'][0]['cells'];

        $this->assertSame(['Obligación', 10, '2026-03-10', '900', 'ASEO <b>SAS</b>', 'ASEO', 1000.0, 40.0], $row);
        $this->assertContainsOnlyInstancesOf(Movimiento::class, $report->found->movements);
    }
}
