<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\PagoElectronico;

use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * The tables an electronic payment is booked in, with the minimum chart for a
 * property tax payment of the current year (income 01, concept 21) and for the
 * industry and commerce liquidation 50: 900 in three installments of 300. The user 1010 has every period open.
 */
trait ElectronicPaymentTables
{
    use ThrowawayDatabase;

    private function electronicPaymentDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createConceptAccountsTable($con);
        $this->createVoucherTables($con);

        foreach ([
            'CREATE TABLE tesoreciboscaja (id_recibos FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_comp FLOAT NOT NULL, fecha DATE NOT NULL, vigencia INT NOT NULL, id_recaudo DOUBLE NOT NULL, recaudado VARCHAR(8) NOT NULL, cuentacaja VARCHAR(30) NOT NULL, cuentabanco VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo VARCHAR(10) NOT NULL, descripcion VARCHAR(100) NOT NULL, usuario VARCHAR(20) NOT NULL, tipo_mov VARCHAR(3) NOT NULL)',
            'CREATE TABLE tesoreciboscaja_det (id_det FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recibos FLOAT NOT NULL, ingreso VARCHAR(5) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL)',
            "CREATE TABLE pptorecibocajappto (id FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(40) NOT NULL, idrecibo DOUBLE NOT NULL, valor DOUBLE NOT NULL, vigencia VARCHAR(4) NOT NULL, tipo VARCHAR(10) NOT NULL, ingreso VARCHAR(20) NOT NULL, fuente VARCHAR(30) NOT NULL, productoservicio VARCHAR(30) NOT NULL DEFAULT '', seccion_presupuestal VARCHAR(2) NOT NULL, medio_pago VARCHAR(3) NOT NULL, vigencia_gasto VARCHAR(30) NOT NULL)",
            'CREATE TABLE tesoabono (id_abono INT NOT NULL, tipomovimiento VARCHAR(3) NOT NULL, recibo INT NOT NULL DEFAULT 0)',
            'CREATE TABLE dominios (nombre_dominio VARCHAR(50) NOT NULL, valor_inicial VARCHAR(50) NOT NULL, valor_final VARCHAR(50) NOT NULL)',
            'CREATE TABLE usuarios (cc_usu VARCHAR(20) NOT NULL, est_usu VARCHAR(1) NOT NULL)',
            "INSERT INTO usuarios VALUES ('1010', '1')",
            "INSERT INTO dominios VALUES ('PERMISO_MODIFICA_DOC', '1010', '2000-01-01')",

            'CREATE TABLE tesoingresos_predial (codigo VARCHAR(4) NOT NULL PRIMARY KEY, nombre VARCHAR(200) NOT NULL)',
            'CREATE TABLE tesoingresos_predial_det (codigo VARCHAR(4) NOT NULL, concepto VARCHAR(4) NOT NULL, cuentapres VARCHAR(40) NOT NULL, vigencia VARCHAR(4) NOT NULL, fuente VARCHAR(30) NOT NULL)',
            "INSERT INTO tesoingresos_predial VALUES ('01', 'IMPUESTO PREDIAL URBANO VIGENCIA ACTUAL')",
            "INSERT INTO tesoingresos_predial_det VALUES ('01', '21', '1.1.01.01.200.01', '2022', '1.2.1.0.00')",

            'CREATE TABLE tesoindustria (id_industria INT NOT NULL, ageliquidado VARCHAR(4) NOT NULL, tercero VARCHAR(20) NOT NULL, valortotal DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, ncuotas INT NOT NULL, pagos INT NOT NULL, tipo_mov VARCHAR(3) NOT NULL, tipoingreso VARCHAR(4) NOT NULL)',
            'CREATE TABLE tesoindustria_det (id_industria INT NOT NULL, industria DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE tesoingresos_ica_det (codigo VARCHAR(4) NOT NULL, concepto VARCHAR(4) NOT NULL, cuentapres VARCHAR(40) NOT NULL, fuente VARCHAR(30) NOT NULL, vigencia VARCHAR(4) NOT NULL)',
            'CREATE TABLE tesoingresos_ica_presupuesto (codigo VARCHAR(4) NOT NULL, concepto VARCHAR(4) NOT NULL, porcentaje DOUBLE NOT NULL, cuentapres VARCHAR(40) NOT NULL, fuente VARCHAR(30) NOT NULL, seccion_presupuestal VARCHAR(2) NOT NULL, vigencia VARCHAR(4) NOT NULL)',
            'CREATE TABLE tesoparametros (desindustria VARCHAR(1) NOT NULL, desavisos VARCHAR(1) NOT NULL, desbomberil VARCHAR(1) NOT NULL)',
            "INSERT INTO tesoindustria VALUES (50, '2025', '900', 900, 'S', 3, 0, '201', '04')",
            "INSERT INTO tesoindustria_det VALUES (50, 900, 'S')",
            "INSERT INTO tesoingresos_ica_det VALUES ('04', '04', '1.1.01.02.200', '1.2.1.0.00', '2022')",
        ] as $sql) {
            $con->query($sql);
        }
        $this->seedConceptAccount($con, '21', '130507009', true);
        $this->seedConceptAccount($con, '04', '130508001', true);
        $con->query("UPDATE conceptoscontables_det SET tipo = 'C' WHERE codigo = '04'");

        return $con;
    }

    /**
     * The registries as they were created before booking cycles existed.
     */
    private function createRegistriesWithoutCycles(mysqli $con): void
    {
        $con->query('CREATE TABLE ams_electronic_payment_vouchers (electronic_payment_id VARCHAR(26) NOT NULL PRIMARY KEY, id_recibos INT NOT NULL, created_at DATETIME NOT NULL)');
        $con->query('CREATE TABLE ams_ica_payment_vouchers (electronic_payment_id VARCHAR(26) NOT NULL, id_industria INT NOT NULL, installment INT NOT NULL, id_recibos INT NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY (electronic_payment_id, id_industria, installment))');
    }

    /**
     * @return list<list<string|null>>
     */
    private function rows(mysqli $con, string $sql): array
    {
        return $con->query($sql)->fetch_all(MYSQLI_NUM);
    }
}
