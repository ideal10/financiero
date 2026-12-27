<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Obligacion;

use Modules\Tesoreria\Obligacion\ObligacionCatalog;
use Modules\Tesoreria\Obligacion\ObligacionSearch;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ObligacionRepositoryTest extends TestCase
{
    use ObligationTables;

    /**
     * @param  array<string, string>  $filters
     * @param  list<int>  $expected
     */
    #[DataProvider('searches')]
    public function test_busca(array $filters, array $expected): void
    {
        $con = $this->savedOrders();

        $found = $this->repository($con)->search(ObligacionSearch::fromInput($filters));

        $this->assertSame($expected, array_column($found['rows'], 'number'));
        $this->assertSame(count($expected), $found['total']);
    }

    /**
     * @return iterable<string, array{array<string, string>, list<int>}>
     */
    public static function searches(): iterable
    {
        $may = ['fecha_inicial' => '2026-05-01', 'fecha_final' => '2026-05-31'];
        yield 'todas, sin la reversión' => [[], [4, 3, 2, 1]];
        yield 'fechas' => [$may, [4]];
        yield 'el número ignora lo demás' => [['numero' => '1', 'estado' => 'N'] + $may, [1]];
        yield 'el nombre del tercero, en todas las fechas' => [['texto' => 'perez'] + $may, [3, 2, 1]];
        yield 'el tercero que ya no existe' => [['texto' => '999'], [4]];
        yield 'el comodín es literal' => [['texto' => '%'], []];
        yield 'el RP ignora las fechas' => [['rp' => '70'] + $may, [3, 2, 1]];
        yield 'el egreso ignora las fechas' => [['egreso' => '9'] + $may, [1]];
        yield 'valor' => [['valor' => '600'], [1]];
        yield 'neto' => [['valor' => '546'], [1]];
        yield 'estado' => [['estado' => 'N'], [3]];
        yield 'anticipos' => [['clase' => 'anticipo'], [2]];
        yield 'comisiones' => [['clase' => 'comision'], [3]];
        yield 'sin situación de fondos' => [['clase' => 'ssf'], [4]];
    }

    public function test_cada_fila_trae_el_neto_y_el_egreso_vigente(): void
    {
        $con = $this->savedOrders();

        $row = $this->repository($con)->search(new ObligacionSearch(number: 1))['rows'][0];

        $this->assertSame([546.0, '9', 'Pagada', 'ANA PEREZ'], [$row['net'], $row['payment'], $row['status_label'], $row['third_party_name']]);
    }

    public function test_los_totales_por_estado_y_los_vecinos(): void
    {
        $repository = $this->repository($this->savedOrders());

        $this->assertSame([
            'S' => ['count' => 1, 'amount' => 100.0],
            'A' => ['count' => 0, 'amount' => 0.0],
            'P' => ['count' => 1, 'amount' => 600.0],
            'N' => ['count' => 1, 'amount' => 50.0],
            'R' => ['count' => 1, 'amount' => 70.0],
        ], $repository->statusTotals(new ObligacionSearch()));
        $this->assertSame([['previous' => null, 'next' => 2], ['previous' => 3, 'next' => null]], [$repository->neighbors(1), $repository->neighbors(4)]);
    }

    public function test_lee_una_obligacion_con_sus_cuentas_retenciones_y_documentos(): void
    {
        $con = $this->obligationDatabase();
        $this->create($con, ['pago_anterior' => '100', 'retenciones' => '[{"id":"5","base":"","valor":""},{"id":"6","base":"","valor":"1"}]']);
        $con->query("INSERT INTO tesoegresos (id_egreso, id_orden, fecha, estado, valorpago) VALUES (8, 1, '2026-03-11', 'N', 5), (9, 1, '2026-03-12', 'S', 535)");
        // Como las guardaba la pantalla anterior.
        $con->query("UPDATE tesoordenpago_cuenta SET detalle_sectorial = ''");

        $order = $this->repository($con)->find(1);

        $this->assertNotNull($order);
        $this->assertSame([640.0, 100.0, 'Jane Doe', 'Pendiente de pago'], [$order->base, $order->paidBefore(), $order->createdBy, $order->statusLabel()]);
        $this->assertSame([['INVERSION', '5101', '2401'], ['HONORARIOS', '5103', '2403']], array_map(static fn (array $line): array => [$line['account_name'], $line['debit'], $line['credit']], $order->lines));
        $this->assertSame([['05', 64.0, false, false], ['06', 1.0, true, true]], array_map(static fn (array $row): array => [$row['code'], $row['value'], $row['on_vat'], $row['written']], $order->withholdings));
        $this->assertSame([['name' => 'Egreso', 'number' => 9, 'date' => '2026-03-12', 'value' => 535.0]], $order->documents);
        $this->assertNull($this->repository($con)->find(99));
    }

    public function test_una_pendiente_con_egresos_parciales_dice_cuanto_falta(): void
    {
        $con = $this->savedOrders();
        $con->query("INSERT INTO tesoegresos (id_egreso, id_orden, fecha, estado, valortotal, valorpago) VALUES (11, 4, '2026-05-02', 'S', 30, 30)");
        $con->query('INSERT INTO tesoegresos_det (id_egreso, id_orden_det, id_orden, valor_bruto, valor_neto) VALUES (11, 1, 4, 30, 30)');
        $repository = $this->repository($con);

        $rows = $repository->search(new ObligacionSearch(status: 'A'))['rows'];
        $this->assertSame([[4, 'Pago parcial', 70.0]], array_map(static fn (array $row): array => [$row['number'], $row['status_label'], $row['balance']], $rows));
        $this->assertSame([0, 1], [$repository->statusTotals(new ObligacionSearch())['S']['count'], $repository->statusTotals(new ObligacionSearch())['A']['count']]);
        $this->assertSame(['A', 70.0], [$repository->find(4)->status, $repository->find(4)->balance]);
        $this->assertSame('ya tiene pagos: tiene el egreso 11', $this->recorder($con)->lockReason($repository->find(4), $this->guard($con)));
    }

    public function test_avisa_de_los_embargos_del_tercero(): void
    {
        $con = $this->obligationDatabase();
        $con->query("INSERT INTO teso_notificacion_embargo (cedula, concepto, estado) VALUES ('900', 'JUZGADO 1', 'S'), ('900', 'LEVANTADO', 'N')");

        $this->assertSame(['Observaciones asociadas al tercero: JUZGADO 1'], $this->repository($con)->embargoNotices('900'));
    }

    public function test_el_catalogo_ofrece_los_rp_con_saldo_y_destino_de_compra(): void
    {
        $con = $this->obligationDatabase();
        $catalog = new ObligacionCatalog($this->throwawayConnection());
        $numbers = static fn (string $year, string $text): array => array_column($catalog->rps($year, $text)['data'], 'balance', 'number');

        $this->assertSame([70 => 1700.0], $numbers('2026', ''));
        $this->assertSame([70 => 1700.0], $numbers('2026', 'ana c-1'));
        $this->assertSame([], $numbers('2026', 'nadie'));
        $this->assertSame([], $numbers('2025', ''), 'sin destino de compra');

        $this->create($con, ['iva' => '0', 'rubros' => '[{"linea":1,"valor":900,"debito":"5101","credito":"2401"},{"linea":2,"valor":500}]']);
        $this->create($con, ['iva' => '0', 'retenciones' => '[]', 'rubros' => '[{"linea":3,"valor":300}]']);
        $this->assertSame([], $numbers('2026', ''), 'sin saldo');
    }

    public function test_el_catalogo_da_las_retenciones_activas_y_las_cuentas_auxiliares(): void
    {
        $con = $this->obligationDatabase();
        $con->query("UPDATE tesoretenciones SET estado = 'N' WHERE id = 5");
        $catalog = new ObligacionCatalog($this->throwawayConnection());

        $this->assertSame([['id' => '6', 'code' => '06', 'name' => 'RETEIVA', 'percentage' => 15.0, 'on_vat' => true]], $catalog->withholdings());
        $this->assertSame([['account' => '244502', 'name' => 'IVA DESCONTABLE']], $catalog->accounts('2445')['data'], 'la 2445 es de mayor');
        $this->assertSame(1, $catalog->accounts('descontable')['total']);
    }

    /**
     * La 1 pagada con el egreso 9, la 2 reversada (con su fila 401) y anticipo,
     * la 3 anulada y comisión, y la 4 sin situación de fondos, de un tercero borrado.
     */
    private function savedOrders(): mysqli
    {
        $con = $this->obligationDatabase();
        $con->query("INSERT INTO tesoordenpago (id_orden, fecha, vigencia, id_rp, tercero, conceptorden, valorpagar, valorretenciones, estado, anticipo, tipo_mov, medio_pago) VALUES
            (1, '2026-03-01', '2026', 70, '900', 'UNO', 600, 54, 'P', '', '201', 1),
            (2, '2026-03-02', '2026', 70, '900', 'DOS', 70, 0, 'R', 'S', '201', 1),
            (2, '2026-04-02', '2026', 70, '900', 'REVERSION', 70, 0, 'R', '', '401', 1),
            (3, '2026-04-01', '2026', 70, '900', 'TRES', 50, 0, 'N', '', '201', 1),
            (4, '2026-05-01', '2026', 71, '999', 'CUATRO', 100, 0, 'S', '', '201', 2)");
        $con->query("INSERT INTO tesoordenpago_comision (orden_id, comision) VALUES (1, 'N'), (3, 'S')");
        $con->query("INSERT INTO tesoegresos (id_egreso, id_orden, fecha, estado) VALUES (9, 1, '2026-03-05', 'S'), (10, 1, '2026-03-06', 'N')");

        return $con;
    }
}
