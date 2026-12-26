<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Tercero;

/**
 * A third party (`terceros`) as the AMS endpoints share it: its fields, with
 * English keys, and the name to show for it. The one place that decides
 * whether a third party is a company and what its name is (see fromRow()).
 */
final readonly class TerceroRecord
{
    /** The columns a record reads. */
    public const array COLUMNS = [
        'id_tercero', 'cedulanit', 'tipodoc', 'codver', 'persona', 'nombre1', 'nombre2', 'apellido1', 'apellido2', 'razonsocial',
        'direccion', 'telefono', 'celular', 'email', 'web', 'depto', 'mnpio', 'regimen', 'contribuyente', 'estado',
    ];

    /**
     * @param  array<string, string|bool>  $fields  the shared fields, in a fixed order
     */
    private function __construct(public int $id, public string $name, public array $fields)
    {
    }

    /**
     * A legal entity (`persona` 1, whatever its `tipodoc`) is named by its
     * company name when it has one; anyone else by their names, then the
     * company name, skipping the blank parts.
     */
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

        $names = $legal && $fields['business_name'] !== ''
            ? $fields['business_name']
            : implode(' ', array_filter([$fields['first_name'], $fields['middle_name'], $fields['first_surname'], $fields['second_surname'], $fields['business_name']], static fn (string $part): bool => $part !== ''));

        return new self((int) $row->id_tercero, preg_replace('/\s+/', ' ', $names) ?? $names, $fields);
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
