<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoTransferenciaSgr;

use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Tesoreria\RecaudoTransferenciaSgr\InvalidRecaudoSgr;
use Modules\Tesoreria\RecaudoTransferenciaSgr\NuevoRecaudoSgr;
use Modules\Tesoreria\RecaudoTransferenciaSgr\RecaudoSgrRecorder;
use mysqli;
use PHPUnit\Framework\TestCase;

final class RecaudoSgrRecorderTest extends TestCase
{
    use SgrCollectionTables;

    public function test_it_saves_the_header_lines_discounts_voucher_and_audit(): void
    {
        $con = $this->sgrDatabase();

        $number = $this->recorder($con)->create($this->newCollection(), '2026', $this->guard($con), $this->audit());

        $this->assertSame(1, $number);
        $this->assertSame(
            [['1', '2026-03-10', '2026', '800', '45050', 'DESCUENTOS MARZO, EGRESO 61', '', '892', '01', '1000', 'S', '101', 'D']],
            $this->rows($con, 'SELECT * FROM tesorecaudotransferenciasgr'),
        );
        $this->assertSame([['1', '1', '1000', '0', '101']], $this->rows($con, 'SELECT id_recaudo, ingreso, valor, estado, tipo_mov FROM tesorecaudotransferenciasgr_det'));
        $this->assertSame([['1', '13', '300', 'S']], $this->rows($con, 'SELECT id_recaudo, descuento, valor, estado FROM tesorecaudotransferenciaretencionsgr'));
        $this->assertSame([['1', '46', '2026-03-10', 'DESCUENTOS MARZO, EGRESO 61', '0', '600', '600', '1']], $this->rows($con, 'SELECT numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, estado FROM comprobante_cab'));
        $audit = $this->rows($con, 'SELECT accion, nombre_funcion, consecutivo FROM auditoria');
        $this->assertSame([['crear', RecaudoSgrRecorder::AUDIT_FUNCTION, '1']], $audit);
        $detail = json_decode($this->rows($con, 'SELECT detalle FROM auditoria')[0][0], true);
        $this->assertContains('Valor|1,000.00', $detail['cabecera']);
        $this->assertSame(['Ingreso|1|FONPET|1,000.00', 'Retención||01 - TURISMO|300.00'], $detail['detalle']['contenido']);
    }

    public function test_the_voucher_has_four_lines_per_discount_on_the_accounts_in_force(): void
    {
        $con = $this->sgrDatabase();

        // RE 01 is 2402, in force since 2025, and not the older 2401 of another cost center.
        $this->recorder($con)->create($this->newCollection(), '2026', $this->guard($con), $this->audit());

        $this->assertSame(
            [
                ['111005', '892', '01', 'Descuento . 01 - TURISMO', '300', '0'],
                ['2402', '892', '01', 'Descuento . 01 - TURISMO', '0', '300'],
                ['1904', '892', '01', 'Descuento . 01 - TURISMO', '300', '0'],
                ['190404001', '892', '01', 'Descuento . 01 - TURISMO', '0', '300'],
            ],
            $this->rows($con, 'SELECT cuenta, tercero, centrocosto, detalle, valdebito, valcredito FROM comprobante_det ORDER BY id_det'),
        );
    }

    public function test_a_discount_is_shared_among_the_destinations_lines_by_their_percentages(): void
    {
        $con = $this->sgrDatabase();
        $con->query("UPDATE tesoretenciones_det SET porcentaje = 90 WHERE codigo = '01' AND destino = 'D'");
        $con->query("INSERT INTO tesoretenciones_det (codigo, conceptocausa, conceptosgr, porcentaje, destino) VALUES ('01', '01', '13', 10, 'D')");

        $this->recorder($con)->create($this->newCollection(['retenciones' => json_encode([['retencion' => '13', 'valor' => '305']])]), '2026', $this->guard($con), $this->audit());

        $this->assertSame([['1904', '275'], ['1905', '30']], $this->rows($con, "SELECT cuenta, valdebito FROM comprobante_det WHERE cuenta IN ('1904', '1905') ORDER BY id_det"));
        $this->assertSame([['610', '610']], $this->rows($con, 'SELECT total_debito, total_credito FROM comprobante_cab'));
    }

    public function test_the_source_credited_is_the_last_lines(): void
    {
        $con = $this->sgrDatabase();

        $this->recorder($con)->create($this->newCollection(['ingresos' => json_encode([['fuente' => '1', 'valor' => '600'], ['fuente' => '2', 'valor' => '400']])]), '2026', $this->guard($con), $this->audit());

        $this->assertSame([['190806001', '300']], $this->rows($con, "SELECT cuenta, valcredito FROM comprobante_det WHERE cuenta LIKE '1908%'"));
        $this->assertSame([['1000']], $this->rows($con, 'SELECT valortotal FROM tesorecaudotransferenciasgr'));
    }

