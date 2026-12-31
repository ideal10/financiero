<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ConsolidadoRp;

use Modules\Presupuesto\ConsolidadoRp\ConsolidadoRp;
use Modules\Presupuesto\ConsolidadoRp\ConsolidadoRpQuery;
use Modules\Presupuesto\ConsolidadoRp\FilaConsolidadoRp;
use Modules\Presupuesto\ConsolidadoRp\FiltrosConsolidadoRp;
use Modules\Presupuesto\ConsolidadoRp\ObligacionPendiente;
use Modules\Presupuesto\ConsolidadoRp\PagoSinRp;
use PHPUnit\Framework\TestCase;

/**
 * Lo que lee el reporte de compromisos (ver ConsolidadoRpDatabase).
 */
final class ConsolidadoRpQueryTest extends TestCase
{
    use ConsolidadoRpDatabase;

    protected function setUp(): void
    {
        $this->consolidadoDatabase();
    }

    /**
     * @param  array<string, string>  $filtros
     */
    private function consolidado(array $filtros = []): ConsolidadoRp
    {
        return (new ConsolidadoRpQuery($this->db))->consolidado(FiltrosConsolidadoRp::desde($filtros + ['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31']));
    }

    /**
     * Cada fila como "vigencia/rp compromiso obligación pago".
     *
     * @param  array<string, string>  $filtros
     * @return list<string>
     */
    private function filas(array $filtros = []): array
    {
        return array_map(
            fn (FilaConsolidadoRp $f): string => "{$f->vigencia}/{$f->rp} {$f->compromiso} {$f->obligacion} {$f->pago}",
            $this->consolidado($filtros)->filas,
        );
    }

    /**
     * Las dos líneas del RP 1 en un rubro son una fila y la reversión resta
     * (la legacy no la encontraba); la nómina obliga el RP neto y paga una vez
     * aunque se aprobó dos, sin el tipo SE; el rubro con meta sí tiene pagos.
     */
    public function test_una_fila_por_rp_y_rubro_con_lo_reversado_obligado_y_pagado(): void
    {
        $this->assertSame(['2025/1 950 500 500', '2025/1 300 0 0', '2025/2 600 600 450', '2025/3 800 800 800'], $this->filas());
    }

    public function test_los_datos_del_rp_y_del_rubro(): void
    {
        $filas = $this->consolidado()->filas;

        $this->assertSame(
            ['1', '11', '01/02/2025', '2.1.1.01-1.2.1', 'Sueldo -1.2.1-ICLD', '123', 'JUAN PEREZ', 'Objeto 1', 'C-1'],
            [$filas[0]->rp, $filas[0]->cdp, $filas[0]->fechaMostrada(), $filas[0]->rubro, $filas[0]->descripcion, $filas[0]->documento, $filas[0]->tercero, $filas[0]->objeto, $filas[0]->contrato],
        );
        $this->assertSame(['999', ''], [$filas[2]->documento, $filas[2]->tercero]);
        $this->assertSame(['17.02.1100.001.000-B1-1.2.1', 'Vías -1.2.1-ICLD'], [$filas[3]->rubro, $filas[3]->descripcion]);
    }

    /**
     * Las gráficas cuentan cada RP una vez y por lo expedido, sin reversiones.
     */
    public function test_los_rp_expedidos_por_mes(): void
    {
        $meses = array_values(array_filter($this->consolidado()->meses(), fn (array $mes): bool => $mes['cantidad'] > 0));

        $this->assertSame([
            ['mes' => 'Febrero', 'cantidad' => 1, 'valor' => 1300.0],
            ['mes' => 'Marzo', 'cantidad' => 1, 'valor' => 700.0],
            ['mes' => 'Abril', 'cantidad' => 1, 'valor' => 800.0],
        ], $meses);
    }

