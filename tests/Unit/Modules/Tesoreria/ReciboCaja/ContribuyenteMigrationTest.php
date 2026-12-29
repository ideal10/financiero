<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja;

use PHPUnit\Framework\TestCase;
use Tests\Unit\RunsMigration;
use Tests\Unit\ThrowawayDatabase;

/**
 * La migración …000121 agrega `contribuyente` y alarga el concepto sin tocar los
 * recibos que ya están, y se puede volver a correr.
 */
final class ContribuyenteMigrationTest extends TestCase
{
    use RunsMigration;
    use ThrowawayDatabase;

    public function test_it_keeps_the_receipts_and_can_run_twice(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE tesoreciboscaja (id_recibos float NOT NULL, descripcion varchar(100) NOT NULL) DEFAULT CHARSET=latin1');
        $con->query("INSERT INTO tesoreciboscaja VALUES (12, 'Año 2026')");

        $this->migrate($con, '2026_12_25_000121_add_contribuyente_tesoreciboscaja');
        $this->migrate($con, '2026_12_25_000121_add_contribuyente_tesoreciboscaja');

        $con->query("INSERT INTO tesoreciboscaja (id_recibos, descripcion) VALUES (13, '".str_repeat('x', 500)."')");
        $this->assertSame([['12', 'Año 2026', ''], ['13', str_repeat('x', 500), '']], $con->query('SELECT * FROM tesoreciboscaja ORDER BY id_recibos')->fetch_all());
    }
}
