<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Prestacion;

use DateTimeImmutable;
use Modules\GestionHumana\Contrato\TipoVinculacion;
use Modules\GestionHumana\Prestacion\CalculadoraVacaciones;
use Modules\GestionHumana\Prestacion\ContratoPrestacion;
use Modules\GestionHumana\Prestacion\Mes;
use Modules\GestionHumana\Prestacion\PagoAnterior;
use Modules\GestionHumana\Prestacion\Prestacion;
use Modules\GestionHumana\Vacacion\Modalidad;
use Modules\GestionHumana\Vacacion\Vacacion;
use Modules\GestionHumana\VariablesGenerales\VariablesGenerales;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Los valores esperados son los que pagó una entidad en 2026, o están hechos a mano. */
final class CalculadoraVacacionesTest extends TestCase
{
    private const string BASE = '$2.589.016 al mes ($2.040.795 de sueldo + $249.095 de transporte + $105.857 de alimentación + $103.134 de la doceava de la prima de servicios + $90.135 de la doceava de la bonificación). Vacaciones del 03/08/2026 al 25/08/2026.';

    #[DataProvider('casos')]
    public function test_calcula(Prestacion $prestacion, ContratoPrestacion $contrato, ?float $valor, int $dias, string $cuenta, string $aviso = '', Mes $mes = new Mes(2026, 8)): void
    {
        $this->assertSame(['valor' => $valor, 'dias' => $dias, 'cuenta' => $cuenta, 'aviso' => $aviso], CalculadoraVacaciones::calcular($prestacion, $contrato, $mes, self::variables())->toArray());
    }

    /** @return iterable<string, array<int|string, mixed>> */
    public static function casos(): iterable
    {
        $pagos = [self::pago('06', 7, 1237609), self::pago('07', 7, 1081621)];
        $agosto = self::vacacion('2026-08-03', '2026-08-25');
        $contrato = self::contrato($pagos, [$agosto]);

        yield 'vacaciones: los días del calendario' => [Prestacion::Vacaciones, $contrato, 1984912.0, 23, '23 días de '.self::BASE];
        yield 'prima: quince días' => [Prestacion::PrimaVacaciones, $contrato, 1294508.0, 15, '15 días de '.self::BASE];
        yield 'recreación: solo el sueldo' => [Prestacion::BonificacionRecreacion, $contrato, 204080.0, 3, '3 días de sueldo de $2.040.795. Vacaciones del 03/08/2026 al 25/08/2026.'];
        yield 'las disfrutadas no se indemnizan' => [Prestacion::IndemnizacionVacaciones, $contrato, 0.0, 0, 'No hay vacaciones compensadas en dinero registradas que empiecen cerca de agosto de 2026. Regístrelas en Vacaciones.'];

        $compensadas = self::contrato($pagos, [self::vacacion('2026-08-03', '2026-08-25', 'compensadas')]);
        yield 'compensadas: se cuentan igual' => [Prestacion::IndemnizacionVacaciones, $compensadas, 1984912.0, 23, '23 días de '.self::BASE];
        yield 'compensadas: también tienen prima' => [Prestacion::PrimaVacaciones, $compensadas, 1294508.0, 15, '15 días de '.self::BASE];
        yield 'compensadas: no van en vacaciones' => [Prestacion::Vacaciones, $compensadas, 0.0, 0, 'No hay vacaciones disfrutadas registradas que empiecen cerca de agosto de 2026. Regístrelas en Vacaciones.'];

        $dos = self::contrato($pagos, [self::vacacion('2026-08-03', '2026-09-16')]);
        $cuentaDos = str_replace('25/08', '16/09', self::BASE);
        yield 'dos años: el doble de prima' => [Prestacion::PrimaVacaciones, $dos, 2589016.0, 30, '30 días de '.$cuentaDos];
        yield 'dos años: el doble de recreación' => [Prestacion::BonificacionRecreacion, $dos, 408159.0, 6, '6 días de sueldo de $2.040.795. Vacaciones del 03/08/2026 al 16/09/2026.'];

        $faltaban = self::contrato($pagos, [self::vacacion('2026-08-03', '2026-08-07')]);
        yield 'los que faltaban de unas interrumpidas se pagan' => [Prestacion::Vacaciones, $faltaban, 431503.0, 5, '5 días de '.str_replace('25/08', '07/08', self::BASE)];
        yield 'los que faltaban, sin otra prima' => [Prestacion::PrimaVacaciones, $faltaban, 0.0, 0, 'Son menos de 17 días: se toman como el resto de unas vacaciones interrumpidas, que ya la pagaron. Si no, escriba el valor y el motivo. Vacaciones del 03/08/2026 al 07/08/2026.'];

        yield 'se pagan el mes anterior' => [Prestacion::BonificacionRecreacion, $contrato, 204080.0, 3, '3 días de sueldo de $2.040.795. Vacaciones del 03/08/2026 al 25/08/2026.', '', new Mes(2026, 7)];
        yield 'dos meses antes, no' => [Prestacion::BonificacionRecreacion, $contrato, 0.0, 0, 'No hay vacaciones registradas que empiecen cerca de junio de 2026. Regístrelas en Vacaciones.', '', new Mes(2026, 6)];
        yield 'ya se pagó' => [
            Prestacion::Vacaciones, self::contrato([...$pagos, self::pago('40', 7, 1984912, 70)], [$agosto]), 0.0, 0,
            'La de las vacaciones que empiezan el 03/08/2026 ya está en la preliquidación 70, de julio de 2026.',
        ];
        yield 'la de otras vacaciones no cuenta' => [Prestacion::BonificacionRecreacion, self::contrato([self::pago('42', 3, 1)], [$agosto]), 204080.0, 3, '3 días de sueldo de $2.040.795. Vacaciones del 03/08/2026 al 25/08/2026.'];

        yield 'avisa si faltan las doceavas' => [
            Prestacion::PrimaVacaciones, self::contrato([], [$agosto], 4000000), 2000000.0, 15, '15 días de $4.000.000 al mes ($4.000.000 de sueldo). Vacaciones del 03/08/2026 al 25/08/2026.',
            'No está guardada la prima de servicios ni la bonificación por servicios del último año. Si la recibió, falta su doceava parte.',
        ];
        yield 'quien ingresó después de junio no las ha recibido' => [
            Prestacion::PrimaVacaciones, self::contrato([], [$agosto], 4000000, ingreso: '2026-07-02'), 2000000.0, 15, '15 días de $4.000.000 al mes ($4.000.000 de sueldo). Vacaciones del 03/08/2026 al 25/08/2026.',
        ];
        yield 'con gastos de representación' => [
            Prestacion::PrimaVacaciones, self::contrato([self::pago('03', 7, 1000000), self::pago('06', 7, 12), self::pago('07', 7, 12)], [$agosto], 4000000), 2500001.0, 15,
            '15 días de $5.000.002 al mes ($4.000.000 de sueldo + $1.000.000 de gastos de representación + $1 de la doceava de la prima de servicios + $1 de la doceava de la bonificación). Vacaciones del 03/08/2026 al 25/08/2026.',
        ];
        yield 'trabajador oficial' => [Prestacion::Vacaciones, self::contrato($pagos, [$agosto], vinculacion: TipoVinculacion::TrabajadorOficial), null, 0, 'No se calcula: la de un trabajador oficial depende de su contrato y de la convención.'];
    }

