<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoTransferenciaSgr;

use PHPUnit\Framework\TestCase;

final class RecaudoSgrCatalogTest extends TestCase
{
    use SgrCollectionTables;

    public function test_the_next_number_follows_every_movement(): void
    {
        $con = $this->sgrDatabase();
        $this->assertSame(1, $this->catalog()->nextNumber());

        $con->query("INSERT INTO tesorecaudotransferenciasgr VALUES (5, '2026-01-02', 2026, '800', '45050', 'R', '', '892', '01', 5, 'R', '301', '')");

        $this->assertSame(6, $this->catalog()->nextNumber());
    }

    public function test_only_active_cost_centers_bank_accounts_and_sources_are_offered(): void
    {
        $this->sgrDatabase();
        $catalog = $this->catalog();

        $this->assertSame(['01', '02'], array_column($catalog->costCenters(), 'code'));
        $this->assertSame([['number' => '45050', 'account' => '111005', 'account_name' => 'AGRARIO AHORROS', 'holder' => '800', 'holder_name' => 'BANCO AGRARIO', 'type' => 'Ahorros']], $catalog->bankAccounts());
        $this->assertNull($catalog->bankAccount('999'));
        $this->assertSame(['1', '2'], array_column($catalog->sources(), 'code'));
        $this->assertSame(['2'], array_column($catalog->sources('adr'), 'code'));
        $this->assertNull($catalog->source('3'));
    }

    public function test_withholdings_are_the_active_ones_paid_to_third_parties_for_the_destination_once_each(): void
    {
        $this->sgrDatabase();
        $catalog = $this->catalog();

        $this->assertSame([['id' => '13', 'code' => '01', 'name' => 'TURISMO'], ['id' => '20', 'code' => '03', 'name' => 'ADULTO MAYOR']], $catalog->withholdings('M'));
        $this->assertSame(['13'], array_column($catalog->withholdings('D'), 'id'));
        $this->assertSame([], $catalog->withholdings('N'));
    }

    public function test_a_withholdings_concepts_come_from_its_first_detail_row(): void
    {
        $this->sgrDatabase();

        $this->assertSame(['id' => '13', 'label' => '01 - TURISMO', 'cause_concept' => '01', 'sgr_concept' => '11'], $this->catalog()->withholding('13', 'M'));
        $this->assertNull($this->catalog()->withholding('20', 'D'));
    }

    public function test_the_concept_account_is_the_earliest_starting_strictly_before_the_date(): void
    {
        $this->sgrDatabase();
        $catalog = $this->catalog();

        $this->assertSame('2401', $catalog->conceptAccount('01', 'RE', '2026-03-10'));
        $this->assertSame('', $catalog->conceptAccount('03', 'RE', '2026-06-01'));
        $this->assertSame('2403', $catalog->conceptAccount('03', 'RE', '2026-06-02'));
        $this->assertSame('', $catalog->conceptAccount('-1', 'SR', '2026-03-10'));
    }

    public function test_the_contributors_name(): void
    {
        $this->sgrDatabase();

        $this->assertSame('DEPARTAMENTO DEL META', $this->catalog()->thirdPartyName('892'));
        $this->assertSame('', $this->catalog()->thirdPartyName('1'));
    }
}
