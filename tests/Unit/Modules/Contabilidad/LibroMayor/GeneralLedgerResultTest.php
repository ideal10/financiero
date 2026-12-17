<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\LibroMayor;

use Modules\Contabilidad\LibroMayor\GeneralLedgerLine;
use Modules\Contabilidad\LibroMayor\GeneralLedgerResult;
use PHPUnit\Framework\TestCase;

final class GeneralLedgerResultTest extends TestCase
{
    public function test_the_result_totals_only_the_report_level(): void
    {
        $this->assertSame(
            ['opening_debits' => 1300.0, 'opening_credits' => 1300.5, 'debits' => 400.0, 'credits' => 400.0, 'closing_debit' => 1700.0, 'closing_credit' => 1700.5],
            $this->ledger()->totals,
        );
    }

    private function ledger(): GeneralLedgerResult
    {
        return GeneralLedgerResult::fromLines([
            new GeneralLedgerLine('11', 'EFECTIVO', 1300.0, 0.0, 400.0, 0.0, 1700.0, 0.0, false),
            new GeneralLedgerLine('111005001', 'BANCO UNO', 1300.0, 0.0, 400.0, 0.0, 1700.0, 0.0, true),
            new GeneralLedgerLine('410507001', 'PREDIAL', 0.0, 1300.5, 0.0, 400.0, 0.0, 1700.5, true),
        ]);
    }
}
