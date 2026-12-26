<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\SolicitudCdp;

use Modules\Presupuesto\Cdp\VigenciaFutura;
use Modules\Presupuesto\SolicitudCdp\EdicionSolicitudCdp;
use Modules\Presupuesto\SolicitudCdp\InvalidSolicitudCdp;
use Modules\Presupuesto\SolicitudCdp\LineaSolicitud;
use Modules\Presupuesto\SolicitudCdp\NuevaSolicitudCdp;
use Modules\Presupuesto\SolicitudCdp\SaldoSolicitudQuery;
use Modules\Presupuesto\SolicitudCdp\SolicitudCdpCatalog;
use Modules\Presupuesto\SolicitudCdp\SolicitudCdpRecorder;
use Modules\Presupuesto\SolicitudCdp\VigenciasFuturasSolicitud;
use PHPUnit\Framework\TestCase;

final class SolicitudCdpRecorderTest extends TestCase
{
    use SolicitudCdpDatabase;

    protected function setUp(): void
    {
        $this->solicitudDatabase();
    }

    public function test_it_creates_the_request_with_the_next_number_of_the_user_fiscal_year_its_lines_future_years_and_audit(): void
    {
        $this->seedRequest(['consecutivo' => 41, 'estado' => 'A', 'fecha_solicitud' => '2026-12-20']);

        $created = $this->recorder()->create($this->request([$this->investmentLineWith(600), $this->operatingLine(300)], futureYears: new VigenciasFuturasSolicitud('7', 'Acuerdo', [
            new VigenciaFutura('2027', '33', 'F', 'P', 500.0),
        ])), '2026', $this->audit());

        $this->assertSame(42, $created['number']);
        $header = $this->db->table('plan_solicitud_cdp')->where('id', $created['id'])->first();
        $this->assertSame(['2026', '2026-12-18', '2026-12-31', 'S', '0000-00-00', '7', 500.0], [
            $header->vigencia, $header->fecha_solicitud, $header->fecha_vencimiento, $header->estado, $header->fecha_acto,
            $header->numero_vigencia_futura, (float) $header->total_vigencia_futura,
        ]);
        $this->assertSame([[3, 345, self::PROGRAM, 600.0], [3, 0, '', 300.0]], $this->db->table('plan_solicitud_cdp_det')->where('id_solicitud_cdp', $created['id'])->orderBy('id')->get()
            ->map(fn ($row): array => [(int) $row->tipo_presupuesto, (int) $row->id_bpin, $row->indicador, (float) $row->valor])->all());
        $this->assertSame(1, $this->db->table('plan_solicitud_cdp_vigencias_futuras')->where('solicitud_id', $created['id'])->count());
        $this->assertSame(['2', 'Crear', '42'], array_values(array_map('strval', (array) $this->db->table('ccpet_auditoria')->first(['ccpet_funciones_id', 'accion', 'consecutivo']))));
        $detail = $this->auditDetail();
        $this->assertContains('Solicitud|42 de 2026', $detail['cabecera']);
        $this->assertContains('Fecha|2026-12-18', $detail['cabecera']);
        $this->assertContains('Vigencias futuras|2027 33 P F 500.00', $detail['cabecera']);
        $this->assertSame('Valor', end($detail['detalle']['columnas']));
        $this->assertCount(2, $detail['detalle']['contenido']);
        $this->assertStringEndsWith('|600.00', $detail['detalle']['contenido'][0]);
    }

    /**
     * The detail of the last `auditoria` entry, as the audit report reads it.
     *
     * @return array{cabecera: list<string>, detalle: array{columnas: list<string>, contenido: list<string>}}
     */
    private function auditDetail(): array
    {
        return json_decode((string) $this->db->table('auditoria')->orderByDesc('id')->value('detalle'), true);
    }

    public function test_only_a_pending_request_dates_the_earliest_new_one(): void
    {
        $this->seedRequest(['fecha_solicitud' => '2026-12-30', 'estado' => 'N']);
        $this->seedRequest(['id' => 2, 'consecutivo' => 367, 'fecha_solicitud' => '2026-12-19']);

        $this->expectExceptionMessage('La fecha de solicitud debe ser igual o mayor a la ultima solicitud de CDP creada');
        $this->recorder()->create($this->request([$this->operatingLine()]), '2026', $this->audit());
    }

    public function test_the_lines_on_one_budget_line_may_not_ask_for_more_than_its_balance_counting_pending_requests(): void
    {
        $this->seedRequest();
        $this->seedRequestLine(['valor' => 300]);

        $this->expectExceptionMessage('El valor no puede ser mayor al saldo: el rubro '.self::PROJECT.' / '.self::PROGRAM.' - '.self::SOURCE.' tiene $700.00 y se piden $800.00.');
        $this->recorder()->create($this->request([
            $this->investmentLineWith(500), $this->investmentLineWith(300, ['cpc' => '96221']),
        ]), '2026', $this->audit());
    }

