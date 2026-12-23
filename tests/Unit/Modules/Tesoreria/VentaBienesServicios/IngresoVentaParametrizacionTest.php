<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\VentaBienesServicios;

use Modules\Tesoreria\Parametrizacion\Anomalia;
use Modules\Tesoreria\VentaBienesServicios\IngresoVentaParametrizacion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IngresoVentaParametrizacionTest extends TestCase
{
    /**
     * @param  array{0: object|null, 1: bool, 2: bool, 3: bool, 4: bool, 5: bool}  $arguments
     * @param  array<string, bool>  $expected  si es error, por tipo
     */
    #[DataProvider('cases')]
    public function test_distingue_lo_que_bloquea_de_lo_que_solo_falta(array $arguments, array $expected): void
    {
        $this->assertSame($expected, array_column(
            array_map(static fn (Anomalia $anomalia): array => $anomalia->toArray(), IngresoVentaParametrizacion::diagnose(...$arguments)),
            'error',
            'type',
        ));
    }

    /**
     * @return iterable<string, array{array{0: object|null, 1: bool, 2: bool, 3: bool, 4: bool, 5: bool}, array<string, bool>}>
     */
    public static function cases(): iterable
    {
        $line = static fn (string $concept, string $account, string $classifier = ''): object => (object) ['concepto' => $concept, 'cuentapres' => $account, 'cuenta_clasificadora' => $classifier];

        yield 'completo' => [[$line('13', '1.9'), true, true, true, false, true], []];
        yield 'sin línea' => [[null, false, false, false, false, false], ['Sin concepto contable' => true, 'Sin rubro de ingresos' => true]];
        yield 'el -1 de la legacy es sin concepto' => [[$line('-1', '1.9'), false, false, true, false, true], ['Sin concepto contable' => true]];
        yield 'concepto que no se contabiliza' => [[$line('13', '1.9'), true, false, true, false, true], ['Concepto sin cuenta contable' => true]];
        yield 'solo sin cuenta' => [[$line('13', ''), true, true, false, false, true], ['Sin cuenta presupuestal' => false]];
        yield 'solo sin fuentes' => [[$line('13', '1.9'), true, true, true, false, false], ['Sin fuente' => false]];
        yield 'sin clasificadora' => [[$line('13', '1.1'), true, true, true, true, true], ['Sin cuenta clasificadora' => true]];
        yield 'los errores van primero' => [[$line('13', '7.7'), true, true, false, false, false], ['Cuenta presupuestal no habilitada' => true, 'Sin fuente' => false]];
    }
}
