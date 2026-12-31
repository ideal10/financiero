<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Providers\DatabaseServiceProvider;
use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Connection;
use mysqli;

/**
 * A uniquely named database on a MariaDB/MySQL server the configured user may
 * create databases on (PROPERTY_TAX_TEST_DB_HOST, _PORT, _USER, _PASSWORD), dropped
 * after each test. Tests using it are skipped when no server is configured.
 */
trait ThrowawayDatabase
{
    private ?mysqli $con = null;

    private ?string $database = null;

    /** @var list<string> every one this test created: some start over with a second one */
    private array $throwawayDatabases = [];

    private ?Capsule $throwawayCapsule = null;

    protected function tearDown(): void
    {
        // PHPUnit keeps every test case alive until the run ends, so a PDO
        // connection left open here would count against max_connections.
        $this->throwawayCapsule?->getDatabaseManager()->disconnect('tenant');
        $this->throwawayCapsule = null;

        // A transaction somebody left open must fail its test, not hang the suite.
        $this->con?->query('SET SESSION lock_wait_timeout = 10');
        foreach ($this->throwawayDatabases as $database) {
            $this->con?->query("DROP DATABASE IF EXISTS `{$database}`");
        }
        $this->throwawayDatabases = [];

        if ($this->con !== null) {
            $this->con->close();
        }

        $this->con = null;
        $this->database = null;
    }

    private function throwawayDatabase(): mysqli
    {
        $host = getenv('PROPERTY_TAX_TEST_DB_HOST');

        if ($host === false || $host === '') {
            $this->markTestSkipped('PROPERTY_TAX_TEST_DB_HOST is not set.');
        }

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        $this->con = new mysqli($host, (string) getenv('PROPERTY_TAX_TEST_DB_USER'), (string) getenv('PROPERTY_TAX_TEST_DB_PASSWORD'), '', (int) (getenv('PROPERTY_TAX_TEST_DB_PORT') ?: 3306));
        $this->con->set_charset('utf8');

        $database = 'property_tax_test_'.bin2hex(random_bytes(6));
        $this->con->query("CREATE DATABASE `{$database}`");
        $this->database = $database;
        $this->throwawayDatabases[] = $database;
        $this->con->select_db($database);

        return $this->con;
    }

    /**
     * Another connection to the throwaway database, for what two requests do
     * at once.
     */
    private function secondConnection(): mysqli
    {
        $con = new mysqli((string) getenv('PROPERTY_TAX_TEST_DB_HOST'), (string) getenv('PROPERTY_TAX_TEST_DB_USER'), (string) getenv('PROPERTY_TAX_TEST_DB_PASSWORD'), (string) $this->database, (int) (getenv('PROPERTY_TAX_TEST_DB_PORT') ?: 3306));
        // One that would wait for the first fails its test instead of hanging the run.
        $con->query('SET SESSION innodb_lock_wait_timeout = 3, lock_wait_timeout = 3');

        return $con;
    }

    /**
     * Commits the connection's transaction in half a second, in the server,
     * while the test goes on and waits for its locks.
     */
    private function commitShortly(mysqli $con): void
    {
        $con->multi_query('SELECT 1; DO SLEEP(0.5); COMMIT');
    }

    /**
     * The throwaway database through illuminate/database, configured as the
     * tenant connection is (DatabaseServiceProvider), for `modules/` classes
     * that query through the builder. Call throwawayDatabase() first.
     */
    private function throwawayConnection(): Connection
    {
        if ($this->throwawayCapsule !== null) {
            return $this->throwawayCapsule->getConnection('tenant');
        }

        DatabaseServiceProvider::bindParametersAsStrings();
        $capsule = new Capsule(new Container());
        $capsule->addConnection(DatabaseServiceProvider::connectionConfig([
            'host' => (string) getenv('PROPERTY_TAX_TEST_DB_HOST'),
            'port' => (int) (getenv('PROPERTY_TAX_TEST_DB_PORT') ?: 3306),
            'database' => (string) $this->database,
            'username' => (string) getenv('PROPERTY_TAX_TEST_DB_USER'),
            'password' => (string) getenv('PROPERTY_TAX_TEST_DB_PASSWORD'),
        ]), 'tenant');
        $this->throwawayCapsule = $capsule;

        return $capsule->getConnection('tenant');
    }

