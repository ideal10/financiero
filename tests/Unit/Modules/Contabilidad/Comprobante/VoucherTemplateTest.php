<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Comprobante;

use Modules\Contabilidad\Comprobante\VoucherLine;
use Modules\Contabilidad\Comprobante\VoucherNames;
use Modules\Contabilidad\Comprobante\VoucherTemplate;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * The template keeps the legacy columns and rows, and loading it checks
 * every line's codes.
 */
final class VoucherTemplateTest extends TestCase
{
    use VoucherDatabase;

    public function test_the_template_has_the_legacy_columns_on_row_3(): void
    {
        $sheet = VoucherTemplate::build()->getActiveSheet();

        $this->assertSame(['Número cuenta', 'Documento tercero', 'Centro costo', 'Detalle', 'Valor debito', 'Valor credito'], $sheet->rangeToArray('A3:F3')[0]);
        $this->assertSame('FORMATO CARGUE DE COMPROBANTE CONTABLE', $sheet->getCell('A2')->getValue());
        $this->assertSame(VoucherTemplate::FIRST_ROW, 4);
    }

    public function test_a_filled_template_gives_its_lines_skipping_blank_rows(): void
    {
        $sheet = VoucherTemplate::build()->getActiveSheet();
        $sheet->fromArray([
            [110505001, 1001, 1, '  Pago   de caja ', 1500.756, null],
            [null, null, null, null, null, null],
            ['240501001', '1001', '01', 'Cuenta por pagar', null, '1500.76'],
        ], null, 'A4', true);

        $lines = VoucherTemplate::read($sheet, new VoucherNames($this->database()), fn (string $text): string => strtoupper(trim($text)));

        $this->assertEquals([
            new VoucherLine('110505001', '1001', '01', 'PAGO   DE CAJA', '1500.76', '0', 'CAJA PRINCIPAL', 'ANA PEREZ', 'CENTRAL'),
            new VoucherLine('240501001', '1001', '01', 'CUENTA POR PAGAR', '0', '1500.76', 'CUENTAS POR PAGAR', 'ANA PEREZ', 'CENTRAL'),
        ], $lines);
    }

    public function test_the_first_unknown_code_refuses_the_template_with_its_row(): void
    {
        $names = new VoucherNames($this->database());
        $cases = [
            [[1105, 1001, '01', 'MAYOR', 10, 0], 'La cuenta 1105 en la fila 4 no existe'],
            [[110505001, 2002, '01', 'X', 10, 0], 'El tercero 2002 en la fila 4 no existe'],
            [[110505001, 1001, 7, 'X', 10, 0], 'El centro de costo 07 en la fila 4 no esta creado'],
        ];

        foreach ($cases as [$row, $message]) {
            $sheet = VoucherTemplate::build()->getActiveSheet();
            $sheet->fromArray([$row], null, 'A4', true);

            $this->assertStringStartsWith($message, (string) VoucherTemplate::read($sheet, $names, fn (string $text): string => $text));
        }
    }

    public function test_an_empty_template_gives_no_lines(): void
    {
        $this->assertSame([], VoucherTemplate::read(VoucherTemplate::build()->getActiveSheet(), new VoucherNames($this->database()), fn (string $text): string => $text));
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
