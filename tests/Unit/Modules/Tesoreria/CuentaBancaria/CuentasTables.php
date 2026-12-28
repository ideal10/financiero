<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CuentaBancaria;

use App\Audit\AuditContext;
use Modules\Tesoreria\CuentaBancaria\CuentaBancariaRecorder;
use Modules\Tesoreria\CuentaBancaria\CuentaBancariaRepository;
use Modules\Tesoreria\CuentaBancaria\SaldoContable;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * Las tablas de las cuentas bancarias, con las columnas de producción que se leen:
 * - bancos 800 BANCO AGRARIO y 860 BANCO DE BOGOTA (activos) y 890 BANCO VIEJO (inactivo);
 * - 111005001: corriente del 800, número 0045, saldo 1.000, con chequera y en un egreso;
 * - 111005003: número 777, su cuenta contable ya no existe;
 * - 111006001: ahorros del 860, número 12345678, sin usar, con la fuente 1.2.1;
 * - 111006002: ahorros del 860, número 999, sin usar, inactiva;
 * - libres: 111006009 y 113210; 111006 (mayor), 111006010 (inactiva) y 5120 no sirven.
 */
trait CuentasTables
{
    use ThrowawayDatabase;

    private function accountsDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $this->seedBankFunds($con, ['111005001'], 1000);
        foreach (['tesoegresos' => 'cuentabanco', 'tesoegresosnomina' => 'cuentabanco', 'tesoconsignaciones' => 'ncuentaban', 'tesonotasbancarias_det' => 'ncuentaban', 'tesosinidentificar' => 'ncuentaban', 'tesoidentificar' => 'ncuentaban', 'tesorecaudotransferencia' => 'ncuentaban', 'tesorecaudotransferencialiquidar' => 'ncuentaban', 'tesorecaudotransferenciasgr' => 'ncuentaban'] as $table => $column) {
            $con->query("CREATE TABLE {$table} ({$column} VARCHAR(50) NOT NULL)");
        }
        foreach ([
            'CREATE TABLE tesotraslados (ncuentaban1 VARCHAR(50) NOT NULL, ncuentaban2 VARCHAR(50) NOT NULL)',
            'CREATE TABLE tesobancosctas (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, tercero VARCHAR(30) NOT NULL, ncuentaban VARCHAR(50) NOT NULL, tipo VARCHAR(20) NOT NULL, estado VARCHAR(1) NOT NULL, cuentant VARCHAR(20) NOT NULL) ENGINE=InnoDB',
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, nombre VARCHAR(400) NOT NULL, tipo VARCHAR(20) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE terceros (cedulanit VARCHAR(30) NOT NULL PRIMARY KEY, persona VARCHAR(1) NOT NULL, nombre1 VARCHAR(100) NOT NULL, nombre2 VARCHAR(100) NOT NULL, apellido1 VARCHAR(100) NOT NULL, apellido2 VARCHAR(100) NOT NULL, razonsocial VARCHAR(200) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE teso_banco_fuente (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, banco VARCHAR(20) NOT NULL, fuente VARCHAR(50) NOT NULL)',
            'CREATE TABLE ccpet_fuentes_cuipo (codigo_fuente VARCHAR(50) NOT NULL, nombre VARCHAR(200) NOT NULL, version INT NOT NULL)',
            'CREATE TABLE tesochequeras (banco VARCHAR(30) NOT NULL, cuentabancaria VARCHAR(50) NOT NULL)',
            'CREATE TABLE auditoria (id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL, accion VARCHAR(50) NOT NULL, ip VARCHAR(50) NOT NULL, nombre_funcion VARCHAR(100) NOT NULL, fecha DATETIME NOT NULL, consecutivo VARCHAR(50) NOT NULL, detalle TEXT NOT NULL)',
            "INSERT INTO terceros VALUES ('800', '1', '', '', '', '', 'BANCO AGRARIO', 'S'), ('860', '1', '', '', '', '', 'BANCO DE BOGOTA', 'S'), ('890', '1', '', '', '', '', 'BANCO VIEJO', 'N')",
            "INSERT INTO cuentasnicsp VALUES ('111005001', 'AGRARIO 45', 'Auxiliar', 'S'), ('111006001', 'BOGOTA 12345678', 'Auxiliar', 'S'), ('111006002', 'BOGOTA 999', 'Auxiliar', 'S'),
                ('111006009', 'NUEVA', 'Auxiliar', 'S'), ('113210', 'RESTRINGIDO', 'Auxiliar', 'S'), ('111006', 'AHORRO', 'Mayor', 'S'), ('111006010', 'CERRADA', 'Auxiliar', 'N'), ('5120', 'GASTO', 'Auxiliar', 'S')",
            "INSERT INTO tesobancosctas VALUES ('111005001', '800', '0045', 'Corriente', 'S', ''), ('111005003', '800', '777', 'Corriente', 'S', ''), ('111006001', '860', '12345678', 'Ahorros', 'S', ''), ('111006002', '860', '999', 'Ahorros', 'N', '')",
            "INSERT INTO teso_banco_fuente (banco, fuente) VALUES ('111006001', '1.2.1')",
            "INSERT INTO ccpet_fuentes_cuipo VALUES ('1.2.1', 'SGP', 2), ('1.2.1', 'VIEJO', 1)",
            "INSERT INTO tesochequeras VALUES ('800', '0045')",
            "INSERT INTO tesoegresos VALUES ('0045')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    private function accountRepository(): CuentaBancariaRepository
    {
        return new CuentaBancariaRepository($this->throwawayConnection(), new SaldoContable($this->throwawayConnection()));
    }

    private function accountRecorder(): CuentaBancariaRecorder
    {
        return new CuentaBancariaRecorder($this->throwawayConnection(), $this->accountRepository());
    }

    private function accountAudit(): AuditContext
    {
        return new AuditContext(4, 494, 7, '10.0.0.1', '2026-12-27 10:00:00');
    }
}
