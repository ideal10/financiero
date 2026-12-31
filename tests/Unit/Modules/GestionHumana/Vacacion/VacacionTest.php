<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Vacacion;

use DateTimeImmutable;
use Modules\GestionHumana\Novedad\LineaNovedad;
use Modules\GestionHumana\Vacacion\Modalidad;
use Modules\GestionHumana\Vacacion\Vacacion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class VacacionTest extends TestCase
{
    public function test_los_dias_son_los_del_calendario_con_el_primero_y_el_ultimo(): void
    {
        $vacacion = $this->vacacion('2026-12-21', '2027-01-12');

        $this->assertSame(23, $vacacion->diasCalendario());
        $this->assertSame(1, $this->vacacion('2026-12-21', '2026-12-21')->diasCalendario());
        $this->assertEquals($vacacion, Vacacion::fromRow((object) ['fecha_ini' => '2026-12-21', 'fecha_fin' => '2027-01-12', 'modalidad' => 'disfrutadas']));
    }

    #[TestWith(['2026-08-18', 16, 0])]
    #[TestWith(['2026-08-19', 17, 1])]
    #[TestWith(['2026-09-04', 33, 1])]
    #[TestWith(['2026-09-05', 34, 2])]
    #[TestWith(['2026-12-31', 151, 2])]
    public function test_los_anios_de_trabajo_salen_de_los_dias(string $hasta, int $dias, int $anios): void
    {
        $vacacion = $this->vacacion('2026-08-03', $hasta);

        $this->assertSame([$dias, $anios], [$vacacion->diasCalendario(), $vacacion->anios()]);
    }

    /** @param  array<string, int>  $dias */
    #[DataProvider('meses')]
    public function test_los_dias_de_sueldo_son_de_meses_de_30(string $desde, string $hasta, array $dias): void
    {
        $lineas = $this->vacacion($desde, $hasta)->lineas(2_040_795);

        $this->assertSame($dias, array_combine(array_map(static fn (LineaNovedad $linea): string => $linea->periodo(), $lineas), array_column($lineas, 'dias')));
        $this->assertSame(68_027.0, $lineas[0]->valorDia);
    }

    /** @return iterable<string, array{string, string, array<string, int>}>  las tres primeras se corregían a mano hasta estos días */
    public static function meses(): iterable
    {
        yield 'la 37: el 31 no se cuenta' => ['2026-12-14', '2027-01-05', ['2026-12' => 17, '2027-01' => 5]];
        yield 'la 34' => ['2026-08-10', '2026-08-31', ['2026-08' => 21]];
        yield 'la 20: febrero se completa a 30' => ['2026-02-18', '2026-03-10', ['2026-02' => 13, '2026-03' => 10]];
        yield 'febrero bisiesto' => ['2028-02-01', '2028-02-29', ['2028-02' => 30]];
        yield 'sin llegar al último de febrero' => ['2026-02-09', '2026-02-27', ['2026-02' => 19]];
        yield 'un mes completo' => ['2027-01-01', '2027-01-31', ['2027-01' => 30]];
    }

    public function test_las_compensadas_no_quitan_dias(): void
    {
        $vacacion = $this->vacacion('2026-12-14', '2027-01-05', Modalidad::Compensadas);

        $this->assertSame([], $vacacion->lineas(3_000_000));
        $this->assertStringEndsWith('No quitan días de sueldo.', $vacacion->pago());
    }

    #[TestWith(['2026-08-05', 'se pagan 3 días de vacaciones', 'no se pagan otra vez'])]
    #[TestWith(['2026-08-25', 'se pagan 23 días de vacaciones', '15 días de prima de vacaciones y la bonificación'])]
    #[TestWith(['2026-09-16', 'se pagan 45 días de vacaciones', '30 días de prima de vacaciones y dos bonificaciones'])]
    public function test_dice_lo_que_se_va_a_pagar(string $hasta, string $dias, string $prima): void
    {
        $pago = $this->vacacion('2026-08-03', $hasta)->pago();

        $this->assertStringContainsString($dias, $pago);
        $this->assertStringContainsString($prima, $pago);
    }

    private function vacacion(string $desde, string $hasta, Modalidad $modalidad = Modalidad::Disfrutadas): Vacacion
    {
        return new Vacacion(new DateTimeImmutable($desde), new DateTimeImmutable($hasta), $modalidad);
    }
}
