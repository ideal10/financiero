<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\NotaBancaria;

use App\Pdf\Signatory;
use Modules\Tesoreria\NotaBancaria\NotaBancariaSearch;
use mysqli;
use PHPUnit\Framework\TestCase;

final class NotaBancariaRepositoryTest extends TestCase
{
    use BankNoteTables;

    public function test_la_busqueda_trae_todos_los_estados_de_la_mas_nueva_a_la_mas_vieja_con_lo_que_suma_cada_una(): void
    {
        $con = $this->bankNoteDatabase();
        $first = $this->create($con);
        $this->recorder($con)->annul($first, 'NOTA DUPLICADA EN EL EXTRACTO', '2026-03-11', $this->guard($con), $this->audit(), 'jdoe');
        $this->create($con, ['concepto' => 'SEGUNDA NOTA', 'fecha' => '2026-05-02', 'lineas' => json_encode([['centro_costo' => '01', 'documento' => 'EXT-7', 'cuenta_bancaria' => '678', 'gasto' => '04', 'valor' => '80']])]);
        $con->query("INSERT INTO tesonotasbancarias_cab (id_comp, fecha, vigencia, estado, concepto, tipo_mov) VALUES (3, '2025-05-01', '2025', 'R', 'REVERSADA SIN LINEAS', '201'), (4, '2015-05-01', '2015', '', 'SIN ESTADO', '201')");

        $all = $this->repository($con)->search(NotaBancariaSearch::fromInput([]));
        $this->assertSame(4, $all['total']);
        $this->assertSame([4, 3, 2, 1], array_column($all['rows'], 'number'));
        $this->assertSame([0.0, 0.0, 80.0, 1250.5], array_column($all['rows'], 'value'));
        $this->assertSame(['Anulada', 'Reversada', 'Activa', 'Anulada'], array_column($all['rows'], 'status_label'));
        $this->assertSame(['EXT-1, EXT-2', '123-45, 678', '01 - GRAVAMEN, 04 - INTERESES'], [$all['rows'][3]['documents'], $all['rows'][3]['accounts'], $all['rows'][3]['charges']]);
        $this->assertSame(
            ['S' => ['count' => 1, 'amount' => 80.0], 'N' => ['count' => 2, 'amount' => 1250.5], 'R' => ['count' => 1, 'amount' => 0.0]],
            $this->repository($con)->statusTotals(NotaBancariaSearch::fromInput(['estado' => 'S'])),
        );

        foreach ([
            [['texto' => 'segunda'], [2]],
            [['texto' => 'ext-2'], [1]],
            [['texto' => 'agrario'], [1]],
            [['texto' => '%'], []],
            [['numero' => '1', 'estado' => 'S', 'fecha_inicial' => '2026-05-01'], [1]],
            [['estado' => 'N'], [4, 1]],
            [['fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-12-31'], [2, 1]],
            [['fecha_inicial' => '2026-04-01'], [2]],
            [['fecha_inicial' => '2026-04-01', 'texto' => 'gmf'], [1]],
            [['valor' => '1,250.50'], [1]],
            [['cuenta' => '123-45'], [1]],
            [['gasto' => '04'], [2, 1]],
            [['por_pagina' => '25', 'pagina' => '2'], []],
        ] as [$filters, $expected]) {
            $this->assertSame($expected, $this->numbers($con, $filters), json_encode($filters));
        }
    }

    public function test_un_numero_repetido_sale_una_vez_con_su_ultima_fila_como_en_ver(): void
    {
        $con = $this->bankNoteDatabase();
        $con->query("INSERT INTO tesonotasbancarias_cab (id_comp, fecha, vigencia, estado, concepto, tipo_mov) VALUES (4, '2022-09-30', '2022', 'N', 'PRIMERA', '201'), (4, '2022-09-30', '2022', 'S', 'SEGUNDA', '201')");

        $this->assertSame(['SEGUNDA'], array_column($this->repository($con)->search(NotaBancariaSearch::fromInput([]))['rows'], 'concept'));
        $this->assertSame('SEGUNDA', $this->repository($con)->find(4)?->concept);
    }

