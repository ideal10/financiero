<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\LiquidacionPresupuesto;

use Modules\Presupuesto\LiquidacionPresupuesto\ArbolInversion;
use PHPUnit\Framework\TestCase;

/**
 * El árbol de la inversión de la liquidación, como el de la ejecución
 * presupuestal por dependencia.
 */
final class ArbolInversionTest extends TestCase
{
    private static function arbol(bool $conSubprograma = true): ArbolInversion
    {
        return new ArbolInversion(
            ['17' => 'AGRICULTURA', '24' => 'TRANSPORTE'],
            ['1702' => ['nombre' => 'INCLUSIÓN PRODUCTIVA', 'subprograma' => '1100', 'nombre_subprograma' => 'DESARROLLO RURAL'], '2402' => ['nombre' => 'VÍAS', 'subprograma' => '1500', 'nombre_subprograma' => 'RED VIAL']],
            ['1702010' => 'SERVICIO DE APOYO', '2402013' => 'VÍA MEJORADA'],
            ['170201000' => 'PRODUCTORES APOYADOS', '170201001' => 'ASOCIACIONES APOYADAS', '240201300' => 'KILÓMETROS'],
            $conSubprograma,
        );
    }

    /**
     * @return array{indicador: string, rubro: string, nombre: string, valor: float}
     */
    private static function rubro(string $indicador, string $rubro, float $valor): array
    {
        return ['indicador' => $indicador, 'rubro' => $rubro, 'nombre' => 'Proyecto '.$rubro, 'valor' => $valor];
    }

    public function test_los_niveles_con_los_codigos_del_reporte_por_dependencia(): void
    {
        $this->assertSame([
            ['17', 'Sector: AGRICULTURA'],
            ['17.02', 'Programa: INCLUSIÓN PRODUCTIVA'],
            ['17.02.1100', 'Subprograma: DESARROLLO RURAL'],
            ['17.02.1100.010', 'Producto: SERVICIO DE APOYO'],
            ['17.02.1100.010.00', 'Indicador: PRODUCTORES APOYADOS'],
        ], self::arbol()->niveles('170201000'));
    }

    public function test_sin_el_parametro_del_subprograma_no_va_ese_nivel_ni_su_tramo(): void
    {
        $this->assertSame(
            ['17', '17.02', '17.02.010', '17.02.010.00'],
            array_column(self::arbol(conSubprograma: false)->niveles('170201000'), 0),
        );
    }

    public function test_un_indicador_fuera_del_catalogo_sale_sin_nombres_y_uno_vacio_sin_niveles(): void
    {
        $this->assertSame([['99', 'Sector:'], ['99.01', 'Programa:'], ['99.01.001', 'Producto:'], ['99.01.001.00', 'Indicador:']], self::arbol()->niveles('990100100'));
        $this->assertSame([], self::arbol()->niveles(''));
    }

    public function test_cada_nivel_suma_sus_rubros_y_va_en_el_orden_del_indicador(): void
    {
        $filas = self::arbol()->filas([
            self::rubro('240201300', 'B', 50),
            self::rubro('170201000', 'A1', 100),
            self::rubro('170201001', 'A2', 30),
            self::rubro('170201000', 'A3', 20),
            self::rubro('', 'SIN', 5),
        ]);

        $this->assertSame([
            ['rubro', 'SIN', 5.0],
            ['agrupacion', '17', 150.0],
            ['agrupacion', '17.02', 150.0],
            ['agrupacion', '17.02.1100', 150.0],
            ['agrupacion', '17.02.1100.010', 150.0],
            ['agrupacion', '17.02.1100.010.00', 120.0],
            ['rubro', 'A1', 100.0],
            ['rubro', 'A3', 20.0],
            ['agrupacion', '17.02.1100.010.01', 30.0],
            ['rubro', 'A2', 30.0],
            ['agrupacion', '24', 50.0],
            ['agrupacion', '24.02', 50.0],
            ['agrupacion', '24.02.1500', 50.0],
            ['agrupacion', '24.02.1500.013', 50.0],
            ['agrupacion', '24.02.1500.013.00', 50.0],
            ['rubro', 'B', 50.0],
        ], array_map(fn (array $fila): array => [$fila['tipo'], $fila['rubro'], $fila['valor']], $filas));
        $this->assertSame([0, 0, 1, 2, 3, 4, 5, 5, 4, 5], array_column(array_slice($filas, 0, 10), 'profundidad'), 'El sector va en 0, cada nivel uno más y el rubro bajo el último; el rubro sin indicador, en 0.');
    }
}
