<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastos;

use Illuminate\Database\Connection;
use Modules\Presupuesto\EjecucionGastos\EjecucionGastos;
use Modules\Presupuesto\EjecucionGastos\EjecucionGastosQuery;
use Modules\Presupuesto\EjecucionGastos\FilaEjecucion;
use Modules\Presupuesto\EjecucionGastos\FiltrosEjecucion;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Lo que lee la ejecución de gastos (ver EjecucionGastosDatabase).
 */
final class EjecucionGastosQueryTest extends TestCase
{
    use EjecucionGastosDatabase;

    protected function setUp(): void
    {
        $this->ejecucionDatabase();
    }

    /**
     * @param  list<SeccionRed>|null  $bases
     */
    private function query(?array $bases = null): EjecucionGastosQuery
    {
        return new EjecucionGastosQuery($this->db, $bases ?? [new SeccionRed('16', 'Alcaldía', fn (): Connection => $this->db)]);
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function ejecucion(array $filtros = []): EjecucionGastos
    {
        return $this->query()->ejecucion(FiltrosEjecucion::desde($filtros + ['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31']));
    }

    /**
     * Los rubros por código, fuente y medio, con sus columnas sin las calculadas en cero.
     *
     * @return array<string, array<string, float>>
     */
    private static function rubros(EjecucionGastos $ejecucion): array
    {
        $rubros = [];
        foreach ($ejecucion->filas() as $fila) {
            if ($fila->esRubro()) {
                $rubros[$fila->codigo.' '.$fila->fuente.' '.$fila->medioPago] = array_filter($fila->valores->toArray(), fn (float $valor): bool => $valor != 0.0);
            }
        }

        return $rubros;
    }

    public function test_cada_columna_suma_lo_del_rango_como_la_legacy(): void
    {
        $this->assertSame([
            '2.1.1.01 1.2.1 CSF' => ['inicial' => 1500.0, 'adicion' => 100.0, 'credito' => 30.0, 'cdp' => 700.0, 'rp' => 600.0, 'cxp' => 500.0, 'egreso' => 500.0],
            '2.1.1.02 1.2.1 CSF' => ['inicial' => 300.0, 'reduccion' => 20.0, 'contracredito' => 30.0, 'cdp' => 190.0, 'rp' => 249.0, 'cxp' => 150.0, 'egreso' => 120.0],
            '459903100 1.2.1 CSF' => ['egreso' => 40.0],
            '459903100-B1 1.2.1 CSF' => ['inicial' => 1000.0, 'credito' => 60.0, 'contracredito' => 10.0, 'cdp' => 850.0, 'rp' => 740.0, 'cxp' => 640.0, 'egreso' => 600.0],
            '459903100-B1 1.3.2 CSF' => ['adicion' => 400.0],
            '459903100-B1 1.3.2 SSF' => ['inicial' => 200.0],
        ], self::rubros($this->ejecucion()));
    }

    /**
     * Dos egresos sin su detalle son de antes de los pagos parciales: como la legacy, cada uno suma el valor de su orden.
     */
    public function test_una_orden_con_dos_egresos_suma_dos_veces(): void
    {
        $this->db->table('tesoegresos')->insert(['id_egreso' => 4, 'id_orden' => 1, 'fecha' => '2025-05-10', 'estado' => 'S']);

        $this->assertSame(1000.0, self::rubros($this->ejecucion())['2.1.1.01 1.2.1 CSF']['egreso']);
    }

    public function test_arma_los_mayores_y_los_nombres_del_catalogo_vigente(): void
    {
        $ejecucion = $this->ejecucion();

        $this->assertSame(
            ['2 Gastos', '2.1 Funcionamiento', '2.1.1 Gastos de personal', '2.1.1.01 Sueldo básico', '2.1.1.02 Primas'],
            array_map(fn (FilaEjecucion $f): string => $f->codigo.' '.$f->nombre, $ejecucion->funcionamiento),
        );
        $this->assertSame(
            ['Sector: gobierno territorial', 'Programa: fortalecimiento', 'Subprograma: intersubsectorial', 'Producto: servicio de archivo', 'Programático: archivos organizados', 'Proyecto: sin BPIN', 'Proyecto: Archivo central'],
            array_values(array_unique(array_map(fn (FilaEjecucion $f): string => $f->nombre, $ejecucion->inversion))),
        );
        $this->assertSame('ICLD', $ejecucion->funcionamiento[3]->nombreFuente);
        $this->assertSame(1800.0, $ejecucion->totalFuncionamiento()->inicial);
        $this->assertSame(1200.0, $ejecucion->totalInversion()->inicial);
        $this->assertSame(1740.0, $ejecucion->total()->cdp);
    }

    public function test_un_rango_parcial_deja_por_fuera_lo_de_otras_fechas(): void
    {
        $rubros = self::rubros($this->ejecucion(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-02-28']));

        $this->assertSame(['inicial' => 1500.0, 'cdp' => 800.0], $rubros['2.1.1.01 1.2.1 CSF']);
        $this->assertSame(['inicial' => 300.0, 'cdp' => 200.0], $rubros['2.1.1.02 1.2.1 CSF']);
        $this->assertSame(['inicial' => 1000.0, 'cdp' => 900.0], $rubros['459903100-B1 1.2.1 CSF']);
    }

    public function test_filtra_por_dependencia_medio_vigencia_tipo_y_fuente(): void
    {
        $this->assertSame([], self::rubros($this->ejecucion(['seccion' => '9'])));
        $this->assertSame(['459903100-B1 1.3.2 SSF' => ['inicial' => 200.0]], self::rubros($this->ejecucion(['medio_pago' => 'SSF'])));
        $this->assertSame([], self::rubros($this->ejecucion(['vigencia_gasto' => '2'])));
        $this->assertSame(['2.1.1.01 1.2.1 CSF', '2.1.1.02 1.2.1 CSF'], array_keys(self::rubros($this->ejecucion(['tipo_gasto' => '2.1']))));
        $this->assertSame(['459903100 1.2.1 CSF', '459903100-B1 1.2.1 CSF', '459903100-B1 1.3.2 CSF', '459903100-B1 1.3.2 SSF'], array_keys(self::rubros($this->ejecucion(['tipo_gasto' => '2.3']))));
        $this->assertSame(['459903100-B1 1.3.2 CSF', '459903100-B1 1.3.2 SSF'], array_keys(self::rubros($this->ejecucion(['fuentes' => ['1.3.2']]))));
    }

    public function test_el_clasificador_deja_sus_rubros_de_captura(): void
    {
        $this->assertSame(['2.1.1.01 1.2.1 CSF'], array_keys(self::rubros($this->ejecucion(['clasificador' => '4']))));
    }

    public function test_una_base_que_no_abre_queda_sin_leer_y_se_filtra_por_base(): void
    {
        $bases = [
            new SeccionRed('16', 'Alcaldía', fn (): Connection => $this->db),
            new SeccionRed('30', 'Concejo', fn (): Connection => throw new RuntimeException('sin base')),
        ];
        $filtros = ['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31'];

        $todas = $this->query($bases)->ejecucion(FiltrosEjecucion::desde($filtros));
        $this->assertSame(['30 - Concejo'], $todas->sinLeer);
        $this->assertSame('Alcaldía', $todas->funcionamiento[3]->nombreUnidad);

        $soloConcejo = $this->query($bases)->ejecucion(FiltrosEjecucion::desde($filtros + ['unidad' => '30']));
        $this->assertSame([], $soloConcejo->filas());

        $soloAlcaldia = $this->query($bases)->ejecucion(FiltrosEjecucion::desde($filtros + ['unidad' => '16']));
        $this->assertSame([], $soloAlcaldia->sinLeer);
        $this->assertCount(6, array_filter($soloAlcaldia->filas(), fn (FilaEjecucion $f): bool => $f->esRubro()));
    }

    public function test_las_opciones_de_los_filtros(): void
    {
        $opciones = $this->query()->opciones();

        $this->assertSame([['codigo' => '16', 'nombre' => 'Alcaldía', 'secciones' => [['codigo' => '16', 'nombre' => 'ADMINISTRACION CENTRAL'], ['codigo' => '09', 'nombre' => 'CONCEJO']]]], $opciones['unidades']);
        $this->assertSame([['codigo' => '1', 'nombre' => 'Vigencia actual'], ['codigo' => '2', 'nombre' => 'Reservas']], $opciones['vigencias_gasto']);
        $this->assertSame([['codigo' => '2.1', 'nombre' => 'Funcionamiento'], ['codigo' => '2.3', 'nombre' => 'Inversion']], $opciones['tipos_gasto']);
        $this->assertSame([['codigo' => '4', 'nombre' => 'Nómina']], $opciones['clasificadores']);
        $this->assertSame(['2026', '2025'], $opciones['vigencias']);
        $this->assertSame('16', $opciones['unidad']);
    }

    /**
     * Por defecto, la sección de `redglobal` que se llama Administración central; si ninguna, la primera, como la legacy.
     */
    public function test_la_seccion_por_defecto_es_administracion_central(): void
    {
        $base = fn (string $codigo, string $nombre): SeccionRed => new SeccionRed($codigo, $nombre, fn (): Connection => $this->db);

        $this->assertSame('16', EjecucionGastosQuery::unidadPorDefecto([$base('21', 'FONDO LOCAL DE SALUD'), $base('16', 'ADMINISTRACIÓN CENTRAL')]));
        $this->assertSame('16', EjecucionGastosQuery::unidadPorDefecto([$base('30', 'Concejo'), $base('16', 'Administracion Central del municipio')]));
        $this->assertSame('30', EjecucionGastosQuery::unidadPorDefecto([$base('30', 'Concejo'), $base('21', 'Hospital')]));
        $this->assertSame('', EjecucionGastosQuery::unidadPorDefecto([]));
    }

    public function test_las_fuentes_son_las_usadas_en_gastos_de_la_vigencia(): void
    {
        $this->assertSame([['codigo' => '1.2.1', 'nombre' => 'ICLD'], ['codigo' => '1.3.2', 'nombre' => 'SGP']], $this->query()->fuentes('2025'));
        $this->assertSame([['codigo' => '1.2.1', 'nombre' => 'ICLD']], $this->query()->fuentes('2026'));
        $this->assertSame([], $this->query()->fuentes('2023'));
    }

    public function test_dos_pagos_parciales_suman_lo_que_pago_cada_uno(): void
    {
        $this->pagoParcial($this->db, 1, 1, 0.4);
        $this->assertSame(200.0, self::rubros($this->ejecucion())['2.1.1.01 1.2.1 CSF']['egreso']);

        $this->db->table('tesoegresos')->insert(['id_egreso' => 4, 'id_orden' => 1, 'fecha' => '2025-05-10', 'estado' => 'S']);
        $this->pagoParcial($this->db, 4, 1, 0.6);
        $this->assertSame(500.0, self::rubros($this->ejecucion())['2.1.1.01 1.2.1 CSF']['egreso']);
    }
}
