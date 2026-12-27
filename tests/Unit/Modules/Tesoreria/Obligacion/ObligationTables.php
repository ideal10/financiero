<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Obligacion;

use App\Audit\AuditContext;
use App\Query;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\Obligacion\NuevaObligacion;
use Modules\Tesoreria\Obligacion\ObligacionRecorder;
use Modules\Tesoreria\Obligacion\ObligacionRepository;
use mysqli;
use Tests\Unit\Modules\Tesoreria\Egreso\PagoTables;
use Tests\Unit\Modules\Tesoreria\RetencionPago\WithholdingDefinitionTables;
use Tests\Unit\ThrowawayDatabase;

/**
 * Las tablas de una obligación, con las columnas de producción, y estos datos:
 * - el usuario jdoe, que puede cambiar documentos desde 2026-01-01;
 * - el RP 70 de 2026 (15 de febrero, para ANA PEREZ, 900), con las líneas 1
 *   (2.3.01, 1.000 menos 100 reversados, con detalle sectorial), 2 (2.1.01,
 *   dependencia 17, 500) y 3 (2.1.01 sin situación de fondos, 300);
 * - su destino de compra: la línea 1 tiene dos parejas de cuentas y le falta el
 *   detalle sectorial; las otras, una;
 * - la retención 5 (RETEFUENTE, 10 %, del destino de compra) y la 6
 *   (RETEIVA, 15 %, sobre el IVA), ambas a la cuenta 243601.
 */
trait ObligationTables
{
    use ThrowawayDatabase;
    use PagoTables;
    use WithholdingDefinitionTables;

