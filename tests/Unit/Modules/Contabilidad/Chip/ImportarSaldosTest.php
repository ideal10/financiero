<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Chip;

use Modules\Contabilidad\Chip\ImportarSaldos\SaldosTrimestre;
use Modules\Contabilidad\Chip\InvalidChip;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\TestCase;

final class ImportarSaldosTest extends TestCase
{
    use TablasCatalogosChip;

    public function test_it_stores_every_row_under_the_heading_and_one_empty_row_more(): void
    {
        $file = SaldosTrimestre::read($this->book([
            ['INFORME'],
            ['CODIGO', 'NOMBRE', '', '', '', 'SALDO'],
            ['1.1.05', 'CAJA', '', '', '', '2550,5'],
            [],
            ['2', 'PASIVOS', '', '', '', 100],
        ]));

        $this->assertSame([
            ['cuenta' => '1105', 'nommbre' => 'CAJA', 'saldofinal' => '2550.5'],
            ['cuenta' => '', 'nommbre' => '', 'saldofinal' => ''],
            ['cuenta' => '2', 'nommbre' => 'PASIVOS', 'saldofinal' => '100'],
            ['cuenta' => '', 'nommbre' => '', 'saldofinal' => ''],
        ], $file->rows);
    }

    public function test_the_heading_is_not_looked_for_in_the_first_row(): void
    {
        $this->expectException(InvalidChip::class);

        SaldosTrimestre::read($this->book([['CODIGO'], ['1', 'ACTIVOS']]));
    }

    public function test_a_heading_without_accounts_is_refused(): void
    {
        $this->expectException(InvalidChip::class);

        SaldosTrimestre::read($this->book([[''], ['CODIGO']]));
    }

    public function test_a_formula_is_refused(): void
    {
        $this->expectExceptionMessage('F3 tiene una fórmula');

        SaldosTrimestre::read($this->book([[''], ['CODIGO'], ['1', 'ACTIVOS', '', '', '', '=1+1']]));
    }

    public function test_it_replaces_only_the_chosen_quarter_and_lists_it(): void
    {
        $con = $this->chipDatabase();
        $con->query("INSERT INTO cuentasaldos VALUES ('1', 'Antes', '1', 2026, 1, 4), ('9', 'Otro', '9', 2025, 4, 9)");
        $balances = new SaldosTrimestre($this->throwawayConnection());

        $result = $balances->replace(2026, 1, SaldosTrimestre::read($this->book([[''], ['CODIGO'], ['1', 'DEPÓSITOS', '', '', '', '1234567,5']])), 'saldos.xlsx', $this->auditContext());

        $this->assertSame(['previous' => 1, 'inserted' => 2, 'rejected' => []], $result);
        $this->assertSame(['9|9|9', '1|1234567.5|10', '||11'], $this->dump($con, 'SELECT cuenta, saldofinal, id FROM cuentasaldos ORDER BY id'));
        $this->assertSame([
            ['code' => '', 'name' => '', 'balance' => '0,00'],
            ['code' => '1', 'name' => 'DEPÓSITOS', 'balance' => '1.234.567,50'],
        ], $balances->of(2026, 1));
        $this->assertStringContainsString('Trimestre|Enero - Marzo', $this->lastAudit($con));
    }

    /**
     * @param  list<list<mixed>>  $rows
     */
    private function book(array $rows): Spreadsheet
    {
        $book = new Spreadsheet();
        foreach ($rows as $i => $row) {
            foreach ($row as $j => $value) {
                if ($value !== '') {
                    $book->getActiveSheet()->setCellValue([$j + 1, $i + 1], $value);
                }
            }
        }

        return $book;
    }
}
