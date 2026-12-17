<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\BalancePruebaTerceros;

use Modules\Contabilidad\BalancePrueba\TrialBalanceLine;
use Modules\Contabilidad\BalancePrueba\TrialBalanceResult;
use Modules\Contabilidad\BalancePruebaTerceros\TrialBalanceByThirdPartyEntry;
use Modules\Contabilidad\BalancePruebaTerceros\TrialBalanceByThirdPartyResult;
use PHPUnit\Framework\TestCase;

final class TrialBalanceByThirdPartyResultTest extends TestCase
{
    public function test_the_rows_put_each_accounts_third_parties_right_after_it(): void
    {
        $this->assertSame([
            ['1110', 'DEPOSITOS', 100.0, 50.0, 20.0, 130.0],
            ['111005001', 'BANCO UNO', 100.0, 50.0, 20.0, 130.0],
            ['1001', 'ANA PEREZ', 0.0, 30.0, 20.0, 0.0],
            ['2002', 'EMPRESA SAS', 0.0, 20.0, 0.0, 0.0],
        ], array_map(fn (TrialBalanceLine $line): array => [$line->accountCode, $line->accountName, $line->openingBalance, $line->debits, $line->credits, $line->closingBalance], $this->sample()->rows()));
    }

    public function test_the_csv_repeats_the_account_once_for_each_third_party_as_the_legacy_file_did(): void
    {
        $this->assertSame(['1110', '111005001', '111005001', '111005001'], array_map(fn (TrialBalanceLine $line): string => $line->accountCode, $this->sample()->csvRows()));
    }

    public function test_it_gives_each_line_its_third_parties_for_the_screen(): void
    {
        $lines = $this->sample()->toArray()['lines'];

        $this->assertSame([], $lines[0]['third_parties']);
        $this->assertSame([
            ['code' => '1001', 'name' => 'ANA PEREZ', 'debits' => 30.0, 'credits' => 20.0],
            ['code' => '2002', 'name' => 'EMPRESA SAS', 'debits' => 20.0, 'credits' => 0.0],
        ], $lines[1]['third_parties']);
        $this->assertSame([false, true], [$lines[0]['detail'], $lines[1]['detail']]);
    }

    private function sample(): TrialBalanceByThirdPartyResult
    {
        $balance = new TrialBalanceResult([
            new TrialBalanceLine('1110', 'DEPOSITOS', 100.0, 50.0, 20.0, 130.0),
            new TrialBalanceLine('111005001', 'BANCO UNO', 100.0, 50.0, 20.0, 130.0, true),
        ], 9, 100.0, 50.0, 20.0, 130.0);

        return new TrialBalanceByThirdPartyResult($balance, ['111005001' => [
            new TrialBalanceByThirdPartyEntry('1001', 'ANA PEREZ', 30.0, 20.0),
            new TrialBalanceByThirdPartyEntry('2002', 'EMPRESA SAS', 20.0, 0.0),
        ]]);
    }
}
