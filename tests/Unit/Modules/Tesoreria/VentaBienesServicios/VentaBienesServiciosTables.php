<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\VentaBienesServicios;

use Modules\Tesoreria\VentaBienesServicios\IngresoVentaCatalog;
use Modules\Tesoreria\VentaBienesServicios\IngresoVentaRecorder;
use Modules\Tesoreria\VentaBienesServicios\IngresoVentaRepository;
use mysqli;
use Tests\Unit\Modules\Tesoreria\OtrosTributos\OtrosTributosTables;

/**
 * Las tablas y catálogos de otros tributos (OtrosTributosTables: conceptos 13
 * y 14; cuentas 1.1.01 con CUIN y 1.9; fuente 1.2.1; CUIN C-1), las tablas de
 * venta con las columnas de producción y el concepto de IVA 1.
 */
trait VentaBienesServiciosTables
{
    use OtrosTributosTables;

    private function saleDatabase(): mysqli
    {
        $con = $this->incomeDatabase();
        foreach ([
            'CREATE TABLE tesoingresos_ventas (codigo VARCHAR(4) NOT NULL PRIMARY KEY, nombre VARCHAR(200) NOT NULL, tipo VARCHAR(2) NOT NULL, estado VARCHAR(1) NOT NULL, terceros VARCHAR(20) NOT NULL, tipoIngreso VARCHAR(30) NOT NULL, gravado VARCHAR(1) NOT NULL, concepto_iva VARCHAR(2) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=latin1',
            'CREATE TABLE tesoingresos_ventas_det (id_det INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(4) NOT NULL, concepto VARCHAR(4) NOT NULL, modulo VARCHAR(2) NOT NULL, tipoconce VARCHAR(2) NOT NULL, porcentaje VARCHAR(5) NOT NULL, cuentapres VARCHAR(40) NOT NULL, cuenta_clasificadora VARCHAR(50) NOT NULL, estado VARCHAR(1) NOT NULL, vigencia VARCHAR(4) NOT NULL, fuente VARCHAR(30) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=latin1',
            'CREATE TABLE tesoingresos_ventas_precios (ingreso VARCHAR(4) NOT NULL, precio DOUBLE NOT NULL, fecha DATETIME NOT NULL, estado VARCHAR(1) NOT NULL, PRIMARY KEY (ingreso, precio, fecha, estado)) ENGINE=InnoDB DEFAULT CHARSET=latin1',
            'CREATE TABLE tesoingresos_ventas_fuentes (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(4) NOT NULL, fuente VARCHAR(30) NOT NULL, estado VARCHAR(1) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=latin1',
            "INSERT INTO conceptoscontables (codigo, nombre, modulo, tipo) VALUES ('1', 'IVA GENERADO', '4', 'IV')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    private function storeSale(mysqli $con, string $code, string $name, string $status = 'S', string $incomeType = 'normal', string $type = 'S'): void
    {
        $con->query("INSERT INTO tesoingresos_ventas VALUES ('{$code}', '{$name}', '{$type}', '{$status}', '', '{$incomeType}', 'S', '-1')");
    }

    private function storeSaleLine(mysqli $con, string $code, string $concept, string $account, string $year = ''): void
    {
        $con->query("INSERT INTO tesoingresos_ventas_det (codigo, concepto, modulo, tipoconce, porcentaje, cuentapres, estado, vigencia) VALUES ('{$code}', '{$concept}', '4', 'S', '100', '{$account}', 'S', '{$year}')");
    }

    private function saleCatalog(): IngresoVentaCatalog
    {
        return new IngresoVentaCatalog($this->throwawayConnection());
    }

    private function saleRepository(): IngresoVentaRepository
    {
        return new IngresoVentaRepository($this->throwawayConnection(), $this->saleCatalog());
    }

    private function saleRecorder(): IngresoVentaRecorder
    {
        return new IngresoVentaRecorder($this->throwawayConnection(), $this->saleRepository(), $this->saleCatalog());
    }
}
