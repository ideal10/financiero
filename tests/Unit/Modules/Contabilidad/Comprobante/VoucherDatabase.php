<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Comprobante;

use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * A throwaway database with the tables the voucher screen reads and writes,
 * and the production trigger that fills `comprobante_det.tipo_comp` and
 * `numerotipo` from `id_comp`.
 */
trait VoucherDatabase
{
    use ThrowawayDatabase;

    private function voucherDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $con->query("CREATE TRIGGER TRG_COMPROBANTE_DET_BI BEFORE INSERT ON comprobante_det FOR EACH ROW BEGIN
            SET NEW.tipo_comp = substr(NEW.id_comp, 1, instr(NEW.id_comp, ' '));
            SET NEW.numerotipo = substr(NEW.id_comp, instr(NEW.id_comp, ' ') + 1, length(NEW.id_comp) - instr(NEW.id_comp, ' '));
        END");
        $con->query('CREATE TABLE tipo_comprobante (id_tipo INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(300) NOT NULL, estado VARCHAR(1) NOT NULL, codigo VARCHAR(4) NOT NULL, fijo VARCHAR(1) NOT NULL, id_cat VARCHAR(5) NOT NULL, tipo_movimiento INT NOT NULL)');
        $con->query('CREATE TABLE categoria_compro (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(400) NOT NULL, estado VARCHAR(10) NOT NULL)');
        $con->query('CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, nombre VARCHAR(400) NOT NULL, naturaleza VARCHAR(10) NOT NULL, centrocosto VARCHAR(1) NOT NULL, tercero VARCHAR(1) NOT NULL, tipo VARCHAR(10) NOT NULL, estado VARCHAR(1) NOT NULL)');
        $con->query('CREATE TABLE terceros (id_tercero INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre1 VARCHAR(50) NOT NULL, nombre2 VARCHAR(50) NOT NULL, apellido1 VARCHAR(50) NOT NULL, apellido2 VARCHAR(50) NOT NULL, razonsocial VARCHAR(200) NOT NULL, cedulanit VARCHAR(50) NOT NULL UNIQUE, persona INT NOT NULL DEFAULT 2)');
        $con->query('CREATE TABLE centrocosto (id_cc VARCHAR(2) NOT NULL PRIMARY KEY, nombre VARCHAR(100) NOT NULL, estado VARCHAR(1) NOT NULL)');

        return $con;
    }

    private function seedVoucher(mysqli $con, int $type, int $number, string $date = '2024-03-10', string $concept = 'PAGO', string $status = '1'): void
    {
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES ({$number}, {$type}, '{$date}', '{$concept}', 0, 0, 0, 0, '{$status}')");
    }

    private function seedLine(mysqli $con, int $type, int $number, string $account, string $thirdParty, string $costCenter, string $debit, string $credit, string $detail = 'DETALLE'): void
    {
        $con->query("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, numacti, cantarticulo, cedula_catastral)
            VALUES ('{$type} {$number}', '{$account}', '{$thirdParty}', '{$costCenter}', '{$detail}', '', {$debit}, {$credit}, '1', '2024', 0, 0, '')");
    }
}
