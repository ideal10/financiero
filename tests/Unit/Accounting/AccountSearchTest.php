<?php

declare(strict_types=1);

namespace Tests\Unit\Accounting;

use App\Accounting\AccountSearch;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class AccountSearchTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_finds_active_accounts_by_the_start_of_the_code_or_a_word_of_the_name(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE cuentasnicsp (cuenta VARCHAR(20), nombre VARCHAR(400), tipo VARCHAR(10), estado VARCHAR(1))');
        $con->query("INSERT INTO cuentasnicsp VALUES ('1110', 'DEPOSITOS', 'Mayor', 'S'), ('111005001', 'BANCO UNO ', 'Auxiliar', 'S'),
            ('111005002', 'BANCO VIEJO', 'Auxiliar', 'N'), ('2110', 'CUENTAS BANCO', 'Mayor', 'S')");

        $search = new AccountSearch($con);

        $this->assertSame(['1110', '111005001'], array_column($search->search('1110'), 'code'));
        $this->assertSame(['111005001', '2110'], array_column($search->search('banco'), 'code'));
        $this->assertSame([['code' => '111005001', 'name' => 'BANCO UNO', 'type' => 'Auxiliar']], $search->search('banco', auxiliaryOnly: true));
    }

    public function test_an_empty_term_lists_every_active_account(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE cuentasnicsp (cuenta VARCHAR(20), nombre VARCHAR(400), tipo VARCHAR(10), estado VARCHAR(1))');
        $rows = implode(', ', array_map(fn (int $i): string => "('".(100000 + $i)."', 'CUENTA {$i}', 'Auxiliar', 'S')", range(1, 150)));
        $con->query("INSERT INTO cuentasnicsp VALUES {$rows}, ('999999', 'INACTIVA', 'Auxiliar', 'N')");

        $codes = array_column((new AccountSearch($con))->search(''), 'code');

        $this->assertCount(150, $codes);
        $this->assertSame('100001', $codes[0]);
        $this->assertNotContains('999999', $codes);
    }
}