    public function test_a_collection_without_discounts_has_no_voucher(): void
    {
        $con = $this->sgrDatabase();

        $this->recorder($con)->create($this->newCollection(['retenciones' => '[]']), '2026', $this->guard($con), $this->audit());

        $this->assertSame([['1']], $this->rows($con, 'SELECT COUNT(*) FROM tesorecaudotransferenciasgr'));
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM comprobante_cab'));
    }

    public function test_the_number_is_taken_on_save_after_every_movement(): void
    {
        $con = $this->sgrDatabase();
        $con->query("INSERT INTO tesorecaudotransferenciasgr VALUES (7, '2026-01-02', 2026, '800', '45050', 'R', '', '892', '01', 5, 'R', '301', '')");

        $this->assertSame(8, $this->recorder($con)->create($this->newCollection(), '2026', $this->guard($con), $this->audit()));
    }

    public function test_the_users_fiscal_year_is_stored_or_the_dates_when_the_user_has_none(): void
    {
        $con = $this->sgrDatabase();

        $this->recorder($con)->create($this->newCollection(), '2025', $this->guard($con), $this->audit());
        $this->recorder($con)->create($this->newCollection(), '', $this->guard($con), $this->audit());

        $this->assertSame([['2025'], ['2026']], $this->rows($con, 'SELECT vigencia FROM tesorecaudotransferenciasgr ORDER BY id_recaudo'));
    }

    public function test_a_collection_before_the_latest_active_one_is_refused(): void
    {
        $con = $this->sgrDatabase();
        $con->query("INSERT INTO tesorecaudotransferenciasgr VALUES (1, '2026-03-11', 2026, '800', '45050', 'A', '', '892', '01', 5, 'S', '101', 'D'), (2, '2026-04-01', 2026, '800', '45050', 'B', '', '892', '01', 5, 'N', '101', 'D')");

        $this->assertRefused($con, $this->newCollection(), 'La fecha no puede ser anterior a la del recaudo 1 (11/03/2026).');
        $this->assertSame('', $this->recorder($con)->dateRefusal('2026-03-11'));
        $this->assertSame(2, $this->recorder($con)->create($this->newCollection(['fecha' => '2026-03-11']), '2026', $this->guard($con), $this->audit()) - 1);
    }

    public function test_a_closed_period_is_refused_even_without_voucher(): void
    {
        $con = $this->sgrDatabase();

        $this->expectException(InvalidComprobanteWrite::class);
        $this->expectExceptionMessage(WriteGuard::CLOSED_PERIOD);

        $this->recorder($con)->create($this->newCollection(['fecha' => '2025-12-31', 'retenciones' => '[]']), '2026', $this->guard($con), $this->audit());
    }

    public function test_unknown_or_unparametrized_codes_save_nothing(): void
    {
        $con = $this->sgrDatabase();

        foreach ([
            [['cuenta' => '111007'], sprintf(RecaudoSgrRecorder::BANK_NOT_FOUND, '111007')],
            [['tercero' => '1'], sprintf(RecaudoSgrRecorder::THIRD_PARTY_NOT_FOUND, '1')],
            [['ingresos' => json_encode([['fuente' => '3', 'valor' => '1000']])], sprintf(RecaudoSgrRecorder::SOURCE_NOT_FOUND, '3')],
            [['retenciones' => json_encode([['retencion' => '20', 'valor' => '300']])], sprintf(RecaudoSgrRecorder::WITHHOLDING_NOT_FOUND, '20')],
            [['retenciones' => json_encode([['retencion' => '22', 'valor' => '300']])], sprintf(RecaudoSgrRecorder::WITHHOLDING_NOT_FOUND, '22')],
            [['destino' => 'M', 'retenciones' => json_encode([['retencion' => '20', 'valor' => '1000']])], 'La retención 03 - ADULTO MAYOR no se puede contabilizar: el concepto de causación 03 no tiene cuenta contable vigente al 10/03/2026 en el centro de costo 01. Corríjalo en Contabilidad (conceptos contables) o en Tesorería › Recursos › Retenciones Pagos.'],
        ] as [$input, $message]) {
            $this->assertRefused($con, $this->newCollection($input), $message);
        }

        $this->assertSame([['0', '0', '0', '0']], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM tesorecaudotransferenciasgr), (SELECT COUNT(*) FROM tesorecaudotransferenciasgr_det), (SELECT COUNT(*) FROM comprobante_cab), (SELECT COUNT(*) FROM auditoria)'));
    }

