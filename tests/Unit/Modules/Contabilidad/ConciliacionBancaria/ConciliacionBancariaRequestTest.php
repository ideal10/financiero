<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ConciliacionBancaria;

use Modules\Contabilidad\ConciliacionBancaria\ConciliacionBancariaRequest;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ConciliacionBancariaRequestTest extends TestCase
{
    public function test_it_reads_the_two_dates(): void
    {
        $criteria = ConciliacionBancariaRequest::criteria(['fechai' => ' 2026-10-01 ', 'fechaf' => '2026-10-31']);

        $this->assertSame(['2026-10-01', '2026-10-31'], [$criteria->dateFrom, $criteria->dateTo]);
    }

    public function test_both_dates_are_required(): void
    {
        $this->expectExceptionObject(new InvalidArgumentException('Debe ingresar fechas para el informe'));
        ConciliacionBancariaRequest::criteria(['fechai' => '2026-10-01']);
    }

    public function test_a_date_posted_as_an_array_counts_as_missing(): void
    {
        $this->expectExceptionObject(new InvalidArgumentException('Debe ingresar fechas para el informe'));
        ConciliacionBancariaRequest::criteria(['fechai' => ['2026-10-01'], 'fechaf' => '2026-10-31']);
    }

    public function test_the_dates_must_be_valid_y_m_d_dates(): void
    {
        $this->expectExceptionObject(new InvalidArgumentException('Las fechas no son válidas.'));
        ConciliacionBancariaRequest::criteria(['fechai' => '01/10/2026', 'fechaf' => '2026-10-31']);
    }

    public function test_an_impossible_date_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ConciliacionBancariaRequest::criteria(['fechai' => '2026-02-01', 'fechaf' => '2026-02-30']);
    }
}