    /**
     * @return array<string, array{\Closure(self): list<LineaSolicitud>, string}>
     */
    public static function refusedLines(): array
    {
        return [
            'duplicated' => [fn (self $test): array => [$test->operatingLine(), $test->operatingLine(5)], 'Este detalle ya ha sido agregado'],
            'no account' => [fn (self $test): array => [$test->operatingLine(5, ['account' => ''])], 'Falta incluir valor CCPET. '],
            'no source' => [fn (self $test): array => [$test->operatingLine(5, ['source' => ''])], 'Todos los campos con (*) son obligatorios'],
            'no value' => [fn (self $test): array => [$test->operatingLine(0)], 'Todos los campos con (*) son obligatorios'],
            'no cpc' => [fn (self $test): array => [$test->investmentLineWith(5, ['cpc' => ''])], 'Falta incluir el cpc'],
            'cpc with longer codes under it' => [fn (self $test): array => [$test->investmentLineWith(5, ['cpc' => '96330'])], 'Código CPC equivocado. Escoja el código CPC del último nivel (96330 tiene códigos más largos).'],
            'unknown project' => [fn (self $test): array => [$test->investmentLineWith(5, ['project' => '999'])], 'El proyecto 999 no existe en la vigencia 2026.'],
        ];
    }

    /**
     * @param  \Closure(self): list<LineaSolicitud>  $lines
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('refusedLines')]
    public function test_it_refuses_the_lines_the_legacy_screen_refused_and_saves_nothing(\Closure $lines, string $message): void
    {
        $this->seed('ccpetprogramarclasificadoresgastos', ['cuenta' => self::INVESTMENT_ACCOUNT, 'clasificadores' => '3']);
        $this->seed('ccpetservicios', ['grupo' => '9633099', 'padre' => '9633', 'titulo' => 'Otros', 'ciiu' => '', 'cpc' => '', 'version' => 1, 'concuipocpc' => '']);

        try {
            $this->recorder()->create($this->request($lines($this)), '2026', $this->audit());
            $this->fail('The request was saved.');
        } catch (InvalidSolicitudCdp $e) {
            $this->assertSame($message, $e->getMessage());
        }
        $this->assertSame(0, $this->db->table('plan_solicitud_cdp')->count());
    }

    public function test_sectors_19_and_22_need_their_sectoral_codes_in_a_regional_general_entity(): void
    {
        $this->db->table('configbasica')->update(['orden' => 'Dptal']);
        $line = $this->investmentLineWith(5, ['program' => '190105300']);

        $this->expectExceptionMessage('El detalle sectorial debe ser distinto a 0');
        $this->recorder()->create($this->request([$line]), '2026', $this->audit());
    }

    public function test_an_edit_changes_the_date_expiry_purpose_future_years_and_lines_counting_the_balance_without_its_own_lines(): void
    {
        $this->seedRequest(['consecutivo' => 10, 'fecha_solicitud' => '2026-12-01']);
        $this->seedRequestLine(['valor' => 900]);

        $this->recorder()->update(new EdicionSolicitudCdp(1, '2026-12-02', 'Otro objeto', new VigenciasFuturasSolicitud(), [
            $this->investmentLineWith(950), $this->operatingLine(100),
        ]), $this->audit());

        $header = $this->db->table('plan_solicitud_cdp')->first();
        $this->assertSame(['2026-12-02', '2026-12-31', 'Otro objeto'], [$header->fecha_solicitud, $header->fecha_vencimiento, $header->objeto]);
        $this->assertSame([950.0, 100.0], $this->db->table('plan_solicitud_cdp_det')->orderBy('id')->pluck('valor')->map(fn ($value): float => (float) $value)->all());
        $this->assertSame(['Update', '10'], array_values((array) $this->db->table('ccpet_auditoria')->first(['accion', 'consecutivo'])));
        $detail = $this->auditDetail();
        $this->assertContains('Fecha|2026-12-01 → 2026-12-02', $detail['cabecera']);
        $this->assertContains('Objeto|Apertura navideña → Otro objeto', $detail['cabecera']);
        $this->assertNotContains('Estado|S → S', $detail['cabecera']);
        $this->assertSame('Cambio', $detail['detalle']['columnas'][0]);
        $this->assertSame(['Eliminada', 'Agregada', 'Agregada'], array_map(fn (string $row): string => explode('|', $row)[0], $detail['detalle']['contenido']));
    }

    public function test_a_request_saved_over_the_balance_may_lower_its_values_but_not_raise_them(): void
    {
        $this->seedRequest();
        $this->seedRequestLine(['valor' => 900]);
        $this->seedRequestLine(['cpc' => '96221', 'valor' => 600]);
        $edit = fn (array $lines): EdicionSolicitudCdp => new EdicionSolicitudCdp(1, '2026-12-05', 'Apertura', new VigenciasFuturasSolicitud(), $lines);

        $this->recorder()->update($edit([$this->investmentLineWith(900), $this->investmentLineWith(500, ['cpc' => '96221'])]), $this->audit());
        $this->assertSame(1400.0, (float) $this->db->table('plan_solicitud_cdp_det')->sum('valor'));

        $this->expectExceptionMessage('tiene $1,000.00 y se piden $1,450.00.');
        $this->recorder()->update($edit([$this->investmentLineWith(950), $this->investmentLineWith(500, ['cpc' => '96221'])]), $this->audit());
    }

    public function test_an_edit_without_lines_leaves_them_and_may_change_an_approved_request(): void
    {
        $this->seedRequest(['estado' => 'A']);
        $this->seedRequestLine(['valor' => 900]);

        $this->recorder()->update(new EdicionSolicitudCdp(1, '2026-12-05', 'Apertura', new VigenciasFuturasSolicitud()), $this->audit());

        $this->assertSame(1, $this->db->table('plan_solicitud_cdp_det')->count());
    }

    public function test_the_lines_of_a_request_with_a_cdp_cannot_change(): void
    {
        $this->seedRequest(['estado' => 'A']);
        $this->seed('ccpet_solicitud_cdp', ['id_solicitud_cdp' => 1, 'vigencia' => '2026', 'consecutivo' => 9]);
        $this->seedCdpHeader(['consvigencia' => 9]);

        $this->expectExceptionMessage('Los rubros de la solicitud 366 no se pueden cambiar: ya tiene CDP.');
        $this->recorder()->update(new EdicionSolicitudCdp(1, '2026-12-05', 'Apertura', new VigenciasFuturasSolicitud(), [$this->operatingLine()]), $this->audit());
    }

    public function test_an_edited_date_stays_between_the_neighbour_requests_that_are_not_annulled(): void
    {
        $this->seedRequest(['consecutivo' => 10, 'fecha_solicitud' => '2026-12-05']);
        $this->seedRequest(['id' => 2, 'consecutivo' => 11, 'fecha_solicitud' => '2026-12-10', 'estado' => 'N']);
        $this->seedRequest(['id' => 3, 'consecutivo' => 12, 'fecha_solicitud' => '2026-12-12']);

        $this->assertSame(['fecha_minima' => null, 'fecha_maxima' => '2026-12-12'], $this->recorder()->dateRange('2026', 10));
        $this->assertSame(['fecha_minima' => '2026-12-05', 'fecha_maxima' => null], $this->recorder()->dateRange('2026', 12));
        $this->recorder()->update(new EdicionSolicitudCdp(1, '2026-12-11', 'Apertura', new VigenciasFuturasSolicitud()), $this->audit());
        $this->expectExceptionMessage('La fecha de solicitud no puede ser posterior a la de la solicitud Nº 12 (2026-12-12)');
        $this->recorder()->update(new EdicionSolicitudCdp(1, '2026-12-13', 'Apertura', new VigenciasFuturasSolicitud()), $this->audit());
    }

    public function test_only_a_pending_request_without_a_cdp_is_annulled_and_the_screen_is_told_why(): void
    {
        $this->seedRequest();
        $this->seedRequest(['id' => 2, 'consecutivo' => 367, 'estado' => 'A']);
        $this->seed('ccpet_solicitud_cdp', ['id_solicitud_cdp' => 2, 'vigencia' => '2026', 'consecutivo' => 9]);
        $this->seedCdpHeader(['consvigencia' => 9]);

        $this->assertNull($this->recorder()->refusal(1));
        $this->assertSame('La solicitud 367 ya tiene el CDP 9.', $this->recorder()->refusal(2));
        $this->recorder()->annul(1, $this->audit());

        $this->assertSame('N', $this->db->table('plan_solicitud_cdp')->where('id', 1)->value('estado'));
        $this->assertContains('Estado|S → N', $this->auditDetail()['cabecera']);
        $this->assertSame('La solicitud 366 ya está anulada.', $this->recorder()->refusal(1));
        $this->expectExceptionMessage('La solicitud 367 ya tiene el CDP 9.');
        $this->recorder()->annul(2, $this->audit());
    }

    /**
     * @param  list<LineaSolicitud>  $lines
     */
    private function request(array $lines, ?VigenciasFuturasSolicitud $futureYears = null): NuevaSolicitudCdp
    {
        return new NuevaSolicitudCdp('2026-12-18', 4, 7, '3', '', '33', NuevaSolicitudCdp::CONTRACT, 4, '', null, 'Apertura', $lines, $futureYears ?? new VigenciasFuturasSolicitud());
    }

    private function recorder(): SolicitudCdpRecorder
    {
        return new SolicitudCdpRecorder($this->db, new SaldoSolicitudQuery($this->db), new SolicitudCdpCatalog($this->db));
    }
}
