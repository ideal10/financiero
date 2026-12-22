<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Egreso;

use Modules\Tesoreria\Egreso\EgresoDetailRepository;
use Modules\Tesoreria\Egreso\EgresoImpreso;
use Modules\Tesoreria\Egreso\EgresoRepository;
use PHPUnit\Framework\TestCase;

final class EgresoImpresoTest extends TestCase
{
    use DisbursementTables;
    use PrintTables;

    public function test_it_prints_the_saved_disbursement(): void
    {
        $con = $this->disbursementDatabase();
        $this->createPrintTables($con);
        $number = $this->create($con);
        $db = $this->throwawayConnection();
        $saved = (new EgresoDetailRepository($db, new EgresoRepository($db)))->find($number);

        $printed = (new EgresoImpreso($db))->of($saved, null);

        $this->assertSame([(string) $number, '2026', '50', '165'], [$printed->number, $printed->fiscalYear, $printed->paymentOrder, $printed->contractNumber]);
        $this->assertSame([1000.0, 60.0, 940.0], [$printed->orderAmount, $printed->withholdingsAmount, $printed->amountToPay]);
        $this->assertSame(['900', 'AHORROS 555'], [$printed->beneficiaryDocument, $printed->beneficiaryBankAccount]);
        $this->assertSame([40.0, 20.0], array_column($printed->withholdings, 'value'));
        $this->assertTrue($printed->isActive);
    }
}
