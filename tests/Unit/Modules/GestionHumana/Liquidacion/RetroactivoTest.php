<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Liquidacion;

use Modules\GestionHumana\Liquidacion\InvalidLiquidacion;
use Modules\GestionHumana\Liquidacion\Retroactivo;
use Modules\GestionHumana\ParametrosNomina\ParametrosNomina;
use PHPUnit\Framework\TestCase;

/** Con los salarios de 2025 y 2026 de la entidad. */
final class RetroactivoTest extends TestCase
{
    private const array VALORES = ['alimentacion' => 105_857.0, 'base_alimentacion' => 2_968_261.0, 'transporte' => 249_095.0, 'base_transporte' => 3_501_810.0];

    public function test_el_sueldo_sube_por_los_dias_trabajados(): void
    {
        $retroactivo = new Retroactivo(1_907_285, 2_040_795, 30);

        $this->assertEquals([133_510, 89_007, 0], [$retroactivo->sueldo(30), $retroactivo->sueldo(20), $retroactivo->sueldo(0)]);
    }

    public function test_sin_aumento_no_hay_retroactivo(): void
    {
        $this->assertEquals(0, new Retroactivo(2_248_135, 2_248_135, 30)->sueldo(27));
        $this->assertEquals(0, new Retroactivo(2_405_504, 2_248_135, 30)->sueldo(30));
        $this->assertEquals(0, new Retroactivo(0, 2_248_135, 30)->sueldo(30));
        $this->assertEquals(0, new Retroactivo(2_248_135, 2_405_504, 0)->sueldo(30));
    }

    public function test_los_auxilios_descuentan_lo_que_ya_se_pago(): void
    {
        $retroactivo = new Retroactivo(1_907_285, 2_040_795, 30);

        $this->assertEquals([6_926, 49_095], [$retroactivo->auxilio('04', self::VALORES, 30, 98_931), $retroactivo->auxilio('05', self::VALORES, 30, 200_000)]);
        $this->assertEquals(0, $retroactivo->auxilio('05', self::VALORES, 30, 249_095));
        $this->assertEquals(0, $retroactivo->auxilio('05', self::VALORES, 30, 249_094), 'Un peso es redondeo.');
        $this->assertEquals(0, $retroactivo->auxilio('05', self::VALORES, 30, 300_000));
    }

    /** Antes se comparaba con dos salarios mínimos y, al pasar, se pagaba otra vez todo el auxilio. */
    public function test_cada_auxilio_tiene_su_tope(): void
    {
        $retroactivo = new Retroactivo(3_151_940, 3_372_576, 30);

        $this->assertEquals([0, 249_095], [$retroactivo->auxilio('04', self::VALORES, 30, 98_931), $retroactivo->auxilio('05', self::VALORES, 30, 0)]);
    }

    public function test_la_incapacidad_sube_en_la_proporcion_del_salario(): void
    {
        $retroactivo = new Retroactivo(2_248_135, 2_405_504, 30);

        $this->assertEquals([157_369, 66_448], [$retroactivo->incapacidad(2_248_135, 2_248_135), $retroactivo->incapacidad(949_262, 2_248_135)]);
        $this->assertEquals(0, $retroactivo->incapacidad(949_262, 0));
    }

    public function test_cada_pago_usa_la_variable_de_parametros(): void
    {
        $fila = (object) ['salario_retroactivo' => '45', 'sub_alimentacion_retroactivo' => '50', 'aux_transporte_retroactivo' => '51', 'aprueba' => ''];
        foreach (ParametrosNomina::CAMPOS as [$columna]) {
            $fila->{$columna} ??= '';
        }
        $this->assertSame(['01' => '45', '04' => '50', '05' => '51'], Retroactivo::variables(ParametrosNomina::fromRow($fila)));

        $fila->aux_transporte_retroactivo = '0';
        $this->expectExceptionObject(InvalidLiquidacion::sinVariable('Retroactivo de transporte'));
        Retroactivo::variables(ParametrosNomina::fromRow($fila));
    }
}
