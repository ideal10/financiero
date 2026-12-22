<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Egreso;

use mysqli;

/**
 * What the PDFs of a payment order and a disbursement read besides the
 * tables of DisbursementTables: the RP 7, with the contract 165, and jdoe.
 */
trait PrintTables
{
    private function createPrintTables(mysqli $con): void
    {
        foreach ([
            "CREATE TABLE IF NOT EXISTS ccpetrp (consvigencia INT, vigencia VARCHAR(4), idcdp INT, contrato VARCHAR(50) NOT NULL DEFAULT '')",
            'CREATE TABLE IF NOT EXISTS ccpet_solicitud_cdp (consecutivo INT, vigencia VARCHAR(4), id_solicitud_cdp INT)',
            'CREATE TABLE IF NOT EXISTS usuarios (usu_usu VARCHAR(50), nom_usu VARCHAR(100))',
            'CREATE TABLE IF NOT EXISTS pptofirmas (id_comprobante INT, id_cargo INT, vigencia INT)',
            'CREATE TABLE IF NOT EXISTS pptoseccion_presupuestal (id_seccion_presupuestal VARCHAR(3), nombre VARCHAR(100))',
            'CREATE TABLE IF NOT EXISTS ccpet_vigenciadelgasto (codigo VARCHAR(5), nombre VARCHAR(100))',
            'CREATE TABLE IF NOT EXISTS ccpproyectospresupuesto (codigo VARCHAR(20), vigencia VARCHAR(4), nombre VARCHAR(200))',
            'ALTER TABLE configbasica ADD COLUMN estado CHAR(1) NOT NULL DEFAULT \'S\', ADD COLUMN formato_rubro INT NOT NULL DEFAULT 1',
            "INSERT INTO ccpetrp VALUES (7, '2026', 3, '165')",
            "INSERT INTO usuarios VALUES ('jdoe', 'JANE DOE')",
        ] as $sql) {
            $con->query($sql);
        }
    }
}
