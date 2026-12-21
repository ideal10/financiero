<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\DistribucionConpes;

use Modules\Presupuesto\DistribucionConpes\CuentaConpes;
use PHPUnit\Framework\TestCase;

/**
 * Lo que leían ccp-distribucionconpes.php y su edición.
 */
final class DistribucionConpesCatalogTest extends TestCase
{
    use ConpesTables;

    public function test_the_incomes_are_the_active_sgp_ones_labelled_code_state_name(): void
    {
        $this->conpesDatabase();

        $this->assertSame([
            ['code' => '50', 'name' => 'SGP EDUCACION CALIDAD', 'label' => '50 - S - SGP EDUCACION CALIDAD'],
            ['code' => '52', 'name' => 'SGP SIN CUENTAS', 'label' => '52 - S - SGP SIN CUENTAS'],
            ['code' => '53', 'name' => 'SGP GRATUIDAD', 'label' => '53 - S - SGP GRATUIDAD'],
        ], $this->catalog()->incomes());
        $this->assertNull($this->catalog()->findIncome('51'));
        $this->assertNull($this->catalog()->findIncome('60'));
    }

    public function test_the_accounts_come_from_the_latest_year_and_the_latest_start_date_on_or_before_the_date(): void
    {
        $this->conpesDatabase();

        $this->assertSame([['133704001', 100.0, true, false], ['440818001', 100.0, false, true]], $this->accounts('50', '2026-03-10'));
        $this->assertSame([['133704009', 100.0, true, false], ['440818009', 100.0, false, true]], $this->accounts('50', '2026-06-01'));
        $this->assertSame([
            ['133704002', 60.0, true, false], ['440818002', 60.0, false, true],
            ['440818003', 40.0, false, true], ['133704003', 40.0, true, false],
        ], $this->accounts('53', '2026-03-10'));
        $this->assertSame([], $this->accounts('52', '2026-03-10'));
    }

    public function test_the_start_date_counts_inactive_rows_and_the_accounts_ignore_the_cost_center(): void
    {
        $con = $this->conpesDatabase();
        $con->query("INSERT INTO conceptoscontables_det (codigo, tipo, tipocuenta, cuenta, cc, debito, credito, estado, modulo, fechainicial, asociado_a, destino_compra) VALUES
            ('55', 'C', 'N', '133704099', '02', 'S', 'N', 'N', '4', '2026-02-01', '', ''),
            ('55', 'C', 'N', '440818099', '02', 'N', 'S', 'S', '4', '2026-02-01', '', '')");

        $this->assertSame([['440818099', 60.0, false, true], ['440818003', 40.0, false, true], ['133704003', 40.0, true, false]], $this->accounts('53', '2026-03-10'));
    }

    public function test_cost_centers_and_third_parties(): void
    {
        $this->conpesDatabase();

        $this->assertSame([['code' => '01', 'name' => 'ADMINISTRACION'], ['code' => '02', 'name' => 'CONCEJO']], $this->catalog()->costCenters());
        $this->assertFalse($this->catalog()->isActiveCostCenter('09'));
        $this->assertSame('JUAN PEREZ', $this->catalog()->thirdPartyName('800'));
        $this->assertSame('MINISTERIO DE HACIENDA', $this->catalog()->thirdPartyName('899999001'));
        $this->assertNull($this->catalog()->thirdPartyName('1'));
    }

    /**
     * @return list<array{0: string, 1: float, 2: bool, 3: bool}>
     */
    private function accounts(string $income, string $date): array
    {
        return array_map(fn (CuentaConpes $account): array => [$account->account, $account->percentage, $account->isDebit, $account->isCredit], $this->catalog()->accounts($income, $date));
    }
}
