<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CodigoNotaBancaria;

use Modules\Tesoreria\CodigoNotaBancaria\CodigoNotaCatalog;
use Modules\Tesoreria\CodigoNotaBancaria\CodigoNotaRecorder;
use Modules\Tesoreria\CodigoNotaBancaria\CodigoNotaRepository;
use mysqli;
use Tests\Unit\Modules\Tesoreria\OtrosTributos\OtrosTributosTables;

/**
 * Los catálogos de otros tributos (cuentas 1.1.01 con CUIN y 1.9; fuente
 * 1.2.1; CUIN C-1) y las tablas de los códigos con las columnas de producción:
 * - centros de costo 01 y 02 de la entidad;
 * - conceptos GB 01 (5120 en 01), 04 (4802 en 01 y 02), 08 (2407 en 01) y 10,
 *   sin cuentas;
 * - códigos 01 GRAVAMEN (gasto, desde 2022), 04 INTERESES (ingreso: 1.9 desde
 *   2022 y 1.1.01 con CUIN desde 2026) y 07 VIEJO (inactivo, sin configurar);
 * - la nota 1 (2025, activa, usa 04 dos veces) y la 2 (2026, anulada, usa 01).
 */
trait CodigoNotaTables
{
    use OtrosTributosTables;

    private function codeDatabase(): mysqli
    {
        $con = $this->incomeDatabase();
        foreach ([
            'CREATE TABLE IF NOT EXISTS centrocosto (id_cc VARCHAR(2) NOT NULL PRIMARY KEY, nombre VARCHAR(100) NOT NULL, estado VARCHAR(1) NOT NULL, entidad VARCHAR(1) NOT NULL)',
            'CREATE TABLE tesogastosbancarios (codigo VARCHAR(4) NOT NULL PRIMARY KEY, nombre VARCHAR(200) NOT NULL, tipo VARCHAR(2) NOT NULL, estado VARCHAR(1) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=latin1',
            'CREATE TABLE tesogastosbancarios_det (id_det INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(4) NOT NULL, concepto VARCHAR(4) NOT NULL, modulo VARCHAR(2) NOT NULL, tipoconce VARCHAR(2) NOT NULL, cuentapres VARCHAR(40) NOT NULL, estado VARCHAR(1) NOT NULL, vigencia VARCHAR(4) NOT NULL, fuente VARCHAR(50) NOT NULL, cuenta_clasificadora VARCHAR(50) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=latin1',
            'CREATE TABLE tesonotasbancarias_cab (id_notaban INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, id_comp INT(11) NOT NULL, fecha DATE NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE tesonotasbancarias_det (id_notabandet INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, id_notabancab INT(11) NOT NULL, gastoban VARCHAR(4) NOT NULL, valor DOUBLE NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=latin1',
            "REPLACE INTO centrocosto (id_cc, nombre, estado, entidad) VALUES ('01', 'ADMINISTRACION', 'S', 'S'), ('02', 'CONCEJO', 'S', 'S')",
            "INSERT INTO conceptoscontables (codigo, nombre, modulo, tipo) VALUES ('01', 'GMF', '4', 'GB'), ('04', 'RENDIMIENTOS', '4', 'GB'), ('08', 'DE TERCEROS', '4', 'GB'), ('10', 'VACIO', '4', 'GB')",
            "INSERT INTO conceptoscontables_det (codigo, tipo, tipocuenta, cuenta, cc, debito, credito, estado, modulo, fechainicial) VALUES
                ('01', 'GB', 'N', '5120', '01', 'S', 'N', 'S', '4', '2018-01-01'),
                ('04', 'GB', 'N', '4802', '01', 'N', 'S', 'S', '4', '2018-01-01'),
                ('04', 'GB', 'N', '4802', '02', 'N', 'S', 'S', '4', '2018-01-01'),
                ('08', 'GB', 'N', '2407', '01', 'N', 'S', 'S', '4', '2018-01-01')",
            "INSERT INTO tesogastosbancarios VALUES ('01', 'GRAVAMEN ', 'G', 'S'), ('04', 'INTERESES', 'I', 'S'), ('07', 'VIEJO', 'G', 'N')",
            "INSERT INTO tesogastosbancarios_det (codigo, concepto, modulo, tipoconce, cuentapres, estado, vigencia, fuente, cuenta_clasificadora) VALUES
                ('01', '01', '4', 'GB', '', 'S', '2022', '', ''),
                ('04', '04', '4', 'GB', '1.9', 'S', '2022', '1.2.1', ''),
                ('04', '04', '4', 'GB', '1.1.01', 'S', '2026', '1.2.1', 'C-1')",
            "INSERT INTO tesonotasbancarias_cab (id_comp, fecha, estado) VALUES (1, '2025-03-10', 'S'), (2, '2026-01-10', 'N')",
            "INSERT INTO tesonotasbancarias_det (id_notabancab, gastoban, valor) VALUES (1, '04', 100), (1, '04', 50.5), (2, '01', 9)",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    private function codeCatalog(): CodigoNotaCatalog
    {
        return new CodigoNotaCatalog($this->throwawayConnection());
    }

    private function codeRepository(string $today = '2026-12-27'): CodigoNotaRepository
    {
        return new CodigoNotaRepository($this->throwawayConnection(), $this->codeCatalog(), $today);
    }

    private function codeRecorder(): CodigoNotaRecorder
    {
        return new CodigoNotaRecorder($this->throwawayConnection(), $this->codeRepository(), $this->codeCatalog());
    }
}
