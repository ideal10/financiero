<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Comprobante;

use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteNames;
use Modules\Contabilidad\Comprobante\PlantillaComprobante;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * The template keeps the legacy columns and rows, and loading it checks
 * every line's codes.
 */
final class PlantillaComprobanteTest extends TestCase
{
    use VoucherDatabase;

    public function test_the_template_has_the_legacy_columns_on_row_3(): void
    {
        $sheet = PlantillaComprobante::build()->getActiveSheet();

        $this->assertSame(['Número cuenta', 'Documento tercero', 'Centro costo', 'Detalle', 'Valor debito', 'Valor credito'], $sheet->rangeToArray('A3:F3')[0]);
        $this->assertSame('FORMATO CARGUE DE COMPROBANTE CONTABLE', $sheet->getCell('A2')->getValue());
        $this->assertSame(PlantillaComprobante::FIRST_ROW, 4);
    }

    public function test_a_filled_template_gives_its_lines_skipping_blank_rows(): void
    {
        $sheet = PlantillaComprobante::build()->getActiveSheet();
        $sheet->fromArray([
            [110505001, 1001, 1, '  Pago   de caja ', 1500.756, null],
            [null, null, null, null, null, null],
            ['240501001', '1001', '01', 'Cuenta por pagar', null, '1500.76'],
        ], null, 'A4', true);

        $lines = PlantillaComprobante::read($sheet, $this->names(), fn (string $text): string => strtoupper(trim($text)));

        $this->assertEquals([
            new ComprobanteLine('110505001', '1001', '01', 'PAGO   DE CAJA', '1500.76', '0', 'CAJA PRINCIPAL', 'ANA PEREZ', 'CENTRAL'),
            new ComprobanteLine('240501001', '1001', '01', 'CUENTA POR PAGAR', '0', '1500.76', 'CUENTAS POR PAGAR', 'ANA PEREZ', 'CENTRAL'),
        ], $lines);
    }

    public function test_the_first_unknown_code_refuses_the_template_with_its_row(): void
    {
        $names = $this->names();
        $cases = [
            [[1105, 1001, '01', 'MAYOR', 10, 0], 'La cuenta 1105 en la fila 4 no existe'],
            [[110505001, 2002, '01', 'X', 10, 0], 'El tercero 2002 en la fila 4 no existe'],
            [[110505001, 1001, 7, 'X', 10, 0], 'El centro de costo 07 en la fila 4 no esta creado'],
        ];

        foreach ($cases as [$row, $message]) {
            $sheet = PlantillaComprobante::build()->getActiveSheet();
            $sheet->fromArray([$row], null, 'A4', true);

            $this->assertStringStartsWith($message, (string) PlantillaComprobante::read($sheet, $names, fn (string $text): string => $text));
        }
    }

    public function test_an_empty_template_gives_no_lines(): void
    {
        $this->assertSame([], PlantillaComprobante::read(PlantillaComprobante::build()->getActiveSheet(), $this->names(), fn (string $text): string => $text));
    }

    private function names(): ComprobanteNames
    {
        $this->database();

        return new ComprobanteNames($this->throwawayConnection());
    }

    private function database(): mysqli
    {
        $con = $this->voucherDatabase();
        $con->query("INSERT INTO cuentasnicsp VALUES ('1105', 'CAJA', 'DEBITO', 'N', 'N', 'Mayor', 'S'), ('110505001', 'CAJA PRINCIPAL', 'DEBITO', 'N', 'N', 'Auxiliar', 'S'), ('240501001', 'CUENTAS POR PAGAR', 'CREDITO', 'N', 'N', 'Auxiliar', 'S')");
        $con->query("INSERT INTO terceros (nombre1, nombre2, apellido1, apellido2, razonsocial, cedulanit) VALUES ('ANA', '', 'PEREZ', '', '', '1001')");
        $con->query("INSERT INTO centrocosto VALUES ('01', 'CENTRAL', 'S')");

        return $con;
    }
}
