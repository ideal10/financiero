<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Comprobante;

use Modules\Contabilidad\Comprobante\ComprobanteChangeRules;
use Modules\Contabilidad\Comprobante\CabeceraComprobante;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use PHPUnit\Framework\TestCase;

final class ComprobanteChangeRulesTest extends TestCase
{
    public function test_an_editable_active_balanced_voucher_may_be_saved(): void
    {
        $this->assertNull(ComprobanteChangeRules::updateError($this->active(), 'N', false, '2024-01-01', 'PAGO', $this->balanced()));
    }

    public function test_saving_is_refused_with_the_screens_messages(): void
    {
        $annulled = new CabeceraComprobante('9', '16', '2024-01-01', 'PAGO', '0');

        $this->assertSame(ComprobanteChangeRules::NOT_FOUND, ComprobanteChangeRules::updateError(null, 'N', false, '2024-01-01', 'PAGO', $this->balanced()));
        $this->assertSame(ComprobanteChangeRules::NOT_EDITABLE, ComprobanteChangeRules::updateError($this->active(), 'S', false, '2024-01-01', 'PAGO', $this->balanced()));
        $this->assertSame(ComprobanteChangeRules::NOT_EDITABLE, ComprobanteChangeRules::updateError($this->active(), null, false, '2024-01-01', 'PAGO', $this->balanced()));
        $this->assertSame(ComprobanteChangeRules::NO_LINES, ComprobanteChangeRules::updateError($this->active(), 'N', false, '2024-01-01', 'PAGO', []));
        $this->assertSame(ComprobanteChangeRules::UNBALANCED, ComprobanteChangeRules::updateError($this->active(), 'N', false, '2024-01-01', 'PAGO', [new ComprobanteLine('1', '1', '01', 'X', '10', '0')]));
        $this->assertSame(ComprobanteChangeRules::HEADER_REQUIRED, ComprobanteChangeRules::updateError($this->active(), 'N', false, '2024-01-01', ' ', $this->balanced()));
        $this->assertSame(ComprobanteChangeRules::HEADER_REQUIRED, ComprobanteChangeRules::updateError($this->active(), 'N', false, '', 'PAGO', $this->balanced()));
        $this->assertSame(ComprobanteChangeRules::ANNULLED_OR_REVERSED, ComprobanteChangeRules::updateError($annulled, 'N', false, '2024-01-01', 'PAGO', $this->balanced()));
        $this->assertSame(ComprobanteChangeRules::ANNULLED_OR_REVERSED, ComprobanteChangeRules::updateError($this->active(), 'N', true, '2024-01-01', 'PAGO', $this->balanced()));
    }

    public function test_a_balanced_voucher_of_a_type_made_by_hand_may_be_created(): void
    {
        $this->assertNull(ComprobanteChangeRules::createError('16', 'N', '2024-01-01', 'PAGO', $this->balanced()));
    }

    public function test_creating_is_refused_in_the_order_the_crear_screen_checks(): void
    {
        $this->assertSame(ComprobanteChangeRules::HEADER_REQUIRED, ComprobanteChangeRules::createError('', null, '2024-01-01', 'PAGO', []));
        $this->assertSame(ComprobanteChangeRules::HEADER_REQUIRED, ComprobanteChangeRules::createError('16', 'N', '', 'PAGO', $this->balanced()));
        $this->assertSame(ComprobanteChangeRules::HEADER_REQUIRED, ComprobanteChangeRules::createError('16', 'N', '2024-01-01', ' ', []));
        $this->assertSame(ComprobanteChangeRules::TYPE_NOT_FOUND, ComprobanteChangeRules::createError('99', null, '2024-01-01', 'PAGO', $this->balanced()));
        $this->assertSame(ComprobanteChangeRules::TYPE_NOT_CREATABLE, ComprobanteChangeRules::createError('6', 'S', '2024-01-01', 'PAGO', $this->balanced()));
        $this->assertSame(ComprobanteChangeRules::NO_LINES, ComprobanteChangeRules::createError('16', 'N', '2024-01-01', 'PAGO', []));
        $this->assertSame(ComprobanteChangeRules::UNBALANCED, ComprobanteChangeRules::createError('16', 'N', '2024-01-01', 'PAGO', [new ComprobanteLine('1', '1', '01', 'X', '10', '0')]));
    }

    public function test_the_balance_is_compared_in_cents(): void
    {
        $this->assertTrue(ComprobanteChangeRules::isBalanced([
            new ComprobanteLine('1', '1', '01', 'X', '0.1', '0'),
            new ComprobanteLine('1', '1', '01', 'X', '0.2', '0'),
            new ComprobanteLine('2', '1', '01', 'X', '0', '0.3'),
        ]));
        $this->assertTrue(ComprobanteChangeRules::isBalanced([new ComprobanteLine('1', '1', '01', 'X', '123456789012.34', ''), new ComprobanteLine('2', '1', '01', 'X', '0', '123456789012.34')]));
        $this->assertFalse(ComprobanteChangeRules::isBalanced([new ComprobanteLine('1', '1', '01', 'X', '100.01', '0'), new ComprobanteLine('2', '1', '01', 'X', '0', '100')]));
    }

    public function test_only_an_editable_active_voucher_may_be_annulled(): void
    {
        $this->assertNull(ComprobanteChangeRules::annulError($this->active(), 'N'));
        $this->assertSame(ComprobanteChangeRules::NOT_FOUND, ComprobanteChangeRules::annulError(null, 'N'));
        $this->assertSame(ComprobanteChangeRules::NOT_EDITABLE, ComprobanteChangeRules::annulError($this->active(), 'S'));
        $this->assertSame(ComprobanteChangeRules::ALREADY_ANNULLED, ComprobanteChangeRules::annulError(new CabeceraComprobante('9', '16', '2024-01-01', 'PAGO', '0'), 'N'));
    }

    private function active(): CabeceraComprobante
    {
        return new CabeceraComprobante('9', '16', '2024-01-01', 'PAGO', '1');
    }

    /**
     * @return list<ComprobanteLine>
     */
    private function balanced(): array
    {
        return [new ComprobanteLine('1', '1', '01', 'X', '1500.50', '0'), new ComprobanteLine('2', '1', '01', 'X', '0', '1500.5')];
    }
}
