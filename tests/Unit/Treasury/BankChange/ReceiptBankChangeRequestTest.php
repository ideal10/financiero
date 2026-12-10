<?php

declare(strict_types=1);

namespace Tests\Unit\Treasury\BankChange;

use App\Treasury\BankChange\BankAccount;
use App\Treasury\BankChange\InvalidBankChange;
use App\Treasury\BankChange\ReceiptBankChangeRequest;
use App\Treasury\BankChange\ReceiptBankDetails;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReceiptBankChangeRequestTest extends TestCase
{
    public function test_it_reads_the_form(): void
    {
        $request = ReceiptBankChangeRequest::fromInput(['recibo' => '700', 'cuenta' => '111005', 'causa' => '  Error de digitación '], $this->accounts());

        $this->assertSame([700, '111005', '7788-99', 'Error de digitación'], [$request->receipt, $request->account->account, $request->account->number, $request->reason]);
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('invalidForms')]
    public function test_it_refuses_an_invalid_form(array $input, string $message): void
    {
        $this->expectExceptionObject(new InvalidBankChange($message));

        ReceiptBankChangeRequest::fromInput($input, $this->accounts());
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function invalidForms(): array
    {
        return [
            'no receipt' => [['cuenta' => '111005', 'causa' => 'x'], 'El recibo no es válido.'],
            'unknown account' => [['recibo' => '700', 'cuenta' => '111009', 'causa' => 'x'], 'Seleccione una cuenta bancaria activa.'],
            'no reason' => [['recibo' => '700', 'cuenta' => '111005', 'causa' => '  '], 'Falta la causa del cambio.'],
        ];
    }

    public function test_it_changes_the_receipt_only_when_the_account_differs(): void
    {
        $request = ReceiptBankChangeRequest::fromInput(['recibo' => '700', 'cuenta' => '111005', 'causa' => 'x'], $this->accounts());

        $this->assertTrue($request->changes($this->receipt(account: '111001')));
        $this->assertFalse($request->changes($this->receipt(account: '111005')));
    }

    public function test_only_an_active_receipt_deposited_in_a_known_bank_can_be_changed(): void
    {
        $this->assertNull($this->receipt()->changeBlocker());
        $this->assertSame('Solo se puede cambiar el banco de un recibo activo.', $this->receipt(status: 'N')->changeBlocker());
        $this->assertSame('Solo se puede cambiar el banco de un recibo activo.', $this->receipt(status: 'R')->changeBlocker());
        $this->assertStringContainsString('se recaudó por caja', (string) $this->receipt(collectedBy: 'caja')->changeBlocker());
        $this->assertSame('El recibo no tiene cuenta bancaria registrada.', $this->receipt(account: '')->changeBlocker());
    }

    public function test_it_names_the_receipt_states(): void
    {
        $this->assertSame(['Activo', 'Anulado', 'Reversado'], array_map(ReceiptBankDetails::statusLabel(...), ['S', 'N', 'R']));
    }

    /**
     * @return list<BankAccount>
     */
    private function accounts(): array
    {
        return [new BankAccount('111001', '0011-22', 'Corriente', 'BANCO DE BOGOTA'), new BankAccount('111005', '7788-99', 'Ahorros', 'BANCOLOMBIA')];
    }

    private function receipt(string $status = 'S', string $collectedBy = 'banco', string $account = '111001'): ReceiptBankDetails
    {
        return new ReceiptBankDetails(700, '2026', '2026-03-10', $status, $collectedBy, 50, '1', 'Predial', 1000.0, $account, '0011-22', '10203040', 'JUAN PEREZ', [], []);
    }
}
