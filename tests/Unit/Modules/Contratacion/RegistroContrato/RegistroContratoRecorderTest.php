<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion\RegistroContrato;

use App\Audit\AuditContext;
use Modules\Contratacion\RegistroContrato\InvalidRegistroContrato;
use Modules\Contratacion\RegistroContrato\RegistroContratoForm;
use Modules\Contratacion\RegistroContrato\RegistroContratoRecorder;
use Modules\Presupuesto\Cdp\AuditoriaCdp;
use PHPUnit\Framework\TestCase;

final class RegistroContratoRecorderTest extends TestCase
{
    use RegistroContratoDatabase;

    public function test_a_new_registration_takes_the_next_number_of_its_year_and_is_audited(): void
    {
        $this->registroDatabase();
        $this->registration(7);
        $this->registration(40, ['vigencia' => '2025', 'fecha' => '2025-05-01']);

        $created = $this->recorder()->create($this->form([
            'start_date' => '2026-03-15', 'months' => '3', 'days' => '10', 'supervisor' => '1006', 'bank_account' => '123',
            'items' => json_encode([['description' => 'Resma', 'unit' => 'und', 'quantity' => '2', 'unit_value' => '10.25']]),
        ]), $this->audit());

        $this->assertSame(8, $created['number']);
        $row = (array) $this->db->table('ccp_registro_contrato')->where('id', $created['id'])->first();
        $this->assertSame(
            ['2026', '8', '371', 'S', 'CPS-1', 'CO1.1', '2026-03-15', '2026-06-24', '1006', '123', 'N', 'N', '0', '0', '', ''],
            array_map('strval', [$row['vigencia'], $row['codigo'], $row['cdp'], $row['estado'], $row['contrato'], $row['secop_codigo'], $row['fecha_inicio'], $row['fecha_terminacion'],
                $row['supervisor'], $row['cuenta_banco'], $row['garantias'], $row['ingresa_almacen'], $row['id_paa'], $row['cod_paa'], $row['modalidad'], $row['anexo']]),
        );
        $this->assertSame([['8', '2026', '0', 'Resma', 'UND', '20.5']], $this->db->table('ccp_registro_contrato_det')->get()->map(fn (object $line): array => array_map('strval', [$line->codigo, $line->vigencia, $line->cod_articulo, $line->descripcion, $line->unidad, $line->valor_total]))->all());
        $this->assertSame(['3', 'Crear', '8', 'Ana'], array_map('strval', array_values((array) $this->db->table('ccpet_auditoria')->select('ccpet_funciones_id', 'accion', 'consecutivo', 'usuario')->first())));
        $this->assertSame(['crear', 'Registro de contratos', '8'], array_values((array) $this->db->table('auditoria')->select('accion', 'nombre_funcion', 'consecutivo')->first()));
        $detail = json_decode((string) $this->db->table('auditoria')->value('detalle'), true);
        $this->assertSame(['Registro|8 de 2026', 'Fecha|2026-03-10', 'CDP|371'], array_slice($detail['cabecera'], 0, 3));
        $this->assertSame(['0|Resma|UND|2.00|10.25|20.50'], $detail['detalle']['contenido']);
    }

    public function test_a_new_registration_leaves_the_lines_of_another_years_registration_of_its_number(): void
    {
        $this->registroDatabase();
        $this->registration(1, ['vigencia' => '2025', 'fecha' => '2025-05-01']);
        $this->db->table('ccp_registro_contrato_det')->insert(['codigo' => 1, 'vigencia' => '2025', 'cod_articulo' => 0, 'descripcion' => 'De 2025', 'unidad' => 'UND', 'cantidad' => 1, 'valor_unitario' => 1, 'valor_total' => 1]);

        $created = $this->recorder()->create($this->form(), $this->audit());

        $this->assertSame(1, $created['number']);
        $this->assertSame(['De 2025'], $this->db->table('ccp_registro_contrato_det')->pluck('descripcion')->all());
    }

