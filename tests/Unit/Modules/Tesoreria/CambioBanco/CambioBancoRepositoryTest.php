<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CambioBanco;

use Modules\Tesoreria\CuentaBancaria\SaldoContable;
use Modules\Contabilidad\PeriodoCerrado;
use App\Audit\AuditContext;
use Modules\Tesoreria\CambioBanco\CambioBancoRecorder;
use Modules\Tesoreria\CambioBanco\CambioBancoRepository;
use Modules\Tesoreria\CambioBanco\CambioBancoSearch;
use Modules\Tesoreria\CambioBanco\TipoEgreso;
use Modules\Tesoreria\CambioBanco\InvalidCambioBanco;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Tesoreria\Egreso\PagoTables;
use Tests\Unit\ThrowawayDatabase;

final class CambioBancoRepositoryTest extends TestCase
{
    use ThrowawayDatabase;
    use PagoTables;

    public function test_it_lists_the_active_disbursements_newest_first_with_the_third_party_name(): void
    {
        $result = (new CambioBancoRepository($this->database()))->disbursements(new CambioBancoSearch());

        $this->assertSame([1522, 1520], array_map(fn ($row) => $row->number, $result['rows']));
        $this->assertSame('JUAN PEREZ', $result['rows'][1]->thirdPartyName);
        $this->assertSame('SUMINISTROS SAS', $result['rows'][0]->thirdPartyName);
        $this->assertSame(2, $result['pagination']->total);
    }

    public function test_it_filters_by_number_or_concept_and_by_third_party(): void
    {
        $repository = new CambioBancoRepository($this->database());

        $byConcept = $repository->disbursements(new CambioBancoSearch(term: 'papelería'));
        $byThirdParty = $repository->disbursements(new CambioBancoSearch(thirdParty: 'perez'));
        $byDocument = $repository->disbursements(new CambioBancoSearch(thirdParty: '900123'));

        $this->assertSame([1522], array_map(fn ($row) => $row->number, $byConcept['rows']));
        $this->assertSame([1520], array_map(fn ($row) => $row->number, $byThirdParty['rows']));
        $this->assertSame([1522], array_map(fn ($row) => $row->number, $byDocument['rows']));
    }

    public function test_quotes_and_wildcards_in_the_search_are_plain_text(): void
    {
        $repository = new CambioBancoRepository($this->database());

        $this->assertSame([], $repository->disbursements(new CambioBancoSearch(term: "' OR '1'='1"))['rows']);
        $this->assertSame([], $repository->disbursements(new CambioBancoSearch(term: '%'))['rows']);
    }

    public function test_it_pages_the_results(): void
    {
        $result = (new CambioBancoRepository($this->database()))->disbursements(new CambioBancoSearch(page: 2, perPage: 1));

        $this->assertSame([1520], array_map(fn ($row) => $row->number, $result['rows']));
        $this->assertSame(2, $result['pagination']->totalPages());
    }

    public function test_it_reads_a_disbursement_with_its_order_items_and_third_party_account(): void
    {
        $disbursement = (new CambioBancoRepository($this->database()))->disbursement(1520);

        $this->assertNotNull($disbursement);
        $this->assertSame(['2026-03-10', 'S', 88, 'cheque', '111001', '554', '0011-22'], [
            $disbursement->date, $disbursement->status, $disbursement->paymentOrder, $disbursement->method,
            $disbursement->account, $disbursement->reference, $disbursement->bankAccountNumber,
        ]);
        $this->assertSame(['10203040', 'JUAN PEREZ', 'AHORROS 123'], [$disbursement->thirdParty, $disbursement->thirdPartyName, $disbursement->thirdPartyBankAccount]);
        $this->assertSame([1000.0, 150.0, 850.0], [$disbursement->orderValue, $disbursement->withholdings, $disbursement->payable()]);
        $this->assertSame([
            ['account' => '2.1.2.02', 'name' => 'Adquisición de servicios', 'source' => '1.2.1.0.00', 'source_name' => 'Libre destinación', 'value' => 700.0],
            ['account' => '2.1.2.02', 'name' => 'Adquisición de servicios', 'source' => '1.2.4.3.03', 'source_name' => 'SGP Salud', 'value' => 300.0],
        ], $disbursement->items);
        $this->assertNull($disbursement->change);
    }

