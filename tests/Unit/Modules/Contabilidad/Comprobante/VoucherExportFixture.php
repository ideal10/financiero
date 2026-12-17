<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Comprobante;

use Modules\Contabilidad\Comprobante\ComprobanteExport;
use Modules\Contabilidad\Comprobante\CabeceraComprobante;
use Modules\Contabilidad\Comprobante\ComprobanteLine;

/**
 * A type 16 voucher for the export tests: a balanced pair of lines, the
 * second without names, plus $extraLines balanced pairs.
 */
final class VoucherExportFixture
{
    public static function export(bool $annulled = false, int $extraLines = 0): ComprobanteExport
    {
        $lines = [
            new ComprobanteLine('110505001', '1001', '01', 'Pago de servicios públicos del mes', '1500.75', '0', 'CAJA PRINCIPAL', 'ANA PEREZ', 'CENTRAL'),
            new ComprobanteLine('240501001', '9999', '99', 'Cuenta por pagar', '0', '1500.75'),
        ];
        for ($index = 0; $index < $extraLines; $index++) {
            $lines[] = new ComprobanteLine('110505001', '1001', '01', "Línea {$index}", '10', '0', 'CAJA PRINCIPAL', 'ANA PEREZ', 'CENTRAL');
            $lines[] = new ComprobanteLine('240501001', '1001', '01', "Línea {$index}", '0', '10', 'CUENTAS POR PAGAR', 'ANA PEREZ', 'CENTRAL');
        }

        return new ComprobanteExport(new CabeceraComprobante('9', '16', '2024-03-10', 'Pago de servicios', $annulled ? '0' : '1'), 'NOTA CONTABLE', $lines);
    }
}
