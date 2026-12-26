<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoTransferencia;

use App\Audit\AuditContext;
use App\Query;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\IngresosInternos\CuentaRecaudoCatalog;
use Modules\Tesoreria\IngresosInternos\LiquidacionRepository;
use Modules\Tesoreria\IngresosInternos\OrigenIngreso;
use Modules\Tesoreria\IngresosInternos\RecaudoRecorder;
use Modules\Tesoreria\IngresosInternos\RecaudoRepository;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaCatalog;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaCatalog;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * A throwaway database with the tables a transfer collection reads and writes,
 * with the columns of the production ones (the collection's and the
 * settlement's `id_recaudo` are FLOAT AUTO_INCREMENT keys with the movement),
 * and the data every test starts from:
 * - the user jdoe, free to change documents from 2026-01-01;
 * - the contributor 892 (DEPARTAMENTO DEL META), the person 1007 (ANA  MARIA
 *   PEREZ, with a doubled space) and the bank 800 (BANCO AGRARIO);
 * - the bank account 111005 (number 45050, holder 800) and the inactive 111007;
 * - the payment media 1 (SSF FONPET, account 190404001, tercero 899) and the
 *   inactive 2;
 * - the incomes 13 ALUMBRADO PUBLICO (concept 102, budget 1.1.02.01) and 14 ASEO
 *   (concept 103, budget 1.1.02.02, whose concept has no accounting account) and
 *   15 PLAZA (no budget account), the credit account 4110 of concept 102 from
 *   2025-01-01 (4109 from 2020-01-01);
 * - the budget section 16 (ADMINISTRACION CENTRAL, cost center 02) and the
 *   source 1.2.3 (SOBRETASA);
 * - the settlements 10 (CSF, 1000.5 in two lines: 13 for 600.25 and 14 for 400.25),
 *   11 (SSF, medio_pago 2, income 13 for 500), 12 (already paid) and 13 (pending
 *   but with an active collection, collection 1).
 */
trait TransferCollectionTables
{
    use ThrowawayDatabase;

    private function transferDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query("SET SESSION sql_mode=''");
        $this->createVoucherTables($con);
        $this->createConceptAccountsTable($con);
        foreach ([
            'CREATE TABLE configbasica (restriccion_fechas CHAR(1))',
            "INSERT INTO configbasica VALUES ('N')",
            'CREATE TABLE tesoparametros (cuentacaja VARCHAR(20) NOT NULL)',
            'CREATE TABLE tesorecaudotransferencia (id_recaudo FLOAT NOT NULL AUTO_INCREMENT, idcomp FLOAT NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, banco VARCHAR(30) NOT NULL, ncuentaban VARCHAR(30) NOT NULL, concepto VARCHAR(200) NOT NULL, tercero VARCHAR(30) NOT NULL, cc VARCHAR(4) NOT NULL, valortotal DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, presupuesto INT(1) NOT NULL, mediopago VARCHAR(10) NOT NULL, tipo_mov VARCHAR(3) NOT NULL DEFAULT \'101\', fecha_reversion DATE DEFAULT NULL, concepto_reversion TEXT DEFAULT NULL, PRIMARY KEY (id_recaudo, tipo_mov))',
            'CREATE TABLE tesorecaudotransferencia_det (id_det FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recaudo FLOAT NOT NULL, ingreso VARCHAR(10) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE tesorecaudotransferencialiquidar (id_recaudo FLOAT NOT NULL AUTO_INCREMENT, idcomp FLOAT NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, banco VARCHAR(30) NOT NULL, ncuentaban VARCHAR(30) NOT NULL, concepto VARCHAR(200) NOT NULL, tercero VARCHAR(30) NOT NULL, cc VARCHAR(4) NOT NULL, valortotal DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, medio_pago INT(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL DEFAULT \'101\', fecha_reversion DATE DEFAULT NULL, concepto_reversion TEXT DEFAULT NULL, PRIMARY KEY (id_recaudo, tipo_mov))',
            'CREATE TABLE tesorecaudotransferencialiquidar_det (id_det FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recaudo FLOAT NOT NULL, ingreso VARCHAR(10) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, fuente VARCHAR(30) NOT NULL, cc VARCHAR(3) NOT NULL)',
            'CREATE TABLE pptoingtranppto (id FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(40) NOT NULL, idrecibo DOUBLE NOT NULL, valor DOUBLE NOT NULL, vigencia VARCHAR(4) NOT NULL, fuente VARCHAR(30) NOT NULL, productoservicio VARCHAR(30) NOT NULL, seccion_presupuestal VARCHAR(3) NOT NULL, medio_pago VARCHAR(3) NOT NULL, vigencia_gasto VARCHAR(3) NOT NULL)',
            'CREATE TABLE tesoingresos (codigo VARCHAR(4) NOT NULL PRIMARY KEY, nombre VARCHAR(200) NOT NULL, tipo VARCHAR(2) NOT NULL, estado VARCHAR(1) NOT NULL, terceros VARCHAR(20) NOT NULL, tipoIngreso VARCHAR(30) NOT NULL, gravado VARCHAR(1) NOT NULL, is_tercero INT DEFAULT NULL, is_cuenta INT DEFAULT NULL)',
            'CREATE TABLE tesoingresos_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(4) NOT NULL, concepto VARCHAR(4) NOT NULL, modulo VARCHAR(2) NOT NULL, tipoconce VARCHAR(2) NOT NULL, porcentaje VARCHAR(5) NOT NULL, cuentapres VARCHAR(40) NOT NULL, cuenta_clasificadora VARCHAR(50) NOT NULL, estado VARCHAR(1) NOT NULL, vigencia VARCHAR(4) NOT NULL, fuente VARCHAR(30) NOT NULL, seccion VARCHAR(2) NOT NULL)',
            "CREATE TABLE pptoseccion_presupuestal (id_seccion_presupuestal VARCHAR(2) NOT NULL, id_unidad_ejecutora VARCHAR(2) NOT NULL, nombre VARCHAR(50) NOT NULL, estado ENUM('S','N') NOT NULL, aesgpriet VARCHAR(15) NOT NULL, id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, vigencia INT NOT NULL)",
            'CREATE TABLE ccpet_fuentes_cuipo (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo_fuente VARCHAR(50) NOT NULL, nombre VARCHAR(300) NOT NULL, version VARCHAR(5) NOT NULL, concuipocpc VARCHAR(10) NOT NULL)',
            "CREATE TABLE cuentasingresosccpetseleccionadas (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(100) NOT NULL, nombre VARCHAR(600) NOT NULL, tipo VARCHAR(1) NOT NULL, nivel INT(2) NOT NULL, user VARCHAR(50) NOT NULL, dependencia VARCHAR(3) NOT NULL DEFAULT '01')",
            'CREATE TABLE centrocostos_seccionpresupuestal (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_sp INT NOT NULL, id_cc VARCHAR(3) NOT NULL)',
            "CREATE TABLE terceros (id_tercero INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre1 VARCHAR(50) NOT NULL DEFAULT '', nombre2 VARCHAR(50) NOT NULL DEFAULT '', apellido1 VARCHAR(50) NOT NULL DEFAULT '', apellido2 VARCHAR(50) NOT NULL DEFAULT '', razonsocial VARCHAR(200) NOT NULL DEFAULT '', cedulanit VARCHAR(50) NOT NULL, estado VARCHAR(1) NOT NULL DEFAULT 'S', persona INT NOT NULL DEFAULT 2)",
            'CREATE TABLE tesobancosctas (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, tercero VARCHAR(30) NOT NULL, ncuentaban VARCHAR(50) NOT NULL, tipo VARCHAR(15) NOT NULL, estado VARCHAR(1) NOT NULL, cuentant VARCHAR(20) NOT NULL)',
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, nombre VARCHAR(400) NOT NULL)',
            "CREATE TABLE tesomediodepago (id INT NOT NULL PRIMARY KEY, nombre VARCHAR(150) NOT NULL, cuentacontable VARCHAR(50) NOT NULL, tercero VARCHAR(30) NOT NULL, estado VARCHAR(1) NOT NULL, tipo ENUM('O','N') NOT NULL)",
            'CREATE TABLE dominios (valor_inicial VARCHAR(20) DEFAULT NULL, valor_final VARCHAR(20) DEFAULT NULL, descripcion_valor VARCHAR(100) DEFAULT NULL, nombre_dominio VARCHAR(100) NOT NULL, tipo VARCHAR(10) DEFAULT NULL)',
            "CREATE TABLE auditoria (id BIGINT(20) NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT(11) NOT NULL, opcion_id INT(11) NOT NULL, usuario_id INT(11) NOT NULL, accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",
        ] as $sql) {
            $con->query($sql);
        }
        foreach ([
            'CREATE TABLE ccpetprogramarclasificadores (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(30) NOT NULL, clasificadores VARCHAR(100) NOT NULL)',
            "INSERT INTO dominios (nombre_dominio, valor_inicial, valor_final) VALUES ('PERMISO_MODIFICA_DOC', 'jdoe', '2026-01-01')",
            "INSERT INTO terceros (cedulanit, razonsocial) VALUES ('892', 'DEPARTAMENTO DEL META'), ('800', 'BANCO AGRARIO')",
            "INSERT INTO terceros (cedulanit, nombre1, nombre2, apellido1, apellido2) VALUES ('1007', 'ANA', '', 'PEREZ', 'GOMEZ')",
            "INSERT INTO tesobancosctas VALUES ('111005', '800', '45050', 'Ahorros', 'S', ''), ('111007', '800', '999', 'Ahorros', 'N', '')",
            "INSERT INTO cuentasnicsp VALUES ('111005', 'AGRARIO AHORROS'), ('111007', 'AGRARIO INACTIVA'), ('4110', 'INGRESOS ALUMBRADO'), ('4109', 'INGRESOS ANTIGUOS')",
            "INSERT INTO tesomediodepago VALUES (1, 'SSF FONPET', '190404001', '899', 'S', 'O'), (2, 'VIEJO', '190000', '898', 'N', 'O')",
            "INSERT INTO tesoingresos (codigo, nombre, tipo, estado, terceros, tipoIngreso, gravado) VALUES ('13', 'Alumbrado publico', '', 'S', '', '', 'S'), ('14', 'Aseo', '', 'S', '', '', 'N'), ('15', 'Plaza', '', 'S', '', '', 'N')",
            "INSERT INTO tesoingresos_det (codigo, concepto, modulo, tipoconce, porcentaje, cuentapres, cuenta_clasificadora, estado, vigencia, fuente, seccion) VALUES
                ('13', '102', '4', 'C', '100', '1.1.02.01', 'CPC-1', 'S', '2026', '', ''),
                ('14', '103', '4', 'C', '100', '1.1.02.02', 'CPC-2', 'S', '2026', '', ''),
                ('15', '104', '4', 'C', '100', '', '', 'S', '2026', '', '')",
            "INSERT INTO conceptoscontables_det (codigo, tipo, tipocuenta, cuenta, cc, debito, credito, estado, modulo, fechainicial, asociado_a, destino_compra) VALUES
                ('102', 'C', 'N', '4109', '02', 'S', 'N', 'S', '4', '2020-01-01', '', ''),
                ('102', 'C', 'N', '4110', '02', 'S', 'N', 'S', '4', '2025-01-01', '', ''),
                ('102', 'C', 'N', '4111', '02', 'S', 'N', 'S', '4', '2027-01-01', '', ''),
                ('102', 'C', 'N', '4110', '01', 'S', 'N', 'S', '4', '2025-01-01', '', ''),
                ('104', 'C', 'N', '4110', '01', 'S', 'N', 'S', '4', '2025-01-01', '', '')",
            "INSERT INTO pptoseccion_presupuestal VALUES ('16', '01', 'ADMINISTRACION CENTRAL', 'S', '', 1, 2026)",
            "INSERT INTO ccpet_fuentes_cuipo (codigo_fuente, nombre, version, concuipocpc) VALUES ('1.2.3', 'SOBRETASA', '', '')",
            "INSERT INTO cuentasingresosccpetseleccionadas (codigo, nombre, tipo, nivel, user) VALUES ('1.1.02.01', 'IMPUESTO ALUMBRADO', 'C', 5, ''), ('1.1.02.02', 'TASA ASEO', 'C', 5, '')",
            "INSERT INTO centrocostos_seccionpresupuestal (id_sp, id_cc) VALUES (16, '02')",
            "INSERT INTO tesorecaudotransferencialiquidar (id_recaudo, idcomp, fecha, vigencia, banco, ncuentaban, concepto, tercero, cc, valortotal, estado, medio_pago, tipo_mov) VALUES
                (10, 0, '2026-03-01', '2026', '', '', 'Aportes de marzo', '892', '', 1000.5, 'S', 1, '101'),
                (11, 0, '2026-03-02', '2026', '', '', 'Recaudo SSF', '1007', '', 500, 'S', 2, '101'),
                (12, 0, '2026-03-03', '2026', '', '', 'Ya pagada', '892', '', 100, 'P', 1, '101'),
                (13, 0, '2026-03-04', '2026', '', '', 'Con recaudo activo', '892', '', 200, 'S', 1, '101')",
            "INSERT INTO tesorecaudotransferencialiquidar_det (id_recaudo, ingreso, valor, estado, fuente, cc) VALUES
                (10, '13', 600.25, 'S', '1.2.3', '16'), (10, '14', 400.25, 'S', '1.2.3', '16'),
                (11, '13', 500, 'S', '1.2.3', '16'), (12, '13', 100, 'S', '1.2.3', '16'), (13, '13', 200, 'S', '1.2.3', '16')",
            "INSERT INTO tesorecaudotransferencia (id_recaudo, idcomp, fecha, vigencia, banco, ncuentaban, concepto, tercero, cc, valortotal, estado, presupuesto, mediopago, tipo_mov) VALUES
                (1, 13, '2026-03-05', '2026', '800', '45050', 'Con recaudo activo', '892', '', 200, 'S', 3, '1', '101')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    private function catalog(): RecaudoTransferenciaCatalog
    {
        return new RecaudoTransferenciaCatalog($this->throwawayConnection());
    }

    private function repository(): RecaudoRepository
    {
        return new RecaudoRepository($this->throwawayConnection(), OrigenIngreso::Transferencia);
    }

    private function recorder(mysqli $con): RecaudoRecorder
    {
        $db = $this->throwawayConnection();
        $origin = OrigenIngreso::Transferencia;

        return new RecaudoRecorder($con, new LiquidacionTransferenciaCatalog($db), new CuentaRecaudoCatalog($db, $origin), new LiquidacionRepository($db, $origin), $this->repository(), $origin);
    }

    private function guard(mysqli $con): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe');
    }

    private function audit(): AuditContext
    {
        return new AuditContext(4, 159, 3, '10.0.0.1', '2026-03-10 08:00:00');
    }

    /**
     * A collection row of settlement $settlement (the one every collection of
     * a test needs; its lines, voucher and budget are the test's to add).
     */
    private function insertCollection(mysqli $con, int $number, int $settlement, string $date, string $status = 'S', string $movement = '101', string $account = '45050', string $medium = '1'): void
    {
        $con->query("INSERT INTO tesorecaudotransferencia (id_recaudo, idcomp, fecha, vigencia, banco, ncuentaban, concepto, tercero, cc, valortotal, estado, presupuesto, mediopago, tipo_mov)
            VALUES ({$number}, {$settlement}, '{$date}', '".substr($date, 0, 4)."', '800', '{$account}', 'Concepto', '892', '', 1, '{$status}', 3, '{$medium}', '{$movement}')");
    }

    /**
     * @return list<list<string>>
     */
    private function rows(mysqli $con, string $sql): array
    {
        return array_map(fn (array $row): array => array_map('strval', array_values($row)), Query::select($con, $sql));
    }
}
