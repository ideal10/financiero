<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Adquisiciones;

use Modules\Almacen\Adquisiciones\CarguePaaValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CarguePaaValidatorTest extends TestCase
{
    use LineasPaa;

    public function test_a_complete_line_has_no_errors(): void
    {
        $this->assertSame([], $this->validator()->errors(self::linea()));
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    #[DataProvider('mistakes')]
    public function test_each_mistake_is_told_by_its_field(array $changes, string $field, string $message): void
    {
        $this->assertSame([$field => $message], $this->validator()->errors(self::linea($changes)));
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function mistakes(): array
    {
        return [
            'no code' => [['codes' => ''], 'codes', 'Escriba por lo menos un código UNSPSC.'],
            'short code' => [['codes' => '8011170'], 'codes', 'Deben tener 8 dígitos: 8011170.'],
            'unknown code' => [['codes' => '80111701 99999999'], 'codes', 'No existen en el catálogo: 99999999.'],
            'no description' => [['description' => ' '], 'description', 'La descripción no puede estar en blanco.'],
            'long responsible' => [['responsible' => str_repeat('x', 256)], 'responsible', 'El responsable tiene 256 caracteres; el máximo es 255.'],
            'month' => [['month' => '', 'month_text' => 'Abrl'], 'month', 'No se reconoce el mes «Abrl».'],
            'duration' => [['months' => 0, 'duration_text' => ''], 'duration', 'Falta la duración.'],
            'method' => [['method' => '', 'method_text' => 'MENOR'], 'method', 'No se reconoce la modalidad «MENOR».'],
            'source' => [['source' => '99', 'source_text' => 'SGP 2026'], 'source', 'No se reconoce la fuente «SGP 2026».'],
            'current year over the total' => [['current_year' => 66000001], 'current_year', 'El valor en la vigencia no puede ser mayor que el valor total.'],
            'future years without status' => [['future_years' => 'Si'], 'future', 'Si requiere vigencias futuras, el estado no puede ser NA.'],
            'status without future years' => [['future_status' => 'Aprobadas'], 'future', 'Si no requiere vigencias futuras, el estado debe ser NA.'],
            'future years unanswered' => [['future_years' => ''], 'future', 'Indique si requiere vigencias futuras.'],
        ];
    }

    public function test_a_line_the_year_already_has_must_be_accepted(): void
    {
        $validator = $this->validator([['number' => '7', 'description' => 'CONTADOR DEL MUNICIPIO.', 'total' => 66000000.0]]);

        $this->assertSame(['existing' => 'Ya existe en la vigencia con el PAA 7.'], $validator->errors(self::linea()));
        $this->assertSame([], $validator->errors(self::linea(['accepts_existing' => true])));
    }

    public function test_the_same_description_with_another_value_is_only_a_warning(): void
    {
        $validator = $this->validator([['number' => '7', 'description' => 'CONTADOR DEL MUNICIPIO', 'total' => 1000.0]]);

        $this->assertSame([], $validator->errors(self::linea()));
        $this->assertSame('El PAA 7 de la vigencia tiene la misma descripción con otro valor ($1.000,00).', $validator->warning(self::linea()));
    }

    /**
     * @param  list<array{number: string, description: string, total: float}>  $existing
     */
    private function validator(array $existing = []): CarguePaaValidator
    {
        return new CarguePaaValidator(['12'], ['1'], ['80111701' => true, '93141501' => true], $existing);
    }
}
