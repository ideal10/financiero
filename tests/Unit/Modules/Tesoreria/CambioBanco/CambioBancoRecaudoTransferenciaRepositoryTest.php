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
use Modules\Tesoreria\CambioBanco\InvalidCambioBanco;
use Modules\Tesoreria\CambioBanco\CambioBancoRecaudoTransferenciaRecorder;
use Modules\Tesoreria\CambioBanco\CambioBancoRecaudoTransferenciaRepository;
use Modules\Tesoreria\CambioBanco\CambioBancoRecaudoTransferenciaRequest;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Identity\InMemoryUserDirectory;
use Tests\Unit\ThrowawayDatabase;

final class CambioBancoRecaudoTransferenciaRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_lists_every_collection_once_newest_first_with_its_third_party(): void
    {
        $result = (new CambioBancoRecaudoTransferenciaRepository($this->database(), $this->users()))->collections(new CambioBancoSearch());

        $this->assertSame([904, 903, 902, 901, 900], array_map(fn ($row) => $row->number, $result['rows']));
        $this->assertSame(
            ['number' => 900, 'settlement' => 40, 'payment_medium' => 'CSF', 'date' => '2026-03-10', 'third_party' => '10203040', 'third_party_name' => 'JUAN PEREZ',
                'value' => 1000.0, 'concept' => 'SGP educación marzo', 'status' => 'S', 'status_label' => 'Activo'],
            $result['rows'][4]->toArray(),
        );
        $this->assertSame(['SSF', 'Reversado'], [$result['rows'][3]->toArray()['payment_medium'], $result['rows'][1]->toArray()['status_label']]);
    }

    public function test_it_filters_by_number_or_concept_and_by_third_party(): void
    {
        $repository = new CambioBancoRecaudoTransferenciaRepository($this->database(), $this->users());

        $this->assertSame([900], array_map(fn ($row) => $row->number, $repository->collections(new CambioBancoSearch(term: 'educación'))['rows']));
        $this->assertSame([901], array_map(fn ($row) => $row->number, $repository->collections(new CambioBancoSearch(term: '901'))['rows']));
        $this->assertSame([901], array_map(fn ($row) => $row->number, $repository->collections(new CambioBancoSearch(thirdParty: 'adres'))['rows']));
        $this->assertSame([], $repository->collections(new CambioBancoSearch(term: "' OR '1'='1"))['rows']);
    }

    public function test_it_reads_a_collection_with_its_bank_voucher_account_and_income_lines(): void
    {
        $collection = (new CambioBancoRecaudoTransferenciaRepository($this->database(), $this->users()))->collection(900);

        $this->assertNotNull($collection);
        $this->assertSame(['2026', '2026-03-10', 'S', 40, '1', '800100', '0011-22', '111001', 'BANCO DE BOGOTA', ['111001'], '111001'], [
            $collection->fiscalYear, $collection->date, $collection->status, $collection->settlement, $collection->paymentMedium, $collection->bank,
            $collection->bankAccountNumber, $collection->bankAccount?->account, $collection->bankAccount?->bank, $collection->voucherBankAccounts, $collection->voucherAccount(),
        ]);
        $this->assertSame([
            ['code' => '05', 'name' => 'SGP EDUCACION', 'value' => 600.0],
            ['code' => '06', 'name' => 'SGP SALUD', 'value' => 400.0],
        ], $collection->items);
        $this->assertNull($collection->changeBlocker());
    }

    public function test_only_an_active_collection_with_funds_can_be_changed(): void
    {
        $repository = new CambioBancoRecaudoTransferenciaRepository($this->database(), $this->users());

        $this->assertStringContainsString('sin situación de fondos', (string) $repository->collection(901)?->changeBlocker());
        $this->assertSame('Solo se puede cambiar el banco de un recaudo activo.', $repository->collection(902)?->changeBlocker());
        $this->assertSame('Solo se puede cambiar el banco de un recaudo activo.', $repository->collection(903)?->changeBlocker());
        $this->assertNull($repository->collection(9999));
    }

    public function test_an_old_collection_with_an_unregistered_bank_account_uses_its_voucher_account(): void
    {
        $collection = (new CambioBancoRecaudoTransferenciaRepository($this->database(), $this->users()))->collection(904);

        $this->assertSame([null, '111005', null, ''], [$collection?->bankAccount, $collection->voucherAccount(), $collection->changeBlocker(), $collection->paymentMedium]);
    }

    public function test_it_steps_to_the_neighbouring_collections(): void
    {
        $this->assertSame(['previous' => 902, 'next' => 904], (new CambioBancoRecaudoTransferenciaRepository($this->database(), $this->users()))->neighbours(903));
    }

    public function test_it_moves_the_collection_and_its_voucher_bank_lines_and_logs_the_change(): void
    {
        $con = $this->database();

        $this->recorder($con)->record($this->form(), '1098', $this->audit());

        $this->assertSame(
            [['banco' => '800200', 'ncuentaban' => '7788-99']],
            $con->query("SELECT banco, ncuentaban FROM tesorecaudotransferencia WHERE id_recaudo = 900 AND tipo_mov = '101'")->fetch_all(MYSQLI_ASSOC),
        );
        $this->assertSame(
            [['cuenta' => '111005'], ['cuenta' => '111005'], ['cuenta' => '410505']],
            $con->query('SELECT cuenta FROM comprobante_det WHERE tipo_comp = 14 AND numerotipo = 900 ORDER BY id_det')->fetch_all(MYSQLI_ASSOC),
        );
        $this->assertSame('111001', $con->query('SELECT cuenta FROM comprobante_det WHERE tipo_comp = 5 AND numerotipo = 900')->fetch_row()[0], 'A voucher of another type was changed too.');
        $this->assertSame(
            [['id_recaudo' => '900', 'fecha' => '2026-12-10 09:30:00', 'usuario' => '1098', 'cuentabanco_ant' => '0011-22', 'cuentabanco_nu' => '7788-99', 'concepto' => 'Error de digitación']],
            $con->query('SELECT id_recaudo, fecha, usuario, cuentabanco_ant, cuentabanco_nu, concepto FROM tesorecaudotransferencia_banco')->fetch_all(MYSQLI_ASSOC),
        );

        $collection = (new CambioBancoRecaudoTransferenciaRepository($con, $this->users()))->collection(900);
        $this->assertSame(['111005', 'Tesorero Uno'], [$collection?->voucherAccount(), $collection->changes[0]->user]);
    }

    public function test_the_reversal_of_a_collection_is_left_alone(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO tesorecaudotransferencia (id_recaudo, idcomp, fecha, vigencia, banco, ncuentaban, concepto, tercero, valortotal, estado, mediopago, tipo_mov)
            VALUES (900, 40, '2026-03-20', '2026', '800100', '0011-22', 'Reversión', '10203040', 1000, 'R', '1', '301')");

        $this->recorder($con)->record($this->form(), '1098', $this->audit());

        $this->assertSame('0011-22', $con->query("SELECT ncuentaban FROM tesorecaudotransferencia WHERE id_recaudo = 900 AND tipo_mov = '301'")->fetch_row()[0]);
    }

    public function test_a_collection_may_be_changed_again_and_the_history_lists_every_change(): void
    {
        $con = $this->database();
        $this->recorder($con)->record($this->form(), '1098', $this->audit());
        $this->recorder($con)->record($this->form(['cuenta' => '111001', 'causa' => 'Se devuelve']), '1098', $this->audit());
        $this->recorder($con)->record($this->form(['recaudo' => '904']), '1098', $this->audit());

        $history = (new CambioBancoRecaudoTransferenciaRepository($con, $this->users()))->changes(new CambioBancoSearch());
        $byThirdParty = (new CambioBancoRecaudoTransferenciaRepository($con, $this->users()))->changes(new CambioBancoSearch(thirdParty: 'perez'));

        $this->assertSame([904, 900, 900], array_map(fn ($row) => $row->collection, $history['rows']));
        $this->assertSame(['7788-99', '0011-22'], [$history['rows'][1]->previousBankAccountNumber, $history['rows'][1]->newBankAccountNumber]);
        $this->assertSame(['9999', '2026-02-01'], [$history['rows'][0]->previousBankAccountNumber, $history['rows'][0]->collectionDate]);
        $this->assertSame(2, $byThirdParty['pagination']->total);
        $this->assertSame('111005', $con->query('SELECT cuenta FROM comprobante_det WHERE tipo_comp = 14 AND numerotipo = 904')->fetch_row()[0]);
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

        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM tesorecaudotransferencia_banco')->fetch_row()[0]);
    }

    public function test_a_request_for_the_same_account_is_refused(): void
    {
        $this->expectExceptionObject(new InvalidCambioBanco('El recaudo ya está en esa cuenta bancaria.'));

        $this->recorder($this->database())->record($this->form(['cuenta' => '111001']), '1098', $this->audit());
    }

    public function test_a_collection_without_funds_is_refused(): void
    {
        $this->expectException(InvalidCambioBanco::class);
        $this->expectExceptionMessageMatches('/sin situación de fondos/');

        $this->recorder($this->database())->record($this->form(['recaudo' => '901']), '1098', $this->audit());
    }

    public function test_a_collection_whose_bank_changed_meanwhile_is_refused(): void
    {
        $con = $this->database();
        $repository = new CambioBancoRecaudoTransferenciaRepository($con, $this->users());
        $current = $repository->collection(900);
        $request = CambioBancoRecaudoTransferenciaRequest::fromInput($this->form(), (new CuentaBancariaDirectory($con))->active());
        $con->query("UPDATE comprobante_det SET cuenta = '111009' WHERE tipo_comp = 14 AND numerotipo = 900 AND cuenta = '111001' LIMIT 1");

        try {
            $repository->record($request, $current, '1098', '2026-12-10 09:30:00', WriteGuard::forUser(new PeriodoCerrado($con), '1098'));
            $this->fail('A stale change was saved.');
        } catch (InvalidCambioBanco $e) {
            $this->assertStringContainsString('cambió mientras lo editaba', $e->getMessage());
        }

        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM tesorecaudotransferencia_banco')->fetch_row()[0]);
    }

    public function test_a_change_is_written_to_the_audit_log_with_the_bank_before_and_after(): void
    {
        $con = $this->database();

        $this->recorder($con)->record($this->form(), '1098', $this->audit());

        $row = $con->query('SELECT accion, nombre_funcion, consecutivo, detalle FROM auditoria')->fetch_all(MYSQLI_ASSOC);
        $this->assertSame(['editar', 'Cambio banco recaudo transferencia', '900'], array_values(array_slice($row[0], 0, 3)));
        $this->assertSame([
            'cabecera' => ['Recaudo|900', 'Fecha recaudo|10/03/2026', 'Liquidación|40', 'Tercero|10203040 - JUAN PEREZ', 'Causa|Error de digitación'],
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

        $this->assertSame('0011-22', $con->query("SELECT ncuentaban FROM tesorecaudotransferencia WHERE id_recaudo = 900 AND tipo_mov = '101'")->fetch_row()[0]);
        $this->assertSame('111001', $con->query('SELECT cuenta FROM comprobante_det WHERE tipo_comp = 14 AND numerotipo = 900 ORDER BY id_det LIMIT 1')->fetch_row()[0]);
        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM tesorecaudotransferencia_banco')->fetch_row()[0]);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function form(array $overrides = []): array
    {
        return ['recaudo' => '900', 'cuenta' => '111005', 'causa' => 'Error de digitación', ...$overrides];
    }

    private function recorder(mysqli $con): CambioBancoRecaudoTransferenciaRecorder
    {
        return new CambioBancoRecaudoTransferenciaRecorder(new CambioBancoRecaudoTransferenciaRepository($con, $this->users()), new PeriodoCerrado($con), new CuentaBancariaDirectory($con));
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

        $con->query("CREATE TABLE tesorecaudotransferencia (
            id_recaudo FLOAT NOT NULL, idcomp FLOAT NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, banco VARCHAR(30) NOT NULL,
            ncuentaban VARCHAR(30) NOT NULL, concepto VARCHAR(200) NOT NULL, tercero VARCHAR(30) NOT NULL, cc VARCHAR(4) NOT NULL DEFAULT '',
            valortotal DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, presupuesto INT NOT NULL DEFAULT 0, mediopago VARCHAR(10) NOT NULL,
            tipo_mov VARCHAR(3) NOT NULL DEFAULT '101', PRIMARY KEY (id_recaudo, tipo_mov)) ENGINE=InnoDB");
        $con->query("INSERT INTO tesorecaudotransferencia (id_recaudo, idcomp, fecha, vigencia, banco, ncuentaban, concepto, tercero, valortotal, estado, mediopago, tipo_mov) VALUES
            (900, 40, '2026-03-10', '2026', '800100', '0011-22', 'SGP educación marzo', '10203040', 1000, 'S', '1', '101'),
            (901, 41, '2026-03-11', '2026', '901037916', '901037916', 'Giro ADRES', '901037916', 500, 'S', '2', '101'),
            (902, 42, '2026-03-12', '2026', '800100', '0011-22', 'Anulado', '10203040', 300, 'N', '1', '101'),
            (903, 43, '2026-03-13', '2026', '800100', '0011-22', 'Reversado', '10203040', 300, 'R', '1', '101'),
            (903, 43, '2026-03-14', '2026', '800100', '0011-22', 'Reversión', '10203040', 300, 'R', '1', '301'),
            (904, 44, '2026-02-01', '2026', '800300', '9999', 'Transferencia antigua', '900123', 200, 'S', '', '101')");
        $con->query('CREATE TABLE tesorecaudotransferencia_det (id_det INT AUTO_INCREMENT PRIMARY KEY, id_recaudo INT, ingreso VARCHAR(10), valor DOUBLE, estado VARCHAR(1))');
        $con->query("INSERT INTO tesorecaudotransferencia_det (id_recaudo, ingreso, valor, estado) VALUES (900, '05', 600, 'S'), (900, '06', 400, 'S')");
        $con->query('CREATE TABLE tesoingresos (codigo VARCHAR(10), nombre VARCHAR(200))');
        $con->query("INSERT INTO tesoingresos VALUES ('05', 'SGP EDUCACION'), ('06', 'SGP SALUD')");
        $con->query("CREATE TABLE tesorecaudotransferencia_banco (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recaudo INT NOT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, usuario VARCHAR(40) NOT NULL,
            cuentabanco_ant VARCHAR(30) NOT NULL, cuentabanco_nu VARCHAR(30) NOT NULL, concepto VARCHAR(200) NOT NULL,
            recaudo_ant INT DEFAULT NULL, recaudo_nu INT DEFAULT NULL) ENGINE=InnoDB");

        $con->query('CREATE TABLE terceros (cedulanit VARCHAR(30), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(200), persona INT NOT NULL DEFAULT 2)');
        $con->query("INSERT INTO terceros (cedulanit, nombre1, nombre2, apellido1, apellido2, razonsocial) VALUES
            ('10203040', 'JUAN', '', 'PEREZ', '', ''),
            ('900123', '', '', '', '', 'SUMINISTROS SAS'),
            ('901037916', '', '', '', '', 'ADRES'),
            ('800100', '', '', '', '', 'BANCO DE BOGOTA'),
            ('800200', '', '', '', '', 'BANCOLOMBIA')");

        $con->query('CREATE TABLE tesobancosctas (cuenta VARCHAR(20) PRIMARY KEY, tercero VARCHAR(30), ncuentaban VARCHAR(50), tipo VARCHAR(15), estado VARCHAR(1))');
        $con->query("INSERT INTO tesobancosctas VALUES
            ('111001', '800100', '0011-22', 'Corriente', 'S'),
            ('111005', '800200', '7788-99', 'Ahorros', 'S'),
            ('111009', '800200', '0000-00', 'Corriente', 'N')");

        $con->query('CREATE TABLE comprobante_det (id_det INT AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(30), detalle VARCHAR(300), tipo_comp INT, numerotipo DOUBLE, conciliacion_cierre INT NULL) ENGINE=InnoDB');
        $con->query("INSERT INTO comprobante_det (cuenta, detalle, tipo_comp, numerotipo) VALUES
            ('111001', 'Recaudo SGP educación', 14, 900),
            ('111001', 'Recaudo SGP salud', 14, 900),
            ('410505', 'SGP', 14, 900),
            ('190806001', 'Giro ADRES', 14, 901),
            ('111001', 'Recaudo anulado', 14, 902),
            ('111005', 'Recaudo antiguo', 14, 904),
            ('111001', 'Recibo de caja 900', 5, 900)");
        // The active header of every voucher, which VoucherStore checks before moving its lines.
        $con->query('CREATE TABLE comprobante_cab (id_comp INT AUTO_INCREMENT PRIMARY KEY, numerotipo DOUBLE, tipo_comp INT, fecha DATE, concepto VARCHAR(300), estado VARCHAR(1)) ENGINE=InnoDB');
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, estado) SELECT DISTINCT numerotipo, tipo_comp, '2026-12-01', '', '1' FROM comprobante_det");

        $con->query('CREATE TABLE dominios (nombre_dominio VARCHAR(50), valor_inicial VARCHAR(50), valor_final VARCHAR(50), tipo VARCHAR(10))');
        $con->query("INSERT INTO dominios VALUES ('PERMISO_MODIFICA_DOC', '1098', '2025-01-01', '2026'), ('PERMISO_MODIFICA_DOC', '5555', '2026-06-30', '2026')");

        $con->query("CREATE TABLE auditoria (
            id BIGINT AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
            accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar'), ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300),
            fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL) ENGINE=InnoDB");

        return $con;
    }
}
