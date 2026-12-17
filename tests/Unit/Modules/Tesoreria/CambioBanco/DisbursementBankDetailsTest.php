<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CambioBanco;

use Modules\Tesoreria\CambioBanco\BankChangeRecord;
use Modules\Tesoreria\CambioBanco\DisbursementBankDetails;
use Modules\Tesoreria\CambioBanco\PaymentMethod;
use PHPUnit\Framework\TestCase;

final class DisbursementBankDetailsTest extends TestCase
{
    public function test_it_pays_the_order_value_less_the_withholdings(): void
    {
        $this->assertSame(850.5, $this->disbursement()->payable());
    }

    public function test_it_totals_its_budget_items(): void
    {
        $this->assertSame(1000.0, $this->disbursement()->itemsTotal());
    }

    public function test_an_active_disbursement_without_a_change_can_be_changed(): void
    {
        $this->assertNull($this->disbursement()->changeBlocker());
    }

    public function test_a_disbursement_is_changed_only_once(): void
    {
        $this->assertSame('Ya existe un comprobante de cambio para este egreso.', $this->disbursement(change: $this->change())->changeBlocker());
    }

    public function test_an_annulled_disbursement_cannot_be_changed(): void
    {
        $this->assertSame('Solo se puede cambiar el banco de un egreso activo.', $this->disbursement(status: 'N')->changeBlocker());
    }

    public function test_a_cash_disbursement_offers_cheque_and_keeps_its_stored_method(): void
    {
        $disbursement = $this->disbursement(method: 'caja');

        $this->assertNull($disbursement->paymentMethod());
        $this->assertSame(PaymentMethod::Cheque->value, $disbursement->toArray()['method']);
        $this->assertSame('Caja', $disbursement->toArray()['stored_method']);
    }

    public function test_the_change_log_shows_the_method_labels_and_blank_for_rows_saved_as_zero(): void
    {
        $change = $this->change()->toArray();

        $this->assertSame(['Cheque', ''], [$change['previous_method'], $change['new_method']]);
    }

    private function disbursement(string $status = 'S', string $method = 'cheque', ?BankChangeRecord $change = null): DisbursementBankDetails
    {
        return new DisbursementBankDetails(
            1520,
            '2026',
            '2026-03-10',
            $status,
            88,
            $method,
            '111001',
            '554',
            '0011-22',
            '900',
            'PROVEEDOR',
            '',
            1000.0,
            149.5,
            [
                ['account' => '2.1.2', 'name' => 'Bienes', 'source' => '1.2.1', 'source_name' => 'Libre destinación', 'value' => 600.0],
                ['account' => '2.1.3', 'name' => 'Servicios', 'source' => '1.2.1', 'source_name' => 'Libre destinación', 'value' => 400.0],
            ],
            $change,
        );
    }

    private function change(): BankChangeRecord
    {
        return new BankChangeRecord(1520, 88, '2026-03-10', 'PROVEEDOR', '2026-03-12', 'admin', 'Embargo', '111001', '111005', '0011-22', '7788-99', '554', 'TR-1', 'cheque', '0');
    }
}
