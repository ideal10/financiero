<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoTransferencia;

use Modules\Tesoreria\IngresosInternos\RecaudoSearch;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * RecaudoRepository con las tablas de transferencias. Lo que es igual en los
 * dos orígenes está en IngresosInternos\RecaudoRepositoryTest.
 */
final class RecaudoTransferenciaRepositoryTest extends TestCase
{
    use TransferCollectionTables;

    /**
     * @param  array<string, string>  $input
     * @param  list<int>  $numbers
     */
    #[DataProvider('searches')]
    public function test_the_search_finds(array $input, array $numbers): void
    {
        $con = $this->transferDatabase();
        $this->insertCollection($con, 2, 10, '2026-03-06');
        $this->insertCollection($con, 3, 11, '2026-03-07', 'N', medium: '2', account: '899');
        // Las reversiones no salen.
        $this->insertCollection($con, 1, 13, '2026-03-20', 'R', '301');

        $this->assertSame($numbers, $this->numbers($input));
    }

    /**
     * @return array<string, array{array<string, string>, list<int>}>
     */
    public static function searches(): array
    {
        return [
            'por fechas, los más nuevos primero' => [['fecha_inicial' => '2026-03-01', 'fecha_final' => '2026-03-31'], [3, 2, 1]],
            'las fechas del rango cuentan' => [['fecha_inicial' => '2026-03-06', 'fecha_final' => '2026-03-06'], [2]],
            'por número exacto, de cualquier fecha' => [['numero' => '3', 'fecha_inicial' => '2030-01-01'], [3]],
            'por liquidación, de cualquier fecha' => [['liquidacion' => '13', 'fecha_inicial' => '2030-01-01'], [1]],
            'por el número de la cuenta bancaria' => [['cuenta' => '45050'], [2, 1]],
            'por el tercero del medio de pago' => [['cuenta' => '899'], [3]],
            'por valor' => [['valor' => '200'], [1]],
            'anulados' => [['estado' => 'N'], [3]],
        ];
    }

    public function test_the_rows_carry_the_account_and_the_settlements_data(): void
    {
        $this->transferDatabase();

        $this->assertSame(
            ['number' => 1, 'date' => '2026-03-05', 'settlement' => 13, 'concept' => 'Con recaudo activo', 'third_party' => '892', 'third_party_name' => 'DEPARTAMENTO DEL META', 'payment' => 'CSF', 'account' => '45050', 'value' => 200.0, 'status' => 'S', 'status_label' => 'Activo'],
            $this->repository()->search(RecaudoSearch::fromInput([]))['rows'][0],
        );
    }

    /**
     * Diferencia a propósito: antes salía una vez por cada fila de la liquidación.
     */
    public function test_fix_the_collection_of_a_reversed_settlement_is_listed_once(): void
    {
        $con = $this->transferDatabase();
        $con->query("INSERT INTO tesorecaudotransferencialiquidar (id_recaudo, idcomp, fecha, vigencia, banco, ncuentaban, concepto, tercero, cc, valortotal, estado, medio_pago, tipo_mov) VALUES (13, 0, '2026-03-04', '2026', '', '', 'Reversion', '892', '', 200, 'R', 1, '301')");

        $this->assertSame([1], $this->numbers([]));
    }

    public function test_the_accounts_of_the_filter_are_named_by_their_bank_or_medium(): void
    {
        $con = $this->transferDatabase();
        $this->insertCollection($con, 3, 11, '2026-03-07', medium: '2', account: '899');

        $this->assertSame([['code' => '45050', 'name' => 'BANCO AGRARIO'], ['code' => '899', 'name' => 'SSF FONPET']], $this->repository()->accounts());
    }

    public function test_it_reads_where_it_was_collected(): void
    {
        $con = $this->transferDatabase();
        $this->insertCollection($con, 2, 11, '2026-03-06', medium: '2', account: '899');
        $this->insertCollection($con, 3, 10, '2026-03-06', account: '999');
        $this->insertCollection($con, 4, 10, '2026-03-06', account: 'zzz');

        $this->assertSame(['banco', '45050', '800', '111005', 'BANCO AGRARIO', null], $this->collectedIn(1));
        $this->assertSame(['medio', '899', '', '190404001', 'SSF FONPET', 1], $this->collectedIn(2));
        // Una cuenta que ya no está activa se sigue leyendo; una que no existe queda sin cuenta contable.
        $this->assertSame(['banco', '999', '800', '111007', 'BANCO AGRARIO', null], $this->collectedIn(3));
        $this->assertSame(['banco', 'zzz', '', '', '', null], $this->collectedIn(4));
        $this->assertNull($this->repository()->find(99));
    }

    public function test_fix_an_ssf_collection_that_did_not_keep_its_medium_takes_the_one_of_its_voucher(): void
    {
        $con = $this->transferDatabase();
        $this->insertCollection($con, 2, 11, '2026-03-06', medium: '2', account: '');
        // Unos pocos guardaron la cuenta contable en lugar del número.
        $this->insertCollection($con, 3, 10, '2026-03-06', account: '111005');
        $con->query("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral) VALUES
            ('1', '190404001', '1007', '02', 'Ingreso', '', 500, 0, '1', '2026', 14, 2, 0, 0, ''), ('1', '4110', '1007', '02', 'Ingreso', '', 0, 500, '1', '2026', 14, 2, 0, 0, '')");

        $this->assertSame(['medio', '899', '', '190404001', 'SSF FONPET', 1], $this->collectedIn(2));
        $this->assertSame(['banco', '45050', '800', '111005', 'BANCO AGRARIO', null], $this->collectedIn(3));
    }

    public function test_the_concept_is_its_own_only_when_it_is_not_the_one_of_the_settlement(): void
    {
        $con = $this->transferDatabase();
        $this->insertCollection($con, 2, 10, '2026-03-06');

        $this->assertSame(['', 'Concepto'], [$this->repository()->find(1)->ownConcept, $this->repository()->find(2)->ownConcept]);
    }

    public function test_the_neighbors_and_the_latest_skip_the_reversal_rows(): void
    {
        $con = $this->transferDatabase();
        $this->insertCollection($con, 3, 10, '2026-03-06');
        $this->insertCollection($con, 7, 12, '2026-03-06', 'R', '301');

        $this->assertSame(['previous' => 1, 'next' => null], $this->repository()->neighbors(3));
        $this->assertSame(3, $this->repository()->latest());
    }

    /**
     * @param  array<string, string>  $input
     * @return list<int>
     */
    private function numbers(array $input): array
    {
        return array_column($this->repository()->search(RecaudoSearch::fromInput($input))['rows'], 'number');
    }

    /**
     * @return array{string, string, string, string, string, int|null}
     */
    private function collectedIn(int $number): array
    {
        $account = $this->repository()->find($number)->collectedIn;

        return [$account->kind, $account->number, $account->holder, $account->account, $account->name, $account->mediumId];
    }
}
