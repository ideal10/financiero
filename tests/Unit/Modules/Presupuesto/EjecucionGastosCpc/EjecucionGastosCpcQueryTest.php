<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastosCpc;

use Illuminate\Database\Connection;
use Modules\Presupuesto\EjecucionGastosCpc\EjecucionGastosCpc;
use Modules\Presupuesto\EjecucionGastosCpc\EjecucionGastosCpcQuery;
use Modules\Presupuesto\EjecucionGastosCpc\FilaGastosCpc;
use Modules\Presupuesto\EjecucionGastosCpc\FiltrosGastosCpc;
use Modules\Presupuesto\Modificaciones\InvalidModificacion;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use PHPUnit\Framework\TestCase;

/**
 * Lo que lee la ejecución de gastos por CPC (ver EjecucionGastosCpcDatabase).
 */
final class EjecucionGastosCpcQueryTest extends TestCase
{
    use EjecucionGastosCpcDatabase;

    protected function setUp(): void
    {
        $this->ejecucionDatabase();
    }

    /**
     * @param  list<SeccionRed>|null  $bases
     */
    private function query(?array $bases = null): EjecucionGastosCpcQuery
    {
        return new EjecucionGastosCpcQuery($this->db, $bases ?? [new SeccionRed('16', 'Alcaldía', fn (): Connection => $this->db)]);
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function ejecucion(array $filtros = []): EjecucionGastosCpc
    {
        return $this->query()->ejecucion(FiltrosGastosCpc::desde($filtros + ['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31']));
    }

    /**
     * Las filas por tipo, código, fuente y CPC, con los valores que no son
     * cero (el desglose por CPC sin saldo, que no se muestra).
     *
     * @return array<string, array<string, float>>
     */
    private static function filas(EjecucionGastosCpc $ejecucion): array
    {
        $filas = [];
        foreach ($ejecucion->filas as $fila) {
            $clave = implode(' ', array_filter([$fila->tipo, $fila->codigo, $fila->fuente, $fila->cpc], fn (string $parte): bool => $parte !== ''));
            $valores = self::sinCeros($fila->valores->completos());
            if ($fila->esCpc()) {
                unset($valores['saldo']);
            }
            $filas[$clave] = $valores;
        }

        return $filas;
    }

    /**
     * Sin ceros ni las columnas que la pantalla no muestra.
     *
     * @param  array<string, float>  $valores
     * @return array<string, float>
     */
    private static function sinCeros(array $valores): array
    {
        unset($valores['saldo_por_comprometer'], $valores['compromisos_en_ejecucion'], $valores['cuentas_por_pagar']);

        return array_filter($valores, fn (float $valor): bool => $valor != 0.0);
    }

    public function test_lee_el_presupuesto_y_la_ejecucion_del_rubro(): void
    {
        $this->assertSame(
            ['inicial' => 1000.0, 'adicion' => 100.0, 'credito' => 30.0, 'contracredito' => 10.0, 'definitivo' => 1120.0, 'cdp' => 800.0, 'rp' => 700.0, 'cxp' => 700.0, 'egreso' => 650.0, 'saldo' => 320.0],
            self::filas($this->ejecucion())['C 2.1.1.01 1.2.1'],
            'Sin el inicial de 2024, la adición sin aprobar ni la de ingresos, el CDP menos su reversión, la nómina aprobada dos veces una sola vez y sin el egreso de tipo SE.',
        );
    }

    public function test_el_rubro_suma_todos_sus_cpc_y_debajo_va_el_desglose(): void
    {
        $filas = self::filas($this->ejecucion());

        $this->assertSame(['inicial' => 500.0, 'definitivo' => 500.0, 'cdp' => 405.0, 'rp' => 300.0, 'cxp' => 250.0, 'egreso' => 250.0, 'saldo' => 95.0], $filas['C 2.1.2.02.02.006 1.2.1']);
        $this->assertSame(['cdp' => 300.0, 'rp' => 300.0, 'cxp' => 250.0, 'egreso' => 250.0], $filas['P 2.1.2.02.02.006 1.2.1 62151'], 'Sin el RP de 2024, la orden anulada ni el egreso anulado.');
        $this->assertSame(['cdp' => 105.0], $filas['P 2.1.2.02.02.006 1.2.1 69112'], 'El CDP de 2024 fechado en el rango cuenta, como en la legacy.');
        $this->assertSame(['cdp' => 20.0, 'saldo' => -20.0], $filas['C 2.1.2.02.02.006 1.3.2'], 'La ejecución sin presupuesto tiene su fila de rubro.');
        $this->assertSame(['cdp' => 20.0], $filas['P 2.1.2.02.02.006 1.3.2 62151']);
    }

    public function test_los_nombres_de_cuenta_fuente_dependencia_y_cpc(): void
    {
        $filas = $this->ejecucion()->filas;
        $cpc = array_values(array_filter($filas, fn (FilaGastosCpc $fila): bool => $fila->cpc === '62151'))[0];

        $this->assertSame('Comercio', $cpc->nombre);
        $this->assertSame('Comercio al por menor', $cpc->nombreCpc, 'Un CPC que empieza por 5 a 9 es de servicios.');
        $this->assertSame('ICLD', $cpc->nombreFuente);
        $this->assertSame('ADMINISTRACION CENTRAL', $cpc->nombreSeccion);
        $this->assertSame('16', $cpc->unidad);
    }

    /**
     * Reglas de la legacy: el rubro sale si su definitivo o su disponibilidad
     * no son negativos; el mayor, si su definitivo es mayor que cero.
     */
    public function test_las_filas_que_se_muestran_y_el_orden(): void
    {
        $this->assertSame([
            'A 2',
            'A 2.1',
            'A 2.1.1',
            'C 2.1.1.01 1.2.1',
            'A 2.1.2',
            'A 2.1.2.02',
            'C 2.1.2.02.02.006 1.2.1',
            'P 2.1.2.02.02.006 1.2.1 62151',
            'P 2.1.2.02.02.006 1.2.1 69112',
            'C 2.1.2.02.02.006 1.3.2',
            'P 2.1.2.02.02.006 1.3.2 62151',
            'C 2.1.3.01 1.2.1',
        ], array_keys(self::filas($this->ejecucion())), 'Sin 2.1.3.01 SGP (definitivo y disponibilidad negativos), ni el mayor 2.1.3 (definitivo negativo), ni inversión.');
    }

    public function test_los_mayores_y_el_total_suman_los_rubros_que_se_muestran(): void
    {
        $ejecucion = $this->ejecucion();
        $total = ['inicial' => 1500.0, 'adicion' => 100.0, 'reduccion' => 40.0, 'credito' => 30.0, 'contracredito' => 10.0, 'definitivo' => 1580.0, 'cdp' => 1225.0, 'rp' => 1000.0, 'cxp' => 950.0, 'egreso' => 900.0, 'saldo' => 355.0];

        $this->assertSame($total, self::filas($ejecucion)['A 2']);
        $this->assertSame($total, self::sinCeros($ejecucion->total->completos()));
        $this->assertSame(500.0, self::filas($ejecucion)['A 2.1.2.02']['definitivo']);
    }

    public function test_solo_bienes_y_servicios_deja_2_1_2_02_sin_los_mayores_de_arriba(): void
    {
        $this->assertSame(
            ['A 2.1.2.02', 'C 2.1.2.02.02.006 1.2.1', 'P 2.1.2.02.02.006 1.2.1 62151', 'P 2.1.2.02.02.006 1.2.1 69112', 'C 2.1.2.02.02.006 1.3.2', 'P 2.1.2.02.02.006 1.3.2 62151'],
            array_keys(self::filas($this->ejecucion(['solo_bienes_servicios' => '1']))),
        );
    }

    public function test_filtra_por_fuentes_exactas_medio_vigencia_del_gasto_y_fechas(): void
    {
        $this->assertSame(['C 2.1.2.02.02.006 1.3.2', 'P 2.1.2.02.02.006 1.3.2 62151'], array_keys(self::filas($this->ejecucion(['fuentes' => ['1.3.2']]))), 'Los mayores quedan con definitivo cero y no salen.');
        $this->assertSame([], self::filas($this->ejecucion(['fuentes' => ['1.3']])), 'La fuente se compara exacta, no como prefijo.');
        $this->assertSame([], self::filas($this->ejecucion(['medio_pago' => 'SSF'])));
        $this->assertSame([], self::filas($this->ejecucion(['vigencia_gasto' => '2'])));
        $hastaFebrero = self::filas($this->ejecucion(['fecha_final' => '2025-02-28']));
        $this->assertSame(['inicial' => 1000.0, 'definitivo' => 1000.0, 'cdp' => 900.0, 'rp' => 700.0, 'cxp' => 700.0, 'egreso' => 650.0, 'saldo' => 100.0], $hastaFebrero['C 2.1.1.01 1.2.1'], 'Hasta febrero: sin la adición ni los traslados de marzo ni la reversión de junio.');
    }

    public function test_las_opciones_y_las_fuentes_de_la_vigencia(): void
    {
        $opciones = $this->query()->opciones();

        $this->assertSame([['codigo' => '16', 'nombre' => 'Alcaldía', 'secciones' => [['codigo' => '16', 'nombre' => 'ADMINISTRACION CENTRAL']]]], $opciones['unidades']);
        $this->assertSame('16', $opciones['unidad']);
        $this->assertSame([['codigo' => '1', 'nombre' => 'Vigencia actual']], $opciones['vigencias_gasto']);
        $this->assertSame(['2025'], $opciones['vigencias']);
        $this->assertSame([['codigo' => '1.2.1', 'nombre' => 'ICLD']], $this->query()->fuentes('2025'));
    }

    public function test_una_base_que_no_abre_queda_sin_leer(): void
    {
        $bases = [
            new SeccionRed('16', 'Alcaldía', fn (): Connection => $this->db),
            new SeccionRed('20', 'Hospital', fn (): Connection => throw new InvalidModificacion('sin conexión')),
        ];

        $ejecucion = $this->query($bases)->ejecucion(FiltrosGastosCpc::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31']));

        $this->assertSame(['20 - Hospital'], $ejecucion->sinLeer);
        $this->assertSame(1225.0, $ejecucion->total->cdp);
    }

    public function test_un_pago_parcial_suma_solo_lo_que_pago(): void
    {
        $this->pagoParcial($this->db, 1, 1, 0.4);

        $this->assertSame(100.0, self::filas($this->ejecucion())['P 2.1.2.02.02.006 1.2.1 62151']['egreso']);
    }
}
