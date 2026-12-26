<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReversionLiquidacion;

use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\ReversionLiquidacion\Liquidacion;
use Modules\Tesoreria\ReversionLiquidacion\NuevaReversion;
use Modules\Tesoreria\ReversionLiquidacion\ReversionRecorder;
use Modules\Tesoreria\ReversionLiquidacion\ReversionSearch;
use Modules\Tesoreria\ReversionLiquidacion\TipoLiquidacion;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * Las liquidaciones que ofrece Crear y las reversadas de Buscar y Ver.
 */
final class ReversionRepositoryTest extends TestCase
{
    use ReversionTables;

    public function test_crear_offers_the_pending_liquidations_newest_first(): void
    {
        $con = $this->reversionDatabase();
        $type = TipoLiquidacion::OtrosTributos;
        $this->liquidation($con, $type, 7, date: '2026-03-01');
        $this->liquidation($con, $type, 8, date: '2026-03-02');
        $this->liquidation($con, $type, 9, status: 'P');
        $this->liquidation($con, $type, 10, status: 'N');

        $this->assertSame([
            ['number' => 8, 'date' => '2026-03-02', 'third_party' => '900', 'third_party_name' => 'ANA PEREZ', 'value' => 1000.0, 'concept' => 'MATRICULAS MARZO'],
            ['number' => 7, 'date' => '2026-03-01', 'third_party' => '900', 'third_party_name' => 'ANA PEREZ', 'value' => 1000.0, 'concept' => 'MATRICULAS MARZO'],
        ], array_map(static fn (Liquidacion $row): array => $row->toArray(), $this->repository()->pending($type)));
        $this->assertSame(8, $this->repository()->pendingLiquidation($type, 8)?->number);
        $this->assertNull($this->repository()->pendingLiquidation($type, 9));
    }

    public function test_a_liquidation_whose_third_party_does_not_exist_is_offered_without_a_name(): void
    {
        $con = $this->reversionDatabase();
        $type = TipoLiquidacion::IngresosInternos;
        $this->liquidation($con, $type, 8, thirdParty: '555');

        $this->assertSame(['555', ''], [$this->repository()->pending($type)[0]->thirdParty, $this->repository()->pending($type)[0]->thirdPartyName]);
    }

    public function test_a_third_party_registered_twice_does_not_repeat_the_liquidation(): void
    {
        $con = $this->reversionDatabase();
        $type = TipoLiquidacion::IngresosInternos;
        $this->liquidation($con, $type, 7);
        $con->query("INSERT INTO terceros (cedulanit, nombre1, apellido1) VALUES ('900', 'ANA', 'PEREZ')");

        $this->assertSame([7], $this->pendingNumbers($type));
    }

    public function test_only_a_live_collection_of_its_own_keeps_a_liquidation_out(): void
    {
        $con = $this->reversionDatabase();
        foreach (TipoLiquidacion::cases() as $type) {
            foreach ([7, 8, 9] as $number) {
                $this->liquidation($con, $type, $number);
            }
            $this->collection($con, $type, 8);
            $this->collection($con, $type, 9, 'N');
        }
        // Un recibo de predial (tipo 1) con el mismo número no es de esta liquidación.
        $this->collection($con, TipoLiquidacion::OtrosTributos, 7, receiptType: '1');

        foreach (TipoLiquidacion::cases() as $type) {
            $this->assertSame([9, 7], $this->pendingNumbers($type), $type->value);
        }
    }

    public function test_the_text_finds_by_number_third_party_or_concept(): void
    {
        $con = $this->reversionDatabase();
        $type = TipoLiquidacion::IngresosInternos;
        $this->liquidation($con, $type, 7, concept: 'ARRIENDO PLAZA');
        $this->liquidation($con, $type, 17);
        $con->query("INSERT INTO terceros (cedulanit, razonsocial) VALUES ('8001', 'EMPRESA SAS')");
        $this->liquidation($con, $type, 27, thirdParty: '8001');

        foreach (['7' => [7], '800' => [27], 'empresa' => [27], 'ana perez' => [17, 7], 'plaza' => [7], '%' => [], "' OR 1=1 -- " => []] as $text => $numbers) {
            $this->assertSame($numbers, $this->pendingNumbers($type, (string) $text), (string) $text);
        }
    }

