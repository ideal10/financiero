<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\IngresosInternos;

use App\Audit\AuditContext;
use App\Query;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\IngresosInternos\LiquidacionForm;
use Modules\Tesoreria\IngresosInternos\LiquidacionRecorder;
use Modules\Tesoreria\IngresosInternos\LiquidacionRepository;
use Modules\Tesoreria\IngresosInternos\NuevaLiquidacion;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaCatalog;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * Una base temporal con las tablas que lee y escribe una liquidación de
 * ingresos internos, con las columnas de las de producción (y `id_comp` ya
 * sin índice único, como lo deja la migración …000109):
 * - el usuario jdoe puede cambiar documentos desde 2026-01-01;
 * - los terceros 892 (DEPARTAMENTO DEL META), 8925 (OTRO TERCERO) y 1007 (ANA PEREZ);
 * - los ingresos 13 Arriendo (contabiliza, concepto 102), 14 Copias (no
 *   contabiliza), 16 Compuesto (60 % y 40 % en 2026, 100 % en 2025) y 19 Sin
 *   cuenta (su concepto no tiene cuentas);
 * - el concepto 102 con dos versiones por lado en el centro de costo 02
 *   (1305 y 1306 al débito, 4109 y 4110 al crédito) y una en el 01, y el 104 en el 01;
 * - las secciones 16 (centro de costo 02) y 21 (sin centro de costo);
 * - las liquidaciones 10 (activa, 1000.5 en dos ingresos), 11 (sin causación,
 *   SSF), 12 (pagada por el recaudo 1), 13 (activa, pero con el recaudo activo
 *   2), 14 (anulada), 15 (reversada, con su fila 301) y 16 (activa: su recaudo
 *   3 está anulado).
 */
trait LiquidacionTables
{
    use ThrowawayDatabase;

