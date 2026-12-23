<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\Procesos;

use mysqli;
use Tests\Unit\Modules\Mipg\ParametroTables;

/**
 * The database of ParametroTables with the processes 1 PLANEACIÓN (PLA), 2
 * ENTRADA (ENT, an input of the map) and 4 ARCHIVO (ARC, inactive), a quality
 * document of the process 1, two of a process 9 that does not exist, and the
 * user 7, whose document is 100.
 */
trait ProcesoTables
{
    use ParametroTables;

    private const string AMS_1 = '01jfs0000000000000000000a1';

    private const string AMS_2 = '01jfs0000000000000000000a2';

    private const string AMS_4 = '01jfs0000000000000000000a4';

    private const string AMS_NEW = '01jfs0000000000000000000b1';

    private function processDatabase(bool $isMigrated = true): mysqli
    {
        $con = $this->parameterDatabase();
        foreach ([
            'CREATE TABLE calprocesos (id INT(11) NOT NULL PRIMARY KEY, nombre VARCHAR(100) NOT NULL, clasificacion VARCHAR(3) NOT NULL, prefijo VARCHAR(5) NOT NULL UNIQUE, estado VARCHAR(1) NOT NULL) CHARSET=latin1',
            'CREATE TABLE calgestiondoc (id INT(3) NOT NULL, proceso VARCHAR(3) NOT NULL, codigospid VARCHAR(20) NOT NULL) CHARSET=latin1',
            'CREATE TABLE dominios (valor_inicial VARCHAR(50) NOT NULL, valor_final VARCHAR(50) NOT NULL, descripcion_valor VARCHAR(100) NOT NULL, nombre_dominio VARCHAR(50) NOT NULL)',
            'CREATE TABLE opciones (id_opcion INT(11) NOT NULL PRIMARY KEY, modulo INT(11) NOT NULL, llave VARCHAR(200) NOT NULL)',
            'CREATE TABLE usuarios (id_usu INT(11) NOT NULL PRIMARY KEY, nom_usu VARCHAR(200) NOT NULL, cc_usu VARCHAR(20) NOT NULL,
                usu_usu VARCHAR(50) NOT NULL, id_rol INT(11) NOT NULL, est_usu CHAR(1) NOT NULL, foto_usu VARCHAR(200), correo VARCHAR(200))',
            'CREATE TABLE roles (id_rol INT(11) NOT NULL PRIMARY KEY, nom_rol VARCHAR(100) NOT NULL)',
            "INSERT INTO calprocesos VALUES (1, 'PLANEACIÓN', '1', 'PLA', 'S'), (2, 'ENTRADA', '5', 'ENT', 'S'), (4, 'ARCHIVO', '3', 'ARC', 'N')",
            "INSERT INTO calgestiondoc VALUES (1, '1', 'PLA-50001-PR-001'), (1, '9', 'XXX-50001-PR-001'), (2, '9', 'XXX-50001-PR-002')",
            "INSERT INTO dominios VALUES ('1', '1', 'PROCESOS ESTRATEGICOS', 'PROCESOS_CALIDAD'), ('3', '3', 'PROCESOS DE APOYO', 'PROCESOS_CALIDAD')",
            "INSERT INTO opciones VALUES (1961, 13, 'opciones.legacy.454')",
            "INSERT INTO usuarios VALUES (7, 'JEFE', '100', 'jefe', 1, '1', NULL, NULL)",
        ] as $sql) {
            $con->query($sql);
        }
        if ($isMigrated) {
            $con->query('ALTER TABLE calprocesos ADD COLUMN ams_id CHAR(26) CHARACTER SET ascii NULL DEFAULT NULL, ADD UNIQUE INDEX calprocesos_ams_id (ams_id)');
        }

        return $con;
    }

    /**
     * The processes as AMS sends them to take them over.
     *
     * @return list<array{id: int, name: string, classification: string, prefix: string, is_active: bool, ams_id: string}>
     */
    private static function copies(): array
    {
        return [
            ['id' => 1, 'name' => 'PLANEACIÓN', 'classification' => '1', 'prefix' => 'PLA', 'is_active' => true, 'ams_id' => self::AMS_1],
            ['id' => 2, 'name' => 'ENTRADA', 'classification' => '5', 'prefix' => 'ENT', 'is_active' => true, 'ams_id' => self::AMS_2],
            ['id' => 4, 'name' => 'ARCHIVO', 'classification' => '3', 'prefix' => 'ARC', 'is_active' => false, 'ams_id' => self::AMS_4],
        ];
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private static function process(array $changes = []): array
    {
        return [...['ams_id' => self::AMS_NEW, 'name' => 'CONTROL INTERNO', 'classification' => '1', 'prefix' => 'CIN', 'is_active' => true], ...$changes];
    }
}
