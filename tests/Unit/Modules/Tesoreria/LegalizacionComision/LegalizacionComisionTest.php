<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\LegalizacionComision;

use Modules\Tesoreria\LegalizacionComision\InvalidLegalizacionComision;
use Modules\Tesoreria\LegalizacionComision\LegalizacionComision;
use Modules\Tesoreria\LegalizacionComision\LegalizacionComisionCatalog;
use Modules\Tesoreria\LegalizacionComision\LegalizacionComisionRecorder;
use PHPUnit\Framework\TestCase;

/**
 * Lo que se acepta de la pantalla y lo que se ofrece para elegir.
 */
final class LegalizacionComisionTest extends TestCase
{
    use SettlementTables;

    public function test_it_reads_the_screen_and_adds_up_the_expenses(): void
    {
        $settlement = $this->settlement($this->settlementDatabase());

        $this->assertSame('Comisión a Bogotá', $settlement->detail);
        $this->assertSame(600.5, $settlement->total());
        $this->assertSame(['ANA PEREZ', 'HOTEL CENTRAL'], array_column($settlement->expenses, 'thirdPartyName'));
        $this->assertSame(['VIATICOS', 'TRANSPORTE'], array_column($settlement->expenses, 'conceptName'));
    }

    public function test_it_refuses_what_is_missing_or_does_not_exist(): void
    {
        $con = $this->settlementDatabase();
        $expense = static fn (string $thirdParty, string $concept, mixed $value): array => ['gastos' => json_encode([['tercero' => $thirdParty, 'concepto' => $concept, 'valor' => $value]])];

        foreach ([
            [['fecha' => '2026-02-30'], LegalizacionComision::INVALID_DATE],
            [['fecha' => ['2026-02-01']], LegalizacionComision::INVALID_DATE],
            [['obligacion' => ''], LegalizacionComision::NO_OBLIGATION],
            [['obligacion' => '10 OR 1=1'], LegalizacionComisionRecorder::NOT_AVAILABLE],
            [['detalle' => ' '], LegalizacionComision::NO_DETAIL],
            [['detalle' => str_repeat('a', 501)], 'no puede pasar de 500'],
            [['gastos' => 'x'], LegalizacionComision::NO_EXPENSES],
            [['gastos' => '[1]'], 'El concepto de legalización'],
            [$expense('900', '99', 1), 'El concepto de legalización 99 no existe'],
            [$expense('123', '01', 1), 'El tercero 123 del gasto VIATICOS no existe'],
            [$expense('900', '01', 0), LegalizacionComision::INVALID_VALUE],
            [$expense('900', '01', -5), LegalizacionComision::INVALID_VALUE],
            [$expense('900', '01', '1e999'), LegalizacionComision::INVALID_VALUE],
        ] as [$changes, $message]) {
            try {
                $this->settlement($con, $changes);
                $this->fail('La aceptó: '.$message);
            } catch (InvalidLegalizacionComision $e) {
                $this->assertStringContainsString($message, $e->getMessage());
            }
        }
    }

    public function test_the_preview_accepts_an_unfinished_one(): void
    {
        $draft = LegalizacionComision::draft(['fecha' => '2026-03-10'], new LegalizacionComisionCatalog($this->settlementDatabase()));

        $this->assertSame(['', '', [], 0.0], [$draft->obligation, $draft->detail, $draft->expenses, $draft->total()]);
    }

    /**
     * Se conserva: una obligación anulada (12) se ofrece, una reversada (11) no.
     */
    public function test_it_offers_the_commissions_that_still_have_something_to_settle(): void
    {
        $con = $this->settlementDatabase();
        $catalog = new LegalizacionComisionCatalog($con);
        $numbers = static fn (string $term = ''): array => array_column($catalog->obligations($term), 'number');

        $this->assertSame(['12', '10'], $numbers());
        $this->assertSame(['10'], $numbers('bogota'));
        $this->assertSame(['12', '10'], $numbers('ana pe'));
        $this->assertSame([], $numbers('%'));

        // Solo restan las devoluciones activas; antes también las anuladas.
        $this->savedRefund($con, value: '200');
        $this->savedRefund($con, value: '50', status: 'N');
        $obligation = $catalog->obligation('10');
        $this->assertSame([900.0, 200.0, 700.0], [$obligation?->net, $obligation?->refunded, $obligation?->balance()]);

        $this->savedRefund($con, value: '700');
        $this->savedRefund($con, obligation: 12, value: '1');
        $this->assertSame(['12'], $numbers());
        $con->query("UPDATE tesoordenpago_comision SET comision = 'N'");
        $this->assertSame([], $numbers());
    }

    public function test_the_account_is_the_one_in_force_for_the_cost_center(): void
    {
        $catalog = new LegalizacionComisionCatalog($this->settlementDatabase());

        $this->assertSame('511101', $catalog->expenseAccount('01', '02', '2026-03-10'));
        $this->assertSame('511105', $catalog->expenseAccount('01', '02', '2026-06-01'));
        // Sin una de su centro sirve la de otro, como antes.
        $this->assertSame('511102', $catalog->expenseAccount('02', '02', '2026-03-10'));
        $this->assertSame('', $catalog->expenseAccount('02', '02', '2024-12-31'));
    }
}
