<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use App\Audit\AuditContext;
use Modules\Presupuesto\Cdp\AuditoriaCdp;
use Modules\Presupuesto\Cdp\EdicionCdp;
use Modules\Presupuesto\Cdp\EdicionCdpRecorder;
use Modules\Presupuesto\Cdp\InvalidCdpBasico;
use Modules\Presupuesto\Cdp\VigenciaFutura;
use PHPUnit\Framework\TestCase;
use Throwable;

final class EdicionCdpRecorderTest extends TestCase
{
    use CdpBasicoDatabase;

    public function test_it_updates_only_the_header_of_the_movement_shown(): void
    {
        $this->cdpDatabase();
        $this->seedCdpHeader(['consvigencia' => 5, 'fecha' => '2026-03-01', 'solicita' => 'Viejo', 'objeto' => 'Viejo']);
        $this->seedCdpHeader(['consvigencia' => 5, 'fecha' => '2026-04-01', 'solicita' => 'Viejo', 'objeto' => 'Viejo', 'tipo_mov' => '402']);

        $this->save($this->edit(['movement_type' => '402', 'date' => '20/12/2026', 'requested_by' => "O'Neil", 'purpose' => 'Nuevo']));

        $rows = $this->db->table('ccpetcdp')->orderBy('tipo_mov')->get(['tipo_mov', 'fecha', 'solicita', 'objeto'])->map(fn ($row): array => (array) $row)->all();
        $this->assertSame([
            ['tipo_mov' => '201', 'fecha' => '2026-03-01', 'solicita' => 'Viejo', 'objeto' => 'Viejo'],
            ['tipo_mov' => '402', 'fecha' => '2026-12-20', 'solicita' => "O'Neil", 'objeto' => 'Nuevo'],
        ], $rows);
    }

    public function test_the_date_of_a_creation_stays_between_its_neighbors_skipping_annulled_ones(): void
    {
        $this->cdpDatabase();
        $this->seedCdpHeader(['consvigencia' => 3, 'fecha' => '2026-02-10']);
        $this->seedCdpHeader(['consvigencia' => 4, 'fecha' => '2026-02-20', 'estado' => 'N']);
        $this->seedCdpHeader(['consvigencia' => 5, 'fecha' => '2026-03-01']);
        $this->seedCdpHeader(['consvigencia' => 6, 'fecha' => '2026-03-01', 'estado' => 'N']);
        $this->seedCdpHeader(['consvigencia' => 7, 'fecha' => '2026-03-15']);

        $this->assertSame(['fecha_minima' => '2026-02-10', 'fecha_maxima' => '2026-03-15'], $this->recorder()->dateRange('2026', 5, '201'));
        $this->assertSame(['fecha_minima' => null, 'fecha_maxima' => '2026-03-01'], $this->recorder()->dateRange('2026', 3, '201'));
        $this->assertInvalid('La fecha del CDP no puede ser anterior a la del CDP Nº 3 (2026-02-10)', fn () => $this->save($this->edit(['date' => '09/02/2026'])));
        $this->assertInvalid('La fecha del CDP no puede ser posterior a la del CDP Nº 7 (2026-03-15)', fn () => $this->save($this->edit(['date' => '16/03/2026'])));

        $this->save($this->edit(['date' => '10/02/2026']));
        $this->save($this->edit(['date' => '15/03/2026']));
        $this->assertSame('2026-03-15', $this->db->table('ccpetcdp')->where('consvigencia', 5)->value('fecha'));
    }

    public function test_the_date_of_a_reversal_is_not_checked(): void
    {
        $this->cdpDatabase();
        $this->seedCdpHeader(['consvigencia' => 4, 'fecha' => '2026-05-01']);
        $this->seedCdpHeader(['consvigencia' => 5, 'fecha' => '2026-06-01']);
        $this->seedCdpHeader(['consvigencia' => 5, 'fecha' => '2026-06-01', 'tipo_mov' => '401']);

        $this->assertSame(['fecha_minima' => null, 'fecha_maxima' => null], $this->recorder()->dateRange('2026', 5, '401'));
        $this->save($this->edit(['movement_type' => '401', 'date' => '01/01/2026']));

        $this->assertSame('2026-01-01', $this->db->table('ccpetcdp')->where('tipo_mov', '401')->value('fecha'));
    }

    public function test_the_future_years_are_replaced_and_their_old_lines_removed(): void
    {
        $this->cdpDatabase();
        $this->seedCdpHeader(['consvigencia' => 5]);
        $old = $this->db->table('ccpetcdp_vigencias_futuras')->insertGetId(['vigencia' => '2026', 'consvigencia' => 5, 'num_acuerdo' => '1', 'objeto' => 'Viejo']);
        $this->seed('ccpetcdp_vigencias_futuras_det', ['idccpetcdp_vigencia_futura' => $old, 'vigencia' => '2027', 'sector' => 'X', 'fuente' => 'X', 'proyecto' => 'X', 'valor' => 1]);

        $this->save($this->edit([
            'agreement_number' => '012',
            'agreement_purpose' => 'Vías',
            'future_years' => [['year' => '2027', 'sector' => 'Transporte', 'source' => 'SGP', 'project' => 'Vías', 'value' => '1,500.50']],
        ]));

        $agreement = (array) $this->db->table('ccpetcdp_vigencias_futuras')->first();
        $this->assertSame(['2026', 5, '012', 'Vías'], [$agreement['vigencia'], $agreement['consvigencia'], $agreement['num_acuerdo'], $agreement['objeto']]);
        $lines = $this->db->table('ccpetcdp_vigencias_futuras_det')->get();
        $this->assertCount(1, $lines);
        $this->assertSame([$agreement['id'], '2027', 'Transporte', 1500.5], [$lines[0]->idccpetcdp_vigencia_futura, $lines[0]->vigencia, $lines[0]->sector, (float) $lines[0]->valor]);
    }