    /**
     * Las reversiones, órdenes y egresos posteriores al rango no cuentan.
     */
    public function test_cada_documento_cuenta_por_su_fecha(): void
    {
        $this->assertSame(['2025/1 1000 0 0', '2025/1 300 0 0', '2025/2 700 700 450', '2025/3 800 0 0'], $this->filas(['fecha_final' => '2025-04-30']));
    }

    /**
     * En un rango de dos años, el RP 1 de 2025 y el de 2026 son filas aparte,
     * cada uno con sus órdenes.
     */
    public function test_la_vigencia_distingue_los_rp_del_mismo_numero(): void
    {
        $this->assertSame(
            ['2025/1 950 500 500', '2025/1 300 0 0', '2025/2 600 600 450', '2025/3 800 800 800', '2026/1 90 30 0'],
            $this->filas(['fecha_final' => '2026-12-31']),
        );
    }

    public function test_la_dependencia_es_exacta_y_el_tipo_va_por_el_comienzo(): void
    {
        $this->assertSame(['2025/1 950 500 500', '2025/2 600 600 450', '2025/3 800 800 800'], $this->filas(['dependencia' => '16']));
        $this->assertSame(['2025/3 800 800 800'], $this->filas(['tipo' => '2.3']));
        $this->assertSame([], $this->filas(['vigencia' => '2']));
    }

    public function test_admite_varias_dependencias_y_vigencias_del_gasto(): void
    {
        $this->assertSame($this->filas([]), $this->filas(['dependencia' => ['16', '160'], 'vigencia' => ['1', '2']]));
        $this->assertSame($this->filas(['dependencia' => '16']), $this->filas(['dependencia' => ['16', '99', '']]));
        $this->assertStringContainsString(
            'Dependencia: 16 ADMINISTRACION, 160 ',
            $this->consolidado(['dependencia' => ['16', '160']])->clasificadores(),
        );
    }

    /**
     * El egreso de nómina 31 no trae fuente ni CPC: va al RP 2, y así se ve
     * también con un filtro. La legacy lo perdía.
     */
    public function test_un_pago_con_otro_rubro_va_a_su_rp(): void
    {
        $this->egresoNomina(31, 7, 150);

        $this->assertSame(['2025/1 950 500 500', '2025/2 600 600 600'], $this->filas(['tipo' => '2.1', 'dependencia' => '16']));
        $this->assertSame([], $this->consolidado()->pagosSinRp);
    }

    /**
     * Hay planillas cuyo encabezado trae un número que no es el de su
     * aprobación; el de la línea es el bueno.
     */
    public function test_el_egreso_de_nomina_se_enlaza_por_la_orden_de_su_linea(): void
    {
        $this->egresoNomina(31, 7, 150);
        $this->db->table('tesoegresosnomina')->where('id_egreso', 31)->update(['id_orden' => 538]);

        $this->assertSame(['2025/1 950 500 500', '2025/1 300 0 0', '2025/2 600 600 600'], $this->filas(['tipo' => '2.1']));
        $this->assertSame([], $this->consolidado()->pagosSinRp);
    }

    /**
     * Un egreso sin aprobación, el de un RP sin rubros y el de un RP que no
     * existe se avisan; el de un RP anterior al rango, no.
     */
    public function test_los_pagos_que_no_llevan_a_un_rp_se_avisan(): void
    {
        $this->egresoNomina(32, 538, 80);
        $this->db->table('ccpetrp')->insert(['consvigencia' => 9, 'vigencia' => '2025', 'fecha' => '2025-04-01', 'tipo_mov' => '201', 'idcdp' => 1, 'tercero' => '', 'detalle' => '', 'contrato' => '']);
        $this->db->table('humnomina_aprobado')->insert(['id_nom' => 9, 'id_rp' => 9, 'vigencia' => '2025', 'estado' => 'S', 'id_solicitud' => 0]);
        $this->egresoNomina(33, 9, 70);
        $this->db->table('tesoordenpago')->where('id_orden', 13)->update(['id_rp' => 99]);

        $consolidado = $this->consolidado();
        $this->assertSame(
            [['21', false, PagoSinRp::SIN_RP, 800.0], ['32', true, PagoSinRp::SIN_APROBACION, 80.0], ['33', true, PagoSinRp::SIN_RUBROS, 70.0]],
            array_map(fn (PagoSinRp $p): array => [$p->egreso, $p->esNomina, $p->motivo, $p->valor], $consolidado->pagosSinRp),
        );
        $this->assertStringStartsWith('3 egresos del rango por $950.00 ', $consolidado->notaSinRp());
        $this->assertStringContainsString('$950,00 ', $consolidado->notaSinRp(',', '.'));
        $this->assertSame(['21', '32', '33'], array_map(fn (PagoSinRp $p): string => $p->egreso, $this->consolidado(['fecha_inicial' => '2025-03-15'])->pagosSinRp));
    }

