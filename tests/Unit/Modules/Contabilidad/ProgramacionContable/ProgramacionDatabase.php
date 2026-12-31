<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ProgramacionContable;

use mysqli;
use Tests\Unit\Modules\Contabilidad\ParametrosDatabase;

/**
 * Las tablas de Programación contable, con sus columnas de verdad, y las cuentas,
 * los centros de costo y los destinos con los que se prueban.
 */
trait ProgramacionDatabase
{
    use ParametrosDatabase;

    private function programacionDatabase(string ...$filas): mysqli
    {
        return $this->parametrosDatabase(
            "ALTER TABLE cuentasnicsp ADD naturaleza VARCHAR(10) NOT NULL DEFAULT 'DEBITO'",
            "CREATE TABLE conceptoscontables (codigo VARCHAR(5) NOT NULL, nombre VARCHAR(200) NOT NULL, modulo VARCHAR(2) NOT NULL, tipo VARCHAR(2) NOT NULL, almacen ENUM('S','N') NOT NULL, porcentaje INT NOT NULL, PRIMARY KEY (codigo, modulo, tipo)) ENGINE=InnoDB",
            'CREATE TABLE conceptoscontables_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(5) NOT NULL, tipo VARCHAR(2) NOT NULL, tipocuenta VARCHAR(3) NOT NULL, cuenta VARCHAR(10) NOT NULL, cc VARCHAR(2) NOT NULL, debito VARCHAR(1) NOT NULL, credito VARCHAR(1) NOT NULL, estado VARCHAR(1) NOT NULL, modulo VARCHAR(2) NOT NULL, fechainicial DATE NOT NULL, asociado_a VARCHAR(10) NOT NULL, destino_compra VARCHAR(5) NOT NULL) ENGINE=InnoDB',
            'CREATE TABLE almdestinocompra (codigo VARCHAR(5) NOT NULL PRIMARY KEY, nombre VARCHAR(300) NOT NULL, estado VARCHAR(1) NOT NULL) ENGINE=InnoDB',
            'CREATE TABLE almdestinocompra_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(5) NOT NULL, cuenta_inicial VARCHAR(20) NOT NULL, cuenta_final VARCHAR(20) NOT NULL) ENGINE=InnoDB',
            'CREATE TABLE actipo (codigo VARCHAR(10) NOT NULL, nombre VARCHAR(200) NOT NULL, tipo VARCHAR(2) NOT NULL, niveluno VARCHAR(10) NOT NULL, niveldos VARCHAR(3) NOT NULL, estado VARCHAR(1) NOT NULL, PRIMARY KEY (codigo, niveluno, niveldos)) ENGINE=InnoDB',
            'CREATE TABLE acti_disposicionactivos (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(100) NOT NULL, estado VARCHAR(1) NOT NULL) ENGINE=InnoDB',
            'CREATE TABLE acti_activos_cab (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(100) NOT NULL, estado VARCHAR(1) NOT NULL) ENGINE=InnoDB',
            'CREATE TABLE acti_activos_det (id INT NOT NULL AUTO_INCREMENT, id_cab INT NOT NULL, fechainicial DATE NOT NULL, cuenta_activo VARCHAR(100) NOT NULL, cuenta_perdida VARCHAR(100) NOT NULL, cuenta_recuperacion VARCHAR(100) NOT NULL, cuenta_retiro VARCHAR(100) NOT NULL, disposicion_activos INT NOT NULL, centro_costos VARCHAR(3) NOT NULL, estado VARCHAR(1) NOT NULL, tipo INT NOT NULL, PRIMARY KEY (id, id_cab)) ENGINE=InnoDB',
            'CREATE TABLE acti_depreciacionactivos_cab LIKE acti_activos_cab',
            'CREATE TABLE acti_depreciacionactivos_det (id INT NOT NULL AUTO_INCREMENT, id_cab INT NOT NULL, fechainicial DATE NOT NULL, cuenta_debito VARCHAR(100) NOT NULL, cuenta_credito VARCHAR(100) NOT NULL, disposicion_activos INT NOT NULL, centro_costos VARCHAR(3) NOT NULL, estado VARCHAR(1) NOT NULL, tipo INT NOT NULL, PRIMARY KEY (id, id_cab)) ENGINE=InnoDB',
            'CREATE TABLE ccpetsectores (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(3) NOT NULL, nombre VARCHAR(200) NOT NULL, version INT NOT NULL) ENGINE=InnoDB',
            'CREATE TABLE ccpet_cuentasectores (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_sector VARCHAR(3) NOT NULL, id_cuenta VARCHAR(20) NOT NULL) ENGINE=InnoDB',
            'CREATE TABLE cuentasccpet (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(100) NOT NULL, nombre VARCHAR(600) NOT NULL, version INT NOT NULL, tipo VARCHAR(1) NOT NULL, codigo_auxiliar VARCHAR(100), nombre_auxiliar VARCHAR(100)) ENGINE=InnoDB',
            "CREATE TABLE ccpetcuentas_concepto_contable (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta_p VARCHAR(50) NOT NULL, concepto_cont VARCHAR(4) NOT NULL, concepto_nom VARCHAR(4) NOT NULL, tipo VARCHAR(3) NOT NULL, fecha DATETIME NOT NULL, estado ENUM('S','N') NOT NULL) ENGINE=InnoDB",
            "INSERT INTO centrocosto VALUES ('01', 'ALCALDIA', 'S', 'S', ''), ('02', 'CONCEJO', 'S', 'N', ''), ('09', 'CERRADO', 'N', 'N', '')",
            "INSERT INTO cuentasnicsp VALUES ('111005001', 'BANCO', 'Auxiliar', 'S', 'DEBITO'), ('240101001', 'BIENES', 'Auxiliar', 'S', 'CREDITO'), ('240102001', 'SERVICIOS', 'Auxiliar', 'S', 'CREDITO'), ('249001001', 'INACTIVA', 'Auxiliar', 'N', 'CREDITO'), ('511114001', 'MATERIALES', 'Auxiliar', 'S', 'DEBITO'), ('550101001', 'EDUCACION', 'Auxiliar', 'S', 'DEBITO'), ('5501', 'EDUCACION', 'Mayor', 'S', 'DEBITO'), ('5507', 'DESARROLLO', 'Mayor', 'S', 'DEBITO')",
            "INSERT INTO almdestinocompra VALUES ('01', 'FUNCIONAMIENTO', 'S'), ('02', 'INACTIVO', 'N')",
            "INSERT INTO almdestinocompra_det (codigo, cuenta_inicial, cuenta_final) VALUES ('01', '5101', '5111')",
            ...$filas,
        );
    }
}
