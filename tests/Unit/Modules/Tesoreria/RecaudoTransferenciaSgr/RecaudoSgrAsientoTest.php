<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoTransferenciaSgr;

use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Tesoreria\RecaudoTransferenciaSgr\RecaudoSgrAsiento;
use PHPUnit\Framework\TestCase;

final class RecaudoSgrAsientoTest extends TestCase
{
    public function test_each_discount_moves_bank_cause_sgr_and_source(): void
    {
        $lines = RecaudoSgrAsiento::lines('111005', '190404001', '892', '01', [
            ['label' => '01 - TURISMO', 'parts' => [['value' => 300.0, 'cause_account' => '2401', 'sgr_account' => '1904']]],
            ['label' => '03 - ADULTO MAYOR', 'parts' => [['value' => 50.5, 'cause_account' => '2403', 'sgr_account' => '1905']]],
        ]);

        $this->assertSame([
            ['111005', 'Descuento . 01 - TURISMO', 300.0, 0.0],
            ['2401', 'Descuento . 01 - TURISMO', 0.0, 300.0],
            ['1904', 'Descuento . 01 - TURISMO', 300.0, 0.0],
            ['190404001', 'Descuento . 01 - TURISMO', 0.0, 300.0],
            ['111005', 'Descuento . 03 - ADULTO MAYOR', 50.5, 0.0],
            ['2403', 'Descuento . 03 - ADULTO MAYOR', 0.0, 50.5],
            ['1905', 'Descuento . 03 - ADULTO MAYOR', 50.5, 0.0],
            ['190404001', 'Descuento . 03 - ADULTO MAYOR', 0.0, 50.5],
        ], array_map(fn (ComprobanteLine $line): array => [$line->account, $line->detail, (float) $line->debit, (float) $line->credit], $lines));
        $this->assertSame(['892'], array_values(array_unique(array_map(fn (ComprobanteLine $line): string => $line->thirdParty, $lines))));
        $this->assertSame(['01'], array_values(array_unique(array_map(fn (ComprobanteLine $line): string => $line->costCenter, $lines))));
    }

    public function test_no_discounts_no_lines(): void
    {
        $this->assertSame([], RecaudoSgrAsiento::lines('111005', '190404001', '892', '01', []));
    }
}
