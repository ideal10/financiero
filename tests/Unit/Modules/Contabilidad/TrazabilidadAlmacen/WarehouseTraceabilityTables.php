<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\TrazabilidadAlmacen;

use mysqli;

/**
 * The tables the warehouse traceability reports read, with the production
 * column types (float ids and numbers, a varchar `codmov`), and helpers to
 * fill them.
 */
trait WarehouseTraceabilityTables
{
    private function createTables(mysqli $con): void
    {
        $con->query('CREATE TABLE ccpetdc (id INT NOT NULL, vigencia VARCHAR(4) NOT NULL, consvigencia SMALLINT NOT NULL, estado VARCHAR(1) NOT NULL, fecha DATE NOT NULL, tipo_mov VARCHAR(3) NOT NULL, PRIMARY KEY (id, tipo_mov, consvigencia))');
        $con->query('CREATE TABLE ccpetdc_detalle (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, consvigencia SMALLINT NOT NULL, cuenta VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, idrp INT NOT NULL, destino_compra VARCHAR(3) NOT NULL)');
        $con->query('CREATE TABLE tesoordenpago (id_orden FLOAT NOT NULL, fecha DATE NOT NULL, id_rp INT NOT NULL, valorpagar DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL DEFAULT \'\', PRIMARY KEY (id_orden, tipo_mov))');
        $con->query('CREATE TABLE almginventario (codigo FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, fecha DATE NOT NULL, tipomov INT NOT NULL, tiporeg VARCHAR(2) NOT NULL, codmov VARCHAR(6) NOT NULL, valortotal DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, consec DOUBLE NOT NULL, vigenciadoc SMALLINT NOT NULL)');
        $con->query('CREATE TABLE almginventario_det (id_det FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo FLOAT NOT NULL, solicitud INT NOT NULL, valortotal DOUBLE NOT NULL, tipomov INT NOT NULL, tiporeg VARCHAR(2) NOT NULL)');
        $con->query('CREATE TABLE almdestinocompra (codigo VARCHAR(5) NOT NULL, nombre VARCHAR(200) NOT NULL, estado VARCHAR(1) NOT NULL, PRIMARY KEY (codigo, estado))');
        $con->query("INSERT INTO almdestinocompra (codigo, nombre, estado) VALUES ('01', 'STOCK DE ALMACEN', 'S'), ('02', 'CONSUMO', 'S')");
    }

    /**
     * Purchases of the perpetual inventory: 1 (RP 10, 50 pesos), 2 (RP 10,
     * reversed by 3) and 4 (no RP, 5 pesos), all in March 2026.
     */
    private function perpetualPurchases(mysqli $con): void
    {
        $con->query('CREATE TABLE inventario_documentos (id INT PRIMARY KEY, tipo VARCHAR(30), numero INT, fecha DATE, rp INT, rp_vigencia SMALLINT, reversa_id INT)');
        $con->query('CREATE TABLE inventario_lineas (documento_id INT, costo DECIMAL(18,2))');
        $con->query("INSERT INTO inventario_documentos VALUES (1, 'compra', 1, '2026-03-20', 10, 2026, NULL), (2, 'compra', 2, '2026-03-21', 10, 2026, NULL), (3, 'compra', 3, '2026-03-22', 10, 2026, 2), (4, 'compra', 4, '2026-03-23', NULL, NULL, NULL)");
        $con->query('INSERT INTO inventario_lineas VALUES (1, 30), (1, 20), (2, 7), (3, 7), (4, 5)');
    }

    /**
     * A purchase destination filing of an RP; its budget lines link to it by
     * their `consvigencia`, which holds the filing's id.
     *
     * @param  list<array{0: string, 1: float, 2?: string}>  $lines  account, value and purchase destination (01 by default)
     */
    private function filing(mysqli $con, int $id, int $rp, string $date, array $lines, string $status = 'S', ?int $lineRp = null): void
    {
        $con->query("INSERT INTO ccpetdc (id, vigencia, consvigencia, estado, fecha, tipo_mov) VALUES ({$id}, '".substr($date, 0, 4)."', {$rp}, '{$status}', '{$date}', '201')");
        foreach ($lines as $line) {
            $statement = $con->prepare('INSERT INTO ccpetdc_detalle (consvigencia, cuenta, valor, idrp, destino_compra) VALUES (?, ?, ?, ?, ?)');
            $destination = $line[2] ?? '01';
            $idrp = $lineRp ?? $rp;
            $statement->bind_param('isdis', $id, $line[0], $line[1], $idrp, $destination);
            $statement->execute();
        }
    }

    private function paymentOrder(mysqli $con, int $id, int $rp, string $date, float $amount, string $status = 'S'): void
    {
        $con->query("INSERT INTO tesoordenpago (id_orden, fecha, id_rp, valorpagar, estado) VALUES ({$id}, '{$date}', {$rp}, {$amount}, '{$status}')");
    }

    /**
     * A warehouse entry header (tipomov 1 unless given) and, when given, its lines.
     *
     * @param  list<array{0: int, 1: float}>  $lines  RP (solicitud) and value
     */
    private function warehouseEntry(mysqli $con, int $number, string $date, string $document = '', int $year = 2026, string $registerType = '01', float $total = 0, array $lines = [], int $movement = 1): void
    {
        $con->query("INSERT INTO almginventario (fecha, tipomov, tiporeg, codmov, valortotal, estado, consec, vigenciadoc) VALUES ('{$date}', {$movement}, '{$registerType}', '{$document}', {$total}, 'S', {$number}, {$year})");
        foreach ($lines as [$rp, $amount]) {
            $con->query("INSERT INTO almginventario_det (codigo, solicitud, valortotal, tipomov, tiporeg) VALUES ({$number}, {$rp}, {$amount}, {$movement}, '{$registerType}')");
        }
    }
}
