<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\IngresosInternos;

use Modules\Tesoreria\IngresosInternos\CuentaRecaudoCatalog;
use Modules\Tesoreria\IngresosInternos\NuevoRecaudo;
use Modules\Tesoreria\IngresosInternos\RecaudoRecorder;
use Modules\Tesoreria\IngresosInternos\RecaudoRepository;
use mysqli;

/**
 * Las tablas de LiquidacionTables y las de su recaudo, con las columnas de
 * producción:
 * - la cuenta bancaria 111005 (45050, BANCO AGRARIO) y la 111007, inactiva; el
 *   medio de pago 1 (SSF FONPET, 190404001) y el 2, inactivo; sin caja;
 * - los recaudos 1 (activo, de la liquidación 12, con su ingreso, su fila del
 *   presupuesto y su comprobante), 2 (activo, de la 13), 3 (anulado, de la
 *   16) y 4 (reversado, de la 15, con su fila 301).
 */
trait RecaudoTables
{
    use LiquidacionTables;

    private function collectionDatabase(): mysqli
    {
        $con = $this->settlementDatabase();
        foreach ([
            'DROP TABLE tesosinreciboscaja',
            "CREATE TABLE tesosinreciboscaja (id_recibos FLOAT NOT NULL AUTO_INCREMENT, id_comp INT NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, id_recaudo INT NOT NULL, recaudado VARCHAR(10) NOT NULL, cuentacaja VARCHAR(20) NOT NULL, cuentabanco VARCHAR(20) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo VARCHAR(2) NOT NULL, tipo_mov VARCHAR(3) NOT NULL DEFAULT '101', mediopago VARCHAR(3) NOT NULL DEFAULT '', concepto VARCHAR(250) NOT NULL DEFAULT '', PRIMARY KEY (id_recibos, tipo_mov))",
            'CREATE TABLE tesosinreciboscaja_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recibos INT NOT NULL, ingreso VARCHAR(5) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE pptosinrecibocajappto (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(50) NOT NULL, idrecibo INT NOT NULL, valor DOUBLE NOT NULL, vigencia VARCHAR(4) NOT NULL, fuente VARCHAR(50) NOT NULL, productoservicio VARCHAR(50) NOT NULL, medio_pago VARCHAR(5) NOT NULL, seccion_presupuestal VARCHAR(2) NOT NULL, vigencia_gasto VARCHAR(2) NOT NULL)',
            'CREATE TABLE tesobancosctas (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, tercero VARCHAR(30) NOT NULL, ncuentaban VARCHAR(50) NOT NULL, tipo VARCHAR(15) NOT NULL, estado VARCHAR(1) NOT NULL, cuentant VARCHAR(20) NOT NULL)',
            "CREATE TABLE tesomediodepago (id INT NOT NULL PRIMARY KEY, nombre VARCHAR(150) NOT NULL, cuentacontable VARCHAR(50) NOT NULL, tercero VARCHAR(30) NOT NULL, estado VARCHAR(1) NOT NULL, tipo ENUM('O','N') NOT NULL)",
            'CREATE TABLE tesoparametros (cuentacaja VARCHAR(20) NOT NULL)',
            "ALTER TABLE cuentasnicsp ADD estado VARCHAR(1) NOT NULL DEFAULT 'S'",
            "INSERT INTO cuentasnicsp (cuenta, nombre) VALUES ('111005', 'AGRARIO AHORROS'), ('111007', 'CUENTA VIEJA'), ('190404001', 'FONPET'), ('110501', 'CAJA PRINCIPAL')",
            "INSERT INTO terceros (cedulanit, razonsocial) VALUES ('800', 'BANCO AGRARIO'), ('899', 'FONPET')",
            "INSERT INTO tesobancosctas VALUES ('111005', '800', '45050', 'Ahorros', 'S', ''), ('111007', '800', '999', 'Ahorros', 'N', '')",
            "INSERT INTO tesomediodepago VALUES (1, 'SSF FONPET', '190404001', '899', 'S', 'O'), (2, 'VIEJO', '190000', '898', 'N', 'O')",
            "INSERT INTO tesoparametros VALUES ('')",
            "INSERT INTO tesosinreciboscaja (id_recibos, id_comp, fecha, vigencia, id_recaudo, recaudado, cuentacaja, cuentabanco, valor, estado, tipo, tipo_mov, mediopago) VALUES
                (1, 0, '2026-03-04', '2026', 12, 'banco', '', '111005', 100, 'S', '3', '101', '1'),
                (2, 0, '2026-03-05', '2026', 13, 'banco', '', '111007', 200, 'S', '3', '101', '1'),
                (3, 0, '2026-03-08', '2026', 16, 'banco', '', '111005', 50, 'N', '3', '101', '1'),
                (4, 0, '2026-03-09', '2026', 15, 'banco', '', '111005', 400, 'R', '3', '101', '1'),
                (4, 0, '2026-03-20', '2026', 15, 'banco', '', '111005', 400, 'R', '3', '301', '1')",
            "INSERT INTO tesosinreciboscaja_det (id_recibos, ingreso, valor, estado) VALUES (1, '13', 100, 'S'), (2, '13', 200, 'S')",
            "INSERT INTO pptosinrecibocajappto (cuenta, idrecibo, valor, vigencia, fuente, productoservicio, medio_pago, seccion_presupuestal, vigencia_gasto) VALUES ('1.1.02.01', 1, 100, '2026', '1.2.3', '', 'CSF', '16', '1')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    private function accounts(): CuentaRecaudoCatalog
    {
        return new CuentaRecaudoCatalog($this->throwawayConnection());
    }

    private function collections(): RecaudoRepository
    {
        return new RecaudoRepository($this->throwawayConnection());
    }

    private function collector(mysqli $con): RecaudoRecorder
    {
        return new RecaudoRecorder($con, $this->catalog(), $this->accounts(), $this->repository(), $this->collections());
    }

    /**
     * Lo que envía Crear, con lo que se cambie: recauda la liquidación 10 en el banco 111005.
     *
     * @param  array<string, string>  $input
     */
    private function collection(array $input = []): NuevoRecaudo
    {
        return NuevoRecaudo::fromInput($input + ['fecha' => '2026-03-15', 'liquidacion' => '10', 'forma' => 'banco', 'cuenta' => '111005', 'concepto' => ($input['liquidacion'] ?? '10') === '10' ? 'Arriendo de marzo' : 'Otro']);
    }
}