    /**
     * `conceptoscontables_det` with the columns of the production table.
     */
    private function createConceptAccountsTable(mysqli $con): void
    {
        $con->query(
            "CREATE TABLE conceptoscontables_det (
                id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                codigo VARCHAR(5) NOT NULL, tipo VARCHAR(2) NOT NULL, tipocuenta VARCHAR(3) NOT NULL,
                cuenta VARCHAR(10) NOT NULL, cc VARCHAR(2) NOT NULL, debito VARCHAR(1) NOT NULL,
                credito VARCHAR(1) NOT NULL, estado VARCHAR(1) NOT NULL, modulo VARCHAR(2) NOT NULL,
                fechainicial DATE NOT NULL, asociado_a VARCHAR(10) NOT NULL, destino_compra VARCHAR(5) NOT NULL
            )"
        );
    }

    /**
     * `comprobante_cab` and `comprobante_det` with the columns of the production tables.
     */
    private function createVoucherTables(mysqli $con): void
    {
        $con->query('CREATE TABLE comprobante_cab (id_comp DOUBLE NOT NULL AUTO_INCREMENT, numerotipo DOUBLE NOT NULL, tipo_comp INT NOT NULL, fecha DATE NOT NULL, concepto VARCHAR(500) NOT NULL, total DOUBLE NOT NULL, total_debito DOUBLE NOT NULL, total_credito DOUBLE NOT NULL, diferencia DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, PRIMARY KEY (id_comp, numerotipo, estado))');
        $con->query('CREATE TABLE comprobante_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_comp VARCHAR(10) NOT NULL, cuenta VARCHAR(10) NOT NULL, tercero VARCHAR(100) NOT NULL, centrocosto VARCHAR(2) NOT NULL, detalle VARCHAR(400) NOT NULL, cheque VARCHAR(50) NOT NULL, valdebito DOUBLE NOT NULL, valcredito DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, vigencia VARCHAR(4) NOT NULL, tipo_comp INT NOT NULL, numerotipo DOUBLE NOT NULL, numacti DOUBLE NOT NULL, cantarticulo DOUBLE NOT NULL, bodega_ubicacion VARCHAR(100) DEFAULT NULL, cedula_catastral VARCHAR(30) NOT NULL, conciliacion_cierre INT NULL)');
    }

    /**
     * El tipo de comprobante inicial (102) y uno de 2018 que les da saldo
     * contable a esas cuentas bancarias. Sus llaves son negativas para no correr
     * los números que esperan las pruebas.
     *
     * @param  list<string>  $accounts
     */
    private function seedBankFunds(mysqli $con, array $accounts, float $balance = 1_000_000_000): void
    {
        $con->query("CREATE TABLE IF NOT EXISTS tipo_comprobante (codigo INT NOT NULL, nombre VARCHAR(200) NOT NULL DEFAULT '', estado VARCHAR(1) NOT NULL DEFAULT 'S')");
        $con->query('INSERT INTO tipo_comprobante (codigo) VALUES (102)');
        $con->query('CREATE TABLE IF NOT EXISTS centrocosto (id_cc VARCHAR(2) NOT NULL)');
        $con->query("ALTER TABLE centrocosto ADD COLUMN IF NOT EXISTS entidad VARCHAR(1) NOT NULL DEFAULT 'S'");
        $con->query("ALTER TABLE comprobante_det ADD COLUMN IF NOT EXISTS centrocosto VARCHAR(2) NOT NULL DEFAULT ''");
        $con->query("INSERT IGNORE INTO comprobante_cab (id_comp, numerotipo, tipo_comp, fecha, concepto, estado) VALUES (-1, 1, 102, '2018-01-01', 'Saldos iniciales', '1')");
        foreach ($accounts as $index => $account) {
            $con->query('INSERT IGNORE INTO comprobante_det (id_det, cuenta, detalle, valdebito, valcredito, tipo_comp, numerotipo) VALUES ('.(-1 - $index).", '{$account}', 'Saldo inicial', {$balance}, 0, 102, 1)");
        }
    }

    /**
     * Seeds one account row of a PR concept (modulo 4).
     */
    private function seedConceptAccount(mysqli $con, string $concept, string $account, bool $isDebit, string $startsOn = '2022-01-01', bool $isActive = true): void
    {
        $debit = $isDebit ? 'S' : 'N';
        $credit = $isDebit ? 'N' : 'S';
        $state = $isActive ? 'S' : 'N';
        $stmt = $con->prepare(
            "INSERT INTO conceptoscontables_det (codigo, tipo, tipocuenta, cuenta, cc, debito, credito, estado, modulo, fechainicial, asociado_a, destino_compra)
             VALUES (?, 'PR', 'N', ?, '01', ?, ?, ?, '4', ?, '', '')"
        );
        $stmt->bind_param('ssssss', $concept, $account, $debit, $credit, $state, $startsOn);
        $stmt->execute();
    }
}
