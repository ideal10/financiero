<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Informe;

use Modules\Tesoreria\Informe\InformeTesoreria;
use PHPUnit\Framework\TestCase;

/**
 * Los informes de los grupos Bancos y Recaudos.
 */
final class InformesBancosRecaudosTest extends TestCase
{
    use InformeTables;

    public function test_the_bank_balances_are_those_of_the_books_at_the_end_of_the_day(): void
    {
        $con = $this->informeDatabase(['cuentasnicsp' => ['cuenta VARCHAR(20), nombre VARCHAR(100)', ["'111005', 'UNO CORRIENTE'"]]]);
        $this->createVoucherTables($con);
        $this->seedBankFunds($con, ['111005'], 1000);
        $con->query("INSERT INTO comprobante_cab (id_comp, numerotipo, tipo_comp, fecha, estado) VALUES (1, 1, 5, '2026-02-01', '1'), (2, 2, 5, '2026-03-01', '1')");
        $con->query("INSERT INTO comprobante_det (cuenta, valdebito, tipo_comp, numerotipo) VALUES ('111005', 500, 5, 1), ('111005', 70, 5, 2)");

        $tables = $this->report(InformeTesoreria::SaldosBancos, ['fecha_final' => '2026-02-28']);
        $this->assertSame([['123-45', 'BANCO UNO', 'UNO CORRIENTE', 'Activa', 1500.0], ['678', 'BANCO UNO', '', 'Activa', 0.0]], self::cells($tables['cuentas'], 0, 1, 4, 5, 6));
        $this->assertSame([1500.0], $tables['cuentas']->totals);
        $this->assertEquals([['BANCO UNO', 2, 1500]], self::cells($tables['bancos'], 0, 1, 2));
        $this->assertStringContainsString('cuenta=111005&fecha=2026-01-01&fecha2=2026-02-28', self::paths($tables['cuentas'])[0]);

        $this->assertSame([['123-45']], self::cells($this->report(InformeTesoreria::SaldosBancos, ['solo' => '1'])['cuentas'], 0));
        $this->assertSame([['', 'Sin banco', 'Inactiva']], self::cells($this->report(InformeTesoreria::SaldosBancos, ['estado' => 'inactivas'])['cuentas'], 0, 1, 5));
    }

    public function test_a_bank_note_counts_once_with_its_last_heading(): void
    {
        $this->informeDatabase([
            'tesonotasbancarias_cab' => ['id_notaban INT, id_comp INT, fecha DATE, concepto VARCHAR(200), estado VARCHAR(1)',
                ["1, 7, '2026-02-01', 'Primera', 'S'", "2, 7, '2026-02-03', 'Corregida', 'S'", "3, 8, '2026-02-04', 'Anulada', 'N'"]],
            'tesonotasbancarias_det' => ['id_notabandet INT, id_notabancab INT, docban VARCHAR(20), ncuentaban VARCHAR(30), gastoban VARCHAR(5), valor DOUBLE',
                ["1, 7, 'D1', '123-45', '01', 40", "2, 7, 'D2', '678', '02', 15", "3, 8, 'D3', '678', '01', 9"]],
            'tesogastosbancarios' => ['codigo VARCHAR(5), nombre VARCHAR(50), tipo VARCHAR(1)', ["'01', 'COMISION', 'G'", "'02', 'INTERESES', 'I'"]],
        ]);

        $tables = $this->report(InformeTesoreria::NotasBancarias);
        $this->assertSame([[7, '2026-02-03', 'Corregida', '01 - COMISION', 0.0, 40.0], [7, '2026-02-03', 'Corregida', '02 - INTERESES', 15.0, 0.0]], self::cells($tables['detalle'], 0, 1, 2, 5, 6, 7));
        $this->assertSame([15.0, 40.0], $tables['bancos']->totals);
        $this->assertSame([[8]], self::cells($this->report(InformeTesoreria::NotasBancarias, ['estado' => 'anulados'])['detalle'], 0));
        $this->assertSame([15.0, 0.0], $this->report(InformeTesoreria::NotasBancarias, ['tipo' => 'I'])['detalle']->totals);
        $this->assertSame([0.0, 40.0], $this->report(InformeTesoreria::NotasBancarias, ['cuenta' => '123-45'])['detalle']->totals);
    }

