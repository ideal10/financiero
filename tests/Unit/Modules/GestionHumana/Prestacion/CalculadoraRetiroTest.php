<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Prestacion;

use DateTimeImmutable;
use Modules\GestionHumana\Contrato\TipoVinculacion;
use Modules\GestionHumana\Prestacion\CalculadoraRetiro;
use Modules\GestionHumana\Prestacion\ContratoPrestacion;
use Modules\GestionHumana\Prestacion\Mes;
use Modules\GestionHumana\Prestacion\PagoAnterior;
use Modules\GestionHumana\Prestacion\Prestacion;
use Modules\GestionHumana\Vacacion\Modalidad;
use Modules\GestionHumana\Vacacion\Vacacion;
use Modules\GestionHumana\VariablesGenerales\VariablesGenerales;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Los dos primeros casos son lo que pagó una entidad en 2026. */
final class CalculadoraRetiroTest extends TestCase
{
    /** @param  array<string, float>  $valores  por variable */
    #[DataProvider('pagados')]
    public function test_da_lo_que_se_pago(string $ingreso, string $retiro, float $salario, array $valores): void
    {
        $contrato = self::contrato([], $ingreso, $salario);
        $calculados = [];
        foreach (Prestacion::cases() as $prestacion) {
            $calculados[$prestacion->value] = CalculadoraRetiro::calcular($prestacion, $contrato, new DateTimeImmutable($retiro), self::variables())->valor;
        }
        ksort($calculados);

        $this->assertEquals($valores, $calculados);
    }

    /** @return iterable<string, array{string, string, float, array<string, float>}> */
    public static function pagados(): iterable
    {
        yield 'cuarenta y cuatro días' => ['2026-08-03', '2026-09-16', 2405504, ['06' => 168695, '07' => 155823, '15' => 337389, '16' => 168695, '27' => 337389, '40' => 0, '41' => 236172, '42' => 29401, '52' => 4948]];
        yield 'veintidós días, sin auxilios' => ['2026-08-10', '2026-09-01', 4087631, ['06' => 124900, '07' => 94924, '15' => 249800, '16' => 124900, '27' => 249800, '40' => 0, '41' => 174860, '42' => 24980, '52' => 1832]];
    }

    /** Cada prestación empieza en su propia fecha: el aniversario, el 1 de julio o el 1 de enero. */
    public function test_cada_una_cuenta_desde_que_empezo_su_anio(): void
    {
        $dias = array_map(
            static fn (Prestacion $prestacion): int => CalculadoraRetiro::calcular($prestacion, self::contrato([], '2024-03-01'), new DateTimeImmutable('2026-09-18'), self::variables())->dias,
            [Prestacion::BonificacionServicios, Prestacion::IndemnizacionVacaciones, Prestacion::PrimaServicios, Prestacion::PrimaNavidad, Prestacion::Cesantias],
        );

        $this->assertSame([198, 198, 78, 258, 258], $dias);
    }

    /** Lo pagado el mes del retiro es la misma liquidación: no es factor de las cesantías. */
    public function test_las_cesantias_no_suman_lo_de_la_misma_liquidacion(): void
    {
        $contrato = self::contrato([self::pago('06', 7, 1200000), self::pago('15', 9, 999999)], '2024-01-02');
        $resultado = CalculadoraRetiro::calcular(Prestacion::Cesantias, $contrato, new DateTimeImmutable('2026-09-30'), self::variables());

        $this->assertSame([3075000.0, 'Un mes de $4.100.000 ($4.000.000 de sueldo + $100.000 de la doceava de la prima de servicios), por 270 de 360 días.'], [$resultado->valor, $resultado->cuenta]);
    }

    #[DataProvider('avisos')]
    public function test_avisa_lo_que_puede_faltar(Prestacion $prestacion, ContratoPrestacion $contrato, string $retiro, string $aviso): void
    {
        $this->assertStringContainsString($aviso, CalculadoraRetiro::calcular($prestacion, $contrato, new DateTimeImmutable($retiro), self::variables())->aviso);
    }

