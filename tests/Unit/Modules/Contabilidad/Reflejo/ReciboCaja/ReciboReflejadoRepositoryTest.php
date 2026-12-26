<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Reflejo\ReciboCaja;

use Modules\Contabilidad\Reflejo\ReciboCaja\ReciboReflejadoRepository;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Tesoreria\ReciboCaja\AnnulmentTables;

final class ReciboReflejadoRepositoryTest extends TestCase
{
    use AnnulmentTables;

    /**
     * Reflejar vuelve a escribir el comprobante: con los de la liquidación
     * desharía lo que se cambió en Ver.
     */
    public function test_the_taxpayer_and_the_concept_are_the_receipts(): void
    {
        $con = $this->annulmentDatabase();
        $this->insert($con, 'terceros', ['cedulanit' => '700', 'razonsocial' => 'LUIS GIL']);
        $repository = new ReciboReflejadoRepository($this->throwawayConnection());
        $read = static function (int $number) use ($repository): array {
            $receipt = $repository->find($number, '2026');

            return [$receipt?->thirdParty, $receipt?->concept];
        };

        $this->assertSame(['900', 'Arriendo'], $read(12));
        $con->query("UPDATE tesoreciboscaja SET contribuyente = '700', descripcion = '' WHERE id_recibos IN (10, 11, 12)");

        $this->assertSame(['700', 'Arriendo local'], $read(12));
        $this->assertSame(['700', 'Liquidacion Industria y Comercio avisos y tableros - 2025'], $read(11));
        $this->assertSame(['700', 'Predial Cod Catastral No 01020003'], $read(10));
        $this->assertSame('LUIS GIL', $repository->find(12, '2026')?->thirdPartyName);
    }

    public function test_the_arrows_jump_over_the_gaps_in_the_numbering(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE tesoreciboscaja (id_recibos INT NOT NULL PRIMARY KEY)');
        $con->query('INSERT INTO tesoreciboscaja (id_recibos) VALUES (1), (2), (48324), (49265)');
        $repository = new ReciboReflejadoRepository($this->throwawayConnection());

        $this->assertSame(49265, $repository->latestNumber());
        $this->assertSame([48324, null], [$repository->previousNumber(49265), $repository->nextNumber(49265)]);
        $this->assertSame([2, 49265], [$repository->previousNumber(48324), $repository->nextNumber(48324)]);
        $this->assertSame([48324, 49265], [$repository->previousNumber(49000), $repository->nextNumber(49000)]);
        $this->assertSame([null, 2], [$repository->previousNumber(1), $repository->nextNumber(1)]);
    }
}
