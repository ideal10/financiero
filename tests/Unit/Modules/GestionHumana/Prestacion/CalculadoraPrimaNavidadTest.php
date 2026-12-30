<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Prestacion;

use DateTimeImmutable;
use Modules\GestionHumana\Contrato\TipoVinculacion;
use Modules\GestionHumana\Prestacion\CalculadoraPrimaNavidad;
use Modules\GestionHumana\Prestacion\ContratoPrestacion;
use Modules\GestionHumana\Prestacion\Mes;
use Modules\GestionHumana\Prestacion\PagoAnterior;
use Modules\GestionHumana\VariablesGenerales\VariablesGenerales;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Los valores esperados son los que pagó una entidad en 2026, o están hechos a mano. */
final class CalculadoraPrimaNavidadTest extends TestCase
{
    #[DataProvider('casos')]
    public function test_calcula(ContratoPrestacion $contrato, ?float $valor, int $dias, string $cuenta, string $aviso = '', Mes $mes = new Mes(2026, 12)): void
    {
        $this->assertSame(['valor' => $valor, 'dias' => $dias, 'cuenta' => $cuenta, 'aviso' => $aviso], CalculadoraPrimaNavidad::calcular($contrato, $mes, self::variables())->toArray());
    }

    /** @return iterable<string, array<int|string, mixed>> */
    public static function casos(): iterable
    {
        $pagos = [self::pago('07', 2, 1528086), self::pago('07', 4, 247114), self::pago('16', 4, 2503366), self::pago('06', 7, 2409756)];
        $cuenta = 'Un mes de $5.228.937 ($4.671.578 de sueldo + $200.813 de la doceava de la prima de servicios + $208.614 de la doceava de la prima de vacaciones + $147.933 de la doceava de la bonificación).';

        yield 'un año completo' => [self::contrato($pagos), 5228938.0, 360, str_replace('5.228.937', '5.228.938', $cuenta)];
        yield 'la prima de vacaciones con su retroactivo; la de diciembre no entra' => [
            self::contrato([self::pago('16', 2, 1100000), self::pago('16', 4, 100000), self::pago('16', 12, 1300000), self::pago('06', 7, 12), self::pago('07', 8, 12)], 4000000), 4100002.0, 360,
            'Un mes de $4.100.002 ($4.000.000 de sueldo + $1 de la doceava de la prima de servicios + $100.000 de la doceava de la prima de vacaciones + $1 de la doceava de la bonificación).',
        ];
        yield 'quien ingresó en el año, por sus días' => [self::contrato([], ingreso: '2026-09-17'), 1349567.0, 104, 'Un mes de $4.671.578 ($4.671.578 de sueldo), por 104 de 360 días.'];
        yield 'quien ingresó en diciembre' => [self::contrato([], 3600000, '2026-12-14'), 170000.0, 17, 'Un mes de $3.600.000 ($3.600.000 de sueldo), por 17 de 360 días.'];
        yield 'con auxilios y gastos de representación' => [
            self::contrato([self::pago('03', 11, 500000)], 2000000, '2026-07-01'), 1427476.0, 180,
            'Un mes de $2.854.952 ($2.000.000 de sueldo + $249.095 de transporte + $105.857 de alimentación + $500.000 de gastos de representación), por 180 de 360 días.',
        ];

        yield 'avisa lo que no está guardado' => [
            self::contrato([], 4000000), 4000000.0, 360, 'Un mes de $4.000.000 ($4.000.000 de sueldo).',
            'No está guardada la prima de servicios ni la prima de vacaciones ni la bonificación por servicios. Si la recibió, falta su doceava parte.',
        ];
        yield 'avisa una prima de vacaciones de dos años' => [
            self::contrato([self::pago('06', 7, 12), self::pago('07', 8, 12), self::pago('16', 8, 4200000)], 4000000), 4350002.0, 360,
            'Un mes de $4.350.002 ($4.000.000 de sueldo + $1 de la doceava de la prima de servicios + $350.000 de la doceava de la prima de vacaciones + $1 de la doceava de la bonificación).',
            'La prima de vacaciones guardada pasa de la de un año: revise si cuenta completa.',
        ];

        yield 'antes de diciembre' => [self::contrato($pagos), 0.0, 0, 'Se paga en diciembre de 2026, con el salario del 30 de noviembre.', '', new Mes(2026, 11)];
        yield 'ya se pagó' => [self::contrato([...$pagos, self::pago('15', 12, 5228937, 107)]), 0.0, 0, 'La de 2026 ya está en la preliquidación 107, de diciembre de 2026.'];
        yield 'ingresa el año siguiente' => [self::contrato([], ingreso: '2027-01-02'), 0.0, 0, 'Ingresó el 02/01/2027, después de diciembre de 2026.'];
        yield 'trabajador oficial' => [self::contrato($pagos, vinculacion: TipoVinculacion::TrabajadorOficial), null, 0, 'No se calcula: la de un trabajador oficial depende de su contrato y de la convención.'];
    }

    private static function pago(string $variable, int $mes, float $valor, int $preliquidacion = 60): PagoAnterior
    {
        return new PagoAnterior($preliquidacion, $variable, new Mes(2026, $mes), $valor);
    }

    /** @param  list<PagoAnterior>  $pagos */
    private static function contrato(array $pagos, float $salario = 4671578, string $ingreso = '2024-01-02', TipoVinculacion $vinculacion = TipoVinculacion::EmpleadoPublico): ContratoPrestacion
    {
        return new ContratoPrestacion($vinculacion, new DateTimeImmutable($ingreso), [2026 => $salario], $pagos);
    }

    private static function variables(): VariablesGenerales
    {
        return new VariablesGenerales(2026, ['transporte' => 249095.0, 'base_transporte' => 3501810.0, 'alimentacion' => 105857.0, 'base_alimentacion' => 2968261.0], [], 230);
    }
}
