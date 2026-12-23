<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\DevolucionComision;

use Modules\Tesoreria\DevolucionComision\DevolucionComisionCatalog;
use PHPUnit\Framework\TestCase;

final class DevolucionComisionCatalogTest extends TestCase
{
    use RefundTables;

    public function test_it_offers_the_obligations_not_reversed_and_without_an_active_refund(): void
    {
        $con = $this->refundDatabase();
        $catalog = new DevolucionComisionCatalog($this->throwawayConnection());

        // The reversed 11 is left out; the annulled 12 is offered, as the legacy list did.
        $this->assertSame(
            [
                ['number' => '12', 'purpose' => 'ANULADA', 'third_party' => '900', 'third_party_name' => 'ANA PEREZ', 'value' => 300.0],
                ['number' => '10', 'purpose' => 'VIATICOS COMISION BOGOTA', 'third_party' => '900', 'third_party_name' => 'ANA PEREZ', 'value' => 900.0],
            ],
            array_map(fn ($obligation): array => $obligation->toArray(), $catalog->obligations()),
        );

        $this->savedRefund($con, status: 'N');
        $this->assertNotNull($catalog->obligation('10'));
        $this->savedRefund($con);
        $this->assertNull($catalog->obligation('10'));
        $this->assertNull($catalog->obligation('11'));
    }

    public function test_the_obligations_are_found_by_number_purpose_or_beneficiary(): void
    {
        $this->refundDatabase();
        $catalog = new DevolucionComisionCatalog($this->throwawayConnection());
        $found = fn (string $term): array => array_map(fn ($obligation): string => $obligation->number, $catalog->obligations($term));

        $this->assertSame(['10'], $found('10'));
        $this->assertSame(['10'], $found('bogota'));
        $this->assertSame(['12', '10'], $found('ana perez'));
        $this->assertSame(['12', '10'], $found('900'));
        $this->assertSame([], $found('%'));
    }

    public function test_it_offers_the_active_bank_accounts_with_a_holder_and_an_account_in_the_chart(): void
    {
        $con = $this->refundDatabase();
        $con->query("INSERT INTO tesobancosctas VALUES ('111006', '800', '999', 'Ahorros', 'N', ''), ('111007', '800', '777', 'Ahorros', 'S', ''), ('111005x', '555', '666', 'Ahorros', 'S', '')");
        $con->query("INSERT INTO cuentasnicsp VALUES ('111006', 'INACTIVA', 'Auxiliar'), ('111005x', 'SIN TERCERO', 'Auxiliar')");
        $catalog = new DevolucionComisionCatalog($this->throwawayConnection());

        $this->assertSame(
            [['account' => '111005', 'number' => '123-45', 'type' => 'Corriente', 'bank' => 'BANCO AGRARIO']],
            array_map(fn ($account): array => $account->toArray(), $catalog->bankAccounts()),
        );
        $this->assertSame('111005', $catalog->bankAccount('123-45')?->account);
        $this->assertNull($catalog->bankAccount('777'));
    }
}
