<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Rp;

use App\Audit\AuditContext;
use Modules\Presupuesto\Cdp\AuditoriaCdp;
use Modules\Presupuesto\Cdp\CdpBasicoCatalog;
use Modules\Presupuesto\Cdp\SaldoCdpQuery;
use Modules\Presupuesto\Rp\EdicionRp;
use Modules\Presupuesto\Rp\EdicionRpRecorder;
use Modules\Presupuesto\Rp\InvalidRpBasico;
use Modules\Presupuesto\Rp\RpBasicoQuery;
use Modules\Presupuesto\Rp\SaldoRpQuery;
use PHPUnit\Framework\TestCase;

final class EdicionRpRecorderTest extends TestCase
{
    use RpBasicoDatabase;

    public function test_it_updates_only_the_header_of_the_movement_shown_and_every_bank_row_of_the_rp(): void
    {
        $this->scenario();
        $this->seedRp(4, 10, '401', '2026-04-01', 300);
        $this->db->table('ccpetrp')->update(['tercero' => '900123']);
        $this->db->table('ccpetrp')->where('tipo_mov', '201')->update(['supervisor' => '1006']);
        $this->seed('ccpetrp_banco', ['vigencia' => '2026', 'consvigencia' => '4', 'banco' => '', 'estado' => 'S']);

        $this->recorder()->update($this->edit(['third_party' => '800', 'bank_account' => '999', 'contract' => 'CONTRATO-2026-15', 'supervisor' => '9999', 'purpose' => "Papelería 'A'"]), $this->audit());

        $rows = $this->db->table('ccpetrp')->orderBy('tipo_mov')->get(['tipo_mov', 'fecha', 'tercero', 'contrato', 'supervisor', 'detalle'])->map(fn ($row): array => (array) $row)->all();
        $this->assertSame([
            ['tipo_mov' => '201', 'fecha' => '2026-03-06', 'tercero' => '800', 'contrato' => 'CONTRATO-2', 'supervisor' => '1006', 'detalle' => "Papelería 'A'"],
            ['tipo_mov' => '401', 'fecha' => '2026-04-01', 'tercero' => '900123', 'contrato' => '', 'supervisor' => '', 'detalle' => ''],
        ], $rows);
        $this->assertSame(['999', '999'], $this->db->table('ccpetrp_banco')->orderBy('id')->pluck('banco')->all());
        $header = json_decode((string) $this->db->table('auditoria')->value('detalle'), true)['cabecera'];
        $this->assertContains('Tercero|900123 → 800', $header);
        $this->assertContains('Cuenta bancaria|123456 → 999', $header);
        $this->assertNotContains('Tercero (401)|900123 → 900123', $header);
    }

    public function test_it_writes_both_audit_logs_under_the_rp_function(): void
    {
        $this->scenario();

        $this->recorder()->update($this->edit(), $this->audit());

        $this->assertSame([5, 'Editar', '4'], [(int) $this->db->table('ccpet_auditoria')->value('ccpet_funciones_id'), $this->db->table('ccpet_auditoria')->value('accion'), (string) $this->db->table('ccpet_auditoria')->value('consecutivo')]);
        $this->assertSame('editar', $this->db->table('auditoria')->value('accion'));
    }

    public function test_an_rp_without_a_bank_row_gets_one(): void
    {
        $this->scenario();
        $this->db->table('ccpetrp_banco')->delete();

        $this->recorder()->update($this->edit(), $this->audit());

        $this->assertSame([['2026', '4', '123456', 'S']], $this->db->table('ccpetrp_banco')->get(['vigencia', 'consvigencia', 'banco', 'estado'])->map(fn ($row): array => array_values((array) $row))->all());
    }

    public function test_the_date_must_be_in_the_fiscal_year(): void
    {
        $this->scenario();

        $this->assertRefused($this->edit(['date' => '06/03/2025']), 'La fecha debe ser de la vigencia 2026.');
    }

    public function test_the_date_of_a_201_stays_between_the_nearest_rps_not_annulled_nor_reversed(): void
    {
        $this->scenario();
        $this->seedRp(2, 10, '201', '2026-03-01', 1);
        $this->seedRp(3, 10, '201', '2026-03-04', 1);
        $this->seedRp(6, 10, '201', '2026-03-20', 1);
        $this->seedRp(5, 10, '201', '2026-03-31', 1);
        $this->db->table('ccpetrp')->where('consvigencia', 3)->update(['estado' => 'R']);
        $this->db->table('ccpetrp')->where('consvigencia', 5)->update(['estado' => 'N']);

        $this->assertSame(['fecha_minima' => '2026-03-01', 'fecha_maxima' => '2026-03-20'], $this->recorder()->dateRange('2026', 4, '201'));
        $this->assertSame(['fecha_minima' => '2026-01-01', 'fecha_maxima' => '2026-03-05'], $this->recorder()->dateRange('2026', 2, '201'));
        $this->assertRefused($this->edit(['date' => '28/02/2026']), 'La fecha del RP no puede ser anterior a la del RP Nº 2 (01/03/2026).');
        $this->assertRefused($this->edit(['date' => '21/03/2026']), 'La fecha del RP no puede ser posterior a la del RP Nº 6 (20/03/2026).');

        $this->recorder()->update($this->edit(['date' => '02/03/2026']), $this->audit());
        $this->assertSame('2026-03-02', $this->db->table('ccpetrp')->where('consvigencia', 4)->value('fecha'));
    }