    public function test_there_is_no_disbursement_with_an_unknown_number(): void
    {
        $this->assertNull((new CambioBancoRepository($this->database()))->disbursement(9999));
    }

    public function test_it_steps_to_the_neighbouring_disbursements(): void
    {
        $repository = new CambioBancoRepository($this->database());

        $this->assertSame(['previous' => 1520, 'next' => 1522], $repository->neighbours(1521));
        $this->assertSame(['previous' => null, 'next' => 1521], $repository->neighbours(1520));
    }

    public function test_it_lists_the_active_bank_accounts(): void
    {
        $accounts = (new CambioBancoRepository($this->database()))->bankAccounts();

        $this->assertSame(['111001', '111005'], array_map(fn ($account) => $account->account, $accounts));
        $this->assertSame('BANCO DE BOGOTA', $accounts[0]->bank);
    }

    public function test_it_moves_the_disbursement_and_its_voucher_to_the_new_account_and_logs_the_change(): void
    {
        $con = $this->database();

        $this->recorder($con)->record($this->form(), '1098', 'tesorero', '2026-12-10', $this->audit());

        $this->assertSame(
            [['banco' => '111005', 'cheque' => 'TR-77', 'cuentabanco' => '7788-99', 'pago' => 'transferencia']],
            $con->query("SELECT banco, cheque, cuentabanco, pago FROM tesoegresos WHERE id_egreso = 1520 AND tipo_mov = '201'")->fetch_all(MYSQLI_ASSOC),
        );
        $this->assertSame(
            [['cuenta' => '111005', 'cheque' => 'TR-77'], ['cuenta' => '240101', 'cheque' => '']],
            $con->query('SELECT cuenta, cheque FROM comprobante_det WHERE tipo_comp = 6 AND numerotipo = 1520 ORDER BY id_det')->fetch_all(MYSQLI_ASSOC),
        );

        $change = (new CambioBancoRepository($con))->disbursement(1520)?->change;
        $this->assertNotNull($change);
        $this->assertSame(
            ['2026-12-10', 'tesorero', 'Cuenta embargada', '111001', '111005', '0011-22', '7788-99', '554', 'TR-77', 'cheque', 'transferencia'],
            [$change->changedOn, $change->user, $change->reason, $change->previousAccount, $change->newAccount, $change->previousBankAccountNumber,
                $change->newBankAccountNumber, $change->previousReference, $change->newReference, $change->previousMethod, $change->newMethod],
        );
    }

    public function test_the_change_history_lists_the_logged_changes(): void
    {
        $con = $this->database();
        $this->recorder($con)->record($this->form(), '1098', 'tesorero', '2026-12-10', $this->audit());

        $repository = new CambioBancoRepository($con);
        $all = $repository->changes(new CambioBancoSearch());
        $byOrder = $repository->changes(new CambioBancoSearch(term: '88'));
        $other = $repository->changes(new CambioBancoSearch(thirdParty: 'suministros'));

        $this->assertSame([1520], array_map(fn ($row) => $row->disbursement, $all['rows']));
        $this->assertSame('JUAN PEREZ', $all['rows'][0]->thirdPartyName);
        $this->assertSame(1, $byOrder['pagination']->total);
        $this->assertSame(0, $other['pagination']->total);
    }

    public function test_a_disbursement_is_changed_only_once(): void
    {
        $con = $this->database();
        $this->recorder($con)->record($this->form(), '1098', 'tesorero', '2026-12-10', $this->audit());

        $this->expectExceptionObject(new InvalidCambioBanco('Ya existe un comprobante de cambio para este egreso.'));

        $this->recorder($con)->record($this->form(['cuenta' => '111001', 'forma_pago' => 'cheque']), '1098', 'tesorero', '2026-12-11', $this->audit());
    }

    public function test_nothing_is_saved_in_a_closed_period(): void
    {
        $con = $this->database();

        try {
            $this->recorder($con)->record($this->form(), '5555', 'auxiliar', '2026-12-10', $this->audit());
            $this->fail('The change was saved in a closed period.');
        } catch (InvalidCambioBanco $e) {
            $this->assertStringContainsString('cerrado', $e->getMessage());
        }

        $this->assertSame('111001', $con->query("SELECT banco FROM tesoegresos WHERE id_egreso = 1520 AND tipo_mov = '201'")->fetch_row()[0]);
        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM tesoegresos_banco')->fetch_row()[0]);
    }

