<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\FakesAmsAnswers;
use Tests\Unit\ThrowawayDatabase;

/**
 * The reads AMS makes on api/*.php that no module test serves: what each one
 * answers, which the bridge contract leaves as it was.
 */
final class AmsReadEndpointsTest extends TestCase
{
    use FakesAmsAnswers;
    use ServesApiScripts;
    use ThrowawayDatabase;

    public function test_a_cash_receipt_backs_a_clearance_only_while_it_is_an_active_revenue_receipt(): void
    {
        $this->serveTables([
            'CREATE TABLE tesoreciboscaja (id_recibos INT NOT NULL, tipo VARCHAR(10) NOT NULL, estado VARCHAR(1) NOT NULL)',
            "INSERT INTO tesoreciboscaja VALUES (1, '3', 'S'), (2, '3', 'N'), (3, '1', 'S')",
        ]);

        $this->assertSame([200, ['valid' => true]], $this->call('cash-receipt?receipt=1'));
        $this->assertSame([200, ['valid' => false]], $this->call('cash-receipt?receipt=2'));
        $this->assertSame([200, ['valid' => false]], $this->call('cash-receipt?receipt=3'));
        $this->assertSame(422, $this->call('cash-receipt?receipt=x')[0]);
    }

    public function test_the_bank_accounts_are_the_active_ones(): void
    {
        $this->serveTables([
            'CREATE TABLE tesobancosctas (cuenta VARCHAR(20), ncuentaban VARCHAR(30), tipo VARCHAR(20), tercero VARCHAR(20), estado VARCHAR(1))',
            'CREATE TABLE terceros (cedulanit VARCHAR(20), razonsocial VARCHAR(100))',
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20))',
            "INSERT INTO tesobancosctas VALUES ('111005', '001', 'Ahorros', '800', 'S'), ('111006', '002', 'Corriente', '800', 'N')",
            "INSERT INTO terceros VALUES ('800', 'BANCO DE PRUEBA')",
            "INSERT INTO cuentasnicsp VALUES ('111005'), ('111006')",
        ]);

        $this->assertSame(
            [200, ['accounts' => [['account' => '111005', 'number' => '001', 'bank_name' => 'BANCO DE PRUEBA', 'type' => 'Ahorros']]]],
            $this->call('treasury-bank-accounts'),
        );
    }

    public function test_the_barcode_configuration_and_the_treasury_parameters(): void
    {
        $this->serveTables([
            'CREATE TABLE codigosbarras (codigo VARCHAR(20), codini VARCHAR(20), estado VARCHAR(1), tipo VARCHAR(2))',
            "INSERT INTO codigosbarras VALUES ('415', '770', 'S', '01')",
            'CREATE TABLE configbasica (art_predial VARCHAR(50), art_notificacion VARCHAR(50), estado VARCHAR(1))',
            "INSERT INTO configbasica VALUES ('Art. 1', 'Art. 2', 'S')",
            'CREATE TABLE tesoparametros (nombreteso VARCHAR(100), tmindustria DOUBLE, estado VARCHAR(1))',
            "INSERT INTO tesoparametros VALUES ('ANA', 3, 'S')",
            'CREATE TABLE firmaspdf_det (funcionario VARCHAR(100), titulo VARCHAR(100), idfirmas INT, estado VARCHAR(1), orden INT)',
            "INSERT INTO firmaspdf_det VALUES ('LUIS', 'Tesorero', 8, 'S', 1)",
        ]);

        $this->assertSame([200, ['codigo' => '415', 'codini' => '770']], $this->call('barcode-configuration'));
        $this->assertSame([200, [
            'art_predial' => 'Art. 1',
            'art_notificacion' => 'Art. 2',
            'treasurer_name' => 'ANA',
            'clearance_certificate_signer_name' => 'LUIS',
            'clearance_certificate_signer_title' => 'Tesorero',
            'ica_minimum_wage_floor' => 3,
        ]], $this->call('treasury-parameters'));
    }

    public function test_the_pending_other_collections_of_a_taxpayer(): void
    {
        $this->serveTables([
            'CREATE TABLE tesorecaudos (id_recaudo INT, fecha DATE, vigencia INT, tercero VARCHAR(20), valortotal DOUBLE, concepto VARCHAR(100), estado VARCHAR(1))',
            "INSERT INTO tesorecaudos VALUES (7, '2026-01-02', 2026, '900', 1500, 'MULTA', 'S'), (8, '2026-01-02', 2026, '900', 10, 'PAGADA', 'P')",
        ]);

        $this->assertSame(
            [200, ['collections' => [['id_recaudo' => 7, 'tercero' => '900', 'date' => '2026-01-02', 'year' => 2026, 'concept' => 'MULTA', 'total' => 1500]]]],
            $this->call('other-collections-pending?tercero=900'),
        );
        $this->assertSame(422, $this->call('other-collections-pending')[0]);
        $this->assertSame(422, $this->call('other-collections-pending?id_recaudo=x')[0]);
    }

    public function test_the_next_installment_of_an_agreement(): void
    {
        $this->serveTables([
            'CREATE TABLE tesoacuerdopredial (idacuerdo INT, codcatastral VARCHAR(30), tercero VARCHAR(20), cuotas INT, valor_pago DOUBLE, estado VARCHAR(1))',
            'CREATE TABLE tesoabono (idacuerdo INT, valortotal DOUBLE, tipomovimiento VARCHAR(3), estado VARCHAR(1))',
            'CREATE TABLE tesoacuerdopredial_pagos (idacuerdo INT, cuota INT, valor_pago DOUBLE, fecha_pago DATE, estado VARCHAR(1))',
            "INSERT INTO tesoacuerdopredial VALUES (3, '01020003', '900', 2, 200, 'S')",
            "INSERT INTO tesoabono VALUES (3, 40, '201', 'S')",
            "INSERT INTO tesoacuerdopredial_pagos VALUES (3, 1, 100, '2026-02-01', 'S'), (3, 2, 100, '2026-03-01', 'S')",
        ]);

        $this->assertSame([200, ['installments' => [[
            'idacuerdo' => 3, 'tercero' => '900', 'codcatastral' => '01020003', 'installment' => 1, 'installments' => 2,
            'amount' => 60, 'due_date' => '2026-02-01', 'agreement_total' => 200, 'paid_to_date' => 40,
        ]]]], $this->call('property-tax-agreement-installments?idacuerdo=3'));
        $this->assertSame(422, $this->call('property-tax-agreement-installments')[0]);
    }

    public function test_the_open_ica_liquidations(): void
    {
        $this->serveTables([
            'CREATE TABLE tesoindustria (id_industria INT, ageliquidado VARCHAR(4), fecha DATE, tercero VARCHAR(20), valortotal DOUBLE, estado VARCHAR(1), ncuotas INT, pagos INT, tipo_mov VARCHAR(3))',
            'CREATE TABLE tesoindustria_det (id_industria INT, industria DOUBLE, estado VARCHAR(1))',
            'CREATE TABLE tesoparametros (desindustria VARCHAR(1), desavisos VARCHAR(1), desbomberil VARCHAR(1))',
            "INSERT INTO tesoindustria VALUES (50, '2025', '2025-03-01', '900', 900, 'S', 3, 0, '201')",
            "INSERT INTO tesoindustria_det VALUES (50, 900, 'S')",
        ]);

        [$status, $body] = $this->call('ica-pending-liquidations?tercero=900');

        $this->assertSame([200, ['liquidations']], [$status, array_keys($body)]);
        $this->assertSame(
            ['id_industria' => 50, 'tercero' => '900', 'fiscal_year' => '2025', 'issued_at' => '2025-03-01', 'installment' => 1, 'installments' => 3, 'amount' => 300, 'total' => 900],
            array_diff_key($body['liquidations'][0], ['components' => null]),
        );
        $this->assertSame(422, $this->call('ica-pending-liquidations')[0]);
    }

    public function test_the_years_that_are_not_locked(): void
    {
        $con = $this->serveTables([
            'CREATE TABLE admbloqueoanio (anio VARCHAR(10) NOT NULL PRIMARY KEY, bloqueado VARCHAR(2) NOT NULL)',
            "INSERT INTO admbloqueoanio VALUES ('2024', 'S'), ('2025', 'N'), ('2026', 'N')",
        ]);

        $this->assertSame([200, self::contractExample('open_years')['answers'][0]['body']], $this->call('open-years'));
        $con->query("UPDATE admbloqueoanio SET bloqueado = 'S'");
        $this->assertAnswer(200, ['outcome' => 'listed', 'years' => []], $this->call('open-years'));
        $con->query('DROP TABLE admbloqueoanio');
        $this->assertAnswer(500, ['code' => 'temporary.internal'], $this->call('open-years'));
    }

    public function test_the_approved_payrolls_of_a_month(): void
    {
        $con = $this->serveTables([
            'CREATE TABLE humnomina (id_nom INT PRIMARY KEY, estado VARCHAR(1), tipo TINYINT, mes INT, vigencia INT)',
            'CREATE TABLE humnomina_aprobado (id_aprob INT, id_nom INT, estado VARCHAR(1), tipo_mov VARCHAR(3))',
            "INSERT INTO humnomina VALUES (88, 'S', 1, 12, 2026), (89, 'N', 1, 12, 2026), (90, 'P', 1, 12, 2026), (91, 'P', 1, 11, 2026), (92, 'P', 1, 12, 2025)",
            "INSERT INTO humnomina_aprobado VALUES (200, 88, 'N', '201')",
        ]);

        $this->assertSame([200, self::contractExample('payroll_approvals')['answers'][0]['body']], $this->call('payroll-approvals?fiscal_year=2026&month=12'));
        $this->assertAnswer(200, ['outcome' => 'listed', 'month' => 10, 'approved' => false, 'payrolls' => []], $this->call('payroll-approvals?fiscal_year=2026&month=10'));

        // One employee's approval was annulled, and another's stands.
        $con->query("UPDATE humnomina SET estado = 'S' WHERE id_nom = 90");
        $con->query("INSERT INTO humnomina_aprobado VALUES (201, 90, 'N', '201'), (202, 90, 'S', '201')");
        $this->assertAnswer(200, ['approved' => true, 'payrolls' => [['id_nom' => 90, 'state' => 'S', 'approved' => true]]], $this->call('payroll-approvals?fiscal_year=2026&month=12'));
        $con->query("UPDATE humnomina_aprobado SET estado = 'N'");
        $con->query("INSERT INTO humnomina_aprobado VALUES (202, 90, 'S', '401')");
        $this->assertAnswer(200, ['approved' => false, 'payrolls' => []], $this->call('payroll-approvals?fiscal_year=2026&month=12'));

        foreach (['', '?fiscal_year=2026', '?fiscal_year=2026&month=13', '?fiscal_year=2026&month=0', '?fiscal_year=x&month=1'] as $query) {
            $this->assertAnswer(422, ['code' => 'data.payload_invalid'], $this->call("payroll-approvals{$query}"));
        }
    }

    public function test_health_answers_what_the_bridge_needs_and_what_is_missing(): void
    {
        $con = $this->serveTables([
            'CREATE TABLE tesoingresos_predial (codigo VARCHAR(2))',
            'CREATE TABLE tesoingresos_predial_det (codigo VARCHAR(2), vigencia INT, concepto VARCHAR(2), cuentapres VARCHAR(20), fuente VARCHAR(20))',
            'CREATE TABLE conceptoscontables_det (codigo VARCHAR(2), tipo VARCHAR(2), modulo VARCHAR(1), cuenta VARCHAR(20), debito VARCHAR(1), credito VARCHAR(1), estado VARCHAR(1), fechainicial DATE)',
            'CREATE TABLE tesoparametros (cuentapuente VARCHAR(20), cuentacaja VARCHAR(20))',
            'CREATE TABLE dominios (tipo VARCHAR(20), descripcion_valor VARCHAR(50), valor_inicial VARCHAR(20), valor_final VARCHAR(20), nombre_dominio VARCHAR(50))',
            'CREATE TABLE usuarios (cc_usu VARCHAR(20), est_usu VARCHAR(1))',
            "INSERT INTO tesoingresos_predial VALUES ('01'), ('02'), ('03')",
            "INSERT INTO tesoingresos_predial_det VALUES ('01', 2026, '20', '', ''), ('02', 2026, '22', '', ''), ('03', 2026, '28', '', ''), ('01', 2026, '35', '', '')",
            "INSERT INTO conceptoscontables_det VALUES ('20', 'PR', '4', '1305', 'S', 'N', 'S', '2000-01-01')",
            "INSERT INTO tesoparametros VALUES ('', '110501')",
            "INSERT INTO usuarios VALUES ('1010', '1')",
            "INSERT INTO dominios VALUES ('', '', '1010', '2000-01-01', 'PERMISO_MODIFICA_DOC')",
        ]);

        [$status, $body] = $this->call('health');

        $example = json_decode((string) file_get_contents(__DIR__.'/../../Fixtures/AmsBridge/v1/health_financiero.json'), true)['answers'];
        foreach (array_column($example, 'body', 'name')['accounts_missing'] as $key => $value) {
            $this->assertArrayHasKey($key, $body);
            if ($value !== null) {
                $this->assertSame(gettype($value), gettype($body[$key]), $key);
            }
        }
        $this->assertSame(200, $status);
        $this->assertNotFalse(strtotime($body['time']));
        $this->assertSame(
            [true, 'ready', 'config.accounts_missing', 'Faltan cuentas.', 'ok', 1, true],
            [$body['ok'], $body['outcome'], $body['code'], $body['message'], $body['status'], $body['contract'], $body['database']],
        );
        $this->assertSame(['booking_cycles', 'invoice_state', 'dry_run', 'electronic_reversal', 'bridge_records', 'open_years', 'payroll_approvals', 'ica_tax_posting', 'terceros', 'quality', 'outbox'], $body['capabilities']);
        $this->assertSame(['predial del código de ingreso predial 03', 'código de ingreso predial 04', ...array_map(static fn (int $concept): string => "concepto 0{$concept}", range(1, 9)), 'concepto 22', 'concepto 28', 'concepto 35', 'cuenta puente (tesoparametros)', 'CUENTA_MILES'], $body['accounts']['missing']);
        $this->assertSame(['open_today' => true], $body['period']);
        $this->assertSame(['pending' => 0, 'failed' => 0, 'oldest_at' => null], $body['outbox']);

        // The bookings read concept 35 from the year's income code, so its accounts alone are not enough.
        $con->query("INSERT INTO conceptoscontables_det VALUES ('35', 'PR', '4', '1305', 'S', 'N', 'S', '2000-01-01')");
        $this->assertSame(
            ['concepto 35 del código de ingreso predial 02', 'concepto 35 del código de ingreso predial 03'],
            array_values(array_filter($this->call('health')[1]['accounts']['missing'], static fn (string $missing): bool => str_starts_with($missing, 'concepto 35'))),
        );

        foreach ([
            "INSERT INTO tesoingresos_predial VALUES ('04')",
            "INSERT INTO tesoingresos_predial_det VALUES ('03', 2026, '20', '', ''), ('04', 2026, '22', '', ''), ('02', 2026, '35', '', ''), ('03', 2026, '35', '', ''), ('04', 2026, '35', '', '')",
            "INSERT INTO conceptoscontables_det VALUES ('22', 'PR', '4', '1305', 'S', 'N', 'S', '2000-01-01'), ('28', 'PR', '4', '1305', 'S', 'N', 'S', '2000-01-01')",
            // What the write-offs are booked on: a forgiveness, an exoneration and an exemption.
            ...array_map(static fn (int $concept): string => "INSERT INTO conceptoscontables_det VALUES ('0{$concept}', 'PR', '4', '5101', 'S', 'N', 'S', '2000-01-01')", range(1, 9)),
            "UPDATE tesoparametros SET cuentapuente = '290503'",
            "INSERT INTO dominios VALUES ('', '', '470001', '', 'CUENTA_MILES')",
            "UPDATE usuarios SET est_usu = '0'",
        ] as $sql) {
            $con->query($sql);
        }

        $this->assertAnswer(200, ['code' => null, 'message' => 'Listo.', 'accounts' => ['missing' => []], 'period' => ['open_today' => false]], $this->call('health'));
    }

    /**
     * @param  list<string>  $statements
     */
    private function serveTables(array $statements): mysqli
    {
        $con = $this->throwawayDatabase();
        foreach ($statements as $sql) {
            $con->query($sql);
        }
        $this->serveScripts();

        return $con;
    }
}
