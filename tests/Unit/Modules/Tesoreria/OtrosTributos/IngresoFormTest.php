<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\OtrosTributos;

use Modules\Tesoreria\OtrosTributos\IngresoForm;
use Modules\Tesoreria\OtrosTributos\IngresoLinea;
use Modules\Tesoreria\OtrosTributos\InvalidIngreso;
use PHPUnit\Framework\TestCase;

final class IngresoFormTest extends TestCase
{
    public function test_a_compound_form_is_read_with_its_lines(): void
    {
        $form = IngresoForm::fromInput(self::input());

        $this->assertSame(['ESTAMPILLA', 'C', false, 'M', 'normal', 'S', true, '1500.5'], [$form->name, $form->type, $form->thirdParty, $form->destination, $form->incomeType, $form->accounted, $form->affectsBudget, $form->price]);
        $this->assertEquals([
            new IngresoLinea('13', '60', '1.1.01', 'C-1', '1.2.1', '16'),
            new IngresoLinea('14', '40', '1.1.02', '', '', '16'),
        ], $form->lines);
        $this->assertSame([2, 2], [$form->thirdPartyValue(), $form->affectsBudgetValue()]);
        $this->assertSame([], $form->sources);
    }

    public function test_a_code_of_third_parties_or_that_does_not_affect_the_budget_keeps_no_account_classifier_or_source(): void
    {
        foreach ([['tercero' => '1'], ['presupuesto' => '1']] as $change) {
            $form = IngresoForm::fromInput(self::input($change));

            $this->assertEquals([new IngresoLinea('13', '60', section: '16'), new IngresoLinea('14', '40', section: '16')], $form->lines);
        }
    }

    public function test_a_simple_code_that_posts_to_the_budget_keeps_its_sources_without_repeats(): void
    {
        $form = IngresoForm::fromInput(self::input(['tipo' => 'S', 'lineas' => json_encode([self::line('13', '100', '1.1.01')]), 'fuentes' => json_encode(['1.2.1', '1.2.1', ' ', '9.9'])]));

        $this->assertSame(['1.2.1', '9.9'], $form->sources);
        $this->assertSame('1.2.1, 9.9', $form->auditHeader()['Fuentes']);
    }

    public function test_the_sources_are_dropped_for_a_compound_code_and_for_a_simple_one_that_does_not_post_to_the_budget(): void
    {
        $this->assertSame([], IngresoForm::fromInput(self::input(['fuentes' => '["1.2.1"]']))->sources);
        $this->assertSame([], IngresoForm::fromInput(self::input(['tipo' => 'S', 'presupuesto' => '1', 'lineas' => json_encode([self::line('13', '100', '')]), 'fuentes' => '["1.2.1"]']))->sources);
    }

    public function test_a_blank_price_is_zero_and_thousands_separators_are_dropped(): void
    {
        $this->assertSame('0', IngresoForm::fromInput(self::input(['precio' => '']))->price);
        $this->assertSame('1200000', IngresoForm::fromInput(self::input(['precio' => '1,200,000']))->price);
    }

    public function test_the_audit_header_shows_the_labels_of_the_form(): void
    {
        $this->assertSame([
            'Nombre' => 'ESTAMPILLA',
            'Tipo' => 'Compuesto',
            'Terceros' => 'No',
            'Destino' => 'MUNICIPAL',
            'Tipo ingreso' => 'Normal',
            'Contabilizar liquidación' => 'Si',
            'Afecta presupuesto' => 'Si',
            'Precio venta' => '1,500.50',
            'Fuentes' => '',
        ], IngresoForm::fromInput(self::input())->auditHeader());
    }