    public function test_a_request_that_changes_nothing_is_refused(): void
    {
        $this->expectExceptionObject(new InvalidCambioBanco('No hay ningún cambio en el comprobante.'));

        $this->recorder($this->database())->record($this->form(['forma_pago' => 'cheque', 'cuenta' => '111001', 'referencia' => '554']), '1098', 'tesorero', '2026-12-10', $this->audit());
    }

    public function test_an_annulled_disbursement_is_refused(): void
    {
        $this->expectExceptionObject(new InvalidCambioBanco('Solo se puede cambiar el banco de un egreso activo.'));

        $this->recorder($this->database())->record($this->form(['egreso' => '1521']), '1098', 'tesorero', '2026-12-10', $this->audit());
    }

    public function test_it_lists_the_active_payroll_disbursements(): void
    {
        $result = $this->payroll($this->database())->disbursements(new CambioBancoSearch());

        $this->assertSame([1520], array_map(fn ($row) => $row->number, $result['rows']));
        $this->assertSame(['NOMINA MARZO 2026', 'JUAN PEREZ', 2900.0], [$result['rows'][0]->concept, $result['rows'][0]->thirdPartyName, $result['rows'][0]->value]);
    }

    public function test_it_reads_a_payroll_disbursement_with_its_active_lines(): void
    {
        $disbursement = $this->payroll($this->database())->disbursement(1520);

        $this->assertNotNull($disbursement);
        $this->assertSame([195, 'transferencia', '111005', 'TR-9', '7788-99'], [
            $disbursement->paymentOrder, $disbursement->method, $disbursement->account, $disbursement->reference, $disbursement->bankAccountNumber,
        ]);
        $this->assertSame([2900.0, 0.0, 2900.0, ''], [$disbursement->orderValue, $disbursement->withholdings, $disbursement->payable(), $disbursement->thirdPartyBankAccount]);
        $this->assertSame([
            ['type' => '01', 'third_party' => '10203040', 'third_party_name' => 'JUAN PEREZ', 'account' => '2.1.2.02', 'name' => 'Adquisición de servicios', 'cost_center' => '02', 'value' => 2600.0],
            ['type' => '05', 'third_party' => '777', 'third_party_name' => 'FONDO 777', 'account' => '2.1.1.05', 'name' => '', 'cost_center' => '02', 'value' => 300.0],
        ], $disbursement->items);
        $this->assertSame(2900.0, $disbursement->itemsTotal());
    }

    public function test_a_payroll_change_moves_only_the_payroll_disbursement_and_its_voucher(): void
    {
        $con = $this->database();

        $this->payrollRecorder($con)->record($this->form(['forma_pago' => 'cheque', 'cuenta' => '111001', 'referencia' => '901']), '1098', 'tesorero', '2026-12-10', $this->audit());

        $this->assertSame(
            [['banco' => '111001', 'cheque' => '901', 'cuentabanco' => '0011-22', 'pago' => 'cheque']],
            $con->query("SELECT banco, cheque, cuentabanco, pago FROM tesoegresosnomina WHERE id_egreso = 1520 AND tipo_mov = '201'")->fetch_all(MYSQLI_ASSOC),
        );
        $this->assertSame(
            [['cuenta' => '111001', 'cheque' => '901'], ['cuenta' => '111001', 'cheque' => '901'], ['cuenta' => '250501', 'cheque' => '']],
            $con->query('SELECT cuenta, cheque FROM comprobante_det WHERE tipo_comp = 17 AND numerotipo = 1520 ORDER BY id_det')->fetch_all(MYSQLI_ASSOC),
        );
        $this->assertSame(
            ['111001', '554', '111001', '554'],
            [
                ...$con->query("SELECT banco, cheque FROM tesoegresos WHERE id_egreso = 1520 AND tipo_mov = '201'")->fetch_row(),
                ...$con->query('SELECT cuenta, cheque FROM comprobante_det WHERE tipo_comp = 6 AND numerotipo = 1520 ORDER BY id_det LIMIT 1')->fetch_row(),
            ],
            'The regular disbursement with the same number was changed too.',
        );
        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM tesoegresos_banco')->fetch_row()[0]);

        $history = $this->payroll($con)->changes(new CambioBancoSearch());
        $this->assertSame([1520], array_map(fn ($row) => $row->disbursement, $history['rows']));
        $this->assertSame(['transferencia', 'cheque', 'Cuenta embargada'], [$history['rows'][0]->previousMethod, $history['rows'][0]->newMethod, $history['rows'][0]->reason]);
    }

