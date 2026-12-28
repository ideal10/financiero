<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Informe;

use Modules\Tesoreria\Informe\InformeTesoreria;
use PHPUnit\Framework\TestCase;

/**
 * Los informes de los grupos Pagos y Saldos por ejecutar y pagar, menos los
 * saldos de RP.
 */
final class InformesPagosTest extends TestCase
{
    use InformeTables;

    private const string ORDERS = 'id_orden INT, fecha DATE, vigencia INT, id_rp INT, tercero VARCHAR(30), conceptorden VARCHAR(100), valorpagar DOUBLE, valorretenciones DOUBLE, estado VARCHAR(1), tipo_mov VARCHAR(3), user VARCHAR(20)';

    private const string PAYMENTS = 'id_egreso INT, id_orden INT, fecha DATE, tercero VARCHAR(30), concepto VARCHAR(100), banco VARCHAR(30), cuentabanco VARCHAR(30), valortotal DOUBLE, retenciones DOUBLE, valorpago DOUBLE, estado VARCHAR(1), tipo_mov VARCHAR(3)';

    private const string PAYMENT_LINES = 'id_egreso INT, id_orden INT, id_orden_det INT, valor_bruto DOUBLE';

    private const string PAYROLL_PAYMENTS = 'id_egreso INT, version INT, fecha DATE, tercero VARCHAR(30), concepto VARCHAR(100), banco VARCHAR(30), cuentabanco VARCHAR(30), valortotal DOUBLE, valorpago DOUBLE, estado VARCHAR(1)';

    private const string PAYROLL_LINES = 'id_egreso INT, id_orden INT, tipo VARCHAR(2), cuentap VARCHAR(30), fuente VARCHAR(20), indicador_producto VARCHAR(20), bpin VARCHAR(20), seccion_presupuestal VARCHAR(5), valordevengado DOUBLE';

    public function test_the_payments_of_the_four_documents(): void
    {
        $this->informeDatabase([
            'tesoegresos' => [self::PAYMENTS, [
                "1, 10, '2026-02-01', '900', 'Papel', '111006', '123-45', 1000, 100, 900, 'S', '201'",
                "1, 10, '2026-02-02', '900', 'Reversión', '', '', 1000, 0, 0, 'S', '401'",
                "2, 11, '2026-02-02', '900', 'Anulado', '', '123-45', 50, 0, 50, 'N', '201'",
            ]],
            'tesoegresosnomina' => [self::PAYROLL_PAYMENTS, ["3, 1, '2026-02-03', '51', 'Sueldo', '111006', '', 500, 460, 'S'", "4, 1, '2026-02-03', '900', 'Salud', '111006', '', 80, 80, 'S'"]],
            'tesoegresosnomina_det' => [self::PAYROLL_LINES, ["3, 9, '01', '', '', '', '', '', 500", "4, 9, 'SR', '', '', '', '', '', 80"]],
            'tesopagoterceros' => ['id_pago INT, fecha DATE, tercero VARCHAR(30), concepto VARCHAR(100), banco VARCHAR(30), valor DOUBLE, estado VARCHAR(1)', ["5, '2026-02-04', '900', 'Estampilla', '678', 70, 'S'"]],
            'tesopagotercerosvigant' => ['id_pago INT, fecha DATE, tercero VARCHAR(30), concepto VARCHAR(100), banco VARCHAR(30), valor DOUBLE, estado VARCHAR(1)', ["6, '2026-02-05', '900', 'Depósito', '', 200, 'S'"]],
            'tesopagotercerosvigant_retenciones' => ['id_egreso INT, valor DOUBLE', ['6, 8', '6, 2']],
        ]);

        $tables = $this->report(InformeTesoreria::Pagos);
        $this->assertSame([
            ['Egreso', 1, 'PROVEEDOR SAS', '123-45 - BANCO UNO', 1000.0, 100.0, 900.0],
            ['Egreso de nómina', 3, 'ANA RUIZ', '678 - BANCO UNO', 500.0, 40.0, 460.0],
            ['Egreso de nómina', 4, 'PROVEEDOR SAS', '678 - BANCO UNO', 80.0, 0.0, 80.0],
            ['Pago de recaudo a terceros', 5, 'PROVEEDOR SAS', '678 - BANCO UNO', 70.0, 0.0, 70.0],
            ['Egreso no presupuestal', 6, 'PROVEEDOR SAS', 'Sin situación de fondos o sin cuenta', 200.0, 10.0, 190.0],
        ], self::cells($tables['detalle'], 0, 1, 4, 6, 7, 8, 9));
        foreach ($tables as $table) {
            $this->assertSame([1850.0, 150.0, 1700.0], $table->totals, $table->key);
        }
        $this->assertSame(['/tesoreria/pagos/nomina/empleados/ver/1/3', '/tesoreria/pagos/nomina/planilla/ver/2/4'], array_slice(self::paths($tables['detalle']), 1, 2));

        $total = fn (array $filters): array => $this->report(InformeTesoreria::Pagos, $filters)['detalle']->totals;
        $this->assertSame([50.0, 0.0, 50.0], $total(['estado' => 'anulados']));
        $this->assertSame([500.0, 40.0, 460.0], $total(['tercero' => '51']));
        $this->assertSame([1000.0, 100.0, 900.0], $total(['cuenta' => '123-45']));
        $this->assertSame([1700.0, 150.0, 1550.0], $total(['solo' => '1']));
    }

