<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\DocumentosCalidad;

use mysqli;
use Tests\Unit\Modules\Mipg\ParametroTables;

/**
 * A throwaway database with three quality documents: a policy with its row
 * in `callistadoc`, and two that were saved without theirs and point to the
 * one of the policy.
 */
trait DocumentoCalidadTables
{
    use ParametroTables;

    private function qualityDatabase(): mysqli
    {
        $con = $this->parameterDatabase();
        foreach ([
            'CREATE TABLE configbasica (depto VARCHAR(5) NOT NULL, mnpio VARCHAR(5) NOT NULL)',
            'CREATE TABLE caldocumentos (id INT(11) NOT NULL PRIMARY KEY, nombre VARCHAR(100) NOT NULL, prefijo VARCHAR(5) NOT NULL, estado VARCHAR(1) NOT NULL, fijo VARCHAR(1) NOT NULL) CHARSET=latin1',
            'CREATE TABLE dominios (valor_inicial VARCHAR(50), valor_final VARCHAR(50), descripcion_valor VARCHAR(100), nombre_dominio VARCHAR(50), tipo VARCHAR(2)) CHARSET=latin1',
            'CREATE TABLE calgestiondoc (id INT(3) NOT NULL, proceso VARCHAR(3) NOT NULL, documento VARCHAR(3) NOT NULL, politicas VARCHAR(3), codigospid VARCHAR(20) NOT NULL, codigoalt VARCHAR(50), titulo VARCHAR(100) NOT NULL, idarchivo VARCHAR(10) NOT NULL, estado VARCHAR(3) NOT NULL) CHARSET=latin1',
            'CREATE TABLE callistadoc (id VARCHAR(3) NOT NULL PRIMARY KEY, codigospid VARCHAR(20) NOT NULL, version VARCHAR(10) NOT NULL, versionant VARCHAR(10) NOT NULL, fechaprov DATE NOT NULL, idresponsable VARCHAR(20) NOT NULL, nomarchivo VARCHAR(40) NOT NULL, estado VARCHAR(3) NOT NULL, fechamejora DATE, cambios MEDIUMTEXT, mejocam TINYINT(1)) CHARSET=latin1',
            "INSERT INTO configbasica VALUES ('50', '223')",
            "INSERT INTO caldocumentos VALUES (1, 'POLITICA', 'PO', 'S', 'S'), (4, 'PROCEDIMIENTO', 'PR', 'N', '')",
            "INSERT INTO dominios VALUES ('2', NULL, 'POLÍTICA DE RIESGO', 'TIPOS_DE_POLITICAS', 'S'), ('10', NULL, 'OTRA', 'TIPOS_DE_POLITICAS', 'N'), ('1', '1', 'ESTRATEGICOS', 'PROCESOS_CALIDAD', 'S')",
            "INSERT INTO calgestiondoc VALUES (1, '2', '1', '2', 'GFI-50223-PO-001', 'A-1', 'POLÍTICA', '10', 'S'), (7, '2', '4', '', 'GFI-50223-PR-007', NULL, 'PRESUPUESTO', '10', 'N'), (8, '18', '4', '', 'XXX-50223-PR-008', '', 'SIN ARCHIVO', '10', 'S')",
            "INSERT INTO callistadoc VALUES ('10', 'GFI-50223-PO-001', '1.2', '1.1', '2024-05-06', '100', 'GFI-50223-PO-001.pdf', 'N', '2024-06-01', 'GFI-50223-PO-001.txt', 1)",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }
}