    public function test_an_annulled_payroll_disbursement_is_refused(): void
    {
        $this->expectExceptionObject(new InvalidCambioBanco('Solo se puede cambiar el banco de un egreso activo.'));

        $this->payrollRecorder($this->database())->record($this->form(['egreso' => '1530']), '1098', 'tesorero', '2026-12-10', $this->audit());
    }

    public function test_a_change_is_written_to_the_audit_log_with_the_payment_before_and_after(): void
    {
        $con = $this->database();

        $this->recorder($con)->record($this->form(), '1098', 'tesorero', '2026-12-10', $this->audit());

        $row = $con->query('SELECT modulo_id, opcion_id, usuario_id, accion, ip, nombre_funcion, fecha, consecutivo, detalle FROM auditoria')->fetch_all(MYSQLI_ASSOC);
        $this->assertCount(1, $row);
        $this->assertSame(
            ['4', '120', '7', 'editar', '10.0.0.1', 'Cambio banco egreso', '2026-12-10 09:30:00', '1520'],
            array_values(array_slice($row[0], 0, 8)),
        );
        $this->assertSame([
            'cabecera' => ['Egreso|1520', 'Fecha egreso|10/03/2026', 'Orden de pago|88', 'Tercero|10203040 - JUAN PEREZ', 'Causa|Cuenta embargada'],
            'detalle' => [
                'columnas' => ['Dato', 'Anterior', 'Nuevo'],
                'contenido' => [
                    'Forma de pago|Cheque|Transferencia',
                    'Banco|BANCO DE BOGOTA|BANCOLOMBIA',
                    'Cuenta contable|111001|111005',
                    'No. cuenta bancaria|0011-22|7788-99',
                    'No. cheque / transferencia|554|TR-77',
                ],
            ],
        ], json_decode($row[0]['detalle'], true));
    }

    public function test_a_payroll_change_is_audited_under_its_own_function(): void
    {
        $con = $this->database();

        $this->payrollRecorder($con)->record($this->form(['forma_pago' => 'cheque', 'cuenta' => '111001', 'referencia' => '901']), '1098', 'tesorero', '2026-12-10', $this->audit());

        $this->assertSame(
            [['nombre_funcion' => 'Cambio banco egreso nómina', 'consecutivo' => '1520']],
            $con->query('SELECT nombre_funcion, consecutivo FROM auditoria')->fetch_all(MYSQLI_ASSOC),
        );
        $this->assertStringContainsString('"Nómina|195"', $con->query('SELECT detalle FROM auditoria')->fetch_row()[0]);
    }

    public function test_a_refused_change_leaves_no_audit_entry(): void
    {
        $con = $this->database();

        foreach ([
            fn () => $this->recorder($con)->record($this->form(), '5555', 'auxiliar', '2026-12-10', $this->audit()),
            fn () => $this->recorder($con)->record($this->form(['forma_pago' => 'cheque', 'cuenta' => '111001', 'referencia' => '554']), '1098', 'tesorero', '2026-12-10', $this->audit()),
        ] as $refused) {
            try {
                $refused();
                $this->fail('The change was saved.');
            } catch (InvalidCambioBanco) {
            }
        }

        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM auditoria')->fetch_row()[0]);
    }

