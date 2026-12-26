<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ConciliacionBancaria;

use Modules\Contabilidad\ConciliacionBancaria\ConciliacionRepository;
use App\Pdf\Signatory;
use Illuminate\Database\Connection;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The notes, statements, accounts and signers reproduce ConciliacionModel and
 * the helpers it called.
 */
final class ConciliacionRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    private const string BANK = '111005001';

    public function test_the_active_auxiliary_accounts_with_a_bank_account(): void
    {
        $connection = $this->connection();
        // Dos veces: un tercero repetido no repite la cuenta.
        $connection->table('terceros')->insert(array_fill(0, 2, ['cedulanit' => '800', 'razonsocial' => 'BANCO DE BOGOTA S.A.']));

        $this->assertSame(
            [['code' => self::BANK, 'name' => 'BANCO DE BOGOTA', 'bank_account' => '123-456', 'holder' => '800', 'holder_name' => 'BANCO DE BOGOTA S.A.', 'type' => 'Corriente']],
            (new ConciliacionRepository($connection))->bankAccounts(),
        );
    }

    public function test_a_voucher_s_notes_and_the_general_ones_whatever_their_date(): void
    {
        $repository = new ConciliacionRepository($this->connection());

        $this->assertSame([1], array_column($repository->notes(self::BANK, 'D', '6', '11558'), 'id'));
        $this->assertSame([2, 3], array_column($repository->notes(self::BANK, 'G'), 'id'));
        $this->assertSame([], $repository->notes(self::BANK, 'D', '6', '1'));
    }

    public function test_the_pdf_lists_every_note_of_the_account_the_general_ones_first(): void
    {
        $notes = (new ConciliacionRepository($this->connection()))->allNotes(self::BANK);

        $this->assertSame(['G', 'G', 'D'], array_column($notes, 'type'));
        $this->assertSame(['date' => '2026-10-21', 'type' => 'D', 'voucher_name' => 'comprobante de egresos', 'voucher_number' => '11558', 'note' => 'Consignación', 'debit' => 0.0, 'credit' => 293056.0], $notes[2]);
    }

    public function test_a_note_goes_to_the_debit_only_for_a_debit_movement(): void
    {
        $con = $this->database();
        $repository = new ConciliacionRepository($this->throwawayConnection());

        $debit = $repository->addNote(self::BANK, 'D', '6', '7', 'egreso', '2026-10-05', 'nota', 'debito', 50.5, '2026-10-06');
        $none = $repository->addNote(self::BANK, 'G', '', '', '', '2026-10-01', '', '', 20.0, '');

        $this->assertSame(
            [
                ['6', '2026-10-05', '7', 'egreso', 'S', 'D', '50.5', '0', '2026-10-06'],
                ['0', '2026-10-01', '0', '', 'S', 'G', '0', '20', '0000-00-00'],
            ],
            $con->query("SELECT tipo_comprobante, fecha, num_comprobante, nom_comprobante, estado, tiponota, debito, credito, fechaaux FROM conciliacion_registros WHERE id IN ({$debit}, {$none}) ORDER BY id")->fetch_all(),
        );
    }

    public function test_it_deletes_a_note(): void
    {
        $con = $this->database();

        (new ConciliacionRepository($this->throwawayConnection()))->deleteNote(2);

        $this->assertSame([['1'], ['3']], $con->query('SELECT id FROM conciliacion_registros ORDER BY id')->fetch_all());
    }

    public function test_the_active_statements_of_exactly_the_period_the_latest_first(): void
    {
        $repository = new ConciliacionRepository($this->connection());

        $this->assertSame('nuevo.pdf', $repository->latestStatementFile(self::BANK, '2026-10-01', '2026-10-31'));
        $this->assertSame('', $repository->latestStatementFile(self::BANK, '2026-10-01', '2026-10-30'));
        $this->assertSame(
            [
                ['id' => 3, 'file' => 'nuevo.pdf', 'balance' => '1500', 'user' => '1001', 'user_name' => 'ANA PEREZ', 'created' => '2026-11-02'],
                ['id' => 1, 'file' => 'viejo.pdf', 'balance' => '1000', 'user' => '99', 'user_name' => '', 'created' => '2026-11-01'],
            ],
            $repository->statements(self::BANK, '2026-10-01', '2026-10-31'),
        );
    }

    public function test_recording_a_statement_deactivates_those_within_the_period_and_replaces_its_header(): void
    {
        $con = $this->database();

        (new ConciliacionRepository($this->throwawayConnection()))->recordStatement(self::BANK, '2026-10-01', '2026-10-31', 'extracto.pdf', 1234.6, 1200.0, 34.6, '1001', '2026-12-11');

        $this->assertSame(
            [['1', 'N'], ['2', 'S'], ['3', 'N'], ['4', 'S']],
            $con->query('SELECT id, estado FROM cont_extractos_conciliacion ORDER BY id')->fetch_all(),
        );
        $this->assertSame(
            [['4', 'extracto.pdf', '1235', '1001', '2026-12-11']],
            $con->query("SELECT id, archivo, saldo, usuario, creado FROM cont_extractos_conciliacion WHERE estado = 'S' AND id = 4")->fetch_all(),
        );
        $this->assertSame(
            [['1234.6', '1200', '34.6', '2026-12-11', '2026', '2026-10-01', '2026-10-31']],
            $con->query('SELECT extractobanc, extractocalc, diferencia, fecha, vigencia, periodo1, periodo2 FROM conciliacion_cab')->fetch_all(),
        );
    }

    public function test_the_account_and_dates_of_a_statement(): void
    {
        $repository = new ConciliacionRepository($this->connection());

        $this->assertSame(['account' => self::BANK, 'date_from' => '2026-09-01', 'date_to' => '2026-10-31'], $repository->statementPeriod(2));
        $this->assertNull($repository->statementPeriod(99));
    }

    public function test_it_deletes_a_statement(): void
    {
        $con = $this->database();

        (new ConciliacionRepository($this->throwawayConnection()))->deleteStatement(3);

        $this->assertSame('2', $con->query('SELECT COUNT(*) FROM cont_extractos_conciliacion')->fetch_row()[0]);
    }

    public function test_the_active_signers_and_the_user_s_name(): void
    {
        $repository = new ConciliacionRepository($this->connection());

        $this->assertEquals([new Signatory('ANA PEREZ', 'CONTADORA')], $repository->signatories());
        $this->assertSame(['Ana Pérez', ''], [$repository->userName('1001'), $repository->userName('2')]);
    }

    private function connection(): Connection
    {
        $this->database();

        return $this->throwawayConnection();
    }

    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL, nombre VARCHAR(200) NOT NULL, tipo VARCHAR(20) NOT NULL, estado VARCHAR(1) NOT NULL)');
        $con->query('CREATE TABLE tesobancosctas (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, tercero VARCHAR(30) NOT NULL, ncuentaban VARCHAR(50) NOT NULL, tipo VARCHAR(15) NOT NULL, estado VARCHAR(1) NOT NULL, cuentant VARCHAR(20) NOT NULL)');
        $con->query("CREATE TABLE conciliacion_registros (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, tipo_comprobante INT NOT NULL, fecha DATE NOT NULL, cuenta VARCHAR(50) NOT NULL, num_comprobante INT NOT NULL, nom_comprobante VARCHAR(100) NOT NULL, nota VARCHAR(1000) NOT NULL, estado ENUM('S','N') NOT NULL, tiponota ENUM('D','G') NOT NULL, debito DOUBLE NOT NULL, credito DOUBLE NOT NULL, fechaaux DATE DEFAULT NULL)");
        $con->query("CREATE TABLE cont_extractos_conciliacion (id INT NOT NULL PRIMARY KEY, cuenta VARCHAR(12) NOT NULL, archivo VARCHAR(50) NOT NULL, saldo INT NOT NULL, fechaini DATE NOT NULL, fechafin DATE NOT NULL, usuario VARCHAR(20) NOT NULL, creado DATE NOT NULL, estado ENUM('S','N') NOT NULL)");
        $con->query('CREATE TABLE conciliacion_cab (cuenta VARCHAR(10) NOT NULL, extractobanc DOUBLE NOT NULL, extractocalc DOUBLE NOT NULL, diferencia DOUBLE NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, periodo1 DATE NOT NULL, periodo2 DATE NOT NULL, id_conc DOUBLE NOT NULL AUTO_INCREMENT, PRIMARY KEY (id_conc))');
        $con->query("CREATE TABLE firmaspdf_det (iddet INT NOT NULL AUTO_INCREMENT PRIMARY KEY, idfirmas DOUBLE NOT NULL, funcionario VARCHAR(150) NOT NULL, nomcargo VARCHAR(100) NOT NULL, estado ENUM('S','N') NOT NULL)");
        $con->query('CREATE TABLE usuarios (cc_usu VARCHAR(20) NOT NULL, nom_usu VARCHAR(100) NOT NULL)');
        $con->query('CREATE TABLE terceros (cedulanit VARCHAR(20), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(100), persona INT NOT NULL DEFAULT 2)');

        $con->query("INSERT INTO cuentasnicsp VALUES ('".self::BANK."', 'BANCO DE BOGOTA', 'Auxiliar', 'S'), ('111005002', 'INACTIVA', 'Auxiliar', 'N'), ('111005003', 'SIN BANCO', 'Auxiliar', 'S'), ('1110', 'MAYOR', 'Mayor', 'S')");
        $con->query("INSERT INTO tesobancosctas VALUES ('".self::BANK."', '800', '123-456', 'Corriente', 'S', ''), ('111005002', '800', '9', 'Ahorros', 'S', ''), ('1110', '800', '8', 'Ahorros', 'S', '')");
        $con->query("INSERT INTO conciliacion_registros (tipo_comprobante, fecha, cuenta, num_comprobante, nom_comprobante, nota, estado, tiponota, debito, credito, fechaaux) VALUES
            (6, '2026-03-21', '".self::BANK."', 11558, 'comprobante de egresos', 'Consignación', 'S', 'D', 0, 293056, '2026-10-21'),
            (0, '2025-03-01', '".self::BANK."', 0, '', 'De 2025', 'S', 'G', 100, 0, '2025-03-01'),
            (0, '2026-10-01', '".self::BANK."', 0, '', 'De octubre', 'S', 'G', 0, 5, '2026-10-01')");
        $con->query("INSERT INTO cont_extractos_conciliacion VALUES
            (1, '".self::BANK."', 'viejo.pdf', 1000, '2026-10-01', '2026-10-31', '99', '2026-11-01', 'S'),
            (2, '".self::BANK."', 'septiembre.pdf', 900, '2026-09-01', '2026-10-31', '1001', '2026-10-01', 'S'),
            (3, '".self::BANK."', 'nuevo.pdf', 1500, '2026-10-01', '2026-10-31', '1001', '2026-11-02', 'S')");
        $con->query("INSERT INTO conciliacion_cab (cuenta, extractobanc, extractocalc, diferencia, fecha, vigencia, periodo1, periodo2) VALUES ('".self::BANK."', 1, 1, 0, '2026-11-01', '2026', '2026-10-01', '2026-10-31')");
        $con->query("INSERT INTO firmaspdf_det (idfirmas, funcionario, nomcargo, estado) VALUES (14, 'ANA PEREZ', 'CONTADORA', 'S'), (14, 'LUIS', 'TESORERO', 'N'), (15, 'EVA', 'ALCALDESA', 'S')");
        $con->query("INSERT INTO usuarios VALUES ('1001', 'Ana Pérez')");
        $con->query("INSERT INTO terceros (cedulanit, nombre1, nombre2, apellido1, apellido2, razonsocial) VALUES ('10011', 'ANA', '', 'PEREZ', '', '')");

        return $con;
    }
}
