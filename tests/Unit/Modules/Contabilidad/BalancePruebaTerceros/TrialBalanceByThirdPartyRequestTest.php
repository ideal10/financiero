<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\BalancePruebaTerceros;

use Modules\Contabilidad\BalancePruebaTerceros\TrialBalanceByThirdPartyRequest;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class TrialBalanceByThirdPartyRequestTest extends TestCase
{
    public function test_it_reads_every_filter(): void
    {
        $criteria = TrialBalanceByThirdPartyRequest::criteria([
            'nivel' => '5', 'fecha' => '2026-01-01', 'fecha2' => '2026-03-31', 'cuenta1' => ' 1 ', 'cuenta2' => '4', 'centros' => '01,02',
        ]);

        $this->assertSame([5, '2026-01-01', '2026-03-31', '1', '4', ['01', '02']], [
            $criteria->level, $criteria->dateFrom, $criteria->dateTo, $criteria->accountFrom, $criteria->accountTo, $criteria->costCenters,
        ]);
    }

    public function test_it_never_reads_the_options_the_legacy_screen_did_not_have(): void
    {
        $criteria = TrialBalanceByThirdPartyRequest::criteria([
            'nivel' => '5', 'fecha' => '2026-01-01', 'fecha2' => '2026-03-31', 'centros' => '01',
            'cierre' => '1', 'sin_reversion' => '1', 'origen' => 'externo', 'externo' => '',
        ]);

        $this->assertSame([false, false, ['01']], [$criteria->includeClosing, $criteria->withoutReversals, $criteria->costCenters]);
    }

    public function test_the_dates_must_be_from_2018_as_the_legacy_screen_asked(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Las fechas deben ser mayores del 2017.');

        TrialBalanceByThirdPartyRequest::criteria(['nivel' => '5', 'fecha' => '2017-12-01', 'fecha2' => '2018-01-31']);
    }

    public function test_the_dates_are_required(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Las fechas no son válidas.');

        TrialBalanceByThirdPartyRequest::criteria(['nivel' => '5', 'fecha' => '', 'fecha2' => '2026-01-31']);
    }

    public function test_the_accounts_must_be_digits(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Las cuentas solo llevan números.');

        TrialBalanceByThirdPartyRequest::criteria(['nivel' => '5', 'fecha' => '2026-01-01', 'fecha2' => '2026-01-31', 'cuenta1' => "1' OR 1"]);
    }
}
