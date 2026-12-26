<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionInversion;

use Modules\Presupuesto\EjecucionGastos\FilaEjecucion;
use Modules\Presupuesto\EjecucionGastos\InvalidEjecucionGastos;
use Modules\Presupuesto\EjecucionGastos\Movimiento;
use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;
use Modules\Presupuesto\EjecucionInversion\FiltrosInversion;
use PHPUnit\Framework\TestCase;

/**
 * Los filtros de la ejecución de inversión: los de la general con el tipo
 * 2.3, los clasificadores y el nivel.
 */
final class FiltrosInversionTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $entrada
     */
    private static function filtros(array $entrada = []): FiltrosInversion
    {
        return FiltrosInversion::desde($entrada + ['fecha_inicial' => '01/01/2025', 'fecha_final' => '2025-12-31']);
    }

    private static function movimiento(string $programatico): Movimiento
    {
        return Movimiento::inversion('inicial', 100, $programatico, 'B1', '1.2.1', '16', '1', 'CSF', '16');
    }

    public function test_lee_el_formulario_con_el_tipo_de_gasto_de_inversion(): void
    {
        $filtros = self::filtros([
            'tipo_gasto' => '2.1',
            'clasificador' => '4',
            'medio_pago' => 'ssf',
            'sectores' => ['12', '12', ''],
            'programas' => ['1206'],
            'subprogramas' => ['12060800'],
            'productos' => ['1206005'],
            'nivel' => '3',
        ]);

        $this->assertSame('2025-01-01', $filtros->ejecucion->fechaInicial);
        $this->assertSame('2.3', $filtros->ejecucion->tipoGasto);
        $this->assertSame('4', $filtros->ejecucion->clasificador);
        $this->assertSame('SSF', $filtros->ejecucion->medioPago);
        $this->assertSame(['sectores' => ['12'], 'programas' => ['1206'], 'subprogramas' => ['12060800'], 'productos' => ['1206005'], 'nivel' => 3], $filtros->clasificadores());
        $this->assertSame(0, self::filtros(['nivel' => ''])->nivel);
    }

    public function test_rechaza_codigos_y_niveles_invalidos_junto_con_los_errores_generales(): void
    {
        try {
            self::filtros(['fecha_final' => '', 'sectores' => ['1'], 'programas' => ['12x6'], 'subprogramas' => ['0800'], 'productos' => ['1206'], 'nivel' => '6']);
            $this->fail('Debió rechazar los filtros.');
        } catch (InvalidEjecucionGastos $error) {
            $this->assertSame(['fecha_final', 'sectores', 'programas', 'subprogramas', 'productos', 'nivel'], array_keys($error->errors));
        }
    }

    /**
     * Dentro de un clasificador basta uno; entre clasificadores, todos (como buscarCuentasClasificador() de la legacy).
     */
    public function test_los_clasificadores_filtran_por_el_inicio_del_programatico(): void
    {
        $filtros = self::filtros(['sectores' => ['12', '22'], 'programas' => ['1206', '2201']]);

        $this->assertTrue($filtros->incluye(self::movimiento('120600500'), '0800'));
        $this->assertTrue($filtros->incluye(self::movimiento('220102800'), ''));
        $this->assertFalse($filtros->incluye(self::movimiento('120200100'), '0800'));
        $this->assertFalse($filtros->incluye(self::movimiento('450100100'), '0800'));
        $this->assertTrue(self::filtros()->incluye(self::movimiento(''), ''));
        $this->assertFalse(self::filtros(['productos' => ['1206005']])->incluye(self::movimiento('120600600'), '0800'));
    }

    /**
     * La legacy no aplicaba el subprograma; ahora se compara con el del proyecto, dentro de su programa.
     */
    public function test_el_subprograma_se_compara_con_el_del_proyecto(): void
    {
        $filtros = self::filtros(['subprogramas' => ['12060800']]);

        $this->assertTrue($filtros->incluye(self::movimiento('120600500'), '0800'));
        $this->assertFalse($filtros->incluye(self::movimiento('120600500'), '1000'));
        $this->assertFalse($filtros->incluye(self::movimiento('120200500'), '0800'));
        $this->assertFalse($filtros->incluye(self::movimiento('120600500'), ''));
    }

    public function test_el_rango_de_cada_nivel_del_arbol(): void
    {
        $fila = fn (string $nivel): FilaEjecucion => new FilaEjecucion('inversion', 'A', $nivel, 0, '', '', new ValoresEjecucion());

        $this->assertSame([1, 2, 3, 4, 5, 6], array_map(
            fn (string $nivel): int => FiltrosInversion::rango($fila($nivel)),
            [FilaEjecucion::SECTOR, FilaEjecucion::PROGRAMA, FilaEjecucion::SUBPROGRAMA, FilaEjecucion::PRODUCTO, FilaEjecucion::PROGRAMATICO, FilaEjecucion::PROYECTO],
        ));
    }
}
