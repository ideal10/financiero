<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Egreso;

use Modules\Tesoreria\Egreso\EgresoDetailRepository;
use Modules\Tesoreria\Egreso\EgresoRepository;
use Modules\Tesoreria\Egreso\EgresoSearch;
use PHPUnit\Framework\TestCase;

/**
 * Lo que leen Buscar y Ver.
 */
final class EgresoDetailRepositoryTest extends TestCase
{
    use DisbursementTables;

    public function test_the_search_lists_movement_201_newest_first_with_its_filters(): void
    {
        $con = $this->disbursementDatabase();
        $first = $this->create($con);
        $this->recorder($con)->annul($first, $this->guard($con), $this->audit());
        $second = $this->pay($con, 100, 0, 1000, ['tipo_pago' => 'caja', 'concepto' => 'SEGUNDO PAGO AL 10%']);
        $con->query("INSERT INTO tesoegresos (id_egreso, id_orden, fecha, vigencia, estado, tipo_mov, tercero, concepto, pago) VALUES (3, 1, '2025-05-01', '2025', 'S', '201', '777', 'SIN TERCERO', 'caja')");

        $all = $this->repository()->search(EgresoSearch::fromInput(['por_pagina' => '']));
        $this->assertSame(3, $all['total']);
        $this->assertSame([3, $second, $first], array_column($all['rows'], 'number'));
        $this->assertSame(['Activo', 'Activo', 'Anulado'], array_column($all['rows'], 'status_label'));
        $this->assertSame([false, true, false], array_column($all['rows'], 'is_partial'));
        $this->assertSame([94.0, 940.0], array_slice(array_column($all['rows'], 'value'), 1));

        $this->assertSame([$second], $this->numbers(['texto' => 'segundo', 'estado' => 'S']));
        $this->assertSame([$second], $this->numbers(['texto' => '10%']));
        $this->assertSame([$second, $first], $this->numbers(['texto' => 'ana']));
        $this->assertSame([$second, $first], $this->numbers(['fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-12-31']));
        // El número y la obligación buscan en todas las fechas.
        $this->assertSame([3], $this->numbers(['numero' => '3', 'fecha_inicial' => '2026-01-01', 'estado' => 'N']));
        $this->assertSame([3], $this->numbers(['orden' => '1', 'fecha_inicial' => '2026-01-01']));
        $this->assertSame([$first], $this->numbers(['documento' => '77']));
        $this->assertSame([$first], $this->numbers(['cuenta' => '111006']));
        $this->assertSame([3, $second], $this->numbers(['forma' => 'caja']));
        $this->assertSame([$second], $this->numbers(['valor' => '94']));
        $this->assertSame([$second], $this->numbers(['por_pagina' => '1', 'pagina' => '2']));

        $this->assertSame(
            ['S' => ['count' => 1, 'amount' => 94.0], 'N' => ['count' => 1, 'amount' => 940.0], 'R' => ['count' => 0, 'amount' => 0.0]],
            $this->repository()->statusTotals(EgresoSearch::fromInput(['texto' => 'ana', 'estado' => 'S'])),
        );
    }

    public function test_the_account_filter_lists_only_those_that_paid(): void
    {
        $con = $this->disbursementDatabase();
        $this->create($con);

        $accounts = $this->repository()->accounts();

        $this->assertSame(['111006'], array_column($accounts, 'code'));
        $this->assertNotSame('', $accounts[0]['name']);
    }

    public function test_a_disbursement_without_detail_paid_the_whole_order(): void
    {
        $con = $this->disbursementDatabase();
        $number = $this->create($con);
        $con->query('DELETE FROM tesoegresos_det');
        $con->query('DELETE FROM tesoegresos_retenciones');

        $egreso = $this->repository()->find($number)->toArray();

        $this->assertSame([600.0, 400.0], array_column($egreso['lines'], 'value'));
        $this->assertSame([40.0, 20.0], array_column($egreso['withholdings'], 'value'));
        $this->assertSame([false, 0.0], [$egreso['is_partial'], $egreso['order_balance']]);
    }

