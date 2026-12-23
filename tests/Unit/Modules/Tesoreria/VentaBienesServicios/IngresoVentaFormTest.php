<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\VentaBienesServicios;

use Modules\Tesoreria\VentaBienesServicios\IngresoVentaForm;
use Modules\Tesoreria\VentaBienesServicios\InvalidIngresoVenta;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IngresoVentaFormTest extends TestCase
{
    private const array INPUT = ['nombre' => ' ARRIENDO ', 'precio' => '1,500.50', 'iva' => '1', 'contabilizar' => 'S', 'concepto' => '13', 'cuenta' => '1.1.01', 'clasificadora' => 'C-1', 'fuentes' => '["1.2.1","1.2.1",""]'];

    public function test_it_cleans_the_input(): void
    {
        $this->assertEquals(new IngresoVentaForm('ARRIENDO', '1500.50', '1', 'S', '13', '1.1.01', 'C-1', ['1.2.1']), IngresoVentaForm::fromInput(self::INPUT));
    }

    public function test_the_vat_the_account_and_the_sources_are_optional_and_no_account_means_no_classifier_account(): void
    {
        $this->assertEquals(
            new IngresoVentaForm('ARRIENDO', '0', '', 'S', '13'),
            IngresoVentaForm::fromInput(['precio' => '', 'iva' => '-1', 'cuenta' => '', 'fuentes' => ''] + self::INPUT),
        );
    }

    /**
     * @param  array<string, string>  $change
     */
    #[DataProvider('invalidInputs')]
    public function test_it_names_the_field_that_fails(array $change, string $message): void
    {
        $this->expectExceptionObject(new InvalidIngresoVenta($message));

        IngresoVentaForm::fromInput($change + self::INPUT);
    }

    /**
     * @return iterable<string, array{array<string, string>, string}>
     */
    public static function invalidInputs(): iterable
    {
        yield 'name' => [['nombre' => ' '], 'Escriba el nombre del ingreso.'];
        yield 'long name' => [['nombre' => str_repeat('a', 201)], 'El nombre del ingreso admite hasta 200 caracteres.'];
        yield 'price' => [['precio' => '-1'], 'El precio de venta debe ser un número mayor o igual a 0.'];
        yield 'accounted' => [['contabilizar' => ''], 'Indique si se contabiliza la liquidación.'];
        yield 'the unselected concept the legacy page saved' => [['concepto' => '-1'], 'Seleccione el concepto contable.'];
    }
}
