<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ImpuestoPredial\Acuerdos;

use Modules\Tesoreria\ImpuestoPredial\Acuerdos\NumeracionAbonos;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/** Through the endpoint, in Tests\Unit\Http\AmsWriteEndpointsTest. */
final class NumeracionAbonosTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_two_payments_at_once_never_take_the_same_number(): void
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $con->query('CREATE TABLE tesoabono (id_abono INT NOT NULL)');
        $voucher = "INSERT INTO comprobante_cab (tipo_comp, numerotipo, fecha, estado) VALUES (34, %d, '2026-12-30', '1')";
        $con->query(sprintf($voucher, 12));
        $con->query(sprintf($voucher, 13));

        $other = $this->secondConnection();
        $other->begin_transaction();
        $this->assertSame(14, (new NumeracionAbonos($other))->numberFor(12));
        $other->query(sprintf($voucher, 14));
        $this->commitShortly($other);

        $con->begin_transaction();
        $this->assertSame(15, (new NumeracionAbonos($con))->numberFor(13), 'It waits for the other one.');
        $con->rollback();
    }
}
