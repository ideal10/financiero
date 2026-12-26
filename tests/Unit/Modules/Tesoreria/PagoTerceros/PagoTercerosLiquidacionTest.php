<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\PagoTerceros;

use Modules\Tesoreria\PagoTerceros\PagoTercerosCatalog;
use PHPUnit\Framework\TestCase;

final class PagoTercerosLiquidacionTest extends TestCase
{
    use ThirdPartyPaymentTables;

    public function test_a_withholding_comes_from_the_orders_of_the_period_split_by_cost_center(): void
    {
        $con = $this->paymentDatabase();

        // Ni la anulada, ni la reversada, ni la de abril. Se reparte en pesos, como se causó.
        $settlement = $this->settle($con);
        $this->assertSame([
            ['Orden de pago 50', '01', '243601', 600.0],
            ['Orden de pago 50', '02', '243601', 400.5],
            ['Orden de pago 51', '01', '243601', 2000.0],
        ], $this->owed($settlement));
        $this->assertSame(3000.5, $settlement->total());
        $this->assertSame([[], []], [$settlement->problems, $settlement->notices]);
    }

    public function test_withholdings_caused_at_disbursement_follow_the_date_of_the_disbursement(): void
    {
        $con = $this->paymentDatabase();
        $con->query("UPDATE tesoparametros SET conta_pago = '2'");
        $con->query("INSERT INTO tesoegresos VALUES (90, 51, '201', 'S', '2026-04-02'), (91, 54, '201', 'S', '2026-03-30'), (92, 50, '201', 'N', '2026-03-30')");

        $this->assertSame([['Egreso 91', '01', '243601', 7.0]], $this->owed($this->settle($con)));
    }

    public function test_it_adds_the_payroll_and_the_disbursements_without_budget(): void
    {
        $con = $this->paymentDatabase();
        $con->query(self::PAYROLL);
        $con->query("INSERT INTO humnomina VALUES (5, '2026-03-30', 'P'), (6, '2026-03-30', 'N')");
        $con->query("INSERT INTO humnomina_det_desc VALUES (5, 'RE', '01', 10, 'S'), (5, 'RE', '01', 5, 'S'), (5, 'DS', '01', 99, 'S'), (6, 'RE', '01', 99, 'S')");
        $con->query("INSERT INTO tesopagotercerosvigant (id_pago, cc, estado, fecha, valor) VALUES (8, '02', 'S', '2026-03-15', 500), (9, '02', 'N', '2026-03-15', 500)");
        $con->query("INSERT INTO tesopagotercerosvigant_retenciones (id_retencion, id_egreso, valor, estado) VALUES ('13', 8, 25, 'S'), ('13', 9, 25, 'S')");

        $this->assertSame([['Nómina 5', '01', '243601', 15.0], ['Egreso no presupuestal 8', '02', '243601', 25.0]], array_slice($this->owed($this->settle($con)), 0, 2));
    }

    public function test_a_compound_withholding_pays_only_the_chosen_destination(): void
    {
        $con = $this->paymentDatabase();

        $this->assertSame(80.0, $this->settle($con, ['conceptos' => [['R', '10', 'D']]])->total());
        $this->assertSame([['Orden de pago 50', '01', '240702', 12.0], ['Orden de pago 50', '02', '240702', 8.0]], $this->owed($this->settle($con, ['conceptos' => [['R', '10', 'M']]])));
        $this->assertStringContainsString('Elija a quién se le paga', $this->settle($con, ['conceptos' => [['R', '10']]])->problems[0]);
    }

    public function test_an_income_counts_once_by_the_date_of_its_settlement_if_it_was_collected(): void
    {
        $con = $this->paymentDatabase();
        // El recibo anulado de la misma liquidación duplicaba el ingreso.
        $con->query("INSERT INTO tesosinreciboscaja VALUES (69, 70, '101', 'N', '2026-04-07')");
        $con->query("INSERT INTO tesosinrecaudos VALUES (72, '101', '2026-03-31', 'S'), (73, '101', '2026-03-31', 'N')");
        $con->query("INSERT INTO tesosinrecaudos_det VALUES (72, '90', 1, ''), (73, '90', 1, '')");
        $con->query("INSERT INTO tesorecaudos VALUES (40, '2026-03-02', 'P'), (41, '2026-03-02', 'S')");
        $con->query("INSERT INTO tesorecaudos_det VALUES (40, '90', 20), (40, '80', 5), (41, '90', 1)");
        $con->query("INSERT INTO tesoreciboscaja VALUES (1, 40, '3', 'S', '2026-03-02'), (2, 41, '3', 'N', '2026-03-02')");
        $con->query("INSERT INTO tesorecaudotransferencia VALUES (70, '101', '2026-03-09', 'S', '02'), (71, '101', '2026-03-09', 'N', '02')");
        $con->query("INSERT INTO tesorecaudotransferencia_det VALUES (70, '90', 30), (71, '90', 1)");

        $this->assertSame([
            ['Liquidación de otros tributos 40', '01', '290579', 20.0],
            ['Liquidación de ingresos internos 70', '01', '290579', 300.0],
            ['Liquidación por transferencia 70', '02', '290579', 30.0],
        ], $this->owed($this->settle($con, ['conceptos' => [['I', '90']]])));
    }

    public function test_the_parts_of_an_income_add_up_to_the_cent(): void
    {
        $con = $this->paymentDatabase();
        $con->query("UPDATE tesosinrecaudos_det SET ingreso = '91', valor = 100.01");

        $this->assertSame([['290579', 33.3], ['290580', 66.71]], array_map(static fn (array $line): array => [$line[2], $line[3]], $this->owed($this->settle($con, ['conceptos' => [['I', '91']]]))));
    }

