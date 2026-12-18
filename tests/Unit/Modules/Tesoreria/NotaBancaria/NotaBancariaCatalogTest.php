<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\NotaBancaria;

use Modules\Tesoreria\NotaBancaria\CuentaBancaria;
use Modules\Tesoreria\NotaBancaria\GastoBancario;
use PHPUnit\Framework\TestCase;

/**
 * What the bank note screens read, as the actions of
 * vue/tesoreria/teso-notasbancarias_new.php read it.
 */
final class NotaBancariaCatalogTest extends TestCase
{
    use BankNoteTables;

    public function test_movement_types_and_cost_centers(): void
    {
        $this->bankNoteDatabase();

        $this->assertSame([['value' => '101', 'name' => 'CREAR DOCUMENTO'], ['value' => '201', 'name' => 'CREAR DOCUMENTO MOVIMIENTO']], $this->catalog()->movementTypes());
        $this->assertSame(['01', '02'], array_column($this->catalog()->costCenters(), 'code'));
    }

    public function test_the_picker_lists_active_accounts_and_a_typed_number_finds_inactive_ones_too(): void
    {
        $this->bankNoteDatabase();

        $this->assertSame([
            ['number' => '123-45', 'account' => '111005', 'account_name' => 'AGRARIO CORRIENTE', 'bank' => '800', 'bank_name' => 'BANCO AGRARIO', 'type' => 'Corriente'],
            ['number' => '678', 'account' => '111006', 'account_name' => 'POPULAR AHORROS', 'bank' => '801', 'bank_name' => 'BANCO POPULAR', 'type' => 'Ahorros'],
        ], array_map(fn (CuentaBancaria $account): array => $account->toArray(), $this->catalog()->bankAccounts()));
        $this->assertSame('111007', $this->catalog()->bankAccount('999')?->account);
        $this->assertNull($this->catalog()->bankAccount('1'));
    }

    public function test_a_charge_takes_the_concept_of_its_latest_year_and_its_account_for_the_cost_center_and_date(): void
    {
        $this->bankNoteDatabase();

        $this->assertSame(
            [['01', 'G', '5105'], ['04', 'I', '4805']],
            array_map(fn (GastoBancario $charge): array => [$charge->code, $charge->type, $charge->account], $this->catalog()->bankCharges('2026-03-10', '01')),
        );
        // Charge 04's latest row (2026) names concept 04, not the 09 of 2022.
        $this->assertSame('04', $this->catalog()->bankCharge('04', '2026-03-10', '01')?->concept);
        $this->assertSame('5199', $this->catalog()->bankCharge('01', '2026-06-01', '01')?->account);
        $this->assertSame('', $this->catalog()->bankCharge('01', '2026-03-10', '02')?->account);
        $this->assertSame('', $this->catalog()->bankCharge('01', '2019-12-31', '01')?->account);
        $this->assertSame('4806', $this->catalog()->bankCharge('04', '2026-03-10', '02')?->account);
        $this->assertSame('', $this->catalog()->bankCharge('03', '2026-03-10', '01')?->account);
        $this->assertNull($this->catalog()->bankCharge('99', '2026-03-10', '01'));
    }

    public function test_two_accounts_from_the_same_date_give_the_one_first_by_credito(): void
    {
        $con = $this->bankNoteDatabase();
        $con->query("INSERT INTO conceptoscontables_det (codigo, tipo, tipocuenta, cuenta, cc, debito, credito, estado, modulo, fechainicial, asociado_a, destino_compra) VALUES ('04', 'GB', 'N', '1110', '01', 'S', 'N', 'S', '4', '2020-01-01', '', '')");

        $this->assertSame('1110', $this->catalog()->bankCharge('04', '2026-03-10', '01')?->account);
    }

    public function test_the_budget_line_is_the_latest_row_with_an_account_and_a_source(): void
    {
        $con = $this->bankNoteDatabase();

        $this->assertSame(['account' => '1.2.05.03', 'source' => '1.3.2.2.03', 'classifier' => 'CL2'], $this->catalog()->budgetLine('04'));
        $this->assertNull($this->catalog()->budgetLine('01'));

        $con->query("UPDATE tesogastosbancarios_det SET fuente = '' WHERE vigencia = '2026'");
        $this->assertNull($this->catalog()->budgetLine('04'));
    }
}
