<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoTransferencia;

use PHPUnit\Framework\TestCase;

final class RecaudoTransferenciaCatalogTest extends TestCase
{
    use TransferCollectionTables;

    public function test_the_bank_picker_offers_the_active_accounts_with_a_holder_and_an_accounting_account(): void
    {
        $con = $this->transferDatabase();
        $con->query("INSERT INTO tesobancosctas VALUES ('111010', '555', '12345', 'Corriente', 'S', ''), ('111011', '800', '777', 'Corriente', 'S', '')");

        $accounts = $this->catalog()->bankAccounts();

        // 111007 is inactive, 111010 has no holder and 111011 no accounting account.
        $this->assertSame([['banco', '45050', '800', '111005', 'BANCO AGRARIO', null]], array_map(fn ($account): array => [$account->kind, $account->number, $account->holder, $account->account, $account->name, $account->mediumId], $accounts));
    }

    public function test_the_bank_picker_finds_by_any_part_of_the_holders_name_the_account_the_number_or_the_document(): void
    {
        $this->transferDatabase();
        $catalog = $this->catalog();

        foreach (['agrario', '1100', '5050', '800'] as $term) {
            $this->assertCount(1, $catalog->bankAccounts($term), $term);
        }
        $this->assertSame([], $catalog->bankAccounts('zzz'));
    }

    public function test_the_medium_picker_offers_the_active_media_found_by_the_start_of_their_name_account_or_tercero(): void
    {
        $this->transferDatabase();
        $catalog = $this->catalog();

        $this->assertSame([1], array_map(fn ($medium): int => $medium->mediumId, $catalog->paymentMediums()));
        foreach (['SSF', '1904', '899'] as $term) {
            $this->assertCount(1, $catalog->paymentMediums($term), $term);
        }
        // A prefix, not a substring.
        $this->assertSame([], $catalog->paymentMediums('FONPET'));
    }

    public function test_an_account_is_found_by_its_key_and_only_when_it_is_active(): void
    {
        $this->transferDatabase();
        $catalog = $this->catalog();

        $this->assertSame('45050', $catalog->bankAccount('111005')->number);
        $this->assertSame('111005', $catalog->bankAccount('111005')->key());
        $this->assertNull($catalog->bankAccount('111007'));
        $this->assertSame(['190404001', '899', '1'], [$catalog->paymentMedium(1)->account, $catalog->paymentMedium(1)->number, $catalog->paymentMedium(1)->key()]);
        $this->assertNull($catalog->paymentMedium(2));
        $this->assertNull($catalog->paymentMedium(99));
    }

    public function test_a_stored_account_number_is_read_back_as_a_bank_or_as_the_medium_whose_tercero_it_is(): void
    {
        $this->transferDatabase();
        $catalog = $this->catalog();

        $this->assertSame('BANCO AGRARIO', $catalog->collectedIn('45050', false)->name);
        $this->assertNull($catalog->collectedIn('45050', true));
        $this->assertSame('SSF FONPET', $catalog->collectedIn('899', true)->name);
        $this->assertNull($catalog->collectedIn('899', false));
        // 999 is inactive; 898 is the inactive medium's.
        $this->assertNull($catalog->collectedIn('999', false));
        $this->assertNull($catalog->collectedIn('898', true));
    }

    public function test_a_budget_section_books_on_its_cost_center_or_on_01(): void
    {
        $this->transferDatabase();
        $catalog = $this->catalog();

        $this->assertSame('02', $catalog->costCenterOf('16'));
        $this->assertSame('01', $catalog->costCenterOf('77'));
        $this->assertSame('01', $catalog->costCenterOf(''));
    }

    public function test_it_gives_the_budget_lines_of_an_income_and_the_accounts_of_its_concept_in_force(): void
    {
        $this->transferDatabase();
        $catalog = $this->catalog();

        $this->assertSame(['1.1.02.01'], array_column($catalog->incomeLines('13'), 'cuentapres'));
        // The latest version on or before the date: 4111 starts in 2027.
        $this->assertSame(['4110'], array_column($catalog->conceptAccounts('102', '02', '2026-03-10'), 'cuenta'));
        $this->assertSame(['4109'], array_column($catalog->conceptAccounts('102', '02', '2024-03-10'), 'cuenta'));
        $this->assertSame([], $catalog->conceptAccounts('103', '02', '2026-03-10'));
    }
}
