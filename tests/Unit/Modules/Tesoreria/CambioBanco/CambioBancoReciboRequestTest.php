<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CambioBanco;

use Modules\Tesoreria\CambioBanco\CuentaBancaria;
use Modules\Tesoreria\CambioBanco\InvalidCambioBanco;
use Modules\Tesoreria\CambioBanco\CambioBancoReciboRequest;
use Modules\Tesoreria\CambioBanco\BancoReciboDetails;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CambioBancoReciboRequestTest extends TestCase
{
    public function test_it_reads_the_form(): void
    {
        $request = CambioBancoReciboRequest::fromInput(['recibo' => '700', 'cuenta' => '111005', 'causa' => '  Error de digitación '], $this->accounts());

        $this->assertSame([700, '111005', '7788-99', 'Error de digitación'], [$request->receipt, $request->account->account, $request->account->number, $request->reason]);
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('invalidForms')]
    public function test_it_refuses_an_invalid_form(array $input, string $message): void
    {
        $this->expectExceptionObject(new InvalidCambioBanco($message));

        CambioBancoReciboRequest::fromInput($input, $this->accounts());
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

    public function test_it_changes_the_receipt_only_when_the_account_differs_or_it_was_collected_in_cash(): void
    {
        $request = CambioBancoReciboRequest::fromInput(['recibo' => '700', 'cuenta' => '111005', 'causa' => 'x'], $this->accounts());

        $this->assertTrue($request->changes($this->receipt(account: '111001')));
        $this->assertFalse($request->changes($this->receipt(account: '111005')));
        $this->assertTrue($request->changes($this->receipt(collectedBy: 'caja', account: '111005', cashAccount: '110505')));
    }

    public function test_only_an_active_receipt_with_a_known_bank_or_cash_account_can_be_changed(): void
    {
        $this->assertNull($this->receipt()->changeBlocker());
        $this->assertNull($this->receipt(collectedBy: 'caja', account: '', cashAccount: '110505')->changeBlocker());
        $this->assertSame('Solo se puede cambiar el banco de un recibo activo.', $this->receipt(status: 'N')->changeBlocker());
        $this->assertSame('Solo se puede cambiar el banco de un recibo activo.', $this->receipt(status: 'R')->changeBlocker());
        $this->assertSame('El recibo se recaudó por caja y no tiene cuenta de caja registrada.', $this->receipt(collectedBy: 'caja', account: '')->changeBlocker());
        $this->assertSame('El recibo no dice si se recaudó por banco o por caja.', $this->receipt(collectedBy: '')->changeBlocker());
        $this->assertSame('El recibo no tiene cuenta bancaria registrada.', $this->receipt(account: '')->changeBlocker());
    }

    public function test_the_voucher_lines_to_move_are_on_the_bank_or_on_the_cash(): void
    {
        $this->assertSame('111001', $this->receipt()->voucherAccount());
        $this->assertSame('110505', $this->receipt(collectedBy: 'caja', account: '', cashAccount: '110505')->voucherAccount());
    }

    public function test_it_names_the_receipt_states(): void
    {
        $this->assertSame(['Activo', 'Anulado', 'Reversado'], array_map(BancoReciboDetails::statusLabel(...), ['S', 'N', 'R']));
    }

    /**
     * @return list<CuentaBancaria>
     */
    private function accounts(): array
    {
        return [new CuentaBancaria('111001', '0011-22', 'Corriente', 'BANCO DE BOGOTA'), new CuentaBancaria('111005', '7788-99', 'Ahorros', 'BANCOLOMBIA')];
    }

    private function receipt(string $status = 'S', string $collectedBy = 'banco', string $account = '111001', string $cashAccount = ''): BancoReciboDetails
    {
        return new BancoReciboDetails(700, '2026', '2026-03-10', $status, $collectedBy, 50, '1', 'Predial', 1000.0, $account, $cashAccount, '0011-22', '10203040', 'JUAN PEREZ', [], []);
    }
}
