<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastosCpc;

use Modules\Presupuesto\EjecucionGastosCpc\ArbolGastosCpc;
use Modules\Presupuesto\EjecucionGastosCpc\CatalogoGastosCpc;
use Modules\Presupuesto\EjecucionGastosCpc\FilaGastosCpc;
use Modules\Presupuesto\EjecucionGastosCpc\MovimientoGastoCpc;
use PHPUnit\Framework\TestCase;

/**
 * El árbol de la ejecución de gastos por CPC: rubros, desglose, mayores y
 * orden, con las reglas de la legacy que se mantienen.
 */
final class ArbolGastosCpcTest extends TestCase
{
    private static function arbol(): ArbolGastosCpc
    {
        $cuenta = fn (string $nombre, string $tipo = 'A'): array => ['nombre' => $nombre, 'tipo' => $tipo];

        return new ArbolGastosCpc(new CatalogoGastosCpc(
            [
                '2' => $cuenta('Gastos'),
                '2.1' => $cuenta('Funcionamiento'),
                '2.1.2' => $cuenta('Bienes y servicios'),
                '2.1.2.02' => $cuenta('Diferentes de activos'),
                '2.1.2.02.06' => $cuenta('Comercio', 'C'),
                '2.1.10' => $cuenta('Diez', 'C'),
                '2.1.9' => $cuenta('Nueve', 'C'),
            ],
            ['1.2.1' => 'ICLD', '1.3.2' => 'SGP'],
            ['16' => ['16' => 'ADMINISTRACION CENTRAL']],
            ['62151' => 'Comercio al por menor'],
        ));
    }

    private static function movimiento(string $columna, float $valor, string $cuenta = '2.1.2.02.06', string $cpc = '', string $fuente = '1.2.1'): MovimientoGastoCpc
    {
        return new MovimientoGastoCpc($columna, $valor, $cuenta, '16', '1', $fuente, 'CSF', $cpc, '16');
    }

    /**
     * @param  list<FilaGastosCpc>  $filas
     * @return list<string>
     */
    private static function claves(array $filas): array
    {
        return array_map(fn (FilaGastosCpc $fila): string => implode(' ', array_filter([$fila->tipo, $fila->codigo, $fila->fuente, $fila->cpc], fn (string $parte): bool => $parte !== '')), $filas);
    }

    public function test_el_rubro_suma_sus_cpc_y_el_desglose_solo_lleva_la_ejecucion(): void
    {
        ['filas' => $filas, 'total' => $total] = self::arbol()->construir([
            self::movimiento('inicial', 1000),
            self::movimiento('cdp', 300, cpc: '62151'),
            self::movimiento('cdp', 100),
            self::movimiento('rp', 250, cpc: '62151'),
        ]);

        $this->assertSame(['A 2', 'A 2.1', 'A 2.1.2', 'A 2.1.2.02', 'C 2.1.2.02.06 1.2.1', 'P 2.1.2.02.06 1.2.1 62151'], self::claves($filas));
        $this->assertSame(400.0, $filas[4]->valores->cdp);
        $this->assertSame(600.0, $filas[4]->valores->saldo());
        $this->assertSame([0.0, 300.0, 250.0], [$filas[5]->valores->definitivo(), $filas[5]->valores->cdp, $filas[5]->valores->rp]);
        $this->assertSame('Comercio al por menor', $filas[5]->nombreCpc);
        $this->assertSame($filas[4]->profundidad() + 1, $filas[5]->profundidad());
        $this->assertSame(400.0, $total->cdp, 'El desglose no suma dos veces.');
        $this->assertTrue($filas[4]->esBienesYServicios());
    }

    /**
     * Reglas de la legacy: el rubro sale si su definitivo o su disponibilidad
     * no son negativos; el mayor, si su definitivo es mayor que cero. Los
     * mayores suman solo los rubros que salen.
     */
    public function test_reglas_de_visibilidad(): void
    {
        $filas = self::arbol()->construir([
            self::movimiento('reduccion', 40, '2.1.9'),
            self::movimiento('reduccion', 40, '2.1.10'),
            self::movimiento('cdp', -5, '2.1.10'),
        ])['filas'];

        $this->assertSame(['C 2.1.9 1.2.1'], self::claves($filas), 'Sale 2.1.9 (disponibilidad cero), no 2.1.10 (todo negativo) ni los mayores (definitivo negativo).');
    }

    /**
     * Regla de la legacy: las cuentas se ordenan como texto (2.1.10 va antes
     * que 2.1.9) y dentro de una cuenta, por fuente.
     */
    public function test_ordena_como_texto_y_por_fuente(): void
    {
        $filas = self::arbol()->construir([
            self::movimiento('inicial', 1, '2.1.9', fuente: '1.3.2'),
            self::movimiento('inicial', 1, '2.1.9'),
            self::movimiento('inicial', 1, '2.1.10'),
        ])['filas'];

        $this->assertSame(['A 2', 'A 2.1', 'C 2.1.10 1.2.1', 'C 2.1.9 1.2.1', 'C 2.1.9 1.3.2'], self::claves($filas));
    }

    public function test_solo_bienes_y_servicios_quita_los_mayores_de_arriba(): void
    {
        $filas = self::arbol()->construir([self::movimiento('inicial', 1000)], soloBienesYServicios: true)['filas'];

        $this->assertSame(['A 2.1.2.02', 'C 2.1.2.02.06 1.2.1'], self::claves($filas));
    }

    public function test_la_alerta_de_la_fila(): void
    {
        $filas = self::arbol()->construir([
            self::movimiento('inicial', 100),
            self::movimiento('cdp', 50, cpc: '62151'),
            self::movimiento('rp', 60, cpc: '62151'),
        ])['filas'];
        $rubro = $filas[4];
        $cpc = $filas[5];

        $this->assertTrue($rubro->alerta(), 'Más compromisos que disponibilidad.');
        $this->assertTrue($cpc->alerta());
        $this->assertFalse(self::arbol()->construir([self::movimiento('cdp', 10, cpc: '62151')])['filas'][1]->alerta(), 'El desglose no tiene saldo: un CPC sin presupuesto no va en amarillo.');
    }
}
