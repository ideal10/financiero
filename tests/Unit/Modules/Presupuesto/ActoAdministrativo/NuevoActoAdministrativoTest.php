<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ActoAdministrativo;

use Modules\Presupuesto\ActoAdministrativo\InvalidActoAdministrativo;
use Modules\Presupuesto\ActoAdministrativo\NuevoActoAdministrativo;
use Modules\Presupuesto\ActoAdministrativo\TipoActo;
use Modules\Presupuesto\ActoAdministrativo\TipoAcuerdo;
use PHPUnit\Framework\TestCase;

final class NuevoActoAdministrativoTest extends TestCase
{
    public function test_a_modification_keeps_its_three_values_and_takes_the_fiscal_year_from_the_date(): void
    {
        $act = NuevoActoAdministrativo::fromInput($this->input(['initial' => '900', 'addition' => '1,500.25', 'reduction' => '', 'transfer' => '30']));

        $this->assertSame(TipoActo::Decreto, $act->actType);
        $this->assertSame(TipoAcuerdo::Modificacion, $act->agreementType);
        $this->assertSame([0.0, 1500.25, 0.0, 30.0], [$act->initial, $act->addition, $act->reduction, $act->transfer]);
        $this->assertSame(['2025', 12, 'Traslado de gastos'], [$act->fiscalYear(), $act->number, $act->description]);
    }

    public function test_an_initial_act_keeps_only_the_initial_value(): void
    {
        $act = NuevoActoAdministrativo::fromInput($this->input(['agreement_type' => 'I', 'initial' => '1000', 'addition' => '5']));

        $this->assertSame([1000.0, 0.0, 0.0, 0.0], [$act->initial, $act->addition, $act->reduction, $act->transfer]);
    }

    public function test_the_required_fields_report_their_own_message(): void
    {
        $errors = $this->errors(['date' => '', 'act_type' => '', 'agreement_type' => 'X', 'number' => '', 'description' => '  ']);

        $this->assertSame([
            'date' => ['La fecha es obligatoria.'],
            'act_type' => ['Seleccione el tipo de acto.'],
            'agreement_type' => ['Seleccione el tipo de acuerdo.'],
            'number' => ['El número es obligatorio.'],
            'description' => ['La descripción es obligatoria.'],
        ], $errors);
    }

    public function test_the_column_limits_and_negative_values_are_refused(): void
    {
        $errors = $this->errors(['date' => '2025-02-30', 'number' => '32768', 'description' => str_repeat('a', 201), 'reduction' => '-1', 'transfer' => 'abc']);

        $this->assertSame(['La fecha no es válida.'], $errors['date']);
        $this->assertSame(['El número debe ser un entero entre 1 y 32767.'], $errors['number']);
        $this->assertSame(['La descripción no puede tener más de 200 caracteres.'], $errors['description']);
        $this->assertSame(['El valor debe ser un número mayor o igual a cero.'], $errors['reduction']);
        $this->assertArrayHasKey('transfer', $errors);
        $this->assertCount(200, mb_str_split(NuevoActoAdministrativo::fromInput($this->input(['description' => str_repeat('ñ', 200)]))->description));
    }

    /**
     * @param  array<string, string>  $values
     * @return array<string, string>
     */
    private function input(array $values = []): array
    {
        return [
            'date' => '2025-06-30', 'act_type' => '3', 'agreement_type' => 'M', 'number' => '12', 'description' => ' Traslado de gastos ',
            'initial' => '0', 'addition' => '0', 'reduction' => '0', 'transfer' => '0', ...$values,
        ];
    }

    /**
     * @param  array<string, string>  $values
     * @return array<string, list<string>>
     */
    private function errors(array $values): array
    {
        try {
            NuevoActoAdministrativo::fromInput($this->input($values));
        } catch (InvalidActoAdministrativo $e) {
            $this->assertSame('Por favor, revise los campos.', $e->getMessage());

            return $e->errors;
        }
        $this->fail('Se esperaba InvalidActoAdministrativo.');
    }
}
