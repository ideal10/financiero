<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use Modules\Presupuesto\Cdp\CdpReversibleQuery;
use Modules\Presupuesto\Cdp\SaldoCdpQuery;
use PHPUnit\Framework\TestCase;

final class CdpReversibleQueryTest extends TestCase
{
    use CdpBasicoDatabase;

    public function test_it_lists_the_years_cdps_with_a_balance_in_table_order(): void
    {
        $this->cdpDatabase();
        $this->seedCdpWithLine(5, 'Obras', 500);
        $this->seedCdpWithLine(2, 'Papelería', 200);
        $this->seedCdpWithLine(3, 'Sin saldo', 0);
        $this->seedCdpWithLine(4, 'Cerrado', 400, state: 'C');
        $this->seedCdpWithLine(6, 'Otro año', 600, fiscalYear: '2025');

        $this->assertSame([
            ['number' => 5, 'fiscalYear' => '2026', 'purpose' => 'Obras', 'balance' => 500.0],
            ['number' => 2, 'fiscalYear' => '2026', 'purpose' => 'Papelería', 'balance' => 200.0],
        ], $this->query()->reversible('2026'));
        $this->assertSame([2], array_column($this->query()->reversible('2026', 'papel'), 'number'));
    }

    public function test_balances_are_taken_at_the_end_of_the_year(): void
    {
        $this->cdpDatabase();
        $this->seedCdpWithLine(1, 'Obras', 500);
        $this->seedRp(1, cdp: 1, movementType: '201', date: '2026-12-30', value: 500);

        $this->assertSame([], $this->query()->reversible('2026'));
        $this->assertFalse($this->query()->hasBalance('2026', 1));
    }

    public function test_a_closed_cdp_still_validates_when_typed(): void
    {
        $this->cdpDatabase();
        $this->seedCdpWithLine(4, 'Cerrado', 400, state: 'C');

        $this->assertTrue($this->query()->hasBalance('2026', 4));
        $this->assertFalse($this->query()->hasBalance('2026', 9));
    }

    public function test_the_detail_lists_every_line_newest_account_first_with_its_balance(): void
    {
        $this->cdpDatabase();
        $this->seedCdpHeader(['consvigencia' => 1, 'fecha' => '2026-03-01', 'solicita' => 'Hacienda', 'objeto' => 'Obras']);
        $this->seedCdpLine(['consvigencia' => 1, 'cuenta' => '2.1.1', 'valor' => 300]);
        $this->seedCdpLine(['consvigencia' => 1, 'cuenta' => '2.3.2', 'valor' => 700]);
        $this->seedRp(1, cdp: 1, movementType: '201', date: '2026-05-01', value: 700, line: ['cuenta' => '2.3.2']);

        $detail = $this->query()->detail('2026', 1);

        $this->assertSame([1, '2026-03-01', 'Hacienda', 'Obras'], [$detail['number'], $detail['date'], $detail['requestedBy'], $detail['purpose']]);
        $this->assertSame(['2.3.2', '2.1.1'], array_map(fn (array $line): string => $line['line']->account, $detail['lines']));
        $this->assertSame([0.0, 300.0], array_column($detail['lines'], 'balance'));
        $this->assertNull($this->query()->detail('2026', 2));
    }

    private function query(): CdpReversibleQuery
    {
        return new CdpReversibleQuery($this->db, new SaldoCdpQuery($this->db));
    }

    private function seedCdpWithLine(int $number, string $purpose, float $value, string $state = 'S', string $fiscalYear = '2026'): void
    {
        $this->seedCdpHeader(['consvigencia' => $number, 'objeto' => $purpose, 'estado' => $state, 'vigencia' => (int) $fiscalYear]);
        $this->seedCdpLine(['consvigencia' => $number, 'cuenta' => '2.1.1', 'valor' => $value, 'vigencia' => $fiscalYear]);
    }
}
