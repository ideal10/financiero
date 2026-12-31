<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Informe;

use Modules\Tesoreria\Informe\ConsultaInforme;
use Modules\Tesoreria\Informe\InformeTesoreria;
use Modules\Tesoreria\Informe\ResultadoInforme;
use Modules\Tesoreria\Informe\TablaInforme;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Tesoreria\DeclaracionIca\DeclaracionIcaTables;

final class ActividadIcaReaderTest extends TestCase
{
    use DeclaracionIcaTables;

    protected function setUp(): void
    {
        $this->icaDatabase();
    }

    public function test_every_tab_adds_up_what_the_receipts_do(): void
    {
        $tables = $this->tables();

        // El 40 cuenta: el dinero entró, aunque la declaración esté anulada. El 22 está anulado y el 50 es de otro recaudo.
        $this->assertSame([10, 20, 30, 40, 21], array_column(array_column($tables['recibos']->groups[0]['rows'], 'cells'), 0));
        foreach ($tables as $key => $table) {
            $this->assertSame(1320.0, $key === 'completo' ? $table->totals[0] : array_slice($table->totals, -1)[0], $key);
        }
        $this->assertSame('/tesoreria/informes/informe-ica-actividad/declaraciones/ver/1', $tables['recibos']->groups[0]['rows'][0]['path']);
        $this->assertFalse($tables['completo']->hasPdf);
    }

    public function test_each_installment_takes_its_part_of_the_declaration(): void
    {
        $rows = array_column(array_column($this->tables()['completo']->groups[0]['rows'], 'cells'), null, 0);

        // Recibido, industria, avisos y sanciones: antes, 300, 240, 30 y 30 en cada recibo.
        foreach ([20, 21] as $receipt) {
            $this->assertSame([100.0, 80.0, 10.0, 10.0], [$rows[$receipt][10], $rows[$receipt][11], $rows[$receipt][12], $rows[$receipt][16]]);
        }
        // El descuento salía con su porcentaje y dos veces: 190.
        $this->assertSame([60.0, 50.0, 90.0], [$rows[10][14], $rows[10][15], $rows[10][18]]);
        $this->assertSame(['Nit', '900', 'TIENDA <b>UNO</b>', 'CARRERA 9', '310', '0111 - 4711'], array_slice($rows[10], 4, 6));
    }

    public function test_what_was_received_is_split_by_the_tax_of_each_activity(): void
    {
        $table = $this->tables()['actividades'];

        $this->assertEquals([
            ['0111', 'Cultivo de cereales', 1, 30000, 300, 333.33],
            // 600 de 900 en la 1, los dos recibos de la 2, la 3 (sin impuesto: va por su ingreso) y la 4.
            ['4711', 'Comercio al por menor', 5, 60000 + 32000 + 10000 + 14000, 600 + 160 + 0 + 70, 666.67 + 200 + 50 + 70],
        ], array_column($table->groups[0]['rows'], 'cells'));
    }

    /** Lo que se pagó de más no es de ninguna actividad ni de la declaración. */
    public function test_the_excess_paid_is_left_out(): void
    {
        $this->con->query("UPDATE tesoreciboscaja SET valor = valor + 50, ajuste_tipo = 'mayor', ajuste_valor = 50 WHERE id_recibos = 10");

        $this->assertSame([1320.0], $this->tables()['recibos']->totals);
    }

    public function test_the_receipts_can_be_filtered(): void
    {
        $receipts = fn (array $filters): array => array_column(array_column($this->tables($filters)['recibos']->groups[0]['rows'], 'cells'), 0);

        $this->assertSame([10], $receipts(['concepto' => '0111']));
        $this->assertSame(['0111'], array_column(array_column($this->tables(['concepto' => '0111'])['actividades']->groups[0]['rows'], 'cells'), 0));
        $this->assertSame([20, 30, 21], $receipts(['tercero' => '901']));
        $this->assertSame([20, 30, 21], $receipts(['texto' => 'diaz']));
        $this->assertSame([10, 20], $receipts(['fecha_final' => '2026-02-28']));
        $this->assertSame([], $receipts(['concepto' => "' OR 1=1 -- "]));
    }

    public function test_a_receipt_without_declared_values_nor_activities_is_not_lost(): void
    {
        $this->con->query("INSERT INTO tesoreciboscaja (id_recibos, id_recaudo, fecha, valor, tipo, estado) VALUES (60, 6, '2026-05-01', 80, '2', 'S')");
        $tables = $this->tables(['fecha_inicial' => '2026-05-01']);

        $this->assertSame([80.0], $tables['recibos']->totals);
        $this->assertSame('Sin actividad', $tables['actividades']->groups[0]['rows'][0]['cells'][0]);
        $this->assertSame('Sin año', $tables['anios']->groups[0]['rows'][0]['cells'][0]);
    }

    /**
     * @param  array<string, string>  $filters
     * @return array<string, TablaInforme>
     */
    private function tables(array $filters = []): array
    {
        $request = ConsultaInforme::fromInput(InformeTesoreria::ActividadIca, $filters + ['fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-12-31']);

        return array_column(ResultadoInforme::read($this->throwawayConnection(), $this->con, InformeTesoreria::ActividadIca, $request)->tables, null, 'key');
    }
}
