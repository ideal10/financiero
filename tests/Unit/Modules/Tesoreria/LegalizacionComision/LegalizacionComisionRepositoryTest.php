<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\LegalizacionComision;

use Modules\Tesoreria\LegalizacionComision\LegalizacionComisionRepository;
use Modules\Tesoreria\LegalizacionComision\LegalizacionComisionSearch;
use PHPUnit\Framework\TestCase;

/**
 * Lo que leen Buscar, Ver, el PDF y el Excel.
 */
final class LegalizacionComisionRepositoryTest extends TestCase
{
    use SettlementTables;

    private LegalizacionComisionRepository $repository;

    /**
     * La 1, de la obligación 10 en marzo, anulada; la 2, otra vez de la 10, en
     * abril; la 3, de la 12 en mayo.
     */
    protected function setUp(): void
    {
        $con = $this->settlementDatabase();
        $recorder = $this->recorder($con);
        $recorder->create($this->settlement($con), $this->guard($con), $this->audit(), [['name' => 'Factura', 'path' => 'a.pdf']]);
        $recorder->annul(1, $this->guard($con), $this->audit());
        $recorder->create($this->settlement($con, ['fecha' => '2026-04-10', 'detalle' => 'Al 100%', 'gastos' => '[{"tercero":"900","concepto":"01","valor":850}]']), $this->guard($con), $this->audit());
        $recorder->create($this->settlement($con, ['fecha' => '2026-05-10', 'obligacion' => '12', 'gastos' => '[{"tercero":"9001234567","concepto":"02","valor":300}]']), $this->guard($con), $this->audit());
        // La reversión de la obligación tiene su mismo número: no la repite.
        $con->query("INSERT INTO tesoordenpago VALUES (12, '2026-06-01', '2026', 5, '900', 'REVERSION', 300, 0, 'R', '401')");
        $this->repository = new LegalizacionComisionRepository($this->throwawayConnection());
    }

    public function test_it_lists_them_newest_first(): void
    {
        $result = $this->repository->search(new LegalizacionComisionSearch());

        $this->assertSame(3, $result['total']);
        $this->assertSame([3, 2, 1], array_column($result['rows'], 'number'));
        $this->assertSame(
            ['number' => 1, 'date' => '2026-03-10', 'obligation' => '10', 'third_party' => '900', 'third_party_name' => 'ANA PEREZ', 'settleable' => 900.0, 'value' => 600.5, 'detail' => 'Comisión a Bogotá', 'attachments' => 1, 'status' => 'N'],
            $result['rows'][2],
        );
        $this->assertSame([2], array_column($this->repository->search(new LegalizacionComisionSearch(page: 2, perPage: 1))['rows'], 'number'));
        $this->assertSame(['S' => ['count' => 2, 'amount' => 1150.0], 'N' => ['count' => 1, 'amount' => 600.5]], $this->repository->statusTotals(new LegalizacionComisionSearch()));
        $this->assertSame([['code' => '01', 'name' => 'VIATICOS'], ['code' => '02', 'name' => 'TRANSPORTE']], $this->repository->usedConcepts());
    }

    public function test_each_filter(): void
    {
        $march = ['fecha_inicial' => '2026-03-01', 'fecha_final' => '2026-03-31'];
        foreach ([
            [$march, [1]],
            [['estado' => 'S'], [3, 2]],
            [['numero' => '2', 'estado' => 'N'] + $march, [2]],
            [['obligacion' => '10'] + $march, [2, 1]],
            [['texto' => '100%'] + $march, [2]],
            [['texto' => 'ana pe'] + $march, [3, 2, 1]],
            [['texto' => 'hotel'], [3, 1]],
            [['texto' => '9001234567'], [3, 1]],
            [['valor' => '600.50'], [1]],
            [['concepto' => '02'], [3, 1]],
            [['concepto' => '01'] + $march, [1]],
        ] as [$input, $numbers]) {
            $this->assertSame($numbers, array_column($this->repository->search(LegalizacionComisionSearch::fromInput($input))['rows'], 'number'), json_encode($input));
        }
    }

    public function test_it_reads_one_with_everything(): void
    {
        $settlement = $this->repository->find(2);

        $this->assertNotNull($settlement);
        $this->assertSame(['VIATICOS COMISION BOGOTA', '2026-02-01', 'ANA PEREZ', 900.0, 0.0, 850.0, 50.0], [$settlement->purpose, $settlement->obligationDate, $settlement->thirdPartyName, $settlement->net, $settlement->refunded, $settlement->value, $settlement->pending()]);
        $this->assertSame([['third_party' => '900', 'third_party_name' => 'ANA PEREZ', 'concept' => '01', 'concept_name' => 'VIATICOS', 'account' => '511101', 'value' => 850.0]], $settlement->expenses);
        $this->assertSame([850.0, 850.0], [$settlement->debitTotal(), $settlement->creditTotal()]);
        $this->assertSame('ANULADA', $this->repository->find(3)?->purpose);
        $this->assertSame([['id' => 1, 'name' => 'Factura', 'path' => 'a.pdf']], $this->repository->find(1)?->attachments);
        $this->assertArrayNotHasKey('attachments', $settlement->toArray());
        $this->assertNull($this->repository->find(9));
        $this->assertSame(['previous' => 1, 'next' => 3], $this->repository->neighbors(2));
        $this->assertSame(['previous' => null, 'next' => 2], $this->repository->neighbors(1));
        $this->assertSame('jdoe', $this->repository->createdBy(2));
        $this->assertSame('', $this->repository->createdBy(9));
    }

    /**
     * Cada entidad tiene `terceros` con la collation que traía: comparar su documento
     * con un CAST fallaba ("Illegal mix of collations") y Ver respondía un error 500.
     */
    public function test_it_reads_and_searches_whatever_the_collation_of_the_third_parties(): void
    {
        $this->throwawayConnection()->statement('ALTER TABLE terceros CONVERT TO CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish2_ci');

        $this->assertSame(['ANA PEREZ', 'HOTEL CENTRAL'], array_column($this->repository->find(1)->expenses ?? [], 'third_party_name'));
        $this->assertSame([3, 1], array_column($this->repository->search(LegalizacionComisionSearch::fromInput(['texto' => 'hotel']))['rows'], 'number'));
    }

    /**
     * Hasta diciembre de 2026 la devolución no restaba lo legalizado: las viejas
     * pueden sumar más de lo pagado, y se avisa.
     */
    public function test_an_old_refund_can_exceed_what_was_paid(): void
    {
        $this->throwawayConnection()->table('teso_devolucion_comision')->insert(['fecha' => '2026-05-01', 'cod_obligacion' => 10, 'valor_obligacion' => 900, 'valor_devolucion' => 100, 'cuenta_bancaria' => '', 'cuenta_contable' => '', 'detalle' => '', 'estado' => 'S']);

        $this->assertSame(-50.0, $this->repository->find(2)?->pending());
        $this->assertSame(0.0, $this->repository->find(1)?->pending());
    }
}
