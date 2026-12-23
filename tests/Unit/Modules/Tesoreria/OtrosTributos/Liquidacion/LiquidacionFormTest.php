<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\OtrosTributos\Liquidacion;

use Modules\Tesoreria\OtrosTributos\Liquidacion\InvalidLiquidacion;
use Modules\Tesoreria\OtrosTributos\Liquidacion\LiquidacionForm;
use Modules\Tesoreria\OtrosTributos\Liquidacion\LiquidacionLine;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LiquidacionFormTest extends TestCase
{
    use LiquidacionTables;

    public function test_a_fixed_price_is_multiplied_by_the_quantity_and_names_and_total_come_from_the_server(): void
    {
        $this->settlementDatabase();

        $settlement = $this->settlement(['total' => '1', 'lineas' => [
            ['ingreso' => '13', 'cantidad' => '', 'valor' => '1,600.255', 'nombre' => 'FALSO'],
            ['ingreso' => '14', 'cantidad' => '1.5'],
        ]]);

        $this->assertSame([['13', 'Arriendo', '1600.26'], ['14', 'Copias', '3750.00']], array_map(static fn (LiquidacionLine $line): array => [$line->income, $line->incomeName, $line->value], $settlement->lines));
        $this->assertSame(5350.26, $settlement->total());
        $this->assertSame('2026', $settlement->fiscalYear());
    }

    public function test_legacy_quirk_the_concept_is_cleaned_but_not_uppercased(): void
    {
        $this->settlementDatabase();

        $this->assertSame('Liquidacion de abril', $this->settlement(['concepto' => '  Liquidación  de abril '])->concept);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('invalid')]
    public function test_invalid_input_is_refused(array $input, string $message): void
    {
        $this->settlementDatabase();

        $this->expectExceptionObject(new InvalidLiquidacion($message));
        $this->settlement($input);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalid(): array
    {
        $line = static fn (string $income, string $quantity, string $value): array => ['lineas' => [['ingreso' => $income, 'cantidad' => $quantity, 'valor' => $value]]];

        return [
            'fecha' => [['fecha' => '2026-02-30'], 'Escriba una fecha válida.'],
            'vacía' => [['tercero' => '', 'concepto' => ' ', 'lineas' => '[]'], 'Elija el tercero. Escriba el concepto. Agregue al menos un ingreso.'],
            'concepto largo' => [['concepto' => str_repeat('a', 251)], 'El concepto no puede pasar de 250 caracteres.'],
            'sin ingreso' => [$line('', '', '10'), 'Elija el ingreso de la línea 1.'],
            'no existe' => [$line('99', '', '10'), 'El ingreso 99 no existe.'],
            'en cero' => [$line('13', '', '0.001'), 'El valor de la línea 1 debe ser mayor a cero.'],
            'negativo' => [$line('13', '', '-5'), 'El valor de la línea 1 debe ser mayor a cero.'],
            'cantidad menor que 1' => [$line('14', '0.5', ''), 'La cantidad del ingreso 14 debe ser 1 o más.'],
            'con precio y sin cantidad' => [$line('14', '', '10'), 'La cantidad del ingreso 14 debe ser 1 o más.'],
            'precio cambiado' => [$line('14', '2', '4000'), 'El precio del ingreso 14 cambió: quítelo y agréguelo otra vez para tomar el nuevo.'],
            'sin precio activo' => [$line('17', '', '10'), 'El ingreso 17 no se puede liquidar: No tiene un precio activo.'],
            'repetido' => [['lineas' => [['ingreso' => '13', 'valor' => '1'], ['ingreso' => '13', 'valor' => '2']]], 'El ingreso 13 está repetido.'],
        ];
    }

    public function test_when_editing_a_line_that_did_not_change_keeps_its_value_whatever_the_price_is_now(): void
    {
        $this->settlementDatabase();
        $form = new LiquidacionForm($this->catalog());
        $stored = $this->repository()->find(10)->lines ?? [];

        $settlement = $form->settlement($this->posted(['lineas' => [['ingreso' => '13', 'cantidad' => '', 'valor' => 1000], ['ingreso' => '14', 'cantidad' => '', 'valor' => 2]]]), $stored);
        $this->assertSame([1000.0, 2.0], array_map(static fn (LiquidacionLine $line): float => (float) $line->value, $settlement->lines));

        $this->expectExceptionObject(new InvalidLiquidacion('La cantidad del ingreso 14 debe ser 1 o más.'));
        $form->settlement($this->posted(['lineas' => [['ingreso' => '14', 'cantidad' => '', 'valor' => 3]]]), $stored);
    }

    public function test_the_preview_accepts_what_is_still_missing(): void
    {
        $this->settlementDatabase();

        $draft = (new LiquidacionForm($this->catalog()))->draft(['fecha' => '2026-03-10', 'lineas' => 'no es json']);

        $this->assertSame(['', '', []], [$draft->thirdParty, $draft->concept, $draft->lines]);
    }
}
