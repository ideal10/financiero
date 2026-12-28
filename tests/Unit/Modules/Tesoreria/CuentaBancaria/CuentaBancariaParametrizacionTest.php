<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CuentaBancaria;

use Modules\Tesoreria\CuentaBancaria\CuentaBancaria;
use Modules\Tesoreria\CuentaBancaria\CuentaBancariaParametrizacion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CuentaBancariaParametrizacionTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $case  lo que cambia de una cuenta sin problemas
     * @param  list<array{string, bool}>  $expected  tipo de anomalía y si es error
     */
    #[DataProvider('cases')]
    public function test_lo_que_esta_mal(array $case, array $expected): void
    {
        $case += ['account' => '111006001', 'number' => '12345678', 'type' => 'Ahorros', 'chart' => ['nombre' => 'BOGOTA 12345678', 'tipo' => 'Auxiliar', 'estado' => 'S'], 'bank' => true, 'same' => []];

        $found = CuentaBancariaParametrizacion::diagnose(
            new CuentaBancaria($case['account'], '860', $case['number'], $case['type'], true),
            $case['chart'] === null ? null : (object) $case['chart'],
            $case['bank'],
            $case['same'],
        );

        $this->assertSame($expected, array_map(static fn ($anomalia): array => [$anomalia->tipo, $anomalia->isError], $found));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, list<array{string, bool}>}>
     */
    public static function cases(): iterable
    {
        $named = static fn (string $name): array => ['chart' => ['nombre' => $name, 'tipo' => 'AUXILIAR', 'estado' => 'S']];

        yield 'nada' => [[], []];
        yield 'cuenta contable que no existe' => [['chart' => null], [['Cuenta contable que no existe', true]]];
        yield 'cuenta contable inactiva' => [['chart' => ['nombre' => '', 'tipo' => 'Auxiliar', 'estado' => 'N']], [['Cuenta contable no disponible', true]]];
        yield 'cuenta contable mayor' => [['chart' => ['nombre' => '', 'tipo' => 'Mayor', 'estado' => 'S']], [['Cuenta contable no disponible', true]]];
        yield 'banco que no existe' => [['bank' => null], [['Banco que no existe', true]]];
        yield 'banco inactivo' => [['bank' => false], [['Banco inactivo', false]]];
        yield 'sin número' => [['number' => ''], [['Sin número', true], ['Número distinto en contabilidad', false]]];
        yield 'número repetido' => [['same' => ['111005001']], [['Número repetido', true]]];
        yield 'tipo que no coincide' => [['type' => 'Corriente'], [['Tipo no coincide', false]]];
        yield 'el grupo no dice el tipo' => [['account' => '113210', 'type' => 'Corriente'], []];
        yield 'otro número en el nombre' => [$named('BOGOTA 12345679'), [['Número distinto en contabilidad', false]]];
        yield 'el nombre no trae número' => [$named('BOGOTA CONVENIO 2024'), []];
        yield 'el nombre lo trae con ceros o guiones' => [$named('BOGOTA 0012-345-678'), []];
        yield 'el nombre trae dos y uno es el suyo' => [$named('ANTES 99999999 AHORA 12345678'), []];
    }
}
