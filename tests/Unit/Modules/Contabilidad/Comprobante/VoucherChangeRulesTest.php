<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Comprobante;

use Modules\Contabilidad\Comprobante\VoucherChangeRules;
use Modules\Contabilidad\Comprobante\VoucherHeader;
use Modules\Contabilidad\Comprobante\VoucherLine;
use PHPUnit\Framework\TestCase;

final class VoucherChangeRulesTest extends TestCase
{
    public function test_an_editable_active_balanced_voucher_may_be_saved(): void
    {
        $this->assertNull(VoucherChangeRules::updateError($this->active(), 'N', false, '2024-01-01', 'PAGO', $this->balanced()));
    }

    public function test_saving_is_refused_with_the_screens_messages(): void
    {
        $annulled = new VoucherHeader('9', '16', '2024-01-01', 'PAGO', '0');

        $this->assertSame(VoucherChangeRules::NOT_FOUND, VoucherChangeRules::updateError(null, 'N', false, '2024-01-01', 'PAGO', $this->balanced()));
        $this->assertSame(VoucherChangeRules::NOT_EDITABLE, VoucherChangeRules::updateError($this->active(), 'S', false, '2024-01-01', 'PAGO', $this->balanced()));
        $this->assertSame(VoucherChangeRules::NOT_EDITABLE, VoucherChangeRules::updateError($this->active(), null, false, '2024-01-01', 'PAGO', $this->balanced()));
        $this->assertSame(VoucherChangeRules::NO_LINES, VoucherChangeRules::updateError($this->active(), 'N', false, '2024-01-01', 'PAGO', []));
        $this->assertSame(VoucherChangeRules::UNBALANCED, VoucherChangeRules::updateError($this->active(), 'N', false, '2024-01-01', 'PAGO', [new VoucherLine('1', '1', '01', 'X', '10', '0')]));
        $this->assertSame(VoucherChangeRules::HEADER_REQUIRED, VoucherChangeRules::updateError($this->active(), 'N', false, '2024-01-01', ' ', $this->balanced()));
        $this->assertSame(VoucherChangeRules::HEADER_REQUIRED, VoucherChangeRules::updateError($this->active(), 'N', false, '', 'PAGO', $this->balanced()));
        $this->assertSame(VoucherChangeRules::ANNULLED_OR_REVERSED, VoucherChangeRules::updateError($annulled, 'N', false, '2024-01-01', 'PAGO', $this->balanced()));
        $this->assertSame(VoucherChangeRules::ANNULLED_OR_REVERSED, VoucherChangeRules::updateError($this->active(), 'N', true, '2024-01-01', 'PAGO', $this->balanced()));
    }

    public function test_a_balanced_voucher_of_a_type_made_by_hand_may_be_created(): void
    {
        $this->assertNull(VoucherChangeRules::createError('16', 'N', '2024-01-01', 'PAGO', $this->balanced()));
    }

    public function test_creating_is_refused_in_the_order_the_crear_screen_checks(): void
    {
        $this->assertSame(VoucherChangeRules::HEADER_REQUIRED, VoucherChangeRules::createError('', null, '2024-01-01', 'PAGO', []));
        $this->assertSame(VoucherChangeRules::HEADER_REQUIRED, VoucherChangeRules::createError('16', 'N', '', 'PAGO', $this->balanced()));
        $this->assertSame(VoucherChangeRules::HEADER_REQUIRED, VoucherChangeRules::createError('16', 'N', '2024-01-01', ' ', []));
        $this->assertSame(VoucherChangeRules::TYPE_NOT_FOUND, VoucherChangeRules::createError('99', null, '2024-01-01', 'PAGO', $this->balanced()));
        $this->assertSame(VoucherChangeRules::TYPE_NOT_CREATABLE, VoucherChangeRules::createError('6', 'S', '2024-01-01', 'PAGO', $this->balanced()));
        $this->assertSame(VoucherChangeRules::NO_LINES, VoucherChangeRules::createError('16', 'N', '2024-01-01', 'PAGO', []));
        $this->assertSame(VoucherChangeRules::UNBALANCED, VoucherChangeRules::createError('16', 'N', '2024-01-01', 'PAGO', [new VoucherLine('1', '1', '01', 'X', '10', '0')]));
    }

    public function test_the_balance_is_compared_in_cents(): void
    {
        $this->assertTrue(VoucherChangeRules::isBalanced([
            new VoucherLine('1', '1', '01', 'X', '0.1', '0'),
            new VoucherLine('1', '1', '01', 'X', '0.2', '0'),
            new VoucherLine('2', '1', '01', 'X', '0', '0.3'),
        ]));
        $this->assertTrue(VoucherChangeRules::isBalanced([new VoucherLine('1', '1', '01', 'X', '123456789012.34', ''), new VoucherLine('2', '1', '01', 'X', '0', '123456789012.34')]));
        $this->assertFalse(VoucherChangeRules::isBalanced([new VoucherLine('1', '1', '01', 'X', '100.01', '0'), new VoucherLine('2', '1', '01', 'X', '0', '100')]));
    }

    public function test_only_an_editable_active_voucher_may_be_annulled(): void
    {
        $this->assertNull(VoucherChangeRules::annulError($this->active(), 'N'));
        $this->assertSame(VoucherChangeRules::NOT_FOUND, VoucherChangeRules::annulError(null, 'N'));
        $this->assertSame(VoucherChangeRules::NOT_EDITABLE, VoucherChangeRules::annulError($this->active(), 'S'));
        $this->assertSame(VoucherChangeRules::ALREADY_ANNULLED, VoucherChangeRules::annulError(new VoucherHeader('9', '16', '2024-01-01', 'PAGO', '0'), 'N'));
    }

    private function active(): VoucherHeader
    {
        return new VoucherHeader('9', '16', '2024-01-01', 'PAGO', '1');
    }

    /**
     * @return list<VoucherLine>
     */
    private function balanced(): array
    {
        return [new VoucherLine('1', '1', '01', 'X', '1500.50', '0'), new VoucherLine('2', '1', '01', 'X', '0', '1500.5')];
    }
}
