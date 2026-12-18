<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\NotaBancaria;

use App\Pdf\Signatory;
use Modules\Tesoreria\NotaBancaria\NotaBancariaSearch;
use PHPUnit\Framework\TestCase;

/**
 * Buscar and Ver read what teso-buscanotasbancarias_new.php and
 * teso-editanotasbancarias_new.php showed.
 */
final class NotaBancariaRepositoryTest extends TestCase
{
    use BankNoteTables;

    public function test_the_search_lists_every_state_newest_first_with_the_sum_of_the_lines(): void
    {
        $con = $this->bankNoteDatabase();
        $first = $this->create($con);
        $this->recorder($con)->annul($first, 'NOTA DUPLICADA EN EL EXTRACTO', '2026-03-11', $this->guard($con), $this->audit(), 'jdoe');
        $this->create($con, ['concepto' => 'SEGUNDA NOTA', 'fecha' => '2026-05-02']);
        $con->query("INSERT INTO tesonotasbancarias_cab (id_comp, fecha, vigencia, estado, concepto, tipo_mov) VALUES (3, '2025-05-01', '2025', 'R', 'REVERSADA SIN LINEAS', '201')");

        $all = $this->repository()->search(NotaBancariaSearch::fromInput([]));
        $this->assertSame(3, $all['total']);
        $this->assertSame([3, 2, 1], array_column($all['rows'], 'number'));
        $this->assertSame([0.0, 1250.5, 1250.5], array_column($all['rows'], 'value'));
        $this->assertSame(['Reversada', 'Activa', 'Anulada'], array_column($all['rows'], 'status_label'));

        $this->assertSame([2], $this->numbers(['texto' => 'segunda']));
        $this->assertSame([1], $this->numbers(['numero' => '1']));
        $this->assertSame([1], $this->numbers(['estado' => 'N']));
        $this->assertSame([2, 1], $this->numbers(['fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-12-31']));
        $this->assertSame([2], $this->numbers(['por_pagina' => '1', 'pagina' => '2']));
    }

    public function test_a_repeated_number_is_listed_once_per_row_and_ver_shows_its_latest(): void
    {
        $con = $this->bankNoteDatabase();
        $con->query("INSERT INTO tesonotasbancarias_cab (id_comp, fecha, vigencia, estado, concepto, tipo_mov) VALUES (4, '2022-09-30', '2022', 'N', 'PRIMERA', '201'), (4, '2022-09-30', '2022', 'S', 'SEGUNDA', '201')");

        $this->assertSame([4, 4], $this->numbers([]));
        $this->assertSame('SEGUNDA', $this->repository()->find(4)?->concept);
    }

    public function test_ver_reads_the_note_its_lines_annulment_and_voucher(): void
    {
        $con = $this->bankNoteDatabase();
        $number = $this->create($con);
        $this->recorder($con)->annul($number, 'NOTA DUPLICADA EN EL EXTRACTO', '2026-03-11', $this->guard($con), $this->audit(), 'jdoe');

        $note = $this->repository()->find($number)->toArray();

        $this->assertSame(['N', 'Anulada', '101', 'jdoe', 1250.5], [$note['status'], $note['status_label'], $note['movement_type'], $note['created_by'], $note['total']]);
        $this->assertSame(
            ['cost_center' => '01', 'cost_center_name' => 'ADMINISTRACION', 'document' => 'EXT-2', 'bank_account' => '678', 'bank' => '801', 'bank_name' => 'BANCO POPULAR', 'charge' => '04', 'charge_type' => 'I', 'charge_name' => 'INTERESES', 'value' => 250.5],
            $note['lines'][1],
        );
        $this->assertSame(['date' => '2026-03-11', 'reason' => 'NOTA DUPLICADA EN EL EXTRACTO', 'user' => 'jdoe'], $note['annulment']);
        $this->assertSame(['111005', '5105', '111006', '4805'], array_column($note['entries'], 'account'));
        $this->assertSame('GMF', $note['entries'][1]['name']);
        $this->assertSame([1250.5, 1250.5], [$note['debit_total'], $note['credit_total']]);
        $this->assertNull($this->repository()->find(99));
    }

    public function test_neighbors_and_signers(): void
    {
        $con = $this->bankNoteDatabase();
        $con->query("INSERT INTO tesonotasbancarias_cab (id_comp, fecha, vigencia, estado, concepto, tipo_mov) VALUES (1, '2026-01-01', '2026', 'S', 'A', '201'), (4, '2026-01-01', '2026', 'S', 'B', '201')");
        $con->query("INSERT INTO pptofirmas (id_comprobante, id_cargo, vigencia) VALUES ('20', '0', '2026'), ('20', '7', '2026'), ('20', '7', '2025')");
        $con->query("INSERT INTO planestructura_terceros VALUES ('7', '801', 'S')");
        $con->query("INSERT INTO planaccargos VALUES ('7', 'TESORERO')");

        $this->assertSame(['previous' => 1, 'next' => null], $this->repository()->neighbors(4));
        $this->assertSame(['previous' => 1, 'next' => 4], $this->repository()->neighbors(2));
        $this->assertSame([['', 'Beneficiario'], ['BANCO POPULAR', 'TESORERO']], array_map(fn (Signatory $s): array => [$s->name, $s->position], $this->repository()->signatories('2026')));
        $this->assertSame('Jane Doe', $this->repository()->userName('jdoe'));
    }

    /**
     * @param  array<string, string>  $filters
     * @return list<int>
     */
    private function numbers(array $filters): array
    {
        return array_column($this->repository()->search(NotaBancariaSearch::fromInput($filters))['rows'], 'number');
    }
}
