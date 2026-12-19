<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Tercero;

/**
 * A third party as the create and edit screens post it, checked as the
 * legacy screen checked it before saving. The person type, document type
 * and document are only read when creating: an edit keeps them.
 *
 * Deliberate difference, with a test: a natural person needs the first
 * name and surname and a legal person the company name, whatever the
 * document type (the legacy check asked a natural person with a NIT for
 * neither, and a legal person for the names it could not type).
 */
final readonly class TerceroForm
{
    public const int LEGAL = 1;

    public const int NATURAL = 2;

    /** `docindentidad` of the NIT, the only type with a check digit. */
    public const int NIT = 31;

    public const string MISSING_IDENTITY = 'Por favor, completa los campos de Tipo persona, Regimen, Tipo documento y Documento.';

    /** The longest text each column takes. */
    private const array MAX_LENGTHS = [
        'Primer nombre' => 50, 'Segundo nombre' => 50, 'Primer apellido' => 50, 'Segundo apellido' => 50,
        'Razón social' => 200, 'Dirección' => 100, 'Teléfono' => 50, 'Celular' => 50, 'E-mail' => 80, 'Página web' => 80,
    ];

    /**
     * @param  list<CuentaBancariaTercero>  $accounts
     */
    public function __construct(
        public int $personType,
        public int $regime,
        public int $documentType,
        public string $document,
        public string $firstName,
        public string $middleName,
        public string $surname,
        public string $secondSurname,
        public string $companyName,
        public string $address,
        public string $phone,
        public string $mobile,
        public string $email,
        public string $website,
        public string $department,
        public string $municipality,
        public bool $isTaxpayer,
        public bool $isSupplier,
        public bool $isEmployee,
        public array $accounts = [],
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  person_type, regime, document_type, document, first_name,
     *                                       middle_name, surname, second_surname, company_name, address,
     *                                       phone, mobile, email, website, department, municipality,
     *                                       is_taxpayer, is_supplier, is_employee (1/0), accounts (JSON list,
     *                                       see CuentaBancariaTercero::fromInput())
     * @param  array{personType: int, documentType: int, document: string}|null  $stored  the third party
     *                                                                                     being edited, whose identity is kept
     *
     * @throws InvalidTercero
     */
    public static function fromInput(array $input, ?array $stored = null): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $int = static fn (string $key): int => preg_match('/^\d+$/', $text($key)) === 1 ? (int) $text($key) : 0;
        $flag = static fn (string $key): bool => in_array($text($key), ['1', 'true', 'S'], true);
        /* Phones, e-mail and website are stored as typed, as the legacy screen did. */
        $raw = static fn (string $key): string => is_scalar($input[$key] ?? null) ? (string) $input[$key] : '';

        $accounts = json_decode($text('accounts') !== '' ? $text('accounts') : '[]', true);
        if (! is_array($accounts) || ! array_is_list($accounts)) {
            throw new InvalidTercero('Las cuentas bancarias no son válidas.');
        }

        $form = new self(
            personType: $stored['personType'] ?? $int('person_type'),
            regime: $int('regime'),
            documentType: $stored['documentType'] ?? $int('document_type'),
            document: $stored['document'] ?? $text('document'),
            firstName: $text('first_name'),
            middleName: $text('middle_name'),
            surname: $text('surname'),
            secondSurname: $text('second_surname'),
            companyName: $text('company_name'),
            address: $text('address'),
            phone: $raw('phone'),
            mobile: $raw('mobile'),
            email: $raw('email'),
            website: $raw('website'),
            department: $text('department'),
            municipality: $text('municipality'),
            isTaxpayer: $flag('is_taxpayer'),
            isSupplier: $flag('is_supplier'),
            isEmployee: $flag('is_employee'),
            accounts: array_map(static fn (mixed $account): CuentaBancariaTercero => CuentaBancariaTercero::fromInput(is_array($account) ? $account : []), $accounts),
        );
        $form->check($stored === null);

        return $form;
    }

    public function isLegal(): bool
    {
        return $this->personType === self::LEGAL;
    }

    /**
     * The check digit: a NIT's, '' for any other document.
     */
    public function checkDigit(): string
    {
        return $this->documentType === self::NIT ? (string) DigitoVerificacion::of($this->document) : '';
    }

    /**
     * @throws InvalidTercero
     */
    private function check(bool $creating): void
    {
        if (! in_array($this->personType, [self::LEGAL, self::NATURAL], true) || $this->regime === 0 || $this->documentType === 0 || $this->document === '') {
            throw new InvalidTercero(self::MISSING_IDENTITY);
        }
        if ($creating && preg_match('/^\d{1,15}$/', $this->document) !== 1) {
            throw new InvalidTercero('El documento solo puede tener números, sin puntos ni dígito de verificación (hasta 15).');
        }
        if ($this->isLegal() && $this->companyName === '') {
            throw new InvalidTercero('Por favor, completa el campo Razón social.');
        }
        if (! $this->isLegal() && ($this->firstName === '' || $this->surname === '')) {
            throw new InvalidTercero('Por favor, completa el campo Primer nombre y Primer apellido.');
        }
        if ($this->address === '' || $this->department === '' || $this->municipality === '') {
            throw new InvalidTercero('Por favor, completa los campos Dirección, Departamento y Municipio.');
        }
        if (! $this->isTaxpayer && ! $this->isSupplier && ! $this->isEmployee) {
            throw new InvalidTercero('Por favor, selecciona al menos un Tipo de tercero.');
        }
        if (trim($this->email) === '') {
            throw new InvalidTercero('El campo E-mail es obligatorio.');
        }
        $values = [
            'Primer nombre' => $this->firstName, 'Segundo nombre' => $this->middleName, 'Primer apellido' => $this->surname,
            'Segundo apellido' => $this->secondSurname, 'Razón social' => $this->companyName, 'Dirección' => $this->address,
            'Teléfono' => $this->phone, 'Celular' => $this->mobile, 'E-mail' => $this->email, 'Página web' => $this->website,
        ];
        foreach ($values as $field => $value) {
            if (mb_strlen($value) > self::MAX_LENGTHS[$field]) {
                throw new InvalidTercero("El campo {$field} no puede tener más de ".self::MAX_LENGTHS[$field].' caracteres.');
            }
        }
    }
}
