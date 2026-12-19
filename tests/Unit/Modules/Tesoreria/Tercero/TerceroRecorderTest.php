<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Tercero;

use App\Audit\AuditContext;
use Modules\Tesoreria\Tercero\AuditoriaTercero;
use Modules\Tesoreria\Tercero\InvalidTercero;
use Modules\Tesoreria\Tercero\TerceroCatalog;
use Modules\Tesoreria\Tercero\TerceroForm;
use Modules\Tesoreria\Tercero\TerceroRecorder;
use PHPUnit\Framework\TestCase;

final class TerceroRecorderTest extends TestCase
{
    use TerceroDatabase;

    public function test_a_natural_person_is_stored_as_the_legacy_screen_stored_it(): void
    {
        $this->terceroDatabase();
        $this->storedThirdParty(40, '1');

        $id = $this->recorder()->create($this->form([
            'first_name' => 'josé  maría', 'middle_name' => 'Peña', 'surname' => "O'Neil, Ruiz", 'address' => 'Cra 5 # 10-20', 'phone' => ' 8712 ',
            'accounts' => json_encode([['type' => 'Ahorros', 'bank_code' => '07', 'number' => '123'], ['type' => 'Corriente', 'bank_code' => '01', 'number' => '456']]),
        ]), $this->audit());

        $this->assertSame(41, $id);
        $row = (array) $this->db->table('terceros')->where('id_tercero', 41)->first();
        $this->assertSame(
            ['JOSe MARiA', 'PEnA', 'ONEIL RUIZ', '', 'CRA 5  10-20', ' 8712 ', '13', '1006', '', '2', '2', '1', '0', '0', 'S'],
            array_map('strval', [$row['nombre1'], $row['nombre2'], $row['apellido1'], $row['razonsocial'], $row['direccion'], $row['telefono'], $row['tipodoc'],
                $row['cedulanit'], $row['codver'], $row['persona'], $row['regimen'], $row['contribuyente'], $row['proveedor'], $row['empleado'], $row['estado']]),
        );
        $this->assertSame([['41', 'Ahorros', '07', '123'], ['41', 'Corriente', '01', '456']], $this->accounts());
        $this->assertSame(['1', 'Crear', '1006', 'Ana', '41'], array_map('strval', array_values((array) $this->db->table('gen_auditoria')->select('gen_funciones_id', 'accion', 'cedula', 'usuario', 'consecutivo')->first())));
        $this->assertSame(['crear', 'Tercero contribuyente', '41'], array_values((array) $this->db->table('auditoria')->select('accion', 'nombre_funcion', 'consecutivo')->first()));
        $detail = json_decode((string) $this->db->table('auditoria')->value('detalle'), true);
        $this->assertSame(['Tercero|41', 'Documento|1006'], array_slice($detail['cabecera'], 0, 2));
        $this->assertSame(['Tipo de cuenta', 'Banco', 'Número'], $detail['detalle']['columnas']);
        $this->assertSame(['Ahorros|07|123', 'Corriente|01|456'], $detail['detalle']['contenido']);
    }

    public function test_a_legal_person_stores_the_company_name_and_its_check_digit(): void
    {
        $this->terceroDatabase();

        $id = $this->recorder()->create($this->form(['person_type' => '1', 'document_type' => '31', 'document' => '800197268', 'company_name' => 'dian', 'first_name' => 'X']), $this->audit());

        $row = $this->db->table('terceros')->where('id_tercero', $id)->first();
        $this->assertSame([1, 'DIAN', '', '4'], [$id, $row->razonsocial, $row->nombre1, $row->codver]);
    }

    public function test_a_natural_person_with_a_nit_keeps_its_check_digit(): void
    {
        $this->terceroDatabase();

        $id = $this->recorder()->create($this->form(['document_type' => '31', 'document' => '800197268']), $this->audit());

        $this->assertSame('4', $this->db->table('terceros')->where('id_tercero', $id)->value('codver'));
    }

