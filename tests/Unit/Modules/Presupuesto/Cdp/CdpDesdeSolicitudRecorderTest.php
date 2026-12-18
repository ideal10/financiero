<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use App\Audit\AuditContext;
use Modules\Presupuesto\Cdp\AuditoriaCdp;
use Modules\Presupuesto\Cdp\CdpBasicoCatalog;
use Modules\Presupuesto\Cdp\CdpDesdeSolicitud;
use Modules\Presupuesto\Cdp\CdpDesdeSolicitudRecorder;
use Modules\Presupuesto\Cdp\InvalidCdpDesdeSolicitud;
use Modules\Presupuesto\Cdp\SaldoRubroQuery;
use Modules\Presupuesto\Cdp\SolicitudCdpPendienteQuery;
use PHPUnit\Framework\TestCase;

final class CdpDesdeSolicitudRecorderTest extends TestCase
{
    use CdpBasicoDatabase;
    use SolicitudCdpSeeds;

    public function test_it_saves_the_cdp_of_the_request_with_the_next_number_of_its_year(): void
    {
        $this->pendingRequest();
        $this->seedCdpHeader(['consvigencia' => 41, 'fecha' => '2026-12-01']);
        $this->seedCdpHeader(['consvigencia' => 77, 'vigencia' => 2025, 'fecha' => '2025-12-20']);

        $number = $this->recorder()->create($this->cdp(), 'cvega', $this->audit());

        $this->assertSame(42, $number);
        $header = (array) $this->db->table('ccpetcdp')->where('consvigencia', 42)->first();
        $this->assertSame(
            [2026, '2026-12-10', 900.0, 'S', 'SECRETARIA DE GOBIERNO', 'Apertura navideña', 900.0, '201', 'cvega'],
            [$header['vigencia'], $header['fecha'], $header['valor'], $header['estado'], $header['solicita'], $header['objeto'], $header['saldo'], $header['tipo_mov'], $header['user']],
        );
        $lines = $this->db->table('ccpetcdp_detalle')->where('consvigencia', 42)->orderBy('id_cdpdetalle')->get()->map(static fn ($row): array => (array) $row)->all();
        $this->assertCount(2, $lines);
        $this->assertSame(
            ['2026', self::INVESTMENT_ACCOUNT, '96220', self::SOURCE, 600.0, 'S', 600.0, 0.0, '201', self::PROGRAM, 'CSF', '1', self::PROJECT, '16', 'Inversion'],
            [$lines[0]['vigencia'], $lines[0]['cuenta'], $lines[0]['productoservicio'], $lines[0]['fuente'], $lines[0]['valor'], $lines[0]['estado'], $lines[0]['saldo'], $lines[0]['saldo_liberado'], $lines[0]['tipo_mov'], $lines[0]['indicador_producto'], $lines[0]['medio_pago'], $lines[0]['codigo_vigenciag'], $lines[0]['bpim'], $lines[0]['seccion_presupuestal'], $lines[0]['tipo_gasto']],
        );
        $this->assertSame([self::OPERATING_ACCOUNT, '', '', 'Funcionamiento'], [$lines[1]['cuenta'], $lines[1]['bpim'], $lines[1]['indicador_producto'], $lines[1]['tipo_gasto']]);
    }

    public function test_every_line_stores_the_area_sectoral_detail_goal_no_divipola_and_chip_one(): void
    {
        $this->pendingRequest(['id_detalle_sectorial' => '19.01.17', 'meta' => 'Meta 4']);

        $this->recorder()->create($this->cdp(), 'cvega', $this->audit());

        $line = (array) $this->db->table('ccpetcdp_detalle')->orderBy('id_cdpdetalle')->first();
        $this->assertSame(['4', '19.01.17', 'Meta 4', '', '1'], [$line['area'], $line['detalle_sectorial'], $line['meta'], $line['divipola'], $line['chip']]);
    }

    public function test_it_approves_the_request_and_links_its_id_to_the_cdp(): void
    {
        $this->pendingRequest();
        $this->db->table('plan_solicitud_cdp')->where('id', 1)->update(['consecutivo' => 366]);

        $number = $this->recorder()->create($this->cdp(), 'cvega', $this->audit());

        $this->assertSame('A', $this->db->table('plan_solicitud_cdp')->where('id', 1)->value('estado'));
        $this->assertSame([1, '2026', $number], array_values(array_slice((array) $this->db->table('ccpet_solicitud_cdp')->first(), 1)));
    }

    public function test_it_writes_both_audit_logs(): void
    {
        $this->pendingRequest();

        $number = $this->recorder()->create($this->cdp(), 'cvega', $this->audit());

        $this->assertSame(['Crear', (string) $number], [$this->db->table('ccpet_auditoria')->value('accion'), $this->db->table('ccpet_auditoria')->value('consecutivo')]);
        $this->assertSame(['crear', 'Certificado disponibilidad presupuestal'], [$this->db->table('auditoria')->value('accion'), $this->db->table('auditoria')->value('nombre_funcion')]);
    }

    public function test_a_request_no_longer_pending_is_refused(): void
    {
        $this->pendingRequest();
        $this->db->table('plan_solicitud_cdp')->where('id', 1)->update(['estado' => 'A']);

        $this->assertInvalid('La solicitud ya no está pendiente: otro usuario pudo haber creado su CDP o anularla.', fn () => $this->recorder()->create($this->cdp(), 'cvega', $this->audit()));
        $this->assertSame(0, $this->db->table('ccpetcdp')->count());
    }

