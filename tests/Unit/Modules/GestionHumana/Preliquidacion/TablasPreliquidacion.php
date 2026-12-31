<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Preliquidacion;

use Illuminate\Database\Connection;
use Tests\Unit\Modules\GestionHumana\Novedad\TablasNovedad;
use Tests\Unit\RunsMigration;

/**
 * Los contratos de TablasNovedad, con las tablas completas de Preliquidación: ANA (1) ascendió el
 * 16 de junio de 2026, de 3.000.000 a 6.000.000; LUIS (2) tiene 3 días de vacaciones en mayo; EVA
 * (3) se retiró el 15 de noviembre; IVÁN (4) no tiene fecha de retiro. La preliquidación 50, de
 * diciembre, está liquidada y activa.
 */
trait TablasPreliquidacion
{
    use RunsMigration;
    use TablasNovedad;

    private function preliquidacionDatabase(): Connection
    {
        $db = $this->novedadesDatabase();
        $aportes = implode(', ', array_map(static fn (string $columna): string => "$columna ENUM('S','N') NOT NULL", ['pse', 'psr', 'ppe', 'ppr', 'parl', 'pccf', 'picbf', 'psena', 'pitec', 'pesap']));
        foreach ([
            "ALTER TABLE hum_contratos ADD tipo_vinculacion VARCHAR(20) NOT NULL DEFAULT 'empleado_publico', ADD fecha_final DATETIME NOT NULL DEFAULT '0000-00-00', ADD periodo INT NOT NULL DEFAULT 1",
            'CREATE TABLE humperiodos (id_periodo INT PRIMARY KEY, dias INT)',
            'INSERT INTO humperiodos VALUES (1, 30), (2, 15)',
            'CREATE TABLE hum_contratos_renovacion (id INT AUTO_INCREMENT PRIMARY KEY, novedad_id INT, tipo INT NOT NULL DEFAULT 1, periodo INT, fecha_inicial DATETIME, fecha_final DATETIME)',
            'CREATE TABLE hum_contratos_seguridad (id INT PRIMARY KEY, contrato_id INT, cesantias VARCHAR(1))',
            'CREATE TABLE humnivelsalarial (id_nivel INT PRIMARY KEY)',
            'INSERT INTO humnivelsalarial VALUES (1), (2)',
            "CREATE TABLE ccpethumvariables (codigo VARCHAR(4) PRIMARY KEY, nombre VARCHAR(200), estado VARCHAR(1), psalud VARCHAR(1), ppension VARCHAR(1), parl VARCHAR(1), pparafiscal VARCHAR(1))",
            "INSERT INTO ccpethumvariables VALUES ('01', 'SUELDO', 'S', 'S', 'S', 'S', 'S'), ('02', 'HORAS EXTRAS', 'S', 'S', 'S', 'S', 'S'), ('03', 'GASTOS DE REPRESENTACION', 'S', 'N', 'N', 'N', 'N'), ('04', 'ALIMENTACION', 'S', 'N', 'N', 'N', 'N'),
                ('05', 'TRANSPORTE', 'S', 'N', 'N', 'N', 'N'), ('07', 'BONIFICACION', 'S', 'N', 'N', 'N', 'S'), ('60', 'VIEJA', 'N', 'N', 'N', 'N', 'N')",
            'DROP TABLE hum_novedadespagos_cab',
            'DROP TABLE hum_novedadespagos',
            "CREATE TABLE hum_novedadespagos_cab (id DOUBLE AUTO_INCREMENT PRIMARY KEY, fecha DATE NOT NULL, mes VARCHAR(2) NOT NULL, descripcion VARCHAR(800) NOT NULL, vigencia VARCHAR(4) NOT NULL, estado ENUM('S','N','P') NOT NULL, prenomina DOUBLE NOT NULL,
                fecha_nueva DATE, horas_mensuales SMALLINT NOT NULL DEFAULT 0) ENGINE=InnoDB",
            "CREATE TABLE hum_novedadespagos (id DOUBLE AUTO_INCREMENT PRIMARY KEY, codigo DOUBLE NOT NULL, fecha DATE NOT NULL, mes VARCHAR(2) NOT NULL, vigencia VARCHAR(4) NOT NULL, tipo VARCHAR(2) NOT NULL, descripcion VARCHAR(200) NOT NULL, idfun DOUBLE NOT NULL,
                documento VARCHAR(50) NOT NULL, nombrefun VARCHAR(100) NOT NULL, valorb DOUBLE NOT NULL, dias INT NOT NULL, valord DOUBLE NOT NULL, $aportes, codpre DOUBLE NOT NULL, estado ENUM('S','N') NOT NULL, secpresu VARCHAR(2) NOT NULL,
                tippresu1 VARCHAR(2) NOT NULL, tippresu2 VARCHAR(2) NOT NULL, tippresu3 VARCHAR(2) NOT NULL, dias_vacaciones INT NOT NULL DEFAULT 0, dias_incapacidad INT NOT NULL DEFAULT 0, dias_laborados INT NOT NULL DEFAULT 0,
                valor_calculado DOUBLE NULL, calculo VARCHAR(700) NOT NULL DEFAULT '', motivo VARCHAR(250) NOT NULL DEFAULT '') ENGINE=InnoDB",
            'CREATE TABLE hum_novedadextras (id INT AUTO_INCREMENT PRIMARY KEY, cab_id INT NOT NULL, contrato_id INT NOT NULL, ord_diurna INT NOT NULL, ord_nocturna INT NOT NULL, dom_diurna INT NOT NULL, dom_nocturna INT NOT NULL, rec_nocturna INT NOT NULL,
                rec_dom_diurna INT NOT NULL, rec_dom_nocturna INT NOT NULL, salario DOUBLE NOT NULL, total_extra DOUBLE NOT NULL, total_recargo DOUBLE NOT NULL, total DOUBLE NOT NULL, '.str_replace("ENUM('S','N')", 'VARCHAR(1)', $aportes).') ENGINE=InnoDB',
            'CREATE TABLE hum_retencionesfun_cab (id INT AUTO_INCREMENT PRIMARY KEY, novedad_id INT, estado VARCHAR(1))',
            "INSERT INTO hum_novedadespagos_cab (id, fecha, mes, descripcion, vigencia, estado, prenomina, fecha_nueva, horas_mensuales) VALUES (50, '2026-12-20', '12', 'NOMINA DE DICIEMBRE', '2026', 'S', 90, '2026-12-20', 230)",
            "INSERT INTO hum_novedadespagos (codigo, tipo, idfun, documento, valorb, dias, valord, pse, dias_laborados, estado) VALUES (50, '01', 2, '20', 2700000, 30, 2700000, 'S', 30, 'S'), (50, '04', 2, '20', 2700000, 30, 0, 'N', 30, 'S')",
        ] as $sql) {
            $db->statement($sql);
        }
        $this->migrate($this->con, '2026_12_31_000183_add_cargo_preliquidacion');
        $this->migrate($this->con, '2026_12_31_000183_add_cargo_preliquidacion');

        return $db;
    }

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private static function escrita(array $cambios = []): array
    {
        return $cambios + ['fecha' => '2026-06-28', 'mes' => '2026-06', 'descripcion' => 'NOMINA DE JUNIO', 'sueldos' => [['contrato' => 1], ['contrato' => 2]], 'horas' => [], 'pagos' => []];
    }
}
