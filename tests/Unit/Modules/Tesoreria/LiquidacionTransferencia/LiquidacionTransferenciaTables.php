<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\LiquidacionTransferencia;

use App\Audit\AuditContext;
use App\Query;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\LiquidacionTransferencia\CambioLiquidacionTransferencia;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaCatalog;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaRecorder;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaRepository;
use Modules\Tesoreria\LiquidacionTransferencia\NuevaLiquidacionTransferencia;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * A throwaway database with the tables a transfer settlement reads and writes,
 * with the columns of the production ones (`id_recaudo` is a FLOAT
 * AUTO_INCREMENT key with the movement), and the data every test starts from:
 * - the user jdoe, free to change documents from 2026-01-01;
 * - the contributors 892 (DEPARTAMENTO DEL META), 8925 (OTRO CONTRIBUYENTE) and
 *   the person 1007 (ANA  PEREZ GOMEZ, with a doubled space);
 * - the incomes 13 ALUMBRADO PUBLICO (accounted, concept 102, budget account,
 *   source 1.2.3), 14 ASEO (not accounted), 15 PLAZA (does not affect the
 *   budget, concept 104), 16 COMPUESTO (compound: 60 % to the source 1.2.3 and
 *   40 % to none in 2026, and 100 % in 2025), 17 SIN PARAMETRIZAR (nothing set),
 *   18 INACTIVO, 19 SIN CUENTA (accounted, concept 105 has no accounts) and
 *   ZETA (not numeric);
 * - the budget income accounts 1.1.02.01 to 1.1.02.04 selected, none programmed
 *   with a classifier;
 * - the concept 102 with two versions of each side for the cost center 02
 *   (debit 1305 from 2020 and 1306 from 2025, credit 4109 from 2020 and 4110
 *   from 2025) and one for 01 (debit 1305, credit 4110), the concept 104 for 01
 *   (debit 1305, credit 4111), the concept 103 for 01 (debit 1305 only, so it
 *   passes the check of an income that is not gravado);
 * - the budget sections 16 (ADMINISTRACION CENTRAL, cost center 02) and 21
 *   (FONDO LOCAL, no cost center) and the source 1.2.3 (SOBRETASA);
 * - the settlements 10 (CSF, 1000.5 in two lines: income 13 for 600.25 and 14
 *   for 400.25), 11 (SSF, not accounted, income 13 for 500), 12 (paid, collection
 *   1), 13 (still S but collected by the active collection 2), 14 (annulled), 15
 *   (reversed, with its 301 row) and 16 (S, whose only collection, 3, is annulled).
 */
trait LiquidacionTransferenciaTables
{
    use ThrowawayDatabase;

