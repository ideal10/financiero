<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\DestinoCompra;

use Modules\Contabilidad\DestinoCompra\BudgetLine;
use Modules\Contabilidad\DestinoCompra\FiledLine;
use Modules\Contabilidad\DestinoCompra\LineSetting;
use Modules\Contabilidad\DestinoCompra\PurchaseDestinationScreen;
use App\Pagination;
use PHPUnit\Framework\TestCase;

final class PurchaseDestinationScreenTest extends TestCase
{
    public function test_it_reads_the_posted_lines(): void
    {
        $settings = PurchaseDestinationScreen::settings(['detalle_rp' => [
            ['id_cdpdetalle' => 101, 'id' => 9, 'destino_compra' => ' 01 ', 'contabiliza' => 'N', 'cuentas_contables' => [['cuenta_debito' => '1105', 'cuenta_credito' => '2401'], ['cuenta_debito' => '5101']]],
            ['id_cdpdetalle' => '102', 'cuentas_contables' => 'x'],
            'basura',
        ]], 'id_cdpdetalle');

        $this->assertEquals([
            new LineSetting('101', '01', false, [['debit' => '1105', 'credit' => '2401'], ['debit' => '5101', 'credit' => '']]),
            new LineSetting('102', '', true, []),
            new LineSetting('', '', true, []),
        ], $settings);
        $this->assertSame('9', PurchaseDestinationScreen::settings(['detalle_rp' => [['id' => 9]]], 'id')[0]->lineId);
        $this->assertSame([], PurchaseDestinationScreen::settings([], 'id'));
    }

    public function test_it_reads_the_posted_withholdings(): void
    {
        $this->assertSame(
            [['id' => 2, 'code' => '02', 'percentage' => 2.5, 'value' => 1000.0], ['id' => 7, 'code' => '', 'percentage' => 0.0, 'value' => 0.0], ['id' => 0, 'code' => '10', 'percentage' => 0.0, 'value' => 0.0]],
            PurchaseDestinationScreen::withholdings(['retenciones' => [
                ['idretencion' => 2, 'id' => 9, 'codigo' => '02', 'porcentaje' => '2.5', 'valor' => 1000],
                ['id' => '7', 'porcentaje' => 'x'],
                ['codigo' => '10'],
            ]]),
        );
        $this->assertTrue(PurchaseDestinationScreen::noWithholdings(['no_aplica_retenciones' => true]));
        $this->assertFalse(PurchaseDestinationScreen::noWithholdings(['no_aplica_retenciones' => false]));
    }

    public function test_texts_are_trimmed_and_anything_else_is_empty(): void
    {
        $this->assertSame('a b', PurchaseDestinationScreen::text(['k' => "  a \t b "], 'k'));
        $this->assertSame('15', PurchaseDestinationScreen::text(['k' => 15], 'k'));
        $this->assertSame('', PurchaseDestinationScreen::text(['k' => true], 'k'));
        $this->assertSame('', PurchaseDestinationScreen::text(['k' => ['15']], 'k'));
    }

    public function test_it_writes_the_legacy_keys_of_the_rp_and_its_lines(): void
    {
        $line = self::budgetLine();
        $response = PurchaseDestinationScreen::commitment([
            'number' => '15', 'fiscal_year' => '2026', 'date' => '2026-03-02', 'cdp_fiscal_year' => '2026', 'contract' => 'CT', 'cdp' => '7',
            'third_party' => '900123', 'third_party_name' => null, 'purpose' => 'PAPEL', 'value' => '1000', 'balance' => '1000', 'status' => 'S',
            'movement' => '201', 'contract_record' => '', 'secop_url' => '',
        ], [$line]);

        $this->assertSame('15', $response['rp']['consvigencia']);
        $this->assertNull($response['rp']['nombre_tercero']);
        $this->assertSame(['id_cdpdetalle' => '101', 'cuenta' => '2.1', 'nombre_cuenta' => 'PAPEL', 'productoservicio' => '32', 'nombre_productoservicio' => 'Pasta', 'fuente' => '1.2', 'nombre_fuente' => 'ICLD', 'valor' => '1000', 'estado' => 'S', 'indicador_producto' => '', 'nombre_indicador' => '', 'medio_pago' => 'CSF', 'codigo_vigenciag' => '1', 'nombre_vigenciag' => 'ACTUAL', 'codigo_politicap' => '', 'bpim' => '', 'seccion_presupuestal' => '1', 'nombre_seccion_presupuestal' => 'ADMIN', 'codigo_sector' => '', 'nombre_sector' => ''], $response['detalle'][0]);
    }

