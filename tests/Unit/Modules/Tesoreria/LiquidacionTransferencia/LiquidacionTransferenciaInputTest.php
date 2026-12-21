<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\LiquidacionTransferencia;

use Modules\Tesoreria\LiquidacionTransferencia\CambioLiquidacionTransferencia;
use Modules\Tesoreria\LiquidacionTransferencia\InvalidLiquidacionTransferencia;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaLineInput;
use Modules\Tesoreria\LiquidacionTransferencia\NuevaLiquidacionTransferencia;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LiquidacionTransferenciaInputTest extends TestCase
{
    public function test_crear_is_read_with_its_lines_as_a_json_list(): void
    {
        $settlement = NuevaLiquidacionTransferencia::fromInput($this->input(['detalle' => json_encode([
            ['ingreso' => '13', 'seccion' => '16', 'fuente' => '1.2.3', 'valor' => '600.25'],
            ['ingreso' => ' 14 ', 'seccion' => '21', 'valor' => 400],
        ])]));

        $this->assertSame(['2026-03-10', '892', true, true, 'APORTES DE ABRIL'], [$settlement->date, $settlement->thirdParty, $settlement->accounted, $settlement->withFunds, $settlement->concept]);
        $this->assertEquals([new LiquidacionTransferenciaLineInput('13', '16', '1.2.3', '600.25'), new LiquidacionTransferenciaLineInput('14', '21', '', '400')], $settlement->lines);
    }

    public function test_lines_may_also_come_as_an_array(): void
    {
        $settlement = NuevaLiquidacionTransferencia::fromInput($this->input(['detalle' => [['ingreso' => '13', 'seccion' => '16', 'fuente' => '', 'valor' => '1']]]));

        $this->assertCount(1, $settlement->lines);
    }

    public function test_causacion_two_is_not_accounted_and_ssf_is_without_financing(): void
    {
        $settlement = NuevaLiquidacionTransferencia::fromInput($this->input(['causacion' => '2', 'mediopago' => 'SSF']));

        $this->assertSame([false, false], [$settlement->accounted, $settlement->withFunds]);
    }

    public function test_legacy_quirk_the_concept_is_cleaned_and_uppercased_without_touching_what_replacechar_does_not_know(): void
    {
        // replaceChar() removes accents, commas and semicolons; strClean() quotes and script fragments;
        // strtoupper() leaves the letters it does not know (ğ) as they are.
        $settlement = NuevaLiquidacionTransferencia::fromInput($this->input(['concepto' => "  Cañón,  de  'Aportes'; ğ <script>x  "]));

        $this->assertSame('CANON DE APORTES ğ X', $settlement->concept);
    }

    public function test_the_concept_is_not_given_the_prefix_here(): void
    {
        $this->assertSame('APORTES', NuevaLiquidacionTransferencia::fromInput($this->input(['causacion' => '2', 'concepto' => 'aportes']))->concept);
    }

    public function test_cambio_reads_the_number_and_has_no_concept(): void
    {
        $change = CambioLiquidacionTransferencia::fromInput($this->input(['consecutivo' => '10', 'concepto' => 'ignored']));

        $this->assertSame([10, '2026-03-10', '892'], [$change->number, $change->date, $change->thirdParty]);
        $this->assertFalse(property_exists($change, 'concept'));
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalid(): array
    {
        return [
            'no date' => [['fecha' => ''], 'La fecha es obligatoria.'],
            'date not Y-m-d' => [['fecha' => '10/03/2026'], 'La fecha es obligatoria.'],
            'impossible date' => [['fecha' => '2026-02-30'], 'La fecha es obligatoria.'],
            'no third party' => [['tercero' => ' '], 'El tercero es obligatorio.'],
            'no accounting' => [['causacion' => ''], 'La causación contable no es válida.'],
            'accounting 3' => [['causacion' => '3'], 'La causación contable no es válida.'],
            'no payment medium' => [['mediopago' => ''], 'El medio de pago no es válido.'],
            'lowercase payment medium' => [['mediopago' => 'csf'], 'El medio de pago no es válido.'],
            'no concept' => [['concepto' => ''], 'El concepto es obligatorio.'],
            'only quotes in the concept' => [['concepto' => "''"], 'El concepto es obligatorio.'],
            'no lines' => [['detalle' => '[]'], 'Debe agregar al menos un ingreso al detalle.'],
            'lines not json' => [['detalle' => 'x'], 'Debe agregar al menos un ingreso al detalle.'],
            'no income' => [['detalle' => [['ingreso' => '', 'seccion' => '16', 'valor' => '1']]], 'El ingreso de la línea 1 es obligatorio.'],
            'no section' => [['detalle' => [['ingreso' => '13', 'valor' => '1']]], 'La sección presupuestal de la línea 1 es obligatoria.'],
            'no value' => [['detalle' => [['ingreso' => '13', 'seccion' => '16', 'valor' => '1'], ['ingreso' => '13', 'seccion' => '16']]], 'El valor de la línea 2 debe ser un número mayor a cero.'],
            'zero value' => [['detalle' => [['ingreso' => '13', 'seccion' => '16', 'valor' => '0']]], 'El valor de la línea 1 debe ser un número mayor a cero.'],
            'negative value' => [['detalle' => [['ingreso' => '13', 'seccion' => '16', 'valor' => '-5']]], 'El valor de la línea 1 debe ser un número mayor a cero.'],
            'text value' => [['detalle' => [['ingreso' => '13', 'seccion' => '16', 'valor' => '1,5']]], 'El valor de la línea 1 debe ser un número mayor a cero.'],
        ];
    }

    /**
     * @param  array<string, mixed>  $override
     */
    #[DataProvider('invalid')]
    public function test_what_is_missing_or_wrong_is_refused_with_what_to_correct(array $override, string $message): void
    {
        $this->expectException(InvalidLiquidacionTransferencia::class);
        $this->expectExceptionMessage($message);

        NuevaLiquidacionTransferencia::fromInput($this->input($override));
    }

    public function test_cambio_refuses_a_missing_number(): void
    {
        $this->expectException(InvalidLiquidacionTransferencia::class);

        CambioLiquidacionTransferencia::fromInput($this->input(['consecutivo' => '0']));
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function input(array $override = []): array
    {
        return $override + [
            'consecutivo' => '10', 'fecha' => '2026-03-10', 'tercero' => '892', 'causacion' => '1', 'mediopago' => 'CSF', 'concepto' => 'Aportes de abril',
            'detalle' => [['ingreso' => '13', 'seccion' => '16', 'fuente' => '1.2.3', 'valor' => '600.25']],
        ];
    }
}