    private function liquidationDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query("SET SESSION sql_mode=''");
        $this->createVoucherTables($con);
        $this->createConceptAccountsTable($con);
        foreach ([
            'CREATE TABLE tesorecaudotransferencia (id_recaudo FLOAT NOT NULL AUTO_INCREMENT, idcomp FLOAT NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, banco VARCHAR(30) NOT NULL, ncuentaban VARCHAR(30) NOT NULL, concepto VARCHAR(200) NOT NULL, tercero VARCHAR(30) NOT NULL, cc VARCHAR(4) NOT NULL, valortotal DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, presupuesto INT(1) NOT NULL, mediopago VARCHAR(10) NOT NULL, tipo_mov VARCHAR(3) NOT NULL DEFAULT \'101\', fecha_reversion DATE DEFAULT NULL, concepto_reversion TEXT DEFAULT NULL, PRIMARY KEY (id_recaudo, tipo_mov))',
            'CREATE TABLE tesorecaudotransferencialiquidar (id_recaudo FLOAT NOT NULL AUTO_INCREMENT, idcomp FLOAT NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, banco VARCHAR(30) NOT NULL, ncuentaban VARCHAR(30) NOT NULL, concepto VARCHAR(200) NOT NULL, tercero VARCHAR(30) NOT NULL, cc VARCHAR(4) NOT NULL, valortotal DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, medio_pago INT(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL DEFAULT \'101\', fecha_reversion DATE DEFAULT NULL, concepto_reversion TEXT DEFAULT NULL, PRIMARY KEY (id_recaudo, tipo_mov))',
            'CREATE TABLE tesorecaudotransferencialiquidar_det (id_det FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recaudo FLOAT NOT NULL, ingreso VARCHAR(10) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, fuente VARCHAR(30) NOT NULL, cc VARCHAR(3) NOT NULL)',
            'CREATE TABLE tesoingresos (codigo VARCHAR(4) NOT NULL PRIMARY KEY, nombre VARCHAR(200) NOT NULL, tipo VARCHAR(2) NOT NULL, estado VARCHAR(1) NOT NULL, terceros VARCHAR(20) NOT NULL, tipoIngreso VARCHAR(30) NOT NULL, gravado VARCHAR(1) NOT NULL, is_tercero INT(11) DEFAULT NULL, is_cuenta INT(11) DEFAULT NULL)',
            'CREATE TABLE tesoingresos_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(4) NOT NULL, concepto VARCHAR(4) NOT NULL, modulo VARCHAR(2) NOT NULL, tipoconce VARCHAR(2) NOT NULL, porcentaje VARCHAR(5) NOT NULL, cuentapres VARCHAR(40) NOT NULL, cuenta_clasificadora VARCHAR(50) NOT NULL, estado VARCHAR(1) NOT NULL, vigencia VARCHAR(4) NOT NULL, fuente VARCHAR(30) NOT NULL, seccion VARCHAR(2) NOT NULL)',
            "CREATE TABLE cuentasingresosccpetseleccionadas (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(100) NOT NULL, nombre VARCHAR(600) NOT NULL, tipo VARCHAR(1) NOT NULL, nivel INT(2) NOT NULL, user VARCHAR(50) NOT NULL, dependencia VARCHAR(3) NOT NULL DEFAULT '01')",
            'CREATE TABLE ccpetprogramarclasificadores (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(30) NOT NULL, clasificadores VARCHAR(100) NOT NULL)',
            'CREATE TABLE tesoingresos_fuentes (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(4) NOT NULL, fuente VARCHAR(30) NOT NULL, estado VARCHAR(1) NOT NULL)',
            "CREATE TABLE pptoseccion_presupuestal (id_seccion_presupuestal VARCHAR(2) NOT NULL, id_unidad_ejecutora VARCHAR(2) NOT NULL, nombre VARCHAR(50) NOT NULL, estado ENUM('S','N') NOT NULL, aesgpriet VARCHAR(15) NOT NULL, id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, vigencia INT NOT NULL)",
            'CREATE TABLE ccpet_fuentes_cuipo (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo_fuente VARCHAR(50) NOT NULL, nombre VARCHAR(300) NOT NULL, version VARCHAR(5) NOT NULL, concuipocpc VARCHAR(10) NOT NULL)',
            'CREATE TABLE centrocostos_seccionpresupuestal (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_sp INT NOT NULL, id_cc VARCHAR(3) NOT NULL)',
            "CREATE TABLE terceros (id_tercero INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre1 VARCHAR(50) NOT NULL DEFAULT '', nombre2 VARCHAR(50) NOT NULL DEFAULT '', apellido1 VARCHAR(50) NOT NULL DEFAULT '', apellido2 VARCHAR(50) NOT NULL DEFAULT '', razonsocial VARCHAR(200) NOT NULL DEFAULT '', cedulanit VARCHAR(50) NOT NULL, estado VARCHAR(1) NOT NULL DEFAULT 'S')",
            'CREATE TABLE dominios (valor_inicial VARCHAR(20) DEFAULT NULL, valor_final VARCHAR(20) DEFAULT NULL, descripcion_valor VARCHAR(100) DEFAULT NULL, nombre_dominio VARCHAR(100) NOT NULL, tipo VARCHAR(10) DEFAULT NULL)',
            "CREATE TABLE auditoria (id BIGINT(20) NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT(11) NOT NULL, opcion_id INT(11) NOT NULL, usuario_id INT(11) NOT NULL, accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",
        ] as $sql) {
            $con->query($sql);
        }
        foreach ([
            "INSERT INTO dominios (nombre_dominio, valor_inicial, valor_final) VALUES ('PERMISO_MODIFICA_DOC', 'jdoe', '2026-01-01')",
            "INSERT INTO terceros (cedulanit, razonsocial) VALUES ('892', 'DEPARTAMENTO DEL META'), ('8925', 'OTRO CONTRIBUYENTE')",
            "INSERT INTO terceros (cedulanit, nombre1, nombre2, apellido1, apellido2) VALUES ('1007', 'ANA', '', 'PEREZ', 'GOMEZ')",
            "INSERT INTO tesoingresos (codigo, nombre, tipo, estado, terceros, tipoIngreso, gravado, is_tercero, is_cuenta) VALUES
                ('13', 'Alumbrado publico', 'S', 'S', '', '', 'S', 2, 2),
                ('14', 'Aseo', 'S', 'S', '', '', 'N', 2, 2),
                ('15', 'Plaza', 'S', 'S', '', '', 'S', 2, 1),
                ('16', 'Compuesto', 'C', 'S', '', '', 'S', 2, 2),
                ('17', 'Sin parametrizar', 'S', 'S', '', '', 'S', NULL, NULL),
                ('18', 'Inactivo', 'S', 'N', '', '', 'S', 2, 2),
                ('19', 'Sin cuenta', 'S', 'S', '', '', 'S', 2, 1),
                ('ZETA', 'Zeta', 'S', 'S', '', '', 'N', 2, 1)",
            "INSERT INTO tesoingresos_det (codigo, concepto, modulo, tipoconce, porcentaje, cuentapres, cuenta_clasificadora, estado, vigencia, fuente, seccion) VALUES
                ('13', '102', '4', 'C', '100', '1.1.02.01', 'CPC-1', 'S', '2026', '1.2.3', '16'),
                ('14', '103', '4', 'C', '100', '1.1.02.02', 'CPC-2', 'S', '2026', '1.2.3', '16'),
                ('15', '104', '4', 'C', '100', '', '', 'S', '2026', '', ''),
                ('16', '102', '4', 'C', '60', '1.1.02.03', '', 'S', '2026', '1.2.3', '16'),
                ('16', '104', '4', 'C', '40', '1.1.02.04', '', 'S', '2026', '9.9.9', '21'),
                ('16', '102', '4', 'C', '100', '1.1.02.03', '', 'S', '2025', '1.2.3', '16'),
                ('19', '105', '4', 'C', '100', '', '', 'S', '2026', '', ''),
                ('ZETA', '104', '4', 'C', '100', '', '', 'S', '2026', '', '')",
            "INSERT INTO cuentasingresosccpetseleccionadas (codigo, nombre, tipo, nivel, user) VALUES ('1.1.02.01', 'IMPUESTO ALUMBRADO', 'C', 5, ''), ('1.1.02.02', 'TASA ASEO', 'C', 5, ''), ('1.1.02.03', 'COMPUESTO A', 'C', 5, ''), ('1.1.02.04', 'COMPUESTO B', 'C', 5, '')",
            "INSERT INTO tesoingresos_fuentes (codigo, fuente, estado) VALUES ('13', '1.2.3', 'S'), ('14', '1.2.3', 'S'), ('14', '4.5.6', 'N')",
            "INSERT INTO conceptoscontables_det (codigo, tipo, tipocuenta, cuenta, cc, debito, credito, estado, modulo, fechainicial, asociado_a, destino_compra) VALUES
                ('102', 'C', 'N', '1305', '02', 'S', 'N', 'S', '4', '2020-01-01', '', ''),
                ('102', 'C', 'N', '1306', '02', 'S', 'N', 'S', '4', '2025-01-01', '', ''),
                ('102', 'C', 'N', '4109', '02', 'N', 'S', 'S', '4', '2020-01-01', '', ''),
                ('102', 'C', 'N', '4110', '02', 'N', 'S', 'S', '4', '2025-01-01', '', ''),
                ('102', 'C', 'N', '1305', '01', 'S', 'N', 'S', '4', '2020-01-01', '', ''),
                ('102', 'C', 'N', '4110', '01', 'N', 'S', 'S', '4', '2020-01-01', '', ''),
                ('104', 'C', 'N', '1305', '01', 'S', 'N', 'S', '4', '2020-01-01', '', ''),
                ('104', 'C', 'N', '4111', '01', 'N', 'S', 'S', '4', '2020-01-01', '', ''),
                ('103', 'C', 'N', '1305', '01', 'S', 'N', 'S', '4', '2020-01-01', '', '')",
            "INSERT INTO pptoseccion_presupuestal VALUES ('16', '01', 'ADMINISTRACION CENTRAL', 'S', '', 1, 2026), ('21', '01', 'FONDO LOCAL', 'S', '', 2, 2026), ('30', '01', 'INACTIVA', 'N', '', 3, 2026)",
            "INSERT INTO ccpet_fuentes_cuipo (codigo_fuente, nombre, version, concuipocpc) VALUES ('1.2.3', 'SOBRETASA', '1', '')",
            "INSERT INTO centrocostos_seccionpresupuestal (id_sp, id_cc) VALUES (16, '02')",
            "INSERT INTO tesorecaudotransferencialiquidar (id_recaudo, idcomp, fecha, vigencia, banco, ncuentaban, concepto, tercero, cc, valortotal, estado, medio_pago, tipo_mov, fecha_reversion, concepto_reversion) VALUES
                (10, 0, '2026-03-01', '2026', '', '', 'APORTES DE MARZO', '892', '', 1000.5, 'S', 1, '101', NULL, NULL),
                (11, 0, '2026-03-02', '2026', '', '', 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - RECAUDO SSF', '1007', '', 500, 'S', 2, '101', NULL, NULL),
                (12, 0, '2026-03-03', '2026', '', '', 'YA PAGADA', '892', '', 100, 'P', 1, '101', NULL, NULL),
                (13, 0, '2026-03-04', '2026', '', '', 'CON RECAUDO ACTIVO', '8925', '', 200, 'S', 1, '101', NULL, NULL),
                (14, 0, '2026-03-05', '2026', '', '', 'ANULADA', '892', '', 300, 'N', 1, '101', NULL, NULL),
                (15, 0, '2026-03-06', '2026', '', '', 'REVERSADA', '892', '', 400, 'R', 1, '101', NULL, NULL),
                (15, 0, '2026-03-20', '2026', '', '', 'REVERSION', '892', '', 400, 'R', 1, '301', '2026-03-20', 'REVERSION'),
                (16, 0, '2026-03-07', '2026', '', '', 'RECAUDO ANULADO', '892', '', 50, 'S', 1, '101', NULL, NULL)",
            "INSERT INTO tesorecaudotransferencialiquidar_det (id_recaudo, ingreso, valor, estado, fuente, cc) VALUES
                (10, '13', 600.25, 'S', '1.2.3', '16'), (10, '14', 400.25, 'S', '1.2.3', '16'),
                (11, '13', 500, 'S', '1.2.3', '16'), (12, '13', 100, 'S', '1.2.3', '16'), (13, '13', 200, 'S', '1.2.3', '16'),
                (14, '13', 300, 'S', '1.2.3', '16'), (15, '13', 400, 'S', '1.2.3', '16'), (16, '13', 50, 'S', '1.2.3', '16')",
            "INSERT INTO tesorecaudotransferencia (id_recaudo, idcomp, fecha, vigencia, banco, ncuentaban, concepto, tercero, cc, valortotal, estado, presupuesto, mediopago, tipo_mov) VALUES
                (1, 12, '2026-03-08', '2026', '800', '45050', 'Pagada', '892', '', 100, 'S', 3, '1', '101'),
                (2, 13, '2026-03-09', '2026', '800', '45050', 'Con recaudo activo', '8925', '', 200, 'S', 3, '1', '101'),
                (3, 16, '2026-03-10', '2026', '800', '45050', 'Anulado', '892', '', 50, 'N', 3, '1', '101')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    private function catalog(): LiquidacionTransferenciaCatalog
    {
        return new LiquidacionTransferenciaCatalog($this->throwawayConnection());
    }

    private function repository(): LiquidacionTransferenciaRepository
    {
        return new LiquidacionTransferenciaRepository($this->throwawayConnection());
    }

    private function recorder(mysqli $con): LiquidacionTransferenciaRecorder
    {
        return new LiquidacionTransferenciaRecorder($con, $this->catalog(), $this->repository());
    }

    /**
     * What Crear posts, with the first line (13 of the section 16) and the
     * second (14 of 21) the seeded settlement 10 has, unless overridden.
     *
     * @param  array<string, mixed>  $input
     */
    private function newSettlement(array $input = []): NuevaLiquidacionTransferencia
    {
        return NuevaLiquidacionTransferencia::fromInput($this->posted($input));
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function change(int $number, array $input = []): CambioLiquidacionTransferencia
    {
        return CambioLiquidacionTransferencia::fromInput(['consecutivo' => $number] + $this->posted($input));
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function posted(array $input): array
    {
        $input = $input + [
            'fecha' => '2026-03-10', 'tercero' => '892', 'causacion' => '1', 'mediopago' => 'CSF', 'concepto' => 'Aportes de abril',
            'detalle' => [
                ['ingreso' => '13', 'seccion' => '16', 'fuente' => '1.2.3', 'valor' => '600.25'],
                ['ingreso' => '14', 'seccion' => '21', 'fuente' => '1.2.3', 'valor' => '400.25'],
            ],
        ];
        $input['detalle'] = is_array($input['detalle']) ? json_encode($input['detalle']) : $input['detalle'];

        return $input;
    }

    private function guard(mysqli $con): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe');
    }

    private function audit(): AuditContext
    {
        return new AuditContext(4, 108, 3, '10.0.0.1', '2026-03-10 08:00:00');
    }

    /**
     * @return list<list<string>>
     */
    private function rows(mysqli $con, string $sql): array
    {
        return array_map(fn (array $row): array => array_map('strval', array_values($row)), Query::select($con, $sql));
    }
}
