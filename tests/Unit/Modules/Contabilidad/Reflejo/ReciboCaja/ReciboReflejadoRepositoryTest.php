<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Reflejo\ReciboCaja;

use Modules\Contabilidad\Reflejo\ReciboCaja\ReciboReflejadoRepository;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class ReciboReflejadoRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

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
