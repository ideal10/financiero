<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Tercero;

use Modules\Tesoreria\Tercero\TerceroRecord;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TerceroRecordTest extends TestCase
{
    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function names(): iterable
    {
        yield 'a company by its company name' => [['tipodoc' => 31, 'persona' => 1, 'razonsocial' => ' ACME  SAS ', 'nombre1' => 'LUIS'], 'ACME SAS'];
        yield 'a company with no company name by its names' => [['tipodoc' => 31, 'persona' => 1, 'nombre1' => 'LUIS', 'apellido1' => 'ROA'], 'LUIS ROA'];
        yield 'a person with a NIT by their names' => [['tipodoc' => 31, 'persona' => 2, 'nombre1' => 'LUIS', 'apellido1' => 'ROA'], 'LUIS ROA'];
        yield 'a person skipping the blank names' => [['nombre1' => 'ANA', 'nombre2' => ' ', 'apellido1' => 'PEREZ', 'apellido2' => 'GIL'], 'ANA PEREZ GIL'];
        yield 'a person with only a company name' => [['razonsocial' => 'TIENDA ANA'], 'TIENDA ANA'];
        yield 'nobody' => [[], ''];
    }

    /**
     * @param  array<string, mixed>  $values
     */
    #[DataProvider('names')]
    public function test_the_name_depends_on_the_person_type_not_the_document_type(array $values, string $name): void
    {
        $this->assertSame($name, TerceroRecord::fromRow($this->row($values))->name);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function displayNames(): iterable
    {
        yield 'a person with all four names' => [['persona' => 2, 'nombre1' => 'JUAN', 'nombre2' => 'CARLOS', 'apellido1' => 'PEREZ', 'apellido2' => 'GOMEZ'], 'JUAN CARLOS PEREZ GOMEZ'];
        yield 'a person without middle names, empty' => [['persona' => 2, 'nombre1' => 'ANA', 'nombre2' => '', 'apellido1' => 'RUIZ', 'apellido2' => ''], 'ANA RUIZ'];
        yield 'a person without middle names, NULL' => [['persona' => 2, 'nombre1' => 'ANA', 'nombre2' => null, 'apellido1' => 'RUIZ', 'apellido2' => null], 'ANA RUIZ'];
        yield 'a company with a NIT as an integer' => [['persona' => 1, 'tipodoc' => 31, 'razonsocial' => 'ALCALDIA DE EJEMPLO'], 'ALCALDIA DE EJEMPLO'];
        yield 'a company with a NIT as text' => [['persona' => '1', 'tipodoc' => '31', 'razonsocial' => 'ALCALDIA DE EJEMPLO'], 'ALCALDIA DE EJEMPLO'];
        yield 'a NIT alone does not make a company' => [['persona' => 2, 'tipodoc' => '31', 'nombre1' => 'LUIS', 'apellido1' => 'ROA', 'razonsocial' => 'TIENDA LUIS'], 'LUIS ROA TIENDA LUIS'];
        yield 'extra whitespace' => [['persona' => 2, 'nombre1' => '  JUAN ', 'nombre2' => " \t", 'apellido1' => 'PEREZ  DE LA  CRUZ '], 'JUAN PEREZ DE LA CRUZ'];
        yield 'a person who also has a company name' => [['persona' => 2, 'nombre1' => 'MARIA', 'apellido1' => 'LOPEZ', 'razonsocial' => 'PANADERIA MARIA'], 'MARIA LOPEZ PANADERIA MARIA'];
        yield 'all empty' => [['persona' => null, 'nombre1' => null, 'nombre2' => '', 'apellido1' => ' ', 'apellido2' => null, 'razonsocial' => null], ''];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    #[DataProvider('displayNames')]
    public function test_name_reads_only_the_name_columns_of_a_row_or_array(array $row, string $name): void
    {
        $this->assertSame($name, TerceroRecord::name($row));
        $this->assertSame($name, TerceroRecord::name((object) $row));
    }

    public function test_name_is_the_name_of_the_record(): void
    {
        $values = ['persona' => 1, 'razonsocial' => ' ACME  SAS ', 'nombre1' => 'LUIS'];

        $this->assertSame(TerceroRecord::fromRow($this->row($values))->name, TerceroRecord::name($values));
    }

    public function test_the_sql_name_follows_the_same_rule_on_the_alias(): void
    {
        $this->assertSame(
            "TRIM(REGEXP_REPLACE(IF(t.persona = 1 AND NULLIF(TRIM(t.razonsocial), '') IS NOT NULL, t.razonsocial, "
            ."CONCAT_WS(' ', NULLIF(TRIM(t.nombre1), ''), NULLIF(TRIM(t.nombre2), ''), NULLIF(TRIM(t.apellido1), ''), NULLIF(TRIM(t.apellido2), ''), NULLIF(TRIM(t.razonsocial), ''))), '[[:space:]]+', ' '))",
            TerceroRecord::nameSql('t'),
        );
        $this->assertStringNotContainsString('.', TerceroRecord::nameSql());
        $this->assertSame([], array_diff(TerceroRecord::NAME_COLUMNS, TerceroRecord::COLUMNS));
    }

    public function test_it_reads_the_shared_fields(): void
    {
        $record = TerceroRecord::fromRow($this->row(['tipodoc' => 31, 'persona' => 1, 'codver' => '4', 'razonsocial' => 'ACME SAS', 'email' => ' a@x.co ']));

        $this->assertSame(5, $record->id);
        $this->assertSame(
            ['900', '31', '4', 'legal', 'ACME SAS', 'a@x.co', '41', '001', '2', true, true],
            [
                $record->fields['identification_number'], $record->fields['document_type'], $record->fields['verification_digit'],
                $record->fields['person_type'], $record->fields['business_name'], $record->fields['email'], $record->fields['department_code'],
                $record->fields['municipality_code'], $record->fields['tax_regime'], $record->fields['is_taxpayer'], $record->fields['is_active'],
            ],
        );
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function taxpayerValues(): iterable
    {
        yield 'the screens\' 1' => ['1', true];
        yield 'the older rows\' S' => ['S', true];
        yield 'the screens\' 0' => ['0', false];
        yield 'empty' => ['', false];
    }

    #[DataProvider('taxpayerValues')]
    public function test_both_stored_forms_of_a_taxpayer_count(string $stored, bool $isTaxpayer): void
    {
        $this->assertSame($isTaxpayer, TerceroRecord::fromRow($this->row(['contribuyente' => $stored]))->fields['is_taxpayer']);
    }

    public function test_the_summary_of_the_lookups_gives_blank_fields_as_null(): void
    {
        $summary = TerceroRecord::fromRow($this->row(['tipodoc' => 31, 'persona' => 1, 'razonsocial' => 'ACME SAS', 'telefono' => ' 555 ', 'regimen' => 0]))->summary();

        $this->assertSame([
            'identification_number' => '900', 'document_type' => '31', 'name' => 'ACME SAS', 'address' => 'CALLE 1', 'phone' => '555',
            'mobile_phone' => null, 'email' => null, 'department_code' => '41', 'municipality_code' => '001', 'tax_regime' => null,
            'is_taxpayer' => true, 'is_active' => true,
        ], $summary);
    }

    /**
     * The lookups compared `contribuyente` with "S" alone, so every third
     * party saved by the screens ("1") read as not a taxpayer.
     */
    public function test_the_summary_counts_a_taxpayer_as_the_record_does(): void
    {
        $this->assertTrue(TerceroRecord::fromRow($this->row(['contribuyente' => '1']))->summary()['is_taxpayer']);
        $this->assertFalse(TerceroRecord::fromRow($this->row(['contribuyente' => '0']))->summary()['is_taxpayer']);
    }

    public function test_only_state_s_is_active(): void
    {
        $this->assertFalse(TerceroRecord::fromRow($this->row(['estado' => 'N']))->fields['is_active']);
    }

    /**
     * A `terceros` row as the database gives it: `tipodoc`, `persona` and
     * `regimen` are integers.
     *
     * @param  array<string, mixed>  $values
     */
    private function row(array $values): object
    {
        return (object) [
            'id_tercero' => 5, 'cedulanit' => '900', 'tipodoc' => 13, 'codver' => '', 'persona' => 2, 'nombre1' => '', 'nombre2' => '',
            'apellido1' => '', 'apellido2' => '', 'razonsocial' => '', 'direccion' => 'CALLE 1', 'telefono' => '', 'celular' => '',
            'email' => '', 'web' => '', 'depto' => '41', 'mnpio' => '001', 'regimen' => 2, 'contribuyente' => '1', 'estado' => 'S',
            ...$values,
        ];
    }
}