    public function test_sin_los_dias_de_recreacion_del_anio_se_escribe_a_mano(): void
    {
        $resultado = CalculadoraVacaciones::calcular(Prestacion::BonificacionRecreacion, self::contrato([], [self::vacacion('2026-08-03', '2026-08-25')]), new Mes(2026, 8), new VariablesGenerales(2026, [], [], 230));

        $this->assertSame([null, 'No se calcula: faltan los días de la bonificación de recreación en las variables generales de 2026.'], [$resultado->valor, $resultado->cuenta]);
    }

    /** El retroactivo de un año no se suma con lo del año siguiente. */
    public function test_la_ultima_bonificacion_y_la_ultima_prima_con_sus_retroactivos(): void
    {
        $contrato = self::contrato([
            self::pago('07', 3, 100), self::pago('07', 4, 10), self::pago('06', 7, 200),
            new PagoAnterior(1, '07', new Mes(2027, 3), 120), new PagoAnterior(1, '06', new Mes(2027, 6), 240),
        ], ingreso: '2020-03-15');

        $this->assertSame([110.0, 110.0, 120.0], array_map($contrato->ultimaBonificacion(...), [new Mes(2026, 12), new Mes(2027, 2), new Mes(2027, 4)]));
        $this->assertSame([0.0, 200.0, 240.0], array_map($contrato->ultimaPrimaServicios(...), [new Mes(2026, 6), new Mes(2027, 5), new Mes(2027, 6)]));
    }

    private static function pago(string $variable, int $mes, float $valor, int $preliquidacion = 60): PagoAnterior
    {
        return new PagoAnterior($preliquidacion, $variable, new Mes(2026, $mes), $valor);
    }

    private static function vacacion(string $desde, string $hasta, string $modalidad = 'disfrutadas'): Vacacion
    {
        return new Vacacion(new DateTimeImmutable($desde), new DateTimeImmutable($hasta), Modalidad::from($modalidad));
    }

    /**
     * @param  list<PagoAnterior>  $pagos
     * @param  list<Vacacion>  $vacaciones
     */
    private static function contrato(array $pagos, array $vacaciones = [], float $salario = 2040795, string $ingreso = '1992-07-11', TipoVinculacion $vinculacion = TipoVinculacion::EmpleadoPublico): ContratoPrestacion
    {
        return new ContratoPrestacion($vinculacion, new DateTimeImmutable($ingreso), [2026 => $salario], $pagos, $vacaciones);
    }

    private static function variables(): VariablesGenerales
    {
        return new VariablesGenerales(2026, ['transporte' => 249095.0, 'base_transporte' => 3501810.0, 'alimentacion' => 105857.0, 'base_alimentacion' => 2968261.0, 'dias_recreacion' => 3.0], [], 230);
    }
}