    public function test_ver_lee_la_nota_sus_lineas_su_presupuesto_su_anulacion_y_su_comprobante(): void
    {
        $con = $this->bankNoteDatabase();
        $number = $this->create($con);
        $this->assertNull($this->repository($con)->find($number)->toArray()['annulment']);
        $this->recorder($con)->annul($number, 'NOTA DUPLICADA EN EL EXTRACTO', '2026-03-11', $this->guard($con), $this->audit(), 'jdoe');

        $detail = $this->repository($con)->find($number);
        $note = $detail->toArray();

        $this->assertSame('Jane Doe', $detail->createdBy);
        $this->assertSame(['N', 'Anulada', 1250.5, 1000.0, 250.5], [$note['status'], $note['status_label'], $note['total'], $note['expenses'], $note['incomes']]);
        $this->assertSame(
            ['cost_center' => '01', 'cost_center_name' => 'ADMINISTRACION', 'document' => 'EXT-2', 'bank_account' => '678', 'account' => '111006', 'bank' => '801', 'bank_name' => 'BANCO POPULAR', 'charge' => '04', 'charge_type' => 'I', 'charge_name' => 'INTERESES', 'value' => 250.5],
            $note['lines'][1],
        );
        $this->assertSame(['date' => '2026-03-11', 'reason' => 'NOTA DUPLICADA EN EL EXTRACTO', 'user' => 'Jane Doe'], $note['annulment']);
        $this->assertSame(['111005', '5105', '111006', '4805'], array_column($note['accounting_entries'], 'account'));
        $this->assertSame([1250.5, 1250.5], [$note['debit_total'], $note['credit_total']]);
        $this->assertSame([['account' => '1.2.05.03', 'source' => '1.3.2.2.03', 'section' => '16', 'medium' => 'CSF', 'expenseValidity' => '1', 'value' => 250.5]], $detail->budget);
        $this->assertNull($this->repository($con)->find(99));
    }

    public function test_vecinos_filtros_y_firmantes_anteriores(): void
    {
        $con = $this->bankNoteDatabase();
        $con->query("INSERT INTO tesonotasbancarias_cab (id_comp, fecha, vigencia, estado, concepto, tipo_mov) VALUES (1, '2026-01-01', '2026', 'S', 'A', '201'), (4, '2026-01-01', '2026', 'S', 'B', '201')");
        $con->query("INSERT INTO tesonotasbancarias_det (id_notabancab, docban, cc, ncuentaban, tercero, gastoban, valor, estado, tipo_mov) VALUES (1, 'X', '01', '678', '801', '01', 5, 'S', '201'), (4, 'X', '01', '678', '801', '01', 5, 'S', '201')");
        $con->query("INSERT INTO pptofirmas (id_comprobante, id_cargo, vigencia) VALUES ('20', '0', '2026'), ('20', '7', '2026'), ('20', '7', '2025')");
        $con->query("INSERT INTO planestructura_terceros VALUES ('7', '801', 'S')");
        $con->query("INSERT INTO planaccargos VALUES ('7', 'TESORERO')");
        $repository = $this->repository($con);

        $this->assertSame(['previous' => 1, 'next' => null], $repository->neighbors(4));
        $this->assertSame(['previous' => 1, 'next' => 4], $repository->neighbors(2));
        $this->assertSame([['code' => '678', 'name' => 'BANCO POPULAR']], $repository->accounts());
        $this->assertSame(['01', '03', '04'], array_column($repository->charges(), 'code'));
        $this->assertSame([['', 'Beneficiario'], ['BANCO POPULAR', 'TESORERO']], array_map(static fn (Signatory $s): array => [$s->name, $s->position], $repository->formerSignatories('2026')));
        $this->assertSame([], $repository->formerSignatories('2024'));
    }

    /**
     * @param  array<string, string>  $filters
     * @return list<int>
     */
    private function numbers(mysqli $con, array $filters): array
    {
        return array_column($this->repository($con)->search(NotaBancariaSearch::fromInput($filters))['rows'], 'number');
    }
}