    private function settlementDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query("SET SESSION sql_mode='STRICT_ALL_TABLES'");
        $this->createVoucherTables($con);
        $this->createConceptAccountsTable($con);
        foreach ([
            // Sin la restricción: los datos de prueba no siguen el orden; las pruebas que la necesitan la activan.
            'CREATE TABLE configbasica (restriccion_fechas CHAR(1))',
            "INSERT INTO configbasica VALUES ('N')",
            "CREATE TABLE tesosinrecaudos (id_recaudo FLOAT NOT NULL AUTO_INCREMENT, id_comp INT NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, tercero VARCHAR(40) NOT NULL, valortotal DOUBLE NOT NULL, concepto VARCHAR(250) NOT NULL, estado VARCHAR(1) NOT NULL, cc VARCHAR(3) NOT NULL, tipo_mov VARCHAR(3) NOT NULL DEFAULT '101', medio_pago VARCHAR(3) NOT NULL DEFAULT '', PRIMARY KEY (id_recaudo, tipo_mov), KEY id_comp (id_comp))",
            'CREATE TABLE tesosinrecaudos_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recaudo FLOAT NOT NULL, ingreso VARCHAR(5) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, cc VARCHAR(3) NOT NULL, fuente VARCHAR(30) NOT NULL, seccion VARCHAR(2) NOT NULL, cuentapres VARCHAR(40) NOT NULL, cuenta_clasificadora VARCHAR(40) NOT NULL)',
            "CREATE TABLE tesosinreciboscaja (id_recibos INT NOT NULL, id_recaudo INT NOT NULL, estado VARCHAR(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL DEFAULT '101', PRIMARY KEY (id_recibos, tipo_mov))",
            'CREATE TABLE tesoingresos (codigo VARCHAR(4) NOT NULL PRIMARY KEY, nombre VARCHAR(200) NOT NULL, tipo VARCHAR(2) NOT NULL, estado VARCHAR(1) NOT NULL, gravado VARCHAR(1) NOT NULL, is_tercero INT DEFAULT NULL, is_cuenta INT DEFAULT NULL)',
            'CREATE TABLE tesoingresos_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(4) NOT NULL, concepto VARCHAR(4) NOT NULL, modulo VARCHAR(2) NOT NULL, tipoconce VARCHAR(2) NOT NULL, porcentaje VARCHAR(5) NOT NULL, cuentapres VARCHAR(40) NOT NULL, cuenta_clasificadora VARCHAR(50) NOT NULL, estado VARCHAR(1) NOT NULL, vigencia VARCHAR(4) NOT NULL, fuente VARCHAR(30) NOT NULL, seccion VARCHAR(2) NOT NULL)',
            "CREATE TABLE cuentasingresosccpetseleccionadas (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(100) NOT NULL, nombre VARCHAR(600) NOT NULL, tipo VARCHAR(1) NOT NULL, nivel INT(2) NOT NULL, user VARCHAR(50) NOT NULL, dependencia VARCHAR(3) NOT NULL DEFAULT '01')",
            'CREATE TABLE ccpetprogramarclasificadores (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(30) NOT NULL, clasificadores VARCHAR(100) NOT NULL)',
            'CREATE TABLE tesoingresos_fuentes (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(4) NOT NULL, fuente VARCHAR(30) NOT NULL, estado VARCHAR(1) NOT NULL)',
            "CREATE TABLE pptoseccion_presupuestal (id_seccion_presupuestal VARCHAR(2) NOT NULL, id_unidad_ejecutora VARCHAR(2) NOT NULL, nombre VARCHAR(50) NOT NULL, estado ENUM('S','N') NOT NULL, aesgpriet VARCHAR(15) NOT NULL, id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, vigencia INT NOT NULL)",
            'CREATE TABLE ccpet_fuentes_cuipo (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo_fuente VARCHAR(50) NOT NULL, nombre VARCHAR(300) NOT NULL, version VARCHAR(5) NOT NULL, concuipocpc VARCHAR(10) NOT NULL)',
            'CREATE TABLE centrocostos_seccionpresupuestal (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_sp INT NOT NULL, id_cc VARCHAR(3) NOT NULL)',
            "CREATE TABLE terceros (id_tercero INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre1 VARCHAR(50) NOT NULL DEFAULT '', nombre2 VARCHAR(50) NOT NULL DEFAULT '', apellido1 VARCHAR(50) NOT NULL DEFAULT '', apellido2 VARCHAR(50) NOT NULL DEFAULT '', razonsocial VARCHAR(200) NOT NULL DEFAULT '', cedulanit VARCHAR(50) NOT NULL, estado VARCHAR(1) NOT NULL DEFAULT 'S', persona INT NOT NULL DEFAULT 2)",
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL, nombre VARCHAR(200) NOT NULL)',
            'CREATE TABLE dominios (valor_inicial VARCHAR(20) DEFAULT NULL, valor_final VARCHAR(20) DEFAULT NULL, descripcion_valor VARCHAR(100) DEFAULT NULL, nombre_dominio VARCHAR(100) NOT NULL, tipo VARCHAR(10) DEFAULT NULL)',
            "CREATE TABLE auditoria (id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL, accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",
            "INSERT INTO dominios (nombre_dominio, valor_inicial, valor_final) VALUES ('PERMISO_MODIFICA_DOC', 'jdoe', '2026-01-01')",
            "INSERT INTO terceros (cedulanit, razonsocial) VALUES ('8925', 'OTRO TERCERO'), ('892', 'DEPARTAMENTO DEL META')",
            "INSERT INTO terceros (cedulanit, nombre1, apellido1) VALUES ('1007', 'ANA', 'PEREZ')",
            "INSERT INTO tesoingresos (codigo, nombre, tipo, estado, gravado, is_tercero, is_cuenta) VALUES ('13', 'Arriendo', 'S', 'S', 'S', 2, 2), ('14', 'Copias', 'S', 'S', 'N', 2, 2), ('16', 'Compuesto', 'C', 'S', 'S', 2, 2), ('19', 'Sin cuenta', 'S', 'S', 'S', 2, 1)",
            "INSERT INTO tesoingresos_det (codigo, concepto, modulo, tipoconce, porcentaje, cuentapres, cuenta_clasificadora, estado, vigencia, fuente, seccion) VALUES
                ('13', '102', '4', 'C', '100', '1.1.02.01', '', 'S', '2026', '1.2.3', '16'),
                ('14', '103', '4', 'C', '100', '1.1.02.02', '', 'S', '2026', '1.2.3', '16'),
                ('16', '102', '4', 'C', '60', '1.1.02.03', '', 'S', '2026', '1.2.3', '16'),
                ('16', '104', '4', 'C', '40', '1.1.02.04', '', 'S', '2026', '9.9.9', '21'),
                ('16', '102', '4', 'C', '100', '1.1.02.03', '', 'S', '2025', '1.2.3', '16'),
                ('19', '105', '4', 'C', '100', '', '', 'S', '2026', '', '')",
            "INSERT INTO cuentasingresosccpetseleccionadas (codigo, nombre, tipo, nivel, user) VALUES ('1.1.02.01', 'A', 'C', 5, ''), ('1.1.02.02', 'B', 'C', 5, ''), ('1.1.02.03', 'C', 'C', 5, ''), ('1.1.02.04', 'D', 'C', 5, '')",
            "INSERT INTO tesoingresos_fuentes (codigo, fuente, estado) VALUES ('13', '1.2.3', 'S'), ('14', '1.2.3', 'S')",
            "INSERT INTO conceptoscontables_det (codigo, tipo, tipocuenta, cuenta, cc, debito, credito, estado, modulo, fechainicial, asociado_a, destino_compra) VALUES
                ('102', 'C', 'N', '1305', '02', 'S', 'N', 'S', '4', '2020-01-01', '', ''), ('102', 'C', 'N', '1306', '02', 'S', 'N', 'S', '4', '2025-01-01', '', ''),
                ('102', 'C', 'N', '4109', '02', 'N', 'S', 'S', '4', '2020-01-01', '', ''), ('102', 'C', 'N', '4110', '02', 'N', 'S', 'S', '4', '2025-01-01', '', ''),
                ('102', 'C', 'N', '1305', '01', 'S', 'N', 'S', '4', '2020-01-01', '', ''), ('102', 'C', 'N', '4110', '01', 'N', 'S', 'S', '4', '2020-01-01', '', ''),
                ('104', 'C', 'N', '1305', '01', 'S', 'N', 'S', '4', '2020-01-01', '', ''), ('104', 'C', 'N', '4111', '01', 'N', 'S', 'S', '4', '2020-01-01', '', ''),
                ('103', 'C', 'N', '1305', '01', 'S', 'N', 'S', '4', '2020-01-01', '', '')",
            "INSERT INTO cuentasnicsp VALUES ('1306', 'CUENTAS POR COBRAR'), ('4110', 'ARRENDAMIENTOS')",
            "INSERT INTO pptoseccion_presupuestal VALUES ('16', '01', 'ADMINISTRACION CENTRAL', 'S', '', 1, 2026), ('21', '01', 'FONDO LOCAL', 'S', '', 2, 2026)",
            "INSERT INTO ccpet_fuentes_cuipo (codigo_fuente, nombre, version, concuipocpc) VALUES ('1.2.3', 'RECURSOS PROPIOS', '1', '')",
            "INSERT INTO centrocostos_seccionpresupuestal (id_sp, id_cc) VALUES (16, '02')",
            "INSERT INTO tesosinrecaudos (id_recaudo, id_comp, fecha, vigencia, tercero, valortotal, concepto, estado, cc, tipo_mov, medio_pago) VALUES
                (10, 0, '2026-03-01', '2026', '892', 1000.5, 'ARRIENDO DE MARZO', 'S', '', '101', '1'),
                (11, 0, '2026-03-02', '2026', '1007', 500, 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - COPIAS', 'S', '', '101', '2'),
                (12, 0, '2026-03-03', '2026', '892', 100, 'YA PAGADA', 'P', '', '101', ''),
                (13, 0, '2026-03-04', '2026', '8925', 200, 'CON RECAUDO ACTIVO', 'S', '', '101', '1'),
                (14, 0, '2026-03-05', '2026', '892', 300, 'ANULADA', 'N', '', '101', '1'),
                (15, 0, '2026-03-06', '2026', '892', 400, 'REVERSADA', 'R', '', '101', '1'),
                (15, 0, '2026-03-20', '2026', '892', 400, 'REVERSION', 'R', '', '301', '1'),
                (16, 0, '2026-03-07', '2026', '892', 50, 'RECAUDO ANULADO', 'S', '', '101', '1')",
            "INSERT INTO tesosinrecaudos_det (id_recaudo, ingreso, valor, estado, cc, fuente, seccion, cuentapres, cuenta_clasificadora) VALUES
                (10, '13', 600.25, 'S', '16', '1.2.3', '', '', ''), (10, '14', 400.25, 'S', '21', '1.2.3', '', '', ''),
                (11, '13', 500, 'S', '16', '1.2.3', '', '', ''), (12, '13', 100, 'S', '16', '1.2.3', '', '', ''), (13, '13', 200, 'S', '16', '1.2.3', '', '', ''),
                (14, '13', 300, 'S', '16', '1.2.3', '', '', ''), (15, '13', 400, 'S', '16', '1.2.3', '', '', ''), (16, '13', 50, 'S', '16', '1.2.3', '', '', '')",
            "INSERT INTO tesosinreciboscaja (id_recibos, id_recaudo, estado, tipo_mov) VALUES (1, 12, 'S', '101'), (2, 13, 'S', '101'), (3, 16, 'N', '101')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    private function catalog(): LiquidacionTransferenciaCatalog
    {
        return new LiquidacionTransferenciaCatalog($this->throwawayConnection());
    }

    private function repository(): LiquidacionRepository
    {
        return new LiquidacionRepository($this->throwawayConnection());
    }

    private function recorder(mysqli $con): LiquidacionRecorder
    {
        return new LiquidacionRecorder($con, $this->catalog(), $this->repository());
    }

    /**
     * Lo que envía Crear, con lo que se cambie.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function posted(array $input = []): array
    {
        $input += [
            'fecha' => '2026-03-10', 'tercero' => '892', 'causacion' => '1', 'mediopago' => 'CSF', 'concepto' => 'Arriendo de abril',
            'lineas' => [
                ['ingreso' => '13', 'seccion' => '16', 'fuente' => '1.2.3', 'valor' => '600.25'],
                ['ingreso' => '14', 'seccion' => '21', 'fuente' => '1.2.3', 'valor' => '400.25'],
            ],
        ];
        $input['lineas'] = is_array($input['lineas']) ? json_encode($input['lineas']) : $input['lineas'];

        return $input;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function settlement(array $input = []): NuevaLiquidacion
    {
        return (new LiquidacionForm($this->catalog()))->settlement($this->posted($input));
    }

    private function guard(mysqli $con): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe');
    }

    private function audit(): AuditContext
    {
        return new AuditContext(4, 109, 3, '10.0.0.1', '2026-03-10 08:00:00');
    }

    /**
     * @return list<list<string>>
     */
    private function rows(mysqli $con, string $sql): array
    {
        return array_map(static fn (array $row): array => array_map(strval(...), array_values($row)), Query::select($con, $sql));
    }
}
