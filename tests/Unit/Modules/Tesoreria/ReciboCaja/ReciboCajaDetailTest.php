<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja;

use Modules\Tesoreria\ReciboCaja\ReciboCajaDetail;
use Modules\Tesoreria\ReciboCaja\ReciboCajaLine;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReciboCajaDetailTest extends TestCase
{
    #[DataProvider('statuses')]
    public function test_it_labels_the_status_as_the_view_did(string $status, string $code, string $label): void
    {
        $data = $this->detail($status)->toArray();

        $this->assertSame([$code, $label], [$data['status'], $data['status_label']]);
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function statuses(): array
    {
        return [
            'active' => ['S', 'S', 'Activo'],
            'paid shows as active' => ['P', 'S', 'Activo'],
            'annulled' => ['N', 'N', 'Anulado'],
            'reversed' => ['R', 'R', 'Reversado'],
        ];
    }

    public function test_it_adds_the_lines_and_the_budget(): void
    {
        $data = $this->detail()->toArray();

        $this->assertSame(1500.5, $data['total']);
        $this->assertSame(1200.0, $data['budget_total']);
        $this->assertSame([['code' => '01', 'name' => 'Predial 2026', 'value' => 1000.0], ['code' => '02', 'name' => 'Predial 2025', 'value' => 500.5]], $data['lines']);
        $this->assertSame('Predial', $data['type_label']);
        $this->assertSame([700.0, 700.0], [$data['debit_total'], $data['credit_total']]);
    }

    private function detail(string $status = 'S'): ReciboCajaDetail
    {
        return new ReciboCajaDetail(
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
            '',
            'ANA',
            [new ReciboCajaLine('01', 'Predial 2026', '1000'), new ReciboCajaLine('02', 'Predial 2025', '500.5')],
            [
                ['rubro' => '1.1-1.2', 'account' => '1.1', 'name' => 'Predial', 'source' => '1.2', 'source_name' => 'ICLD', 'section' => '16', 'section_name' => 'Central', 'value' => 1000.0],
                ['rubro' => '1.2-1.2', 'account' => '1.2', 'name' => 'Predial', 'source' => '1.2', 'source_name' => 'ICLD', 'section' => '16', 'section_name' => 'Central', 'value' => 200.0],
            ],
            accountingEntries: [
                ['account' => '111005', 'name' => 'Bancos', 'detail' => 'Predial', 'debit' => 700.0, 'credit' => 0.0],
                ['account' => '130507', 'name' => 'Predial', 'detail' => 'Predial', 'debit' => 0.0, 'credit' => 700.0],
            ],
        );
    }
}
