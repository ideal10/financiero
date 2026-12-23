<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\VentaBienesServicios;

use Modules\Tesoreria\VentaBienesServicios\IngresoVentaForm;
use Modules\Tesoreria\VentaBienesServicios\InvalidIngresoVenta;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IngresoVentaRecorderTest extends TestCase
{
    use VentaBienesServiciosTables;

    private const string LINES = 'SELECT codigo, concepto, modulo, tipoconce, porcentaje, cuentapres, cuenta_clasificadora, estado, vigencia, fuente FROM tesoingresos_ventas_det ORDER BY id_det';

    public function test_crear_saves_the_income_with_the_next_code_and_audits_it(): void
    {
        $con = $this->saleDatabase();
        $this->storeSale($con, '08', 'OTRO');

        $code = $this->saleRecorder()->create(self::form(), $this->incomeAudit());

        $this->assertSame('09', $code);
        $this->assertSame([['09', 'ARRIENDO', 'S', 'S', '', 'normal', 'S', '1']], $this->rows($con, "SELECT * FROM tesoingresos_ventas WHERE codigo = '09'"));
        $this->assertSame([['09', '13', '4', 'S', '100', '1.1.01', 'C-1', 'S', '', '']], $this->rows($con, self::LINES));
        $this->assertSame([['09', '1500', '2026-12-21 15:30:00', 'S']], $this->rows($con, 'SELECT * FROM tesoingresos_ventas_precios'));
        $this->assertSame([['09', '1.2.1', 'S']], $this->rows($con, 'SELECT codigo, fuente, estado FROM tesoingresos_ventas_fuentes'));
        $this->assertSame(
            [['4', '86', '7', 'crear', 'Ingresos venta de bienes y servicios', '09', '{"cabecera":["Código|09","Nombre|ARRIENDO","Precio venta|1,500.00","Concepto IVA|1","Contabiliza liquidación|Si","Concepto contable|13","Cuenta presupuestal|1.1.01","Cuenta clasificadora|C-1","Fuentes|1.2.1","Tipo|Simple","Tipo ingreso|normal","Destino|"],"detalle":{"columnas":[],"contenido":[]}}']],
            $this->rows($con, 'SELECT modulo_id, opcion_id, usuario_id, accion, nombre_funcion, consecutivo, detalle FROM auditoria'),
        );
    }

    public function test_crear_leaves_the_sources_of_the_other_taxes_code_with_the_same_number(): void
    {
        // Diferencia a propósito: la legacy las desactivaba.
        $con = $this->saleDatabase();
        $con->query("INSERT INTO tesoingresos_fuentes (codigo, fuente, estado) VALUES ('01', '1.2.1', 'S')");

        $this->assertSame('01', $this->saleRecorder()->create(self::form(), $this->incomeAudit()));
        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesoingresos_fuentes'));
    }

    public function test_quirk_without_vat_it_stores_minus_one(): void
    {
        $con = $this->saleDatabase();

        $this->saleRecorder()->create(new IngresoVentaForm('SIN IVA', '0', '', 'N', '13'), $this->incomeAudit());

        $this->assertSame([['-1', 'N']], $this->rows($con, 'SELECT concepto_iva, gravado FROM tesoingresos_ventas'));
    }

    public function test_quirk_editar_replaces_the_lines_of_every_year_and_leaves_the_income_simple_and_normal(): void
    {
        $con = $this->saleDatabase();
        $this->storeSale($con, '01', 'VIEJO', 'N', 'sgr', 'C');
        $this->storeSale($con, '02', 'OTRO');
        $this->storeSaleLine($con, '01', '14', '1.9', '2024');
        $this->storeSaleLine($con, '01', '14', '1.9', '2025');
        $this->storeSaleLine($con, '02', '14', '1.9', '2025');

        $this->saleRecorder()->update('01', self::form(), $this->incomeAudit());

        $this->assertSame([['01', 'ARRIENDO', 'S', 'N', '', 'normal', 'S', '1']], $this->rows($con, "SELECT * FROM tesoingresos_ventas WHERE codigo = '01'"));
        $this->assertSame([
            ['02', '14', '4', 'S', '100', '1.9', '', 'S', '2025', ''],
            ['01', '13', '4', 'S', '100', '1.1.01', 'C-1', 'S', '', ''],
        ], $this->rows($con, self::LINES));
    }

    public function test_editar_writes_the_price_and_the_sources_only_when_they_change_and_audits_only_the_changes(): void
    {
        $con = $this->saleDatabase();
        $recorder = $this->saleRecorder();
        $recorder->create(self::form(), $this->incomeAudit());

        $recorder->update('01', self::form(), $this->incomeAudit());
        $this->assertSame([['1500', 'S']], $this->rows($con, 'SELECT precio, estado FROM tesoingresos_ventas_precios'));
        $this->assertSame([['1', 'S']], $this->rows($con, 'SELECT id, estado FROM tesoingresos_ventas_fuentes'));

        $recorder->update('01', self::form(price: '2000', sources: []), $this->incomeAudit());
        $this->assertSame([['1500', 'N'], ['2000', 'S']], $this->rows($con, 'SELECT precio, estado FROM tesoingresos_ventas_precios ORDER BY precio'));
        $this->assertSame([['1', 'N']], $this->rows($con, 'SELECT id, estado FROM tesoingresos_ventas_fuentes'));
        $this->assertSame([
            ['{"cabecera":["Código|01","Cambios|Ninguno"],"detalle":{"columnas":[],"contenido":[]}}'],
            ['{"cabecera":["Código|01","Precio venta|1,500.00 → 2,000.00","Fuentes|1.2.1 → (vacío)"],"detalle":{"columnas":[],"contenido":[]}}'],
        ], $this->rows($con, "SELECT detalle FROM auditoria WHERE accion = 'editar' ORDER BY id"));
    }

    public function test_an_unknown_code_is_refused(): void
    {
        $this->saleDatabase();
        $this->expectExceptionObject(new InvalidIngresoVenta('El ingreso no existe.'));

        $this->saleRecorder()->update('55', self::form(), $this->incomeAudit());
    }

    #[DataProvider('invalidForms')]
    public function test_a_value_outside_its_catalog_is_refused_and_nothing_is_written(IngresoVentaForm $form, string $message): void
    {
        $con = $this->saleDatabase();

        try {
            $this->saleRecorder()->create($form, $this->incomeAudit());
            $this->fail('Se guardó.');
        } catch (InvalidIngresoVenta $e) {
            $this->assertSame($message, $e->getMessage());
        }
        $this->assertSame([], $this->rows($con, 'SELECT * FROM tesoingresos_ventas'));
    }

    /**
     * @return iterable<string, array{IngresoVentaForm, string}>
     */
    public static function invalidForms(): iterable
    {
        yield 'concept' => [new IngresoVentaForm('A', '0', '', 'S', '10'), 'El concepto 10 no es un concepto contable de ingresos de tesorería.'];
        yield 'vat' => [new IngresoVentaForm('A', '0', '7', 'S', '13'), 'El concepto de IVA 7 no existe.'];
        yield 'account' => [new IngresoVentaForm('A', '0', '', 'S', '13', '7.7'), 'La cuenta presupuestal 7.7 no es una cuenta de ingresos seleccionada de detalle.'];
        yield 'missing classifier account' => [new IngresoVentaForm('A', '0', '', 'S', '13', '1.1.01'), 'Seleccione la cuenta de CUIN de la cuenta presupuestal.'];
        yield 'classifier account' => [new IngresoVentaForm('A', '0', '', 'S', '13', '1.1.01', 'X'), 'La cuenta clasificadora X no corresponde al clasificador de la cuenta presupuestal.'];
        yield 'source' => [new IngresoVentaForm('A', '0', '', 'S', '13', sources: ['8']), 'La fuente 8 no existe.'];
    }

    /**
     * @param  list<string>  $sources
     */
    private static function form(string $price = '1500', array $sources = ['1.2.1']): IngresoVentaForm
    {
        return new IngresoVentaForm('ARRIENDO', $price, '1', 'S', '13', '1.1.01', 'C-1', $sources);
    }
}
