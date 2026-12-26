<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReversionLiquidacion;

use App\Pdf\Issuer;
use App\Pdf\Signatory;
use Modules\Tesoreria\ReversionLiquidacion\Liquidacion;
use Modules\Tesoreria\ReversionLiquidacion\Reversion;
use Modules\Tesoreria\ReversionLiquidacion\ReversionPdf;
use Modules\Tesoreria\ReversionLiquidacion\TipoLiquidacion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReversionPdfTest extends TestCase
{
    /**
     * @return list<array{TipoLiquidacion}>
     */
    public static function types(): array
    {
        return array_map(static fn (TipoLiquidacion $type): array => [$type], TipoLiquidacion::cases());
    }

    #[DataProvider('types')]
    public function test_a_reversal_fits_one_page(TipoLiquidacion $type): void
    {
        $pdf = $this->pdf($type, 3, [new Signatory('ANA PÉREZ', 'TESORERA'), new Signatory('LUIS', 'CONTADOR')]);

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_every_line_is_printed(): void
    {
        $this->assertGreaterThan(2, $this->pdf(TipoLiquidacion::IngresosInternos, 80)->getNumPages());
    }

    public function test_it_prints_without_lines_or_voucher(): void
    {
        $this->assertSame(1, $this->pdf(TipoLiquidacion::OtrosTributos, 0)->getNumPages());
    }

    /**
     * @param  list<Signatory>  $signatories
     */
    private function pdf(TipoLiquidacion $type, int $lines, array $signatories = []): ReversionPdf
    {
        $reversal = new Reversion(
            new Liquidacion(7, '2025-11-20', '900', 'ANA PEREZ', 1000.0 * $lines, 'MATRICULAS NOVIEMBRE'),
            '2026-03-10',
            'POR CAMBIO DE TERCERO',
            array_fill(0, $lines, ['code' => '01', 'name' => 'MATRICULAS', 'value' => 1000.0]),
            array_fill(0, $lines, ['account' => '410505', 'name' => 'IMPUESTOS', 'third_party' => '900', 'cost_center' => '01', 'detail' => 'reversion Matriculas', 'debit' => 1000.0, 'credit' => 1000.0]),
        );

        return (new ReversionPdf(new Issuer('Municipio', '1'), $type, $reversal, 'mil pesos M/CTE', null, 'jdoe', '10.0.0.1', $signatories))->render();
    }
}
