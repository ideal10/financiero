<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Reflejo\ReciboCaja;

use Modules\Contabilidad\Reflejo\ReciboCaja\ReciboCajaReflector;
use Modules\Contabilidad\Reflejo\ReciboCaja\ReflejoIndustriaComercio;
use Modules\Contabilidad\Reflejo\ReciboCaja\ReciboReflejadoLine;
use App\Audit\AuditContext;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Tesoreria\ReciboCaja\CashReceiptTables;

final class ReciboCajaReflectorTest extends TestCase
{
    use CashReceiptTables;

    public function test_an_other_collections_receipt_is_booked_again_and_audited(): void
    {
        $con = $this->database();
        $this->income($con, '07', 'C7', '100');
        $this->conceptAccount($con, 'C7', '410505', 'C', debit: true);

        $response = $this->reflect($con, ReciboReflejadoTest::receipt(lines: [new ReciboReflejadoLine('07', 'Arriendos', 1000.0)]));

        $this->assertSame(['status' => true, 'msg' => ReciboCajaReflector::REFLECTED], $response);
        $this->assertSame([['8', '5', '2026-03-10', 'Recaudo', '1000', '1000', '1']], $this->rows($con, 'SELECT numerotipo, tipo_comp, fecha, concepto, total_debito, total_credito, estado FROM comprobante_cab'));
        $this->assertSame([
            ['410505', '900', '01', 'Ingreso ARRIENDOS', '0', '1000'],
            ['110505', '900', '01', 'Ingreso ARRIENDOS', '1000', '0'],
        ], $this->rows($con, 'SELECT cuenta, tercero, centrocosto, detalle, valdebito, valcredito FROM comprobante_det ORDER BY id_det'));
        $this->assertSame([['reflejar', 'Reflejar recibo de caja', '8']], $this->rows($con, 'SELECT accion, nombre_funcion, consecutivo FROM auditoria'));
    }

    public function test_the_charge_per_receipt_is_booked_through_the_credit_accounts(): void
    {
        $con = $this->database();
        $this->income($con, '09', 'C9', '100');
        $this->conceptAccount($con, 'C9', '410599', 'C', debit: false);
        $this->conceptAccount($con, 'C9', '410511', 'C', debit: true);

        $this->reflect($con, ReciboReflejadoTest::receipt(lines: [new ReciboReflejadoLine('09', 'Estampilla', 50.0)], feeCode: '9'));

        $this->assertSame([['410599'], ['110505']], $this->rows($con, 'SELECT cuenta FROM comprobante_det ORDER BY id_det'));
    }

    public function test_an_annulled_receipt_rewrites_its_voucher_annulled(): void
    {
        $con = $this->database();
        $this->income($con, '07', 'C7', '100');
        $this->conceptAccount($con, 'C7', '410505', 'C', debit: true);

        $this->reflect($con, ReciboReflejadoTest::receipt(isVoucherActive: false, lines: [new ReciboReflejadoLine('07', 'Arriendos', 1000.0)]));

        $this->assertSame([['0']], $this->rows($con, 'SELECT estado FROM comprobante_cab'));
    }

    public function test_the_receipts_point_at_the_new_header_of_the_rewritten_voucher(): void
    {
        $con = $this->database();
        $this->income($con, '07', 'C7', '100');
        $this->conceptAccount($con, 'C7', '410505', 'C', debit: true);
        $con->query("INSERT INTO comprobante_cab (id_comp, numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (50, 8, 5, '2026-03-10', 'X', 0, 0, 0, 0, '1')");
        // The receipt and another of the same declaration point at the old header, a third elsewhere.
        $this->insert($con, 'tesoreciboscaja', ['id_recibos' => 8, 'id_recaudo' => 40, 'tipo' => '3', 'id_comp' => 50]);
        $this->insert($con, 'tesoreciboscaja', ['id_recibos' => 5, 'id_recaudo' => 40, 'tipo' => '3', 'id_comp' => 50]);
        $this->insert($con, 'tesoreciboscaja', ['id_recibos' => 6, 'id_recaudo' => 41, 'tipo' => '3', 'id_comp' => 49]);

        $response = $this->reflect($con, ReciboReflejadoTest::receipt(lines: [new ReciboReflejadoLine('07', 'Arriendos', 1000.0)]));

        $this->assertTrue($response['status'], $response['msg']);
        $header = $this->rows($con, 'SELECT id_comp FROM comprobante_cab')[0][0];
        $this->assertNotSame('50', $header);
        $this->assertSame([['5', $header], ['6', '49'], ['8', $header]], $this->rows($con, 'SELECT id_recibos, id_comp FROM tesoreciboscaja ORDER BY id_recibos'));
    }

