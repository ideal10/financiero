<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\DistribucionConpes;

use Modules\Presupuesto\DistribucionConpes\CuentaConpes;
use Modules\Presupuesto\DistribucionConpes\DistribucionConpesAsiento;
use Modules\Presupuesto\DistribucionConpes\LineaDistribucionConpes;
use PHPUnit\Framework\TestCase;

/**
 * Las líneas del comprobante 24 que armaba ccp-distribucionconpes.php.
 */
final class DistribucionConpesAsientoTest extends TestCase
{
    public function test_increasing_debits_the_debit_account_and_decreasing_the_credit_one_by_the_percentage(): void
    {
        $accounts = [new CuentaConpes('133704002', 60.0, true, false), new CuentaConpes('440818002', 60.0, false, true)];
        $increase = new LineaDistribucionConpes('A', '53', '53 - S - SGP GRATUIDAD', '899999001', '01', 500.0, $accounts);
        $decrease = new LineaDistribucionConpes('D', '53', '53 - S - SGP GRATUIDAD', '800', '02', 100.0, $accounts);

        $lines = array_map(fn ($line): array => [$line->account, $line->thirdParty, $line->costCenter, $line->detail, $line->debit, $line->credit], DistribucionConpesAsiento::lines([$increase, $decrease]));

        $this->assertSame([
            ['133704002', '899999001', '01', 'CONPES 53 - S - SGP GRATUIDAD', '300', '0'],
            ['440818002', '899999001', '01', 'CONPES 53 - S - SGP GRATUIDAD', '0', '300'],
            ['133704002', '800', '02', 'CONPES 53 - S - SGP GRATUIDAD', '0', '60'],
            ['440818002', '800', '02', 'CONPES 53 - S - SGP GRATUIDAD', '60', '0'],
        ], $lines);
    }
}
