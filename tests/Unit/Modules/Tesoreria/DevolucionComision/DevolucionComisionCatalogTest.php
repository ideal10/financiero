<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\DevolucionComision;

use Modules\Tesoreria\DevolucionComision\DevolucionComisionCatalog;
use PHPUnit\Framework\TestCase;

final class DevolucionComisionCatalogTest extends TestCase
{
    use RefundTables;

    public function test_it_offers_the_commission_obligations_not_reversed(): void
    {
        $con = $this->refundDatabase();
        $catalog = new DevolucionComisionCatalog($this->throwawayConnection());

        // The reversed 11 is left out; the annulled 12 is offered, as the legacy list did.
        $this->assertSame(
            [
                ['number' => '12', 'purpose' => 'ANULADA', 'third_party' => '900', 'third_party_name' => 'ANA PEREZ', 'value' => 300.0, 'settled' => 0.0, 'refunded' => 0.0, 'refunds' => '', 'balance' => 300.0],
                ['number' => '10', 'purpose' => 'VIATICOS COMISION BOGOTA', 'third_party' => '900', 'third_party_name' => 'ANA PEREZ', 'value' => 900.0, 'settled' => 0.0, 'refunded' => 0.0, 'refunds' => '', 'balance' => 900.0],
            ],
            array_map(fn ($obligation): array => $obligation->toArray(), $catalog->obligations()),
        );

        $this->assertNull($catalog->obligation('11'));
        // La 13 no es de una comisión; una sin fila de comisión tampoco lo es.
        $this->assertNull($catalog->obligation('13'));
        $con->query('DELETE FROM tesoordenpago_comision WHERE orden_id = 12');
        $this->assertNull($catalog->obligation('12'));
    }

    public function test_an_obligation_is_offered_until_nothing_is_left_to_refund(): void
    {
        $con = $this->refundDatabase();
        $catalog = new DevolucionComisionCatalog($this->throwawayConnection());
        $this->savedRefund($con, status: 'N', value: '900');
        $this->savedRefund($con, value: '200');
        $this->savedRefund($con, value: '300');
        $this->savedSettlement($con, 10, '100');

        $obligation = $catalog->obligation('10');
        $this->assertSame([500.0, '2, 3', 300.0], [$obligation?->refunded, $obligation?->refunds, $obligation?->balance()]);

        $this->savedRefund($con, value: '300');
        $this->assertNull($catalog->obligation('10'));
    }

    public function test_what_was_settled_cannot_be_refunded(): void
    {
        $con = $this->refundDatabase();
        $catalog = new DevolucionComisionCatalog($this->throwawayConnection());
        $this->savedSettlement($con, 10, '600.5');
        $this->savedSettlement($con, 10, '100', 'N');

        $obligation = $catalog->obligation('10');
        $this->assertSame([900.0, 600.5, 299.5], [$obligation?->value, $obligation?->settled, $obligation?->balance()]);

        $this->savedSettlement($con, 12, '300');
        $this->assertSame(['10'], array_column($catalog->obligations(), 'number'));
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

    public function test_only_an_active_bank_account_with_a_holder_and_an_account_in_the_chart_is_used(): void
    {
        $con = $this->refundDatabase();
        $con->query("INSERT INTO tesobancosctas VALUES ('111006', '800', '999', 'Ahorros', 'N', ''), ('111007', '800', '777', 'Ahorros', 'S', ''), ('111005x', '555', '666', 'Ahorros', 'S', '')");
        $con->query("INSERT INTO cuentasnicsp VALUES ('111006', 'INACTIVA', 'Auxiliar'), ('111005x', 'SIN TERCERO', 'Auxiliar')");
        $catalog = new DevolucionComisionCatalog($this->throwawayConnection());

        $this->assertSame('111005', $catalog->bankAccount('123-45')?->account);
        foreach (['999', '777', '666'] as $number) {
            $this->assertNull($catalog->bankAccount($number));
        }
    }
}