    public function test_each_withholding_offered_says_why_it_cannot_be_recorded(): void
    {
        $con = $this->sgrDatabase();
        $con->query("UPDATE tesoretenciones_det SET conceptosgr = '-1' WHERE codigo = '07'");

        $issues = fn (string $date): array => array_column($this->recorder($con)->withholdings('M', '01', $date), 'issue', 'id');

        $march = $issues('2026-03-10');
        $this->assertStringContainsString('concepto de causación 99 no tiene cuenta contable', $march[13]);
        $this->assertStringContainsString('concepto de causación 03 no tiene cuenta contable vigente al 10/03/2026', $march[20]);
        // La cuenta del concepto 03 empieza el 1 de junio.
        $this->assertSame('', $issues('2026-06-01')[20]);
        $this->assertNotSame('', $issues('2026-06-01')[21]);
    }

    public function test_the_preview_is_the_voucher_that_is_saved_and_writes_nothing(): void
    {
        $con = $this->sgrDatabase();
        $recorder = $this->recorder($con);
        $collection = $this->newCollection();

        $preview = array_map(static fn (ComprobanteLine $line): array => [$line->account, (string) (float) $line->debit, (string) (float) $line->credit], $recorder->voucherLines($collection));
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM comprobante_cab'));

        $recorder->create($collection, '2026', $this->guard($con), $this->audit());
        $this->assertSame($preview, $this->rows($con, 'SELECT cuenta, valdebito, valcredito FROM comprobante_det ORDER BY id_det'));
    }

    public function test_the_preview_is_empty_while_something_is_missing(): void
    {
        $con = $this->sgrDatabase();
        $complete = ['fecha' => '2026-03-10', 'destino' => 'D', 'cuenta' => '111005', 'centro_costo' => '01', 'ingresos' => '[{"fuente":"1","valor":1000}]', 'retenciones' => '[{"retencion":"13","valor":300}]'];

        $this->assertCount(4, $this->recorder($con)->voucherLines(NuevoRecaudoSgr::draft($complete)));
        foreach (array_keys($complete) as $missing) {
            $this->assertSame([], $this->recorder($con)->voucherLines(NuevoRecaudoSgr::draft([$missing => ''] + $complete)), $missing);
        }
    }

    public function test_annulling_annuls_the_voucher_the_rows_and_the_discounts(): void
    {
        $con = $this->sgrDatabase();
        $recorder = $this->recorder($con);
        $number = $recorder->create($this->newCollection(), '2026', $this->guard($con), $this->audit());

        $recorder->annul($number, $this->guard($con), $this->audit());

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesorecaudotransferenciasgr'));
        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesorecaudotransferenciaretencionsgr'));
        $this->assertSame([['0', '600']], $this->rows($con, 'SELECT estado, total_debito FROM comprobante_cab'));
        $this->assertSame(['crear', 'anular'], array_column($this->rows($con, 'SELECT accion FROM auditoria ORDER BY id'), 0));
        $this->assertStringContainsString('Activo → Anulado', $this->rows($con, "SELECT detalle FROM auditoria WHERE accion = 'anular'")[0][0]);

        $this->expectException(InvalidRecaudoSgr::class);
        $this->expectExceptionMessage(RecaudoSgrRecorder::NOT_ACTIVE);
        $recorder->annul($number, $this->guard($con), $this->audit());
    }

    public function test_annulling_checks_the_period_without_voucher_and_refuses_unknown_numbers(): void
    {
        $con = $this->sgrDatabase();
        $con->query("INSERT INTO tesorecaudotransferenciasgr VALUES (4, '2025-06-01', 2025, '800', '45050', 'VIEJO', '', '892', '01', 5, 'S', '101', '')");

        try {
            $this->recorder($con)->annul(4, $this->guard($con), $this->audit());
            $this->fail('Se anuló un recaudo de un periodo cerrado');
        } catch (InvalidComprobanteWrite $e) {
            $this->assertSame(WriteGuard::CLOSED_PERIOD, $e->getMessage());
        }
        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesorecaudotransferenciasgr'));

        $this->expectException(InvalidRecaudoSgr::class);
        $this->expectExceptionMessage(sprintf(RecaudoSgrRecorder::NOT_FOUND, 9));
        $this->recorder($con)->annul(9, $this->guard($con), $this->audit());
    }

    public function test_ver_offers_anular_only_for_active_collections_in_an_open_period(): void
    {
        $con = $this->sgrDatabase();
        $recorder = $this->recorder($con);

        $this->assertTrue($recorder->canAnnul('S', '2026-03-10', 'jdoe'));
        $this->assertFalse($recorder->canAnnul('N', '2026-03-10', 'jdoe'));
        $this->assertFalse($recorder->canAnnul('R', '2026-03-10', 'jdoe'));
        $this->assertFalse($recorder->canAnnul('S', '2025-12-31', 'jdoe'));
    }

    private function assertRefused(mysqli $con, NuevoRecaudoSgr $collection, string $message): void
    {
        try {
            $this->recorder($con)->create($collection, '2026', $this->guard($con), $this->audit());
            $this->fail('Se guardó un recaudo inválido: '.$message);
        } catch (InvalidRecaudoSgr $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }
}