    public function test_ver_of_a_partial_payment_shows_what_it_paid_and_the_balance(): void
    {
        $con = $this->disbursementDatabase();
        $first = $this->pay($con, 300, 0, 1000);
        $second = $this->pay($con, 100, 100, 700);

        $egreso = $this->repository()->find($second)->toArray();

        $this->assertSame([[100.0, 6.0, 94.0], [100.0, 6.0, 94.0]], array_map(static fn (array $line): array => [$line['value'], $line['withheld'], $line['net']], $egreso['lines']));
        $this->assertSame([8.0, 4.0], array_column($egreso['withholdings'], 'value'));
        $this->assertSame([true, 1000.0, 500.0], [$egreso['is_partial'], $egreso['order_value'], $egreso['order_balance']]);
        $this->assertSame([[$first, 300.0, 282.0], [$second, 200.0, 188.0]], array_map(static fn (array $p): array => [$p['number'], $p['gross'], $p['net']], $egreso['order_payments']));
    }

    public function test_ver_reads_the_disbursement_its_order_its_budget_withholdings_and_voucher(): void
    {
        $con = $this->disbursementDatabase();
        $number = $this->create($con);

        $egreso = $this->repository()->find($number)->toArray();

        $this->assertSame('ANA PEREZ', $egreso['third_party_name']);
        $this->assertSame('Transferencia', $egreso['payment_label']);
        $this->assertSame(['account' => '111006', 'name' => 'AHORROS AGRARIO', 'number' => '678', 'type' => 'Ahorros'], $egreso['bank']);
        // La línea anulada de la orden no se paga.
        $this->assertSame([600.0, 400.0], array_column($egreso['lines'], 'value'));
        $this->assertSame([['2.1.01-1.2.1-16-1-CSF', ''], ['2.1.02-1.2.2-17-1-CSF', '']], array_map(static fn (array $line): array => [$line['code'], $line['project']], $egreso['lines']));
        $this->assertSame(['01', '02'], array_column($egreso['withholdings'], 'code'));
        $source = ['source' => '1.2.1', 'source_name' => 'INGRESOS CORRIENTES', 'value' => 20.0];
        $this->assertSame([['code' => '1.1.01-1.2.1-16-1-CSF', 'name' => 'ICA'] + $source, ['code' => '1.1.02-1.2.1-16-1-CSF', 'name' => 'ICA RURAL'] + $source], $egreso['budget_withholdings']);
        $this->assertSame(940.0, array_sum(array_column($egreso['entries'], 'debit')));
        $this->assertNull($egreso['reversal']);

        $this->recorder($con)->reverse($number, '2026-04-01', 'PAGO DOBLE AL BENEFICIARIO', $this->guard($con), $this->audit());
        $this->assertSame(['date' => '2026-04-01', 'concept' => 'PAGO DOBLE AL BENEFICIARIO'], $this->repository()->find($number)->toArray()['reversal']);
        $this->assertNull($this->repository()->find(99));

        // Con las partes que la entidad muestra en la ejecución de ingresos.
        $con->query('UPDATE ccpet_parametros_rubro SET vigencia = 0, medio_pago = 0');
        $con->query("INSERT INTO pptoretencionpago (cuenta, idrecibo, valor, vigencia, tipo, fuente, seccion_presupuestal, medio_pago, vigencia_gasto) VALUES ('1.1.01', {$number}, 5, '2026', 'egreso', '1.2.1', '16', 'CSF', '1')");
        $this->assertSame(['1.1.01-1.2.1-16'], array_column($this->repository()->find($number)->toArray()['budget_withholdings'], 'code'));
    }

