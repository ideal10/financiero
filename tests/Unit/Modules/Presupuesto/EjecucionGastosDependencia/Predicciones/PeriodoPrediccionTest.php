<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastosDependencia\Predicciones;

use DateTimeImmutable;
use Modules\Presupuesto\EjecucionGastosDependencia\Predicciones\PeriodoPrediccion;
use PHPUnit\Framework\TestCase;

final class PeriodoPrediccionTest extends TestCase
{
    use Registros;

    public function test_el_ultimo_mes_completo_depende_de_hoy(): void
    {
        $this->assertSame(11, PeriodoPrediccion::para('2026-12-31', new DateTimeImmutable('2026-12-21'))->ultimoMes);
        $this->assertSame(0, PeriodoPrediccion::para('2026-12-31', new DateTimeImmutable('2026-01-20'))->ultimoMes);
        $this->assertSame(12, PeriodoPrediccion::para('2025-06-30', new DateTimeImmutable('2026-12-21'))->ultimoMes);
        $this->assertSame(0, PeriodoPrediccion::para('2027-01-31', new DateTimeImmutable('2026-12-21'))->ultimoMes);
        $this->assertSame(2025, PeriodoPrediccion::para('2025-06-30', new DateTimeImmutable('2026-12-21'))->anio);
    }

    public function test_el_mes_de_un_registro_del_anio_hasta_el_ultimo_completo(): void
    {
        $periodo = new PeriodoPrediccion(2026, 4);

        $this->assertSame(4, $periodo->mesDe(self::registro('COMPROMISO', '2026-04-30', 1)));
        $this->assertNull($periodo->mesDe(self::registro('COMPROMISO', '2026-05-01', 1)));
        $this->assertNull($periodo->mesDe(self::registro('COMPROMISO', '2025-03-01', 1)));
        $this->assertSame('2026-04', $periodo->mes(4));
        $this->assertSame([5, 6, 7, 8, 9, 10, 11, 12], $periodo->mesesPorProyectar());
        $this->assertSame([], (new PeriodoPrediccion(2026, 12))->mesesPorProyectar());
    }
}
