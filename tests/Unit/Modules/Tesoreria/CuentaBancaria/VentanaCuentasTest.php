<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CuentaBancaria;

use Modules\Tesoreria\CuentaBancaria\VentanaCuentas;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Tesoreria\Egreso\DisbursementTables;

final class VentanaCuentasTest extends TestCase
{
    use DisbursementTables;

    public function test_for_a_cheque_only_the_current_accounts_and_which_have_a_chequebook(): void
    {
        $con = $this->disbursementDatabase();
        $accounts = new VentanaCuentas($this->throwawayConnection());

        $this->assertSame([['123-45', 'Corriente · con chequera']], $this->pairs($accounts->active('C'), 'type'));
        $con->query("UPDATE tesochequeras SET estado = 'N'");
        $this->assertSame([['123-45', 'Corriente']], $this->pairs($accounts->active('C'), 'type'));
    }

    public function test_for_the_rest_every_active_account_or_the_banks_tied_to_the_sources(): void
    {
        $con = $this->disbursementDatabase();
        $con->query("INSERT INTO teso_banco_fuente (banco, fuente) VALUES ('111006', '1.2.1')");
        $accounts = new VentanaCuentas($this->throwawayConnection());

        $this->assertSame(['123-45', '678'], array_column($accounts->active(''), 'number'));
        $this->assertSame(['678'], array_column($accounts->active('D', VentanaCuentas::sources('1.2.1,9.9')), 'number'));
        $this->assertSame(['123-45', '678'], array_column($accounts->active('D', VentanaCuentas::sources("9.9' OR '1'='1")), 'number'));
        $this->assertEqualsCanonicalizing(VentanaCuentas::FIELDS, array_keys($accounts->active('')[0]));
    }

    public function test_servicios_publicos_also_sees_the_inactive_ones_and_those_without_an_accounting_account(): void
    {
        $con = $this->disbursementDatabase();
        $con->query("INSERT INTO tesobancosctas VALUES ('999999', '800', '555', 'Ahorros', 'S', '')");

        $all = (new VentanaCuentas($this->throwawayConnection()))->all();

        $this->assertSame(['123-45', '678', '999', '555'], array_column($all, 'number'));
        $this->assertSame('', $all[3]['account_name']);
    }

    public function test_the_page_only_gets_known_data_and_the_sources_come_separated_by_commas(): void
    {
        $this->assertSame(['banco' => 'account'], VentanaCuentas::fields(['banco' => 'account', 'x' => 'clave', 'y' => ['account']]));
        $this->assertSame([], VentanaCuentas::fields('banco'));
        $this->assertSame(['1.1', '1.2'], VentanaCuentas::sources('1.1,,1.2, 1.1'));
        $this->assertSame([], VentanaCuentas::sources(''));
    }

    /**
     * @param  list<array<string, mixed>>  $accounts
     * @return list<array{mixed, mixed}>
     */
    private function pairs(array $accounts, string $field): array
    {
        return array_map(fn (array $account): array => [$account['number'], $account[$field]], $accounts);
    }
}
