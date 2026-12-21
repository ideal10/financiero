<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionIngresos;

use Modules\Presupuesto\EjecucionIngresos\ArbolEjecucionIngresos;
use Modules\Presupuesto\EjecucionIngresos\CatalogoIngresos;
use Modules\Presupuesto\EjecucionIngresos\FilaIngresos;
use Modules\Presupuesto\EjecucionIngresos\MovimientoIngreso;
use PHPUnit\Framework\TestCase;

/**
 * El árbol de la ejecución de ingresos: rubros, desglose por CPC, mayores,
 * nivel y orden, con las reglas de la legacy que se mantienen.
 */
final class ArbolEjecucionIngresosTest extends TestCase
{
    private static function arbol(): ArbolEjecucionIngresos
    {
        $cuenta = fn (string $nombre, string $tipo = 'A'): array => ['nombre' => $nombre, 'tipo' => $tipo];

        return new ArbolEjecucionIngresos(new CatalogoIngresos(
            [
                '1' => $cuenta('Ingresos'),
                '1.1' => $cuenta('Corrientes'),
                '1.1.2' => $cuenta('Dos', 'C'),
                '1.1.10' => $cuenta('Diez', 'C'),
                '1.1.10-01' => $cuenta('Diez auxiliar', 'C'),
            ],
            ['1.2.1' => 'ICLD'],
            ['16' => ['16' => 'ADMINISTRACION CENTRAL']],
            ['72252' => 'Arrendamiento'],
            ['1.1.2|S1' => 'Superávit fiscal'],
        ));
    }

    private static function movimiento(string $columna, float $valor, string $cuenta = '1.1.2', string $cpc = '', string $clasificador = '', string $fuente = '1.2.1'): MovimientoIngreso
    {
        return new MovimientoIngreso($columna, $valor, $cuenta, '16', '1', $fuente, 'CSF', $cpc, $clasificador, '16');
    }

    /**
     * @param  list<FilaIngresos>  $filas
     * @return list<string>
     */
    private static function claves(array $filas): array
    {
        return array_map(fn (FilaIngresos $fila): string => implode(' ', array_filter([$fila->tipo, $fila->codigo, $fila->fuente, $fila->cpc, $fila->clasificador], fn (string $parte): bool => $parte !== '')), $filas);
    }

    public function test_agrupa_por_rubro_y_desglosa_el_recaudo_por_cpc(): void
    {
        ['filas' => $filas, 'total' => $total] = self::arbol()->construir([
            self::movimiento('inicial', 1000),
            self::movimiento('recaudo', 300, cpc: '72252'),
            self::movimiento('recaudo', 200, cpc: '72252'),
            self::movimiento('recaudo', 100),
        ]);

        $this->assertSame(['A 1', 'A 1.1', 'C 1.1.2 1.2.1', 'P 1.1.2 1.2.1 72252'], self::claves($filas));
        $this->assertSame(600.0, $filas[2]->valores->recaudo);
        $this->assertSame(500.0, $filas[3]->valores->recaudo);
        $this->assertSame('Arrendamiento', $filas[3]->nombreCpc);
        $this->assertSame($filas[2]->profundidad() + 1, $filas[3]->profundidad(), 'El CPC va un nivel más adentro que su rubro.');
        $this->assertSame(600.0, $total->recaudo, 'El desglose no suma dos veces.');
        $this->assertSame(600.0, $filas[0]->valores->recaudo);
        $this->assertSame('ICLD', $filas[2]->nombreFuente);
        $this->assertSame('ADMINISTRACION CENTRAL', $filas[2]->nombreSeccion);
    }

    /**
     * Regla de la legacy: los mayores suman solo los rubros que se muestran.
     */
    public function test_un_rubro_con_solo_reduccion_no_sale_ni_suma(): void
    {
        ['filas' => $filas, 'total' => $total] = self::arbol()->construir([
            self::movimiento('inicial', 1000),
            self::movimiento('reduccion', 20, fuente: '1.3.2'),
        ]);

        $this->assertSame(['A 1', 'A 1.1', 'C 1.1.2 1.2.1'], self::claves($filas));
        $this->assertSame(0.0, $filas[0]->valores->reduccion);
        $this->assertSame(0.0, $total->reduccion);
    }

    /**
     * Regla de la legacy: las filas se ordenan como texto, así 1.1.10 va antes que 1.1.2.
     */
    public function test_ordena_como_texto(): void
    {
        $filas = self::arbol()->construir([self::movimiento('inicial', 1, '1.1.2'), self::movimiento('inicial', 1, '1.1.10')])['filas'];

        $this->assertSame(['A 1', 'A 1.1', 'C 1.1.10 1.2.1', 'C 1.1.2 1.2.1'], self::claves($filas));
    }

    public function test_el_clasificador_separa_rubros_y_lleva_su_nombre(): void
    {
        $filas = self::arbol()->construir([self::movimiento('adicion', 600, clasificador: 'S1'), self::movimiento('recaudo', 50)])['filas'];

        $this->assertSame(['A 1', 'A 1.1', 'C 1.1.2 1.2.1', 'C 1.1.2 1.2.1 S1'], self::claves($filas));
        $this->assertSame('Superávit fiscal', $filas[3]->nombreClasificador);
    }

    /**
     * Regla de la legacy: el nivel cuenta las partes separadas por punto.
     */
    public function test_el_nivel_corta_por_partes_y_el_total_no_cambia(): void
    {
        $movimientos = [self::movimiento('inicial', 1000), self::movimiento('recaudo', 5, cpc: '72252')];
        $corto = self::arbol()->construir($movimientos, '2');

        $this->assertSame(['A 1', 'A 1.1'], self::claves($corto['filas']));
        $this->assertSame(self::arbol()->construir($movimientos)['total']->completos(), $corto['total']->completos());
    }

    public function test_los_mayores_son_los_prefijos_del_catalogo_hasta_el_punto_o_el_guion(): void
    {
        $this->assertSame(['1', '1.1', '1.1.10'], self::arbol()->mayores('1.1.10-01'));
        $this->assertSame(['1', '1.1'], self::arbol()->mayores('1.1.99'), 'Un prefijo que no está en el catálogo no es mayor.');
    }
}