    public function test_the_contract_number_and_secop_code_are_unique_among_the_years_live_registrations(): void
    {
        $this->registroDatabase();
        $this->registration(1, ['contrato' => 'CPS-1 ', 'secop_codigo' => 'OTRO']);
        $this->registration(2, ['contrato' => 'X', 'secop_codigo' => 'CO1.1', 'cdp' => 50]);

        $this->assertRefused('El número de contrato ya se encuentra registrado en la vigencia actual.', fn () => $this->recorder()->create($this->form(), $this->audit()));
        $this->db->table('ccp_registro_contrato')->where('codigo', 1)->update(['estado' => 'N']);
        $this->assertRefused('El código SECOP ya se encuentra registrado en la vigencia actual.', fn () => $this->recorder()->create($this->form(), $this->audit()));
        $this->db->table('ccp_registro_contrato')->where('codigo', 2)->update(['vigencia' => '2025']);

        $this->assertSame(2, $this->recorder()->create($this->form(), $this->audit())['number']);
    }

    public function test_an_act_a_reserve_and_an_addition_skip_the_uniqueness(): void
    {
        $this->registroDatabase();
        $principal = $this->registration(1, ['contrato' => 'CPS-1', 'secop_codigo' => 'CO1.1', 'cdp' => 50]);

        $addition = $this->recorder()->create($this->form(['is_addition' => '1', 'principal_id' => (string) $principal]), $this->audit());
        $reserve = $this->recorder()->create($this->form(['cdp' => '372', 'is_reserve' => '1']), $this->audit());

        $this->assertSame([2, 3], [$addition['number'], $reserve['number']]);
        $this->assertSame([[(string) $addition['id'], (string) $principal, '371', 'S']], $this->db->table('ccp_registro_contrato_adiciones')->get()->map(fn (object $row): array => array_map('strval', [$row->registro_id, $row->registro_id_principal, $row->cdp, $row->estado]))->all());
        $this->assertSame('1', (string) $this->db->table('ccp_registro_contrato')->where('id', $addition['id'])->value('es_adicion'));
    }

    public function test_a_principal_with_additions_can_still_be_saved(): void
    {
        $this->registroDatabase();
        $principal = $this->registration(1, ['cdp' => 371, 'contrato' => 'CPS-1', 'secop_codigo' => 'CO1.1']);
        $this->registration(2, ['cdp' => 50, 'contrato' => 'CPS-1', 'secop_codigo' => 'CO1.1', 'es_adicion' => 1]);

        $this->recorder()->update($principal, $this->form(['purpose' => 'Editado']), $this->audit());

        $this->assertSame('Editado', $this->db->table('ccp_registro_contrato')->where('id', $principal)->value('objeto'));
    }

    public function test_the_principal_must_be_a_live_registration_of_the_year_that_is_not_an_addition(): void
    {
        $this->registroDatabase();
        $annulled = $this->registration(1, ['estado' => 'N', 'cdp' => 50]);
        $addition = $this->registration(2, ['es_adicion' => 1, 'cdp' => 51]);
        $other = $this->registration(3, ['vigencia' => '2025', 'cdp' => 52]);

        foreach ([$annulled, $addition, $other, 999] as $principal) {
            $this->assertRefused('El consecutivo principal no existe en la vigencia, está anulado o es una adición.', fn () => $this->recorder()->create($this->form(['is_addition' => '1', 'principal_id' => (string) $principal]), $this->audit()));
        }
    }

    public function test_a_cdp_with_a_live_registration_of_the_year_is_refused(): void
    {
        $this->registroDatabase();
        $this->registration(4, ['cdp' => 371, 'contrato' => 'Z', 'secop_codigo' => 'Z']);

        $this->assertRefused('El CDP 371 ya tiene el registro de contrato 4 en la vigencia 2026.', fn () => $this->recorder()->create($this->form(), $this->audit()));

        $this->db->table('ccp_registro_contrato')->update(['estado' => 'N']);
        $this->assertSame(5, $this->recorder()->create($this->form(), $this->audit())['number']);
    }

    public function test_with_a_procurement_plan_the_term_and_guarantees_may_not_both_be_empty(): void
    {
        $this->registroDatabase();
        $this->seedRequest(planCode: 'P-9');

        $this->assertRefused('La duración y las garantias son obligatorias llenarlas.', fn () => $this->recorder()->create($this->form(), $this->audit()));
        $this->assertSame(1, $this->recorder()->create($this->form(['guarantees' => 'S']), $this->audit())['number']);
    }

