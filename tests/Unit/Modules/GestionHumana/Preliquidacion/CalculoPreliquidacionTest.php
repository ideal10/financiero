<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Preliquidacion;

use Illuminate\Database\Connection;
use Modules\GestionHumana\Preliquidacion\CalculoPreliquidacion;
use Modules\GestionHumana\Preliquidacion\InvalidPreliquidacion;
use Modules\GestionHumana\Preliquidacion\PreliquidacionForm;
use Modules\GestionHumana\Preliquidacion\RenglonSueldo;
use Modules\GestionHumana\Preliquidacion\ResultadoPreliquidacion;
use Modules\GestionHumana\VariablesGenerales\SinVariablesGenerales;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CalculoPreliquidacionTest extends TestCase
{
    use TablasPreliquidacion;

    /** El transporte llega hasta 3.501.810 y la alimentación hasta 2.968.261: solo el primer cargo recibe transporte. */
    public function test_reparte_el_mes_por_cargo_y_los_auxilios_por_el_salario_de_cada_uno(): void
    {
        $resultado = $this->calcular($this->preliquidacionDatabase());

        $this->assertSame([
            [1, 10, 15, 1500000.0, 0.0, 124547.0],
            [1, 20, 15, 3000000.0, 0.0, 0.0],
            [2, 10, 30, 3000000.0, 0.0, 249095.0],
        ], self::sueldos($resultado));
        $this->assertSame(['salud_empleado', 'salud_empresa', 'pension_empleado', 'pension_empresa', 'arl', 'ccf', 'icbf', 'sena', 'inst_tecnico', 'esap'], $resultado->sueldos[0]->aportes->activos);
        $this->assertSame(7873642.0, $resultado->total());
    }

    public function test_los_dias_escritos_y_los_auxilios_se_respetan(): void
    {
        $db = $this->preliquidacionDatabase();
        $resultado = $this->calcular($db, ['mes' => '2026-05', 'sueldos' => [['contrato' => 2, 'cargo' => 10, 'dias' => '20', 'auxilios' => true, 'aportes' => ['arl']]]]);
        // Tres días son de vacaciones.
        $this->assertSame([[2, 10, 20, 1700000.0, 0.0, 141154.0]], self::sueldos($resultado));
        $this->assertSame([30, 3, 17, ['arl']], [$resultado->sueldos[0]->propuestos, $resultado->sueldos[0]->vacaciones, $resultado->sueldos[0]->laborados, $resultado->sueldos[0]->aportes->activos]);

        $this->assertSame(['su contrato da 30 días este mes y se pagan 20'], $resultado->sueldos[0]->avisos);

        $this->assertSame([[2, 10, 30, 2700000.0, 0.0, 0.0]], self::sueldos($this->calcular($db, ['mes' => '2026-05', 'sueldos' => [['contrato' => 2, 'auxilios' => false]]])));

        $db->statement("UPDATE hum_contratos SET tipo_vinculacion = 'pensionado' WHERE id = 2");
        $this->assertFalse($this->calcular($db, ['sueldos' => [['contrato' => 2]]])->sueldos[0]->auxilios);
    }

    public function test_quien_no_trabajo_sale_en_cero_y_se_le_pueden_escribir_los_dias(): void
    {
        $db = $this->preliquidacionDatabase();

        [$fila] = $this->calcular($db, ['mes' => '2026-12', 'sueldos' => [['contrato' => 3]]])->sueldos;
        $this->assertSame([10, 0, 0.0, ['no trabajó este mes, según su contrato']], [$fila->cargo, $fila->dias, $fila->sueldo, $fila->avisos]);
        $this->assertSame(500000.0, $this->calcular($db, ['mes' => '2026-12', 'sueldos' => [['contrato' => 3, 'cargo' => 10, 'dias' => 5]]])->sueldos[0]->sueldo);
    }

    public function test_avisa_si_ya_tiene_sueldo_en_otra_del_mes(): void
    {
        $db = $this->preliquidacionDatabase();

        $this->assertSame(['ya tiene sueldo de este mes en la preliquidación 50'], $this->calcular($db, ['mes' => '2026-12', 'sueldos' => [['contrato' => 2]]])->sueldos[0]->avisos);
        $this->assertSame([], $this->calcular($db, ['mes' => '2026-12', 'sueldos' => [['contrato' => 2]]], 50)->sueldos[0]->avisos);
    }

    public function test_las_horas_se_pagan_con_el_salario_del_cargo_escogido(): void
    {
        $db = $this->preliquidacionDatabase();
        $horas = ['ordinaria_diurna' => '10', 'recargo_nocturno' => 2];

        // 6.000.000 / 230 = 26.087: diez al 1,25 y dos recargos del 0,35.
        [$fila] = $this->calcular($db, ['sueldos' => [], 'horas' => [['contrato' => 1, 'horas' => $horas]]])->horas;
        $this->assertSame([20, 326088.0, 18261.0, 344349.0, 10, 0], [$fila->cargo, $fila->extras, $fila->recargos, $fila->total, $fila->horas['ordinaria_diurna'], $fila->horas['dominical_diurna']]);
        $this->assertSame([10, 20], array_column($fila->cargos, 'code'));

        [$fila] = $this->calcular($db, ['sueldos' => [], 'horas' => [['contrato' => 1, 'cargo' => 10, 'horas' => $horas]]])->horas;
        $this->assertSame([10, 3000000.0], [$fila->cargo, $fila->salario]);
    }

    /** LUIS cumple otro año el 2 de enero. */
    public function test_una_prestacion_trae_el_valor_calculado_y_otro_necesita_motivo(): void
    {
        $db = $this->preliquidacionDatabase();
        $pago = ['sueldos' => [], 'mes' => '2026-01', 'pagos' => [['variable' => '07', 'contrato' => 2], ['variable' => '03', 'contrato' => 2, 'valor' => '150000.4', 'dias' => 10]]];

        [$bonificacion, $gastos] = $this->calcular($db, $pago)->pagos;
        // 38 % de 3.000.000: pasa del tope de 2.968.262.
        $this->assertSame([1140000.0, 1140000.0, 'BONIFICACION', ['ccf', 'icbf', 'sena', 'inst_tecnico', 'esap']], [$bonificacion->valor, $bonificacion->calculado, $bonificacion->nombreVariable, $bonificacion->aportes->activos]);
        $this->assertSame([150000.0, null, 10], [$gastos->valor, $gastos->calculado, $gastos->dias]);

        $pago['pagos'][0]['valor'] = 1000000;
        $this->assertSame([1000000.0, 1140000.0], [$this->calcular($db, $pago)->pagos[0]->valor, $this->calcular($db, $pago)->pagos[0]->calculado]);
        $this->expectException(InvalidPreliquidacion::class);
        $this->expectExceptionMessage('LUIS PAZ: el valor calculado es $1.140.000. Escriba por qué se paga otro');
        $this->calcular($db, $pago, guardar: true);
    }

    /** @param  array<string, mixed>  $cambios */
    #[DataProvider('invalidas')]
    public function test_lo_que_no_se_puede_guardar(array $cambios, string $mensaje): void
    {
        $db = $this->preliquidacionDatabase();

        $this->expectException(InvalidPreliquidacion::class);
        $this->expectExceptionMessage($mensaje);
        $this->calcular($db, $cambios, guardar: true);
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function invalidas(): iterable
    {
        yield 'sin mes' => [['mes' => '2026-13'], 'Escoja el mes que se paga.'];
        yield 'sin descripción' => [['descripcion' => ' '], 'Escriba la descripción.'];
        yield 'descripción larga' => [['descripcion' => str_repeat('a', 201)], 'hasta 200 letras'];
        yield 'fecha imposible' => [['fecha' => '2026-02-30'], 'Escriba la fecha.'];
        yield 'vacía' => [['sueldos' => []], 'Agregue al menos un pago.'];
        yield 'más de un mes' => [['sueldos' => [['contrato' => 1, 'cargo' => 10, 'dias' => 20], ['contrato' => 1, 'cargo' => 20, 'dias' => 15]]], 'ANA RUÍZ tiene 35 días de sueldo. El mes de la nómina tiene 30.'];
        yield 'dos veces' => [['sueldos' => [['contrato' => 2], ['contrato' => 2]]], 'LUIS PAZ está dos veces en Sueldo con el mismo cargo.'];
        yield 'días negativos' => [['sueldos' => [['contrato' => 2, 'cargo' => 10, 'dias' => -1]]], 'Los días se escriben en números enteros'];
        yield 'contrato que no existe' => [['sueldos' => [['contrato' => 77]]], 'El contrato 77 no existe.'];
        yield 'horas con decimales' => [['horas' => [['contrato' => 2, 'horas' => ['ordinaria_diurna' => '1.5']]]], 'LUIS PAZ: Las horas se escriben en números enteros'];
        yield 'sueldo en otros pagos' => [['pagos' => [['variable' => '01', 'contrato' => 2]]], 'La variable 01 no se puede agregar en Otros pagos.'];
        yield 'variable inactiva' => [['pagos' => [['variable' => '60', 'contrato' => 2]]], 'La variable 60 no se puede agregar en Otros pagos.'];
        yield 'pago repetido' => [['pagos' => [['variable' => '03', 'contrato' => 2], ['variable' => '03', 'contrato' => 2]]], 'LUIS PAZ está dos veces en GASTOS DE REPRESENTACION.'];
        yield 'valor negativo' => [['pagos' => [['variable' => '03', 'contrato' => 2, 'valor' => '-5']]], 'Los valores se escriben en números'];
    }

    public function test_un_anio_sin_variables_no_se_calcula(): void
    {
        $this->expectException(SinVariablesGenerales::class);
        $this->calcular($this->preliquidacionDatabase(), ['mes' => '2030-01']);
    }

    /** @param  array<string, mixed>  $cambios */
    private function calcular(Connection $db, array $cambios = [], int $id = 0, bool $guardar = false): ResultadoPreliquidacion
    {
        return (new CalculoPreliquidacion($db))->de(PreliquidacionForm::fromInput(self::escrita($cambios), $guardar), $id, $guardar);
    }

    /** @return list<array{int, int|null, int, float, float, float}> */
    private static function sueldos(ResultadoPreliquidacion $resultado): array
    {
        return array_map(static fn (RenglonSueldo $fila): array => [$fila->contrato, $fila->cargo, $fila->dias, $fila->sueldo, $fila->alimentacion, $fila->transporte], $resultado->sueldos);
    }
}
