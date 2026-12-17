<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Comprobante;

use Modules\Contabilidad\Comprobante\VoucherExport;
use Modules\Contabilidad\Comprobante\VoucherHeader;
use Modules\Contabilidad\Comprobante\VoucherLine;

/**
 * A type 16 voucher for the export tests: a balanced pair of lines, the
 * second without names, plus $extraLines balanced pairs.
 */
final class VoucherExportFixture
{
    public static function export(bool $annulled = false, int $extraLines = 0): VoucherExport
    {
        $lines = [
            new VoucherLine('110505001', '1001', '01', 'Pago de servicios públicos del mes', '1500.75', '0', 'CAJA PRINCIPAL', 'ANA PEREZ', 'CENTRAL'),
            new VoucherLine('240501001', '9999', '99', 'Cuenta por pagar', '0', '1500.75'),
        ];
        for ($index = 0; $index < $extraLines; $index++) {
            $lines[] = new VoucherLine('110505001', '1001', '01', "Línea {$index}", '10', '0', 'CAJA PRINCIPAL', 'ANA PEREZ', 'CENTRAL');
            $lines[] = new VoucherLine('240501001', '1001', '01', "Línea {$index}", '0', '10', 'CUENTAS POR PAGAR', 'ANA PEREZ', 'CENTRAL');
        }

        return new VoucherExport(new VoucherHeader('9', '16', '2024-03-10', 'Pago de servicios', $annulled ? '0' : '1'), 'NOTA CONTABLE', $lines);
    }
}
