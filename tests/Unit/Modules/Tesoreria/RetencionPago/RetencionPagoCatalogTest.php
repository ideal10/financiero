<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RetencionPago;

use PHPUnit\Framework\TestCase;

final class RetencionPagoCatalogTest extends TestCase
{
    use WithholdingTables;

    public function test_concepts_are_treasury_ones_of_the_three_types(): void
    {
        $this->withholdingDatabase();

        $this->assertSame(['10', '20', '30'], array_column($this->catalog()->concepts(), 'code'));
        $this->assertSame([['code' => '16', 'name' => 'ALCALDIA']], $this->catalog()->sections());
        $this->assertNull($this->catalog()->section('17'));
    }

    public function test_solo_el_tipo_de_entidad_regalias_usa_sgr(): void
    {
        $con = $this->withholdingDatabase();
        $this->assertFalse($this->catalog()->isEntidadRegalias());

        $con->query("UPDATE configbasica SET tipo_entidad = 'RG'");
        $this->assertTrue($this->catalog()->isEntidadRegalias());

        $con->query('DELETE FROM configbasica');
        $this->assertFalse($this->catalog()->isEntidadRegalias());
    }

    public function test_income_accounts_are_the_selected_ones_of_the_latest_version_by_the_start_of_code_or_name(): void
    {
        $this->withholdingDatabase();

        $this->assertSame(['1.1.01', '1.1.02-001'], array_column($this->catalog()->incomeAccounts('1.1'), 'code'));
        $this->assertSame(['1.1.02-001'], array_column($this->catalog()->incomeAccounts('impuesto b'), 'code'));
        $this->assertSame([], $this->catalog()->incomeAccounts('PUESTO'));
        $this->assertSame('IMPUESTO B-AUX', $this->catalog()->incomeAccount('1.1.02-001')['name'] ?? null);
        $this->assertNull($this->catalog()->incomeAccount('1.9'));
    }

    public function test_a_stored_auxiliary_account_is_not_found_by_its_full_code(): void
    {
        $this->withholdingDatabase();

        $this->assertNull($this->catalog()->storedIncomeAccount('1.1.02-001'));
        $this->assertSame('1.1.02-001', $this->catalog()->storedIncomeAccount('1.1.02')['code'] ?? null);
    }

    public function test_sources_are_those_of_version_one(): void
    {
        $this->withholdingDatabase();

        $this->assertSame(['1.2.1'], array_column($this->catalog()->sources('propios'), 'code'));
        $this->assertSame([], $this->catalog()->sources('9.9'));
        $this->assertNull($this->catalog()->source('9.9'));
    }

    public function test_classifiers_and_their_accounts(): void
    {
        $this->withholdingDatabase();
        $catalog = $this->catalog();

        $this->assertSame('1', $catalog->classifierOf('1.1.01'));
        $this->assertNull($catalog->classifierOf('1.9'));
        $this->assertSame([['code' => 'C-1', 'name' => 'ENTIDAD']], $catalog->classifierAccounts('1'));
        $this->assertSame(['1234567'], array_column($catalog->classifierAccounts('2'), 'code'));
        $this->assertSame(['code' => '1234567', 'name' => 'BIEN'], $catalog->classifierAccount('2', '1234567'));
        $this->assertNull($catalog->classifierAccount(null, '1234567'));
    }

    public function test_services_use_the_latest_version_of_the_goods_table(): void
    {
        $this->withholdingDatabase();

        $this->assertSame(['12345'], array_column($this->catalog()->classifierAccounts('3'), 'code'));
    }
}
