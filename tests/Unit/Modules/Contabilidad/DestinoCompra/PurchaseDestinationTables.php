<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\DestinoCompra;

use mysqli;
use Tests\Unit\Modules\Tesoreria\RetencionPago\WithholdingDefinitionTables;
use Tests\Unit\ThrowawayDatabase;

/**
 * The tables Radicar destino de compra reads and writes, on a throwaway
 * database: the written ones with the columns of production, the lookups
 * with the columns the screens read. seed() fills them with two RPs of 2026:
 * RP 15 (two budget lines, a contract and a CDP purpose) can be filed; RP 16
 * belongs to payroll.
 */
trait PurchaseDestinationTables
{
    use ThrowawayDatabase;
    use WithholdingDefinitionTables;

    private function purchaseDestinationTables(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createWithholdingDefinitionTables($con);
        foreach ([
            'CREATE TABLE ccpetdc (id INT(5) NOT NULL, vigencia VARCHAR(4) NOT NULL, consvigencia SMALLINT(6) NOT NULL, estado VARCHAR(1) NOT NULL, fecha DATE NOT NULL, tercero VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, saldo DOUBLE NOT NULL, contrato VARCHAR(10) NOT NULL, idcdp VARCHAR(4) NOT NULL, tipo_mov VARCHAR(3) NOT NULL, detalle VARCHAR(400) NOT NULL, editable INT(1) NOT NULL, PRIMARY KEY (id, tipo_mov, consvigencia))',
            "CREATE TABLE ccpetdc_detalle (id INT NOT NULL PRIMARY KEY, vigencia VARCHAR(4) NOT NULL, consvigencia SMALLINT(6) NOT NULL, cuenta VARCHAR(30) NOT NULL, productoservicio VARCHAR(50) NOT NULL, fuente VARCHAR(30) NOT NULL, tipo_mov VARCHAR(3) NOT NULL, estado VARCHAR(1) NOT NULL, indicador_producto VARCHAR(30) NOT NULL, cod_politicap VARCHAR(50) NOT NULL, cod_vigenciag VARCHAR(50) NOT NULL, valor DOUBLE NOT NULL, saldo DOUBLE NOT NULL, saldo_liberado DOUBLE NOT NULL, medio_pago ENUM('CSF','SSF') NOT NULL, idrp INT NOT NULL, destino_compra VARCHAR(3) NOT NULL, sector VARCHAR(2) NOT NULL, cuenta_debito VARCHAR(10) NOT NULL, cuenta_credito VARCHAR(10) DEFAULT NULL, contabiliza ENUM('S','N') NOT NULL, seccion_presupuestal VARCHAR(3) NOT NULL, bpim VARCHAR(20) NOT NULL, area VARCHAR(10) DEFAULT NULL, detalle_sectorial VARCHAR(30) NOT NULL DEFAULT '')",
            "CREATE TABLE ccpetdc_cuentasadd (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_detalle INT NOT NULL, consvigencia SMALLINT(6) NOT NULL, vigencia VARCHAR(4) NOT NULL, cuenta_debito VARCHAR(10) NOT NULL, cuenta_credito VARCHAR(10) NOT NULL, estado ENUM('S','N') NOT NULL)",
            "CREATE TABLE ccpetdc_retenciones (id DOUBLE NOT NULL PRIMARY KEY, iddestino DOUBLE NOT NULL, idretencion DOUBLE NOT NULL, porcentaje DOUBLE NOT NULL, valor DOUBLE NOT NULL, estado ENUM('S','N') NOT NULL)",
            'CREATE TABLE almdestinocompra (codigo VARCHAR(5) NOT NULL, nombre VARCHAR(200) NOT NULL, estado VARCHAR(1) NOT NULL, PRIMARY KEY (codigo, estado))',
            'CREATE TABLE ccpetrp (vigencia VARCHAR(4) NOT NULL, consvigencia SMALLINT(6) NOT NULL, idcdp SMALLINT(6) NOT NULL, estado VARCHAR(1) NOT NULL, fecha DATE NOT NULL, tercero VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, saldo DOUBLE NOT NULL, contrato VARCHAR(10) NOT NULL, vigenciacdp VARCHAR(4) NOT NULL, tipo_mov VARCHAR(3) NOT NULL, detalle VARCHAR(400) NOT NULL, PRIMARY KEY (vigencia, consvigencia, tipo_mov))',
            'CREATE TABLE ccpetrp_detalle (id_cdpdetalle INT NOT NULL AUTO_INCREMENT PRIMARY KEY, vigencia VARCHAR(4) NOT NULL, consvigencia SMALLINT(6) NOT NULL, cuenta VARCHAR(30) NOT NULL, productoservicio VARCHAR(50) NOT NULL, fuente VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL, indicador_producto VARCHAR(30) NOT NULL, medio_pago VARCHAR(3) NOT NULL, codigo_vigenciag VARCHAR(50) NOT NULL, codigo_politicap VARCHAR(50) NOT NULL, bpim VARCHAR(50) NOT NULL, seccion_presupuestal VARCHAR(3) NOT NULL)',
            'CREATE TABLE ccpetcdp (vigencia SMALLINT NOT NULL, consvigencia SMALLINT NOT NULL, objeto VARCHAR(800) NOT NULL, tipo_mov VARCHAR(3) NOT NULL)',
            "CREATE TABLE ccp_registro_contrato (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, vigencia VARCHAR(5) NOT NULL, cdp SMALLINT NOT NULL, estado ENUM('S','N','A') NOT NULL, secop_url VARCHAR(255) DEFAULT NULL)",
            'CREATE TABLE hum_nom_cdp_rp (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, rp INT NOT NULL, vigencia INT NOT NULL)',
            'CREATE TABLE terceros (cedulanit VARCHAR(50) NOT NULL UNIQUE, nombre1 VARCHAR(50) NOT NULL, nombre2 VARCHAR(50) NOT NULL, apellido1 VARCHAR(50) NOT NULL, apellido2 VARCHAR(50) NOT NULL, razonsocial VARCHAR(200) NOT NULL, persona INT NOT NULL DEFAULT 2)',
            'CREATE TABLE tesoordenpago (id_orden INT NOT NULL AUTO_INCREMENT PRIMARY KEY, vigencia VARCHAR(4) NOT NULL, id_rp INT NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE cuentasccpet (codigo VARCHAR(100) NOT NULL, nombre VARCHAR(600) NOT NULL, version INT NOT NULL, codigo_auxiliar VARCHAR(100) DEFAULT NULL)',
            'CREATE TABLE ccpet_vigenciadelgasto (codigo VARCHAR(50) NOT NULL, nombre VARCHAR(300) NOT NULL)',
            'CREATE TABLE pptoseccion_presupuestal (id_seccion_presupuestal VARCHAR(2) NOT NULL, nombre VARCHAR(50) NOT NULL)',
            'CREATE TABLE ccpet_fuentes (id_fuente VARCHAR(11) NOT NULL, fuente_financiacion VARCHAR(140) NOT NULL)',
            'CREATE TABLE ccpet_fuentes_cuipo (codigo_fuente VARCHAR(50) NOT NULL, nombre VARCHAR(300) NOT NULL)',
            'CREATE TABLE ccpetproductos (codigo_indicador VARCHAR(11) NOT NULL, indicador_producto VARCHAR(200) NOT NULL)',
            'CREATE TABLE ccpetservicios (grupo VARCHAR(30) NOT NULL, titulo VARCHAR(200) NOT NULL)',
            'CREATE TABLE ccpetbienestransportables (grupo VARCHAR(30) NOT NULL, titulo VARCHAR(200) NOT NULL)',
            'CREATE TABLE ccpetsectores (codigo VARCHAR(3) NOT NULL, nombre VARCHAR(200) NOT NULL)',
            "CREATE TABLE ccpetcuentas_concepto_contable (cuenta_p VARCHAR(50) NOT NULL, concepto_cont VARCHAR(4) NOT NULL, tipo VARCHAR(3) NOT NULL, estado ENUM('S','N') NOT NULL)",
            'CREATE TABLE centrocostos_seccionpresupuestal (id_sp VARCHAR(11) NOT NULL, id_cc VARCHAR(3) NOT NULL)',
            'CREATE TABLE ccpet_cuentasectores (id_sector VARCHAR(3) NOT NULL, id_cuenta VARCHAR(20) NOT NULL)',
            'CREATE TABLE conceptoscontables_det (codigo VARCHAR(5) NOT NULL, tipo VARCHAR(2) NOT NULL, cuenta VARCHAR(10) NOT NULL, cc VARCHAR(2) NOT NULL, debito VARCHAR(1) NOT NULL, destino_compra VARCHAR(5) NOT NULL, asociado_a VARCHAR(10) NOT NULL, estado VARCHAR(1) NOT NULL DEFAULT \'S\', modulo VARCHAR(2) NOT NULL DEFAULT \'4\')',
            'CREATE TABLE cuentas (cuenta VARCHAR(20) NOT NULL, nombre VARCHAR(400) NOT NULL, tipo VARCHAR(10) NOT NULL)',
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL, nombre VARCHAR(400) NOT NULL, tipo VARCHAR(10) NOT NULL)',
            "CREATE TABLE auditoria (id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL, accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    private function seededPurchaseDestinations(): mysqli
    {
        $con = $this->purchaseDestinationTables();
        foreach ([
            "INSERT INTO terceros (cedulanit, nombre1, nombre2, apellido1, apellido2, razonsocial) VALUES ('900123', '', '', '', '', 'SUMINISTROS SAS'), ('52111', 'ANA', 'MARIA', 'PEREZ', '', '')",
            "INSERT INTO ccpetrp VALUES
                ('2026', 15, 7, 'S', '2026-03-02', '900123', 1000000, 1000000, ' CT-15 ', '2026', '201', 'COMPRA PAPELERÍA'),
                ('2026', 16, 8, 'S', '2026-03-03', '52111', 500000, 500000, '', '2026', '201', 'NÓMINA MARZO'),
                ('2026', 17, 9, 'S', '2026-03-04', '52111', 300000, 0, '', '2026', '201', 'SIN SALDO'),
                ('2026', 18, 10, 'N', '2026-03-05', '52111', 300000, 300000, '', '2026', '201', 'ANULADO')",
            "INSERT INTO ccpetcdp VALUES (2026, 7, 'Compra de papelería, tóner; y útiles', '201')",
            "INSERT INTO ccp_registro_contrato (vigencia, cdp, estado, secop_url) VALUES ('2026', 7, 'S', 'https://secop.test/15')",
            'INSERT INTO hum_nom_cdp_rp (rp, vigencia) VALUES (16, 2026)',
            "INSERT INTO ccpetrp_detalle (id_cdpdetalle, vigencia, consvigencia, cuenta, productoservicio, fuente, valor, estado, tipo_mov, indicador_producto, medio_pago, codigo_vigenciag, codigo_politicap, bpim, seccion_presupuestal) VALUES
                (101, '2026', 15, '2.1.2.02.01.003', '32', '1.2.1.0.00', 600000, 'S', '201', '', 'CSF', '1', '', '', '1'),
                (102, '2026', 15, '2.3.2.02.02.008', '84', '1.2.3.2.09', 400000, 'S', '201', '4502001', 'CSF', '1', '', '2026000001', '1'),
                (103, '2026', 15, '2.1.2.02.01.003', '32', '1.2.1.0.00', 0, 'S', '201', '', 'CSF', '1', '', '', '1'),
                (104, '2026', 16, '2.1.1.01.01.001', '', '1.2.1.0.00', 500000, 'S', '201', '', 'CSF', '1', '', '', '1')",
            "INSERT INTO cuentasccpet VALUES ('2.1.2.02.01.003', 'PRODUCTOS DE PAPEL', 4, ''), ('2.1.2.02.01.003', 'VERSIÓN VIEJA', 3, ''), ('2.3.2.02.02.008', 'SERVICIOS PRESTADOS', 4, NULL)",
            "INSERT INTO ccpet_vigenciadelgasto VALUES ('1', 'VIGENCIA ACTUAL')",
            "INSERT INTO pptoseccion_presupuestal VALUES ('01', 'ADMINISTRACIÓN')",
            "INSERT INTO ccpet_fuentes VALUES ('1.2.1.0.00', 'ICLD')",
            "INSERT INTO ccpet_fuentes_cuipo VALUES ('1.2.3.2.09', 'SGP CULTURA')",
            "INSERT INTO ccpetproductos VALUES ('4502001', 'Servicio de apoyo')",
            "INSERT INTO ccpetbienestransportables VALUES ('32', 'Pasta de papel')",
            "INSERT INTO ccpetservicios VALUES ('84', 'Servicios de telecomunicaciones')",
            "INSERT INTO ccpetsectores VALUES ('45', 'GOBIERNO TERRITORIAL')",
            "INSERT INTO almdestinocompra VALUES ('02', 'GASTOS DE VENTAS', 'S'), ('01', 'GASTOS DE ADMINISTRACIÓN', 'S'), ('03', 'INACTIVO', 'N')",
            "INSERT INTO tesoretenciones (id, codigo, nombre, tipo, estado, retencion, terceros, iva, destino, nomina, participacion) VALUES
                (2, '02', 'RETENCIÓN CULTURA', 'C', 'S', 2, '1', '0', 'M', '0', 'N'),
                (10, '10', 'RETEIVA', 'S', 'S', 15, '1', '1', 'N', '0', ''),
                (11, '11', 'INACTIVA', 'S', 'N', 1, '1', '0', 'N', '0', '')",
            "INSERT INTO tesoretenciones_det (codigo, conceptoingreso) VALUES ('02', '90'), ('10', '91'), ('11', '91')",
            "INSERT INTO conceptoscontables_det (codigo, tipo, cuenta, cc, debito, destino_compra, asociado_a) VALUES ('90', 'RI', '243690', '01', 'N', '', ''), ('91', 'RI', '243625', '01', 'N', '', '')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }
}
