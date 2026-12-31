<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Incapacidad;

use DateTimeImmutable;
use Modules\GestionHumana\Incapacidad\CalculadoraIncapacidad;
use Modules\GestionHumana\Novedad\InvalidNovedad;
use Modules\GestionHumana\Incapacidad\Licencia;
use Modules\GestionHumana\VariablesGenerales\SinVariablesGenerales;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CalculadoraIncapacidadTest extends TestCase
{
    public function test_la_general_paga_dos_dias_completos_dos_tercios_hasta_el_90_y_despues_la_mitad(): void
    {
        // Del 1 de enero al 9 de abril de 2026: 99 días; el 90 es el 31 de marzo. Los meses son de 30.
        $filas = $this->calcular(Licencia::EnfermedadGeneral, 9_000_000, '2026-01-01', '2026-04-09');

        $this->assertSame([[1, 2, 100.0, 300_000.0], [1, 28, 66.67, 200_000.0], [2, 30, 66.67, 200_000.0], [3, 30, 66.67, 200_000.0], [4, 9, 50.0, 150_000.0]], $this->resumen($filas));
        $this->assertSame(1_350_000.0, $filas[4]['valor_total']);
    }

    /** Antes una prórroga volvía a empezar en el día 1 y nunca bajaba a la mitad. */
    public function test_la_prorroga_sigue_la_cuenta_de_la_anterior(): void
    {
        $filas = $this->calcular(Licencia::EnfermedadGeneral, 9_000_000, '2026-03-01', '2026-03-10', 85);

        $this->assertSame([[3, 5, 66.67, 200_000.0], [3, 5, 50.0, 150_000.0]], $this->resumen($filas));
    }

    /** La incapacidad 3: antes pagaba 49.961 el día, menos que el mínimo de 58.364. */
    public function test_el_dia_no_vale_menos_que_el_del_salario_minimo(): void
    {
        $filas = $this->calcular(Licencia::EnfermedadGeneral, 2_248_135, '2026-02-06', '2026-02-26');

        $this->assertSame([[2, 2, 100.0, 74_938.0], [2, 19, 66.67, 58_364.0]], $this->resumen($filas));
        $this->assertSame([false, true], array_column($filas, 'minimo'));
        $this->assertSame(58_364.0, $this->calcular(Licencia::EnfermedadGeneral, 1_750_905, '2026-02-06', '2026-02-10')[1]['valor_dia']);
    }

    /** Quien gana menos del mínimo recibe su salario, no más. */
    public function test_el_piso_no_pasa_del_salario_del_empleado(): void
    {
        $this->assertSame(40_000.0, $this->calcular(Licencia::EnfermedadGeneral, 1_200_000, '2026-02-01', '2026-02-05')[1]['valor_dia']);
    }

    public function test_cada_anio_usa_su_minimo_y_queda_aparte(): void
    {
        $filas = $this->calcular(Licencia::EnfermedadGeneral, 1_800_000, '2025-12-30', '2026-01-03');

        $this->assertSame([[12, 1, 100.0, 60_000.0], [1, 3, 66.67, 58_364.0]], $this->resumen($filas));
        $this->assertSame([2025, 2026], array_column($filas, 'vigencia'));
    }

    #[DataProvider('fijas')]
    public function test_las_demas_pagan_lo_mismo_todos_los_dias(Licencia $licencia, float $porcentaje): void
    {
        $this->assertSame([[2, 30, $porcentaje, 1_000 * $porcentaje]], $this->resumen($this->calcular($licencia, 3_000_000, '2026-02-01', '2026-02-28')));
    }

    /**
     * La laboral y la licencia remunerada bajaban a dos tercios desde el tercer día.
     *
     * @return iterable<string, array{Licencia, float}>
     */
    public static function fijas(): iterable
    {
        yield 'enfermedad laboral' => [Licencia::EnfermedadLaboral, 100.0];
        yield 'accidente laboral' => [Licencia::AccidenteLaboral, 100.0];
        yield 'remunerada' => [Licencia::Remunerada, 100.0];
        yield 'maternidad' => [Licencia::Maternidad, 100.0];
        yield 'paternidad' => [Licencia::Paternidad, 100.0];
        yield 'no remunerada' => [Licencia::NoRemunerada, 0.0];
    }

    public function test_sin_el_minimo_del_anio_no_calcula_la_general_pero_si_las_demas(): void
    {
        $this->assertCount(1, $this->calcular(Licencia::Maternidad, 3_000_000, '2027-01-01', '2027-01-10'));

        $this->expectException(SinVariablesGenerales::class);
        $this->calcular(Licencia::EnfermedadGeneral, 3_000_000, '2027-01-01', '2027-01-10');
    }

    /** Queda la incapacidad, sin quitar días de sueldo. */
    public function test_el_31_solo_queda_en_cero(): void
    {
        $this->assertSame([[8, 0, 100.0, 100_000.0]], $this->resumen($this->calcular(Licencia::Remunerada, 3_000_000, '2026-08-31', '2026-08-31')));
    }

    public function test_no_acepta_fechas_al_reves(): void
    {
        $this->expectException(InvalidNovedad::class);
        $this->calcular(Licencia::Maternidad, 3_000_000, '2026-02-02', '2026-02-01');
    }

    /** @return list<array<string, mixed>> */
    private function calcular(Licencia $licencia, float $salario, string $desde, string $hasta, int $previos = 0): array
    {
        return (new CalculadoraIncapacidad([2025 => 1_423_500.0, 2026 => 1_750_905.0]))->calcular($licencia, $salario, new DateTimeImmutable($desde), new DateTimeImmutable($hasta), $previos);
    }

    /**
     * @param  list<array<string, mixed>>  $filas
     * @return list<array{int, int, float, float}>
     */
    private function resumen(array $filas): array
    {
        return array_map(static fn (array $fila): array => [$fila['mes'], $fila['dias'], $fila['porcentaje'], $fila['valor_dia']], $filas);
    }
}
