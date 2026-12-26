<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CierreCaja;

use Modules\Tesoreria\CierreCaja\CierreCajaSearch;
use Modules\Tesoreria\CierreCaja\RecaudoDiaReader;
use mysqli;
use PHPUnit\Framework\TestCase;

final class CierreCajaRepositoryTest extends TestCase
{
    use ClosingTables;

    public function test_each_filter(): void
    {
        $con = $this->savedClosings();

        $this->assertFound([2, 3, 1], []);
        $this->assertFound([1], ['numero' => '1', 'texto' => 'nada', 'estado' => 'S', 'fecha_inicial' => '2030-01-01']);
        $this->assertFound([3], ['texto' => 'faltante', 'fecha_inicial' => '2030-01-01']);
        $this->assertFound([2, 3, 1], ['texto' => 'peña']);
        $this->assertFound([3, 1], ['texto' => 'PREDIAL']);
        $this->assertFound([], ['texto' => '%']);
        $this->assertFound([2], ['valor' => '60']);
        $this->assertFound([3], ['conteo' => '1']);
        $this->assertFound([2, 1], ['conteo' => '0']);
        $this->assertFound([1], ['estado' => 'N']);
        $this->assertFound([2], ['fecha_inicial' => '2026-03-11']);
        $this->assertFound([3, 1], ['fecha_final' => '2026-03-10']);
        $this->assertSame(['S' => ['count' => 2, 'amount' => 2460.0], 'N' => ['count' => 1, 'amount' => 2400.0]], $this->repository()->statusTotals(CierreCajaSearch::fromInput(['estado' => 'N'])));
        $this->assertSame(['previous' => 1, 'next' => 3], $this->repository()->neighbors(2));
        $this->assertSame(['previous' => null, 'next' => 2], $this->repository()->neighbors(1));
        $this->assertNotNull($con);
    }

    public function test_it_finds_one_with_its_incomes(): void
    {
        $con = $this->savedClosings();
        $closing = $this->repository()->find(3);

        $this->assertNotNull($closing);
        $this->assertSame([self::DAY, 'Cerrado', 'PEÑA, ANA', 'Faltante', 2200.0, 2400.0, -200.0, 2400.0], [
            $closing->date, $closing->statusLabel(), $closing->user, $closing->observation, $closing->counted(), $closing->collected, $closing->difference(), $closing->incomesTotal(),
        ]);
        $this->assertNull($this->repository()->find(99));

        $reader = new RecaudoDiaReader($con);
        $this->assertFalse($closing->isOutdatedBy($reader->read(self::DAY)));
        $con->query("UPDATE tesoreciboscaja SET estado = 'N' WHERE id_recibos = 12");
        $this->assertTrue($closing->isOutdatedBy($reader->read(self::DAY)));
    }

    public function test_the_migration_numbers_the_old_ones_by_day_and_links_their_detail(): void
    {
        $con = $this->closingDatabase(migrate: false);
        $con->query("INSERT INTO tesocierrecaja (fecha, fechacierre, vigencia, totrecaudo, estado) VALUES ('2026-02-02', '2026-02-02', '2026', 20, 'S'), ('2026-02-05', '2026-02-01', '2026', 10, 'S')");
        $con->query("INSERT INTO tesocierrecajadetalle VALUES ('2026-02-01', '15', 'A', 10), ('2026-02-02', '15', 'A', 20), ('2026-01-15', '15', 'SIN CIERRE', 5)");
        $this->migrate($con);
        $this->migrate($con);

        $this->assertSame([['1', '2026-02-01', '2026-02-01'], ['2', '2026-02-02', '2026-02-02']], $this->rows($con, 'SELECT id_cierre, fechacierre, dia_cerrado FROM tesocierrecaja ORDER BY id_cierre'));
        $this->assertSame([['0', '5'], ['1', '10'], ['2', '20']], $this->rows($con, 'SELECT id_cierre, valor FROM tesocierrecajadetalle ORDER BY id_cierre'));
        $this->assertSame('', $this->repository()->find(1)?->user);
    }

    /** El 1, anulado; el 2, del día siguiente; y el 3, con faltante. */
    private function savedClosings(): mysqli
    {
        $con = $this->closingDatabase();
        $recorder = $this->recorder($con);
        $recorder->annul($recorder->create($this->closing(), '123', $this->context()), $this->context());
        $recorder->create($this->closing(['fecha' => '2026-03-11', 'billetes' => '60', 'monedas' => '0', 'cheques' => '0', 'consignaciones' => '0', 'recaudo_visto' => '60']), '123', $this->context());
        $recorder->create($this->closing(['billetes' => '1000', 'observacion' => 'Faltante']), '123', $this->context());

        return $con;
    }

    /**
     * @param  list<int>  $numbers
     * @param  array<string, string>  $input
     */
    private function assertFound(array $numbers, array $input): void
    {
        $this->assertSame($numbers, array_column($this->repository()->search(CierreCajaSearch::fromInput($input))['rows'], 'number'), (string) json_encode($input));
    }
}