    public function test_a_receipt_with_a_difference_or_several_accounts_is_not_booked_again(): void
    {
        $con = $this->database();
        $this->income($con, '07', 'C7', '100');
        $this->conceptAccount($con, 'C7', '410505', 'C', debit: true);
        $this->insert($con, 'tesoreciboscaja', ['id_recibos' => 8, 'id_recaudo' => 40, 'tipo' => '3', 'ajuste_tipo' => 'menor', 'ajuste_valor' => 1]);
        $receipt = ReciboReflejadoTest::receipt(lines: [new ReciboReflejadoLine('07', 'Arriendos', 1000.0)]);
        $refused = ['status' => false, 'msg' => ReciboCajaReflector::ADJUSTED];

        $this->assertSame($refused, $this->reflect($con, $receipt));
        $con->query("UPDATE tesoreciboscaja SET ajuste_tipo = ''");
        $this->insert($con, 'tesoreciboscaja_cuentas', ['id_recibo' => 8, 'orden' => 1, 'cuenta' => '111005', 'numero' => '1', 'valor' => 1000]);
        $this->assertSame($refused, $this->reflect($con, $receipt));
        $this->assertSame([], $this->rows($con, 'SELECT id_comp FROM comprobante_cab'));
    }

    public function test_a_refused_voucher_leaves_the_receipts_as_they_were(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO comprobante_cab (id_comp, numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (50, 8, 5, '2026-03-10', 'X', 0, 0, 0, 0, '1')");
        $this->insert($con, 'tesoreciboscaja', ['id_recibos' => 8, 'id_recaudo' => 40, 'tipo' => '3', 'id_comp' => 50]);

        // No parametrization: the voucher has no lines and the store refuses it.
        $response = $this->reflect($con, ReciboReflejadoTest::receipt(lines: [new ReciboReflejadoLine('07', 'Arriendos', 1000.0)]));

        $this->assertFalse($response['status']);
        $this->assertSame([['50', '8']], $this->rows($con, 'SELECT id_comp, numerotipo FROM comprobante_cab'));
        $this->assertSame([['50']], $this->rows($con, 'SELECT id_comp FROM tesoreciboscaja WHERE id_recibos = 8'));
    }

    public function test_missing_data_writes_nothing(): void
    {
        $con = $this->database();

        $response = $this->reflect($con, ReciboReflejadoTest::receipt(mode: 'banco', isBankListed: false));

        $this->assertSame(['status' => false, 'msg' => ReciboCajaReflector::MISSING_DATA], $response);
        $this->assertSame([['0'], ['0']], $this->rows($con, 'SELECT COUNT(*) FROM comprobante_cab UNION ALL SELECT COUNT(*) FROM auditoria'));
    }

    public function test_a_closed_period_writes_nothing(): void
    {
        $con = $this->database();

        $response = $this->reflect($con, ReciboReflejadoTest::receipt(date: '2025-12-31'));

        $this->assertSame(['status' => false, 'msg' => ReciboCajaReflector::CLOSED_PERIOD], $response);
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM comprobante_cab'));
    }

    public function test_a_property_tax_receipt_of_another_year_points_the_settlement_receipts_at_its_number(): void
    {
        $con = $this->database();
        $this->insert($con, 'tesoliquidapredial', ['idpredial' => 40, 'codigocatastral' => '010100']);
        $this->insert($con, 'tesoliquidapredial_det', ['idpredial' => 40, 'vigliquidada' => '2025', 'predial' => 900, 'descuentos' => 100, 'totaliquidavig' => 900, 'estado' => 'S']);
        $this->insert($con, 'tesoingresos_predial_det', ['codigo' => '02', 'concepto' => '22', 'vigencia' => '2026']);
        $this->conceptAccount($con, '22', '410501', 'PR', debit: true);
        $this->insert($con, 'tesoingresos_predial_det', ['codigo' => '02', 'concepto' => '31', 'vigencia' => '2026']);
        $this->conceptAccount($con, '31', '580101', 'PR', debit: false);
        $this->insert($con, 'tesoreciboscaja', ['id_recibos' => 3, 'id_recaudo' => 40, 'tipo' => '1', 'id_comp' => 0]);

        $response = $this->reflect($con, ReciboReflejadoTest::receipt(collectionType: '1', lines: [new ReciboReflejadoLine('02', 'Predial', 900.0)]));

        $this->assertTrue($response['status'], $response['msg']);
        $this->assertSame([
            ['410501', 'Ingreso Impuesto Predial Otras Vigencias 2025', '0', '1000'],
            ['110505', 'Ingreso Impuesto Predial Otras Vigencias 2025', '900', '0'],
            ['580101', 'Descuento Pronto Pago 2025', '100', '0'],
        ], $this->rows($con, 'SELECT cuenta, detalle, valdebito, valcredito FROM comprobante_det ORDER BY id_det'));
        $this->assertSame([['8']], $this->rows($con, 'SELECT id_comp FROM tesoreciboscaja WHERE id_recibos = 3'));
    }

    public function test_an_industry_receipt_adjusts_the_rounding_against_the_thousands_account(): void
    {
        $con = $this->database();
        $this->insert($con, 'tesoindustria', ['id_industria' => 40, 'ncuotas' => 1]);
        $this->insert($con, 'tesoindustria_det', ['id_industria' => 40, 'industria' => 997]);
        $this->insert($con, 'tesoparametros', ['desindustria' => 'N', 'desavisos' => 'N', 'desbomberil' => 'N']);
        $this->insert($con, 'tesoingresos_ica_det', ['codigo' => '04', 'concepto' => '04', 'vigencia' => '2026']);
        $this->conceptAccount($con, '04', '410502', 'C', debit: true);
        $this->insert($con, 'dominios', ['nombre_dominio' => 'CUENTA_MILES', 'valor_inicial' => '481008']);

        $this->reflect($con, ReciboReflejadoTest::receipt(collectionType: '2', lines: [new ReciboReflejadoLine('04', 'Industria', 1000.0)]));

        $this->assertSame([
            ['410502', 'Industria y Comercio ', '0', '997', ''],
            ['110505', 'Industria y Comercio caja', '997', '0', ''],
            ['110505', 'AJUSTE DE REDONDEO', '3', '0', '0'],
            ['481008', 'AJUSTE DE REDONDEO', '0', '3', '0'],
        ], $this->rows($con, 'SELECT cuenta, detalle, valdebito, valcredito, cheque FROM comprobante_det ORDER BY id_det'));
    }

    public function test_an_industry_settlement_without_installments_writes_nothing(): void
    {
        $con = $this->database();

        $response = $this->reflect($con, ReciboReflejadoTest::receipt(collectionType: '2', lines: [new ReciboReflejadoLine('04', 'Industria', 1000.0)]));

        $this->assertSame(['status' => false, 'msg' => ReflejoIndustriaComercio::NO_INSTALLMENTS], $response);
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM comprobante_cab'));
    }

    private function database(): mysqli
    {
        $con = $this->cashReceiptDatabase();
        $this->insert($con, 'dominios', ['nombre_dominio' => 'PERMISO_MODIFICA_DOC', 'valor_inicial' => '5555', 'valor_final' => '2026-01-01']);

        return $con;
    }

    /**
     * @param  \Modules\Contabilidad\Reflejo\ReciboCaja\ReciboReflejado  $receipt
     * @return array{status: bool, msg: string}
     */
    private function reflect(mysqli $con, $receipt): array
    {
        return (new ReciboCajaReflector($con))->reflect($receipt, '5555', '2026', new AuditContext(4, 12, 1, '127.0.0.1', '2026-03-10 08:00:00'));
    }

    private function income(mysqli $con, string $income, string $concept, string $percentage): void
    {
        $this->insert($con, 'tesoingresos_det', ['codigo' => $income, 'concepto' => $concept, 'porcentaje' => $percentage, 'vigencia' => '2026', 'estado' => 'S']);
    }

    private function conceptAccount(mysqli $con, string $concept, string $account, string $type, bool $debit): void
    {
        $this->insert($con, 'conceptoscontables_det', [
            'codigo' => $concept, 'tipo' => $type, 'tipocuenta' => 'N', 'cuenta' => $account, 'cc' => '01',
            'debito' => $debit ? 'S' : 'N', 'credito' => $debit ? 'N' : 'S', 'estado' => 'S', 'modulo' => '4', 'fechainicial' => '2022-01-01',
        ]);
    }
}