    public function test_it_refuses_a_repeated_document_and_references_that_do_not_exist(): void
    {
        $this->terceroDatabase();
        $this->storedThirdParty(1, '1006');

        $this->assertRefused('El documento digitado ya existe.', fn () => $this->recorder()->create($this->form(), $this->audit()));
        $this->assertRefused('El tipo de documento no corresponde al tipo de persona.', fn () => $this->recorder()->create($this->form(['document' => '7', 'person_type' => '1', 'document_type' => '13', 'company_name' => 'X']), $this->audit()));
        $this->assertRefused('El tipo de documento no corresponde al tipo de persona.', fn () => $this->recorder()->create($this->form(['document' => '7', 'document_type' => '41']), $this->audit()));
        $this->assertRefused('El municipio no pertenece al departamento.', fn () => $this->recorder()->create($this->form(['document' => '7', 'department' => '05', 'municipality' => '002']), $this->audit()));
        $this->assertRefused(TerceroForm::MISSING_IDENTITY, fn () => $this->recorder()->create($this->form(['document' => '7', 'regime' => '9']), $this->audit()));
        $this->assertRefused('El banco 09 no existe o está inactivo.', fn () => $this->recorder()->create($this->form(['document' => '7', 'accounts' => json_encode([['type' => 'Ahorros', 'bank_code' => '09', 'number' => '1']])]), $this->audit()));
        $this->assertSame(1, $this->db->table('terceros')->count());
    }

    public function test_an_edit_keeps_the_identity_and_replaces_every_account(): void
    {
        $this->terceroDatabase();
        $this->storedThirdParty(5, '1006', ['codver' => '7', 'tipodoc' => 31]);
        $this->db->table('teso_cuentas_terceros')->insert(['id_tercero' => 5, 'tipo_cuenta' => 'Ahorros', 'codigo_banco' => '07', 'numero_cuenta' => '999']);

        $this->recorder()->update(5, $this->form(['first_name' => 'Luis', 'is_employee' => '1', 'regime' => '1'], edit: true), $this->audit());

        $row = $this->db->table('terceros')->where('id_tercero', 5)->first();
        $this->assertSame(['LUIS', 'PEREZ', '1006', '7', '31', '1', '1'], [$row->nombre1, $row->apellido1, $row->cedulanit, $row->codver, (string) $row->tipodoc, (string) $row->regimen, $row->empleado]);
        $this->assertSame([], $this->accounts());
        $this->assertSame(['Editar', '5'], array_values((array) $this->db->table('gen_auditoria')->select('accion', 'consecutivo')->first()));
        $detail = json_decode((string) $this->db->table('auditoria')->value('detalle'), true);
        $this->assertSame(['Tercero|5', 'Documento|1006', 'Régimen|2 → 1', 'Primer nombre|(vacío) → LUIS', 'Primer apellido|(vacío) → PEREZ', 'E-mail|(vacío) → ana@x.co', 'Proveedor|(vacío) → 0', 'Empleado|(vacío) → 1'], $detail['cabecera']);
        $this->assertSame(['Eliminada|Ahorros|07|999'], $detail['detalle']['contenido']);
        $this->assertRefused('El tercero no existe.', fn () => $this->recorder()->update(99, $this->form(edit: true), $this->audit()));
    }

    /**
     * @return list<list<string>>
     */
    private function accounts(): array
    {
        return $this->db->table('teso_cuentas_terceros')->orderBy('id')->get()->map(fn (object $row): array => [(string) $row->id_tercero, $row->tipo_cuenta, $row->codigo_banco, $row->numero_cuenta])->all();
    }

    private function assertRefused(string $message, callable $action): void
    {
        try {
            $action();
            $this->fail('Expected a refusal: '.$message);
        } catch (InvalidTercero $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }

    /**
     * @param  array<string, string>  $values
     */
    private function form(array $values = [], bool $edit = false): TerceroForm
    {
        $input = [
            'person_type' => '2', 'regime' => '2', 'document_type' => '13', 'document' => '1006', 'first_name' => 'Ana', 'surname' => 'Perez',
            'address' => 'Calle 1', 'department' => '41', 'municipality' => '001', 'email' => 'ana@x.co', 'is_taxpayer' => '1',
            ...$values,
        ];

        return TerceroForm::fromInput($input, $edit ? ['personType' => 2, 'documentType' => 31, 'document' => '1006'] : null);
    }

    private function audit(): AuditoriaTercero
    {
        return new AuditoriaTercero(new AuditContext(13, 490, 7, '10.0.0.1', '2026-12-19 08:00:00'), '1006', 'Ana', 'TERCERO CONTRIBUYENTE');
    }

    private function recorder(): TerceroRecorder
    {
        return new TerceroRecorder($this->db, new TerceroCatalog($this->db));
    }
}