    public function test_the_change_is_undone_when_the_audit_entry_cannot_be_written(): void
    {
        $con = $this->database();
        $con->query('DROP TABLE auditoria');

        try {
            $this->recorder($con)->record($this->form(), '1098', 'tesorero', '2026-12-10', $this->audit());
            $this->fail('The change was saved without its audit entry.');
        } catch (\Throwable) {
        }

        $this->assertSame('111001', $con->query("SELECT banco FROM tesoegresos WHERE id_egreso = 1520 AND tipo_mov = '201'")->fetch_row()[0]);
        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM tesoegresos_banco')->fetch_row()[0]);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function form(array $overrides = []): array
    {
        return ['egreso' => '1520', 'forma_pago' => 'transferencia', 'cuenta' => '111005', 'referencia' => 'TR-77', 'causa' => 'Cuenta embargada', ...$overrides];
    }

    private function recorder(mysqli $con): CambioBancoRecorder
    {
        return new CambioBancoRecorder(new CambioBancoRepository($con), new PeriodoCerrado($con), new SaldoContable($this->throwawayConnection()));
    }

    private function audit(): AuditContext
    {
        return new AuditContext(4, 120, 7, '10.0.0.1', '2026-12-10 09:30:00');
    }

    private function payroll(mysqli $con): CambioBancoRepository
    {
        return new CambioBancoRepository($con, TipoEgreso::Payroll);
    }

    private function payrollRecorder(mysqli $con): CambioBancoRecorder
    {
        return new CambioBancoRecorder($this->payroll($con), new PeriodoCerrado($con), new SaldoContable($this->throwawayConnection()));
    }

    /**
     * The tables the screens read, with the columns of production that matter.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createPagoTables($con);

        $con->query('CREATE TABLE tesoegresos (
            id_egreso DOUBLE NOT NULL, id_comp DOUBLE NOT NULL DEFAULT 0, id_orden DOUBLE NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL,
            valortotal DOUBLE NOT NULL DEFAULT 0, retenciones DOUBLE NOT NULL DEFAULT 0, valorpago DOUBLE NOT NULL, concepto VARCHAR(300) NOT NULL,
            banco VARCHAR(40) NOT NULL, cheque VARCHAR(40) NOT NULL, tercero VARCHAR(40) NOT NULL, cuentabanco VARCHAR(40) NOT NULL,
            estado VARCHAR(1) NOT NULL, pago VARCHAR(20) NOT NULL, tipo_mov VARCHAR(3) NOT NULL, PRIMARY KEY (id_egreso, tipo_mov)) ENGINE=InnoDB');
        $con->query("INSERT INTO tesoegresos (id_egreso, id_orden, fecha, vigencia, valorpago, concepto, banco, cheque, tercero, cuentabanco, estado, pago, tipo_mov) VALUES
            (1520, 88, '2026-03-10', '2026', 850, 'Pago honorarios marzo', '111001', '554', '10203040', '0011-22', 'S', 'cheque', '201'),
            (1521, 89, '2026-03-11', '2026', 400, 'Pago anulado', '111001', '555', '10203040', '0011-22', 'N', 'cheque', '201'),
            (1521, 89, '2026-03-12', '2026', 400, 'Reversión', '111001', '555', '10203040', '0011-22', 'S', 'cheque', '401'),
            (1522, 90, '2026-04-02', '2026', 120, 'Compra papelería', '111005', 'TR-5', '900123', '7788-99', 'S', 'transferencia', '201')");

        $con->query("CREATE TABLE tesoegresos_banco (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_egreso DOUBLE NOT NULL, banco_ant VARCHAR(100) NOT NULL, banco_nu VARCHAR(100) NOT NULL,
            fecha_mod VARCHAR(100) NOT NULL, usuario VARCHAR(50) NOT NULL, objeto VARCHAR(400) NOT NULL, cheque_ant VARCHAR(40) NOT NULL,
            cheque_nu VARCHAR(40) NOT NULL, tipo_ant VARCHAR(40) NOT NULL, tipo_nu VARCHAR(40) NOT NULL DEFAULT '', cuentabanco_ant VARCHAR(50) NOT NULL,
            cuentanbanco_nu VARCHAR(50) NOT NULL) ENGINE=InnoDB");

        $con->query('CREATE TABLE tesoegresosnomina LIKE tesoegresos');
        $con->query("INSERT INTO tesoegresosnomina (id_egreso, id_orden, fecha, vigencia, valorpago, concepto, banco, cheque, tercero, cuentabanco, estado, pago, tipo_mov) VALUES
            (1520, 195, '2026-03-31', '2026', 2900, 'NOMINA MARZO 2026', '111005', 'TR-9', '10203040', '7788-99', 'S', 'transferencia', '201'),
            (1530, 196, '2026-04-30', '2026', 100, 'NOMINA ABRIL 2026', '111005', 'TR-10', '10203040', '7788-99', 'N', 'transferencia', '201')");
        $con->query('CREATE TABLE tesoegresosnomina_banco LIKE tesoegresos_banco');
        $con->query('CREATE TABLE tesoegresosnomina_det (id_det INT AUTO_INCREMENT PRIMARY KEY, id_egreso INT, tipo VARCHAR(2), tercero VARCHAR(20), ntercero_det VARCHAR(70),
            cuentap VARCHAR(40), cc VARCHAR(4), valor DOUBLE, estado VARCHAR(1), tipo_mov VARCHAR(3))');
        $con->query("INSERT INTO tesoegresosnomina_det (id_egreso, tipo, tercero, ntercero_det, cuentap, cc, valor, estado, tipo_mov) VALUES
            (1520, '01', '10203040', '10203040', '2.1.2.02', '02', 2600, 'S', '201'),
            (1520, '05', '777', 'FONDO 777', '2.1.1.05', '02', 300, 'S', '201'),
            (1520, '01', '10203040', '10203040', '2.1.2.02', '02', 999, 'N', '201')");

        $con->query('CREATE TABLE terceros (cedulanit VARCHAR(30), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(200), persona INT NOT NULL DEFAULT 2)');
        $con->query("INSERT INTO terceros (cedulanit, nombre1, nombre2, apellido1, apellido2, razonsocial) VALUES
            ('10203040', 'JUAN', '', 'PEREZ', '', ''),
            ('900123', '', '', '', '', 'SUMINISTROS SAS'),
            ('800100', '', '', '', '', 'BANCO DE BOGOTA'),
            ('800200', '', '', '', '', 'BANCOLOMBIA')");
        $con->query('CREATE TABLE terceros_cuentasban (cedulanit VARCHAR(30), cuentaban VARCHAR(200))');
        $con->query("INSERT INTO terceros_cuentasban VALUES ('10203040', 'AHORROS 000'), ('10203040', 'AHORROS 123')");

        $con->query('CREATE TABLE tesoordenpago (id_orden FLOAT NOT NULL, tercero VARCHAR(30), valorpagar DOUBLE, valorretenciones DOUBLE, tipo_mov VARCHAR(3))');
        $con->query("INSERT INTO tesoordenpago VALUES (88, '10203040', 1000, 150, '201'), (88, '10203040', 1000, 150, '401')");
        $con->query('CREATE TABLE tesoordenpago_det (id_det INT AUTO_INCREMENT PRIMARY KEY, id_orden FLOAT, cuentap VARCHAR(40), valor DOUBLE, tipo_mov VARCHAR(3), fuente VARCHAR(100))');
        $con->query("INSERT INTO tesoordenpago_det (id_orden, cuentap, valor, tipo_mov, fuente) VALUES
            (88, '2.1.2.02', 700, '201', '1.2.1.0.00'), (88, '2.1.2.02', 300, '201', '1.2.4.3.03'), (88, '2.1.2.02', 1000, '401', '1.2.1.0.00')");
        $con->query('CREATE TABLE cuentasccpet (codigo VARCHAR(40), nombre VARCHAR(200), version INT)');
        $con->query("INSERT INTO cuentasccpet VALUES ('2.1.2.02', 'Versión vieja', 1), ('2.1.2.02', 'Adquisición de servicios', 2)");
        $con->query('CREATE TABLE ccpet_fuentes (id_fuente VARCHAR(100), fuente_financiacion VARCHAR(200))');
        $con->query("INSERT INTO ccpet_fuentes VALUES ('1.2.1.0.00', 'Libre destinación')");
        $con->query('CREATE TABLE ccpet_fuentes_cuipo (codigo_fuente VARCHAR(100), nombre VARCHAR(200))');
        $con->query("INSERT INTO ccpet_fuentes_cuipo VALUES ('1.2.4.3.03', 'SGP Salud')");

        $con->query('CREATE TABLE tesobancosctas (cuenta VARCHAR(20) PRIMARY KEY, tercero VARCHAR(30), ncuentaban VARCHAR(50), tipo VARCHAR(15), estado VARCHAR(1))');
        $con->query("INSERT INTO tesobancosctas VALUES
            ('111001', '800100', '0011-22', 'Corriente', 'S'),
            ('111005', '800200', '7788-99', 'Ahorros', 'S'),
            ('111009', '800200', '0000-00', 'Corriente', 'N')");

        $con->query('CREATE TABLE comprobante_det (id_det INT AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(30), detalle VARCHAR(300), cheque VARCHAR(40), valdebito DOUBLE NOT NULL DEFAULT 0, valcredito DOUBLE NOT NULL DEFAULT 0, tipo_comp INT, numerotipo DOUBLE, conciliacion_cierre INT NULL) ENGINE=InnoDB');
        $con->query("INSERT INTO comprobante_det (cuenta, detalle, cheque, tipo_comp, numerotipo) VALUES
            ('111001', 'Pago Banco egreso 1520', '554', 6, 1520),
            ('240101', 'Cuenta por pagar', '', 6, 1520),
            ('111001', 'Pago Banco egreso 1522', 'TR-5', 6, 1522),
            ('111005', 'Pago Banco ', 'TR-9', 17, 1520),
            ('111005', 'Banco SALUD EMPLEADO', 'TR-9', 17, 1520),
            ('250501', 'Nomina por pagar', '', 17, 1520)");
        // The active header of every voucher, which VoucherStore checks before moving its lines.
        $con->query('CREATE TABLE comprobante_cab (id_comp INT AUTO_INCREMENT PRIMARY KEY, numerotipo DOUBLE, tipo_comp INT, fecha DATE, concepto VARCHAR(300), estado VARCHAR(1)) ENGINE=InnoDB');
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, estado) SELECT DISTINCT numerotipo, tipo_comp, '2026-12-01', '', '1' FROM comprobante_det");
        $con->query("UPDATE comprobante_det SET valcredito = 850 WHERE detalle = 'Pago Banco egreso 1520'");
        $con->query("UPDATE comprobante_det SET valcredito = 1450 WHERE tipo_comp = 17 AND cuenta = '111005'");
        $this->seedBankFunds($con, ['111001', '111005'], 5000);

        $con->query('CREATE TABLE dominios (nombre_dominio VARCHAR(50), valor_inicial VARCHAR(50), valor_final VARCHAR(50), tipo VARCHAR(10))');
        $con->query("INSERT INTO dominios VALUES ('PERMISO_MODIFICA_DOC', '1098', '2025-01-01', '2026'), ('PERMISO_MODIFICA_DOC', '5555', '2026-06-30', '2026')");

        $con->query("CREATE TABLE auditoria (
            id BIGINT AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
            accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar'), ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300),
            fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL) ENGINE=InnoDB");

        return $con;
    }

    public function test_the_new_account_needs_book_balance_for_the_payment(): void
    {
        $con = $this->database();
        $con->query("UPDATE comprobante_det SET valdebito = 3749.99 WHERE tipo_comp = 102 AND cuenta = '111005'");

        // De la 111005 ya salieron 2.900 de la nómina: quedan 849,99 y el egreso es de 850.
        try {
            $this->recorder($con)->record($this->form(), '1098', 'tesorero', '2026-12-10', $this->audit());
            $this->fail('Se cambió a una cuenta sin saldo.');
        } catch (InvalidCambioBanco $e) {
            $this->assertStringContainsString('La cuenta bancaria 7788-99 (111005) no tiene saldo contable', $e->getMessage());
        }
        $this->assertSame('111001', $con->query("SELECT banco FROM tesoegresos WHERE id_egreso = 1520 AND tipo_mov = '201'")->fetch_row()[0]);

        // Cambiar solo la referencia no mueve dinero.
        $con->query('UPDATE comprobante_det SET valdebito = 0 WHERE tipo_comp = 102');
        $this->recorder($con)->record($this->form(['forma_pago' => 'cheque', 'cuenta' => '111001', 'referencia' => '700']), '1098', 'tesorero', '2026-12-10', $this->audit());
        $this->assertSame('700', $con->query("SELECT cheque FROM tesoegresos WHERE id_egreso = 1520 AND tipo_mov = '201'")->fetch_row()[0]);
    }
}
