<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja;

use PHPUnit\Framework\TestCase;
use Tests\Unit\RunsMigration;
use Tests\Unit\ThrowawayDatabase;

/**
 * La migración …000178 agrega el mayor o menor valor y las cuentas sin tocar los
 * recibos que ya están, y se puede volver a correr.
 */
final class AjusteYCuentasMigrationTest extends TestCase
{
    use RunsMigration;
    use ThrowawayDatabase;

    public function test_it_keeps_the_receipts_and_can_run_twice(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE tesoreciboscaja (id_recibos float NOT NULL, valor double NOT NULL) DEFAULT CHARSET=latin1');
        $con->query('INSERT INTO tesoreciboscaja VALUES (12, 1000)');

        foreach ([1, 2] as $_) {
            $this->migrate($con, '2026_12_30_000178_add_ajuste_y_cuentas_tesoreciboscaja');
        }

        $this->assertSame([['12', '1000', '', '0', '', '']], $con->query('SELECT id_recibos, valor, ajuste_tipo, ajuste_valor, ajuste_ingreso, ajuste_cuenta FROM tesoreciboscaja')->fetch_all());
        $con->query("INSERT INTO tesoreciboscaja_cuentas (id_recibo, orden, cuenta, numero, valor) VALUES (12, 1, '111005', '123-45', 1000)");
        $this->assertSame([['1', '12']], $con->query('SELECT id, id_recibo FROM tesoreciboscaja_cuentas')->fetch_all());
    }
}
