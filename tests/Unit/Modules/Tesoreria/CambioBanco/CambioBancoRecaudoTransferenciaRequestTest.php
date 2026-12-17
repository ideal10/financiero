<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CambioBanco;

use Modules\Tesoreria\CambioBanco\CuentaBancaria;
use Modules\Tesoreria\CambioBanco\InvalidCambioBanco;
use Modules\Tesoreria\CambioBanco\CambioBancoRecaudoTransferenciaRequest;
use Modules\Tesoreria\CambioBanco\BancoRecaudoTransferenciaDetails;
use PHPUnit\Framework\TestCase;

final class CambioBancoRecaudoTransferenciaRequestTest extends TestCase
{
    public function test_it_reads_the_form(): void
    {
        $request = CambioBancoRecaudoTransferenciaRequest::fromInput(['recaudo' => '900', 'cuenta' => '111005', 'causa' => ' Error '], $this->accounts());

        $this->assertSame([900, '111005', '800200', 'Error'], [$request->collection, $request->account->account, $request->account->bankDocument, $request->reason]);
    }

    public function test_it_refuses_an_invalid_form(): void
    {
        foreach ([
            [['cuenta' => '111005', 'causa' => 'x'], 'El recaudo no es válido.'],
            [['recaudo' => '900', 'cuenta' => '111009', 'causa' => 'x'], 'Seleccione una cuenta bancaria activa.'],
            [['recaudo' => '900', 'cuenta' => '111005', 'causa' => ''], 'Falta la causa del cambio.'],
        ] as [$input, $message]) {
            try {
                CambioBancoRecaudoTransferenciaRequest::fromInput($input, $this->accounts());
                $this->fail("Accepted: {$message}");
            } catch (InvalidCambioBanco $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
    }

    public function test_it_changes_the_collection_when_the_number_or_the_voucher_account_differs(): void
    {
        $request = CambioBancoRecaudoTransferenciaRequest::fromInput(['recaudo' => '900', 'cuenta' => '111005', 'causa' => 'x'], $this->accounts());

        $this->assertTrue($request->changes($this->collection()));
        $this->assertFalse($request->changes($this->collection(number: '7788-99', voucher: ['111005'])));
        $this->assertTrue($request->changes($this->collection(number: '7788-99', voucher: ['111001'])), 'The voucher still posts to the old bank.');
    }

    public function test_the_voucher_must_post_to_one_bank_account(): void
    {
        $this->assertNull($this->collection()->changeBlocker());
        $this->assertSame('El recaudo no entró a un banco: su comprobante no tiene línea de banco (1110…), así que no hay banco que cambiar.', $this->collection(voucher: [])->changeBlocker());
        $this->assertStringContainsString('varias cuentas bancarias (111001, 111005)', (string) $this->collection(voucher: ['111001', '111005'])->changeBlocker());
        $this->assertNull($this->collection(voucher: ['111001', '111005'])->voucherAccount());
    }

    public function test_it_names_the_payment_media(): void
    {
        $this->assertSame(['CSF', 'CSF', 'SSF', 'SSF'], array_map(BancoRecaudoTransferenciaDetails::paymentMediumLabel(...), ['1', '', '2', '4']));
    }

    /**
     * @return list<CuentaBancaria>
     */
    private function accounts(): array
    {
        return [new CuentaBancaria('111001', '0011-22', 'Corriente', 'BANCO DE BOGOTA', '800100'), new CuentaBancaria('111005', '7788-99', 'Ahorros', 'BANCOLOMBIA', '800200')];
    }

    /**
     * @param  list<string>  $voucher
     */
    private function collection(string $number = '0011-22', array $voucher = ['111001']): BancoRecaudoTransferenciaDetails
    {
        return new BancoRecaudoTransferenciaDetails(900, '2026', '2026-03-10', 'S', 40, '1', 'SGP', 1000.0, '800100', $number, null, $voucher, '10203040', 'JUAN PEREZ', [], []);
    }
}
