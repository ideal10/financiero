<?php

declare(strict_types=1);

namespace Tests\Unit\Stylebook;

use App\Stylebook\Amounts;
use PHPUnit\Framework\TestCase;

final class AmountsTest extends TestCase
{
    public function test_it_rounds_only_the_amounts_and_leaves_no_negative_zero(): void
    {
        $row = Amounts::rounded(['code' => '1105', 'debits' => '10.456', 'credits' => -0.001, 'other' => 1.239], ['debits', 'credits']);

        $this->assertSame(['code' => '1105', 'debits' => 10.46, 'credits' => 0.0, 'other' => 1.239], $row);
        $this->assertSame('0.0', json_encode($row['credits'], JSON_PRESERVE_ZERO_FRACTION));
    }

    /** The legacy screens wrote the amounts with number_format. */
    public function test_the_half_cents_round_as_number_format_writes_them(): void
    {
        foreach ([1.005, 2.675, 1234567.885, -1.005, 98765432109.125] as $amount) {
            $this->assertSame(number_format($amount, 2), number_format(Amounts::rounded(['value' => $amount], ['value'])['value'], 2));
        }
    }
}
