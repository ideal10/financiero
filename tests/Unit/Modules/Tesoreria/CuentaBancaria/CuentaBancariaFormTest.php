<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CuentaBancaria;

use Modules\Tesoreria\CuentaBancaria\CuentaBancariaForm;
use Modules\Tesoreria\CuentaBancaria\InvalidCuentaBancaria;
use Modules\Tesoreria\CuentaBancaria\TipoCuenta;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CuentaBancariaFormTest extends TestCase
{
    private const array VALID = ['cuenta' => ' 111006009 ', 'banco' => '860', 'numero' => ' 0045-050 123 ', 'tipo' => 'Ahorros'];

    public function test_el_numero_queda_en_cifras_con_sus_ceros(): void
    {
        $this->assertEquals(new CuentaBancariaForm('111006009', '860', '0045050123', TipoCuenta::Ahorros), CuentaBancariaForm::fromInput(self::VALID));
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    #[DataProvider('invalid')]
    public function test_lo_que_falta_se_rechaza(array $changes, string $message): void
    {
        $this->expectExceptionObject(new InvalidCuentaBancaria($message));

        CuentaBancariaForm::fromInput($changes + self::VALID);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalid(): iterable
    {
        yield 'banco' => [['banco' => ''], 'Escoja el banco.'];
        yield 'número vacío' => [['numero' => ' - '], 'Escriba el número de la cuenta bancaria: solo cifras, hasta 30.'];
        yield 'número con letras' => [['numero' => '45A'], 'Escriba el número de la cuenta bancaria: solo cifras, hasta 30.'];
        yield 'número largo' => [['numero' => str_repeat('1', 31)], 'Escriba el número de la cuenta bancaria: solo cifras, hasta 30.'];
        yield 'número que no es texto' => [['numero' => ['1']], 'Escriba el número de la cuenta bancaria: solo cifras, hasta 30.'];
        yield 'tipo' => [['tipo' => 'Otra'], 'Escoja si es de ahorros o corriente.'];
        yield 'cuenta' => [['cuenta' => ''], 'Escoja la cuenta contable.'];
    }
}
