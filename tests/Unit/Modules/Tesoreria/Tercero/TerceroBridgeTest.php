<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Tercero;

use Modules\Tesoreria\Tercero\InvalidTercero;
use Modules\Tesoreria\Tercero\TerceroBridge;
use Modules\Tesoreria\Tercero\TerceroConflict;
use Modules\Tesoreria\Tercero\TerceroRecord;
use PHPUnit\Framework\TestCase;

final class TerceroBridgeTest extends TestCase
{
    use TerceroDatabase;

    private const string NOW = '2026-12-21 08:00:00';

    public function test_a_new_third_party_is_created_as_the_screen_creates_it(): void
    {
        $this->terceroDatabase();
        $this->storedThirdParty(40, '1');

        $saved = $this->bridge()->save($this->input(['user_document' => '1010']), '10.0.0.1', self::NOW);

        $this->assertTrue($saved['created']);
        $record = $saved['tercero']->toArray();
        $this->assertSame(41, $record['financiero_id']);
        $this->assertSame(['1006', '13', 'natural', 'ANA', 'PEREZ', 'ANA PEREZ', true, true], [
            $record['identification_number'], $record['document_type'], $record['person_type'], $record['first_name'],
            $record['first_surname'], $record['name'], $record['is_taxpayer'], $record['is_active'],
        ]);
        $this->assertSame(['1', 'Crear', '1010', 'AMS', '41'], array_map('strval', array_values((array) $this->db->table('gen_auditoria')->select('gen_funciones_id', 'accion', 'cedula', 'usuario', 'consecutivo')->first())));
        $this->assertSame(0, $this->db->table('auditoria')->count(), 'AMS has no menu option.');
    }

    public function test_a_legal_person_is_named_by_its_company_name_with_its_check_digit(): void
    {
        $this->terceroDatabase();

        $record = $this->bridge()->save($this->input(['person_type' => 'legal', 'document_type' => '31', 'identification_number' => '800197268', 'business_name' => 'dian', 'first_name' => '']), '', self::NOW)['tercero']->toArray();

        $this->assertSame(['legal', 'DIAN', 'DIAN', '4'], [$record['person_type'], $record['business_name'], $record['name'], $record['verification_digit']]);
    }

    public function test_an_update_keeps_what_ams_leaves_out_and_the_bank_accounts(): void
    {
        $this->terceroDatabase();
        $this->storedThirdParty(5, '1006', ['nombre1' => 'ANA', 'apellido1' => 'PEREZ', 'email' => 'old@x.co', 'proveedor' => '1', 'telefono' => '555']);
        $this->db->table('teso_cuentas_terceros')->insert(['id_tercero' => 5, 'tipo_cuenta' => 'Ahorros', 'codigo_banco' => '07', 'numero_cuenta' => '999']);

        $saved = $this->bridge()->save(['identification_number' => '1006', 'email' => 'new@x.co', 'address' => 'Calle 9'], '', self::NOW);

        $this->assertFalse($saved['created']);
        $row = $this->db->table('terceros')->where('id_tercero', 5)->first();
        $this->assertSame(['ANA', 'PEREZ', 'new@x.co', 'CALLE 9', '555', '1', '1'], [$row->nombre1, $row->apellido1, $row->email, $row->direccion, $row->telefono, $row->proveedor, $row->contribuyente]);
        $this->assertSame(1, $this->db->table('teso_cuentas_terceros')->where('id_tercero', 5)->count());
        $this->assertSame('Editar', $this->db->table('gen_auditoria')->value('accion'));
    }