    private function egresoNomina(int $egreso, int $orden, float $valor): void
    {
        $this->db->table('tesoegresosnomina')->insert(['id_egreso' => $egreso, 'id_orden' => $orden, 'fecha' => '2025-08-01', 'estado' => 'S', 'version' => 0]);
        $this->db->table('tesoegresosnomina_det')->insert(['id_egreso' => $egreso, 'id_orden' => $orden, 'tipo' => 'SR', 'cuentap' => '2.1.1.01', 'valordevengado' => $valor, 'estado' => 'S',
            'fuente' => '', 'seccion_presupuestal' => '16', 'vigencia_gasto' => '1', 'medio_pago' => 'CSF']);
    }

    public function test_los_filtros_de_saldo_y_por_pagar(): void
    {
        $this->assertSame(['2025/1 950 500 500', '2025/1 300 0 0'], $this->filas(['filtro_saldo' => '1']));
        $this->assertSame(['2025/2 600 600 450'], $this->filas(['filtro_saldo' => '2', 'filtro_pagar' => '1']));
    }

    public function test_las_opciones_y_los_nombres_de_los_filtros(): void
    {
        $opciones = (new ConsolidadoRpQuery($this->db))->opciones();

        $this->assertSame([['codigo' => '2.1', 'nombre' => 'Funcionamiento'], ['codigo' => '2.3', 'nombre' => 'Inversion']], $opciones['tipos']);
        $this->assertSame(['16', '160'], array_column($opciones['dependencias'], 'codigo'));
        $this->assertSame(
            'Dependencia: 16 ADMINISTRACION · Vigencia del gasto: 1 Vigencia actual · Tipo de gasto: 2.1 Funcionamiento',
            $this->consolidado(['dependencia' => '16', 'vigencia' => '1', 'tipo' => '2.1'])->clasificadores(),
        );
    }

    public function test_un_pago_parcial_suma_solo_lo_que_pago(): void
    {
        $this->pagoParcial($this->db, 20, 10, 0.4);

        $this->assertSame('2025/1 950 500 200', $this->filas()[0]);
    }

    /** La orden 13 está pagada y la 11, anulada; la 10 se debe toda hasta que tiene egreso, y luego lo que le falta. */
    public function test_las_obligaciones_que_no_se_han_pagado_del_todo(): void
    {
        $ver = fn (string $final): array => array_map(
            static fn (array $lista): array => array_map(static fn (ObligacionPendiente $una): array => array_values($una->toArray()), $lista),
            (new ConsolidadoRpQuery($this->db))->obligacionesPendientes(FiltrosConsolidadoRp::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => $final])),
        );
        $nomina = ['2025|2' => [['1', null, true], ['2', null, true]]];

        $this->assertSame($nomina, $ver('2025-12-31'));
        $this->assertSame(['2025|1' => [['10', 500.0, false]], '2025|3' => [['13', 800.0, false]]] + $nomina, $ver('2025-05-05'));
        $this->pagoParcial($this->db, 20, 10, 0.4);
        $this->assertSame(['2025|1' => [['10', 300.0, false]]] + $nomina, $ver('2025-12-31'));
    }
}
