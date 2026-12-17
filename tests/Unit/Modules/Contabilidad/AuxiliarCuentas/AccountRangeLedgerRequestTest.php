<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\AuxiliarCuentas;

use Modules\Contabilidad\AuxiliarCuentas\AccountRangeLedgerRequest;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class AccountRangeLedgerRequestTest extends TestCase
{
    public function test_the_boxes_default_to_off_as_the_legacy_screen_opened(): void
    {
        $criteria = AccountRangeLedgerRequest::criteria(['cuenta' => '1', 'cuenta2' => '2', 'fecha' => '2026-01-01', 'fecha2' => '2026-01-31']);

        $this->assertSame(['1', '2', '2026-01-01', '2026-01-31', '', false, false, false], [
            $criteria->accountFrom, $criteria->accountTo, $criteria->dateFrom, $criteria->dateTo,
            $criteria->costCenter, $criteria->consolidated, $criteria->summarized, $criteria->withoutReversals,
        ]);
    }

    public function test_it_reads_every_filter(): void
    {
        $criteria = AccountRangeLedgerRequest::criteria([
            'cuenta' => ' 11 ', 'cuenta2' => '12', 'fecha' => '2026-01-01', 'fecha2' => '2026-01-31', 'cc' => '02',
            'consolidado' => '1', 'resumido' => '1', 'sin_reversion' => '1',
        ]);

        $this->assertSame(['11', '02', true, true, true], [$criteria->accountFrom, $criteria->costCenter, $criteria->consolidated, $criteria->summarized, $criteria->withoutReversals]);
    }

    public function test_the_initial_account_may_be_blank(): void
    {
        $this->assertSame('', AccountRangeLedgerRequest::criteria(['cuenta2' => '2', 'fecha' => '2026-01-01', 'fecha2' => '2026-01-31'])->accountFrom);
    }

    public function test_the_final_account_is_required(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Digite la cuenta final.');

        AccountRangeLedgerRequest::criteria(['cuenta' => '1', 'cuenta2' => '', 'fecha' => '2026-01-01', 'fecha2' => '2026-01-31']);
    }

    public function test_the_accounts_must_be_digits(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('La cuenta inicial no es válida.');

        AccountRangeLedgerRequest::criteria(['cuenta' => "1' OR 1", 'cuenta2' => '2', 'fecha' => '2026-01-01', 'fecha2' => '2026-01-31']);
    }

    public function test_dates_must_be_real(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Las fechas no son válidas.');

        AccountRangeLedgerRequest::criteria(['cuenta' => '1', 'cuenta2' => '2', 'fecha' => '2026-02-30', 'fecha2' => '2026-03-31']);
    }
}
