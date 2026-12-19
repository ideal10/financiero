<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Tercero;

use Modules\Tesoreria\Tercero\CuentaBancariaTercero;
use Modules\Tesoreria\Tercero\DigitoVerificacion;
use Modules\Tesoreria\Tercero\InvalidTercero;
use Modules\Tesoreria\Tercero\TerceroForm;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TerceroFormTest extends TestCase
{
    public function test_the_check_digit_follows_the_legacy_formula(): void
    {
        $this->assertSame([4, 8, 7, 8, 2, null], [
            DigitoVerificacion::of('800197268'), DigitoVerificacion::of('900123456'), DigitoVerificacion::of('860034313'),
            DigitoVerificacion::of('1'), DigitoVerificacion::of('12345678901'), DigitoVerificacion::of('80019726-8'),
        ]);
    }

    public function test_it_reads_a_legal_person_with_its_accounts_and_nit_check_digit(): void
    {
        $form = TerceroForm::fromInput($this->input([
            'person_type' => '1', 'document_type' => '31', 'document' => '800197268', 'first_name' => '', 'surname' => '', 'company_name' => 'Papeleria SAS',
            'is_supplier' => '1', 'accounts' => json_encode([['type' => 'Ahorros', 'bank_code' => '07', 'number' => '123']]),
        ]));

        $this->assertTrue($form->isLegal());
        $this->assertSame('4', $form->checkDigit());
        $this->assertEquals([new CuentaBancariaTercero('Ahorros', '07', '123')], $form->accounts);
    }

    public function test_only_a_nit_has_a_check_digit(): void
    {
        $this->assertSame('', TerceroForm::fromInput($this->input())->checkDigit());
        $this->assertSame('4', TerceroForm::fromInput($this->input(['document_type' => '31', 'document' => '800197268']))->checkDigit());
    }

    public function test_phones_email_and_website_are_kept_as_typed(): void
    {
        $form = TerceroForm::fromInput($this->input(['email' => 'ana@x.co ', 'phone' => ' 8712']));

        $this->assertSame(['ana@x.co ', ' 8712'], [$form->email, $form->phone]);
    }

    public function test_an_edit_keeps_the_stored_identity(): void
    {
        $form = TerceroForm::fromInput($this->input(['person_type' => '1', 'document_type' => '31', 'document' => '999']), ['personType' => 2, 'documentType' => 13, 'document' => '1006-A']);

        $this->assertSame([2, 13, '1006-A'], [$form->personType, $form->documentType, $form->document]);
    }

    /**
     * @return iterable<string, array{array<string, string>, string}>
     */
    public static function refusals(): iterable
    {
        yield 'no person type' => [['person_type' => '3'], TerceroForm::MISSING_IDENTITY];
        yield 'no regime' => [['regime' => ''], TerceroForm::MISSING_IDENTITY];
        yield 'no document' => [['document' => ''], TerceroForm::MISSING_IDENTITY];
        yield 'document with dots' => [['document' => '1.006'], 'El documento solo puede tener números, sin puntos ni dígito de verificación (hasta 15).'];
        yield 'natural without surname' => [['surname' => ''], 'Por favor, completa el campo Primer nombre y Primer apellido.'];
        yield 'natural with nit without names' => [['document_type' => '31', 'first_name' => ''], 'Por favor, completa el campo Primer nombre y Primer apellido.'];
        yield 'legal without company name' => [['person_type' => '1', 'company_name' => ''], 'Por favor, completa el campo Razón social.'];
        yield 'no address' => [['address' => ' '], 'Por favor, completa los campos Dirección, Departamento y Municipio.'];
        yield 'no municipality' => [['municipality' => ''], 'Por favor, completa los campos Dirección, Departamento y Municipio.'];
        yield 'no type' => [['is_taxpayer' => '0'], 'Por favor, selecciona al menos un Tipo de tercero.'];
        yield 'no email' => [['email' => ' '], 'El campo E-mail es obligatorio.'];
        yield 'long address' => [['address' => str_repeat('a', 101)], 'El campo Dirección no puede tener más de 100 caracteres.'];
        yield 'bad account' => [['accounts' => json_encode([['type' => 'Ahorros', 'bank_code' => '07', 'number' => '12-3']])], 'Cada cuenta bancaria necesita tipo de cuenta, banco y un número de cuenta de hasta 20 dígitos.'];
        yield 'bad accounts' => [['accounts' => '{"a":1}'], 'Las cuentas bancarias no son válidas.'];
    }

    /**
     * @param  array<string, string>  $values
     */
    #[DataProvider('refusals')]
    public function test_it_refuses_what_cannot_be_saved(array $values, string $message): void
    {
        $this->expectException(InvalidTercero::class);
        $this->expectExceptionMessage($message);

        TerceroForm::fromInput($this->input($values));
    }

    /**
     * @param  array<string, string>  $values
     * @return array<string, string>
     */
    private function input(array $values = []): array
    {
        return [
            'person_type' => '2', 'regime' => '2', 'document_type' => '13', 'document' => '1006', 'first_name' => 'Ana', 'surname' => 'Perez',
            'address' => 'Calle 1', 'department' => '41', 'municipality' => '001', 'email' => 'ana@x.co', 'is_taxpayer' => '1',
            ...$values,
        ];
    }
}
