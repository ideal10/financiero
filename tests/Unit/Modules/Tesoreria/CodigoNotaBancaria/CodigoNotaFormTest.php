<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CodigoNotaBancaria;

use Modules\Tesoreria\CodigoNotaBancaria\CodigoNotaForm;
use Modules\Tesoreria\CodigoNotaBancaria\ConfiguracionNota;
use Modules\Tesoreria\CodigoNotaBancaria\InvalidCodigoNota;
use Modules\Tesoreria\CodigoNotaBancaria\TipoCodigo;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CodigoNotaFormTest extends TestCase
{
    private const array INCOME = ['nombre' => ' intereses  educación ', 'tipo' => 'I', 'vigencia' => '2026', 'concepto' => '04', 'presupuesto' => 'S', 'cuenta' => '1.1.01', 'fuente' => '1.2.1', 'clasificadora' => 'C-1'];

    public function test_un_ingreso_lleva_su_rubro_y_el_nombre_queda_en_mayusculas(): void
    {
        $form = CodigoNotaForm::fromInput(self::INCOME, 2026);

        $this->assertSame('INTERESES EDUCACIÓN', $form->name);
        $this->assertSame(TipoCodigo::Ingreso, $form->type);
        $this->assertEquals(new ConfiguracionNota('2026', '04', '1.1.01', '1.2.1', 'C-1'), $form->settings);
    }

    public function test_un_gasto_y_un_ingreso_que_no_entra_al_presupuesto_quedan_sin_rubro(): void
    {
        // Diferencia a propósito: la legacy guardaba el rubro que hubiera quedado de cuando era ingreso.
        foreach ([['tipo' => 'G'], ['presupuesto' => 'N']] as $change) {
            $this->assertEquals(new ConfiguracionNota('2026', '04'), CodigoNotaForm::fromInput([...self::INCOME, ...$change], 2026)->settings);
        }
    }

    /**
     * @param  array<string, mixed>  $change
     */
    #[DataProvider('invalid')]
    public function test_dice_el_primer_campo_que_falla(array $change, string $message): void
    {
        $this->expectExceptionObject(new InvalidCodigoNota($message));

        CodigoNotaForm::fromInput([...self::INCOME, ...$change], 2026);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalid(): iterable
    {
        yield 'sin nombre' => [['nombre' => ' '], 'Escriba el nombre.'];
        yield 'nombre que no es texto' => [['nombre' => ['x']], 'Escriba el nombre.'];
        yield 'nombre largo' => [['nombre' => str_repeat('a', 201)], 'El nombre admite hasta 200 caracteres.'];
        yield 'tipo' => [['tipo' => 'X'], 'Escoja si es un gasto o un ingreso.'];
        yield 'año muy viejo' => [['vigencia' => '2024'], 'Escoja desde qué año rige.'];
        yield 'año muy lejano' => [['vigencia' => '2028'], 'Escoja desde qué año rige.'];
        yield 'concepto' => [['concepto' => ''], 'Seleccione el concepto contable.'];
        yield 'presupuesto' => [['presupuesto' => ''], 'Indique si el ingreso entra al presupuesto.'];
        yield 'cuenta' => [['cuenta' => ''], 'Escoja el rubro de ingresos con su fuente.'];
        yield 'fuente' => [['fuente' => ''], 'Escoja el rubro de ingresos con su fuente.'];
    }
}
