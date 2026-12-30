<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Prestacion;

use DateTimeImmutable;
use Modules\GestionHumana\Contrato\TipoVinculacion;
use Modules\GestionHumana\Prestacion\CalculadoraBonificacion;
use Modules\GestionHumana\Prestacion\CalculadoraPrimaServicios;
use Modules\GestionHumana\Prestacion\ContratoPrestacion;
use Modules\GestionHumana\Prestacion\Mes;
use Modules\GestionHumana\Prestacion\PagoAnterior;
use Modules\GestionHumana\VariablesGenerales\VariablesGenerales;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Los valores esperados son los que pagó una entidad en 2026, o están hechos a mano. */
final class CalculadorasTest extends TestCase
{
    #[DataProvider('bonificaciones')]
    public function test_bonificacion(ContratoPrestacion $contrato, Mes $mes, ?float $valor, string $cuenta): void
    {
        $resultado = CalculadoraBonificacion::calcular($contrato, $mes, [2026 => self::variables()]);

        $this->assertSame([$valor, $cuenta], [$resultado->valor, $resultado->cuenta]);
    }

    /** @return iterable<string, array{ContratoPrestacion, Mes, float|null, string}> */
    public static function bonificaciones(): iterable
    {
        $abril = new Mes(2026, 4);

        yield 'hasta el tope, 53 %' => [self::contrato('2024-04-12', 2040795), $abril, 1081621.0, '53 % de $2.040.795. Cumplió otro año el 12/04/2026.'];
        yield 'más del tope, 38 %' => [self::contrato('2024-04-08', 3372576), $abril, 1281579.0, '38 % de $3.372.576. Cumplió otro año el 08/04/2026.'];
        yield 'en el tope exacto' => [self::contrato('2024-04-08', 2968262), $abril, 1573179.0, '53 % de $2.968.262. Cumplió otro año el 08/04/2026.'];
        yield 'los gastos de representación suman y pasan el tope' => [
            self::contrato('2024-04-08', 2900000, TipoVinculacion::EleccionPopular, [new PagoAnterior(9, '03', new Mes(2026, 3), 100000)]), $abril, 1140000.0,
            '38 % de $2.900.000 de sueldo y $100.000 de gastos de representación. Cumplió otro año el 08/04/2026.',
        ];
        yield 'se paga después del mes en que se cumplió' => [self::contrato('2024-04-08', 2040795), new Mes(2026, 6), 1081621.0, '53 % de $2.040.795. Cumplió otro año el 08/04/2026.'];
        yield 'todavía no cumple otro año' => [self::contrato('2024-07-18', 2040795), $abril, 0.0, 'Cumple otro año el 18/07/2026.'];
        yield 'no ha cumplido el primero' => [self::contrato('2026-01-22', 4671578), $abril, 0.0, 'Cumple su primer año el 22/01/2027.'];
        yield 'ingresó el año pasado y le falta' => [self::contrato('2025-11-28', 3372576), $abril, 0.0, 'Cumple otro año el 28/11/2026.'];
        yield 'ya se pagó' => [
            self::contrato('2024-04-08', 2040795, pagos: [new PagoAnterior(32, '07', $abril, 1081621)]), new Mes(2026, 6), 0.0,
            'La del año que cumplió el 08/04/2026 ya está en la preliquidación 32, de abril de 2026.',
        ];
        yield 'la del año anterior no cuenta' => [self::contrato('2024-04-08', 2040795, pagos: [new PagoAnterior(3, '07', new Mes(2025, 4), 900000)]), $abril, 1081621.0, '53 % de $2.040.795. Cumplió otro año el 08/04/2026.'];
        yield 'ingresó un 29 de febrero' => [self::contrato('2024-02-29', 2040795), new Mes(2026, 2), 1081621.0, '53 % de $2.040.795. Cumplió otro año el 28/02/2026.'];
        yield 'la de diciembre, en enero, con los valores de su año' => [self::contrato('2024-12-16', 2040795), new Mes(2027, 1), 1081621.0, '53 % de $2.040.795. Cumplió otro año el 16/12/2026.'];
        yield 'faltan los porcentajes de ese año' => [self::contrato('2024-12-16', 2040795), new Mes(2026, 1), null, 'No se calcula: faltan el tope o los porcentajes de la bonificación en las variables generales de 2025.'];
        yield 'por definir' => [self::contrato('2024-04-08', 2040795, TipoVinculacion::PorDefinir), $abril, null, 'No se calcula: falta el tipo de vinculación en el contrato.'];
        yield 'trabajador oficial' => [self::contrato('2024-04-08', 2040795, TipoVinculacion::TrabajadorOficial), $abril, null, 'No se calcula: la de un trabajador oficial depende de su contrato y de la convención.'];
    }