    public function test_the_collections_of_the_five_documents_add_up_the_same_in_every_tab(): void
    {
        $this->collections();
        $tables = $this->report(InformeTesoreria::Recaudos);

        $this->assertSame([
            ['Recibo de caja: predial', 1, '51', 'ANA RUIZ', '123-45 - BANCO UNO', 100.0],
            ['Recibo de caja: otros tributos', 2, '900', 'PROVEEDOR SAS', 'Caja', 30.0],
            ['Ingresos internos', 1, '900', 'PROVEEDOR SAS', '678 - BANCO UNO', 20.0],
            ['Transferencia', 5, '900', 'PROVEEDOR SAS', 'Sin situación de fondos o sin cuenta', 500.0],
            ['Transferencia SGR', 6, '900', 'PROVEEDOR SAS', '678 - BANCO UNO', 60.0],
            ['Por clasificar', 7, '900', 'PROVEEDOR SAS', '678 - BANCO UNO', 7.0],
            ['Por clasificar (identificado)', 8, '900', 'PROVEEDOR SAS', '678 - BANCO UNO', 8.0],
        ], self::cells($tables['detalle'], 0, 1, 3, 4, 6, 7));
        foreach ($tables as $table) {
            $this->assertSame([725.0], $table->totals, $table->key);
        }
        $this->assertSame('/tesoreria/recaudos/recibos-caja/ver/1', self::paths($tables['detalle'])[0]);
        $this->assertSame([[3]], self::cells($this->report(InformeTesoreria::Recaudos, ['estado' => 'anulados'])['detalle'], 1));
    }

    /** La última línea del recibo de predial está dos veces, y el paz y salvo es un concepto general. */
    public function test_the_concepts_explain_the_value_of_each_document(): void
    {
        $this->collections();
        $concepts = array_column(self::cells($this->report(InformeTesoreria::Recaudos)['conceptos'], 0, 1, 3), null);

        $this->assertContains(['Recibo de caja: predial', 'P-01 - PREDIAL', 90.0], $concepts);
        $this->assertContains(['Recibo de caja: predial', 'I-50 - PAZ Y SALVO', 10.0], $concepts);
        $this->assertContains(['Recibo de caja: otros tributos', 'I-07 - ESTAMPILLA', 25.0], $concepts);
        $this->assertContains(['Recibo de caja: otros tributos', 'Sin concepto o diferencia con el documento', 5.0], $concepts);
        $this->assertContains(['Transferencia SGR', 'G-3 - REGALIAS', 60.0], $concepts);

        // Con un concepto elegido, cada recibo vale lo de ese concepto.
        $this->assertSame([[1, 10.0]], self::cells($this->report(InformeTesoreria::Recaudos, ['concepto' => 'I-50'])['detalle'], 1, 7));
    }

    public function test_a_receipt_in_two_accounts_has_a_row_for_each_and_its_difference_is_named(): void
    {
        $this->collections();
        $this->con->query("UPDATE tesoreciboscaja SET valor = 99, ajuste_tipo = 'menor', ajuste_valor = 1 WHERE id_recibos = 1");
        $this->con->query("UPDATE tesoreciboscaja SET valor = 32, ajuste_tipo = 'mayor', ajuste_valor = 2 WHERE id_recibos = 2");
        $this->con->query("INSERT INTO tesoreciboscaja_cuentas VALUES (1, 1, '111005', 66), (1, 2, '111006', 33)");

        $tables = $this->report(InformeTesoreria::Recaudos, ['tipo' => 'predial']);
        $this->assertSame([[1, '123-45 - BANCO UNO', 66.0], [1, '678 - BANCO UNO', 33.0]], self::cells($tables['detalle'], 1, 6, 7));
        $this->assertSame([['123-45', 1.0, 66.0], ['678', 1.0, 33.0]], self::cells($tables['bancos'], 0, 2, 3));
        $this->assertEqualsCanonicalizing([['P-01 - PREDIAL', 1.0, 90.0], ['I-50 - PAZ Y SALVO', 1.0, 10.0], ['Menor valor pagado', 1.0, -1.0]], self::cells($tables['conceptos'], 1, 2, 3));
        $this->assertSame([33.0], $this->report(InformeTesoreria::Recaudos, ['tipo' => 'predial', 'cuenta' => '678'])['detalle']->totals);
        $this->assertContains(['Saldo a favor del contribuyente', 2.0], self::cells($this->report(InformeTesoreria::Recaudos, ['tipo' => 'otros'])['conceptos'], 1, 3));
    }

    public function test_the_collections_can_be_filtered(): void
    {
        $this->collections();
        $total = fn (array $filters): array => $this->report(InformeTesoreria::Recaudos, $filters)['detalle']->totals;

        $this->assertSame([15.0], $total(['tipo' => 'por-clasificar']));
        $this->assertSame([30.0], $total(['tipo' => 'otros']));
        $this->assertSame([95.0], $total(['cuenta' => '678']));
        $this->assertSame([100.0], $total(['tercero' => '51']));
        $this->assertSame([100.0], $total(['texto' => 'ruiz']));
        $this->assertSame([0.0], $total(['fecha_final' => '2026-01-31']));
    }

