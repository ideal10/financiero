<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Egreso;

use Illuminate\Database\Connection;
use mysqli;

/**
 * Las tablas con lo que cada egreso pagó y retuvo por rubro, como las crea la
 * migración …000130. Las usan los egresos y las pruebas de los reportes que
 * suman lo pagado (PagosSql).
 */
trait PagoTables
{
    private function createPagoTables(mysqli $con): void
    {
        $con->query('CREATE TABLE IF NOT EXISTS tesoegresos_det (id_egreso INT NOT NULL, id_orden_det INT NOT NULL, id_orden INT NOT NULL, valor_bruto DECIMAL(20,2) NOT NULL DEFAULT 0, valor_retencion DECIMAL(20,2) NOT NULL DEFAULT 0, valor_neto DECIMAL(20,2) NOT NULL DEFAULT 0, PRIMARY KEY (id_egreso, id_orden_det), KEY (id_orden))');
        $con->query('CREATE TABLE IF NOT EXISTS tesoegresos_retenciones (id_egreso INT NOT NULL, id_orden_det INT NOT NULL, id_retencion VARCHAR(4) NOT NULL, valor DECIMAL(20,2) NOT NULL DEFAULT 0, PRIMARY KEY (id_egreso, id_orden_det, id_retencion))');
    }

    /** Deja un egreso ya guardado como un pago parcial: la misma parte de cada rubro de su orden. */
    private function pagoParcial(Connection $db, int $payment, int $order, float $part): void
    {
        foreach ($db->table('tesoordenpago_det')->where('id_orden', $order)->get(['id_det', 'valor']) as $line) {
            $db->table('tesoegresos_det')->insert(['id_egreso' => $payment, 'id_orden_det' => $line->id_det, 'id_orden' => $order, 'valor_bruto' => $line->valor * $part, 'valor_neto' => $line->valor * $part]);
        }
    }
}
