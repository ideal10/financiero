<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\ModificacionProyecto;

use Modules\Planeacion\ModificacionProyecto\NuevaModificacionProyecto;
use Modules\Presupuesto\Modificaciones\InvalidModificacion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NuevaModificacionProyectoTest extends TestCase
{
    private const array RUBRO = ['tipo' => 'C', 'dependencia' => '16', 'medio_pago' => 'CSF', 'fuente' => '1.2.1', 'bpin' => '1', 'indicador' => '4003017000', 'meta' => '7', 'valor' => '1,000.50'];

    public function test_los_rubros_de_una_adicion_siempre_son_gasto_de_la_vigencia_actual(): void
    {
        $modificacion = NuevaModificacionProyecto::fromInput(['tipo' => '1', 'acto' => '5', 'lineas' => [self::RUBRO]]);

        $linea = $modificacion->lineas[0];
        $this->assertSame([5, 'G', '3', '1', '7', 1000.5, false], [$modificacion->acto, $linea->tipo, $linea->tipoGasto, $linea->vigenciaGasto, $linea->meta, $linea->valor, $modificacion->finalizar]);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('invalidas')]
    public function test_rechaza_lo_que_no_sirve(array $input, string $mensaje): void
    {
        $this->expectException(InvalidModificacion::class);
        $this->expectExceptionMessage($mensaje);

        NuevaModificacionProyecto::fromInput($input + ['tipo' => 3, 'acto' => 5, 'lineas' => []]);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalidas(): iterable
    {
        yield 'sin tipo' => [['tipo' => 9], 'Seleccione el tipo'];
        yield 'sin acto' => [['acto' => ''], 'Seleccione el acto'];
        yield 'sin lado' => [['lineas' => [['tipo' => 'G'] + self::RUBRO]], 'crédito o contracrédito'];
        yield 'sin fuente' => [['lineas' => [['fuente' => ''] + self::RUBRO]], 'incompleto'];
        yield 'sin valor' => [['lineas' => [['valor' => '0'] + self::RUBRO]], 'mayor que cero'];
        yield 'repetido en el otro lado' => [['lineas' => [self::RUBRO, ['tipo' => 'R'] + self::RUBRO]], 'repetido'];
    }
}
