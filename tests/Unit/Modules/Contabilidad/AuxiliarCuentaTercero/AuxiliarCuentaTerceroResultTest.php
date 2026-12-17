<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\AuxiliarCuentaTercero;

use Modules\Contabilidad\AuxiliarCuentaTercero\AuxiliarCuentaTerceroLine;
use Modules\Contabilidad\AuxiliarCuentaTercero\AuxiliarCuentaTerceroResult;
use PHPUnit\Framework\TestCase;

final class AuxiliarCuentaTerceroResultTest extends TestCase
{
    public function test_by_account_groups_consecutive_lines_and_sums_their_exported_amounts(): void
    {
        $first = new AuxiliarCuentaTerceroLine('1105', 'CAJA', '1001', 'ANA', 10.004, 1.005, 0.0, 11.009);
        $second = new AuxiliarCuentaTerceroLine('1105', 'CAJA', '1002', 'LUIS', 5.0, 0.0, 2.5, 2.5);
        $third = new AuxiliarCuentaTerceroLine('1110', 'BANCOS', '1001', 'ANA', 0.0, 3.0, 0.0, 3.0);

        $groups = (new AuxiliarCuentaTerceroResult([$first, $second, $third], 15.004, 4.005, 2.5, 16.509))->byAccount();

        $this->assertCount(2, $groups);
        $this->assertSame(['1105', 'CAJA', [$first, $second]], [$groups[0]['account'], $groups[0]['account_name'], $groups[0]['lines']]);
        $this->assertSame([15.0, 1.01, 2.5, 13.51], [$groups[0]['opening_balance'], $groups[0]['debits'], $groups[0]['credits'], $groups[0]['closing_balance']]);
        $this->assertSame(['1110', [$third], 3.0], [$groups[1]['account'], $groups[1]['lines'], $groups[1]['debits']]);
    }

    public function test_by_account_is_empty_without_lines(): void
    {
        $this->assertSame([], (new AuxiliarCuentaTerceroResult([], 0.0, 0.0, 0.0, 0.0))->byAccount());
    }
}
