<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\DestinoCompra;

use App\Pdf\Issuer;
use Modules\Contabilidad\DestinoCompra\DestinoCompraPdf;
use Modules\Contabilidad\DestinoCompra\DestinoCompraSearch;
use PHPUnit\Framework\TestCase;

final class DestinoCompraPdfTest extends TestCase
{
    public function test_it_lists_every_filing_and_totals_only_the_active_ones(): void
    {
        $text = $this->text(new DestinoCompraSearch(value: '980000', dateFrom: '2026-01-01', dateTo: '2026-12-12'), [
            self::filing('4', 'S', '980000'),
            self::filing('3', 'N', '125000.5'),
            self::filing('2', 'R', '70000'),
            self::filing('1', 'S', '20000'),
        ]);

        $this->assertStringContainsString('Del 01/01/2026 al 12/12/2026', $text);
        $this->assertStringContainsString('SUMINISTROS SAS', $text);
        $this->assertStringContainsString('15/03/2026', $text);
        $this->assertStringContainsString('125,000.50', $text);
        $this->assertStringContainsString('Anulado', $text);
        $this->assertStringContainsString('Reversado', $text);
        $this->assertStringContainsString('TOTAL ACTIVOS', $text);
        $this->assertStringContainsString('1,000,000.00', $text);
    }

    public function test_the_dates_are_left_out_when_the_search_ignored_them(): void
    {
        $text = $this->text(new DestinoCompraSearch(budgetCommitment: 17, dateTo: '2026-12-12'), [self::filing('4', 'S', '980000')]);

        $this->assertStringContainsString('Todas', $text);
        $this->assertStringNotContainsString('12/12/2026', $text);
    }

    public function test_an_end_date_alone_is_said(): void
    {
        $this->assertStringContainsString('Hasta 12/12/2026', $this->text(new DestinoCompraSearch(dateTo: '2026-12-12'), []));
    }

    public function test_without_filings_it_still_renders(): void
    {
        $this->assertStringStartsWith('%PDF-', $this->text(new DestinoCompraSearch(), []));
    }

    /**
     * @param  list<array<string, string>>  $rows
     */
    private function text(DestinoCompraSearch $search, array $rows): string
    {
        $pdf = (new DestinoCompraPdf(new Issuer('Municipio de Prueba', '800000000'), $search, $rows, null, 'jdoe', '10.0.0.1', '20/12/2026 09:00'))->build();
        $pdf->setCompression(false);

        return $pdf->render()->Output('', 'S');
    }

    /**
     * @return array<string, string>
     */
    private static function filing(string $id, string $status, string $value): array
    {
        return [
            'id' => $id,
            'date' => '2026-03-15',
            'budget_commitment' => '17',
            'fiscal_year' => '2026',
            'contract' => '0045',
            'third_party' => '900123',
            'third_party_name' => 'SUMINISTROS SAS',
            'purpose' => 'INSUMOS',
            'value' => $value,
            'status' => $status,
        ];
    }
}
