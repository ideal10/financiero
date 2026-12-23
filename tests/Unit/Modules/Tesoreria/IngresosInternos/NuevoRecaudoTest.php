<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\IngresosInternos;

use Modules\Tesoreria\IngresosInternos\InvalidRecaudo;
use Modules\Tesoreria\IngresosInternos\NuevoRecaudo;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NuevoRecaudoTest extends TestCase
{
    private const array INPUT = ['fecha' => '2026-03-15', 'liquidacion' => '10', 'forma' => 'banco', 'cuenta' => ' 111005 ', 'concepto' => 'Pago, según acta'];

    public function test_it_reads_what_the_form_sends(): void
    {
        $this->assertEquals(new NuevoRecaudo('2026-03-15', 10, 'banco', '111005', 'PAGO SEGUN ACTA'), NuevoRecaudo::fromInput(self::INPUT));
        $this->assertSame('banco', NuevoRecaudo::fromInput(['forma' => 'otra'] + self::INPUT)->form);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('missing')]
    public function test_what_is_missing_is_said(array $input, string $message): void
    {
        $this->expectExceptionObject(new InvalidRecaudo($message));

        NuevoRecaudo::fromInput($input + self::INPUT);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function missing(): array
    {
        return [
            'fecha' => [['fecha' => ''], 'La fecha es obligatoria.'],
            'fecha que no existe' => [['fecha' => '2026-02-30'], 'La fecha es obligatoria.'],
            'liquidación' => [['liquidacion' => ''], 'Elija la liquidación que se recauda.'],
            'liquidación que no es un número' => [['liquidacion' => ['1']], 'Elija la liquidación que se recauda.'],
            'concepto' => [['concepto' => ' '], 'Escriba el concepto.'],
            'concepto muy largo' => [['concepto' => str_repeat('a', 251)], 'El concepto no puede pasar de 250 caracteres.'],
            'cuenta' => [['cuenta' => ''], 'Elija la cuenta en la que se recaudó.'],
        ];
    }

    public function test_a_concept_like_the_one_of_the_settlement_is_not_stored_again(): void
    {
        $collection = NuevoRecaudo::fromInput(self::INPUT);

        $this->assertSame('', $collection->ownConcept('Pago según acta'));
        $this->assertSame('', $collection->ownConcept('ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - PAGO SEGUN ACTA'));
        $this->assertSame('PAGO SEGUN ACTA', $collection->ownConcept('OTRO'));
    }

    public function test_the_account_is_not_required_for_cash_or_for_the_preview(): void
    {
        $this->assertSame('caja', NuevoRecaudo::fromInput(['forma' => 'caja', 'cuenta' => ''] + self::INPUT)->form);
        $this->assertSame('', NuevoRecaudo::draft(['cuenta' => ''] + self::INPUT)->account);
    }
}
