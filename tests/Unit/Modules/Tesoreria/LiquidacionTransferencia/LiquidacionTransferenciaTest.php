<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\LiquidacionTransferencia;

use App\Pdf\Issuer;
use Modules\Tesoreria\IngresosInternos\LiquidacionDetail;
use Modules\Tesoreria\IngresosInternos\LiquidacionPdf;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferencia;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaLine;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LiquidacionTransferenciaTest extends TestCase
{
    public function test_it_is_built_from_a_row_keeping_the_amounts_as_text(): void
    {
        $settlement = $this->settlement();

        $this->assertSame(10, $settlement->number);
        $this->assertSame('1000.5', $settlement->total);
        $this->assertSame('600.25', $settlement->lines[0]->value);
        $this->assertNull($settlement->collection);
        $this->assertTrue($settlement->withFunds());
        $this->assertSame('CSF', $settlement->paymentLabel());
    }

    public function test_every_medium_but_one_is_without_financing(): void
    {
        foreach ([2, 0, 3] as $medium) {
            $this->assertSame('SSF', $this->settlement(['medio_pago' => $medium])->paymentLabel());
        }
    }

    public function test_a_concept_with_the_prefix_is_not_accounted(): void
    {
        $accounted = $this->settlement();
        $notAccounted = $this->settlement(['concepto' => LiquidacionTransferencia::NO_ACCOUNTING_PREFIX.'APORTES']);

        $this->assertTrue($accounted->isAccounted());
        $this->assertSame('APORTES DE MARZO', $accounted->baseConcept());
        $this->assertFalse($notAccounted->isAccounted());
        $this->assertSame('APORTES', $notAccounted->baseConcept());
    }

    /**
     * @return array<string, array{string, int|null, string}>
     */
    public static function statuses(): array
    {
        return [
            'active' => ['S', null, 'Activo'],
            'collected while active' => ['S', 7, 'Pagado'],
            'paid' => ['P', 7, 'Pagado'],
            'paid without an active collection' => ['P', null, 'Pagado'],
            'annulled' => ['N', null, 'Anulado'],
            // Legacy showed a reversed settlement as "Anulado"; it is "Reversado" now.
            'reversed' => ['R', null, 'Reversado'],
            'unknown state' => ['X', null, 'X'],
        ];
    }

    #[DataProvider('statuses')]
    public function test_the_badge_reads_the_state_and_the_collection(string $status, ?int $collection, string $label): void
    {
        $this->assertSame($label, LiquidacionTransferencia::statusLabel($status, $collection));
    }

    public function test_only_an_active_settlement_without_an_active_collection_may_change(): void
    {
        $this->assertTrue($this->settlement()->canChange());
        $this->assertFalse($this->settlement(['recaudo' => 4])->canChange());
        foreach (['P', 'N', 'R'] as $status) {
            $this->assertFalse($this->settlement(['estado' => $status])->canChange());
        }
    }

    public function test_it_is_printed_as_the_shared_settlement_pdf_expects(): void
    {
        $detail = $this->settlement(['recaudo' => 4, 'estado' => 'P'])->toPdfDetail();

        $this->assertEquals(new LiquidacionDetail('10', '01/03/2026', '2026', 'P', 'APORTES DE MARZO', '892', 'DEPARTAMENTO DEL META', 'CSF', 1000.5, [
            ['code' => '13', 'name' => 'Alumbrado publico', 'value' => 600.25],
            ['code' => '14', 'name' => 'Aseo', 'value' => 400.25],
        ]), $detail);
    }

    public function test_it_renders_the_shared_settlement_pdf_with_a_watermark_for_an_annulled_one(): void
    {
        $detail = $this->settlement(['estado' => 'N'])->toPdfDetail();
        $pdf = new LiquidacionPdf(new Issuer('Municipio', '1'), $detail, 'Liquidación de transferencia', null, 'jdoe', '10.0.0.1', [
            LiquidacionDetail::ANNULLED => 'assets/img/anulado.png',
        ]);

        $pdf->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
        $this->assertSame('N', $detail->status);
    }

    public function test_it_is_listed_as_an_array_for_the_screen(): void
    {
        $array = $this->settlement(['recaudo' => 4, 'estado' => 'P'])->toArray();

        $this->assertSame('Pagado', $array['status_label']);
        $this->assertSame(1000.5, $array['total']);
        $this->assertSame(4, $array['collection']);
        $this->assertFalse($array['can_change']);
        $this->assertTrue($array['accounted']);
        $this->assertSame('CSF', $array['payment']);
        $this->assertSame(
            ['income' => '13', 'income_name' => 'Alumbrado publico', 'section' => '16', 'section_name' => 'ADMINISTRACION CENTRAL', 'source' => '1.2.3', 'source_name' => 'SOBRETASA', 'value' => 600.25],
            $array['lines'][0],
        );
    }

    /**
     * @param  array<string, mixed>  $override
     */
    private function settlement(array $override = []): LiquidacionTransferencia
    {
        return LiquidacionTransferencia::fromRow($override + [
            'id_recaudo' => '10', 'fecha' => '2026-03-01', 'vigencia' => '2026', 'concepto' => 'APORTES DE MARZO', 'tercero' => '892',
            'total' => '1000.5', 'medio_pago' => '1', 'estado' => 'S', 'recaudo' => null,
        ], 'DEPARTAMENTO DEL META', [
            new LiquidacionTransferenciaLine('13', 'Alumbrado publico', '16', 'ADMINISTRACION CENTRAL', '1.2.3', 'SOBRETASA', '600.25'),
            new LiquidacionTransferenciaLine('14', 'Aseo', '16', 'ADMINISTRACION CENTRAL', '1.2.3', 'SOBRETASA', '400.25'),
        ]);
    }
}