    /**
     * @return iterable<string, array{0: array<string, string>, 1: string}>
     */
    public static function invalidForms(): iterable
    {
        yield 'no name' => [['nombre' => '  '], 'Escriba el nombre del ingreso.'];
        yield 'long name' => [['nombre' => str_repeat('A', 201)], 'El nombre del ingreso admite hasta 200 caracteres.'];
        yield 'type' => [['tipo' => 'X'], 'Seleccione el tipo del ingreso.'];
        yield 'third party' => [['tercero' => ''], 'Indique si el ingreso es de terceros.'];
        yield 'destination' => [['destino' => '1'], 'Seleccione el destino del ingreso.'];
        yield 'income type' => [['tipo_ingreso' => 'otro'], 'Seleccione el tipo de ingreso.'];
        yield 'accounted' => [['contabilizar' => ''], 'Indique si se contabiliza la liquidación.'];
        yield 'budget' => [['presupuesto' => '0'], 'Indique si el ingreso afecta presupuesto.'];
        yield 'price' => [['precio' => '-1'], 'El precio de venta debe ser un número mayor o igual a 0.'];
        yield 'no lines' => [['lineas' => '[]'], 'Agregue al menos una línea de detalle.'];
        yield 'no concept' => [['lineas' => json_encode([self::line('', '100', '1.1.01')])], 'Cada línea debe tener concepto contable.'];
        yield 'zero percent' => [['lineas' => json_encode([self::line('13', '0', '1.1.01')])], 'El porcentaje debe ser un número mayor que 0 de hasta 5 caracteres.'];
        yield 'long percent' => [['lineas' => json_encode([self::line('13', '33.333', '1.1.01')])], 'El porcentaje debe ser un número mayor que 0 de hasta 5 caracteres.'];
        yield 'over 100' => [['lineas' => json_encode([self::line('13', '60', '1.1.01'), self::line('14', '40.5', '1.1.02')])], 'La suma de porcentajes no debe ser mayor a 100.'];
        yield 'a single line over 100' => [['lineas' => json_encode([self::line('13', '150', '1.1.01')])], 'La suma de porcentajes no debe ser mayor a 100.'];
        yield 'compound line without account' => [['lineas' => json_encode([self::line('13', '60', '1.1.01'), self::line('14', '40', '')])], 'Línea 2: elija la cuenta presupuestal.'];
        yield 'simple with two lines' => [['tipo' => 'S'], 'Un ingreso simple tiene una sola línea de detalle.'];
        yield 'simple over 100' => [['tipo' => 'S', 'lineas' => json_encode([self::line('13', '101', '1.1.01')]), 'fuentes' => '["1.2.1"]'], 'El porcentaje no puede ser mayor a 100.'];
        yield 'simple without account' => [['tipo' => 'S', 'lineas' => json_encode([self::line('13', '100', '')]), 'fuentes' => '["1.2.1"]'], 'Elija la cuenta presupuestal.'];
        yield 'simple without sources' => [['tipo' => 'S', 'lineas' => json_encode([self::line('13', '100', '1.1.01')])], 'Agregue al menos una fuente.'];
    }

    /**
     * @param  array<string, string>  $change
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalidForms')]
    public function test_an_invalid_form_is_refused(array $change, string $message): void
    {
        $this->expectExceptionObject(new InvalidIngreso($message));

        IngresoForm::fromInput(self::input($change));
    }

    public function test_a_compound_line_without_account_is_accepted_when_the_code_does_not_post_to_the_budget(): void
    {
        $form = IngresoForm::fromInput(self::input(['presupuesto' => '1', 'lineas' => json_encode([self::line('13', '100', '')])]));

        $this->assertCount(1, $form->lines);
    }

    /**
     * @param  array<string, string>  $change
     * @return array<string, string>
     */
    private static function input(array $change = []): array
    {
        return $change + [
            'nombre' => ' ESTAMPILLA ',
            'tipo' => 'C',
            'tercero' => '2',
            'destino' => 'M',
            'tipo_ingreso' => 'normal',
            'contabilizar' => 'S',
            'presupuesto' => '2',
            'precio' => '1500.5',
            'lineas' => json_encode([
                ['clasificadora' => 'C-1', 'fuente' => '1.2.1'] + self::line('13', '60', '1.1.01'),
                self::line('14', '40', '1.1.02'),
            ]),
            'fuentes' => '[]',
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function line(string $concept, string $percentage, string $account): array
    {
        return ['concepto' => $concept, 'porcentaje' => $percentage, 'cuenta' => $account, 'clasificadora' => '', 'fuente' => '', 'seccion' => '16'];
    }
}
