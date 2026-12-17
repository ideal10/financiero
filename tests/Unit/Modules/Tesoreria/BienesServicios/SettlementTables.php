<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * A throwaway database with the tables of the goods and services
 * settlements, with the columns of the production ones.
 */
trait SettlementTables
{
    use ThrowawayDatabase;

    private function settlementDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createConceptAccountsTable($con);
        $this->createVoucherTables($con);
        foreach ([
            "CREATE TABLE tesobienesservicios (id_recaudo FLOAT NOT NULL PRIMARY KEY, id_comp FLOAT NOT NULL UNIQUE, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, tercero VARCHAR(40) NOT NULL, valortotal DOUBLE NOT NULL, concepto VARCHAR(250) NOT NULL, estado VARCHAR(1) NOT NULL, cc VARCHAR(3) NOT NULL, tipo_causacion ENUM('1','2') NOT NULL)",
            'CREATE TABLE tesobienesservicios_det (id_det FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recaudo FLOAT NOT NULL, ingreso VARCHAR(5) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, cc VARCHAR(3) NOT NULL, fuente VARCHAR(30) NOT NULL, iva DOUBLE NOT NULL, cod_iva VARCHAR(5) NOT NULL)',
            'CREATE TABLE tesobienesservicios_retenciones (id_retencion VARCHAR(4) NOT NULL, id_orden INT NOT NULL, porcentaje DECIMAL(4,2) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, causacion VARCHAR(20) NOT NULL, pasa_ppto VARCHAR(5) NOT NULL, PRIMARY KEY (id_retencion, id_orden))',
            "CREATE TABLE teso_ingreso_bienes_servicios (id_recibos FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recaudo DOUBLE NOT NULL, estado ENUM('S','N','R') NOT NULL)",
            'CREATE TABLE tesoingresos_ventas (codigo VARCHAR(4) NOT NULL PRIMARY KEY, nombre VARCHAR(200) NOT NULL, tipo VARCHAR(2) NOT NULL, estado VARCHAR(1) NOT NULL, terceros VARCHAR(20) NOT NULL, tipoIngreso VARCHAR(30) NOT NULL, gravado VARCHAR(1) NOT NULL, concepto_iva VARCHAR(2) NOT NULL)',
            'CREATE TABLE tesoingresos_ventas_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(4) NOT NULL, concepto VARCHAR(4) NOT NULL, cuentapres VARCHAR(40) NOT NULL, vigencia VARCHAR(4) NOT NULL)',
            'CREATE TABLE tesoingresos_ventas_fuentes (codigo VARCHAR(4) NOT NULL, fuente VARCHAR(30) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE ccpet_fuentes_cuipo (codigo_fuente VARCHAR(30) NOT NULL, nombre VARCHAR(200) NOT NULL)',
            'CREATE TABLE conceptoscontables (codigo VARCHAR(2) NOT NULL, nombre VARCHAR(200) NOT NULL, modulo VARCHAR(2) NOT NULL, tipo VARCHAR(2) NOT NULL, porcentaje VARCHAR(5) NOT NULL)',
            'CREATE TABLE tesoretenciones (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(4) NOT NULL, nombre VARCHAR(200) NOT NULL, estado VARCHAR(1) NOT NULL, retencion VARCHAR(10) NOT NULL)',
            'CREATE TABLE tesoretenciones_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(4) NOT NULL, conceptoingreso VARCHAR(4) NOT NULL, tipoconce VARCHAR(10) NOT NULL)',
            'CREATE TABLE ccpetdc_retenciones (iddestino VARCHAR(5) NOT NULL, idretencion VARCHAR(4) NOT NULL, porcentaje VARCHAR(10) NOT NULL)',
            'CREATE TABLE centrocosto (id_cc VARCHAR(2) NOT NULL, nombre VARCHAR(100) NOT NULL, estado VARCHAR(1) NOT NULL)',
            "CREATE TABLE terceros (cedulanit VARCHAR(20), nombre1 VARCHAR(50) DEFAULT '', nombre2 VARCHAR(50) DEFAULT '', apellido1 VARCHAR(50) DEFAULT '', apellido2 VARCHAR(50) DEFAULT '', razonsocial VARCHAR(200) DEFAULT '')",
            'CREATE TABLE dominios (nombre_dominio VARCHAR(50), valor_inicial VARCHAR(50), valor_final VARCHAR(50), tipo VARCHAR(10))',
            "CREATE TABLE auditoria (id BIGINT AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL, accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar'), ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300), fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    /**
     * One account of a concept (module 4) for cost center 01.
     */
    private function conceptAccount(mysqli $con, string $type, string $concept, string $account, bool $isDebit, string $startsOn = '2022-01-01', string $costCenter = '01'): void
    {
        $debit = $isDebit ? 'S' : 'N';
        $credit = $isDebit ? 'N' : 'S';
        $stmt = $con->prepare(
            "INSERT INTO conceptoscontables_det (codigo, tipo, tipocuenta, cuenta, cc, debito, credito, estado, modulo, fechainicial, asociado_a, destino_compra)
             VALUES (?, ?, 'N', ?, ?, ?, ?, 'S', '4', ?, '', '')"
        );
        $stmt->bind_param('sssssss', $concept, $type, $account, $costCenter, $debit, $credit, $startsOn);
        $stmt->execute();
    }
}
