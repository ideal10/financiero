<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion\RegistroContrato;

use App\Budget\Signatory;
use Modules\Contratacion\RegistroContrato\ContractRegistration;
use PHPUnit\Framework\TestCase;

final class ContractRegistrationTest extends TestCase
{
    public function test_it_adds_up_the_scope_and_the_items(): void
    {
        $registration = new ContractRegistration(
            '1',
            '',
            '1',
            '2026',
            0.0,
            new Signatory('', ''),
            scope: [
                ['description' => 'a', 'unit' => 'UND', 'quantity' => 2.0, 'unitValue' => 500.0, 'total' => 1000.0],
                ['description' => 'b', 'unit' => 'UND', 'quantity' => 1.0, 'unitValue' => 250.5, 'total' => 250.5],
            ],
            items: [
                ['code' => 'a', 'description' => '', 'value' => 1500.5],
                ['code' => 'b', 'description' => '', 'value' => 500.0],
            ],
        );

        $this->assertSame(1250.5, $registration->scopeTotal());
        $this->assertSame(2000.5, $registration->itemsTotal());
    }
}
