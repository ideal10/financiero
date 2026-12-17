<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use App\Query;
use mysqli;

/**
 * A throwaway database with the tables of the goods and services settlements
 * and of the receipts that collect them, with the columns of the production
 * ones.
 */
trait ReceiptTables
{
    use SettlementTables;

    private function receiptDatabase(): mysqli
    {
        $con = $this->settlementDatabase();
        foreach ([
            'DROP TABLE teso_ingreso_bienes_servicios',
            "CREATE TABLE teso_ingreso_bienes_servicios (id_recibos FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, fecha DATE NOT NULL, vigencia INT NOT NULL, id_recaudo DOUBLE NOT NULL, cuentacaja VARCHAR(30) NOT NULL, cuentabanco VARCHAR(30) NOT NULL, concepto VARCHAR(300) NOT NULL, tercero VARCHAR(50) NOT NULL, valor DOUBLE NOT NULL, retencion DOUBLE NOT NULL, iva DOUBLE NOT NULL, neto_pagar DOUBLE NOT NULL, estado ENUM('S','N','R') NOT NULL, tipo_mov ENUM('201','401') NOT NULL)",
            "CREATE TABLE teso_ingreso_bienes_servicios_det (id_det FLOAT NOT NULL PRIMARY KEY, id_recibos FLOAT NOT NULL, codigo VARCHAR(2) NOT NULL, nombre VARCHAR(100) NOT NULL, tipo ENUM('D','RL','RN','I') NOT NULL, porcentaje VARCHAR(10) NOT NULL, valor DOUBLE NOT NULL, cc VARCHAR(3) NOT NULL, fuente VARCHAR(30) NOT NULL, estado ENUM('S','N','R') NOT NULL)",
            "ALTER TABLE tesoretenciones ADD COLUMN iva VARCHAR(1) NOT NULL DEFAULT ''",
            'CREATE TABLE tesoparametros (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuentacaja VARCHAR(30) NOT NULL)',
            'CREATE TABLE tesobancosctas (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, tercero VARCHAR(30) NOT NULL, ncuentaban VARCHAR(50) NOT NULL, tipo VARCHAR(15) NOT NULL, estado VARCHAR(1) NOT NULL, cuentant VARCHAR(20) NOT NULL)',
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, nombre VARCHAR(400) NOT NULL, tipo VARCHAR(10) NOT NULL)',
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    /**
     * @return list<list<string>>
     */
    private function rows(mysqli $con, string $sql): array
    {
        return array_map(fn (array $row): array => array_map('strval', array_values($row)), Query::select($con, $sql));
    }
}