    public function test_a_cost_center_without_an_account_uses_the_first_one(): void
    {
        $con = $this->paymentDatabase();
        $con->query("UPDATE tesosinrecaudos_det SET cc = '16'");

        $this->assertSame([['Liquidación de ingresos internos 70', '01', '290579', 300.0]], $this->owed($this->settle($con, ['conceptos' => [['I', '90']]])));
    }

    public function test_what_has_no_account_is_said_and_not_left_out(): void
    {
        $con = $this->paymentDatabase();
        $con->query("UPDATE tesosinrecaudos_det SET ingreso = '92'");
        $con->query("DELETE FROM conceptoscontables_det WHERE codigo = 'R1' AND cc = '02'");

        $this->assertStringContainsString('SIN CUENTA no tiene cuenta contable vigente al 31/03/2026', $this->settle($con, ['conceptos' => [['I', '92']]])->problems[0]);
        $this->assertCount(1, $this->settle($con)->problems);
    }

    public function test_an_account_that_is_not_a_liability_is_left_out_with_a_notice(): void
    {
        $con = $this->paymentDatabase();
        $con->query("UPDATE conceptoscontables_det SET cuenta = '411001' WHERE codigo = 'C1'");
        $settlement = $this->settle($con, ['conceptos' => [['I', '90']]]);

        $this->assertSame([], $settlement->lines);
        $this->assertStringContainsString('411001', $settlement->notices[0]);
    }

    public function test_what_another_active_payment_covers_is_not_owed_again(): void
    {
        $con = $this->paymentDatabase();
        $this->pay($con, ['hasta' => '2026-03-30']);

        $settlement = $this->settle($con);
        $this->assertSame([['Orden de pago 51', '01', '243601', 2000.0]], $this->owed($settlement));
        $this->assertSame([1, 1], array_column($settlement->alreadyPaid, 'payment'));

        $con->query("UPDATE tesopagoterceros SET estado = 'N'");
        $this->assertSame(3000.5, $this->settle($con)->total());
    }

    public function test_each_destination_is_paid_on_its_own(): void
    {
        $con = $this->paymentDatabase();
        $this->pay($con, ['conceptos' => [['R', '10', 'D']]]);

        $this->assertSame(20.0, $this->settle($con, ['conceptos' => [['R', '10', 'M']]])->total());
        $this->assertSame([], $this->settle($con, ['conceptos' => [['R', '10', 'D']]])->lines);
    }

    public function test_payments_that_did_not_keep_the_kind_of_document_are_matched_by_period(): void
    {
        $con = $this->paymentDatabase();
        $this->pay($con);
        $con->query("UPDATE tesopagoterceros_det SET origen = ''");
        $this->assertSame([], $this->settle($con)->lines);

        // El mismo número en otro periodo es otro documento.
        $con->query("UPDATE tesopagoterceros SET desde = '2025-01-01', hasta = '2025-01-31'");
        $this->assertSame(3000.5, $this->settle($con)->total());
    }

    public function test_payments_that_did_not_keep_the_document_only_warn(): void
    {
        $con = $this->paymentDatabase();
        $this->pay($con);
        // Como quedaban hasta agosto de 2026: solo el mes.
        $con->query("UPDATE tesopagoterceros_det SET origen = '', consecutivo = 0");
        $con->query("UPDATE tesopagoterceros SET desde = '0000-00-00', hasta = '0000-00-00', mes = '3', anos = 2026");

        $settlement = $this->settle($con);
        $this->assertSame(3000.5, $settlement->total());
        $this->assertStringContainsString('El pago 1 ya pagó R - 01 - RETEFUENTE', $settlement->notices[0]);
    }

    public function test_editing_keeps_what_was_settled_unless_asked(): void
    {
        $con = $this->paymentDatabase();
        $number = $this->pay($con);
        $con->query("UPDATE tesoordenpago_retenciones SET valor = 5000 WHERE id_orden = 51 AND id_retencion = 13");

        $this->assertSame(3000.5, $this->settle($con, [], $number)->total());
        $this->assertSame(6000.5, $this->settle($con, ['recalcular' => '1'], $number)->total());
        $this->assertSame(1000.5, $this->settle($con, ['hasta' => '2026-03-30'], $number)->total());
        $this->assertSame(3300.5, $this->settle($con, ['conceptos' => [['R', '13'], ['I', '90']]], $number)->total());
    }

    public function test_a_concept_that_is_no_longer_active_stops_a_new_payment(): void
    {
        $con = $this->paymentDatabase();

        $this->assertStringContainsString('ya no está activa', $this->settle($con, ['conceptos' => [['R', '9']]])->problems[0]);
    }

    public function test_the_catalog_classifies_by_the_detail_and_falls_back_to_the_header(): void
    {
        $con = $this->paymentDatabase();
        $con->query("UPDATE tesoretenciones SET destino = 'N' WHERE id = 13");
        $con->query("UPDATE tesoretenciones SET destino = 'X' WHERE id = 10");

        $concepts = array_column(new PagoTercerosCatalog($con)->concepts(), null, 'movement');
        $class = static fn (string $movement): array => [$concepts[$movement]['destinations'], $concepts[$movement]['scope']];

        $this->assertSame([[], 'N'], $class('13'));
        $this->assertSame([['D', 'M'], ''], $class('10'));
        $this->assertSame([['D'], ''], $class('90'));
        $this->assertSame([[], ''], $class('91'));
    }
}
