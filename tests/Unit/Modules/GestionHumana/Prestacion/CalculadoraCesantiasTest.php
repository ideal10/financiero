<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Prestacion;

use DateTimeImmutable;
use Modules\GestionHumana\Contrato\TipoVinculacion;
use Modules\GestionHumana\Prestacion\CalculadoraCesantias;
use Modules\GestionHumana\Prestacion\ContratoPrestacion;
use Modules\GestionHumana\Prestacion\Mes;
use Modules\GestionHumana\Prestacion\PagoAnterior;
use Modules\GestionHumana\Prestacion\Prestacion;
use Modules\GestionHumana\VariablesGenerales\VariablesGenerales;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Las del corte del 31 de diciembre. Las de quien se retira están en CalculadoraRetiroTest. */
final class CalculadoraCesantiasTest extends TestCase
{
    private const string AL_FONDO = 'Van al fondo de cesantías, antes del 15 de febrero: no se le pagan a la persona.';

    /** Un mes de 4.000.000 + 12/12 de cada una de las cuatro + horas extras de 1.200.000 en el año. */
    public function test_un_anio_completo_con_todos_sus_factores(): void
    {
        $contrato = self::contrato([self::pago('06', 7, 12), self::pago('07', 1, 12), self::pago('16', 8, 12), self::pago('15', 12, 4800000), self::pago('02', 3, 1200000), self::pago('02', 12, 99, 2025)]);

        $cesantias = CalculadoraCesantias::calcular(Prestacion::Cesantias, $contrato, new Mes(2026, 12), self::variables());
        $this->assertSame([
            'valor' => 4500003.0, 'dias' => 360,
            'cuenta' => 'Un mes de $4.500.003 ($4.000.000 de sueldo + $100.000 de promedio de horas extras y recargos + $1 de la doceava de la prima de servicios + $1 de la doceava de la prima de vacaciones + $1 de la doceava de la bonificación + $400.000 de la doceava de la prima de Navidad).',
            'aviso' => self::AL_FONDO,
        ], $cesantias->toArray());

        $intereses = CalculadoraCesantias::calcular(Prestacion::InteresesCesantias, $contrato, new Mes(2027, 1), self::variables());
        $this->assertSame(['valor' => 540000.0, 'dias' => 360, 'cuenta' => 'El 12 % al año de las cesantías, $4.500.003.', 'aviso' => ''], $intereses->toArray());
    }

    public function test_quien_ingreso_en_el_anio_por_sus_dias(): void
    {
        $contrato = self::contrato([self::pago('15', 12, 1000000)], '2026-07-01');

        $this->assertSame([2041667.0, 180], $this->valor(Prestacion::Cesantias, $contrato, new Mes(2027, 2)));
        // 2.041.667 x 12 % x 180 / 360
        $this->assertSame([122500.0, 180], $this->valor(Prestacion::InteresesCesantias, $contrato, new Mes(2027, 2)));
    }

    #[DataProvider('sinValor')]
    public function test_no_propone(ContratoPrestacion $contrato, Mes $mes, ?float $valor, string $cuenta): void
    {
        $this->assertSame(['valor' => $valor, 'dias' => 0, 'cuenta' => $cuenta, 'aviso' => ''], CalculadoraCesantias::calcular(Prestacion::Cesantias, $contrato, $mes, self::variables())->toArray());
    }

