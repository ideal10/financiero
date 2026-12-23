<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use Modules\Tesoreria\BienesServicios\InvalidIngreso;
use Modules\Tesoreria\BienesServicios\NuevoIngreso;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NuevoIngresoTest extends TestCase
{
    private const array INPUT = ['fecha' => '2026-03-10', 'liquidacion' => '8', 'forma' => 'banco', 'cuenta' => '111005', 'concepto' => ' Venta ', 'retenciones' => '[{"id":"3","percentage":"1.5","value":"1,200.50"}]'];

    public function test_it_reads_what_the_screen_posts(): void
    {
        $receipt = NuevoIngreso::fromInput(self::INPUT);

        $this->assertSame(['2026-03-10', 8, 'banco', '111005', 'Venta'], [$receipt->date, $receipt->settlement, $receipt->mode, $receipt->account, $receipt->concept]);
        $this->assertSame([['id' => '3', 'percentage' => '1.5', 'value' => 1200.5]], $receipt->withholdings);
    }

    public function test_cash_ignores_the_bank_account(): void
    {
        $this->assertSame('', NuevoIngreso::fromInput(['forma' => 'caja'] + self::INPUT)->account);
    }

    public function test_a_draft_may_lack_the_account_the_concept_and_a_withholding_value(): void
    {
        $draft = NuevoIngreso::draft(['cuenta' => '', 'concepto' => '', 'retenciones' => '[{"id":"3","percentage":"1","value":""}]'] + self::INPUT);

        $this->assertSame(['', '', []], [$draft->account, $draft->concept, $draft->withholdings]);
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('incomplete')]
    public function test_it_refuses_what_is_missing(array $input, string $message): void
    {
        $this->expectException(InvalidIngreso::class);
        $this->expectExceptionMessage($message);

        NuevoIngreso::fromInput($input + self::INPUT);
    }

    /**
     * @return iterable<string, array{array<string, string>, string}>
     */
    public static function incomplete(): iterable
    {
        yield 'no date' => [['fecha' => ''], 'La fecha es obligatoria.'];
        yield 'a date that does not exist' => [['fecha' => '2026-02-30'], 'La fecha es obligatoria.'];
        yield 'no settlement' => [['liquidacion' => ''], 'Elija la liquidación que se recauda.'];
        yield 'bank without account' => [['cuenta' => ''], 'Elija la cuenta en la que se recaudó.'];
        yield 'no concept' => [['concepto' => ' '], 'Escriba el concepto.'];
        yield 'a long concept' => [['concepto' => str_repeat('á', 301)], 'El concepto no puede pasar de 300 caracteres.'];
        yield 'a withholding without value' => [['retenciones' => '[{"id":"3","percentage":"1","value":"0"}]'], 'Cada retención debe tener un valor mayor a cero.'];
        yield 'a wrong percentage' => [['retenciones' => '[{"id":"3","percentage":"101","value":"5"}]'], 'El porcentaje de una retención debe estar entre 0 y 100.'];
    }
}