    #[DataProvider('primas')]
    public function test_prima_de_servicios(ContratoPrestacion $contrato, Mes $mes, ?float $valor, int $dias, string $cuenta, string $aviso = ''): void
    {
        $resultado = CalculadoraPrimaServicios::calcular($contrato, $mes, self::variables());

        $this->assertSame(['valor' => $valor, 'dias' => $dias, 'cuenta' => $cuenta, 'aviso' => $aviso], $resultado->toArray());
    }

    /** @return iterable<string, array{0: ContratoPrestacion, 1: Mes, 2: float|null, 3: int, 4: string, 5?: string}> */
    public static function primas(): iterable
    {
        $julio = new Mes(2026, 7);

        yield 'año completo, con la bonificación y su retroactivo' => [
            self::contrato('2024-03-12', 1827313, pagos: [new PagoAnterior(19, '07', new Mes(2026, 3), 853884), new PagoAnterior(31, '07', new Mes(2026, 4), 114592)]), $julio, 1131486.0, 360,
            'La mitad de $2.262.971 ($1.827.313 de sueldo + $249.095 de transporte + $105.857 de alimentación + $80.706 de la doceava de la bonificación).',
        ];
        yield 'sueldo que pasa los topes de los auxilios' => [
            self::contrato('2024-01-02', 4671578, pagos: [new PagoAnterior(4, '07', new Mes(2026, 2), 1528086), new PagoAnterior(31, '07', new Mes(2026, 4), 247114)]), $julio, 2409756.0, 360,
            'La mitad de $4.819.511 ($4.671.578 de sueldo + $147.933 de la doceava de la bonificación).',
        ];
        yield 'medio año' => [self::contrato('2026-01-01', 4671578), $julio, 1167895.0, 180, 'La mitad de $4.671.578 ($4.671.578 de sueldo), por 180 de 360 días.'];
        yield 'los días del mes de ingreso' => [self::contrato('2025-11-28', 4000000), $julio, 1183333.0, 213, 'La mitad de $4.000.000 ($4.000.000 de sueldo), por 213 de 360 días.'];
        yield 'la bonificación de julio es de la prima siguiente' => [
            self::contrato('2024-07-08', 4000000, pagos: [new PagoAnterior(63, '07', $julio, 1520000)]), $julio, 2000000.0, 360, 'La mitad de $4.000.000 ($4.000.000 de sueldo).',
            'No hay una bonificación por servicios guardada entre julio de 2025 y junio de 2026. Si la recibió, falta su doceava parte.',
        ];
        yield 'los gastos de representación, solo en elección popular' => [
            self::contrato('2026-01-01', 4000000, TipoVinculacion::EleccionPopular, [new PagoAnterior(9, '03', new Mes(2026, 6), 1000000)]), $julio, 1250000.0, 180,
            'La mitad de $5.000.000 ($4.000.000 de sueldo + $1.000.000 de gastos de representación), por 180 de 360 días.',
        ];
        yield 'un empleado público con gastos de representación' => [
            self::contrato('2026-01-01', 4000000, pagos: [new PagoAnterior(9, '03', new Mes(2026, 6), 1000000)]), $julio, 1000000.0, 180, 'La mitad de $4.000.000 ($4.000.000 de sueldo), por 180 de 360 días.',
        ];
        yield 'antes de junio' => [self::contrato('2024-01-02', 4671578), new Mes(2026, 5), 0.0, 0, 'Se causa el 30/06/2026.'];
        yield 'ingresó después' => [self::contrato('2026-07-01', 4671578), $julio, 0.0, 0, 'Ingresó el 01/07/2026, después del 30/06/2026.'];
        yield 'ya se pagó' => [self::contrato('2024-01-02', 4671578, pagos: [new PagoAnterior(60, '06', $julio, 2409756)]), new Mes(2026, 9), 0.0, 0, 'La de 2026 ya está en la preliquidación 60, de julio de 2026.'];
        yield 'aprendiz' => [self::contrato('2024-01-02', 1000000, TipoVinculacion::Aprendiz), $julio, null, 0, 'No se calcula: la norma es para empleados públicos.'];
    }

    /** @param  list<PagoAnterior>  $pagos */
    private static function contrato(string $ingreso, float $salario, TipoVinculacion $vinculacion = TipoVinculacion::EmpleadoPublico, array $pagos = []): ContratoPrestacion
    {
        return new ContratoPrestacion($vinculacion, new DateTimeImmutable($ingreso), [2026 => $salario, 2025 => 1.0, 2027 => 9.0], $pagos);
    }

    private static function variables(): VariablesGenerales
    {
        return new VariablesGenerales(2026, [
            'transporte' => 249095.0, 'base_transporte' => 3501810.0, 'alimentacion' => 105857.0, 'base_alimentacion' => 2968261.0,
            'tope_bonificacion' => 2968262.0, 'bonificacion_menor' => 53.0, 'bonificacion_mayor' => 38.0,
        ], [], 230);
    }
}
