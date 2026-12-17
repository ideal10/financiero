<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CambioBanco;

use Modules\Tesoreria\CambioBanco\BankAccount;
use Modules\Tesoreria\CambioBanco\BankChangeRequest;
use Modules\Tesoreria\CambioBanco\DisbursementBankDetails;
use Modules\Tesoreria\CambioBanco\InvalidBankChange;
use Modules\Tesoreria\CambioBanco\PaymentMethod;
use PHPUnit\Framework\TestCase;

final class BankChangeRequestTest extends TestCase
{
    public function test_it_reads_a_valid_form(): void
    {
        $request = BankChangeRequest::fromInput($this->form(), $this->accounts());

        $this->assertSame(1520, $request->disbursement);
        $this->assertSame(PaymentMethod::Transfer, $request->method);
        $this->assertSame('111005', $request->account->account);
        $this->assertSame('TR-99', $request->reference);
        $this->assertSame('Cuenta embargada', $request->reason);
    }

    public function test_the_reason_is_required(): void
    {
        $this->expectExceptionObject(new InvalidBankChange('Falta la causa del cambio.'));

        BankChangeRequest::fromInput($this->form(['causa' => '   ']), $this->accounts());
    }

    public function test_the_payment_method_must_be_cheque_or_transfer(): void
    {
        $this->expectExceptionObject(new InvalidBankChange('Seleccione la forma de pago.'));

        BankChangeRequest::fromInput($this->form(['forma_pago' => 'efectivo']), $this->accounts());
    }

    public function test_the_account_must_be_one_of_the_active_accounts(): void
    {
        $this->expectExceptionObject(new InvalidBankChange('Seleccione una cuenta bancaria activa.'));

        BankChangeRequest::fromInput($this->form(['cuenta' => '999999']), $this->accounts());
    }

    public function test_a_cheque_is_drawn_only_on_a_current_account(): void
    {
        $this->expectExceptionObject(new InvalidBankChange('Seleccione una cuenta bancaria corriente activa.'));

        BankChangeRequest::fromInput($this->form(['forma_pago' => 'cheque']), $this->accounts());
    }

    public function test_a_cheque_on_a_current_account_is_valid(): void
    {
        $request = BankChangeRequest::fromInput($this->form(['forma_pago' => 'cheque', 'cuenta' => '111001']), $this->accounts());

        $this->assertSame('0011-22', $request->account->number);
    }

    public function test_the_disbursement_must_be_a_number(): void
    {
        $this->expectExceptionObject(new InvalidBankChange('El egreso no es válido.'));

        BankChangeRequest::fromInput($this->form(['egreso' => 'abc']), $this->accounts());
    }

    public function test_it_changes_when_the_account_the_reference_or_the_method_differ(): void
    {
        $current = $this->disbursement(method: 'cheque', account: '111001', reference: '554');

        $same = BankChangeRequest::fromInput($this->form(['forma_pago' => 'cheque', 'cuenta' => '111001', 'referencia' => '554']), $this->accounts());
        $otherReference = BankChangeRequest::fromInput($this->form(['forma_pago' => 'cheque', 'cuenta' => '111001', 'referencia' => '555']), $this->accounts());
        $otherAccount = BankChangeRequest::fromInput($this->form(['forma_pago' => 'transferencia', 'cuenta' => '111005', 'referencia' => '554']), $this->accounts());
        $otherMethod = BankChangeRequest::fromInput($this->form(['forma_pago' => 'transferencia', 'cuenta' => '111001', 'referencia' => '554']), $this->accounts());

        $this->assertFalse($same->changes($current));
        $this->assertTrue($otherReference->changes($current));
        $this->assertTrue($otherAccount->changes($current));
        $this->assertTrue($otherMethod->changes($current));
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function form(array $overrides = []): array
    {
        return [
            'egreso' => '1520',
            'forma_pago' => 'transferencia',
            'cuenta' => '111005',
            'referencia' => ' TR-99 ',
            'causa' => ' Cuenta embargada ',
            ...$overrides,
        ];
    }

    /**
     * @return list<BankAccount>
     */
    private function accounts(): array
    {
        return [
            new BankAccount('111001', '0011-22', BankAccount::CURRENT, 'BANCO DE BOGOTA'),
            new BankAccount('111005', '7788-99', 'Ahorros', 'BANCOLOMBIA'),
        ];
    }

    private function disbursement(string $method, string $account, string $reference): DisbursementBankDetails
    {
        return new DisbursementBankDetails(1520, '2026', '2026-03-10', 'S', 88, $method, $account, $reference, '0011-22', '900', 'PROVEEDOR', '', 1000.0, 100.0, [], null);
    }
}
