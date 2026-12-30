<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Liquidacion;

use Modules\GestionHumana\Liquidacion\Registro;
use Modules\GestionHumana\Liquidacion\RenglonNomina;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Las bases que ya usaba la nómina, con sus particularidades. */
final class RenglonNominaTest extends TestCase
{
    private const array FILA = ['tipo' => '01', 'dias' => '15', 'periodo' => '30', 'total' => '900000', 'salario' => '3000000', 'tipo_contrato' => '1'];

    /** @return iterable<string, array{array<string, mixed>, float, Registro}> */
    public static function bases(): iterable
    {
        yield 'sueldo, por los días' => [[], 1_500_000, Registro::Ordinario];
        yield 'pago de vacaciones, por los días' => [['tipo' => '40'], 1_500_000, Registro::VacacionesPagadas];
        yield 'otro pago, por lo pagado' => [['tipo' => '07'], 900_000, Registro::Ordinario];
        yield 'retroactivo, por la diferencia' => [['tipo' => '45', 'salario_anterior' => 2_700_000], 900_000, Registro::Ordinario];
        yield 'días de vacaciones en un retroactivo, la diferencia' => [['novedad' => 2, 'pse' => 'S', 'salario_anterior' => 2_700_000], 150_000, Registro::Vacaciones];
        yield 'incapacidad en un retroactivo, la diferencia' => [['novedad' => 1, 'pse' => 'S', 'salario_anterior' => 2_700_000], 150_000, Registro::Incapacidad];
        yield 'incapacidad' => [['novedad' => 1, 'pse' => 'S'], 1_500_000, Registro::Incapacidad];
        yield 'aprendiz, al menos el mínimo' => [['tipo_contrato' => '4', 'salario' => '1000000'], 1_000_000, Registro::Ordinario];
        yield 'sin periodo' => [['periodo' => null], 0, Registro::Ordinario];
    }

    /** @param  array<string, mixed>  $cambios */
    #[DataProvider('bases')]
    public function test_la_base_de_cada_pago(array $cambios, float $base, Registro $registro): void
    {
        $renglon = RenglonNomina::fromRow([...self::FILA, ...$cambios], 2_000_000);

        $this->assertEquals([$base, $registro], [round($renglon->base, 2), $renglon->registro]);
    }

    public function test_los_parafiscales_del_aprendiz_van_sobre_el_mes_completo_y_en_un_retroactivo_sobre_la_diferencia(): void
    {
        $fila = [...self::FILA, 'tipo_contrato' => '4', 'pccf' => 'S', 'aporte_ccf' => 0.04];

        $this->assertEquals(3_000_000, RenglonNomina::fromRow($fila, 2_000_000)->baseParafiscal);
        $this->assertEquals(900_000, RenglonNomina::fromRow([...$fila, 'salario_anterior' => 2_700_000], 2_000_000)->baseParafiscal);
    }

    /** Así venía: marcar solo la parte de la entidad en pensión también le descuenta al empleado; en salud no. */
    public function test_solo_la_parte_de_la_entidad(): void
    {
        $renglon = RenglonNomina::fromRow([...self::FILA, 'psr' => 'S', 'ppr' => 'S', 'salud' => 0.04, 'salud_empresa' => 0.085, 'pension' => 0.04, 'pension_empresa' => 0.12], 2_000_000);

        $this->assertEquals([0, 0.125, 0.04, 0.16], [$renglon->saludEmpleado, $renglon->salud, $renglon->pensionEmpleado, $renglon->pension]);
    }
}
