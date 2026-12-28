<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Egreso;

use Modules\Tesoreria\Egreso\FormaPago;
use Modules\Tesoreria\Egreso\OrdenPorPagarLinea;
use PHPUnit\Framework\TestCase;

/**
 * What the disbursement screens read, as teso-girarcheques-ccpet.php and
 * its pickers read it.
 */
final class EgresoCatalogTest extends TestCase
{
    use DisbursementTables;

    public function test_the_payable_orders_are_active_with_a_balance_and_not_of_2017(): void
    {
        $con = $this->disbursementDatabase();
        $con->query("INSERT INTO tesoegresos (id_egreso, id_orden, fecha, vigencia, estado, tipo_mov) VALUES (1, 51, '2026-03-01', '2026', 'N', '201')");

        $this->assertSame([['51', 300.0], ['50', 1000.0]], $this->payable());
        $this->assertSame([['50', 1000.0]], $this->payable('honorarios'));
        $this->assertSame([['51', 300.0], ['50', 1000.0]], $this->payable('ana perez'));
        // Un % escrito busca ese signo, no cualquier cosa.
        $this->assertSame([], $this->payable('%'));

        // Un egreso sin detalle por rubro la pagó completa.
        $con->query("UPDATE tesoegresos SET estado = 'S'");
        $this->assertSame([['50', 1000.0]], $this->payable());

        // Uno parcial deja el resto.
        $this->pay($con, 100, 0, 1000);
        $this->assertSame([['50', 900.0]], $this->payable());
    }

    public function test_the_payments_of_an_order_by_line_and_withholding(): void
    {
        $con = $this->disbursementDatabase();
        $number = $this->pay($con, 300, 0, 1000);

        $payments = $this->catalog()->payments('50');

        $this->assertSame([['number' => $number, 'date' => '2026-03-10', 'gross' => 300.0, 'withheld' => 18.0, 'net' => 282.0]], $payments->payments);
        $this->assertSame([1 => 300.0, 2 => 0.0, 3 => 0.0], $payments->gross);
        $this->assertSame([1 => ['1' => 12.0, '2' => 6.0]], $payments->withheld);
        $this->assertSame([], $this->catalog()->payments('51')->payments);
    }

    /**
     * @return list<array{string, float}>
     */
    private function payable(string $search = ''): array
    {
        return array_map(static fn (array $order): array => [$order['number'], $order['balance']], $this->catalog()->availableOrders($search));
    }

    public function test_the_payable_orders_of_one_third_party_are_only_the_ones_of_that_exact_document(): void
    {
        $this->disbursementDatabase();
        $all = $this->catalog()->availableOrders();
        $document = $all[0]['third_party'];

        $this->assertSame(
            array_values(array_filter($all, static fn (array $order): bool => $order['third_party'] === $document)),
            $this->catalog()->availableOrders(thirdParty: $document),
        );
        $this->assertSame([], $this->catalog()->availableOrders(thirdParty: substr($document, 0, -1)));
    }

    public function test_an_order_carries_its_active_lines_with_the_account_it_credited_and_the_cost_center(): void
    {
        $this->disbursementDatabase();

        $order = $this->catalog()->order('50');

        $this->assertNotNull($order);
        $this->assertSame(940.0, $order->netValue());
        $this->assertSame('ANA PEREZ', $order->thirdPartyName);
        $this->assertSame('AHORROS 555', $order->thirdPartyAccount);
        $this->assertSame([
            ['2.1.01', 'HONORARIOS', 'SGP', 'SERVICIOS PROFESIONALES', 600.0, '2401', '02'],
            ['2.1.02', 'MATERIALES', 'RECURSOS PROPIOS', 'PINTURAS', 400.0, '2402', '03'],
        ], array_map(fn (OrdenPorPagarLinea $line): array => [$line->account, $line->accountName, $line->sourceName, $line->productServiceName, $line->value, $line->debitAccount, $line->costCenter], $order->lines));
    }

    public function test_an_order_carries_every_withholding_with_its_lines_and_own_budget_lines(): void
    {
        $con = $this->disbursementDatabase();
        $con->query("UPDATE tesoordenpago_retenciones SET estado = 'N' WHERE id_retencion = '2'");

        $order = $this->catalog()->order('50');

        $this->assertSame(['01', '02'], array_map(fn ($w) => $w->code, $order->withholdings));
        $this->assertSame([50.0, 50.0], array_column($order->withholdings[0]->budgetLines, 'percentage'));
        $this->assertSame(['1.1.01', '1.1.02'], array_column($order->withholdings[0]->budgetLines, 'account'));
        $this->assertTrue($order->withholdings[1]->isForThirdParties);
        $this->assertSame(['01'], array_column($order->toArray()['withholdings'], 'code'));
    }

    public function test_paid_orders_and_others_are_not_payable(): void
    {
        $this->disbursementDatabase();

        $this->assertNull($this->catalog()->order('52'));
        $this->assertNull($this->catalog()->order('99'));
        $this->assertNotNull($this->catalog()->order('52', payableOnly: false));
        $this->assertTrue($this->catalog()->order('51')->isPaidThroughMedium());
    }

    public function test_cheques_draw_on_active_current_accounts_and_transfers_on_any_active_account(): void
    {
        $this->disbursementDatabase();

        $this->assertSame(['123-45'], array_column($this->catalog()->bankAccounts(FormaPago::CHEQUE), 'number'));
        $this->assertSame(['123-45', '678'], array_column($this->catalog()->bankAccounts(FormaPago::TRANSFER), 'number'));
        // Lo que muestra la ventana compartida de cuentas bancarias, más el saldo.
        $this->assertSame(['holder', 'holder_name', 'account', 'account_name', 'number', 'type', 'balance'], array_keys($this->catalog()->bankAccounts(FormaPago::CHEQUE)[0]));
        $this->assertNull($this->catalog()->bankAccount('678', FormaPago::CHEQUE));
        $this->assertSame('111006', $this->catalog()->bankAccount('678', FormaPago::TRANSFER)['account']);
    }

    public function test_a_transfer_is_limited_to_the_banks_tied_to_the_orders_sources_when_any_is(): void
    {
        $con = $this->disbursementDatabase();
        $con->query("INSERT INTO teso_banco_fuente (banco, fuente) VALUES ('111006', '1.2.1')");

        $this->assertSame(['678'], array_column($this->catalog()->bankAccounts(FormaPago::TRANSFER, ['1.2.1']), 'number'));
        $this->assertSame(['123-45', '678'], array_column($this->catalog()->bankAccounts(FormaPago::TRANSFER, ['9.9']), 'number'));
        // La misma regla vale al guardar, no solo en la lista.
        $this->assertNull($this->catalog()->bankAccount('123-45', FormaPago::TRANSFER, ['1.2.1']));
        $this->assertNotNull($this->catalog()->bankAccount('678', FormaPago::TRANSFER, ['1.2.1']));
    }

    public function test_the_proposed_cheque_is_the_first_unused_in_text_order(): void
    {
        $this->disbursementDatabase();

        $this->assertSame('10', $this->catalog()->nextCheque('123-45'));
    }

    public function test_settings_mediums_and_cash(): void
    {
        $this->disbursementDatabase('2');

        $this->assertSame('2', $this->catalog()->withholdingAccounting());
        $this->assertSame(['1'], array_column($this->catalog()->paymentMediums(), 'id'));
        $this->assertSame(['account' => '110501', 'name' => 'CAJA GENERAL'], $this->catalog()->cashAccount());
    }
}
