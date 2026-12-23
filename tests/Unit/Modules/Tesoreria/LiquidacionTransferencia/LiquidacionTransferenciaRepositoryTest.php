<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\LiquidacionTransferencia;

use Modules\Tesoreria\IngresosInternos\LiquidacionSearch;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * LiquidacionRepository con las tablas de transferencias. Lo que es igual en
 * los dos orígenes está en IngresosInternos\LiquidacionRepositoryTest.
 */
final class LiquidacionTransferenciaRepositoryTest extends TestCase
{
    use LiquidacionTransferenciaTables;

    /**
     * @param  array<string, string>  $input
     * @param  list<int>  $numbers
     */
    #[DataProvider('searches')]
    public function test_the_search_finds(array $input, array $numbers): void
    {
        $this->liquidationDatabase();

        $this->assertSame($numbers, array_column($this->repository()->search(LiquidacionSearch::fromInput($input))['rows'], 'number'));
    }

    /**
     * @return array<string, array{array<string, string>, list<int>}>
     */
    public static function searches(): array
    {
        return [
            // La 15 tiene fila 101 y 301: solo sale la 101.
            'por fechas, las más nuevas primero' => [['fecha_inicial' => '2026-03-01', 'fecha_final' => '2026-03-31'], [16, 15, 14, 13, 12, 11, 10]],
            'por número exacto, de cualquier fecha' => [['numero' => '11', 'fecha_inicial' => '2030-01-01'], [11]],
            'por texto, de cualquier fecha' => [['texto' => 'recaudo ssf', 'fecha_inicial' => '2030-01-01'], [11]],
            'anuladas' => [['estado' => 'N'], [14]],
        ];
    }

    public function test_the_search_shows_the_payment_and_the_active_collection(): void
    {
        $this->liquidationDatabase();
        $rows = array_column($this->repository()->search(LiquidacionSearch::fromInput([]))['rows'], null, 'number');

        // La 12 y la 13 tienen un recaudo activo; el único de la 16 está anulado.
        $this->assertSame([10 => null, 11 => null, 12 => 1, 13 => 2, 16 => null], array_map(static fn (int $number): ?int => $rows[$number]['collection'], [10 => 10, 11 => 11, 12 => 12, 13 => 13, 16 => 16]));
        $this->assertSame(['CSF', 'SSF'], [$rows[10]['payment'], $rows[11]['payment']]);
    }

    public function test_it_reads_a_settlement_with_its_lines_and_names(): void
    {
        $this->liquidationDatabase();

        $settlement = $this->repository()->find(10);

        $this->assertSame([10, '892', 'DEPARTAMENTO DEL META', '1000.5', 'CSF', true], [$settlement->number, $settlement->thirdParty, $settlement->thirdPartyName, $settlement->total, $settlement->toArray()['payment'], $settlement->isAccounted()]);
        $this->assertSame(
            [['13', '16', 'ADMINISTRACION CENTRAL', '1.2.3', 'SOBRETASA', '600.25'], ['14', '16', 'ADMINISTRACION CENTRAL', '1.2.3', 'SOBRETASA', '400.25']],
            array_map(static fn ($line): array => [$line->income, $line->section, $line->sectionName, $line->source, $line->sourceName, $line->value], $settlement->lines),
        );
        $this->assertNull($this->repository()->find(99));
    }

    public function test_legacy_quirk_a_settlement_with_payment_0_shows_ssf_and_is_collected_in_a_bank(): void
    {
        $con = $this->liquidationDatabase();
        $con->query('UPDATE tesorecaudotransferencialiquidar SET medio_pago = 0 WHERE id_recaudo = 10');

        $settlement = $this->repository()->find(10);

        $this->assertSame(['SSF', false], [$settlement->toArray()['payment'], $settlement->isCollectedInMedium()]);
    }

    /**
     * Diferencia a propósito: antes tomaba el primer documento que empezaba igual.
     */
    public function test_fix_the_third_party_is_the_one_with_that_exact_document(): void
    {
        $con = $this->liquidationDatabase();
        $con->query("UPDATE tesorecaudotransferencialiquidar SET tercero = '89' WHERE id_recaudo = 10");

        $this->assertSame('', $this->repository()->find(10)->thirdPartyName);
    }

    public function test_the_neighbors_and_the_latest_skip_the_reversal_rows(): void
    {
        $this->liquidationDatabase();

        $this->assertSame(['previous' => 14, 'next' => 16], $this->repository()->neighbors(15));
        $this->assertSame(16, $this->repository()->latest());
    }
}