    public function test_a_reversal_date_may_not_predate_its_rp_but_is_not_checked_against_other_rps(): void
    {
        $this->scenario();
        $this->seedRp(4, 10, '402', '2026-04-01', 100);
        $this->seedRp(5, 10, '201', '2026-04-02', 1);

        $this->assertSame(['fecha_minima' => '2026-03-05', 'fecha_maxima' => '2026-12-31'], $this->recorder()->dateRange('2026', 4, '402'));
        $this->assertRefused($this->edit(['movement_type' => '402', 'date' => '04/03/2026']), 'La fecha de la reversión no puede ser anterior a la del rp (05/03/2026).');

        $this->recorder()->update($this->edit(['movement_type' => '402', 'date' => '30/04/2026']), $this->audit());
        $this->assertSame('2026-04-30', $this->db->table('ccpetrp')->where('tipo_mov', '402')->value('fecha'));
    }

    public function test_the_third_party_must_exist_and_own_a_new_bank_account(): void
    {
        $this->scenario();

        $this->assertRefused($this->edit(['third_party' => '404']), 'El tercero no existe. Este tercero no esta creado en el sistema.');
        $this->assertRefused($this->edit(['bank_account' => '999']), 'La cuenta bancaria 999 no pertenece al tercero.');
        $this->assertRefused($this->edit(['third_party' => '800']), 'La cuenta bancaria 123456 no pertenece al tercero.');
    }

    public function test_a_stored_bank_account_of_another_owner_does_not_block_other_changes(): void
    {
        $this->scenario();
        $this->db->table('ccpetrp_banco')->update(['banco' => '999']);

        $this->recorder()->update($this->edit(['bank_account' => '999', 'purpose' => 'Nuevo objeto']), $this->audit());

        $this->assertSame('Nuevo objeto', $this->db->table('ccpetrp')->value('detalle'));
    }

    public function test_a_movement_that_does_not_exist_is_not_touched(): void
    {
        $this->scenario();

        $this->assertRefused($this->edit(['movement_type' => '401']), 'El RP 4 no existe en la vigencia 2026.');
        $this->assertSame(0, $this->db->table('ccpet_auditoria')->count());
    }

    /**
     * RP 4 of CDP 10, dated 05/03/2026, of third party 900123 with its
     * account 123456; third party 800 owns account 999.
     */
    private function scenario(): void
    {
        $this->rpDatabase();
        $this->seed('ccpet_funciones', ['id' => 5, 'nombre' => 'Rp']);
        $this->seedThirdParty('900123', 'PAPELERIA SAS', '123456', 1);
        $this->seedThirdParty('800', 'OTRO SAS', '999', 2);
        $this->seedRp(4, 10, '201', '2026-03-05', 300);
        $this->db->table('ccpetrp')->update(['tercero' => '900123']);
        $this->seed('ccpetrp_banco', ['vigencia' => '2026', 'consvigencia' => '4', 'banco' => '123456', 'estado' => 'S']);
    }

    /**
     * @param  array<string, string>  $input
     */
    private function edit(array $input = []): EdicionRp
    {
        return EdicionRp::fromInput([
            'fiscal_year' => '2026', 'rp' => '4', 'movement_type' => '201', 'date' => '06/03/2026', 'contract' => 'OC-12',
            'purpose' => 'Papelería', 'third_party' => '900123', 'bank_account' => '123456', ...$input,
        ]);
    }

    private function recorder(): EdicionRpRecorder
    {
        return new EdicionRpRecorder($this->db, new RpBasicoQuery($this->db, new SaldoCdpQuery($this->db), new SaldoRpQuery($this->db), new CdpBasicoCatalog($this->db)));
    }

    private function audit(): AuditoriaCdp
    {
        return new AuditoriaCdp(new AuditContext(11, 6700, 77, '10.0.0.1', '2026-03-15 10:00:00'), '1006856875', 'Carlos Vega', 'REGISTRO PRESUPUESTAL');
    }

    private function assertRefused(EdicionRp $edit, string $message): void
    {
        try {
            $this->recorder()->update($edit, $this->audit());
            $this->fail('The edit was saved.');
        } catch (InvalidRpBasico $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }
}
