<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja;

use Modules\Tesoreria\ReciboCaja\CashReceiptDetail;
use Modules\Tesoreria\ReciboCaja\CashReceiptLine;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CashReceiptDetailTest extends TestCase
{
    #[DataProvider('statuses')]
    public function test_it_labels_the_status_as_the_view_did(string $status, bool $found, string $label): void
    {
        $this->assertSame($label, $this->detail(status: $status, statusFound: $found)->statusLabel());
    }

    /**
     * @return array<string, array{string, bool, string}>
     */
    public static function statuses(): array
    {
        return [
            'active' => ['S', true, 'ACTIVO'],
            'paid shows as active' => ['P', true, 'ACTIVO'],
            'annulled' => ['N', true, 'ANULADO'],
            'reversed' => ['R', true, 'REVERSADO'],
            'not found shows as annulled' => ['', false, 'ANULADO'],
        ];
    }

    public function test_it_adds_the_lines_and_the_budget(): void
    {
        $data = $this->detail()->toArray();

        $this->assertSame(1500.5, $data['total']);
        $this->assertSame(1200.0, $data['budget_total']);
        $this->assertSame([['code' => '01', 'name' => 'Predial 2026', 'value' => 1000.0], ['code' => '02', 'name' => 'Predial 2025', 'value' => 500.5]], $data['lines']);
        $this->assertSame('ACTIVO', $data['status']);
    }

    private function detail(string $status = 'S', bool $statusFound = true): CashReceiptDetail
    {
        return new CashReceiptDetail(
            '7',
            '1',
            false,
            '31',
            '2026-03-10',
            '2026',
            'banco',
            '111005',
            '123-45',
            '123-45 - Cuenta Ahorros',
            'BANCO',
            'Predial',
            '900',
            'ANA',
            '1500.5',
            '',
            '',
            $status,
            $statusFound,
            '',
            'ANA',
            [new CashReceiptLine('01', 'Predial 2026', '1000'), new CashReceiptLine('02', 'Predial 2025', '500.5')],
            [
                ['account' => '1.1', 'name' => 'Predial', 'source' => '1.2', 'source_name' => 'ICLD', 'section' => '16', 'section_name' => 'Central', 'value' => 1000.0],
                ['account' => '1.2', 'name' => 'Predial', 'source' => '1.2', 'source_name' => 'ICLD', 'section' => '16', 'section_name' => 'Central', 'value' => 200.0],
            ],
        );
    }
}
