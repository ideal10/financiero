<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ImpuestoPredial\Acuerdos;

use Modules\Tesoreria\ImpuestoPredial\Acuerdos\AbonoPredial;
use Modules\Tesoreria\ImpuestoPredial\Acuerdos\InvalidAbono;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AbonoPredialTest extends TestCase
{
    private const array INPUT = [
        'clave' => '7b0e4b9e-0000-4000-8000-000000000001', 'acuerdo' => '53', 'abono' => '1500.50', 'recaudado' => 'banco',
        'cuenta' => '111005', 'concepto' => ' ábono del acuerdo ', 'fecha' => '2026-12-29',
    ];

    public function test_it_reads_what_the_screen_sends(): void
    {
        $payment = AbonoPredial::fromInput(self::INPUT);

        $this->assertSame([53, 150050, '111005', 'Ábono del acuerdo', '2026-12-29'], [$payment->agreement, $payment->amount, $payment->bankAccount, $payment->concept, $payment->date]);
        $this->assertNull(AbonoPredial::fromInput(['recaudado' => 'caja'] + self::INPUT)->bankAccount, 'Cash goes to the cash account.');
        $this->assertSame(300, mb_strlen(AbonoPredial::fromInput(['concepto' => str_repeat('ñ', 400)] + self::INPUT)->concept));
    }

    public function test_a_new_key_is_one_it_takes(): void
    {
        $key = AbonoPredial::newKey();

        $this->assertSame($key, AbonoPredial::fromInput(['clave' => $key] + self::INPUT)->key);
        $this->assertNotSame($key, AbonoPredial::newKey());
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('invalid')]
    public function test_it_refuses_what_cannot_be_saved(array $input, string $message): void
    {
        $this->expectExceptionObject(new InvalidAbono($message));

        AbonoPredial::fromInput($input + self::INPUT);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalid(): array
    {
        $amount = 'El valor del abono debe ser mayor que cero.';

        return [
            'no key' => [['clave' => null], 'La pantalla perdió la clave del abono: recárguela.'],
            'a key that is not one' => [['clave' => "7b0e4b9e-0000-4000-8000-000000000001\n'"], 'La pantalla perdió la clave del abono: recárguela.'],
            'nothing' => [['abono' => '0'], $amount],
            'a negative amount' => [['abono' => '-5'], $amount],
            'not an amount' => [['abono' => '5 OR 1=1'], $amount],
            'a list' => [['abono' => ['5']], $amount],
            'neither bank nor cash' => [['recaudado' => 'otro'], 'Elija si se recaudó en banco o en caja.'],
            'no bank account' => [['cuenta' => ''], 'Si el recaudo es por banco, debe seleccionar una cuenta bancaria.'],
            'no concept' => [['concepto' => ' '], 'Escriba el concepto del abono.'],
            'no date' => [['fecha' => ''], 'La fecha no es válida.'],
            'a date that does not exist' => [['fecha' => '2026-02-30'], 'La fecha no es válida.'],
        ];
    }
}
