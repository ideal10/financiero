<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ReportePac;

use DateTimeImmutable;
use Modules\Presupuesto\ReportePac\FilaPac;
use Modules\Presupuesto\ReportePac\FiltrosReportePac;
use Modules\Presupuesto\ReportePac\ProyeccionPac;
use Modules\Presupuesto\ReportePac\ReportePac;
use PHPUnit\Framework\TestCase;

/**
 * La proyección del año: el recaudo crece 100 al mes más 50 si cierra
 * trimestre, y el pago baja 100 al mes desde 900.
 */
final class ProyeccionPacTest extends TestCase
{
    private function proyeccion(string $inicial, string $final, string $hoy): ProyeccionPac
    {
        $recaudos = $pagos = [];
        foreach (range((int) substr($inicial, 5, 2), (int) substr($final, 5, 2)) as $mes) {
            $clave = sprintf('2025-%02d', $mes);
            $recaudos[$clave] = 100.0 * $mes + ($mes % 3 === 0 ? 50 : 0);
            $pagos[$clave] = 1000.0 - 100 * $mes;
        }

        return ProyeccionPac::de(new ReportePac(new FiltrosReportePac($inicial, $final), [new FilaPac('1.2.1', 'ICLD', $recaudos, $pagos)]), new DateTimeImmutable($hoy));
    }

    public function test_proyecta_los_meses_que_faltan_sin_valores_negativos(): void
    {
        $proyeccion = $this->proyeccion('2025-01-01', '2025-08-31', '2025-09-10');

        $this->assertSame('2025', $proyeccion->anio);
        $this->assertCount(12, $proyeccion->meses);
        $this->assertSame(['nombre' => 'Agosto', 'recaudo' => 800.0, 'pago' => 200.0, 'proyectado' => false], $proyeccion->meses[7]);
        $this->assertEqualsWithDelta(950.0, $proyeccion->meses[8]['recaudo'], 0.02, 'Septiembre cierra trimestre.');
        $this->assertEqualsWithDelta(1000.0, $proyeccion->meses[9]['recaudo'], 0.02);
        $this->assertSame(0.0, $proyeccion->meses[11]['pago'], 'La tendencia da negativo.');
        $this->assertTrue($proyeccion->meses[11]['proyectado']);
        $this->assertSame('', $proyeccion->aviso);
    }

    public function test_un_mes_incompleto_se_proyecta(): void
    {
        $this->assertCount(7, self::reales($this->proyeccion('2025-01-01', '2025-08-20', '2025-12-10')), 'El rango corta agosto.');
        $this->assertCount(7, self::reales($this->proyeccion('2025-01-01', '2025-08-31', '2025-08-10')), 'Agosto está en curso.');
        $this->assertSame('Marzo', $this->proyeccion('2025-02-15', '2025-08-31', '2025-12-10')->meses[0]['nombre'], 'El rango empieza con febrero cortado.');
    }

    public function test_los_meses_anteriores_al_rango_no_cuentan_en_cero(): void
    {
        $this->assertEqualsWithDelta(1000.0, $this->proyeccion('2025-04-01', '2025-09-30', '2025-12-10')->meses[6]['recaudo'], 0.02);
    }

    public function test_un_anio_completo_no_se_proyecta(): void
    {
        $proyeccion = $this->proyeccion('2025-01-01', '2025-12-31', '2026-03-01');

        $this->assertCount(12, self::reales($proyeccion));
        $this->assertStringContainsString('completo', $proyeccion->aviso);
    }

    public function test_con_menos_de_cuatro_meses_no_proyecta(): void
    {
        $proyeccion = $this->proyeccion('2025-01-01', '2025-03-31', '2025-12-10');

        $this->assertCount(3, $proyeccion->meses);
        $this->assertStringContainsString('cuatro meses', $proyeccion->aviso);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function reales(ProyeccionPac $proyeccion): array
    {
        return array_values(array_filter($proyeccion->meses, fn (array $mes): bool => ! $mes['proyectado']));
    }
}
