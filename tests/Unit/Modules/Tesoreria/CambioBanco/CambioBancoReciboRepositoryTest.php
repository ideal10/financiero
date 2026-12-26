<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CambioBanco;

use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use App\Audit\AuditContext;
use App\Identity\User;
use App\Identity\UserDirectory;
use Modules\Tesoreria\CambioBanco\CuentaBancariaDirectory;
use Modules\Tesoreria\CambioBanco\CambioBancoSearch;
use Modules\Tesoreria\CambioBanco\InvalidCambioBanco;
use Modules\Tesoreria\CambioBanco\CambioBancoReciboRecorder;
use Modules\Tesoreria\CambioBanco\CambioBancoReciboRepository;
use Modules\Tesoreria\CambioBanco\CambioBancoReciboRequest;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Identity\InMemoryUserDirectory;
use Tests\Unit\ThrowawayDatabase;

final class CambioBancoReciboRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_lists_every_receipt_newest_first_with_its_third_party(): void
    {
        $result = (new CambioBancoReciboRepository($this->database(), $this->users()))->receipts(new CambioBancoSearch());

        $this->assertSame([703, 702, 701, 700], array_map(fn ($row) => $row->number, $result['rows']));
        $this->assertSame(
            ['number' => 700, 'settlement' => 50, 'type' => 'Predial', 'date' => '2026-03-10', 'third_party' => '10203040', 'third_party_name' => 'JUAN PEREZ',
                'value' => 1000.0, 'concept' => 'Predial vigencia 2026', 'status' => 'S', 'status_label' => 'Activo'],
            $result['rows'][3]->toArray(),
        );
        $this->assertSame(['SUMINISTROS SAS', 'Anulado'], [$result['rows'][1]->thirdPartyName, $result['rows'][1]->toArray()['status_label']]);
        $this->assertSame(4, $result['pagination']->total);
    }

    public function test_it_filters_by_number_or_concept_and_by_third_party(): void
    {
        $repository = new CambioBancoReciboRepository($this->database(), $this->users());

        $byConcept = $repository->receipts(new CambioBancoSearch(term: 'predial'));
        $byNumber = $repository->receipts(new CambioBancoSearch(term: '701'));
        $byThirdParty = $repository->receipts(new CambioBancoSearch(thirdParty: 'suministros'));
        $byDocument = $repository->receipts(new CambioBancoSearch(thirdParty: '10203040'));

        $this->assertSame([700], array_map(fn ($row) => $row->number, $byConcept['rows']));
        $this->assertSame([701], array_map(fn ($row) => $row->number, $byNumber['rows']));
        $this->assertSame([703, 702, 701], array_map(fn ($row) => $row->number, $byThirdParty['rows']));
        $this->assertSame([700], array_map(fn ($row) => $row->number, $byDocument['rows']));
    }

    public function test_quotes_and_wildcards_in_the_search_are_plain_text(): void
    {
        $repository = new CambioBancoReciboRepository($this->database(), $this->users());

        $this->assertSame([], $repository->receipts(new CambioBancoSearch(term: "' OR '1'='1"))['rows']);
        $this->assertSame([], $repository->receipts(new CambioBancoSearch(thirdParty: '%'))['rows']);
    }

    public function test_it_pages_the_results(): void
    {
        $result = (new CambioBancoReciboRepository($this->database(), $this->users()))->receipts(new CambioBancoSearch(page: 2, perPage: 3));

        $this->assertSame([700], array_map(fn ($row) => $row->number, $result['rows']));
        $this->assertSame(2, $result['pagination']->totalPages());
    }

    public function test_no_page_size_returns_every_row_for_the_excel(): void
    {
        $repository = new CambioBancoReciboRepository($this->database(), $this->users());

        $this->assertSame([703, 702, 701, 700], array_map(fn ($row) => $row->number, $repository->receipts(new CambioBancoSearch(perPage: null))['rows']));
        $this->assertSame(1, $repository->receipts(new CambioBancoSearch(perPage: null))['pagination']->totalPages());
    }

    public function test_it_reads_a_property_tax_receipt_with_its_income_lines_and_bank_account(): void
    {
        $receipt = (new CambioBancoReciboRepository($this->database(), $this->users()))->receipt(700);

        $this->assertNotNull($receipt);
        $this->assertSame(['2026', '2026-03-10', 'S', 'banco', 50, '1', '111001', '0011-22', '10203040', 'JUAN PEREZ', 1000.0], [
            $receipt->fiscalYear, $receipt->date, $receipt->status, $receipt->collectedBy, $receipt->settlement, $receipt->type,
            $receipt->account, $receipt->bankAccountNumber, $receipt->thirdParty, $receipt->thirdPartyName, $receipt->value,
        ]);
        $this->assertSame([
            ['code' => '01', 'name' => 'Impuesto predial', 'value' => 800.0],
            ['code' => '02', 'name' => 'Sobretasa ambiental', 'value' => 200.0],
        ], $receipt->items);
        $this->assertSame([], $receipt->changes);
        $this->assertNull($receipt->changeBlocker());
    }

    public function test_an_industry_and_commerce_receipt_shows_one_installment_of_its_settlement(): void
    {
        $receipt = (new CambioBancoReciboRepository($this->database(), $this->users()))->receipt(701);

        $this->assertSame([['code' => '02', 'name' => 'IMPUESTO INDUSTRIA Y COMERCIO', 'value' => 300.0]], $receipt?->items);
        $this->assertSame('SUMINISTROS SAS', $receipt->thirdPartyName);
    }

    public function test_another_collection_receipt_shows_the_lines_of_its_collection(): void
    {
        $receipt = (new CambioBancoReciboRepository($this->database(), $this->users()))->receipt(702);

        $this->assertSame([['code' => '15', 'name' => 'CERTIFICACIONES', 'value' => 500.0]], $receipt?->items);
        $this->assertSame('Solo se puede cambiar el banco de un recibo activo.', $receipt->changeBlocker());
    }

    public function test_there_is_no_receipt_with_an_unknown_number(): void
    {
        $this->assertNull((new CambioBancoReciboRepository($this->database(), $this->users()))->receipt(9999));
    }

    public function test_it_steps_to_the_neighbouring_receipts(): void
    {
        $repository = new CambioBancoReciboRepository($this->database(), $this->users());

        $this->assertSame(['previous' => 700, 'next' => 702], $repository->neighbours(701));
        $this->assertSame(['previous' => 702, 'next' => null], $repository->neighbours(703));
    }

    public function test_it_moves_the_receipt_and_its_voucher_bank_lines_and_logs_the_change(): void
    {
        $con = $this->database();

        $this->recorder($con)->record($this->form(), '1098', $this->audit());

        $this->assertSame('111005', $con->query('SELECT cuentabanco FROM tesoreciboscaja WHERE id_recibos = 700')->fetch_row()[0]);
        $this->assertSame(
            [['cuenta' => '111005'], ['cuenta' => '111005'], ['cuenta' => '410507']],
            $con->query('SELECT cuenta FROM comprobante_det WHERE tipo_comp = 5 AND numerotipo = 700 ORDER BY id_det')->fetch_all(MYSQLI_ASSOC),
        );
        $this->assertSame(
            ['111001', '111001'],
            [
                $con->query('SELECT cuenta FROM comprobante_det WHERE tipo_comp = 6 AND numerotipo = 700')->fetch_row()[0],
                $con->query('SELECT cuenta FROM comprobante_det WHERE tipo_comp = 5 AND numerotipo = 702')->fetch_row()[0],
            ],
            'A voucher of another receipt or another type was changed too.',
        );
        $this->assertSame(
            [['id_recibos' => '700', 'fecha_mod' => '2026-12-10 09:30:00', 'usuario' => '1098', 'cuentabanco_ant' => '0011-22', 'cuentabanco_nu' => '7788-99',
                'concepto' => 'Error de digitación', 'recaudo_ant' => 'banco', 'recaudo_nu' => '0']],
            $con->query('SELECT id_recibos, fecha_mod, usuario, cuentabanco_ant, cuentabanco_nu, concepto, recaudo_ant, recaudo_nu FROM tesoreciboscaja_banco')->fetch_all(MYSQLI_ASSOC),
        );

        $changes = (new CambioBancoReciboRepository($con, $this->users()))->receipt(700)?->changes;
        $this->assertCount(1, $changes);
        $this->assertSame('Tesorero Uno', $changes[0]->user);
    }

    public function test_a_receipt_may_be_changed_again(): void
    {
        $con = $this->database();
        $this->recorder($con)->record($this->form(), '1098', $this->audit());

        $this->recorder($con)->record($this->form(['cuenta' => '111001', 'causa' => 'Se devuelve']), '1098', $this->audit());

        $this->assertSame('111001', $con->query('SELECT cuentabanco FROM tesoreciboscaja WHERE id_recibos = 700')->fetch_row()[0]);
        $this->assertSame(
            [['cuentabanco_ant' => '0011-22', 'cuentabanco_nu' => '7788-99'], ['cuentabanco_ant' => '7788-99', 'cuentabanco_nu' => '0011-22']],
            $con->query('SELECT cuentabanco_ant, cuentabanco_nu FROM tesoreciboscaja_banco ORDER BY id')->fetch_all(MYSQLI_ASSOC),
        );
    }

    public function test_the_change_history_lists_the_logged_changes_newest_first(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, estado) VALUES (701, 5, '2026-04-02', '', '1')");
        $this->recorder($con)->record($this->form(), '1098', $this->audit());
        $this->recorder($con)->record($this->form(['recibo' => '701', 'cuenta' => '111001']), '4444', $this->audit());

        $repository = new CambioBancoReciboRepository($con, $this->users());
        $all = $repository->changes(new CambioBancoSearch());
        $bySettlement = $repository->changes(new CambioBancoSearch(term: '60'));
        $byThirdParty = $repository->changes(new CambioBancoSearch(thirdParty: 'perez'));

        $this->assertSame([701, 700], array_map(fn ($row) => $row->receipt, $all['rows']));
        $this->assertSame(['4444', 'SUMINISTROS SAS', '2026-04-02'], [$all['rows'][0]->user, $all['rows'][0]->thirdPartyName, $all['rows'][0]->receiptDate]);
        $this->assertSame([701], array_map(fn ($row) => $row->receipt, $bySettlement['rows']));
        $this->assertSame([700], array_map(fn ($row) => $row->receipt, $byThirdParty['rows']));
    }

    public function test_a_receipt_without_an_active_voucher_is_refused(): void
    {
        $con = $this->database();
        $con->query("UPDATE comprobante_cab SET estado = '0' WHERE tipo_comp = 5 AND numerotipo = 700");

        try {
            $this->recorder($con)->record($this->form(), '1098', $this->audit());
            $this->fail('The bank of a receipt without an active voucher was changed.');
        } catch (InvalidCambioBanco $e) {
            $this->assertSame(ComprobanteStore::NOT_FOUND, $e->getMessage());
        }

        $this->assertSame('111001', $con->query('SELECT cuentabanco FROM tesoreciboscaja WHERE id_recibos = 700')->fetch_row()[0]);
        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM tesoreciboscaja_banco')->fetch_row()[0]);
    }

    public function test_nothing_is_saved_in_a_closed_period(): void
    {
        $con = $this->database();

        try {
            $this->recorder($con)->record($this->form(), '5555', $this->audit());
            $this->fail('The change was saved in a closed period.');
        } catch (InvalidCambioBanco $e) {
            $this->assertStringContainsString('cerrado', $e->getMessage());
        }

        $this->assertSame('111001', $con->query('SELECT cuentabanco FROM tesoreciboscaja WHERE id_recibos = 700')->fetch_row()[0]);
        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM tesoreciboscaja_banco')->fetch_row()[0]);
    }

    public function test_a_request_for_the_same_account_is_refused(): void
    {
        $this->expectExceptionObject(new InvalidCambioBanco('El recibo ya está en esa cuenta bancaria.'));

        $this->recorder($this->database())->record($this->form(['cuenta' => '111001']), '1098', $this->audit());
    }

    public function test_an_annulled_receipt_is_refused(): void
    {
        $this->expectExceptionObject(new InvalidCambioBanco('Solo se puede cambiar el banco de un recibo activo.'));

        $this->recorder($this->database())->record($this->form(['recibo' => '702']), '1098', $this->audit());
    }

    public function test_a_receipt_collected_in_cash_moves_to_the_bank_with_its_cash_lines(): void
    {
        $con = $this->database();

        $this->recorder($con)->record($this->form(['recibo' => '703']), '1098', $this->audit());

        $this->assertSame(
            [['recaudado' => 'banco', 'cuentacaja' => '', 'cuentabanco' => '111005']],
            $con->query('SELECT recaudado, cuentacaja, cuentabanco FROM tesoreciboscaja WHERE id_recibos = 703')->fetch_all(MYSQLI_ASSOC),
        );
        $this->assertSame(
            [['cuenta' => '111005'], ['cuenta' => '111005'], ['cuenta' => '410507']],
            $con->query('SELECT cuenta FROM comprobante_det WHERE tipo_comp = 5 AND numerotipo = 703 ORDER BY id_det')->fetch_all(MYSQLI_ASSOC),
        );
        $this->assertSame(
            [['cuentabanco_ant' => '110505', 'cuentabanco_nu' => '7788-99', 'recaudo_ant' => 'caja']],
            $con->query('SELECT cuentabanco_ant, cuentabanco_nu, recaudo_ant FROM tesoreciboscaja_banco')->fetch_all(MYSQLI_ASSOC),
        );
        $this->assertStringContainsString(
            '"Recaudado|Caja|Banco","Banco||BANCOLOMBIA","Cuenta contable|110505|111005"',
            $con->query('SELECT detalle FROM auditoria')->fetch_row()[0],
        );

        $receipt = (new CambioBancoReciboRepository($con, $this->users()))->receipt(703);
        $this->assertSame(['banco', '7788-99', null], [$receipt?->collectedBy, $receipt->bankAccountNumber, $receipt->changeBlocker()]);
    }

    public function test_a_cash_receipt_shows_its_cash_account_and_no_bank(): void
    {
        $receipt = (new CambioBancoReciboRepository($this->database(), $this->users()))->receipt(703);

        $this->assertSame(['caja', '110505', '', '', '110505'], [
            $receipt?->collectedBy, $receipt->cashAccount, $receipt->account, $receipt->bankAccountNumber, $receipt->voucherAccount(),
        ]);
        $this->assertNull($receipt->changeBlocker());
    }

    public function test_a_receipt_whose_bank_changed_meanwhile_is_refused(): void
    {
        $con = $this->database();
        $repository = new CambioBancoReciboRepository($con, $this->users());
        $current = $repository->receipt(700);
        $request = CambioBancoReciboRequest::fromInput($this->form(), $repository->bankAccounts());
        $con->query("UPDATE tesoreciboscaja SET cuentabanco = '111005' WHERE id_recibos = 700");

        try {
            $repository->record($request, $current, '1098', '2026-12-10 09:30:00', WriteGuard::forUser(new PeriodoCerrado($con), '1098'));
            $this->fail('A stale change was saved.');
        } catch (InvalidCambioBanco $e) {
            $this->assertStringContainsString('cambió mientras lo editaba', $e->getMessage());
        }

        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM tesoreciboscaja_banco')->fetch_row()[0]);
    }

    public function test_a_change_is_written_to_the_audit_log_with_the_bank_before_and_after(): void
    {
        $con = $this->database();

        $this->recorder($con)->record($this->form(), '1098', $this->audit());

        $row = $con->query('SELECT modulo_id, opcion_id, usuario_id, accion, ip, nombre_funcion, fecha, consecutivo, detalle FROM auditoria')->fetch_all(MYSQLI_ASSOC);
        $this->assertCount(1, $row);
        $this->assertSame(
            ['4', '120', '7', 'editar', '10.0.0.1', 'Cambio banco recibo de caja', '2026-12-10 09:30:00', '700'],
            array_values(array_slice($row[0], 0, 8)),
        );
        $this->assertSame([
            'cabecera' => ['Recibo|700', 'Fecha recibo|10/03/2026', 'Liquidación|50', 'Tipo|Predial', 'Tercero|10203040 - JUAN PEREZ', 'Causa|Error de digitación'],
            'detalle' => [
                'columnas' => ['Dato', 'Anterior', 'Nuevo'],
                'contenido' => [
                    'Recaudado|Banco|Banco',
                    'Banco|BANCO DE BOGOTA|BANCOLOMBIA',
                    'Cuenta contable|111001|111005',
                    'No. cuenta bancaria|0011-22|7788-99',
                ],
            ],
        ], json_decode($row[0]['detalle'], true));
    }

    public function test_the_change_is_undone_when_the_audit_entry_cannot_be_written(): void
    {
        $con = $this->database();
        $con->query('DROP TABLE auditoria');

        try {
            $this->recorder($con)->record($this->form(), '1098', $this->audit());
            $this->fail('The change was saved without its audit entry.');
        } catch (\Throwable) {
        }

        $this->assertSame('111001', $con->query('SELECT cuentabanco FROM tesoreciboscaja WHERE id_recibos = 700')->fetch_row()[0]);
        $this->assertSame('111001', $con->query('SELECT cuenta FROM comprobante_det WHERE tipo_comp = 5 AND numerotipo = 700 ORDER BY id_det LIMIT 1')->fetch_row()[0]);
        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM tesoreciboscaja_banco')->fetch_row()[0]);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function form(array $overrides = []): array
    {
        return ['recibo' => '700', 'cuenta' => '111005', 'causa' => 'Error de digitación', ...$overrides];
    }

    private function recorder(mysqli $con): CambioBancoReciboRecorder
    {
        return new CambioBancoReciboRecorder(new CambioBancoReciboRepository($con, $this->users()), new PeriodoCerrado($con), new CuentaBancariaDirectory($con));
    }

    /**
     * The directory the change history names its users from: only document 1098 has a user.
     */
    private function users(): UserDirectory
    {
        return new InMemoryUserDirectory(new User(
            localId: 1,
            document: '1098',
            username: 'tesorero',
            displayName: 'Tesorero Uno',
            email: null,
            photo: null,
            roleId: 1,
            roleName: 'Tesorero',
            active: true,
        ));
    }

    private function audit(): AuditContext
    {
        return new AuditContext(4, 120, 7, '10.0.0.1', '2026-12-10 09:30:00');
    }

    /**
     * The tables the screens read, with the columns of production that matter.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();

        $con->query('CREATE TABLE tesoreciboscaja (
            id_recibos FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_comp FLOAT NOT NULL DEFAULT 0, fecha DATE NOT NULL, vigencia INT NOT NULL,
            id_recaudo DOUBLE NOT NULL, recaudado VARCHAR(8) NOT NULL, cuentacaja VARCHAR(30) NOT NULL, cuentabanco VARCHAR(30) NOT NULL,
            valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo VARCHAR(10) NOT NULL, descripcion VARCHAR(100) NOT NULL,
            usuario VARCHAR(20) NOT NULL DEFAULT \'\', tipo_mov VARCHAR(3) NOT NULL DEFAULT \'\', contribuyente VARCHAR(40) NOT NULL DEFAULT \'\') ENGINE=InnoDB');
        $con->query("INSERT INTO tesoreciboscaja (id_recibos, fecha, vigencia, id_recaudo, recaudado, cuentacaja, cuentabanco, valor, estado, tipo, descripcion) VALUES
            (700, '2026-03-10', 2026, 50, 'banco', '', '111001', 1000, 'S', '1', 'Predial vigencia 2026'),
            (701, '2026-04-02', 2026, 60, 'banco', '', '111005', 300, 'S', '2', 'Industria y comercio cuota 1'),
            (702, '2026-04-03', 2026, 70, 'banco', '', '111001', 500, 'N', '3', 'Certificado anulado'),
            (703, '2026-04-04', 2026, 71, 'caja', '110505', '', 500, 'S', '3', 'Certificado en caja')");
        $con->query('CREATE TABLE tesoreciboscaja_det (id_det INT AUTO_INCREMENT PRIMARY KEY, id_recibos FLOAT NOT NULL, ingreso VARCHAR(10) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL)');
        $con->query("INSERT INTO tesoreciboscaja_det (id_recibos, ingreso, valor, estado) VALUES (700, '01', 800, 'S'), (700, '02', 200, 'S'), (701, '01', 300, 'S')");
        $con->query("CREATE TABLE tesoreciboscaja_banco (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recibos FLOAT NOT NULL, fecha_mod VARCHAR(30) NOT NULL, usuario VARCHAR(40) NOT NULL,
            cuentabanco_ant VARCHAR(30) NOT NULL, cuentabanco_nu VARCHAR(30) NOT NULL, concepto VARCHAR(200) NOT NULL,
            recaudo_ant VARCHAR(20) NOT NULL, recaudo_nu INT NOT NULL) ENGINE=InnoDB");

        $con->query('CREATE TABLE tesoliquidapredial (idpredial INT PRIMARY KEY, tercero VARCHAR(30))');
        $con->query("INSERT INTO tesoliquidapredial VALUES (50, '10203040')");
        $con->query('CREATE TABLE tesoindustria (id_industria INT PRIMARY KEY, tercero VARCHAR(30), valortotal DOUBLE, ncuotas INT)');
        $con->query("INSERT INTO tesoindustria VALUES (60, '900123', 900, 3)");
        $con->query('CREATE TABLE tesorecaudos (id_recaudo INT PRIMARY KEY, tercero VARCHAR(30))');
        $con->query("INSERT INTO tesorecaudos VALUES (70, '900123'), (71, '900123')");
        $con->query('CREATE TABLE tesorecaudos_det (id_det INT AUTO_INCREMENT PRIMARY KEY, id_recaudo INT, ingreso VARCHAR(10), valor DOUBLE)');
        $con->query("INSERT INTO tesorecaudos_det (id_recaudo, ingreso, valor) VALUES (70, '15', 500), (71, '15', 500)");
        $con->query('CREATE TABLE tesoingresos_predial (codigo VARCHAR(10), nombre VARCHAR(200))');
        $con->query("INSERT INTO tesoingresos_predial VALUES ('01', 'Impuesto predial'), ('02', 'Sobretasa ambiental')");
        $con->query('CREATE TABLE tesoingresos (codigo VARCHAR(10), nombre VARCHAR(200))');
        $con->query("INSERT INTO tesoingresos VALUES ('02', 'IMPUESTO INDUSTRIA Y COMERCIO'), ('15', 'CERTIFICACIONES')");

        $con->query('CREATE TABLE terceros (cedulanit VARCHAR(30), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(200), persona INT NOT NULL DEFAULT 2)');
        $con->query("INSERT INTO terceros (cedulanit, nombre1, nombre2, apellido1, apellido2, razonsocial) VALUES
            ('10203040', 'JUAN', '', 'PEREZ', '', ''),
            ('900123', '', '', '', '', 'SUMINISTROS SAS'),
            ('800100', '', '', '', '', 'BANCO DE BOGOTA'),
            ('800200', '', '', '', '', 'BANCOLOMBIA')");

        $con->query('CREATE TABLE tesobancosctas (cuenta VARCHAR(20) PRIMARY KEY, tercero VARCHAR(30), ncuentaban VARCHAR(50), tipo VARCHAR(15), estado VARCHAR(1))');
        $con->query("INSERT INTO tesobancosctas VALUES
            ('111001', '800100', '0011-22', 'Corriente', 'S'),
            ('111005', '800200', '7788-99', 'Ahorros', 'S'),
            ('111009', '800200', '0000-00', 'Corriente', 'N')");

        $con->query('CREATE TABLE comprobante_det (id_det INT AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(30), detalle VARCHAR(300), tipo_comp INT, numerotipo DOUBLE, conciliacion_cierre INT NULL) ENGINE=InnoDB');
        $con->query("INSERT INTO comprobante_det (cuenta, detalle, tipo_comp, numerotipo) VALUES
            ('111001', 'Ingreso impuesto predial', 5, 700),
            ('111001', 'Ingreso sobretasa ambiental', 5, 700),
            ('410507', 'Impuesto predial', 5, 700),
            ('111001', 'Ingreso certificado', 5, 702),
            ('110505', 'Ingreso certificado', 5, 703),
            ('110505', 'Ingreso costo impresión', 5, 703),
            ('410507', 'Certificados', 5, 703),
            ('111001', 'Pago Banco egreso 700', 6, 700)");
        // The active header of every voucher, which ComprobanteStore checks before moving its lines.
        $con->query('CREATE TABLE comprobante_cab (id_comp INT AUTO_INCREMENT PRIMARY KEY, numerotipo DOUBLE, tipo_comp INT, fecha DATE, concepto VARCHAR(300), estado VARCHAR(1)) ENGINE=InnoDB');
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, estado) SELECT DISTINCT numerotipo, tipo_comp, '2026-12-01', '', '1' FROM comprobante_det");

        $con->query('CREATE TABLE dominios (nombre_dominio VARCHAR(50), valor_inicial VARCHAR(50), valor_final VARCHAR(50), tipo VARCHAR(10))');
        $con->query("INSERT INTO dominios VALUES
            ('PERMISO_MODIFICA_DOC', '1098', '2025-01-01', '2026'),
            ('PERMISO_MODIFICA_DOC', '4444', '2025-01-01', '2026'),
            ('PERMISO_MODIFICA_DOC', '5555', '2026-06-30', '2026')");

        $con->query("CREATE TABLE auditoria (
            id BIGINT AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
            accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar'), ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300),
            fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL) ENGINE=InnoDB");

        return $con;
    }
}