    public function test_an_agreement_without_lines_is_not_kept(): void
    {
        $this->cdpDatabase();
        $this->seedCdpHeader(['consvigencia' => 5]);
        $this->db->table('ccpetcdp_vigencias_futuras')->insert(['vigencia' => '2026', 'consvigencia' => 5, 'num_acuerdo' => '1', 'objeto' => 'Viejo']);

        $this->save($this->edit(['agreement_number' => '012', 'agreement_purpose' => 'Vías', 'future_years' => []]));

        $this->assertSame(0, $this->db->table('ccpetcdp_vigencias_futuras')->count());
    }

    public function test_a_cdp_that_does_not_exist_is_not_touched(): void
    {
        $this->cdpDatabase();

        $this->assertInvalid('El CDP 5 no existe.', fn () => $this->save($this->edit([
            'future_years' => [['year' => '2027', 'sector' => 'T', 'source' => 'S', 'project' => 'P', 'value' => '1']],
        ])));
        $this->assertSame(0, $this->db->table('ccpetcdp_vigencias_futuras')->count());
    }

    public function test_a_failed_save_writes_nothing(): void
    {
        $this->cdpDatabase();
        $this->seedCdpHeader(['consvigencia' => 5, 'solicita' => 'Viejo']);
        $this->db->statement('DROP TABLE ccpetcdp_vigencias_futuras_det');

        try {
            $this->save($this->edit(['future_years' => [['year' => '2027', 'sector' => 'T', 'source' => 'S', 'project' => 'P', 'value' => '1']]]));
            $this->fail('The save should have failed.');
        } catch (Throwable) {
        }

        $this->assertSame(0, $this->db->table('ccpetcdp_vigencias_futuras')->count());
        $this->assertSame('Viejo', $this->db->table('ccpetcdp')->value('solicita'));
    }

    public function test_the_input_needs_a_date_a_requester_and_complete_future_years(): void
    {
        $edit = EdicionCdp::fromInput($this->input(['future_years' => '[{"year":"2027","sector":"T","source":"S","project":"P","value":"2,000"}]']));
        $this->assertEquals([new VigenciaFutura('2027', 'T', 'S', 'P', 2000.0)], $edit->futureYears);
        $this->assertSame(['2026', 5, '201', '2026-03-01'], [$edit->fiscalYear, $edit->number, $edit->movementType, $edit->date]);

        foreach ([['date' => ''], ['requested_by' => ' '], ['cdp' => 'x'], ['movement_type' => '301'], ['fiscal_year' => '26']] as $missing) {
            $this->assertInvalid(EdicionCdp::MISSING_DATA, fn () => EdicionCdp::fromInput($this->input($missing)));
        }
        foreach ([['sector' => ''], ['value' => 'mil'], ['year' => ' ']] as $missing) {
            $line = [...['year' => '2027', 'sector' => 'T', 'source' => 'S', 'project' => 'P', 'value' => '1'], ...$missing];
            $this->assertInvalid(EdicionCdp::MISSING_FUTURE_YEAR, fn () => EdicionCdp::fromInput($this->input(['future_years' => [$line]])));
        }
    }

    public function test_the_edit_is_audited_with_what_changed(): void
    {
        $this->cdpDatabase();
        $this->seedCdpHeader(['consvigencia' => 5, 'fecha' => '2026-03-01', 'objeto' => 'Viejo', 'solicita' => 'Ana']);

        $this->save($this->edit(['purpose' => 'Nuevo', 'requested_by' => 'Ana', 'date' => '01/03/2026']));

        $this->assertSame(['Editar', '5'], array_values((array) $this->db->table('ccpet_auditoria')->first(['accion', 'consecutivo'])));
        $detail = json_decode((string) $this->db->table('auditoria')->value('detalle'), true);
        $this->assertSame(['CDP|5 de 2026', 'Objeto|Viejo → Nuevo'], $detail['cabecera']);
    }

    private function save(EdicionCdp $edit): void
    {
        $this->recorder()->update($edit, new AuditoriaCdp(new AuditContext(11, 6593, 1, '10.0.0.1', '2026-03-15 10:00:00'), '900', 'Ana', 'GESTION CDP'));
    }

    private function recorder(): EdicionCdpRecorder
    {
        return new EdicionCdpRecorder($this->db);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function edit(array $values = []): EdicionCdp
    {
        return EdicionCdp::fromInput($this->input($values));
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function input(array $values = []): array
    {
        return [
            'fiscal_year' => '2026', 'cdp' => '5', 'movement_type' => '201', 'date' => '01/03/2026', 'requested_by' => 'Hacienda',
            'purpose' => 'Compra', 'agreement_number' => '', 'agreement_purpose' => '', 'future_years' => [], ...$values,
        ];
    }

    private function assertInvalid(string $message, callable $action): void
    {
        try {
            $action();
            $this->fail("Expected: {$message}");
        } catch (InvalidCdpBasico $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }
}