    public function test_a_line_whose_income_code_does_not_exist_is_shown_as_not_created(): void
    {
        $con = $this->reversionDatabase();
        $type = TipoLiquidacion::RecaudoTransferencia;
        $this->liquidation($con, $type, 7);
        $con->query("INSERT INTO tesorecaudotransferencialiquidar_det (id_recaudo, ingreso, valor, estado) VALUES (7, '99', 5, 'S')");

        $this->assertSame([
            ['code' => '01', 'name' => 'MATRICULAS', 'value' => 600.0],
            ['code' => '02', 'name' => 'CERTIFICADOS', 'value' => 400.0],
            ['code' => '99', 'name' => 'Ingreso no creado', 'value' => 5.0],
        ], $this->repository()->lines($type, 7));
    }

    public function test_buscar_lists_the_reversals_with_their_date_and_concept(): void
    {
        $con = $this->reversionDatabase();
        $type = TipoLiquidacion::IngresosInternos;
        $this->liquidation($con, $type, 7);
        $this->liquidation($con, $type, 8);
        $this->reverse($con, $type, 7, '2026-03-10', 'POR CAMBIO DE TERCERO');

        $result = $this->repository()->search($type, new ReversionSearch());

        $this->assertSame(1, $result['total']);
        $this->assertSame(7, $result['rows'][0]['number']);
        $this->assertSame('2026-03-10', $result['rows'][0]['reversal_date']);
        $this->assertSame('POR CAMBIO DE TERCERO', $result['rows'][0]['reversal_concept']);
    }

    public function test_a_legacy_reversal_takes_its_date_and_concept_from_the_301_row(): void
    {
        $con = $this->reversionDatabase();
        $type = TipoLiquidacion::RecaudoTransferencia;
        $this->liquidation($con, $type, 7, status: 'R');
        $con->query("INSERT INTO tesorecaudotransferencialiquidar (id_recaudo, idcomp, fecha, vigencia, concepto, tercero, valortotal, estado, tipo_mov) VALUES (7, 900, '2026-03-12', '2026', 'POR DOBLE INGRESO', '900', 1000, 'R', '301')");

        $rows = $this->repository()->search($type, new ReversionSearch())['rows'];

        $this->assertCount(1, $rows);
        $this->assertSame(['MATRICULAS MARZO', '2026-03-12', 'POR DOBLE INGRESO'], [$rows[0]['concept'], $rows[0]['reversal_date'], $rows[0]['reversal_concept']]);
        $this->assertSame([7], $this->searchNumbers($type, new ReversionSearch('doble')));
    }

    public function test_the_dates_filter_the_reversal_date(): void
    {
        $con = $this->reversionDatabase();
        $type = TipoLiquidacion::OtrosTributos;
        $this->liquidation($con, $type, 7);
        $this->liquidation($con, $type, 8);
        $this->reverse($con, $type, 7, '2026-03-10');
        $this->reverse($con, $type, 8, '2026-04-10');

        $this->assertSame([7], $this->searchNumbers($type, new ReversionSearch(dateFrom: '2026-03-01', dateTo: '2026-03-31')));
        $this->assertSame([8], $this->searchNumbers($type, new ReversionSearch(dateFrom: '2026-04-01')));
        $this->assertSame([7], $this->searchNumbers($type, new ReversionSearch(dateTo: '2026-03-31')));
        $this->assertSame([8, 7], $this->searchNumbers($type, new ReversionSearch('ana', dateTo: '2026-01-01')));
    }

