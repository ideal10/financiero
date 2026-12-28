<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CambioBanco;

use App\Audit\AuditContext;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\CambioBanco\CambioBancoRecorder;
use Modules\Tesoreria\CambioBanco\DocumentoBanco;
use Modules\Tesoreria\CambioBanco\DocumentoBancoRepository;
use Modules\Tesoreria\CambioBanco\HistorialRepository;
use Modules\Tesoreria\CambioBanco\SolicitudCambio;
use Modules\Tesoreria\CambioBanco\TipoDocumento;
use Modules\Tesoreria\CuentaBancaria\SaldoContable;
use Modules\Tesoreria\Egreso\ChequesEgreso;
use mysqli;
use Tests\Unit\Identity\InMemoryUserDirectory;
use Tests\Unit\Modules\Tesoreria\Egreso\DisbursementTables;

/**
 * La base de los egresos (DisbursementTables) con las demás tablas que cambian
 * de banco, y las cuentas 111017 (ahorros, 999) y 111018 (corriente, 888)
 * además de las suyas: 111005 (corriente, 123-45) y 111006 (ahorros, 678).
 */
trait CambioBancoTables
{
    use DisbursementTables;

    private function database(): mysqli
    {
        $con = $this->disbursementDatabase();
        foreach ([
            "INSERT INTO tesobancosctas (cuenta, tercero, ncuentaban, tipo, estado) VALUES ('111017', '800', '999', 'Ahorros', 'S'), ('111018', '800', '888', 'Corriente', 'S')",
            "INSERT INTO cuentasnicsp (cuenta, nombre, tipo) VALUES ('111017', 'AGRARIO 999', 'Auxiliar'), ('111018', 'AGRARIO 888', 'Auxiliar')",
            'CREATE TABLE conciliacion (id_comp VARCHAR(20) NOT NULL, cuenta VARCHAR(10) NOT NULL, id_det DOUBLE NOT NULL, periodo1 DATE NOT NULL, periodo2 DATE NOT NULL)',
            "CREATE TABLE tesoegresosnomina (id_egreso DOUBLE NOT NULL, id_orden DOUBLE NOT NULL, fecha DATE NOT NULL, valorpago DOUBLE NOT NULL, concepto VARCHAR(500) NOT NULL, banco VARCHAR(40) NOT NULL, cheque VARCHAR(40) NOT NULL, tercero VARCHAR(40) NOT NULL, cuentabanco VARCHAR(40) NOT NULL, estado VARCHAR(1) NOT NULL, pago VARCHAR(20) NOT NULL, medio_pago ENUM('CSF','SSF') NOT NULL, tipo_mov VARCHAR(3) NOT NULL)",
            "CREATE TABLE tesopagotercerosvigant (id_pago FLOAT NOT NULL PRIMARY KEY, tercero VARCHAR(30) NOT NULL, banco VARCHAR(30) NOT NULL, cheque VARCHAR(30) NOT NULL, transferencia VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, concepto VARCHAR(250) NOT NULL, estado VARCHAR(1) NOT NULL, fecha DATE NOT NULL, modopago ENUM('CSF','SSF') NOT NULL)",
            'CREATE TABLE tesorecaudotransferencia (id_recaudo FLOAT NOT NULL, idcomp FLOAT NOT NULL, fecha DATE NOT NULL, banco VARCHAR(30) NOT NULL, ncuentaban VARCHAR(30) NOT NULL, concepto VARCHAR(200) NOT NULL, tercero VARCHAR(30) NOT NULL, valortotal DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, mediopago VARCHAR(10) NOT NULL, tipo_mov VARCHAR(3) NOT NULL)',
            'CREATE TABLE tesorecaudotransferenciasgr (id_recaudo INT NOT NULL, fecha DATE NOT NULL, banco VARCHAR(30) NOT NULL, ncuentaban VARCHAR(30) NOT NULL, concepto VARCHAR(200) NOT NULL, tercero VARCHAR(30) NOT NULL, valortotal DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL)',
            'CREATE TABLE tesosinreciboscaja (id_recibos FLOAT NOT NULL, fecha DATE NOT NULL, id_recaudo DOUBLE NOT NULL, recaudado VARCHAR(8) NOT NULL, cuentacaja VARCHAR(30) NOT NULL, cuentabanco VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL)',
            'CREATE TABLE tesosinrecaudos (id_recaudo INT NOT NULL, concepto VARCHAR(200) NOT NULL, tercero VARCHAR(30) NOT NULL, tipo_mov VARCHAR(3) NOT NULL)',
        ] as $sql) {
            $con->query($sql);
        }
        $this->migrateHistory($con);
        // Con 5.000 en libros cada una, junto a los saldos iniciales de DisbursementTables.
        $con->query("INSERT INTO comprobante_det (id_det, cuenta, detalle, valdebito, valcredito, tipo_comp, numerotipo) VALUES (-11, '111017', 'Saldo inicial', 5000, 0, 102, 1), (-12, '111018', 'Saldo inicial', 5000, 0, 102, 1)");

        return $con;
    }

