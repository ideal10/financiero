<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\SaldosRp;

use App\Pdf\Issuer;
use Modules\Presupuesto\SaldosRp\FilaSaldoRp;
use Modules\Presupuesto\SaldosRp\FiltrosSaldosRp;
use Modules\Presupuesto\SaldosRp\SaldosRp;
use Modules\Presupuesto\SaldosRp\SaldosRpQuery;
use Modules\Presupuesto\SaldosRp\SaldosRpSpreadsheet;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Presupuesto\ConsolidadoRp\ConsolidadoRpDatabase;

/**
 * Los saldos de los RP de ConsolidadoRpDatabase, más tres de 2025: el 4,
 * anulado; el 5, sin rubros; y el 6, de 250, de la nómina 9, pagada pero
 * aprobada con otro RP.
 */
final class SaldosRpQueryTest extends TestCase
{
    use ConsolidadoRpDatabase;

    protected function setUp(): void
    {
        $this->consolidadoDatabase();
        foreach ([
            "ALTER TABLE ccpetrp ADD COLUMN estado VARCHAR(1) NOT NULL DEFAULT 'S'",
            'ALTER TABLE cuentasccpet ADD COLUMN version INT NOT NULL DEFAULT 7',
            'CREATE TABLE ccpet_fuentes (id_fuente VARCHAR(11), fuente_financiacion VARCHAR(140))',
            'CREATE TABLE hum_nom_cdp_rp (nomina INT, rp INT, vigencia VARCHAR(4))',
            'CREATE TABLE humnom_presupuestal (id_nom INT, estado VARCHAR(1))',
        ] as $sql) {
            $this->db->statement($sql);
        }
        foreach ([4 => 'N', 5 => 'S', 6 => 'S'] as $numero => $estado) {
            $this->db->table('ccpetrp')->insert(['consvigencia' => $numero, 'vigencia' => '2025', 'fecha' => '2025-08-01', 'tipo_mov' => '201',
                'idcdp' => $numero + 10, 'tercero' => '123', 'detalle' => 'Objeto '.$numero, 'contrato' => 'D-'.$numero, 'estado' => $estado]);
        }
        foreach ([4 => 70, 6 => 250] as $numero => $valor) {
            $this->db->table('ccpetrp_detalle')->insert(['consvigencia' => $numero, 'vigencia' => '2025', 'cuenta' => '2.1.1.01', 'valor' => $valor, 'tipo_mov' => '201',
                'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'codigo_vigenciag' => '1', 'medio_pago' => 'CSF']);
        }
        $this->db->table('hum_nom_cdp_rp')->insert(['nomina' => 9, 'rp' => 6, 'vigencia' => '2025']);
        $this->db->table('humnom_presupuestal')->insert(['id_nom' => 9, 'estado' => 'P']);
    }

    private function reporte(string $contrato = '', bool $acumulado = false, string $inicial = '2025-01-01', string $final = '2025-12-31'): SaldosRp
    {
        return (new SaldosRpQuery($this->db))->reporte(new FiltrosSaldosRp($inicial, $final, $contrato, $acumulado));
    }

    /**
     * Cada fila como "vigencia/rp valor obligado saldo".
     *
     * @return list<string>
     */
    private static function filas(SaldosRp $reporte): array
    {
        return array_map(static fn (FilaSaldoRp $f): string => "{$f->vigencia}/{$f->rp} {$f->valor} {$f->obligado} {$f->saldo()}", $reporte->filas);
    }

    /**
     * Del último RP al primero, sin el anulado. Las dos líneas del RP 1 en un
     * rubro son una fila con su orden una sola vez: la legacy la restaba a cada
     * una. La orden anulada no obliga.
     */
    public function test_una_fila_por_rubro_del_ultimo_rp_al_primero(): void
    {
        $this->assertSame(['2025/6 250 250 0', '2025/3 800 800 0', '2025/2 600 600 0', '2025/1 950 500 450', '2025/1 300 0 300'], self::filas($this->reporte()));
    }

    /**
     * El acumulado resta las reversiones (la legacy mostraba el RP bruto) y
     * trae el RP sin rubros.
     */
    public function test_el_acumulado_suma_los_rubros_y_resta_lo_reversado(): void
    {
        $acumulado = $this->reporte(acumulado: true);

        $this->assertSame(['2025/6 250 250 0', '2025/5 0 0 0', '2025/3 800 800 0', '2025/2 600 600 0', '2025/1 1250 500 750'], self::filas($acumulado));
        $this->assertSame($this->reporte()->totales(), $acumulado->totales());
        $this->assertSame(['valor' => 2900.0, 'obligado' => 2150.0, 'saldo' => 750.0], $acumulado->totales());
    }

    /**
     * Las fechas eligen los RP; sus reversiones y órdenes cuentan aunque sean
     * posteriores a la fecha final.
     */
    public function test_el_saldo_es_el_de_hoy_y_no_el_de_la_fecha_final(): void
    {
        $this->assertSame(['2025/1 1250 500 750'], self::filas($this->reporte(acumulado: true, final: '2025-02-28')));
    }

    public function test_el_rp_de_una_nomina_pagada_esta_obligado_aunque_se_aprobara_con_otro(): void
    {
        $this->assertSame(['2025/6 250 250 0'], self::filas($this->reporte('D-6')));

        $this->db->table('humnom_presupuestal')->update(['estado' => 'N']);
        $this->assertSame(['2025/6 250 0 250'], self::filas($this->reporte('D-6')));
    }

    /**
     * Por rubro se mira el saldo de cada rubro; acumulado, el del RP. Ni los
     * saldos en cero ni los negativos salen.
     */
    public function test_solo_los_que_tienen_saldo_por_ejecutar(): void
    {
        $conSaldo = fn (bool $acumulado): array => self::filas((new SaldosRpQuery($this->db))->reporte(new FiltrosSaldosRp('2025-01-01', '2025-12-31', '', $acumulado, true)));

        $this->assertSame(['2025/1 950 500 450', '2025/1 300 0 300'], $conSaldo(false));
        $this->assertSame(['2025/1 1250 500 750'], $conSaldo(true));

        $this->db->table('tesoordenpago_det')->where('id_orden', 10)->update(['valor' => 900]);
        $this->assertSame([], $conSaldo(true), 'el RP 1 queda en -550');
    }

    public function test_solo_con_el_contrato_busca_en_todos_los_anios(): void
    {
        $this->assertSame(['2026/1 90 30 60', '2025/1 1250 500 750'], self::filas($this->reporte('-1', true, '', '')));
        $this->assertSame([], self::filas($this->reporte('%', true, '', '')), 'el % no es un comodín');
    }

    public function test_los_datos_del_rp_y_de_su_rubro(): void
    {
        [, $inversion, , $funcionamiento] = $this->reporte()->filas;

        $this->assertSame(
            ['C-1', '11', 'Objeto 1', '01/02/2025', '123', 'JUAN PEREZ'],
            [$funcionamiento->contrato, $funcionamiento->cdp, $funcionamiento->concepto, $funcionamiento->fechaMostrada(), $funcionamiento->documento, $funcionamiento->tercero],
        );
        $this->assertSame(
            ['rubro' => '2.1.1.01-1.2.1', 'cuenta' => '2.1.1.01', 'nombreCuenta' => 'Sueldo', 'fuente' => '1.2.1', 'nombreFuente' => 'ICLD', 'cpc' => '', 'medioPago' => 'CSF',
                'vigenciaGasto' => '1', 'bpin' => '', 'programatico' => '', 'seccion' => '16'],
            get_object_vars($funcionamiento->rubro),
        );
        $this->assertSame('17.02.1100.001.000-B1-1.2.1', $inversion->rubro->rubro);
    }

    public function test_el_rubro_se_escribe_segun_la_configuracion(): void
    {
        $this->configurarRubros();
        [, $inversion, , $funcionamiento] = $this->reporte()->filas;

        $this->assertSame(['B1-1.2.1-16-1-CSF', '2.1.1.01-16'], [$inversion->rubro->rubro, $funcionamiento->rubro->rubro]);
    }

    public function test_el_excel_trae_las_columnas_de_cada_vista_y_el_total(): void
    {
        foreach ([[false, 'V', 'Rubro'], [true, 'K', 'Valor RP']] as [$acumulado, $ultima, $novena]) {
            $hoja = (new SaldosRpSpreadsheet(new Issuer('ENTIDAD', '1', ''), $this->reporte(acumulado: $acumulado), '22/12/2026 10:00'))->build()->getActiveSheet();

            $this->assertSame($ultima, $hoja->getHighestDataColumn());
            $this->assertSame($novena, $hoja->getCell('I6')->getValue());
            $this->assertEquals(750, $hoja->getCell($ultima.'12')->getValue());
        }
    }
}
