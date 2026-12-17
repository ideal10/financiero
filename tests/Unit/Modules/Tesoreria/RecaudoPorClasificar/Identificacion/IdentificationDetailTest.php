<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar\Identificacion;

use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificationDetail;
use PHPUnit\Framework\TestCase;

final class IdentificationDetailTest extends TestCase
{
    public function test_the_status_is_labelled_as_the_screen_did(): void
    {
        $label = fn (string $status): string => $this->detail($status)->statusLabel();

        $this->assertSame(['ACTIVO', 'ACTIVO', 'REVERSADO', 'ANULADO', 'ANULADO'], array_map($label, ['S', 'P', 'R', 'N', 'X']));
        $this->assertTrue($this->detail('P')->isActive());
        $this->assertFalse($this->detail('R')->isActive());
    }

    public function test_the_total_adds_the_lines(): void
    {
        $this->assertSame(1500.5, $this->detail('S')->total());
        $this->assertSame(1500.5, $this->detail('S')->toArray()['total']);
        $this->assertSame('6', $this->detail('S')->toArray()['collection']);
    }

    private function detail(string $status): IdentificationDetail
    {
        return new IdentificationDetail('5', '6', '2026-03-10', '2025', $status, 'APORTES', '900', 'ANA PEREZ', '01', 'ADMINISTRACION', '123-45', 'AGRARIO', '111005', [
            ['code' => '99', 'name' => 'Aportes', 'value' => '1000'],
            ['code' => '99', 'name' => 'Aportes', 'value' => '500.5'],
        ]);
    }
}