    public function test_an_update_of_a_third_party_changed_since_ams_read_it_is_refused(): void
    {
        $this->terceroDatabase();
        $this->storedThirdParty(5, '1006', ['nombre1' => 'ANA', 'apellido1' => 'PEREZ', 'email' => 'a@x.co']);
        $fingerprint = $this->bridge()->records(['1006'])[0]->fingerprint();

        $this->db->table('terceros')->where('id_tercero', 5)->update(['email' => 'changed@x.co']);

        try {
            $this->bridge()->save(['identification_number' => '1006', 'email' => 'mine@x.co', 'expected_fingerprint' => $fingerprint], '', self::NOW);
            $this->fail('Expected a conflict.');
        } catch (TerceroConflict $e) {
            $this->assertSame(TerceroBridge::CHANGED, $e->getMessage());
            $this->assertSame('changed@x.co', $e->current->fields['email']);
        }
        $this->assertSame('changed@x.co', $this->db->table('terceros')->value('email'));

        $current = $this->bridge()->records(['1006'])[0]->fingerprint();
        $this->bridge()->save(['identification_number' => '1006', 'email' => 'mine@x.co', 'expected_fingerprint' => $current], '', self::NOW);
        $this->assertSame('mine@x.co', $this->db->table('terceros')->value('email'));
    }

    public function test_another_document_type_is_a_conflict_and_invalid_input_is_refused(): void
    {
        $this->terceroDatabase();
        $this->storedThirdParty(5, '1006');

        $this->expectRefusal(TerceroConflict::class, TerceroBridge::OTHER_DOCUMENT_TYPE, fn () => $this->bridge()->save(['identification_number' => '1006', 'document_type' => '31'], '', self::NOW));
        $this->expectRefusal(InvalidTercero::class, 'Falta el campo identification_number.', fn () => $this->bridge()->save([], '', self::NOW));
        $this->expectRefusal(InvalidTercero::class, 'El campo E-mail es obligatorio.', fn () => $this->bridge()->save($this->input(['identification_number' => '7', 'email' => '']), '', self::NOW));
        $this->assertSame(1, $this->db->table('terceros')->count());
    }

    public function test_the_fingerprint_changes_only_with_a_shared_field(): void
    {
        $this->terceroDatabase();
        $this->storedThirdParty(5, '1006', ['nombre1' => 'ANA']);
        $before = $this->bridge()->records(['1006'])[0]->fingerprint();

        $this->db->table('terceros')->update(['proveedor' => '1']);
        $this->assertSame($before, $this->bridge()->records(['1006'])[0]->fingerprint());

        $this->db->table('terceros')->update(['celular' => '300']);
        $this->assertNotSame($before, $this->bridge()->records(['1006'])[0]->fingerprint());
    }

    public function test_records_and_fingerprints_page_by_document(): void
    {
        $this->terceroDatabase();
        foreach (['30', '10', '20'] as $id => $document) {
            $this->storedThirdParty($id + 1, $document);
        }

        $this->assertSame(['10', '30'], array_map(static fn (TerceroRecord $record): string => $record->fields['identification_number'], $this->bridge()->records(['30', '10', '99', ''])));

        $first = $this->bridge()->fingerprints(null, 2);
        $this->assertSame(['10', '20'], array_column($first['items'], 'identification_number'));
        $this->assertSame('20', $first['next_after']);
        $second = $this->bridge()->fingerprints($first['next_after'], 2);
        $this->assertSame(['30'], array_column($second['items'], 'identification_number'));
        $this->assertNull($second['next_after']);
        $this->assertSame($this->bridge()->records(['30'])[0]->fingerprint(), $second['items'][0]['fingerprint']);
    }

    /**
     * @param  class-string<\Throwable>  $class
     */
    private function expectRefusal(string $class, string $message, callable $action): void
    {
        try {
            $action();
            $this->fail('Expected a refusal: '.$message);
        } catch (\Throwable $e) {
            $this->assertInstanceOf($class, $e);
            $this->assertSame($message, $e->getMessage());
        }
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function input(array $values = []): array
    {
        return [
            'identification_number' => '1006', 'document_type' => '13', 'person_type' => 'natural', 'tax_regime' => '2',
            'first_name' => 'Ana', 'first_surname' => 'Perez', 'address' => 'Calle 1', 'department_code' => '41',
            'municipality_code' => '001', 'email' => 'ana@x.co', 'is_taxpayer' => true,
            ...$values,
        ];
    }

    private function bridge(): TerceroBridge
    {
        return new TerceroBridge($this->db);
    }
}