    public function test_it_writes_a_filing_and_the_picker_with_the_legacy_keys(): void
    {
        $filing = PurchaseDestinationScreen::filing([
            'header' => ['id' => '3', 'budget_commitment' => '15', 'fiscal_year' => '2026', 'status' => 'S', 'date' => '2026-03-02', 'contract' => 'CT', 'cdp' => '7', 'third_party' => '900123', 'third_party_name' => 'SAS', 'purpose' => 'PAPEL', 'value' => '1000', 'contract_record' => '4', 'secop_url' => 'u'],
            'lines' => [new FiledLine('8', '2026', '3', self::budgetLine(), '01', '1105', null, 'S', [['debit' => '1105', 'credit' => ''], ['debit' => '5101', 'credit' => '2402']])],
            'withholdings' => [['id' => '1', 'filing' => '3', 'withholding_id' => '2', 'resolved_withholding_id' => '2', 'code' => '02', 'percentage' => '2', 'value' => '20', 'name' => 'CULTURA']],
        ], [['code' => '01', 'name' => 'ADMIN']], [], ['1', '3']);

        $this->assertSame(['id' => '3', 'rp' => '15', 'vigencia' => '2026', 'estado' => 'S', 'fecha' => '2026-03-02', 'contrato' => 'CT', 'idcdp' => '7', 'tercero' => '900123', 'nombre_tercero' => 'SAS', 'objeto' => 'PAPEL', 'valor' => '1000', 'id_registro_contrato' => '4', 'secop_url' => 'u'], $filing['cabecera']);
        $this->assertNull($filing['detalle'][0]['cuenta_credito']);
        $this->assertSame([['cuenta_debito' => '1105', 'cuenta_credito' => ''], ['cuenta_debito' => '5101', 'cuenta_credito' => '2402']], $filing['detalle'][0]['cuentas_contables']);
        $this->assertSame(['id' => '1', 'iddestino' => '3', 'idretencion' => '2', 'id_retencion' => '2', 'codigo' => '02', 'porcentaje' => '2', 'valor' => '20', 'nombre' => 'CULTURA'], $filing['retenciones_radicadas'][0]);
        $this->assertSame([['codigo' => '01', 'nombre' => 'ADMIN']], $filing['destinos_compra']);
        $this->assertSame([['id' => '1'], ['id' => '3']], $filing['consecutivos']);

        $picker = PurchaseDestinationScreen::pickerPage([['number' => '15', 'description' => 'D', 'fiscal_year' => '2026', 'date' => '2026-03-02', 'value' => '1', 'third_party' => '9', 'third_party_name' => 'N']], new Pagination(30, 2, 10));
        $this->assertSame(['consvigencia' => '15', 'detalle' => 'D', 'vigencia' => '2026', 'fecha' => '2026-03-02', 'valor' => '1', 'tercero' => '9', 'nombre_tercero' => 'N'], $picker['rps'][0]);
        $this->assertSame([1, 4, 3], [$picker['start_page'], $picker['limit_page'], $picker['total_pages']]);
        $this->assertSame(['cuentas_debito' => [['cuenta' => '5101', 'asociado_a' => '2402', 'cc' => '01', 'nombre_cuenta' => 'X']]], PurchaseDestinationScreen::debitAccounts([['account' => '5101', 'credit_account' => '2402', 'cost_center' => '01', 'name' => 'X']]));
    }

    private static function budgetLine(): BudgetLine
    {
        return new BudgetLine('101', '2.1', 'PAPEL', '32', 'Pasta', '1.2', 'ICLD', '1000', 'S', '', '', 'CSF', '1', 'ACTUAL', '', '', '1', 'ADMIN', '', '');
    }
}
