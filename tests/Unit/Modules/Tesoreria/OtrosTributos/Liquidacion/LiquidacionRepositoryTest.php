<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\OtrosTributos\Liquidacion;

use Modules\Tesoreria\OtrosTributos\Liquidacion\LiquidacionSearch;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LiquidacionRepositoryTest extends TestCase
{
    use LiquidacionTables;

    /**
     * @param  array<string, string>  $filters
     * @param  list<int>  $expected
     */
    #[DataProvider('searches')]
    public function test_it_finds_by_each_filter(array $filters, array $expected): void
    {
        $this->settlementDatabase();

        $found = $this->repository()->search(LiquidacionSearch::fromInput($filters));

        $this->assertSame($expected, array_column($found['rows'], 'number'));
        $this->assertSame(count($expected), $found['total']);
    }

    /**
     * @return array<string, array{array<string, string>, list<int>}>
     */
    public static function searches(): array
    {
        $old = ['fecha_inicial' => '2020-01-01', 'fecha_final' => '2020-12-31'];

        return [
            'todas, la última primero' => [[], [16, 15, 14, 13, 12, 10]],
            'fechas' => [['fecha_inicial' => '2026-03-04', 'fecha_final' => '2026-03-05'], [14, 13]],
            'el número ignora los demás' => [['numero' => '10', 'estado' => 'N', 'texto' => 'otra'] + $old, [10]],
            'el recibo de caja ignora las fechas' => [['recibo' => '2'] + $old, [13]],
            'un recibo anulado no la encuentra' => [['recibo' => '3'], []],
            'un recibo de otro tipo no la encuentra' => [['recibo' => '4'], []],
            'nombre del tercero, sin las fechas' => [['texto' => 'ana'] + $old, [16]],
            'documento' => [['texto' => '8925'], [13]],
            'concepto' => [['texto' => 'de marzo'], [10]],
            'factura electrónica' => [['texto' => 'AC-7'], [12]],
            'los comodines son texto' => [['texto' => '%'], []],
            'valor exacto' => [['valor' => '1,000.50'], [10]],
            'pendientes' => [['estado' => 'S'], [16, 10]],
            'pagadas, con la activa que tiene recibo' => [['estado' => 'P'], [13, 12]],
            'anuladas' => [['estado' => 'N'], [14]],
        ];
    }

    public function test_a_page_past_the_last_one_still_counts_every_settlement(): void
    {
        $this->settlementDatabase();

        $found = $this->repository()->search(LiquidacionSearch::fromInput(['pagina' => '2', 'por_pagina' => '25']));

        $this->assertSame([[], 6], [$found['rows'], $found['total']]);
    }

    public function test_the_amount_leaves_out_the_annulled_and_the_statuses_are_counted(): void
    {
        $this->settlementDatabase();
        $search = LiquidacionSearch::fromInput(['estado' => 'N']);

        $this->assertSame(1350.5, $this->repository()->search(LiquidacionSearch::fromInput([]))['amount']);
        $this->assertSame([
            'S' => ['count' => 2, 'amount' => 1050.5],
            'P' => ['count' => 2, 'amount' => 300.0],
            'N' => ['count' => 1, 'amount' => 300.0],
            'R' => ['count' => 1, 'amount' => 400.0],
        ], array_replace(array_fill_keys(['S', 'P', 'N', 'R'], []), $this->repository()->statusTotals($search)));
    }

    public function test_it_opens_one_with_its_incomes_voucher_receipt_and_neighbours(): void
    {
        $con = $this->settlementDatabase();
        $this->recorder($con)->create($this->settlement(), $this->guard($con), $this->audit());
        $repository = $this->repository();

        $created = $repository->find(17)?->toArray() ?? [];
        $this->assertSame(['Pendiente de recaudo', null, 'DEPARTAMENTO DEL META', 5600.25], [$created['status_label'], $created['collection'], $created['third_party_name'], $created['total']]);
        $this->assertSame([['13', 'Arriendo'], ['14', 'Copias']], array_map(static fn (array $line): array => [$line['income'], $line['income_name']], $created['lines']));
        $this->assertSame(['1306', 'CUENTAS POR COBRAR', 600.25], [$created['accounting_entries'][0]['account'], $created['accounting_entries'][0]['name'], $created['accounting_entries'][0]['debit']]);
        $this->assertSame('Cuenta no creada', $created['accounting_entries'][2]['name']);
        $this->assertSame([5600.25, 5600.25], [$created['debit_total'], $created['credit_total']]);

        $paid = $repository->find(12);
        $this->assertSame([1, 'AC-7', false], [$paid?->receipt, $paid?->invoice, $paid?->canChange()]);
        $this->assertSame(['number' => 1, 'date' => '2026-03-08', 'account' => '1306', 'account_name' => 'CUENTAS POR COBRAR'], $repository->receipt(1));
        $this->assertSame('4110', $repository->receipt(2)['account'] ?? null);
        $this->assertNull($repository->receipt(null));
        $con->query("INSERT INTO tesoreciboscaja_cuentas (id_recibo, orden, cuenta, numero, valor) VALUES (1, 2, '111006', '678', 50), (1, 1, '111005', '123-45', 100)");
        $this->assertSame(['number' => 1, 'date' => '2026-03-08', 'account' => '111005, 111006', 'account_name' => 'Varias cuentas bancarias'], $repository->receipt(1));

        $this->assertSame(['Pagada', false], [$repository->find(13)?->toArray()['status_label'], $repository->find(13)->canChange()]);
        $this->assertSame(['2026-03-20', 'Error'], [$repository->find(15)?->reversalDate, $repository->find(15)->reversalConcept]);
        $this->assertTrue($repository->find(16)?->canChange());
        $this->assertNull($repository->find(99));

        $this->assertSame(17, $repository->latest());
        $this->assertSame(['previous' => null, 'next' => 12], $repository->neighbors(10));
        $this->assertSame(['previous' => 16, 'next' => null], $repository->neighbors(17));
    }

    public function test_what_the_pdf_needs(): void
    {
        $con = $this->settlementDatabase();
        $this->recorder($con)->create($this->settlement(), $this->guard($con), $this->audit());
        $repository = $this->repository();

        $this->assertSame(['JANE DOE', 'VIEJO', ''], [$repository->createdBy(17), $repository->createdBy(10), $repository->createdBy(12)]);
        $this->assertNull($repository->barcodePrefix());
        $con->query("INSERT INTO codigosbarras VALUES ('04', '7709998', 'S', '415')");
        $this->assertSame(['identifier' => '415', 'code' => '7709998'], $repository->barcodePrefix());

        $customer = $repository->customer('892');
        $this->assertSame(['892-1', 'CALLE 1', '601 - 300', 'CUBARRAL', 'meta@example.org'], [$customer->document, $customer->address, $customer->phone, $customer->city, $customer->email]);
        $this->assertSame('5', $repository->customer('5')->document);
    }
}
