<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RetencionPago;

use App\Query;
use mysqli;

/**
 * Las tablas de la parametrización de las retenciones, con las columnas de
 * producción, para los procesos que las contabilizan. Los valores por defecto
 * son los de una retención de terceros activa con una línea al 100 %.
 */
trait WithholdingDefinitionTables
{
    private function createWithholdingDefinitionTables(mysqli $con): void
    {
        foreach ([
            "CREATE TABLE tesoretenciones (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(10) NOT NULL UNIQUE, nombre VARCHAR(150) NOT NULL, tipo VARCHAR(1) NOT NULL DEFAULT 'S', estado VARCHAR(1) NOT NULL DEFAULT 'S', retencion FLOAT NOT NULL DEFAULT 1, terceros VARCHAR(1) NOT NULL DEFAULT '1', iva VARCHAR(1) NOT NULL DEFAULT '0', destino VARCHAR(1) NOT NULL DEFAULT '', nomina ENUM('0','1') NOT NULL DEFAULT '0', participacion ENUM('','S','N') NOT NULL DEFAULT '')",
            "CREATE TABLE tesoretenciones_det (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(25) NOT NULL, cod_presu VARCHAR(11) NOT NULL DEFAULT '', conceptocausa VARCHAR(20) NOT NULL DEFAULT '-1', conceptoingreso VARCHAR(20) NOT NULL DEFAULT '-1', modulo VARCHAR(20) NOT NULL DEFAULT '4', tipoconce VARCHAR(20) NOT NULL DEFAULT 'RE-RI', porcentaje DOUBLE NOT NULL DEFAULT 100, estado VARCHAR(1) NOT NULL DEFAULT 'S', conceptosgr VARCHAR(20) NOT NULL DEFAULT '-1', destino VARCHAR(1) NOT NULL DEFAULT '')",
            "CREATE TABLE tesoretenciones_det_presu (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, id_retencion INT(11) NOT NULL, codigo VARCHAR(25) NOT NULL, cod_presu VARCHAR(11) NOT NULL, cuentapres VARCHAR(60) NOT NULL, vigencia VARCHAR(4) NOT NULL DEFAULT '', cuenta_clasificadora VARCHAR(50) NOT NULL DEFAULT '', fuente VARCHAR(30) NOT NULL DEFAULT '', seccion VARCHAR(2) NOT NULL DEFAULT '')",
            'CREATE TABLE IF NOT EXISTS cuentasingresosccpetseleccionadas (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(100) NOT NULL)',
            'CREATE TABLE IF NOT EXISTS ccpetprogramarclasificadores (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(30) NOT NULL, clasificadores VARCHAR(100) NOT NULL)',
        ] as $sql) {
            $con->query($sql);
        }
    }

    /**
     * Una retención con sus líneas. Las que llevan cuenta guardan su parte presupuestal.
     *
     * @param  list<array{income?: string, causation?: string, sgr?: string, percentage?: float, destination?: string, account?: string, source?: string}>  $lines
     */
    private function defineWithholding(mysqli $con, int $id, string $code, string $name, array $lines, string $thirdParties = '1', string $type = 'S', string $status = 'S'): void
    {
        Query::execute($con, 'INSERT INTO tesoretenciones (id, codigo, nombre, tipo, estado, terceros) VALUES (?, ?, ?, ?, ?, ?)', [(string) $id, $code, $name, $type, $status, $thirdParties]);
        foreach ($lines as $index => $line) {
            $budget = $id.'0'.$index;
            Query::execute(
                $con,
                'INSERT INTO tesoretenciones_det (codigo, cod_presu, conceptocausa, conceptoingreso, conceptosgr, porcentaje, destino) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$code, $budget, $line['causation'] ?? '-1', $line['income'] ?? '-1', $line['sgr'] ?? '-1', (string) ($line['percentage'] ?? 100), $line['destination'] ?? ''],
            );
            if (isset($line['account'])) {
                Query::execute(
                    $con,
                    "INSERT INTO tesoretenciones_det_presu (id_retencion, codigo, cod_presu, cuentapres, fuente, seccion) VALUES (?, ?, ?, ?, ?, '16')",
                    [(string) $con->insert_id, $code, $budget, $line['account'], $line['source'] ?? ''],
                );
            }
        }
    }

    /**
     * Una cuenta de un concepto de tesorería (módulo 4).
     */
    private function withholdingAccount(mysqli $con, string $type, string $concept, string $account, bool $isDebit, string $startsOn = '2022-01-01', string $costCenter = '01', string $status = 'S'): void
    {
        Query::execute(
            $con,
            "INSERT INTO conceptoscontables_det (codigo, tipo, tipocuenta, cuenta, cc, debito, credito, estado, modulo, fechainicial, asociado_a, destino_compra)
             VALUES (?, ?, 'N', ?, ?, ?, ?, ?, '4', ?, '', '')",
            [$concept, $type, $account, $costCenter, $isDebit ? 'S' : 'N', $isDebit ? 'N' : 'S', $status, $startsOn],
        );
    }
}