    public function test_an_edit_replaces_only_the_lines_of_its_year_and_writes_the_act_on_the_cdp_request(): void
    {
        $this->registroDatabase();
        $requestId = $this->seedRequest();
        $id = $this->registration(5, ['cdp' => 371, 'contrato' => 'CPS-1', 'secop_codigo' => 'CO1.1']);
        $this->db->table('ccp_registro_contrato_det')->insert([
            ['codigo' => 5, 'vigencia' => '2026', 'cod_articulo' => 0, 'descripcion' => 'Viejo', 'unidad' => 'UND', 'cantidad' => 1, 'valor_unitario' => 1, 'valor_total' => 1],
            ['codigo' => 5, 'vigencia' => '2025', 'cod_articulo' => 0, 'descripcion' => 'De otro año', 'unidad' => 'UND', 'cantidad' => 1, 'valor_unitario' => 1, 'valor_total' => 1],
        ]);

        $this->recorder()->update($id, $this->form([
            'cdp' => '999', 'document_type' => '2', 'act_number' => '45', 'act_date' => '2026-03-01', 'purpose' => 'Nuevo objeto',
            'goes_to_warehouse' => 'S', 'items' => json_encode([['article_code' => '0100001', 'description' => 'Resma', 'unit' => 'und', 'quantity' => '1', 'unit_value' => '3']]),
        ]), $this->audit());

        $row = $this->db->table('ccp_registro_contrato')->where('id', $id)->first();
        $this->assertSame(['5', '371', 'Nuevo objeto', '2', 'S'], array_map('strval', [$row->codigo, $row->cdp, $row->objeto, $row->tipo_documento, $row->ingresa_almacen]));
        $this->assertSame([['2025', '0', 'De otro año', 'UND'], ['2026', '100001', 'Resma', 'und']], $this->db->table('ccp_registro_contrato_det')->orderBy('vigencia')->get()->map(fn (object $line): array => [$line->vigencia, (string) $line->cod_articulo, $line->descripcion, $line->unidad])->all());
        $request = $this->db->table('plan_solicitud_cdp')->where('id', $requestId)->first();
        $this->assertSame(['2', '4', '45', '2026-03-01'], array_map('strval', [$request->tipo_contrato_o_acto, $request->tipo_contrato, $request->numero_acto, $request->fecha_acto]));
        $this->assertSame(['Editar', '5'], array_map('strval', array_values((array) $this->db->table('ccpet_auditoria')->select('accion', 'consecutivo')->first())));
        $detail = json_decode((string) $this->db->table('auditoria')->value('detalle'), true);
        $this->assertContains('Objeto|Objeto 5 → Nuevo objeto', $detail['cabecera']);
        $this->assertContains('Ingresa almacén|N → S', $detail['cabecera']);
        $this->assertSame(['Eliminada', 'Agregada'], array_map(fn (string $row): string => explode('|', $row)[0], $detail['detalle']['contenido']));
    }

    public function test_an_edit_without_changes_succeeds_and_a_date_of_another_year_is_refused(): void
    {
        $this->registroDatabase();
        $id = $this->registration(5, ['cdp' => 371, 'contrato' => 'CPS-1', 'secop_codigo' => 'CO1.1']);

        $this->recorder()->update($id, $this->form(), $this->audit());
        $this->recorder()->update($id, $this->form(), $this->audit());

        $this->assertSame(2, $this->db->table('ccpet_auditoria')->count());
        $this->assertRefused('La fecha debe estar en la vigencia del registro (2026).', fn () => $this->recorder()->update($id, $this->form(['date' => '2027-01-02']), $this->audit()));
    }

    public function test_an_edit_keeps_its_own_contract_number_and_unlinks_an_addition_no_longer_marked(): void
    {
        $this->registroDatabase();
        $principal = $this->registration(1, ['cdp' => 50, 'contrato' => 'P', 'secop_codigo' => 'P']);
        $id = $this->registration(2, ['cdp' => 371, 'contrato' => 'CPS-1', 'secop_codigo' => 'CO1.1', 'es_adicion' => 1]);
        $this->db->table('ccp_registro_contrato_adiciones')->insert(['registro_id' => $id, 'registro_id_principal' => $principal, 'cdp' => 371]);

        $this->recorder()->update($id, $this->form(), $this->audit());

        $this->assertSame(['N', '0'], [$this->db->table('ccp_registro_contrato_adiciones')->value('estado'), (string) $this->db->table('ccp_registro_contrato')->where('id', $id)->value('es_adicion')]);

        $this->recorder()->update($id, $this->form(['is_addition' => '1', 'principal_id' => (string) $principal]), $this->audit());
        $this->assertSame([1, 'S'], [$this->db->table('ccp_registro_contrato_adiciones')->count(), $this->db->table('ccp_registro_contrato_adiciones')->value('estado')]);
        $this->assertRefused('No puede seleccionar el mismo registro como consecutivo principal.', fn () => $this->recorder()->update($id, $this->form(['is_addition' => '1', 'principal_id' => (string) $id]), $this->audit()));
    }

