<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use mysqli;

trait RubroTables
{
    use IngresoTables;

    /**
     * Las tablas que lee CatalogoRubros, con todas las partes del rubro de ingresos prendidas.
     */
    private function rubroDatabase(): mysqli
    {
        $con = $this->collectionDatabase();
        $accounts = '(id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(100), codigo_auxiliar VARCHAR(20), nombre VARCHAR(600), nombre_auxiliar VARCHAR(200), dependencia VARCHAR(3), tipo VARCHAR(1))';
        foreach ([
            "CREATE TABLE cuentasccpet {$accounts}",
            "CREATE TABLE cuentasingresosccpet {$accounts}",
            'CREATE TABLE ccpet_parametros_rubro (tipo VARCHAR(20), cuenta INT, fuente INT, dependencia INT, vigencia INT, medio_pago INT, indicador INT, bpin INT, meta INT, subprograma INT)',
            'CREATE TABLE ccpproyectospresupuesto (codigo VARCHAR(50), nombre VARCHAR(200))',
            'CREATE TABLE plan_banco_proyectos (id INT, bpin VARCHAR(50), objeto VARCHAR(200))',
            'CREATE TABLE ccpetprogramas (codigo VARCHAR(10), codigo_subprograma VARCHAR(10))',
            'CREATE TABLE ccpet_vigenciadelgasto (codigo VARCHAR(50), nombre VARCHAR(300))',
            'CREATE TABLE ccpetproductos (codigo_indicador VARCHAR(20), indicador_producto VARCHAR(200))',
            'CREATE TABLE pptoseccion_presupuestal (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_seccion_presupuestal VARCHAR(5), nombre VARCHAR(200), estado VARCHAR(1), vigencia INT)',
            "INSERT INTO pptoseccion_presupuestal (id_seccion_presupuestal, nombre, estado, vigencia) VALUES ('16', 'ALCALDIA', 'S', 2026), ('21', 'SALUD', 'S', 2026)",
            "INSERT INTO cuentasingresosccpet (codigo, codigo_auxiliar, nombre, nombre_auxiliar, dependencia, tipo) VALUES ('1.1.02.01', '', 'SOFTWARE', '', '', 'C')",
            "INSERT INTO ccpet_fuentes_cuipo VALUES ('1.2.1', 'RECURSOS PROPIOS')",
            "INSERT INTO ccpet_parametros_rubro VALUES ('ingreso', 1, 1, 1, 1, 1, 0, 0, 0, 0)",
            "INSERT INTO tesoingresos_ventas_det (codigo, concepto, cuentapres, vigencia) VALUES ('01', '03', '1.1.99', '2025')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }
}