    private function collections(): void
    {
        $transfer = "id_recaudo INT, fecha DATE, tercero VARCHAR(30), concepto VARCHAR(100), ncuentaban VARCHAR(30), valortotal DOUBLE, tipo_mov VARCHAR(3), estado VARCHAR(1)";
        $line = 'id_det INT, id_recaudo INT, ingreso VARCHAR(5), valor DOUBLE';
        $names = ['codigo VARCHAR(5), nombre VARCHAR(50)', []];
        $this->informeDatabase([
            'tesoingresos_predial' => [$names[0], ["'01', 'PREDIAL'"]],
            'tesoingresos_ica' => $names,
            'tesoingresos' => [$names[0], ["'07', 'ESTAMPILLA'", "'50', 'PAZ Y SALVO'"]],
            'tesomediodepago' => ['id INT, nombre VARCHAR(50)', ["3, 'REGALIAS'"]],
            'tesoreciboscaja' => ['id_recibos INT, id_recaudo INT, tipo VARCHAR(1), descripcion VARCHAR(100), recaudado VARCHAR(8), cuentabanco VARCHAR(30), valor DOUBLE, contribuyente VARCHAR(30), fecha DATE, estado VARCHAR(1), ajuste_tipo VARCHAR(5), ajuste_valor DOUBLE, ajuste_ingreso VARCHAR(5)',
                ["1, 11, '1', 'Predial', 'banco', '111005', 100, '', '2026-02-01', 'S', '', 0, ''", "2, 12, '3', 'Estampilla', 'caja', '', 30, '900', '2026-02-02', 'P', '', 0, ''", "3, 12, '3', 'Anulado', 'caja', '', 30, '900', '2026-02-02', 'N', '', 0, ''"]],
            'tesoreciboscaja_cuentas' => ['id_recibo INT, orden INT, cuenta VARCHAR(30), valor DOUBLE', []],
            'tesoreciboscaja_det' => ['id_det INT, id_recibos INT, ingreso VARCHAR(5), valor DOUBLE', ["1, 1, '01', 90", "2, 1, '50', 10", "3, 1, '50', 10", "4, 2, '07', 25", "5, 3, '07', 30"]],
            'tesoliquidapredial' => ['idpredial INT, tercero VARCHAR(30)', ["11, '51'"]],
            'tesoindustria' => ['id_industria INT, tercero VARCHAR(30)', []],
            'tesorecaudos' => ['id_recaudo INT, tercero VARCHAR(30)', []],
            'tesosinrecaudos' => ['id_recaudo INT, tercero VARCHAR(30), tipo_mov VARCHAR(3)', ["21, '900', '101'"]],
            'tesosinreciboscaja' => ['id_recibos INT, id_recaudo INT, concepto VARCHAR(100), recaudado VARCHAR(8), cuentabanco VARCHAR(30), valor DOUBLE, fecha DATE, estado VARCHAR(1)', ["1, 21, 'Interno', 'banco', '678', 20, '2026-02-03', 'S'"]],
            'tesosinreciboscaja_det' => ['id_det INT, id_recibos INT, ingreso VARCHAR(5), valor DOUBLE', ["1, 1, '07', 20"]],
            'tesorecaudotransferencia' => [$transfer, ["5, '2026-02-04', '900', 'SGP', '', 500, '101', 'S'"]],
            'tesorecaudotransferencia_det' => [$line, ["1, 5, '07', 500"]],
            'tesorecaudotransferenciasgr' => [$transfer, ["6, '2026-02-05', '900', 'SGR', '678', 60, '101', 'S'"]],
            'tesorecaudotransferenciasgr_det' => [$line.', tipo_mov VARCHAR(3)', ["1, 6, '3', 60, '101'"]],
            'tesosinidentificar' => [$transfer, ["7, '2026-02-06', '900', 'Consignación', '678', 7, '201', 'S'", "8, '2026-02-07', '900', 'Consignación', '678', 8, '201', 'I'", "8, '2026-02-07', '900', 'Reversión', '678', 8, '401', 'S'"]],
            'tesosinidentificar_det' => [$line.', tipo_mov VARCHAR(3)', ["1, 7, '07', 7, '201'", "2, 8, '07', 8, '201'"]],
        ]);
    }
}