    public function test_an_obligation_owes_what_was_not_paid_until_the_end_date(): void
    {
        $this->informeDatabase([
            'tesoordenpago' => [self::ORDERS, [
                "10, '2026-02-01', 2026, 5, '900', 'Papel', 1000, 100, 'P', '201', ''",
                "11, '2026-02-02', 2026, 6, '51', 'Arriendo', 300, 0, 'S', '201', ''",
                "12, '2026-02-03', 2026, 7, '900', 'Reversada', 80, 0, 'R', '201', ''",
                "12, '2026-02-04', 2026, 7, '900', 'Reversión', 0, 0, 'R', '401', 'jdoe'",
                "13, '2026-02-05', 2026, 8, '900', 'Pagada sin egreso', 40, 0, 'P', '201', ''",
            ]],
            'tesoordenpago_det' => ['id_orden INT, tipo_mov VARCHAR(3), valor DOUBLE', []],
            'tesoegresos' => [self::PAYMENTS, ["1, 10, '2026-03-01', '900', '', '', '', 400, 0, 400, 'S', '201'", "2, 10, '2026-04-01', '900', '', '', '', 600, 100, 500, 'S', '201'"]],
            'tesoegresos_det' => [self::PAYMENT_LINES, ['1, 10, 1, 400', '2, 10, 1, 600']],
        ]);
        $cells = fn (array $filters): array => self::cells($this->report(InformeTesoreria::CuentasPorPagar, $filters)['detalle'], 0, 6, 8, 9);

        $this->assertSame([[11, 300.0, 0.0, 300.0]], $cells([]));
        $this->assertSame([[10, 1000.0, 400.0, 600.0], [11, 300.0, 0.0, 300.0]], $cells(['fecha_final' => '2026-03-15']));
        $this->assertSame([[10, 1000.0, 1000.0, 0.0], [13, 40.0, 40.0, 0.0]], $cells(['estado' => 'pagadas']));
        $this->assertSame([[12, 80.0, 0.0, 0.0]], $cells(['estado' => 'reversadas']));
        $this->assertSame([], $cells(['estado' => 'anuladas']));
        // La reversión no guardó sus líneas: vale lo de la obligación.
        $this->assertSame([[12, '2026-02-04', 'jdoe', 80.0]], self::cells($this->report(InformeTesoreria::CuentasPorPagar)['reversiones'], 0, 1, 5, 6));
    }

    public function test_a_commission_is_pending_until_it_is_settled_or_returned(): void
    {
        $settled = 'fecha DATE, cod_obligacion INT, detalle VARCHAR(100), %s DOUBLE, estado VARCHAR(1)';
        $this->informeDatabase([
            'tesoordenpago' => [self::ORDERS, ["10, '2026-02-01', 2026, 5, '51', 'Viaje', 1000, 0, 'P', '201', ''", "11, '2026-02-02', 2026, 6, '900', 'No es comisión', 300, 0, 'S', '201', ''"]],
            'tesoordenpago_comision' => ['orden_id INT, comision VARCHAR(1)', ["10, 'S'", "11, 'N'"]],
            'teso_legalizacion' => ['consecutivo INT, '.sprintf($settled, 'valor_legalizacion'), ["1, '2026-03-01', 10, 'Tiquetes', 700, 'S'", "2, '2026-03-01', 10, 'Anulada', 100, 'N'"]],
            'teso_devolucion_comision' => ['id INT, '.sprintf($settled, 'valor_devolucion'), ["4, '2026-03-02', 10, 'Sobrante', 300, 'S'"]],
        ]);

        $tables = $this->report(InformeTesoreria::Comisiones);
        $this->assertSame([[10, 1000.0, 700.0, 300.0, 0.0]], self::cells($tables['detalle'], 0, 5, 6, 7, 8));
        $this->assertSame([['Legalización', 1, 700.0], ['Devolución', 4, 300.0]], self::cells($tables['movimientos'], 0, 1, 7));
        $this->assertSame([], self::cells($this->report(InformeTesoreria::Comisiones, ['solo' => '1'])['detalle'], 0));
        $this->assertSame([[300.0]], self::cells($this->report(InformeTesoreria::Comisiones, ['solo' => '1', 'fecha_final' => '2026-03-01'])['detalle'], 8));
    }