    public function test_an_annulled_registration_is_not_edited(): void
    {
        $this->registroDatabase();
        $id = $this->registration(5, ['estado' => 'N']);

        $this->assertRefused('El registro de contrato está anulado y no se puede editar.', fn () => $this->recorder()->update($id, $this->form(), $this->audit()));
        $this->assertRefused('El registro de contrato no existe.', fn () => $this->recorder()->update(999, $this->form(), $this->audit()));
    }

    public function test_only_a_pending_registration_is_annulled_with_its_addition_link(): void
    {
        $this->registroDatabase();
        $pending = $this->registration(1);
        $approved = $this->registration(2, ['estado' => 'A']);
        $this->db->table('ccp_registro_contrato_adiciones')->insert(['registro_id' => $pending, 'registro_id_principal' => $approved, 'cdp' => 1]);

        $this->recorder()->annul($pending, $this->audit());

        $this->assertSame(['N', 'N'], [$this->db->table('ccp_registro_contrato')->where('id', $pending)->value('estado'), $this->db->table('ccp_registro_contrato_adiciones')->value('estado')]);
        $this->assertSame(['anular', '1'], array_values((array) $this->db->table('auditoria')->select('accion', 'consecutivo')->first()));
        $this->assertContains('Estado|S → N', json_decode((string) $this->db->table('auditoria')->value('detalle'), true)['cabecera']);
        $this->assertRefused('El registro de contrato ya está anulado.', fn () => $this->recorder()->annul($pending, $this->audit()));
        $this->assertRefused('El registro de contrato ya tiene RP (aprobado) y no se puede anular.', fn () => $this->recorder()->annul($approved, $this->audit()));
    }

    private function seedRequest(string $planCode = ''): int
    {
        $planId = 0;
        if ($planCode !== '') {
            $this->db->table('plan_modalidad_seleccion')->insert(['codigo' => 3, 'nombre' => 'Mínima cuantía']);
            $planId = (int) $this->db->table('contraplancompras')->insertGetId(['codplan' => $planCode, 'duracionest' => '', 'modalidad' => '3']);
        }
        $requestId = (int) $this->db->table('plan_solicitud_cdp')->insertGetId(['id_paa' => $planId, 'tipo_contrato_o_acto' => 1, 'tipo_contrato' => 2]);
        $this->db->table('ccpet_solicitud_cdp')->insert(['id_solicitud_cdp' => $requestId, 'vigencia' => '2026', 'consecutivo' => 371]);

        return $requestId;
    }

    private function assertRefused(string $message, callable $action): void
    {
        try {
            $action();
            $this->fail('Expected the recorder to refuse: '.$message);
        } catch (InvalidRegistroContrato $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }

    /**
     * @param  array<string, string>  $values
     */
    private function form(array $values = []): RegistroContratoForm
    {
        return RegistroContratoForm::fromInput([
            'date' => '2026-03-10', 'cdp' => '371', 'purpose' => 'Compra de papel', 'third_party' => '900123', 'government_type' => '1',
            'secop_type' => '4', 'document_type' => '1', 'contract_type' => '4', 'contract_number' => 'CPS-1', 'secop_code' => 'CO1.1',
            ...$values,
        ]);
    }

    private function audit(): AuditoriaCdp
    {
        return new AuditoriaCdp(new AuditContext(11, 339, 7, '10.0.0.1', '2026-03-10 08:00:00'), '1006', 'Ana', 'Registro de contratos');
    }

    private function recorder(): RegistroContratoRecorder
    {
        return new RegistroContratoRecorder($this->db);
    }
}
