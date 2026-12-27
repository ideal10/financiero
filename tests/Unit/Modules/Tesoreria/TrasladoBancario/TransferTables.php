<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\TrasladoBancario;

use App\Audit\AuditContext;
use App\Query;
use Modules\Tesoreria\CuentaBancaria\SaldoContable;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\TrasladoBancario\Traslado;
use Modules\Tesoreria\TrasladoBancario\TrasladoCatalog;
use Modules\Tesoreria\TrasladoBancario\TrasladoNetwork;
use Modules\Tesoreria\TrasladoBancario\TrasladoRecorder;
use Modules\Tesoreria\TrasladoBancario\TrasladoRepository;
use mysqli;
use PHPUnit\Framework\Attributes\After;
use Tests\Unit\ThrowawayDatabase;

/**
 * Una base temporal con las tablas de los traslados, con las columnas de
 * producción, para la entidad 16, y otra para la 18 de su red
 * (otherEntity()). En las dos: dos cuentas bancarias activas y una cerrada, los
 * centros de costo 01 y 02 (con cuenta de patrimonio) y 04 (sin ella), y la
 * cuenta de traslados. El usuario jdoe puede cambiar documentos desde 2020.
 */
trait TransferTables
{
    use ThrowawayDatabase;

    private ?mysqli $other = null;

    #[After]
    protected function dropOtherEntity(): void
    {
        if ($this->other !== null) {
            $this->other->query('DROP DATABASE `'.Query::select($this->other, 'SELECT DATABASE() AS name')[0]['name'].'`');
            $this->other->close();
            $this->other = null;
        }
    }

    private function transferDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createTransferTables($con, '570508');

