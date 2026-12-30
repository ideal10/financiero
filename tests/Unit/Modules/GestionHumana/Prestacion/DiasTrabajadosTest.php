<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Prestacion;

use DateTimeImmutable;
use Modules\GestionHumana\Prestacion\DiasTrabajados;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class DiasTrabajadosTest extends TestCase
{
    #[TestWith(['2020-05-10', '2026-01-01', '2026-12-31', 360])]
    #[TestWith(['2026-01-01', '2026-01-01', '2026-12-31', 360])]
    #[TestWith(['2026-09-17', '2026-01-01', '2026-12-31', 104])]
    #[TestWith(['2026-12-31', '2026-01-01', '2026-12-31', 1])]
    #[TestWith(['2020-05-10', '2025-07-01', '2026-06-30', 360])]
    #[TestWith(['2025-11-28', '2025-07-01', '2026-06-30', 213])]
    #[TestWith(['2024-01-02', '2026-02-01', '2026-02-28', 30])]
    #[TestWith(['2024-01-02', '2026-02-01', '2026-02-27', 27])]
    public function test_cuenta_meses_de_treinta_dias(string $ingreso, string $comienzo, string $corte, int $dias): void
    {
        $this->assertSame($dias, DiasTrabajados::entre(new DateTimeImmutable($ingreso), new DateTimeImmutable($comienzo), new DateTimeImmutable($corte)));
    }
}
