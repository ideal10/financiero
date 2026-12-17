<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\DestinoCompra;

use Modules\Contabilidad\DestinoCompra\DebitAccounts;
use PHPUnit\Framework\TestCase;

final class DebitAccountsTest extends TestCase
{
    public function test_accounts_outside_group_55_are_always_allowed(): void
    {
        $this->assertTrue(DebitAccounts::allowed('510101001', '2.3.2.02', '00', []));
    }

    public function test_a_55_account_of_an_investment_line_without_destination_needs_the_sector(): void
    {
        $this->assertTrue(DebitAccounts::allowed('550705001', '2.3.2.02', '00', ['5507']));
        $this->assertFalse(DebitAccounts::allowed('550705001', '2.3.2.02', '00', ['5506']));
    }

    public function test_a_55_account_is_allowed_outside_investment_or_with_another_destination(): void
    {
        $this->assertTrue(DebitAccounts::allowed('550705001', '2.1.2.02', '00', []));
        $this->assertTrue(DebitAccounts::allowed('550705001', '2.3.2.02', '01', []));
    }
}
