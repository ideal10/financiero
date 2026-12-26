<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Tercero;

/**
 * A third party (`terceros`) as the AMS endpoints share it: its fields, with
 * English keys, and the name to show for it. The one place that decides
 * whether a third party is a company and what its name is (see fromRow()).
 *
 * AMS mirrors these fields in its `parties` table, with a fingerprint of
 * them, and compares it with api/terceros-fingerprints.php to find the third
 * parties changed here. The fingerprint covers every shared field except the
 * id and the display name (built from the others), and is only ever computed
 * here, so AMS never has to reproduce it.
 */
final readonly class TerceroRecord
{
    /** The columns a record reads. */
    public const array COLUMNS = [
        'id_tercero', 'cedulanit', 'tipodoc', 'codver', 'persona', 'nombre1', 'nombre2', 'apellido1', 'apellido2', 'razonsocial',
        'direccion', 'telefono', 'celular', 'email', 'web', 'depto', 'mnpio', 'regimen', 'contribuyente', 'estado',
    ];

    /** The columns name() and nameSql() read. */
    public const array NAME_COLUMNS = ['persona', 'nombre1', 'nombre2', 'apellido1', 'apellido2', 'razonsocial'];

    /**
     * @param  array<string, string|bool>  $fields  the shared fields, in the fingerprint's order
     */
    private function __construct(public int $id, public string $name, public array $fields)
    {
    }

    /** A `terceros` row (COLUMNS) as its shared fields and name(). */
    public static function fromRow(object $row): self
    {
        $text = static fn (string $column): string => trim((string) ($row->{$column} ?? ''));
        $legal = (int) $text('persona') === TerceroForm::LEGAL;

        $fields = [
            'identification_number' => $text('cedulanit'),
            'document_type' => $text('tipodoc'),
            'verification_digit' => $text('codver'),
            'person_type' => $legal ? 'legal' : 'natural',
            'first_name' => $text('nombre1'),
            'middle_name' => $text('nombre2'),
            'first_surname' => $text('apellido1'),
            'second_surname' => $text('apellido2'),
            'business_name' => $text('razonsocial'),
            'address' => $text('direccion'),
            'phone' => $text('telefono'),
            'mobile_phone' => $text('celular'),
            'email' => $text('email'),
            'website' => $text('web'),
            'department_code' => $text('depto'),
            'municipality_code' => $text('mnpio'),
            'tax_regime' => $text('regimen'),
            // The screens store the types as "1"/"0"; older rows say "S".
            'is_taxpayer' => in_array($text('contribuyente'), ['1', 'S'], true),
            'is_active' => $text('estado') === 'S',
        ];

        return new self((int) $row->id_tercero, self::name($row), $fields);
    }

    /**
     * The name to show for a third party: a legal entity (`persona` 1,
     * whatever its `tipodoc`) by its company name when it has one; anyone
     * else by their names, then the company name, skipping the blank parts;
     * runs of spaces collapsed. Reads only NAME_COLUMNS.
     *
     * @param  object|array<string, mixed>  $row  a `terceros` row, or a row that carries its NAME_COLUMNS
     */
    public static function name(object|array $row): string
    {
        $row = (object) $row;
        $text = static fn (string $column): string => trim((string) ($row->{$column} ?? ''));
        $company = $text('razonsocial');

        $name = (int) $text('persona') === TerceroForm::LEGAL && $company !== ''
            ? $company
            : implode(' ', array_filter([$text('nombre1'), $text('nombre2'), $text('apellido1'), $text('apellido2'), $company], static fn (string $part): bool => $part !== ''));

        return preg_replace('/\s+/', ' ', $name) ?? $name;
    }

    /**
     * name() as an SQL expression, for the lists that select, filter or
     * sort by the name in the query. Empty, not NULL, when the third party
     * is missing from a LEFT JOIN.
     *
     * @param  string  $alias  the `terceros` alias; empty for bare columns
     */
    public static function nameSql(string $alias = ''): string
    {
        $column = static fn (string $name): string => ($alias === '' ? '' : $alias.'.').$name;
        $part = static fn (string $name): string => "NULLIF(TRIM({$column($name)}), '')";
        $names = implode(', ', array_map($part, ['nombre1', 'nombre2', 'apellido1', 'apellido2', 'razonsocial']));

        return "TRIM(REGEXP_REPLACE(IF({$column('persona')} = ".TerceroForm::LEGAL." AND {$part('razonsocial')} IS NOT NULL, {$column('razonsocial')}, CONCAT_WS(' ', {$names})), '[[:space:]]+', ' '))";
    }

    /**
     * sha256 of the shared fields as JSON, in a fixed order.
     */
    public function fingerprint(): string
    {
        return hash('sha256', json_encode($this->fields, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    /**
     * What api/terceros-records.php and api/terceros-save.php give AMS.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'financiero_id' => $this->id,
            ...$this->fields,
            'name' => $this->name,
            'fingerprint' => $this->fingerprint(),
        ];
    }

    /**
     * What api/terceros.php and api/terceros-search.php give for a third
     * party: its name and contact fields, blank (or "0") ones as null.
     *
     * @return array{identification_number: string, document_type: string, name: string, address: string|null, phone: string|null, mobile_phone: string|null, email: string|null, department_code: string|null, municipality_code: string|null, tax_regime: string|null, is_taxpayer: bool, is_active: bool}
     */
    public function summary(): array
    {
        $orNull = fn (string $field): ?string => (string) $this->fields[$field] ?: null;

        return [
            'identification_number' => $this->fields['identification_number'],
            'document_type' => $this->fields['document_type'],
            'name' => $this->name,
            'address' => $orNull('address'),
            'phone' => $orNull('phone'),
            'mobile_phone' => $orNull('mobile_phone'),
            'email' => $orNull('email'),
            'department_code' => $orNull('department_code'),
            'municipality_code' => $orNull('municipality_code'),
            'tax_regime' => $orNull('tax_regime'),
            'is_taxpayer' => $this->fields['is_taxpayer'],
            'is_active' => $this->fields['is_active'],
        ];
    }
}
