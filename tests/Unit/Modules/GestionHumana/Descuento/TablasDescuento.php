<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Descuento;

use Illuminate\Database\Connection;
use mysqli;
use Tests\Unit\Modules\GestionHumana\VariablesGenerales\VariablesGeneralesTables;

/** Los contratos 1 (ANA, 3.000.000) y 2 (LUIS, renovado, 8.000.000), con sus descuentos. */
trait TablasDescuento
{
    use VariablesGeneralesTables;

    private function descuentosDatabase(): mysqli
    {
        $con = $this->variablesDatabase();
        foreach ([
            "UPDATE admfiscales SET uvt = 52374 WHERE vigencia = '2026'",
            'CREATE TABLE hum_contratos (id INT PRIMARY KEY, cargo_id INT, estado VARCHAR(20))',
            "INSERT INTO hum_contratos VALUES (1, 10, 'ACTIVO'), (2, 10, 'RENOVADO')",
            'CREATE TABLE hum_contratos_novedades (id INT PRIMARY KEY, contrato_id INT)',
            'INSERT INTO hum_contratos_novedades VALUES (7, 2)',
            'CREATE TABLE hum_contratos_cargos (id INT PRIMARY KEY, contrato_id INT, cargo_id INT, motivo VARCHAR(20), desde DATE, hasta DATE)',
            "INSERT INTO hum_contratos_cargos VALUES (1, 1, 10, 'ingreso', '2024-01-01', NULL), (2, 2, 10, 'ingreso', '2025-01-01', '2025-12-31'), (3, 2, 20, 'ascenso', '2026-01-01', NULL)",
            'CREATE TABLE planaccargos (codcargo INT PRIMARY KEY, clasificacion INT, nombrecargo VARCHAR(50) NOT NULL DEFAULT \'\')',
            'INSERT INTO planaccargos (codcargo, clasificacion) VALUES (10, 1), (20, 2)',
            'CREATE TABLE hum_nivel_salarial_valores (nivel_id MEDIUMINT, vigencia SMALLINT, valor DOUBLE, PRIMARY KEY (nivel_id, vigencia))',
            'INSERT INTO hum_nivel_salarial_valores VALUES (1, 2026, 3000000), (2, 2026, 8000000)',
            'CREATE TABLE humparametrosliquida (id INT PRIMARY KEY, '.implode(', ', array_map(static fn (string $columna): string => $columna.' VARCHAR(30)', [
                'aprueba', 'sueldo', 'prima_navidad', 'prima_vacaciones', 'indemni_vacaciones', 'bonifica_direccion', 'int_cesantias',
                'sub_alimentacion', 'aux_transporte', 'aux_cesantias', 'recar_nocturno', 'horaext_diurno', 'horaext_nocturno', 'horaord_dominical',
                'horaext_diurnadom', 'horaext_noctdom', 'cajacompensacion', 'icbf', 'sena', 'iti', 'esap',
                'arp', 'salud_empleador', 'salud_empleado', 'pension_empleador', 'pension_empleado', 'provi_cesantias', 'int_cesantiaspara',
                'incapacidades', 'horas_mensuales', 'aprendiz_sena', 'retencion', 'salario_retroactivo', 'sub_alimentacion_retroactivo', 'aux_transporte_retroactivo',
            ])).')',
            "INSERT INTO humparametrosliquida (id, salud_empleado, pension_empleado) VALUES (9, '34', '35')",
            'CREATE TABLE humparafiscalesccpet (id INT PRIMARY KEY, codigo VARCHAR(4), nombre VARCHAR(100), tipo VARCHAR(1), porcentaje DOUBLE, estado VARCHAR(1))',
            "INSERT INTO humparafiscalesccpet VALUES (9, '34', 'SALUD EMPLEADO', 'D', 4, 'S'), (10, '35', 'PENSION EMPLEADO', 'D', 4, 'S')",
            'CREATE TABLE humparafiscalesccpet_det (id_det INT PRIMARY KEY, codigo VARCHAR(4))',
            'CREATE TABLE humfondosoli (id INT PRIMARY KEY, rangoinicial VARCHAR(5), rangofinal VARCHAR(5), porcentaje DECIMAL(5,2), estado VARCHAR(1))',
            "INSERT INTO humfondosoli VALUES (1, '4', '16', 1, 'S')",
            "CREATE TABLE hum_novedadespagos (id INT PRIMARY KEY, idfun INT, tipo VARCHAR(2), pse ENUM('S','N'), ppe ENUM('S','N'))",
            "INSERT INTO hum_novedadespagos VALUES (1, 2, '01', 'S', 'S'), (2, 2, '01', 'S', 'N'), (3, 2, '07', 'S', 'S')",
            'CREATE TABLE humvariablesretenciones (codigo VARCHAR(4) PRIMARY KEY, clase VARCHAR(1))',
            "INSERT INTO humvariablesretenciones VALUES ('02', 'L'), ('03', ''), ('08', 'E')",
            'CREATE TABLE humretenempleados (id INT PRIMARY KEY, id_retencion VARCHAR(4), modo_pago VARCHAR(3), idfuncionario INT, estado VARCHAR(1))',
            "INSERT INTO humretenempleados VALUES (1, '08', 'CSF', 1, 'S'), (2, '02', 'CSF', 1, 'N'), (3, '02', 'CSF', 2, 'S'), (4, '02', 'CSF', 1, 'S')",
            'CREATE TABLE humretenempleados_det (id INT AUTO_INCREMENT PRIMARY KEY, cab_id INT, tipo_pago VARCHAR(4), cuota INT, valor DOUBLE, estado VARCHAR(1), mes VARCHAR(7))',
            "INSERT INTO humretenempleados_det (cab_id, tipo_pago, cuota, valor, estado, mes) VALUES (1, '01', 1, 500000, 'S', '2026-01'), (1, '43', 2, 900000, 'S', '2026-01'), (2, '01', 1, 700000, 'S', '2026-03'), (3, '01', 1, 700000, 'S', '2026-01'), (4, '01', 1, 1500000, 'S', '2026-05')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    /**
     * Además, lo que lee y escribe la pantalla: el 3 se retiró el 15 de noviembre y el 4 no
     * tiene fecha de retiro. Los descuentos: 5, de tres cuotas, con la de octubre pagada en
     * el egreso 70 y la de noviembre en la liquidación 31; 6, del retirado; 7, marcado como
     * pagado con su cuota sin pagar.
     */
    private function pantallaDatabase(): Connection
    {
        $con = $this->descuentosDatabase();
        foreach ([
            "ALTER TABLE hum_contratos ADD tercero VARCHAR(20) NOT NULL DEFAULT '', ADD fecha_inicial DATETIME NULL",
            "INSERT INTO hum_contratos (id, cargo_id, estado, tercero) VALUES (3, 10, 'TERMINADO', '30'), (4, 10, 'TERMINADO', '40')",
            "UPDATE hum_contratos SET tercero = id * 10",
            'ALTER TABLE hum_contratos_novedades ADD tipo INT NOT NULL DEFAULT 1, ADD fecha_retiro DATE NULL',
            "INSERT INTO hum_contratos_novedades VALUES (8, 3, 2, '2026-11-15'), (9, 4, 2, NULL)",
            "INSERT INTO terceros VALUES ('10', '2', 'ANA', '', 'RUÍZ', '', '', 'S'), ('20', '2', 'LUIS', '', 'PAZ', '', '', 'S'), ('30', '2', 'EVA', '', 'GIL', '', '', 'S'), ('40', '2', 'IVÁN', '', 'SOL', '', '', 'S')",
            "ALTER TABLE humvariablesretenciones ADD nombre VARCHAR(50) NOT NULL DEFAULT 'BANCO', ADD estado VARCHAR(1) NOT NULL DEFAULT 'S'",
            "INSERT INTO humvariablesretenciones VALUES ('09', '', 'CERRADA', 'N')",
            'CREATE TABLE tesomediodepagossf (id INT PRIMARY KEY, nombre VARCHAR(50), estado VARCHAR(1))',
            "INSERT INTO tesomediodepagossf VALUES (1, 'MAYOR VALOR PAGADO', 'S')",
            'CREATE TABLE ccpethumvariables (codigo VARCHAR(4) PRIMARY KEY, nombre VARCHAR(50), estado VARCHAR(1))',
            "INSERT INTO ccpethumvariables VALUES ('01', 'SUELDO', 'S'), ('15', 'PRIMA DE NAVIDAD', 'S')",
            'DELETE FROM humretenempleados',
            'DELETE FROM humretenempleados_det',
            "ALTER TABLE humretenempleados MODIFY id DOUBLE AUTO_INCREMENT, ADD descripcion VARCHAR(250) NOT NULL, ADD fecha DATE NOT NULL, ADD empleado VARCHAR(40) NOT NULL, ADD deuda DOUBLE NOT NULL, ADD ncuotas TINYINT NOT NULL,
                ADD sncuotas TINYINT NOT NULL, ADD valorcuota DOUBLE NOT NULL, ADD habilitado VARCHAR(1) NOT NULL, ADD tipopago VARCHAR(4) NOT NULL, ADD modopago ENUM('I','E') NOT NULL, ADD id_ssf VARCHAR(4) NOT NULL, ADD mes VARCHAR(2) NOT NULL",
            "INSERT INTO humretenempleados (id, id_retencion, modo_pago, idfuncionario, estado, descripcion, fecha, empleado, deuda, ncuotas) VALUES
                (5, '03', 'CSF', 1, 'S', 'DESCUENTO SINDICATO', '2026-10-05', '10', 300, 3), (6, '08', 'CSF', 3, 'S', 'EMBARGO', '2026-11-01', '30', 50, 1), (7, '1', 'SSF', 2, 'P', 'REINTEGRO', '2026-12-01', '20', 80, 1)",
            "INSERT INTO humretenempleados_det (id, cab_id, tipo_pago, cuota, valor, estado, mes) VALUES (51, 5, '01', 1, 100, 'P', '2026-10'), (52, 5, '01', 2, 100, 'S', '2026-11'), (53, 5, '01', 3, 100, 'S', '2026-12'), (61, 6, '01', 1, 50, 'S', '2026-11'), (71, 7, '01', 1, 80, 'S', '2026-12')",
            'CREATE TABLE humnomina (id_nom INT PRIMARY KEY, mes TINYINT, vigencia VARCHAR(4), estado VARCHAR(1))',
            "INSERT INTO humnomina VALUES (30, 10, '2026', 'P'), (31, 11, '2026', 'S'), (32, 12, '2026', 'N')",
            'CREATE TABLE humnomina_det_desc (id INT AUTO_INCREMENT PRIMARY KEY, id_nom INT, id_descuento INT)',
            // La 32 está anulada: su cuota sigue pendiente. El 0 es una retención.
            'INSERT INTO humnomina_det_desc (id_nom, id_descuento) VALUES (30, 5), (31, 5), (32, 5), (31, 0)',
            'CREATE TABLE tesoegresosnomina (id_egreso INT PRIMARY KEY, estado VARCHAR(1))',
            "INSERT INTO tesoegresosnomina VALUES (69, 'N'), (70, 'S')",
            'CREATE TABLE humnomina_aprobado (id_aprob INT PRIMARY KEY)',
            'INSERT INTO humnomina_aprobado VALUES (9)',
            'CREATE TABLE tesoegresosnomina_det (id_det INT AUTO_INCREMENT PRIMARY KEY, id_egreso INT, id_orden INT, tipo VARCHAR(2), cuentap VARCHAR(40), ndes VARCHAR(6), mes VARCHAR(7))',
            "INSERT INTO tesoegresosnomina_det (id_egreso, id_orden, tipo, cuentap, ndes, mes) VALUES (69, 9, 'DS', '2.1', '5', '2026-12'), (70, 9, 'DS', '2.1', '5', '2026-10')",
        ] as $sql) {
            $con->query($sql);
        }

        return $this->throwawayConnection();
    }
}