    public function test_the_number_ignores_the_other_filters_and_the_value_and_the_year_add_up(): void
    {
        $con = $this->reversionDatabase();
        $type = TipoLiquidacion::RecaudoTransferencia;
        $this->liquidation($con, $type, 7, date: '2025-12-01');
        $this->liquidation($con, $type, 8);
        $this->reverse($con, $type, 7);
        $this->reverse($con, $type, 8);
        $con->query('UPDATE tesorecaudotransferencialiquidar SET valortotal = 1000.5 WHERE id_recaudo = 8');

        $this->assertSame([7], $this->searchNumbers($type, new ReversionSearch('nada', '2030-01-01', number: 7, value: '1')));
        $this->assertSame([8], $this->searchNumbers($type, new ReversionSearch(value: '1000.50')));
        $this->assertSame([7], $this->searchNumbers($type, new ReversionSearch(fiscalYear: 2025)));
        $this->assertSame([], $this->searchNumbers($type, new ReversionSearch(value: '1000.50', fiscalYear: 2025)));
        $this->assertSame([['code' => '2026', 'name' => ''], ['code' => '2025', 'name' => '']], $this->repository()->fiscalYears($type));

        $page = $this->repository()->search($type, new ReversionSearch(page: 2, perPage: 1));
        $this->assertSame([2, 2000.5, [7]], [$page['total'], $page['amount'], array_column($page['rows'], 'number')]);
    }

    public function test_ver_shows_the_reversal_its_lines_and_its_voucher_with_neighbors(): void
    {
        $con = $this->reversionDatabase();
        $type = TipoLiquidacion::IngresosInternos;
        foreach ([5, 7, 9] as $number) {
            $this->liquidation($con, $type, $number);
        }
        $this->liquidation($con, $type, 8);
        foreach ([5, 7, 9] as $number) {
            $this->reverse($con, $type, $number);
        }

        $reversal = $this->repository()->find($type, 7)->toArray();

        $this->assertSame([7, '2026-03-10', 'POR ERROR', 'R'], [$reversal['number'], $reversal['date'], $reversal['concept'], $reversal['status']]);
        $this->assertSame(['2026-03-01', 'MATRICULAS MARZO', true], [$reversal['liquidation_date'], $reversal['liquidation_concept'], $reversal['has_active_voucher']]);
        $this->assertCount(2, $reversal['lines']);
        $this->assertSame(
            ['account' => '111005', 'name' => 'CUENTA CORRIENTE', 'third_party' => '900', 'cost_center' => '01', 'detail' => 'reversion Ingreso', 'debit' => 0.0, 'credit' => 1000.0],
            $reversal['accounting_entries'][0],
        );
        $this->assertSame('Cuenta no creada', $reversal['accounting_entries'][1]['name']);
        $this->assertSame([1000.0, 1000.0], [$reversal['debit_total'], $reversal['credit_total']]);
        $this->assertSame(['previous' => 5, 'next' => 9], $this->repository()->neighbors($type, 7));
        $this->assertNull($this->repository()->find($type, 8));
        $con->query("UPDATE comprobante_cab SET estado = '0' WHERE tipo_comp = 2026");
        $this->assertFalse($this->repository()->find($type, 7)?->hasActiveVoucher);
    }

    private function reverse(mysqli $con, TipoLiquidacion $type, int $number, string $date = '2026-03-10', string $concept = 'POR ERROR'): void
    {
        (new ReversionRecorder($con))->record($type, new NuevaReversion($number, $date, $concept), WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe'), $this->auditContext());
    }

    /**
     * @return list<int>
     */
    private function pendingNumbers(TipoLiquidacion $type, string $text = ''): array
    {
        return array_map(fn (Liquidacion $row): int => $row->number, $this->repository()->pending($type, $text));
    }

    /**
     * @return list<int>
     */
    private function searchNumbers(TipoLiquidacion $type, ReversionSearch $search): array
    {
        return array_column($this->repository()->search($type, $search)['rows'], 'number');
    }
}