    /**
     * La nómina 1 es de las de antes, por rubro; la 2 se aprobó por persona, con su
     * RP. El egreso 32 trae la aprobación con su número anterior, 99: se encuentra
     * por la descripción. Lo descontado al empleado ya está en lo devengado.
     */
    public function test_the_payroll_lines_that_are_not_fully_paid(): void
    {
        $this->informeDatabase([
            'humnomina' => ['id_nom INT, fecha DATE', ["1, '2026-01-31'"]],
            'humnom_presupuestal' => ['id_nom INT, cuenta VARCHAR(30), fuente VARCHAR(20), indicador VARCHAR(20), bpin VARCHAR(20), seccion_presupuestal VARCHAR(5), valor DOUBLE, estado VARCHAR(1)',
                ["1, '2.1.1', '1.2', '', '', '16', 600, 'P'", "1, '2.1.1', '1.2', '', '', '16', 400, 'P'"]],
            'humnomina_aprobado' => ['id_aprob INT, id_nom INT, fecha DATE, tercero VARCHAR(30), descripcion VARCHAR(100), id_rp INT, vigencia INT, id_solicitud INT, estado VARCHAR(1), tipo_mov VARCHAR(3)',
                ["50, 2, '2026-02-28', '51', 'FEBRERO  ANA', 7, 2026, 3, 'S', '201'", "51, 2, '2026-02-28', '900', 'FEBRERO SALUD', 8, 2026, 3, 'S', '201'"]],
            'ccpetrp_detalle' => ['consvigencia INT, vigencia INT, cuenta VARCHAR(30), fuente VARCHAR(20), indicador_producto VARCHAR(20), bpim VARCHAR(20), seccion_presupuestal VARCHAR(5), tipo_mov VARCHAR(3), valor DOUBLE',
                ["7, 2026, '2.1.1', '1.2', '', '', '16', '201', 550", "7, 2026, '2.1.1', '1.2', '', '', '16', '401', 50", "8, 2026, '2.1.2', '1.2', '', '', '16', '201', 80"]],
            'tesoegresosnomina' => [self::PAYROLL_PAYMENTS, [
                "30, 0, '2026-02-01', '51', '', '', '', 700, 700, 'S'",
                "31, 1, '2026-03-01', '51', '', '', '', 500, 450, 'S'",
                "32, 1, '2026-03-01', '900', 'FEBRERO SALUD', '', '', 80, 80, 'S'",
                "33, 0, '2026-03-01', '51', '', '', '', 300, 300, 'N'",
            ]],
            'tesoegresosnomina_det' => [self::PAYROLL_LINES, [
                "30, 1, '01', '2.1.1', '1.2', '', '', '16', 700",
                "31, 50, '01', '2.1.1', '1.2', '', '', '16', 500",
                "31, 50, 'SE', '2.1.1', '1.2', '', '', '16', 50",
                "32, 99, 'SR', '2.1.2', '1.2', '', '', '16', 80",
                "33, 1, '01', '2.1.1', '1.2', '', '', '16', 300",
            ]],
        ]);

        $tables = $this->report(InformeTesoreria::SaldosNomina);
        $this->assertSame([[1, 'Toda la nómina', 1000.0, 700.0, 300.0], [2, 'ANA RUIZ', 500.0, 500.0, 0.0], [2, 'PROVEEDOR SAS', 80.0, 80.0, 0.0]], self::cells($tables['detalle'], 0, 3, 8, 9, 10));
        $this->assertSame([1580.0, 1280.0, 300.0], $tables['nominas']->totals);
        $this->assertSame([[1, 300.0]], self::cells($this->report(InformeTesoreria::SaldosNomina, ['solo' => '1'])['detalle'], 0, 10));
        // Al 28 de febrero solo se había pagado la primera.
        $this->assertSame([[300.0], [500.0], [80.0]], self::cells($this->report(InformeTesoreria::SaldosNomina, ['fecha_final' => '2026-02-28'])['detalle'], 10));
    }
}