    /** @return iterable<string, array{Prestacion, ContratoPrestacion, string, string}> */
    public static function avisos(): iterable
    {
        yield 'la bonificación del año' => [Prestacion::BonificacionServicios, self::contrato(), '2026-09-18', 'No está guardada la de enero de 2026: si no se ha pagado, súmela.'];
        yield 'la prima de junio' => [Prestacion::PrimaServicios, self::contrato(), '2026-09-18', 'No está guardada la de junio de 2026: si no se ha pagado, súmela.'];
        yield 'las vacaciones' => [Prestacion::IndemnizacionVacaciones, self::contrato(), '2026-09-18', 'No hay vacaciones registradas desde el 02/01/2026: si le quedan años sin disfrutar, súmelos.'];
        yield 'las cesantías del año anterior' => [Prestacion::Cesantias, self::contrato(), '2026-02-10', 'No está guardado lo de 2025: si no se ha pagado, súmelo.'];
    }

    public function test_con_vacaciones_registradas_no_avisa(): void
    {
        $vacacion = new Vacacion(new DateTimeImmutable('2026-06-09'), new DateTimeImmutable('2026-07-01'), Modalidad::Disfrutadas);
        $contrato = new ContratoPrestacion(TipoVinculacion::EmpleadoPublico, new DateTimeImmutable('2024-01-02'), [2026 => 4000000.0], [], [$vacacion]);

        $this->assertStringNotContainsString('No hay vacaciones', CalculadoraRetiro::calcular(Prestacion::IndemnizacionVacaciones, $contrato, new DateTimeImmutable('2026-09-18'), self::variables())->aviso);
    }

    #[DataProvider('sinValor')]
    public function test_no_propone(Prestacion $prestacion, ContratoPrestacion $contrato, string $retiro, ?float $valor, string $cuenta): void
    {
        $this->assertSame(['valor' => $valor, 'dias' => 0, 'cuenta' => $cuenta, 'aviso' => ''], CalculadoraRetiro::calcular($prestacion, $contrato, new DateTimeImmutable($retiro), self::variables())->toArray());
    }

    /** @return iterable<string, array{Prestacion, ContratoPrestacion, string, float|null, string}> */
    public static function sinValor(): iterable
    {
        yield 'vacaciones' => [Prestacion::Vacaciones, self::contrato(), '2026-09-18', 0.0, 'Se retira el 18/09/2026. Las vacaciones que no disfrutó se pagan como indemnización, en la variable 41.'];
        yield 'ya se pagó' => [Prestacion::PrimaNavidad, self::contrato([self::pago('15', 10, 5, 2026, 90)]), '2026-09-18', 0.0, 'Se retira el 18/09/2026. Ya está en la preliquidación 90, de octubre de 2026.'];
        yield 'trabajador oficial' => [Prestacion::PrimaNavidad, self::contrato(vinculacion: TipoVinculacion::TrabajadorOficial), '2026-09-18', null, 'No se calcula: la de un trabajador oficial depende de su contrato y de la convención.'];
        yield 'cesantías mensuales' => [Prestacion::InteresesCesantias, self::contrato(mensuales: true), '2026-09-18', null, 'No se calcula: el contrato dice que las cesantías se pagan cada mes.'];
        yield 'sin las variables del año' => [Prestacion::PrimaNavidad, self::contrato(), '2025-09-18', null, 'No se calcula: faltan las variables generales de 2025.'];
    }

    private static function pago(string $variable, int $mes, float $valor, int $anio = 2026, int $preliquidacion = 60): PagoAnterior
    {
        return new PagoAnterior($preliquidacion, $variable, new Mes($anio, $mes), $valor);
    }

    /** @param  list<PagoAnterior>  $pagos */
    private static function contrato(array $pagos = [], string $ingreso = '2024-01-02', float $salario = 4000000, TipoVinculacion $vinculacion = TipoVinculacion::EmpleadoPublico, bool $mensuales = false): ContratoPrestacion
    {
        return new ContratoPrestacion($vinculacion, new DateTimeImmutable($ingreso), [2026 => $salario], $pagos, cesantiasMensuales: $mensuales);
    }

    /** @return array<int, VariablesGenerales> */
    private static function variables(): array
    {
        return [2026 => new VariablesGenerales(2026, ['transporte' => 249095.0, 'base_transporte' => 3501810.0, 'alimentacion' => 105857.0, 'base_alimentacion' => 2968261.0, 'tope_bonificacion' => 2968262.0, 'bonificacion_menor' => 53.0, 'bonificacion_mayor' => 38.0, 'dias_recreacion' => 3.0], [], 230)];
    }
}