    /** @return iterable<string, array{ContratoPrestacion, Mes, float|null, string}> */
    public static function sinValor(): iterable
    {
        yield 'fuera del corte' => [self::contrato(), new Mes(2026, 3), 0.0, 'Se liquidan el 31/12/2026. Si la persona se retira antes, registre el retiro en su contrato.'];
        yield 'ya se pagó' => [self::contrato([self::pago('27', 12, 5, 2026, 90)]), new Mes(2027, 2), 0.0, 'Lo de 2026 ya está en la preliquidación 90, de diciembre de 2026.'];
        yield 'ingresó después' => [self::contrato([], '2027-01-04'), new Mes(2027, 1), 0.0, 'Ingresó el 04/01/2027, después del 31/12/2026.'];
        yield 'sin las variables del año' => [self::contrato(), new Mes(2026, 1), null, 'No se calcula: faltan las variables generales de 2025.'];
        yield 'mensuales' => [self::contrato(mensuales: true), new Mes(2026, 12), null, 'No se calcula: el contrato dice que las cesantías se pagan cada mes.'];
        yield 'trabajador oficial' => [self::contrato(vinculacion: TipoVinculacion::TrabajadorOficial), new Mes(2026, 12), null, 'No se calcula: la de un trabajador oficial depende de su contrato y de la convención.'];
    }

    /**
     * Ascendió en noviembre: diez meses a 2.900.000, con los auxilios que reciben los que no
     * pasan sus topes, y dos a 6.000.000 (Decreto 1160 de 1947, art. 6).
     */
    public function test_si_el_salario_cambio_en_los_tres_ultimos_meses_toma_el_promedio_del_anio(): void
    {
        $ascenso = static fn (string $hasta): ContratoPrestacion => new ContratoPrestacion(TipoVinculacion::EmpleadoPublico, new DateTimeImmutable('2024-01-02'), [2026 => 6000000.0], anteriores: [['hasta' => $hasta, 'salarios' => [2026 => 2900000.0]]]);

        $resultado = CalculadoraCesantias::calcular(Prestacion::Cesantias, $ascenso('2026-10-31'), new Mes(2026, 12), self::variables());
        $this->assertSame(round((2900000 * 10 + 6000000 * 2 + (249095 + 105857) * 10) / 12), $resultado->valor);
        $this->assertStringStartsWith('El salario cambió en los tres últimos meses: se toma el promedio del último año.', $resultado->aviso);
        $this->assertStringContainsString('de sueldo en promedio', $resultado->cuenta);

        // Desde el 1 de octubre está en los tres últimos meses; desde el 30 de septiembre, no.
        $this->assertNotSame(6000000.0, $this->valor(Prestacion::Cesantias, $ascenso('2026-09-30'), new Mes(2026, 12))[0]);
        $this->assertSame(6000000.0, $this->valor(Prestacion::Cesantias, $ascenso('2026-09-29'), new Mes(2026, 12))[0]);
    }

    /** @return array{float|null, int} */
    private function valor(Prestacion $prestacion, ContratoPrestacion $contrato, Mes $mes): array
    {
        $resultado = CalculadoraCesantias::calcular($prestacion, $contrato, $mes, self::variables());

        return [$resultado->valor, $resultado->dias];
    }

    private static function pago(string $variable, int $mes, float $valor, int $anio = 2026, int $preliquidacion = 60): PagoAnterior
    {
        return new PagoAnterior($preliquidacion, $variable, new Mes($anio, $mes), $valor);
    }

    /** @param  list<PagoAnterior>  $pagos */
    private static function contrato(array $pagos = [], string $ingreso = '2024-01-02', TipoVinculacion $vinculacion = TipoVinculacion::EmpleadoPublico, bool $mensuales = false): ContratoPrestacion
    {
        return new ContratoPrestacion($vinculacion, new DateTimeImmutable($ingreso), [2026 => 4000000.0], $pagos, cesantiasMensuales: $mensuales);
    }

    /** @return array<int, VariablesGenerales> */
    private static function variables(): array
    {
        return [2026 => new VariablesGenerales(2026, ['transporte' => 249095.0, 'base_transporte' => 3501810.0, 'alimentacion' => 105857.0, 'base_alimentacion' => 2968261.0, 'tope_bonificacion' => 2968262.0, 'bonificacion_menor' => 53.0, 'bonificacion_mayor' => 38.0, 'dias_recreacion' => 3.0], [], 230)];
    }
}