    private function obligationDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createPagoTables($con);
        $con->query("SET SESSION sql_mode=''");
        $this->createVoucherTables($con);
        $this->createConceptAccountsTable($con);
        $this->createWithholdingDefinitionTables($con);
        $rubro = "fuente VARCHAR(100) NOT NULL, productoservicio VARCHAR(50) NOT NULL DEFAULT '', indicador_producto VARCHAR(50) NOT NULL DEFAULT '', bpim VARCHAR(50) NOT NULL DEFAULT '', seccion_presupuestal VARCHAR(3) NOT NULL, tipo_gasto VARCHAR(15) NOT NULL DEFAULT '', area VARCHAR(10) DEFAULT NULL, detalle_sectorial VARCHAR(30) NOT NULL DEFAULT ''";
        $more = "codigo_vigenciag VARCHAR(50) NOT NULL DEFAULT '1', codigo_politicap VARCHAR(50) NOT NULL DEFAULT '', divipola VARCHAR(30) NOT NULL DEFAULT '', chip VARCHAR(30) NOT NULL DEFAULT '', meta VARCHAR(200) NOT NULL DEFAULT ''";
        foreach ([
            "CREATE TABLE tesoordenpago (id_orden FLOAT NOT NULL, id_comp FLOAT NOT NULL DEFAULT 0, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, id_rp INT NOT NULL, cc VARCHAR(4) NOT NULL DEFAULT '', tercero VARCHAR(30) NOT NULL, conceptorden VARCHAR(300) NOT NULL, valorrp DOUBLE NOT NULL DEFAULT 0, saldo DOUBLE NOT NULL DEFAULT 0, valorpagar DOUBLE NOT NULL, cuentapagar VARCHAR(30) NOT NULL DEFAULT '', valorretenciones DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, base DOUBLE NOT NULL DEFAULT 0, iva DOUBLE NOT NULL DEFAULT 0, anticipo VARCHAR(1) NOT NULL DEFAULT '', tipo_mov VARCHAR(3) NOT NULL DEFAULT '', user VARCHAR(100) DEFAULT NULL, medio_pago INT DEFAULT NULL, PRIMARY KEY (id_orden, tipo_mov))",
            "CREATE TABLE tesoordenpago_det (id_det FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_orden FLOAT NOT NULL, cuentap VARCHAR(40) NOT NULL, cc VARCHAR(4) NOT NULL DEFAULT '', valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL, vigencia VARCHAR(4) NOT NULL, medio_pago ENUM('CSF','SSF') NOT NULL DEFAULT 'CSF', {$rubro}, {$more})",
            "CREATE TABLE tesoordenpago_cuenta (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_orden INT NOT NULL, cuenta_deb VARCHAR(20) NOT NULL, cuenta_cred VARCHAR(20) NOT NULL, rubro VARCHAR(50) NOT NULL, tipo_mov VARCHAR(3) NOT NULL, usuario VARCHAR(50) NOT NULL, estado ENUM('S','N') NOT NULL, codigo_vigenciag VARCHAR(15) NOT NULL DEFAULT '1', medio_pago VARCHAR(15) NOT NULL DEFAULT 'CSF', {$rubro})",
            "CREATE TABLE tesoordenpago_retenciones (id_retencion VARCHAR(4) NOT NULL, id_orden INT NOT NULL, porcentaje DECIMAL(4,2) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, causacion VARCHAR(20) NOT NULL, pasa_ppto VARCHAR(5) NOT NULL, base DOUBLE DEFAULT NULL, PRIMARY KEY (id_retencion, id_orden))",
            'CREATE TABLE tesoordenpago_retenciones_manual_automatico (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_orden INT NOT NULL, id_retencion VARCHAR(11) NOT NULL, automatico VARCHAR(1) NOT NULL)',
            'CREATE TABLE tesoordenpago_bases (id_orden FLOAT NOT NULL, id_ordenbase FLOAT NOT NULL, valor DOUBLE NOT NULL, vigencia VARCHAR(4) NOT NULL)',
            "CREATE TABLE tesoordenpago_comision (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, orden_id INT NOT NULL, comision VARCHAR(1) NOT NULL DEFAULT 'S')",
            'CREATE TABLE tesoordenpagoivadescontable (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_orden INT NOT NULL, valor DOUBLE NOT NULL)',
            "CREATE TABLE ccpetrp (vigencia VARCHAR(4) NOT NULL, consvigencia SMALLINT NOT NULL, idcdp SMALLINT NOT NULL, estado VARCHAR(1) NOT NULL, fecha DATE NOT NULL, tercero VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, saldo DOUBLE NOT NULL, contrato VARCHAR(10) NOT NULL, vigenciacdp VARCHAR(4) NOT NULL, tipo_mov VARCHAR(3) NOT NULL, detalle VARCHAR(400) NOT NULL)",
            "CREATE TABLE ccpetrp_detalle (id_cdpdetalle INT NOT NULL AUTO_INCREMENT PRIMARY KEY, vigencia VARCHAR(4) NOT NULL, consvigencia SMALLINT NOT NULL, cuenta VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL DEFAULT 'S', saldo DOUBLE NOT NULL DEFAULT 0, saldo_liberado DOUBLE NOT NULL DEFAULT 0, tipo_mov VARCHAR(3) NOT NULL, medio_pago ENUM('CSF','SSF') NOT NULL DEFAULT 'CSF', proyecto VARCHAR(30) DEFAULT NULL, {$rubro}, {$more})",
            'CREATE TABLE ccpetdc (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, vigencia VARCHAR(4) NOT NULL, consvigencia INT NOT NULL, estado VARCHAR(1) NOT NULL)',
            "CREATE TABLE ccpetdc_detalle (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, consvigencia INT NOT NULL, cuenta VARCHAR(50) NOT NULL, cod_vigenciag VARCHAR(5) NOT NULL DEFAULT '1', medio_pago VARCHAR(5) NOT NULL DEFAULT 'CSF', cuenta_debito VARCHAR(10) NOT NULL, cuenta_credito VARCHAR(10) DEFAULT NULL, contabiliza ENUM('S','N') NOT NULL DEFAULT 'S', {$rubro})",
            'CREATE TABLE ccpetdc_cuentasadd (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_detalle INT NOT NULL, cuenta_debito VARCHAR(10) NOT NULL, cuenta_credito VARCHAR(10) NOT NULL, estado VARCHAR(1) DEFAULT NULL)',
            'CREATE TABLE ccpetdc_retenciones (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, iddestino DOUBLE NOT NULL, idretencion DOUBLE NOT NULL, porcentaje DOUBLE NOT NULL, valor DOUBLE NOT NULL DEFAULT 0, estado VARCHAR(1) DEFAULT NULL)',
            'CREATE TABLE cuentapagar (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(20) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE teso_notificacion_embargo (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cedula VARCHAR(20) NOT NULL, concepto TEXT NOT NULL, estado VARCHAR(1) NOT NULL)',
            "CREATE TABLE ccp_registro_contrato (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, contrato VARCHAR(20) NOT NULL, vigencia VARCHAR(4) NOT NULL, cdp INT NOT NULL, estado VARCHAR(1) NOT NULL DEFAULT 'S', cesion_contrato VARCHAR(50) NOT NULL DEFAULT '')",
            'CREATE TABLE hum_nom_cdp_rp (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, rp INT NOT NULL, vigencia VARCHAR(4) NOT NULL, estado VARCHAR(1) NOT NULL)',
            "CREATE TABLE tesoegresos (id_egreso DOUBLE NOT NULL, id_orden DOUBLE NOT NULL, fecha DATE NOT NULL, estado VARCHAR(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL DEFAULT '201', valortotal DOUBLE NOT NULL DEFAULT 0, valorpago DOUBLE NOT NULL DEFAULT 0)",
            'CREATE TABLE teso_legalizacion (consecutivo INT NOT NULL, cod_obligacion INT NOT NULL, fecha DATE NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE teso_devolucion_comision (id INT NOT NULL, cod_obligacion INT NOT NULL, fecha DATE NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE tesopagoterceros_det (id_pago INT NOT NULL, consecutivo INT NOT NULL, origen VARCHAR(20) NOT NULL, estado VARCHAR(1) NOT NULL)',
            "CREATE TABLE cuentasccpet (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(100) NOT NULL, codigo_auxiliar VARCHAR(10) NOT NULL DEFAULT '', nombre VARCHAR(600) NOT NULL, version INT NOT NULL)",
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, nombre VARCHAR(400) NOT NULL, tipo VARCHAR(10) NOT NULL)',
            "CREATE TABLE terceros (cedulanit VARCHAR(20) NOT NULL, nombre1 VARCHAR(50) NOT NULL DEFAULT '', nombre2 VARCHAR(50) NOT NULL DEFAULT '', apellido1 VARCHAR(50) NOT NULL DEFAULT '', apellido2 VARCHAR(50) NOT NULL DEFAULT '', razonsocial VARCHAR(200) NOT NULL DEFAULT '', estado VARCHAR(1) NOT NULL DEFAULT 'S', persona INT NOT NULL DEFAULT 2)",
            'CREATE TABLE usuarios (usu_usu VARCHAR(50) NOT NULL, nom_usu VARCHAR(100) NOT NULL)',
            'CREATE TABLE configbasica (redondeo_miles VARCHAR(1) NOT NULL, restriccion_fechas VARCHAR(1) NOT NULL)',
            'CREATE TABLE tesoparametros (conta_pago VARCHAR(10) NOT NULL)',
            'CREATE TABLE centrocostos_seccionpresupuestal (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_sp INT NOT NULL, id_cc VARCHAR(3) NOT NULL)',
            'CREATE TABLE dominios (valor_inicial VARCHAR(20) DEFAULT NULL, valor_final VARCHAR(20) DEFAULT NULL, descripcion_valor VARCHAR(100) DEFAULT NULL, nombre_dominio VARCHAR(100) NOT NULL, tipo VARCHAR(10) DEFAULT NULL)',
            "CREATE TABLE auditoria (id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL, accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",

            "INSERT INTO dominios (nombre_dominio, valor_inicial, valor_final) VALUES ('PERMISO_MODIFICA_DOC', 'jdoe', '2026-01-01')",
            "INSERT INTO usuarios VALUES ('jdoe', 'Jane Doe')",
            "INSERT INTO configbasica VALUES ('N', 'N')",
            "INSERT INTO tesoparametros VALUES ('1')",
            "INSERT INTO cuentapagar (cuenta, estado) VALUES ('240101', 'S')",
            "INSERT INTO centrocostos_seccionpresupuestal (id_sp, id_cc) VALUES (16, '02'), (17, '03')",
            "INSERT INTO terceros (cedulanit, nombre1, apellido1, razonsocial, estado) VALUES ('900', 'ANA', 'PEREZ', '', 'S'), ('901', '', '', 'CESIONARIO SAS', 'S'), ('902', '', '', 'INACTIVO SAS', 'N')",
            "INSERT INTO cuentasccpet (codigo, nombre, version) VALUES ('2.3.01', 'VIEJO', 1), ('2.3.01', 'INVERSION', 2), ('2.1.01', 'HONORARIOS', 2)",
            "INSERT INTO cuentasnicsp VALUES ('5101', 'GASTO', 'Auxiliar'), ('244502', 'IVA DESCONTABLE', 'Auxiliar'), ('2445', 'IVA', 'Mayor'), ('243601', 'RETENCIONES', 'Auxiliar')",
            "INSERT INTO ccpetrp VALUES ('2026', 70, 40, 'S', '2026-02-15', '900', 1800, -5, 'C-1', '2026', '201', 'OBJETO DEL RP'), ('2025', 70, 9, 'S', '2025-02-15', '900', 50, 50, '', '2025', '201', 'OTRA VIGENCIA')",
            "INSERT INTO ccpetrp_detalle (vigencia, consvigencia, cuenta, valor, tipo_mov, medio_pago, fuente, productoservicio, bpim, seccion_presupuestal, tipo_gasto, detalle_sectorial, divipola, chip, area) VALUES
                ('2026', 70, '2.3.01', 1000, '201', 'CSF', '1.2.1', '83112', '2024001', '16', '3', '19.02.84', '50001', '9', '7'),
                ('2026', 70, '2.1.01', 500, '201', 'CSF', '1.2.1', '', '', '17', '1', '', '', '', ''),
                ('2026', 70, '2.1.01', 300, '201', 'SSF', '1.2.1', '', '', '16', '1', '', '', '', ''),
                ('2026', 70, '2.3.01', 100, '401', 'CSF', '1.2.1', '83112', '2024001', '16', '3', '19.02.84', '', '', '')",
            "INSERT INTO ccpetdc (id, vigencia, consvigencia, estado) VALUES (8, '2026', 70, 'N'), (9, '2026', 70, 'S')",
            "INSERT INTO ccpetdc_detalle (id, consvigencia, cuenta, medio_pago, cuenta_debito, cuenta_credito, fuente, productoservicio, bpim, seccion_presupuestal) VALUES
                (1, 9, '2.3.01', 'CSF', '5101', '2401', '1.2.1', '83112', '2024001', '16'),
                (2, 9, '2.1.01', 'CSF', '5103', '2403', '1.2.1', '', '', '17'),
                (3, 9, '2.1.01', 'SSF', '5104', '2404', '1.2.1', '', '', '16')",
            "INSERT INTO ccpetdc_cuentasadd (id_detalle, cuenta_debito, cuenta_credito, estado) VALUES (1, '5102', '2402', 'S'), (1, '5199', '2499', 'N')",
            "INSERT INTO ccpetdc_retenciones (iddestino, idretencion, porcentaje, estado) VALUES (9, 5, 10, 'S'), (9, 6, 15, 'N')",
        ] as $sql) {
            $con->query($sql);
        }
        $this->defineWithholding($con, 5, '05', 'RETEFUENTE', [['income' => '10']]);
        $this->defineWithholding($con, 6, '06', 'RETEIVA', [['income' => '10']]);
        $con->query('UPDATE tesoretenciones SET retencion = 10 WHERE id = 5');
        $con->query("UPDATE tesoretenciones SET retencion = 15, iva = '1' WHERE id = 6");
        foreach (['02', '03'] as $costCenter) {
            $this->withholdingAccount($con, 'RI', '10', '243601', false, costCenter: $costCenter);
        }

        return $con;
    }

    /**
     * 400 de la línea 1 y 200 de la 2, con 60 de IVA y la RETEFUENTE calculada.
     *
     * @param  array<string, string>  $changes
     * @return array<string, string>
     */
    private function input(array $changes = []): array
    {
        return $changes + [
            'fecha' => '2026-03-10',
            'rp' => '70',
            'tercero' => '900',
            'concepto' => 'PRIMER PAGO',
            'iva' => '60',
            'cuenta_iva' => '',
            'pago_anterior' => '0',
            'anticipo' => '',
            'comision' => '',
            'rubros' => '[{"linea":1,"valor":400,"debito":"5101","credito":"2401"},{"linea":2,"valor":200,"debito":"","credito":""}]',
            'retenciones' => '[{"id":"5","base":"","valor":""}]',
            'pagos' => '[]',
        ];
    }

    /**
     * @param  array<string, string>  $changes
     */
    private function create(mysqli $con, array $changes = []): int
    {
        return $this->recorder($con)->create(NuevaObligacion::fromInput($this->input($changes)), $this->guard($con), $this->audit(), 'jdoe');
    }

    /**
     * @param  array<string, string>  $changes
     */
    private function update(mysqli $con, int $number, array $changes = []): void
    {
        $this->recorder($con)->update($number, NuevaObligacion::fromInput($this->input($changes)), $this->guard($con), $this->audit(), 'otro');
    }

    private function recorder(mysqli $con): ObligacionRecorder
    {
        return new ObligacionRecorder($con);
    }

    private function repository(mysqli $con): ObligacionRepository
    {
        return new ObligacionRepository($this->throwawayConnection(), new LegacyNames($con));
    }

    private function guard(mysqli $con): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe');
    }

    private function audit(): AuditContext
    {
        return new AuditContext(4, 77, 3, '10.0.0.1', '2026-03-10 08:00:00');
    }

    /**
     * @return list<list<string>>
     */
    private function rows(mysqli $con, string $sql): array
    {
        return array_map(static fn (array $row): array => array_map('strval', array_values($row)), Query::select($con, $sql));
    }
}
