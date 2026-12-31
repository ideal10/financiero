<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Pago;

use Illuminate\Database\Connection;
use Modules\GestionHumana\ParametrosNomina\ParametrosNomina;
use Tests\Unit\Modules\GestionHumana\Preliquidacion\TablasPreliquidacion;

/**
 * La preliquidación 60, de junio de 2026, sin pagar. ANA ascendió el 16: 15 días con 3.000.000 y 15
 * con 6.000.000, y tiene una retención de 50.000. LUIS trabajó 10 días con el contrato 2 y 20 con el
 * 5, que tienen otra ARL y otra fuente; de sus dos descuentos, el 8 es de un pago que no tiene.
 */
trait TablasPago
{
    use TablasPreliquidacion;

    private function pagosDatabase(): Connection
    {
        $db = $this->preliquidacionDatabase();
        $textos = static fn (string ...$columnas): string => implode(', ', array_map(static fn (string $columna): string => "$columna VARCHAR(50) NOT NULL", $columnas));
        $valores = static fn (string ...$columnas): string => implode(', ', array_map(static fn (string $columna): string => "$columna DOUBLE NOT NULL", $columnas));
        foreach ([
            "SET SESSION sql_mode='STRICT_TRANS_TABLES'",
            'ALTER TABLE hum_contratos ADD tipo TINYINT NOT NULL DEFAULT 2',
            "INSERT INTO hum_contratos (id, tercero, cargo_id, estado, fecha_inicial) VALUES (5, '20', 10, 'ACTIVO', '2026-06-11')",
            'DROP TABLE hum_contratos_seguridad',
            'CREATE TABLE hum_contratos_seguridad (id INT AUTO_INCREMENT PRIMARY KEY, contrato_id INT, tercero_eps VARCHAR(30), tercero_arl VARCHAR(30), tercero_afp VARCHAR(30), tercero_fondo VARCHAR(30), cesantias VARCHAR(1), riesgo_id INT, salud FLOAT, pension FLOAT)',
            "INSERT INTO hum_contratos_seguridad (contrato_id, tercero_eps, tercero_arl, tercero_afp, tercero_fondo, cesantias, riesgo_id, salud, pension) VALUES (1, '801', '860', '802', '803', 'N', 1, 4, 4), (2, '801', '860', '802', '803', 'N', 1, 4, 4), (5, '801', '899', '802', '803', 'N', 1, 4, 4)",
            'CREATE TABLE hum_nivelesarl (id INT PRIMARY KEY, tarifa DOUBLE)',
            'INSERT INTO hum_nivelesarl VALUES (1, 0.522)',
            'CREATE TABLE hum_terceros_emprse (numdocumento VARCHAR(30), tipoemprse VARCHAR(4))',
            "INSERT INTO hum_terceros_emprse VALUES ('802', 'PR')",
            'CREATE TABLE hum_contratos_ptto (id INT AUTO_INCREMENT PRIMARY KEY, contrato_id INT, vinculacion VARCHAR(1), ptto_salario VARCHAR(1), ptto_pago VARCHAR(1), ptto_para VARCHAR(1), seccion_id VARCHAR(10), cc_id VARCHAR(10), fuente VARCHAR(30), id_bpin VARCHAR(25), indicador VARCHAR(10), meta VARCHAR(200))',
            "INSERT INTO hum_contratos_ptto (contrato_id, vinculacion, ptto_salario, ptto_pago, ptto_para, seccion_id, cc_id, fuente, id_bpin, indicador, meta) VALUES (1, 'T', 'F', 'F', 'F', '16', '01', '1.2', '', '', ''), (2, 'T', 'F', 'F', 'F', '16', '01', '1.2', '', '', ''), (5, 'T', 'I', 'I', 'I', '16', '01', '3.4', '3', '2201071', '')",
            'CREATE TABLE ccpproyectospresupuesto (id INT PRIMARY KEY, codigo VARCHAR(30))',
            "INSERT INTO ccpproyectospresupuesto VALUES (3, '2024-BPIN')",
            'CREATE TABLE ccpetsectores (codigo VARCHAR(2) PRIMARY KEY, nombre VARCHAR(60))',
            "INSERT INTO ccpetsectores VALUES ('22', 'EDUCACIÓN')",
            'CREATE TABLE humparafiscalesccpet (id INT AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(4), porcentaje DOUBLE)',
            "INSERT INTO humparafiscalesccpet (codigo, porcentaje) VALUES ('25', 12), ('26', 8.5), ('28', 4), ('30', 3), ('31', 0.5), ('32', 0.5), ('33', 1)",
            'CREATE TABLE humfondosoli (id INT PRIMARY KEY, rangoinicial INT, rangofinal INT, porcentaje DOUBLE, estado VARCHAR(1))',
            "INSERT INTO humfondosoli VALUES (1, 4, 16, 1, 'S')",
            "CREATE TABLE humparametrosliquida (id INT PRIMARY KEY, aprueba VARCHAR(30) NOT NULL DEFAULT '', ".implode(', ', array_map(static fn (array $campo): string => "{$campo[0]} VARCHAR(4) NOT NULL DEFAULT ''", ParametrosNomina::CAMPOS)).')',
            "INSERT INTO humparametrosliquida (id, sueldo, sub_alimentacion, aux_transporte, salario_retroactivo, sub_alimentacion_retroactivo, aux_transporte_retroactivo) VALUES (9, '01', '04', '05', '45', '50', '51')",
            "INSERT INTO ccpethumvariables VALUES ('45', 'RETROACTIVO SUELDO', 'S', 'S', 'S', 'S', 'S'), ('50', 'RETROACTIVO ALIMENTACION', 'S', 'N', 'N', 'N', 'N'), ('51', 'RETROACTIVO TRANSPORTE', 'S', 'N', 'N', 'N', 'N')",
            'DROP TABLE humnomina',
            'CREATE TABLE humnomina (id_nom INT AUTO_INCREMENT PRIMARY KEY, fecha DATE NOT NULL, periodo VARCHAR(1) NOT NULL, mes TINYINT NOT NULL, diasp TINYINT NOT NULL, mesnum VARCHAR(1) NOT NULL, cc VARCHAR(4) NOT NULL, vigencia VARCHAR(4) NOT NULL, estado VARCHAR(1) NOT NULL,
                novedad_id INT NOT NULL DEFAULT 0, descripcion TEXT NOT NULL, retroactivo TINYINT NOT NULL DEFAULT 0, tipo TINYINT NOT NULL DEFAULT 1) ENGINE=InnoDB',
            'CREATE TABLE humnomina_det (id DOUBLE AUTO_INCREMENT PRIMARY KEY, id_nom INT NOT NULL, cedulanit VARCHAR(30) NOT NULL, diaslab INT NOT NULL, tipo_contrato TINYINT NOT NULL, detalle VARCHAR(100) NOT NULL, '
                .$valores('salbas', 'devendias', 'ibc', 'auxalim', 'auxtran', 'valhorex', 'totaldev', 'salud', 'saludemp', 'pension', 'pensionemp', 'fondosolid', 'retefte', 'otrasdeduc', 'totaldeduc', 'netopagar', 'cajacf', 'sena', 'icbf', 'instecnicos', 'esap', 'basepara', 'basearp', 'arp', 'totalsalud', 'totalpension', 'prima_navi', 'valor_empleado', 'valor_resultado', 'valor_salud_empleado', 'valor_pension_empleado', 'valor_fondo').', '
                .$textos('estado', 'vac', 'diasarl', 'tipofondopension', 'cc', 'tipopago', 'idfuncionario', 'fuente', 'indicador_producto', 'bpin', 'productoservicio', 'medio_pago', 'codigo_politicap', 'tipo_mov', 'proyecto', 'seccion_presupuestal', 'cuenta_presu', 'vinculacion', 'ptto_salario', 'ptto_pago', 'ptto_para', 'cesantias', 'tercero_eps', 'tercero_arl', 'tercero_afp', 'tercero_fondo', 'meta').') ENGINE=InnoDB',
            "CREATE TABLE humnomina_det_desc (id INT AUTO_INCREMENT PRIMARY KEY, id_nom INT NOT NULL, tercero VARCHAR(20) NOT NULL, descripcion TEXT NOT NULL, valor INT NOT NULL, tipo_pago VARCHAR(10) NOT NULL, tipo_retencion VARCHAR(10) NOT NULL, tipo_descuento VARCHAR(10) NOT NULL, contrato_id INT NOT NULL, id_descuento INT NOT NULL DEFAULT 0) ENGINE=InnoDB",
            'CREATE TABLE hum_nom_cdp_rp (id INT AUTO_INCREMENT PRIMARY KEY, nomina INT NOT NULL, cdp INT NOT NULL, rp INT NOT NULL, codaprobado DOUBLE NOT NULL, vigencia INT NOT NULL, estado VARCHAR(2) NOT NULL, solicitud INT NOT NULL) ENGINE=InnoDB',
            "CREATE TABLE humnomina_planilla_det (id INT AUTO_INCREMENT PRIMARY KEY, id_planilla INT NOT NULL, id_nom INT NOT NULL, estado VARCHAR(1) DEFAULT 'S') ENGINE=InnoDB",
            'CREATE TABLE ccpet_solicitudnomina_cdp_cab (id INT AUTO_INCREMENT PRIMARY KEY, consecutivo INT NOT NULL DEFAULT 0, id_nom INT NOT NULL, estado VARCHAR(1) NOT NULL) ENGINE=InnoDB',
            'CREATE TABLE humretenempleados (id INT PRIMARY KEY, descripcion VARCHAR(250), id_retencion VARCHAR(4), empleado VARCHAR(40), estado VARCHAR(1))',
            "INSERT INTO humretenempleados VALUES (7, 'LIBRANZA', '3', '20', 'S'), (8, 'EMBARGO', '3', '20', 'S')",
            'CREATE TABLE humretenempleados_det (id INT AUTO_INCREMENT PRIMARY KEY, cab_id INT, tipo_pago VARCHAR(4), cuota INT, valor DOUBLE, estado VARCHAR(1), mes VARCHAR(7))',
            "INSERT INTO humretenempleados_det (cab_id, tipo_pago, cuota, valor, estado, mes) VALUES (7, '01', 2, 100000, 'S', '2026-06'), (8, '07', 1, 90000, 'S', '2026-06')",
            'CREATE TABLE humvariablesretenciones (codigo VARCHAR(4) PRIMARY KEY, nombre VARCHAR(60))',
            "INSERT INTO humvariablesretenciones VALUES ('3', 'LIBRANZAS')",
            'ALTER TABLE hum_retencionesfun_cab ADD id_nom INT NOT NULL DEFAULT 0, ADD tipo_retencion VARCHAR(10)',
            "INSERT INTO hum_retencionesfun_cab (id, novedad_id, estado, tipo_retencion) VALUES (4, 60, 'S', '04'), (5, 60, 'N', '04')",
            'CREATE TABLE hum_retencionesfun (id INT AUTO_INCREMENT PRIMARY KEY, cc VARCHAR(11), docfuncionario VARCHAR(50), nomfuncionario VARCHAR(200), valorretencion DOUBLE, tipopago VARCHAR(2))',
            "INSERT INTO hum_retencionesfun (cc, docfuncionario, nomfuncionario, valorretencion, tipopago) VALUES ('4', '10', 'ANA RUÍZ', 50000, '01')",
            'CREATE TABLE tesoretenciones (codigo VARCHAR(10), nombre VARCHAR(60))',
            "INSERT INTO tesoretenciones VALUES ('04', 'SALARIOS')",
            "SET SESSION sql_mode=''",
            "INSERT INTO hum_novedadespagos_cab (id, fecha, mes, descripcion, vigencia, estado, prenomina, horas_mensuales) VALUES (60, '2026-06-28', '6', 'NOMINA DE JUNIO', '2026', 'S', 0, 230)",
            "INSERT INTO hum_novedadespagos (codigo, tipo, idfun, documento, cargo_id, valorb, dias, dias_laborados, valord, estado, pse, psr, ppe, ppr, parl, pccf, picbf, psena, pitec, pesap) VALUES
                (60, '01', 1, '10', 10, 3000000, 15, 15, 1500000, 'S', 'S', 'S', 'S', 'S', 'S', 'S', 'S', 'S', 'S', 'S'), (60, '01', 1, '10', 20, 6000000, 15, 15, 3000000, 'S', 'S', 'S', 'S', 'S', 'S', 'S', 'S', 'S', 'S', 'S'),
                (60, '01', 2, '20', 10, 3000000, 10, 10, 1000000, 'S', 'S', 'S', 'S', 'S', 'S', 'S', 'S', 'S', 'S', 'S'), (60, '01', 5, '20', 10, 3000000, 20, 20, 2000000, 'S', 'S', 'S', 'S', 'S', 'S', 'S', 'S', 'S', 'S', 'S'),
                (60, '05', 5, '20', 10, 3000000, 20, 20, 166063, 'S', 'N', 'N', 'N', 'N', 'N', 'N', 'N', 'N', 'N', 'N')",
        ] as $sql) {
            $db->statement($sql);
        }

        return $db;
    }

    /** Un aumento del 10 % en los dos niveles, después de pagar. */
    private function aumentar(Connection $db): void
    {
        $db->statement('UPDATE hum_nivel_salarial_valores SET valor = valor * 1.1 WHERE vigencia = 2026');
    }
}