        return $con;
    }

    /**
     * La base de la entidad 18, que se crea la primera vez que se pide.
     */
    private function otherEntity(): mysqli
    {
        if ($this->other === null) {
            $this->other = new mysqli((string) getenv('PROPERTY_TAX_TEST_DB_HOST'), (string) getenv('PROPERTY_TAX_TEST_DB_USER'), (string) getenv('PROPERTY_TAX_TEST_DB_PASSWORD'), '', (int) (getenv('PROPERTY_TAX_TEST_DB_PORT') ?: 3306));
            $this->other->set_charset('utf8');
            $name = 'property_tax_test_'.bin2hex(random_bytes(6));
            $this->other->query("CREATE DATABASE `{$name}`");
            $this->other->select_db($name);
            $this->createTransferTables($this->other, '580101');
        }

        return $this->other;
    }

    private function createTransferTables(mysqli $con, string $transferAccount): void
    {
        // Producción no usa el modo estricto.
        $con->query("SET SESSION sql_mode=''");
        $this->createVoucherTables($con);
        foreach ([
            "CREATE TABLE tesotraslados_cab (id_consignacion INT(11) NOT NULL, id_comp INT(11) NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, estado VARCHAR(1) NOT NULL, concepto VARCHAR(200) NOT NULL, origen VARCHAR(5) NOT NULL, medio_pago ENUM('201','401') NOT NULL, id_destino INT(11) NOT NULL, descripcion_rev VARCHAR(200) NOT NULL, user VARCHAR(100) NOT NULL, PRIMARY KEY (id_consignacion, medio_pago))",
            "CREATE TABLE tesotraslados (id_traslado INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, id_trasladocab INT(11) NOT NULL, fecha DATE NOT NULL, ntransaccion VARCHAR(50) NOT NULL, cco VARCHAR(4) NOT NULL, ncuentaban1 VARCHAR(50) NOT NULL, tercero1 VARCHAR(30) NOT NULL, ccd VARCHAR(4) NOT NULL, ncuentaban2 VARCHAR(50) NOT NULL, tercero2 VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo_traslado ENUM('SDF','INT','EXT') NOT NULL, destino_ext VARCHAR(5) NOT NULL, tipo_mov VARCHAR(5) NOT NULL, tipo_pago ENUM('CSF','SSF') NOT NULL, trasladoSSF ENUM('N','S') NOT NULL, idSSF INT(11) NOT NULL)",
            'CREATE TABLE tesoparametros (cuentatraslado VARCHAR(20) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE dominios (valor_inicial VARCHAR(20) DEFAULT NULL, valor_final VARCHAR(20) DEFAULT NULL, descripcion_valor VARCHAR(100) DEFAULT NULL, nombre_dominio VARCHAR(100) NOT NULL, tipo VARCHAR(10) DEFAULT NULL)',
            'CREATE TABLE usuarios (cc_usu VARCHAR(20) NOT NULL)',
            "CREATE TABLE auditoria (id BIGINT(20) NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT(11) NOT NULL, opcion_id INT(11) NOT NULL, usuario_id INT(11) NOT NULL, accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",
            'CREATE TABLE centrocosto (id_cc VARCHAR(2) NOT NULL, nombre VARCHAR(100) NOT NULL, estado VARCHAR(1) NOT NULL, cuenta_patrimonio VARCHAR(20) NOT NULL)',
            "CREATE TABLE terceros (cedulanit VARCHAR(20) NOT NULL, nombre1 VARCHAR(50) NOT NULL DEFAULT '', nombre2 VARCHAR(50) NOT NULL DEFAULT '', apellido1 VARCHAR(50) NOT NULL DEFAULT '', apellido2 VARCHAR(50) NOT NULL DEFAULT '', razonsocial VARCHAR(200) NOT NULL DEFAULT '', estado VARCHAR(1) NOT NULL DEFAULT 'S', persona INT NOT NULL DEFAULT 2)",
            'CREATE TABLE tesobancosctas (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, tercero VARCHAR(30) NOT NULL, ncuentaban VARCHAR(50) NOT NULL, tipo VARCHAR(15) NOT NULL, estado VARCHAR(1) NOT NULL, cuentant VARCHAR(20) NOT NULL)',
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, nombre VARCHAR(400) NOT NULL, tipo VARCHAR(10) NOT NULL)',
            "INSERT INTO tesoparametros VALUES ('{$transferAccount}', 'S')",
            "INSERT INTO dominios (nombre_dominio, valor_inicial, valor_final, tipo) VALUES ('PERMISO_MODIFICA_DOC', 'jdoe', '2020-01-01', '2025')",
            "INSERT INTO usuarios VALUES ('jdoe')",
            "INSERT INTO centrocosto VALUES ('01', 'ADMINISTRACION', 'S', '310501'), ('02', 'SALUD', 'S', '310502'), ('03', 'CERRADO', 'N', '310503'), ('04', 'NUEVO', 'S', '')",
            "INSERT INTO terceros (cedulanit, razonsocial) VALUES ('800', 'BANCO AGRARIO'), ('801', 'BANCOLOMBIA')",
            "INSERT INTO cuentasnicsp VALUES ('310501', 'PATRIMONIO', 'Auxiliar'), ('111005', 'CUENTA CORRIENTE AGRARIO', 'Auxiliar'), ('111006', 'AHORROS BANCOLOMBIA', 'Auxiliar'), ('111007', 'CERRADA', 'Auxiliar')",
            "INSERT INTO tesobancosctas VALUES ('111005', '800', '123-45', 'Corriente', 'S', ''), ('111006', '801', '678-90', 'Ahorros', 'S', ''), ('111007', '800', '000-00', 'Ahorros', 'N', '')",
        ] as $sql) {
            $con->query($sql);
        }
        $this->seedBankFunds($con, ['111005', '111006']);
    }

    private function network(): TrasladoNetwork
    {
        return new TrasladoNetwork(
            static fn (): array => [
                ['codigo' => '16', 'base' => 'propia', 'usuario' => 'u', 'nombre' => 'ALCALDIA', 'tipo' => 'IN'],
                ['codigo' => '18', 'base' => 'otra', 'usuario' => 'u', 'nombre' => 'ACUEDUCTO', 'tipo' => 'EX'],
            ],
            fn (): mysqli => $this->otherEntity(),
        );
    }

    /**
     * @param  array<string, mixed>  $change
     * @return array<string, mixed>
     */
    private static function line(array $change = []): array
    {
        return $change + ['transaccion' => 'T-1', 'cc_origen' => '01', 'cuenta_origen' => '111005', 'cc_destino' => '01', 'cuenta_destino' => '111006', 'fondos' => 'CSF', 'valor' => 1000];
    }

    /**
     * @param  list<array<string, mixed>>|null  $lines
     */
    private function transfer(mysqli $con, ?array $lines = null, string $date = '2026-03-10', string $concept = 'Para la nomina', string $destination = ''): Traslado
    {
        return Traslado::fromInput(['fecha' => $date, 'concepto' => $concept, 'destino' => $destination, 'lineas' => json_encode($lines ?? [self::line()])], new TrasladoCatalog($con), $this->network());
    }

    private function recorder(mysqli $con): TrasladoRecorder
    {
        return new TrasladoRecorder($con, new TrasladoCatalog($con), $this->network(), new SaldoContable($this->throwawayConnection()));
    }

    private function create(mysqli $con, ?Traslado $transfer = null): int
    {
        return $this->recorder($con)->create($transfer ?? $this->transfer($con), $this->guard($con), $this->context(), 'JDOE');
    }

    private function annul(mysqli $con, int $number): void
    {
        $this->recorder($con)->annul($number, $this->guard($con), $this->context());
    }

    private function reverse(mysqli $con, int $number, string $date = '2026-04-01', string $concept = 'Se hizo a otra cuenta'): void
    {
        $this->recorder($con)->reverse($number, $date, $concept, $this->guard($con), $this->context(), 'ANA');
    }

    private function repository(mysqli $con): TrasladoRepository
    {
        return new TrasladoRepository($this->throwawayConnection(), new LegacyNames($con), $this->network(), new TrasladoCatalog($con));
    }

    private function guard(mysqli $con): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe');
    }

    private function context(): AuditContext
    {
        return new AuditContext(4, 120, 5, '10.0.0.1', '2026-12-25 10:00:00');
    }

    /**
     * @return list<list<string>>
     */
    private function rows(mysqli $con, string $sql): array
    {
        return array_map(static fn (array $row): array => array_map('strval', array_values($row)), Query::select($con, $sql));
    }
}