    public function test_the_date_may_not_predate_the_request(): void
    {
        $this->pendingRequest();

        $this->assertInvalid('La fecha del CDP debe ser igual o mayor a la fecha de la solicitud (2026-12-05).', fn () => $this->recorder()->create($this->cdp('04/12/2026'), 'cvega', $this->audit()));
    }

    public function test_the_date_may_not_predate_the_latest_cdp_of_the_year_not_annulled_whatever_the_date_restriction(): void
    {
        $this->pendingRequest();
        $this->seedCdpHeader(['consvigencia' => 40, 'fecha' => '2026-12-12', 'estado' => 'N']);
        $this->seedCdpHeader(['consvigencia' => 41, 'fecha' => '2026-12-11', 'estado' => 'C']);
        $this->seedCdpHeader(['consvigencia' => 7, 'fecha' => '2027-01-02', 'vigencia' => 2027]);

        $this->assertInvalid('La fecha del nuevo CDP no puede ser anterior a la del último CDP creado (2026-12-11).', fn () => $this->recorder()->create($this->cdp(), 'cvega', $this->audit()));
        $this->assertSame(42, $this->recorder()->create($this->cdp('11/12/2026'), 'cvega', $this->audit()));
    }

    public function test_a_line_may_not_exceed_its_balance_less_the_lines_before_it_and_nothing_is_written(): void
    {
        $this->pendingRequest();
        $this->seedRequestLine(['valor' => 500]);

        $this->assertInvalid(
            'No tiene este saldo disponible. El valor no puede ser mayor al saldo disponible (1.000,00) del proyecto '.self::PROJECT.', programático '.self::PROGRAM.', fuente '.self::SOURCE.'.',
            fn () => $this->recorder()->create($this->cdp(), 'cvega', $this->audit()),
        );
        $this->assertSame([0, 0, 0, 'S'], [
            $this->db->table('ccpetcdp')->count(), $this->db->table('ccpetcdp_detalle')->count(), $this->db->table('ccpet_solicitud_cdp')->count(),
            $this->db->table('plan_solicitud_cdp')->where('id', 1)->value('estado'),
        ]);
    }

    public function test_an_account_of_no_expense_type_is_refused(): void
    {
        $this->pendingRequest();
        $this->seedRequestLine(['cuenta' => '2.9.1', 'id_bpin' => 0, 'indicador' => '']);

        $this->assertInvalid('La cuenta 2.9.1 de la solicitud no pertenece a ningún tipo de gasto.', fn () => $this->recorder()->create($this->cdp(), 'cvega', $this->audit()));
    }

    public function test_a_request_without_lines_is_refused(): void
    {
        $this->requestDatabase();
        $this->seedRequest();

        $this->assertInvalid('La solicitud no tiene detalle para certificar.', fn () => $this->recorder()->create($this->cdp(), 'cvega', $this->audit()));
    }

    public function test_the_number_is_reserved_before_anything_is_read_so_a_save_waiting_on_it_sees_the_cdp_saved_before(): void
    {
        $this->pendingRequest();
        $this->db->enableQueryLog();

        $this->recorder()->create($this->cdp(), 'cvega', $this->audit());

        $this->assertMatchesRegularExpression('/^select max\\(`consvigencia`\\) as `aggregate` from `ccpetcdp` .* for update$/', $this->db->getQueryLog()[0]['query']);
    }

    /**
     * Request 1 with 600 on the investment line and 300 on the operating
     * account, with 1000 of budget on each.
     *
     * @param  array<string, int|float|string>  $investmentLine
     */
    private function pendingRequest(array $investmentLine = []): void
    {
        $this->requestDatabase();
        $this->requestBudget();
        $this->seedRequest();
        $this->seedRequestLine($investmentLine);
        $this->seedRequestLine(['tipo_presupuesto' => 1, 'cuenta' => self::OPERATING_ACCOUNT, 'cpc' => '', 'indicador' => '', 'id_bpin' => 0, 'valor' => 300]);
    }

    private function recorder(): CdpDesdeSolicitudRecorder
    {
        return new CdpDesdeSolicitudRecorder($this->db, new SolicitudCdpPendienteQuery($this->db, new CdpBasicoCatalog($this->db)), new SaldoRubroQuery($this->db));
    }

    private function audit(): AuditoriaCdp
    {
        return new AuditoriaCdp(new AuditContext(11, 6593, 22, '10.0.0.1', '2026-12-10 10:00:00'), '1006856875', 'Carlos hernan vega murcia', 'Certificado disponibilidad presupuestal');
    }

    private function cdp(string $date = '10/12/2026'): CdpDesdeSolicitud
    {
        return CdpDesdeSolicitud::fromInput(['request_id' => '1', 'date' => $date, 'requested_by' => 'SECRETARIA DE GOBIERNO', 'purpose' => 'Apertura navideña']);
    }

    private function assertInvalid(string $message, callable $action): void
    {
        try {
            $action();
            $this->fail("Expected: {$message}");
        } catch (InvalidCdpDesdeSolicitud $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }
}