    public function test_an_investment_line_shows_its_indicator_and_project(): void
    {
        $con = $this->disbursementDatabase();
        $number = $this->create($con);
        foreach ([
            "ALTER TABLE configbasica ADD COLUMN meta INT NOT NULL DEFAULT 0, ADD COLUMN area VARCHAR(1) NOT NULL DEFAULT 'S'",
            "ALTER TABLE cuentasccpet ADD COLUMN codigo_auxiliar VARCHAR(20), ADD COLUMN nombre_auxiliar VARCHAR(200), ADD COLUMN dependencia VARCHAR(5), ADD COLUMN tipo VARCHAR(1) DEFAULT 'C'",
            "ALTER TABLE cuentasingresosccpet ADD COLUMN codigo_auxiliar VARCHAR(20), ADD COLUMN nombre_auxiliar VARCHAR(200), ADD COLUMN dependencia VARCHAR(5), ADD COLUMN tipo VARCHAR(1) DEFAULT 'C'",
            'CREATE TABLE ccpproyectospresupuesto (codigo VARCHAR(50), nombre VARCHAR(200))',
            'CREATE TABLE plan_banco_proyectos (id INT, bpin VARCHAR(50), objeto VARCHAR(300))',
            "INSERT INTO plan_banco_proyectos VALUES (1, '2026000001', 'MEJORAR LA VIA')",
            'CREATE TABLE ccpetprogramas (codigo VARCHAR(4), codigo_subprograma VARCHAR(4))',
            "INSERT INTO ccpetprogramas VALUES ('4003', '1400')",
            'CREATE TABLE ccpet_vigenciadelgasto (codigo VARCHAR(10), nombre VARCHAR(100))',
            "CREATE TABLE pptoseccion_presupuestal (id INT, id_seccion_presupuestal VARCHAR(5), nombre VARCHAR(200), estado VARCHAR(1) DEFAULT 'S', vigencia INT)",
            'CREATE TABLE ccpetproductos (codigo_indicador VARCHAR(11), indicador_producto VARCHAR(300))',
            "UPDATE tesoordenpago_det SET bpim = '2026000001', indicador_producto = '4003017000', meta = '0' WHERE id_orden = 50 AND cuentap = '2.1.02'",
        ] as $sql) {
            $con->query($sql);
        }

        $line = $this->repository()->find($number)->toArray()['lines'][1];

        $this->assertSame(['40.03.017.000-2026000001-1.2.2-17-1-CSF', 'MEJORAR LA VIA', '2.1.02', 'MATERIALES'], [$line['code'], $line['project'], $line['account'], $line['name']]);

        // Sin programático la ejecución muestra todas las partes, sin formato.
        $con->query("UPDATE tesoordenpago_det SET indicador_producto = '' WHERE id_orden = 50 AND cuentap = '2.1.02'");
        $this->assertSame('-2026000001-1.2.2-17-1-CSF', $this->repository()->find($number)->toArray()['lines'][1]['code']);
    }

    public function test_neighbors_skip_numbers_that_do_not_exist(): void
    {
        $con = $this->disbursementDatabase();
        $con->query("INSERT INTO tesoegresos (id_egreso, id_orden, fecha, vigencia, estado, tipo_mov) VALUES (1, 1, '2026-01-01', '2026', 'S', '201'), (4, 1, '2026-01-01', '2026', 'S', '201'), (4, 1, '2026-01-01', '2026', 'R', '401')");

        $this->assertSame(['previous' => 1, 'next' => null], $this->repository()->neighbors(4));
        $this->assertSame(['previous' => 1, 'next' => 4], $this->repository()->neighbors(2));
    }

    /**
     * @param  array<string, string>  $filters
     * @return list<int>
     */
    private function numbers(array $filters): array
    {
        return array_column($this->repository()->search(EgresoSearch::fromInput($filters))['rows'], 'number');
    }

    private function repository(): EgresoDetailRepository
    {
        return new EgresoDetailRepository($this->throwawayConnection(), new EgresoRepository($this->throwawayConnection()));
    }
}
