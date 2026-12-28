<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\MedioPago;

use Modules\Tesoreria\MedioPago\InvalidMedioPago;
use Modules\Tesoreria\MedioPago\MedioPago;
use Modules\Tesoreria\MedioPago\MedioPagoForm;
use Modules\Tesoreria\MedioPago\UsoMedio;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MedioPagoFormTest extends TestCase
{
    private const array VALID = ['uso' => 'T', 'nombre' => '  FONPET   2 ', 'cuenta' => '1904', 'tercero' => '899'];

    public function test_el_de_nomina_no_lleva_tercero(): void
    {
        $this->assertEquals(new MedioPagoForm(UsoMedio::Tesoreria, 'FONPET 2', '1904', '899'), MedioPagoForm::fromInput(self::VALID));
        $this->assertSame('', MedioPagoForm::fromInput(['uso' => 'N'] + self::VALID)->thirdParty);
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    #[DataProvider('invalid')]
    public function test_lo_que_falta_se_rechaza(array $changes, string $message): void
    {
        $this->expectExceptionObject(new InvalidMedioPago($message));

        MedioPagoForm::fromInput($changes + self::VALID);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalid(): iterable
    {
        yield 'uso' => [['uso' => 'X'], 'Escoja si es para Tesorería o para Nómina.'];
        yield 'nombre' => [['nombre' => ' '], 'Escriba el nombre.'];
        yield 'nombre largo' => [['nombre' => str_repeat('ñ', 151)], 'El nombre admite hasta 150 caracteres.'];
        yield 'cuenta' => [['cuenta' => ['1904']], 'Escoja la cuenta contable.'];
        yield 'tercero' => [['tercero' => ''], 'Escoja el tercero.'];
    }

    public function test_el_codigo_lleva_el_uso_y_el_numero(): void
    {
        $this->assertSame([UsoMedio::Nomina, 12], MedioPago::parseCode('N12'));
        $this->assertNull(MedioPago::parseCode('12'));
        $this->assertNull(MedioPago::parseCode("T1' OR 1"));
    }
}
