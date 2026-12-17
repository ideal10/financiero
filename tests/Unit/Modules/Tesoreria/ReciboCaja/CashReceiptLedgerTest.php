<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja;

use Modules\Tesoreria\ReciboCaja\CashReceiptCatalog;
use Modules\Tesoreria\ReciboCaja\CashReceiptLedger;
use PHPUnit\Framework\TestCase;
use TypeError;

/**
 * The legacy screen ran without strict types: these helpers coerce numeric
 * strings as it did, and fail on the values PHP 8 refused.
 */
final class CashReceiptLedgerTest extends TestCase
{
    public function test_numeric_strings_are_coerced_as_the_legacy_screen_did(): void
    {
        $this->assertSame(1235.0, CashReceiptLedger::round('1234.5'));
        $this->assertSame(12.35, CashReceiptLedger::round('12.345', 2));
        $this->assertSame(0.0, CashReceiptLedger::round(null));
        $this->assertSame(5, CashReceiptLedger::abs('-5'));
        $this->assertSame(2.5, CashReceiptLedger::number(' 2.5'));
        $this->assertSame('1500', CashReceiptLedger::text(1500));
    }

    public function test_a_non_numeric_string_fails_as_in_php_8(): void
    {
        $this->expectException(TypeError::class);

        CashReceiptLedger::number('abc');
    }

    public function test_the_property_tax_income_depends_on_the_zone_and_the_year(): void
    {
        $this->assertSame('01', CashReceiptCatalog::propertyTaxIncome('01000001', true));
        $this->assertSame('02', CashReceiptCatalog::propertyTaxIncome('01000001', false));
        $this->assertSame('03', CashReceiptCatalog::propertyTaxIncome('00020001', true));
        $this->assertSame('04', CashReceiptCatalog::propertyTaxIncome('00020001', false));
    }

    public function test_years_are_compared_by_value(): void
    {
        $this->assertTrue(CashReceiptCatalog::isSameYear('2026', '2026'));
        $this->assertTrue(CashReceiptCatalog::isSameYear('2026.0', '2026'));
        $this->assertFalse(CashReceiptCatalog::isSameYear('2025', '2026'));
    }
}
