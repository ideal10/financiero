<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Liquidacion;

use Modules\GestionHumana\Liquidacion\AjustesManuales;
use Modules\GestionHumana\Liquidacion\InvalidLiquidacion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AjustesManualesTest extends TestCase
{
    private const array PAGO = [
        'type' => 'det', 'documento' => '10', 'nombre_tercero' => 'ANA', 'tipo_pago' => '01', 'nombre' => 'SUELDO PERSONAL DE NOMINA', 'total' => 3_000_000, 'valor_ibc' => 3_000_000,
        'valor_salud_empleado' => 120_000, 'valor_pension_empleado' => 120_000, 'valor_fondo' => 0, 'valor_retencion' => 10_000, 'valor_descuento' => 50_000, 'valor_total_descuentos' => 300_000, 'valor_neto' => 2_700_000,
    ];

    public function test_solo_se_toman_los_aportes_digitados_y_el_neto_se_vuelve_a_sumar(): void
    {
        $digitada = [...self::PAGO, 'valor_fondo' => '63800', 'valor_salud_empleado' => '', 'valor_neto' => 9_999_999, 'valor_retencion' => 0, 'valor_total_descuentos' => 0];

        $ajustes = AjustesManuales::aplicar([self::PAGO, ['type' => 'total']], [$digitada], false);

        $this->assertEquals([0, 63_800, 10_000, 243_800, 2_756_200], [
            $ajustes->filas[0]['valor_salud_empleado'], $ajustes->filas[0]['valor_fondo'], $ajustes->filas[0]['valor_retencion'], $ajustes->filas[0]['valor_total_descuentos'], $ajustes->filas[0]['valor_neto'],
        ]);
        $this->assertSame([
            ['10 - ANA', 'SUELDO PERSONAL DE NOMINA', 'Salud', '120,000', '0'],
            ['10 - ANA', 'SUELDO PERSONAL DE NOMINA', 'FSP', '0', '63,800'],
        ], $ajustes->cambios);
        $this->assertSame('2,756,200', $ajustes->suma('valor_neto'));
    }

    public function test_sin_digitar_nada_no_hay_cambios(): void
    {
        $this->assertSame([], AjustesManuales::aplicar([self::PAGO], [self::PAGO], false)->cambios);
    }

    public function test_los_dias_de_vacaciones_no_pagan_neto(): void
    {
        $fila = [...self::PAGO, 'nombre' => 'VACACIONES - SUELDO PERSONAL DE NOMINA'];

        $this->assertSame(0, AjustesManuales::aplicar([$fila], [$fila], false)->filas[0]['valor_neto']);
    }

    /** Guardada trae lo del empleado aparte; en ella valor_salud_empleado es cero. */
    public function test_una_planilla_guardada_suma_lo_del_empleado_y_lo_de_la_entidad(): void
    {
        $fila = [
            ...self::PAGO, 'valor_salud_empleado' => 0, 'valor_pension_empleado' => 0, 'salud_empleado' => 120_000, 'pension_empleado' => 120_000, 'fondo_empleado' => 30_000,
            'valor_arl' => 15_700, 'valor_salud_empresa' => 255_000, 'valor_pension_empresa' => 360_000, 'valor_aporte_ccf' => 120_000, 'valor_aporte_sena' => 15_000, 'valor_aporte_icbf' => 90_000, 'valor_aporte_inst' => 30_000, 'valor_aporte_esap' => 15_000,
        ];

        $ajustes = AjustesManuales::aplicar([$fila], [[...$fila, 'valor_arl' => 0, 'salud_empleado' => 5]], true);

        $this->assertEquals([885_000, 270_000, 1_155_000, 375_000, 510_000], [
            $ajustes->filas[0]['valor_neto'], $ajustes->filas[0]['valor_empleado'], $ajustes->filas[0]['resultado'], $ajustes->filas[0]['valor_total_salud'], $ajustes->filas[0]['valor_total_pension'],
        ]);
        $this->assertSame([['10 - ANA', 'SUELDO PERSONAL DE NOMINA', 'ARL', '15,700', '0']], $ajustes->cambios);
    }

    /** @return iterable<string, array{list<mixed>, string}> */
    public static function invalidas(): iterable
    {
        yield 'otro valor pagado' => [[[...self::PAGO, 'total' => 1]], 'cambiaron'];
        yield 'un pago de más' => [[self::PAGO, self::PAGO], 'cambiaron'];
        yield 'nada' => [['x'], 'cambiaron'];
        yield 'negativo' => [[[...self::PAGO, 'valor_fondo' => -1]], 'FSP de 10 - ANA'];
        yield 'texto' => [[[...self::PAGO, 'valor_salud_empleado' => 'abc']], 'Salud de 10 - ANA'];
    }

    /** @param  list<mixed>  $digitadas */
    #[DataProvider('invalidas')]
    public function test_no_se_guarda_lo_que_no_corresponde(array $digitadas, string $mensaje): void
    {
        $this->expectException(InvalidLiquidacion::class);
        $this->expectExceptionMessage($mensaje);

        AjustesManuales::aplicar([self::PAGO], $digitadas, false);
    }
}
