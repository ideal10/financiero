<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\VariablesGenerales;

use App\Audit\AuditContext;
use Modules\GestionHumana\VariablesGenerales\VariablesGenerales;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * `admfiscales` como en producción, con 2026 (id 1, los institutos en un
 * tercero que no existe) y 2025 (id 2, creada después); terceros 860 y 899
 * (activos) y 903 (inactivo).
 */
trait VariablesGeneralesTables
{
    use ThrowawayDatabase;

    private function variablesDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        foreach ([
            "SET SESSION sql_mode=''",
            "CREATE TABLE admfiscales (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, vigencia VARCHAR(4) NOT NULL UNIQUE, uvt DOUBLE NOT NULL, salario DOUBLE NOT NULL,
                transporte DOUBLE NOT NULL, alimentacion DOUBLE NOT NULL, bfsol DOUBLE NOT NULL, balimentacion DOUBLE NOT NULL, btransporte DOUBLE NOT NULL,
                estado VARCHAR(1) NOT NULL, icbf VARCHAR(30) NOT NULL, sena VARCHAR(30) NOT NULL, iti VARCHAR(30) NOT NULL, cajas VARCHAR(30) NOT NULL,
                esap VARCHAR(30) NOT NULL, indiceinca VARCHAR(30) NOT NULL, anauxalim ENUM('S','N') NOT NULL, anauxtrans ENUM('S','N') NOT NULL,
                horas_mensuales SMALLINT NOT NULL DEFAULT 0,
                tope_bonificacion DOUBLE NOT NULL DEFAULT 0, bonificacion_menor DOUBLE NOT NULL DEFAULT 0, bonificacion_mayor DOUBLE NOT NULL DEFAULT 0, dias_recreacion TINYINT NOT NULL DEFAULT 0
            ) ENGINE=InnoDB",
            "INSERT INTO admfiscales VALUES
                (1, '2026', 47, 1750905, 249095, 105857, 5694000, 2968261, 3501810, 'S', '899', '899', '604', '899', '899', '860', 'N', 'N', 230, 2968262, 53, 38, 3),
                (2, '2025', 49799, 1423500, 200000, 98924, 5694000, 2774000, 2847000, 'S', '899', '899', '899', '899', '899', '860', 'N', 'N', 230, 0, 0, 0, 0)",
            'CREATE TABLE terceros (cedulanit VARCHAR(30) NOT NULL PRIMARY KEY, persona VARCHAR(1) NOT NULL, nombre1 VARCHAR(100) NOT NULL, nombre2 VARCHAR(100) NOT NULL, apellido1 VARCHAR(100) NOT NULL, apellido2 VARCHAR(100) NOT NULL, razonsocial VARCHAR(200) NOT NULL, estado VARCHAR(1) NOT NULL)',
            "INSERT INTO terceros VALUES ('860', '1', '', '', '', '', 'POSITIVA', 'S'), ('899', '1', '', '', '', '', 'ICBF', 'S'), ('903', '1', '', '', '', '', 'CERRADA', 'N')",
            'CREATE TABLE auditoria (id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL, accion VARCHAR(50) NOT NULL, ip VARCHAR(50) NOT NULL, nombre_funcion VARCHAR(100) NOT NULL, fecha DATETIME NOT NULL, consecutivo VARCHAR(50) NOT NULL, detalle TEXT NOT NULL)',
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    /**
     * @param  array<string, string>  $cambios
     */
    private function variables(array $cambios = []): VariablesGenerales
    {
        return VariablesGenerales::fromInput($cambios + [
            'vigencia' => '2026', 'uvt' => '47', 'salario' => '1750905', 'transporte' => '249095', 'base_transporte' => '3501810',
            'alimentacion' => '105857', 'base_alimentacion' => '2968261', 'base_fondo' => '5694000', 'tope_bonificacion' => '2968262', 'bonificacion_menor' => '53', 'bonificacion_mayor' => '38', 'dias_recreacion' => '3', 'horas_mensuales' => '230',
            'arl' => '860', 'icbf' => '899', 'sena' => '899', 'inst' => '604', 'ccf' => '899', 'esap' => '899',
        ]);
    }

    private function auditoria(): AuditContext
    {
        return new AuditContext(13, 137, 7, '10.0.0.1', '2026-12-29 10:00:00');
    }
}
