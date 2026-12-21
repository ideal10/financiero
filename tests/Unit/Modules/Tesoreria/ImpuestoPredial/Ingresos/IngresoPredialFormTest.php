<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ImpuestoPredial\Ingresos;

use Modules\Tesoreria\ImpuestoPredial\Ingresos\IngresoPredialForm;
use Modules\Tesoreria\ImpuestoPredial\Ingresos\IngresoPredialLinea;
use Modules\Tesoreria\ImpuestoPredial\Ingresos\InvalidIngresoPredial;
use PHPUnit\Framework\TestCase;

final class IngresoPredialFormTest extends TestCase
{
    public function test_the_form_reads_the_name_and_the_posted_lines(): void
    {
        $form = IngresoPredialForm::fromInput([
            'nombre' => '  ALUMBRADO  ',
            'lineas' => json_encode([['concepto' => '34', 'cuenta' => '1.1.01', 'clasificadora' => 'C-1', 'fuente' => '1.2.1', 'porcentaje' => '100']]),
        ]);

        $this->assertSame('ALUMBRADO', $form->name);
        $this->assertEquals([new IngresoPredialLinea('34', '1.1.01', 'C-1', '1.2.1', '100')], $form->lines);
    }

    public function test_a_line_needs_only_a_concept_and_a_percentage(): void
    {
        $this->assertEquals(new IngresoPredialLinea('33', '', '', '', '0'), IngresoPredialLinea::fromInput(['concepto' => '33', 'porcentaje' => '0']));
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidForms(): array
    {
        $line = ['concepto' => '34', 'porcentaje' => '100'];

        return [
            'no name' => [['nombre' => ' ', 'lineas' => json_encode([$line])], 'Escriba el nombre del ingreso.'],
            'long name' => [['nombre' => str_repeat('A', 201), 'lineas' => json_encode([$line])], 'El nombre del ingreso admite hasta 200 caracteres.'],
            'no lines' => [['nombre' => 'X', 'lineas' => '[]'], 'Agregue al menos una línea de detalle.'],
            'bad json' => [['nombre' => 'X', 'lineas' => '{'], 'Agregue al menos una línea de detalle.'],
            'no concept' => [['nombre' => 'X', 'lineas' => json_encode([['concepto' => '-1', 'porcentaje' => '100']])], 'Cada línea debe tener concepto contable.'],
            'no percentage' => [['nombre' => 'X', 'lineas' => json_encode([['concepto' => '34', 'porcentaje' => '']])], 'El porcentaje de cada línea debe ser un número de hasta 5 caracteres.'],
            'text percentage' => [['nombre' => 'X', 'lineas' => json_encode([['concepto' => '34', 'porcentaje' => 'cien']])], 'El porcentaje de cada línea debe ser un número de hasta 5 caracteres.'],
            'long percentage' => [['nombre' => 'X', 'lineas' => json_encode([['concepto' => '34', 'porcentaje' => '33.333']])], 'El porcentaje de cada línea debe ser un número de hasta 5 caracteres.'],
            'negative percentage' => [['nombre' => 'X', 'lineas' => json_encode([['concepto' => '34', 'porcentaje' => '-1']])], 'El porcentaje de cada línea debe ser un número de hasta 5 caracteres.'],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalidForms')]
    public function test_an_incomplete_form_is_refused(array $input, string $message): void
    {
        $this->expectExceptionObject(new InvalidIngresoPredial($message));

        IngresoPredialForm::fromInput($input);
    }
}
