<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoTransferenciaSgr;

use PHPUnit\Framework\TestCase;

final class RecaudoSgrCatalogTest extends TestCase
{
    use SgrCollectionTables;

    public function test_only_active_cost_centers_bank_accounts_and_sources_are_offered(): void
    {
        // Un titular repetido en terceros no repite la cuenta.
        $this->sgrDatabase()->query("INSERT INTO terceros (cedulanit, razonsocial) VALUES ('800', 'BANCO AGRARIO')");
        $catalog = $this->catalog();

        $this->assertSame(['01', '02'], array_column($catalog->costCenters(), 'code'));
        $this->assertSame([['number' => '45050', 'account' => '111005', 'account_name' => 'AGRARIO AHORROS', 'holder' => '800', 'holder_name' => 'BANCO AGRARIO', 'type' => 'Ahorros']], $catalog->bankAccounts());
        $this->assertNull($catalog->bankAccount('111007'));
        $this->assertSame(['1', '2'], array_column($catalog->sources(), 'code'));
        $this->assertSame('ADRES', $catalog->source('2')['name'] ?? '');
        $this->assertNull($catalog->source('3'));
    }

    public function test_withholdings_are_the_active_ones_for_the_destination_once_each_own_ones_included(): void
    {
        $this->sgrDatabase();
        $catalog = $this->catalog();

        $this->assertSame([['id' => '13', 'code' => '01', 'name' => 'TURISMO'], ['id' => '20', 'code' => '03', 'name' => 'ADULTO MAYOR'], ['id' => '21', 'code' => '07', 'name' => 'FONDO SEGURIDAD']], $catalog->withholdings('M'));
        $this->assertSame(['13'], array_column($catalog->withholdings('D'), 'id'));
        $this->assertSame([], $catalog->withholdings('N'));
    }

    public function test_a_withholdings_lines_are_the_ones_of_the_destination(): void
    {
        $this->sgrDatabase();

        $withholding = $this->catalog()->withholding('13', 'M');

        $this->assertSame('01 - TURISMO', $withholding->label());
        $this->assertSame([['99', '99', 100.0]], array_map(fn ($line): array => [$line->causationConcept, $line->sgrConcept, $line->percentage], $withholding->lines));
        $this->assertNull($this->catalog()->withholding('20', 'D'));
    }

    public function test_the_contributors_name(): void
    {
        $this->sgrDatabase();

        $this->assertSame('DEPARTAMENTO DEL META', $this->catalog()->thirdPartyName('892'));
        $this->assertSame('', $this->catalog()->thirdPartyName('1'));
    }
}
