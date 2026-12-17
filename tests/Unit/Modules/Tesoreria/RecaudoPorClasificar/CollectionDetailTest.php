<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar;

use Modules\Tesoreria\RecaudoPorClasificar\CollectionDetail;
use PHPUnit\Framework\TestCase;

final class CollectionDetailTest extends TestCase
{
    public function test_the_status_is_labelled_as_the_screen_did(): void
    {
        $label = fn (string $status): string => $this->detail($status)->statusLabel();

        $this->assertSame(['ACTIVO', 'ACTIVO', 'IDENTIFICADO', 'REVERSADO', 'ANULADO', 'ANULADO'], array_map($label, ['S', 'P', 'I', 'R', 'N', 'X']));
        $this->assertTrue($this->detail('P')->isActive());
        $this->assertFalse($this->detail('I')->isActive());
    }

    public function test_a_saved_voucher_can_be_changed(): void
    {
        $this->assertSame(['mode' => 'open', 'voucher' => '12'], CollectionDetail::manualState('I', '12'));
        $this->assertSame(['mode' => 'open', 'voucher' => '12'], CollectionDetail::manualState('S', '12'));
    }

    public function test_identified_without_a_voucher_is_locked_as_con_comprobante(): void
    {
        $this->assertSame(['mode' => 'locked', 'voucher' => 'Con comprobante'], CollectionDetail::manualState('I', null));
        // PHP took "" and "0" as no voucher.
        $this->assertSame(['mode' => 'locked', 'voucher' => 'Con comprobante'], CollectionDetail::manualState('I', ''));
        $this->assertSame(['mode' => 'locked', 'voucher' => 'Con comprobante'], CollectionDetail::manualState('I', '0'));
    }

    public function test_the_others_are_pending(): void
    {
        $this->assertSame(['mode' => 'pending', 'voucher' => ''], CollectionDetail::manualState('S', null));
        $this->assertSame(['mode' => 'pending', 'voucher' => ''], CollectionDetail::manualState('N', ''));
        // The voucher column is an integer: a saved 0 is no voucher.
        $this->assertSame(['mode' => 'pending', 'voucher' => ''], CollectionDetail::manualState('S', '0'));
    }

    public function test_the_total_adds_the_lines(): void
    {
        $this->assertSame(1500.5, $this->detail('S')->total());
        $this->assertSame(1500.5, $this->detail('S')->toArray()['total']);
    }

    private function detail(string $status): CollectionDetail
    {
        return new CollectionDetail('5', '2026-03-10', '2025', $status, 'APORTES', '900', 'ANA PEREZ', '01', 'ADMINISTRACION', '123-45', 'AGRARIO', '111005', [
            ['code' => '99', 'name' => 'Aportes', 'value' => '1000'],
            ['code' => '99', 'name' => 'Aportes', 'value' => '500.5'],
        ], 'pending', '');
    }
}
