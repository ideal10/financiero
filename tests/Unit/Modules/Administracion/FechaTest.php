<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion;

use Modules\Administracion\Fecha;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class FechaTest extends TestCase
{
    #[TestWith(['2026-02-28', true])]
    #[TestWith(['2026-02-30', false])]
    #[TestWith(['28/02/2026', false])]
    #[TestWith(['', false])]
    public function test_only_a_day_that_exists_is_valid(string $date, bool $isValid): void
    {
        $this->assertSame($isValid, Fecha::isValid($date));
    }
}
