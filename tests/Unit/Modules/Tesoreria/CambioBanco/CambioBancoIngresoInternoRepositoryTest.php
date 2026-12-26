<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CambioBanco;

use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\WriteGuard;
use App\Audit\AuditContext;
use App\Identity\User;
use App\Identity\UserDirectory;
use Modules\Tesoreria\CambioBanco\CuentaBancariaDirectory;
use Modules\Tesoreria\CambioBanco\CambioBancoSearch;
use Modules\Tesoreria\CambioBanco\CambioBancoIngresoInternoRecorder;
use Modules\Tesoreria\CambioBanco\CambioBancoIngresoInternoRepository;
use Modules\Tesoreria\CambioBanco\InvalidCambioBanco;
use Modules\Tesoreria\CambioBanco\CambioBancoReciboRequest;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Identity\InMemoryUserDirectory;
use Tests\Unit\ThrowawayDatabase;

final class CambioBancoIngresoInternoRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_lists_every_receipt_once_newest_first_with_its_collection(): void
    {
        $result = (new CambioBancoIngresoInternoRepository($this->database(), $this->users()))->receipts(new CambioBancoSearch());

        $this->assertSame([805, 804, 803, 802, 801, 800], array_map(fn ($row) => $row->number, $result['rows']));
        $this->assertSame(
            ['number' => 800, 'settlement' => 50, 'date' => '2026-03-10', 'collected_by' => 'banco', 'third_party' => '10203040', 'third_party_name' => 'JUAN PEREZ',
                'value' => 1000.0, 'concept' => 'Arriendo plaza de mercado', 'status' => 'S', 'status_label' => 'Activo'],
            $result['rows'][5]->toArray(),
        );
        $this->assertSame('Reversado', $result['rows'][1]->toArray()['status_label']);
    }

    public function test_it_filters_by_number_or_concept_and_by_third_party(): void
    {
        $repository = new CambioBancoIngresoInternoRepository($this->database(), $this->users());

        $this->assertSame([800], array_map(fn ($row) => $row->number, $repository->receipts(new CambioBancoSearch(term: 'plaza'))['rows']));
        $this->assertSame([801], array_map(fn ($row) => $row->number, $repository->receipts(new CambioBancoSearch(term: '801'))['rows']));
        $this->assertSame([805, 802], array_map(fn ($row) => $row->number, $repository->receipts(new CambioBancoSearch(thirdParty: 'suministros'))['rows']));
        $this->assertSame([], $repository->receipts(new CambioBancoSearch(term: "' OR '1'='1"))['rows']);
    }

    public function test_it_reads_a_receipt_with_its_bank_and_income_lines(): void
    {
        $receipt = (new CambioBancoIngresoInternoRepository($this->database(), $this->users()))->receipt(800);

        $this->assertNotNull($receipt);
        $this->assertSame(['2026', '2026-03-10', 'S', 'banco', 50, 'Arriendo plaza de mercado', '111001', '0011-22', 'BANCO DE BOGOTA', true, '10203040', 'JUAN PEREZ'], [
            $receipt->fiscalYear, $receipt->date, $receipt->status, $receipt->collectedBy, $receipt->settlement, $receipt->concept,
            $receipt->account, $receipt->bankAccount?->number, $receipt->bankAccount?->bank, $receipt->voucherPostsToAccount, $receipt->thirdParty, $receipt->thirdPartyName,
        ]);
        $this->assertSame([
            ['code' => '12', 'name' => 'ARRIENDOS', 'value' => 700.0],
            ['code' => '13', 'name' => 'PLAZA DE MERCADO', 'value' => 300.0],
        ], $receipt->items);
        $this->assertNull($receipt->changeBlocker());
    }

    public function test_only_an_active_receipt_collected_by_bank_whose_voucher_posts_to_it_can_be_changed(): void
    {
        $repository = new CambioBancoIngresoInternoRepository($this->database(), $this->users());

        $this->assertSame('Solo se puede cambiar el banco de un recibo activo.', $repository->receipt(801)?->changeBlocker());
        $this->assertSame('El recibo se recaudó por caja: no tiene banco que cambiar.', $repository->receipt(802)?->changeBlocker());
        $this->assertStringContainsString('no tiene líneas en su cuenta bancaria (111001)', (string) $repository->receipt(803)?->changeBlocker());
        $this->assertSame('Solo se puede cambiar el banco de un recibo activo.', $repository->receipt(804)?->changeBlocker());
        $this->assertNull($repository->receipt(805)?->changeBlocker(), 'An inactive bank account can be left.');
        $this->assertNull($repository->receipt(9999));
    }

    public function test_it_steps_to_the_neighbouring_receipts(): void
    {
        $this->assertSame(['previous' => 802, 'next' => 804], (new CambioBancoIngresoInternoRepository($this->database(), $this->users()))->neighbours(803));
    }

    public function test_it_moves_the_receipt_and_its_voucher_bank_lines_and_logs_the_change(): void
    {
        $con = $this->database();

        $this->recorder($con)->record($this->form(), '1098', $this->audit());

        $this->assertSame('111005', $con->query("SELECT cuentabanco FROM tesosinreciboscaja WHERE id_recibos = 800 AND tipo_mov = '101'")->fetch_row()[0]);
        $this->assertSame(
            [['cuenta' => '111005'], ['cuenta' => '111005'], ['cuenta' => '410505']],
            $con->query('SELECT cuenta FROM comprobante_det WHERE tipo_comp = 25 AND numerotipo = 800 ORDER BY id_det')->fetch_all(MYSQLI_ASSOC),
        );
        $this->assertSame('111001', $con->query('SELECT cuenta FROM comprobante_det WHERE tipo_comp = 5 AND numerotipo = 800')->fetch_row()[0], 'A voucher of another type was changed too.');
        $this->assertSame(
            [['id_recibos' => '800', 'fecha_mod' => '2026-12-10 09:30:00', 'usuario' => '1098', 'cuentabanco_ant' => '0011-22', 'cuentabanco_nu' => '7788-99', 'concepto' => 'Error de digitación']],
            $con->query('SELECT id_recibos, fecha_mod, usuario, cuentabanco_ant, cuentabanco_nu, concepto FROM tesosinreciboscaja_banco')->fetch_all(MYSQLI_ASSOC),
        );

        $receipt = (new CambioBancoIngresoInternoRepository($con, $this->users()))->receipt(800);
        $this->assertSame(['111005', 'Tesorero Uno'], [$receipt?->account, $receipt->changes[0]->user]);
    }

    public function test_a_receipt_on_an_inactive_account_moves_to_an_active_one(): void
    {
        $con = $this->database();

        $this->recorder($con)->record($this->form(['recibo' => '805']), '1098', $this->audit());

        $this->assertSame('111005', $con->query("SELECT cuentabanco FROM tesosinreciboscaja WHERE id_recibos = 805 AND tipo_mov = '101'")->fetch_row()[0]);
        $this->assertSame('0000-00', $con->query('SELECT cuentabanco_ant FROM tesosinreciboscaja_banco')->fetch_row()[0]);
    }

    public function test_the_reversal_row_is_left_alone(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO tesosinreciboscaja (id_recibos, id_comp, fecha, vigencia, id_recaudo, recaudado, cuentacaja, cuentabanco, valor, estado, tipo, tipo_mov, mediopago)
            VALUES (800, 0, '2026-03-20', 2026, 50, 'banco', '', '111001', 1000, 'R', '3', '301', '1')");

        $this->recorder($con)->record($this->form(), '1098', $this->audit());

        $this->assertSame('111001', $con->query("SELECT cuentabanco FROM tesosinreciboscaja WHERE id_recibos = 800 AND tipo_mov = '301'")->fetch_row()[0]);
    }

    public function test_a_receipt_may_be_changed_again_and_the_history_lists_every_change(): void
    {
        $con = $this->database();
        $this->recorder($con)->record($this->form(), '1098', $this->audit());
        $this->recorder($con)->record($this->form(['cuenta' => '111001', 'causa' => 'Se devuelve']), '1098', $this->audit());
        $this->recorder($con)->record($this->form(['recibo' => '805']), '4444', $this->audit());

        $repository = new CambioBancoIngresoInternoRepository($con, $this->users());
        $history = $repository->changes(new CambioBancoSearch());

        $this->assertSame([805, 800, 800], array_map(fn ($row) => $row->receipt, $history['rows']));
        $this->assertSame(['7788-99', '0011-22', '2026-03-10'], [$history['rows'][1]->previousBankAccountNumber, $history['rows'][1]->newBankAccountNumber, $history['rows'][1]->receiptDate]);
        $this->assertSame('4444', $history['rows'][0]->user, 'A user missing from the directory shows by ID document.');
        $this->assertSame(2, $repository->changes(new CambioBancoSearch(thirdParty: 'perez'))['pagination']->total);
        $this->assertSame(1, $repository->changes(new CambioBancoSearch(term: 'maquinaria'))['pagination']->total);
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

        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM tesosinreciboscaja_banco')->fetch_row()[0]);
    }

    public function test_a_request_for_the_same_account_is_refused(): void
    {
        $this->expectExceptionObject(new InvalidCambioBanco('El recibo ya está en esa cuenta bancaria.'));

        $this->recorder($this->database())->record($this->form(['cuenta' => '111001']), '1098', $this->audit());
    }

    public function test_a_receipt_collected_in_cash_is_refused(): void
    {
        $this->expectExceptionObject(new InvalidCambioBanco('El recibo se recaudó por caja: no tiene banco que cambiar.'));

        $this->recorder($this->database())->record($this->form(['recibo' => '802']), '1098', $this->audit());
    }

    public function test_a_receipt_whose_bank_changed_meanwhile_is_refused(): void
    {
        $con = $this->database();
        $repository = new CambioBancoIngresoInternoRepository($con, $this->users());
        $current = $repository->receipt(800);
        $request = CambioBancoReciboRequest::fromInput($this->form(), (new CuentaBancariaDirectory($con))->active());
        $con->query("UPDATE tesosinreciboscaja SET cuentabanco = '111009' WHERE id_recibos = 800");

        try {
            $repository->record($request, $current, '1098', '2026-12-10 09:30:00', WriteGuard::forUser(new PeriodoCerrado($con), '1098'));
            $this->fail('A stale change was saved.');
        } catch (InvalidCambioBanco $e) {
            $this->assertStringContainsString('cambió mientras lo editaba', $e->getMessage());
        }

        $this->assertSame('111001', $con->query('SELECT cuenta FROM comprobante_det WHERE tipo_comp = 25 AND numerotipo = 800 ORDER BY id_det LIMIT 1')->fetch_row()[0]);
    }

    public function test_a_change_is_written_to_the_audit_log_with_the_bank_before_and_after(): void
    {
        $con = $this->database();

        $this->recorder($con)->record($this->form(), '1098', $this->audit());

        $row = $con->query('SELECT accion, nombre_funcion, consecutivo, detalle FROM auditoria')->fetch_all(MYSQLI_ASSOC);
        $this->assertSame(['editar', 'Cambio banco ingresos internos', '800'], array_values(array_slice($row[0], 0, 3)));
        $this->assertSame([
            'cabecera' => ['Recibo|800', 'Fecha recibo|10/03/2026', 'Liquidación|50', 'Tercero|10203040 - JUAN PEREZ', 'Causa|Error de digitación'],
            'detalle' => [
                'columnas' => ['Dato', 'Anterior', 'Nuevo'],
                'contenido' => ['Banco|BANCO DE BOGOTA|BANCOLOMBIA', 'Cuenta contable|111001|111005', 'No. cuenta bancaria|0011-22|7788-99'],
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

        $this->assertSame('111001', $con->query("SELECT cuentabanco FROM tesosinreciboscaja WHERE id_recibos = 800 AND tipo_mov = '101'")->fetch_row()[0]);
        $this->assertSame('111001', $con->query('SELECT cuenta FROM comprobante_det WHERE tipo_comp = 25 AND numerotipo = 800 ORDER BY id_det LIMIT 1')->fetch_row()[0]);
        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM tesosinreciboscaja_banco')->fetch_row()[0]);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function form(array $overrides = []): array
    {
        return ['recibo' => '800', 'cuenta' => '111005', 'causa' => 'Error de digitación', ...$overrides];
    }

    private function recorder(mysqli $con): CambioBancoIngresoInternoRecorder
    {
        return new CambioBancoIngresoInternoRecorder(new CambioBancoIngresoInternoRepository($con, $this->users()), new PeriodoCerrado($con), new CuentaBancariaDirectory($con));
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

        $con->query("CREATE TABLE tesosinreciboscaja (
            id_recibos FLOAT NOT NULL, id_comp FLOAT NOT NULL, fecha DATE NOT NULL, vigencia INT NOT NULL, id_recaudo DOUBLE NOT NULL,
            recaudado VARCHAR(8) NOT NULL, cuentacaja VARCHAR(30) NOT NULL, cuentabanco VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL,
            estado VARCHAR(1) NOT NULL, tipo VARCHAR(10) NOT NULL, tipo_mov VARCHAR(3) NOT NULL DEFAULT '101', mediopago VARCHAR(3) NOT NULL DEFAULT '',
            PRIMARY KEY (id_recibos, tipo_mov)) ENGINE=InnoDB");
        $con->query("INSERT INTO tesosinreciboscaja (id_recibos, id_comp, fecha, vigencia, id_recaudo, recaudado, cuentacaja, cuentabanco, valor, estado, tipo, tipo_mov, mediopago) VALUES
            (800, 0, '2026-03-10', 2026, 50, 'banco', '', '111001', 1000, 'S', '3', '101', '1'),
            (801, 0, '2026-03-11', 2026, 51, 'banco', '', '111001', 200, 'N', '3', '101', '1'),
            (802, 0, '2026-03-12', 2026, 52, 'caja', '110505', '', 300, 'S', '3', '101', ''),
            (803, 0, '2026-03-13', 2026, 53, 'banco', '', '111001', 400, 'S', '3', '101', ''),
            (804, 0, '2026-03-14', 2026, 54, 'banco', '', '111001', 500, 'R', '3', '101', '1'),
            (804, 0, '2026-03-15', 2026, 54, 'banco', '', '111001', 500, 'R', '3', '301', '1'),
            (805, 0, '2026-03-16', 2026, 55, 'banco', '', '111009', 600, 'S', '3', '101', '1')");
        $con->query("CREATE TABLE tesosinrecaudos (id_recaudo FLOAT NOT NULL, fecha DATE, tercero VARCHAR(40), valortotal DOUBLE, concepto VARCHAR(250), estado VARCHAR(1),
            tipo_mov VARCHAR(3) NOT NULL DEFAULT '101', PRIMARY KEY (id_recaudo, tipo_mov))");
        $con->query("INSERT INTO tesosinrecaudos (id_recaudo, tercero, concepto, estado, tipo_mov) VALUES
            (50, '10203040', 'Arriendo plaza de mercado', 'P', '101'),
            (51, '10203040', 'Anulado', 'N', '101'),
            (52, '900123', 'Venta de pliegos', 'P', '101'),
            (53, '10203040', 'Pago parqueadero', 'P', '101'),
            (54, '10203040', 'Reversado', 'R', '101'),
            (54, '10203040', 'Reversión', 'R', '301'),
            (55, '900123', 'Alquiler de maquinaria', 'P', '101')");
        $con->query('CREATE TABLE tesosinreciboscaja_det (id_det INT AUTO_INCREMENT PRIMARY KEY, id_recibos FLOAT, ingreso VARCHAR(5), valor DOUBLE, estado VARCHAR(1))');
        $con->query("INSERT INTO tesosinreciboscaja_det (id_recibos, ingreso, valor, estado) VALUES (800, '12', 700, 'S'), (800, '13', 300, 'S')");
        $con->query('CREATE TABLE tesoingresos (codigo VARCHAR(10), nombre VARCHAR(200))');
        $con->query("INSERT INTO tesoingresos VALUES ('12', 'ARRIENDOS'), ('13', 'PLAZA DE MERCADO')");
        $con->query('CREATE TABLE tesosinreciboscaja_banco (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recibos INT NOT NULL, fecha_mod DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, usuario VARCHAR(40) NOT NULL,
            cuentabanco_ant VARCHAR(30) NOT NULL, cuentabanco_nu VARCHAR(30) NOT NULL, concepto VARCHAR(200) NOT NULL,
            recaudo_ant INT DEFAULT NULL, recaudo_nu INT DEFAULT NULL) ENGINE=InnoDB');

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
            ('111001', 'Arriendos', 25, 800),
            ('111001', 'Plaza de mercado', 25, 800),
            ('410505', 'Ingresos', 25, 800),
            ('110505', 'Venta de pliegos', 25, 802),
            ('110505', 'Parqueadero', 25, 803),
            ('111009', 'Maquinaria', 25, 805),
            ('111001', 'Recibo de caja 800', 5, 800)");
        // The active header of every voucher, which VoucherStore checks before moving its lines.
        $con->query('CREATE TABLE comprobante_cab (id_comp INT AUTO_INCREMENT PRIMARY KEY, numerotipo DOUBLE, tipo_comp INT, fecha DATE, concepto VARCHAR(300), estado VARCHAR(1)) ENGINE=InnoDB');
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, estado) SELECT DISTINCT numerotipo, tipo_comp, '2026-12-01', '', '1' FROM comprobante_det");

        $con->query('CREATE TABLE dominios (nombre_dominio VARCHAR(50), valor_inicial VARCHAR(50), valor_final VARCHAR(50), tipo VARCHAR(10))');
        $con->query("INSERT INTO dominios VALUES ('PERMISO_MODIFICA_DOC', '1098', '2025-01-01', '2026'), ('PERMISO_MODIFICA_DOC', '4444', '2025-01-01', '2026'), ('PERMISO_MODIFICA_DOC', '5555', '2026-06-30', '2026')");

        $con->query("CREATE TABLE auditoria (
            id BIGINT AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
            accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar'), ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300),
            fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL) ENGINE=InnoDB");

        return $con;
    }
}