    /** Corre la migración que crea el historial, como al iniciar sesión. */
    private function migrateHistory(mysqli $con): void
    {
        $path = dirname(__DIR__, 5).'/Database/Migraciones/2026_12_27_000136_create_tesocambios_banco.php';
        $source = str_replace('new class($con) extends Migration {', 'new class($con) { public $schema; public function __construct(private $con) { $this->schema = $con; }', (string) file_get_contents($path), $count);
        $this->assertSame(1, $count);
        $runner = new class ($con) {
            public function __construct(private readonly mysqli $connection)
            {
            }

            /** @param  list<mixed>  $values */
            public function update(string $sql, array $values): void
            {
                $this->connection->execute_query($sql, $values);
            }

            public function tableExists(string $table): bool
            {
                return $this->connection->query("SHOW TABLES LIKE '{$table}'")->num_rows > 0;
            }
        };
        (static fn ($con) => eval('?>'.$source))($runner)->up();
    }

    /**
     * Un comprobante activo del 2026-03-10.
     *
     * @param  list<array{0: string, 1: string, 2: float, 3: float}>  $lines  cuenta, detalle, débito y crédito
     */
    private function voucher(mysqli $con, int $type, int $number, array $lines): void
    {
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, estado) VALUES ({$number}, {$type}, '2026-03-10', 'PRUEBA', '1')");
        foreach ($lines as [$account, $detail, $debit, $credit]) {
            $con->query("INSERT INTO comprobante_det (id_comp, cuenta, detalle, valdebito, valcredito, tipo_comp, numerotipo) VALUES ('{$type} {$number}', '{$account}', '{$detail}', {$debit}, {$credit}, {$type}, {$number})");
        }
    }

    private function documents(): DocumentoBancoRepository
    {
        return new DocumentoBancoRepository($this->throwawayConnection(), $this->history());
    }

    private function history(): HistorialRepository
    {
        return new HistorialRepository($this->throwawayConnection(), new InMemoryUserDirectory(InMemoryUserDirectory::user(7, username: 'pperez')));
    }

    private function document(TipoDocumento $type, int $number): DocumentoBanco
    {
        $document = $this->documents()->find($type, $number);
        $this->assertNotNull($document);

        return $document;
    }

    /**
     * Cambia el banco como la pantalla: con la versión que acaba de leer.
     *
     * @param  array<string, string>  $input
     */
    private function change(mysqli $con, TipoDocumento $type, int $number, string $account, array $input = []): int
    {
        $request = SolicitudCambio::fromInput([
            'documento' => (string) $number,
            'cuenta' => $account,
            'forma' => 'transferencia',
            'referencia' => '77',
            'causa' => 'Se pagó de otra cuenta',
            'version' => $this->document($type, $number)->version(),
            ...$input,
        ], $type->ficha()->isPayment);

        return $this->bankRecorder($con)->record($type, $request, $this->guardOf($con), new AuditContext(4, 77, 3, '10.0.0.1', '2026-03-12 08:00:00'));
    }

    private function bankRecorder(mysqli $con): CambioBancoRecorder
    {
        return new CambioBancoRecorder($con, $this->documents(), new ChequesEgreso($con, $this->catalog()), new SaldoContable($this->throwawayConnection()));
    }

    /** El usuario jdoe, que tiene abierto desde 2026-01-01. */
    private function guardOf(mysqli $con): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe');
    }
}
