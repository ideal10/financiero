<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Tablero;

use Modules\Presupuesto\ConsolidadoRp\FilaConsolidadoRp;
use Modules\Presupuesto\EjecucionGastos\CatalogoEjecucion;
use Modules\Presupuesto\EjecucionGastos\Movimiento;
use Modules\Presupuesto\EjecucionIngresos\MovimientoIngreso;
use Modules\Presupuesto\Tablero\AlertasTablero;
use Modules\Presupuesto\Tablero\FiltrosTablero;
use Modules\Presupuesto\Tablero\TablasTablero;
use Modules\Presupuesto\Tablero\Tablero;
use PHPUnit\Framework\TestCase;

final class TablasTableroTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $datos  los argumentos de Tablero que cambian
     */
    private static function tablero(array $datos = []): Tablero
    {
        return new Tablero(...$datos + [
            'filtros' => FiltrosTablero::desde(['fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-06-30']),
            'gastos' => [],
            'ingresos' => [],
            'mensual' => [],
            'rps' => [],
            'cdps' => [],
            'pagosSinRp' => ['cantidad' => 0, 'valor' => 0.0],
            'catalogo' => new CatalogoEjecucion(
                ['2.1.2.02.02' => ['nombre' => 'Servicios', 'tipo' => 'A'], '2.1.2.02.02.008' => ['nombre' => 'Servicios a empresas', 'tipo' => 'C']],
                proyectos: ['B1' => ['nombre' => 'Parque', 'subprogramas' => []]],
            ),
            'dependencias' => ['16' => 'Alcaldía'],
            'fuentes' => ['1.2.1' => 'ICLD'],
            'cuentasIngreso' => ['1.1.01.02.200' => 'Industria y comercio'],
            'vigenciasGasto' => ['1' => 'Vigencia actual', '2' => 'Reservas'],
        ]);
    }

    private static function funcionamiento(string $columna, float $valor, string $cuenta = '2.1.2.02.02.008', string $vigencia = '1'): Movimiento
    {
        return Movimiento::funcionamiento($columna, $valor, $cuenta, '1.2.1', '16', $vigencia, 'CSF');
    }

    private static function inversion(string $columna, float $valor, string $medio = 'CSF'): Movimiento
    {
        return Movimiento::inversion($columna, $valor, '450100200', 'B1', '1.2.1', '16', '1', $medio);
    }

    private static function ingreso(string $columna, float $valor, string $cuenta): MovimientoIngreso
    {
        return new MovimientoIngreso($columna, $valor, $cuenta, '16', '1', '1.2.1', 'CSF');
    }

    private static function compromiso(string $rp, string $documento, float $compromiso, float $obligacion = 0.0, float $pago = 0.0): FilaConsolidadoRp
    {
        return new FilaConsolidadoRp($rp, '2026', '1', '2026-02-01', '2.1', '', $documento, $documento === '9' ? '' : 'ACME', 'Objeto', '', $compromiso, $compromiso, $obligacion, $pago);
    }

    public function test_cada_mes_es_la_diferencia_con_lo_acumulado_y_puede_ser_negativa(): void
    {
        $mes = static fn (string $nombre, float $valor): array => ['mes' => $nombre, 'recaudo' => $valor, 'disponibilidades' => $valor, 'compromisos' => $valor, 'obligado' => $valor, 'pagos' => $valor];
        $meses = (new TablasTablero(self::tablero(['mensual' => [$mes('Enero', 100.1), $mes('Febrero', 300.3), $mes('Marzo', 250.3)]])))->meses();

        $this->assertSame([100.1, 200.2, -50.0], array_column($meses, 'compromisos'));
        $this->assertSame(['Enero', 'Febrero', 'Marzo'], array_column($meses, 'mes'));
    }

    public function test_el_recaudo_por_concepto_con_el_del_anio_anterior(): void
    {
        $tablas = new TablasTablero(self::tablero([
            'ingresos' => [self::ingreso('inicial', 500, '1.1.01.02.200.01'), self::ingreso('recaudo', 200, '1.1.01.02.200.01'), self::ingreso('recaudo', 50, '1.1.01.02.200.02-01')],
            'ingresosAnterior' => [self::ingreso('recaudo', 300, '1.1.01.02.200.01'), self::ingreso('inicial', 900, '1.1.01.02.200.01'), self::ingreso('recaudo', 10, '1.2.05'), self::ingreso('inicial', 7, '1.3')],
        ]));

        // 1.3 solo tiene presupuesto del año anterior: no dice nada de este.
        $this->assertSame([
            ['codigo' => '1.1.01.02.200', 'nombre' => 'Industria y comercio', 'presupuesto' => 500.0, 'recaudo' => 250.0, 'anterior' => 300.0],
            ['codigo' => '1.2.05', 'nombre' => '', 'presupuesto' => 0.0, 'recaudo' => 0.0, 'anterior' => 10.0],
        ], $tablas->ingresos());
    }

    public function test_los_conceptos_de_gasto_van_sin_inversion_y_las_vigencias_con_todo(): void
    {
        $tablas = new TablasTablero(self::tablero(['gastos' => [
            self::funcionamiento('inicial', 100), self::funcionamiento('cdp', 80), self::funcionamiento('rp', 70), self::funcionamiento('cxp', 60), self::funcionamiento('egreso', 50),
            self::funcionamiento('adicion', 30, '2.1.2.02.02.006', '2'), self::inversion('inicial', 1000),
        ]]));

        $this->assertSame([['codigo' => '2.1.2.02.02', 'nombre' => 'Servicios', 'definitivo' => 130.0, 'disponibilidades' => 80.0, 'compromisos' => 70.0, 'obligado' => 60.0, 'pagos' => 50.0]], $tablas->gastos());
        $this->assertSame([['1', 'Vigencia actual', 1100.0], ['2', 'Reservas', 30.0]], array_map(static fn (array $fila): array => [$fila['codigo'], $fila['nombre'], $fila['definitivo']], $tablas->vigencias()));
    }

    /** El medio de pago es parte del rubro: un CDP que salió con el otro no gasta el presupuesto de este. */
    public function test_los_rubros_con_saldo_y_los_sobregirados_con_su_alerta(): void
    {
        $tablero = self::tablero(['gastos' => [
            self::funcionamiento('inicial', 100), self::funcionamiento('cdp', 100),
            self::funcionamiento('inicial', 40, '2.1.2.02.02.006'),
            self::inversion('inicial', 1000, 'SSF'), self::inversion('cdp', 900, 'SSF'), self::inversion('cdp', 25),
        ]]);
        $rubros = (new TablasTablero($tablero))->rubros();

        $this->assertSame([['Parque', 'SSF', 100.0], ['', 'CSF', 40.0], ['Parque', 'CSF', -25.0]], array_map(static fn (array $fila): array => [$fila['nombre'], $fila['medio_pago'], $fila['saldo']], $rubros));
        $this->assertSame(['450100200', 'B1', 'Alcaldía', '1.2.1', 'Vigencia actual'], [$rubros[0]['codigo'], $rubros[0]['bpin'], $rubros[0]['dependencia'], $rubros[0]['fuente'], $rubros[0]['vigencia_gasto']]);
        $alerta = array_column((new AlertasTablero($tablero))->lista(), null, 'clave')['rubros_sobregirados'];
        $this->assertSame([1, 25.0, 'grave'], [$alerta['cantidad'], $alerta['valor'], $alerta['nivel']]);
    }

    public function test_el_cierre_de_cada_fuente_empieza_por_la_que_mas_le_falta(): void
    {
        $sgp = static fn (string $columna, float $valor): Movimiento => Movimiento::funcionamiento($columna, $valor, '2.1.1', '1.3.2_01', '16', '1', 'CSF');
        $cierre = (new TablasTablero(self::tablero([
            'ingresos' => [self::ingreso('recaudo', 500, '1.1')],
            'gastos' => [self::funcionamiento('rp', 400), self::funcionamiento('cxp', 300), self::funcionamiento('egreso', 250), $sgp('rp', 70), $sgp('cxp', 70)],
        ])))->cierre();

        $this->assertSame([
            ['codigo' => '1.3.2', 'nombre' => '1.3.2', 'recaudo' => 0.0, 'pagos' => 0.0, 'saldo' => 0.0, 'por_pagar' => 70.0, 'reservas' => 0.0, 'resultado' => -70.0],
            ['codigo' => '1.2.1', 'nombre' => 'ICLD', 'recaudo' => 500.0, 'pagos' => 250.0, 'saldo' => 250.0, 'por_pagar' => 50.0, 'reservas' => 100.0, 'resultado' => 100.0],
        ], $cierre);
    }

    /** El mismo número de RP en dos bases son dos RP; dos rubros de un RP, uno. */
    public function test_lo_comprometido_con_cada_tercero(): void
    {
        $terceros = (new TablasTablero(self::tablero(['compromisos' => [
            [self::compromiso('1', '123', 100, 60, 50), self::compromiso('1', '123', 20), self::compromiso('2', '9', 500), self::compromiso('3', '77', 0)],
            [self::compromiso('1', '123', 5)],
        ]])))->terceros();

        $this->assertEquals([
            ['documento' => '9', 'nombre' => 'Sin nombre registrado', 'cantidad' => 1, 'compromisos' => 500.0, 'obligado' => 0.0, 'pagos' => 0.0],
            ['documento' => '123', 'nombre' => 'ACME', 'cantidad' => 2, 'compromisos' => 125.0, 'obligado' => 60.0, 'pagos' => 50.0],
        ], $terceros);
    }
}
