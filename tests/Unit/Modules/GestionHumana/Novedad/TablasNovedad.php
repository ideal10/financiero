<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Novedad;

use Illuminate\Database\Connection;
use Tests\Unit\Modules\GestionHumana\VariablesGenerales\VariablesGeneralesTables;

/**
 * Los contratos: 1, ANA, que ascendió el 16 de junio de 2026 (3.000.000 → 6.000.000); 2, LUIS;
 * 3, EVA, retirada el 15 de noviembre; 4, IVÁN, terminado sin fecha de retiro. Las novedades:
 * vacaciones 5 de ANA, con diciembre (17 días) en la liquidación 90 y enero sin liquidar; y 6 de
 * LUIS, con 3 días en mayo, que la liquidación 91 descontó como 2.
 */
trait TablasNovedad
{
    use VariablesGeneralesTables;

    private function novedadesDatabase(): Connection
    {
        $con = $this->variablesDatabase();
        $cabecera = 'fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, doc_funcionario VARCHAR(30) NOT NULL, nom_funcionario VARCHAR(200) NOT NULL, salario DOUBLE NOT NULL, fecha_ini DATE NOT NULL, fecha_fin DATE NOT NULL, valor_total DOUBLE NOT NULL,
            paga_ibc VARCHAR(2) NOT NULL, paga_arl VARCHAR(2) NOT NULL, paga_para VARCHAR(2) NOT NULL, meses VARCHAR(200) NOT NULL, dias_total INT NOT NULL, estado VARCHAR(2) NOT NULL, cod_fun DOUBLE NOT NULL';
        $detalle = 'id_det DOUBLE AUTO_INCREMENT PRIMARY KEY, doc_funcionario VARCHAR(30) NOT NULL, vigencia VARCHAR(4) NOT NULL, mes VARCHAR(2) NOT NULL, valor_dia DOUBLE NOT NULL, valor_total DOUBLE NOT NULL,
            pagar_ibc VARCHAR(2) NOT NULL, pagar_arl VARCHAR(2) NOT NULL, pagar_para VARCHAR(2) NOT NULL, estado VARCHAR(2) NOT NULL, cod_fun DOUBLE NOT NULL';
        foreach ([
            "INSERT INTO terceros VALUES ('10', '2', 'ANA', '', 'RUÍZ', '', '', 'S'), ('20', '2', 'LUIS', '', 'PAZ', '', '', 'S'), ('30', '2', 'EVA', '', 'GIL', '', '', 'S'), ('40', '2', 'IVÁN', '', 'SOL', '', '', 'S')",
            'CREATE TABLE hum_contratos (id INT PRIMARY KEY, tercero VARCHAR(20), cargo_id INT, estado VARCHAR(20), fecha_inicial DATETIME)',
            "INSERT INTO hum_contratos VALUES (1, '10', 20, 'ACTIVO', '2024-01-02'), (2, '20', 10, 'ACTIVO', '2024-01-02'), (3, '30', 10, 'TERMINADO', '2024-01-02'), (4, '40', 10, 'TERMINADO', '2024-01-02')",
            'CREATE TABLE hum_contratos_novedades (id INT PRIMARY KEY, contrato_id INT, tipo INT, fecha_retiro DATE)',
            "INSERT INTO hum_contratos_novedades VALUES (8, 3, 2, '2026-11-15'), (9, 4, 2, NULL)",
            'CREATE TABLE hum_contratos_cargos (id INT PRIMARY KEY, contrato_id INT, cargo_id INT, motivo VARCHAR(20), desde DATE, hasta DATE)',
            "INSERT INTO hum_contratos_cargos VALUES (1, 1, 10, 'ingreso', '2024-01-02', '2026-06-15'), (2, 1, 20, 'ascenso', '2026-06-16', NULL), (3, 2, 10, 'ingreso', '2024-01-02', NULL), (4, 3, 10, 'ingreso', '2024-01-02', NULL)",
            'CREATE TABLE planaccargos (codcargo INT PRIMARY KEY, clasificacion INT, nombrecargo VARCHAR(50))',
            "INSERT INTO planaccargos VALUES (10, 1, 'AUXILIAR'), (20, 2, 'JEFE')",
            'CREATE TABLE hum_nivel_salarial_valores (nivel_id MEDIUMINT, vigencia SMALLINT, valor DOUBLE, PRIMARY KEY (nivel_id, vigencia))',
            'INSERT INTO hum_nivel_salarial_valores VALUES (1, 2025, 2700000), (1, 2026, 3000000), (2, 2026, 6000000)',
            "CREATE TABLE hum_vacaciones (num_vaca DOUBLE AUTO_INCREMENT PRIMARY KEY, $cabecera, num_resolucion VARCHAR(100) NOT NULL, modalidad VARCHAR(12) NOT NULL) ENGINE=InnoDB",
            "CREATE TABLE hum_vacaciones_det ($detalle, num_vaca DOUBLE NOT NULL, dias_vaca INT NOT NULL) ENGINE=InnoDB",
            "CREATE TABLE hum_incapacidades (num_inca DOUBLE AUTO_INCREMENT PRIMARY KEY, $cabecera, cod_inca_n VARCHAR(100) NOT NULL, cod_inca_a VARCHAR(100) NOT NULL, tipo_inca VARCHAR(4) NOT NULL) ENGINE=InnoDB",
            "CREATE TABLE hum_incapacidades_det ($detalle, num_inca DOUBLE NOT NULL, tipo_inca VARCHAR(4) NOT NULL, dias_inca INT NOT NULL, porcentaje DOUBLE NOT NULL) ENGINE=InnoDB",
            "INSERT INTO hum_vacaciones (num_vaca, fecha, vigencia, doc_funcionario, salario, fecha_ini, fecha_fin, valor_total, paga_ibc, paga_arl, paga_para, meses, dias_total, estado, cod_fun, num_resolucion, modalidad) VALUES
                (5, '2026-12-03', '2026', '10', 6000000, '2026-12-14', '2027-01-05', 4400000, 'S', 'N', 'S', 'Diciembre - Enero', 22, 'S', 1, '101', 'disfrutadas'),
                (6, '2026-05-20', '2026', '20', 3000000, '2026-05-29', '2026-05-31', 300000, 'S', 'N', 'S', 'Mayo', 3, 'S', 2, '', 'disfrutadas')",
            // Enero está antes que diciembre, como se guardaban.
            "INSERT INTO hum_vacaciones_det (num_vaca, doc_funcionario, vigencia, mes, dias_vaca, valor_dia, valor_total, estado, cod_fun) VALUES (5, '10', '2027', '1', 5, 200000, 1000000, 'S', 1), (5, '10', '2026', '12', 17, 200000, 3400000, 'S', 1), (6, '20', '2026', '5', 3, 100000, 300000, 'S', 2)",
            'CREATE TABLE hum_novedadespagos_cab (id INT PRIMARY KEY, mes VARCHAR(2), vigencia VARCHAR(4), estado VARCHAR(1), prenomina INT)',
            "INSERT INTO hum_novedadespagos_cab VALUES (50, '12', '2026', 'S', 90), (51, '5', '2026', 'S', 91), (52, '1', '2027', 'S', 92), (53, '12', '2026', 'N', 90), (54, '12', '2026', 'S', 0)",
            'CREATE TABLE hum_novedadespagos (id INT AUTO_INCREMENT PRIMARY KEY, codigo INT, idfun INT, tipo VARCHAR(2), dias_vacaciones INT, dias_incapacidad INT)',
            // La 53 está anulada y la 54, sin liquidar, no quitó días. La 92 está anulada.
            "INSERT INTO hum_novedadespagos (codigo, idfun, tipo, dias_vacaciones, dias_incapacidad) VALUES (50, 1, '01', 17, 0), (51, 2, '01', 2, 0), (52, 1, '01', 5, 0), (53, 1, '01', 3, 0), (54, 1, '01', 0, 0), (50, 1, '40', 9, 9)",
            'CREATE TABLE humnomina (id_nom INT PRIMARY KEY, estado VARCHAR(1))',
            "INSERT INTO humnomina VALUES (90, 'P'), (91, 'P'), (92, 'N')",
        ] as $sql) {
            $con->query($sql);
        }

        return $this->throwawayConnection();
    }

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function entrada(array $cambios = []): array
    {
        return $cambios + ['contrato' => '2', 'desde' => '2026-08-10', 'hasta' => '2026-08-31', 'tipo' => 'disfrutadas', 'num_resolucion' => '200', 'salud' => true, 'riesgos' => false, 'parafiscales' => true, 'lineas' => [$this->linea('2026-08', 21, 100_000)]];
    }

    /** @return array{periodo: string, porcentaje: float, dias: int, valor_dia: float} */
    private function linea(string $periodo, int $dias, float $valor, float $porcentaje = 100): array
    {
        return ['periodo' => $periodo, 'porcentaje' => $porcentaje, 'dias' => $dias, 'valor_dia' => $valor];
    }
}
