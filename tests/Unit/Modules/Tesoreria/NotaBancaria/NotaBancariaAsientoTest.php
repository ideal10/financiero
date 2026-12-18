<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\NotaBancaria;

use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Tesoreria\NotaBancaria\CuentaBancaria;
use Modules\Tesoreria\NotaBancaria\GastoBancario;
use Modules\Tesoreria\NotaBancaria\LineaNotaBancaria;
use Modules\Tesoreria\NotaBancaria\NotaBancariaAsiento;
use PHPUnit\Framework\TestCase;

/**
 * The voucher lines teso-notasbancarias_new.php built: the bank first, then
 * the concept account, both with the bank as third party.
 */
final class NotaBancariaAsientoTest extends TestCase
{
    public function test_an_expense_debits_its_account_and_credits_the_bank(): void
    {
        $this->assertSame([
            ['111005', '800', '01', 'Nota bancaria G - 01', '0', '1000'],
            ['5105', '800', '01', 'Nota bancaria G - 01', '1000', '0'],
        ], $this->lines(new GastoBancario('01', 'GRAVAMEN', 'G', '01', '5105'), 1000.0));
    }

    public function test_any_other_type_debits_the_bank_and_credits_its_account(): void
    {
        $this->assertSame([
            ['111005', '800', '01', 'Nota bancaria I - 04', '250.5', '0'],
            ['4805', '800', '01', 'Nota bancaria I - 04', '0', '250.5'],
        ], $this->lines(new GastoBancario('04', 'INTERESES', 'I', '04', '4805'), 250.5));
    }

    /**
     * @return list<list<string>>
     */
    private function lines(GastoBancario $charge, float $value): array
    {
        $bank = new CuentaBancaria('123-45', '111005', 'AGRARIO', '800', 'BANCO AGRARIO', 'Corriente');

        return array_map(
            fn (ComprobanteLine $line): array => [$line->account, $line->thirdParty, $line->costCenter, $line->detail, $line->debit, $line->credit],
            NotaBancariaAsiento::lines([new LineaNotaBancaria('01', 'EXT-1', $bank, $charge, $value, null)]),
        );
    }
}
