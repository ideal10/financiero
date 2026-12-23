<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionIngresos;

use Illuminate\Database\Connection;
use Modules\Presupuesto\EjecucionIngresos\EjecucionIngresos;
use Modules\Presupuesto\EjecucionIngresos\EjecucionIngresosQuery;
use Modules\Presupuesto\EjecucionIngresos\FilaIngresos;
use Modules\Presupuesto\EjecucionIngresos\FiltrosIngresos;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Lo que lee la ejecución de ingresos (ver EjecucionIngresosDatabase).
 */
final class EjecucionIngresosQueryTest extends TestCase
{
    use EjecucionIngresosDatabase;

    protected function setUp(): void
    {
        $this->ejecucionDatabase();
    }

    /**
     * @param  list<SeccionRed>|null  $bases
     */
    private function query(?array $bases = null): EjecucionIngresosQuery
    {
        return new EjecucionIngresosQuery($this->db, $bases ?? [new SeccionRed('16', 'Alcaldía', fn (): Connection => $this->db)]);
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function ejecucion(array $filtros = []): EjecucionIngresos
    {
        return $this->query()->ejecucion(FiltrosIngresos::desde($filtros + ['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31']));
    }

    /**
     * Las filas por tipo, código, fuente, medio, vigencia del gasto, CPC y
     * clasificador, con los valores que no son cero.
     *
     * @return array<string, array<string, float>>
     */
    private static function filas(EjecucionIngresos $ejecucion): array
    {
        $filas = [];
        foreach ($ejecucion->filas as $fila) {
            $clave = implode(' ', array_filter([$fila->tipo, $fila->codigo, $fila->fuente, $fila->medioPago, $fila->vigenciaGasto, $fila->cpc, $fila->clasificador], fn (string $parte): bool => $parte !== ''));
            $filas[$clave] = array_filter($fila->valores->completos(), fn (float $valor): bool => $valor != 0.0);
        }

        return $filas;
    }

    public function test_lee_el_inicial_las_modificaciones_y_cada_recaudo_una_vez_en_su_rubro(): void
    {
        $filas = self::filas($this->ejecucion());

        $this->assertSame(
            ['inicial' => 1200.0, 'adicion' => 300.0, 'reduccion' => 100.0, 'definitivo' => 1400.0, 'recaudo' => 470.0, 'saldo' => 930.0, 'porcentaje' => 33.57],
            $filas['C 1.1.01.01 1.2.1 CSF 1'],
            'Inicial sin la fila de 2024 ni la de cero; adición sin la anulada ni la de gastos; recaudo: recibo 400, nota 25, retenciones 30 y 15.',
        );
        $this->assertSame(['recaudo' => 35.0, 'saldo' => -35.0], $filas['C 1.1.01.01 1.2.1 CSF 2'], 'La reserva suma como recaudo aunque el rubro no tenga presupuesto.');
        $this->assertArrayNotHasKey('C 1.1.01.01 1.3.2 SSF 1', $filas, 'Un rubro con solo una reducción no se muestra.');
    }

    public function test_los_bienes_y_servicios_toman_la_fecha_y_el_estado_del_recaudo(): void
    {
        $this->db->statement('CREATE TABLE teso_ingreso_bienes_servicios (id_recibos FLOAT, id_recaudo DOUBLE, fecha DATE, estado VARCHAR(1))');
        $this->db->statement('CREATE TABLE pptobienesyservicios (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, idrecibo DOUBLE, cuenta VARCHAR(40), fuente VARCHAR(50), productoservicio VARCHAR(30), seccion_presupuestal VARCHAR(2), medio_pago VARCHAR(3), vigencia_gasto VARCHAR(2), valor DOUBLE, vigencia VARCHAR(4))');
        // El 2 está anulado, el 3 es de otra fecha y la liquidación 9 no es el recaudo 9.
        $this->db->table('teso_ingreso_bienes_servicios')->insert([
            ['id_recibos' => 1, 'id_recaudo' => 9, 'fecha' => '2025-02-01', 'estado' => 'S'],
            ['id_recibos' => 2, 'id_recaudo' => 8, 'fecha' => '2025-02-01', 'estado' => 'N'],
            ['id_recibos' => 3, 'id_recaudo' => 7, 'fecha' => '2024-12-31', 'estado' => 'S'],
        ]);
        foreach ([1 => 7, 2 => 100, 3 => 1000, 9 => 10000] as $recibo => $valor) {
            $this->db->table('pptobienesyservicios')->insert(['idrecibo' => $recibo, 'cuenta' => '1.1.01.01', 'fuente' => '1.2.1', 'productoservicio' => '', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'vigencia_gasto' => '1', 'valor' => $valor, 'vigencia' => '2025']);
        }

        $this->assertSame(477.0, self::filas($this->ejecucion())['C 1.1.01.01 1.2.1 CSF 1']['recaudo']);
    }

    public function test_el_recaudo_con_cpc_suma_en_su_rubro_y_se_desglosa_debajo(): void
    {
        $filas = self::filas($this->ejecucion());

        $this->assertSame(['inicial' => 500.0, 'definitivo' => 500.0, 'recaudo' => 210.0, 'saldo' => 290.0, 'porcentaje' => 42.0], $filas['C 1.1.02.05.001 1.2.1 CSF 1']);
        $this->assertSame(['recaudo' => 120.0, 'saldo' => -120.0], $filas['P 1.1.02.05.001 1.2.1 CSF 1 72252']);
        $this->assertSame(['recaudo' => 80.0, 'saldo' => -80.0], $filas['P 1.1.02.05.001 1.2.1 CSF 1 73270']);
        $this->assertSame(['recaudo' => 5.0, 'saldo' => -5.0], $filas['C 1.1.02.05.001 1.3.2 CSF 1'], 'Un recaudo con CPC sin presupuesto tiene su fila de rubro.');
        $this->assertSame(['recaudo' => 5.0, 'saldo' => -5.0], $filas['P 1.1.02.05.001 1.3.2 CSF 1 82130']);

        $cpc = array_values(array_filter($this->ejecucion()->filas, fn (FilaIngresos $fila): bool => $fila->cpc === '72252'))[0];
        $this->assertSame('Arrendamiento de inmuebles', $cpc->nombreCpc, 'El nombre del CPC de servicios (empieza por 5 a 9).');
    }

    public function test_el_superavit_va_al_rubro_de_su_clasificador(): void
    {
        $ejecucion = $this->ejecucion();
        $filas = self::filas($ejecucion);

        $this->assertSame(['adicion' => 600.0, 'definitivo' => 600.0, 'recaudo' => 600.0, 'porcentaje' => 100.0], $filas['C 1.2.10.02 1.3.2 CSF 1 S1']);
        $this->assertSame(['recaudo' => 50.0, 'saldo' => -50.0], $filas['C 1.2.10.02 1.3.2 CSF 1'], 'El superávit sin clasificador es otro rubro.');
        $superavit = array_values(array_filter($ejecucion->filas, fn (FilaIngresos $fila): bool => $fila->clasificador === 'S1'))[0];
        $this->assertSame('Superávit fiscal', $superavit->nombreClasificador, 'El clasificador 5 de la cuenta es el catálogo de superávit.');
    }

    public function test_los_mayores_y_el_total_suman_los_rubros_que_se_muestran(): void
    {
        $ejecucion = $this->ejecucion();
        $filas = self::filas($ejecucion);

        $this->assertSame(['inicial' => 1200.0, 'adicion' => 300.0, 'reduccion' => 100.0, 'definitivo' => 1400.0, 'recaudo' => 505.0, 'saldo' => 895.0, 'porcentaje' => 36.07], $filas['A 1.1.01'], 'La reducción del rubro que no se muestra no resta.');
        $this->assertSame(1700.0, $filas['A 1.1']['inicial']);
        $this->assertSame(['inicial' => 1700.0, 'adicion' => 900.0, 'reduccion' => 100.0, 'definitivo' => 2500.0, 'recaudo' => 1370.0, 'saldo' => 1130.0, 'porcentaje' => 54.8], $filas['A 1']);
        $this->assertSame($filas['A 1'], $ejecucion->total->completos());
    }

    public function test_ordena_como_texto_con_el_mayor_antes_de_sus_cuentas_y_el_cpc_despues_de_su_rubro(): void
    {
        $orden = array_map(fn (FilaIngresos $fila): string => implode(' ', array_filter([$fila->tipo, $fila->codigo, $fila->fuente, $fila->vigenciaGasto, $fila->cpc, $fila->clasificador], fn (string $parte): bool => $parte !== '')), $this->ejecucion()->filas);

        $this->assertSame([
            'A 1',
            'A 1.1',
            'A 1.1.01',
            'C 1.1.01.01 1.2.1 1',
            'C 1.1.01.01 1.2.1 2',
            'A 1.1.02',
            'A 1.1.02.05',
            'C 1.1.02.05.001 1.2.1 1',
            'P 1.1.02.05.001 1.2.1 1 72252',
            'P 1.1.02.05.001 1.2.1 1 73270',
            'C 1.1.02.05.001 1.3.2 1',
            'P 1.1.02.05.001 1.3.2 1 82130',
            'A 1.2',
            'A 1.2.10',
            'C 1.2.10.02 1.3.2 1',
            'C 1.2.10.02 1.3.2 1 S1',
        ], $orden);
    }

    public function test_deja_fuera_los_recibos_anulados_de_tipo_r_de_otra_vigencia_sin_cuenta_y_sin_fuente(): void
    {
        $this->db->table('pptorecibocajappto')->where('valor', 400)->delete();

        $this->assertSame(70.0, self::filas($this->ejecucion())['C 1.1.01.01 1.2.1 CSF 1']['recaudo'], 'Quedan la nota y las retenciones: ni el anulado (99), ni el de tipo R (77), ni el de 2026 (88), ni el sin fuente (11).');
        $this->assertSame([], array_filter($this->ejecucion()->filas, fn (FilaIngresos $fila): bool => $fila->codigo === ''), 'El recibo sin cuenta no tiene fila.');
    }

    public function test_filtra_por_fechas_medio_vigencia_del_gasto_y_fuentes_exactas(): void
    {
        $this->assertSame(['C 1.1.01.01 1.2.1 CSF 1', 'C 1.1.01.01 1.2.1 CSF 2', 'C 1.1.02.05.001 1.2.1 CSF 1', 'C 1.2.10.02 1.3.2 CSF 1', 'C 1.2.10.02 1.3.2 CSF 1 S1'], array_keys(array_filter(
            self::filas($this->ejecucion(['fecha_final' => '2025-03-31'])),
            fn (string $clave): bool => str_starts_with($clave, 'C'),
            ARRAY_FILTER_USE_KEY,
        )), 'Hasta marzo servicios queda solo con su inicial y no entra el recaudo SGP de agosto.');
        $this->assertSame([], self::filas($this->ejecucion(['medio_pago' => 'SSF'])), 'El único SSF es la reducción que no se muestra.');
        $this->assertSame(['A 1', 'A 1.1', 'A 1.1.01', 'C 1.1.01.01 1.2.1 CSF 2'], array_keys(self::filas($this->ejecucion(['vigencia_gasto' => '2']))));
        $this->assertSame(
            ['A 1', 'A 1.1', 'A 1.1.02', 'A 1.1.02.05', 'C 1.1.02.05.001 1.3.2 CSF 1', 'P 1.1.02.05.001 1.3.2 CSF 1 82130', 'A 1.2', 'A 1.2.10', 'C 1.2.10.02 1.3.2 CSF 1', 'C 1.2.10.02 1.3.2 CSF 1 S1'],
            array_keys(self::filas($this->ejecucion(['fuentes' => ['1.3.2']])))
        );
        $this->assertSame([], self::filas($this->ejecucion(['fuentes' => ['1.3']])), 'La fuente se compara exacta, no como prefijo.');
    }

    public function test_el_nivel_deja_las_cuentas_hasta_esa_profundidad_y_el_total_no_cambia(): void
    {
        $ejecucion = $this->ejecucion(['nivel' => '2']);

        $this->assertSame(['A 1', 'A 1.1', 'A 1.2'], array_keys(self::filas($ejecucion)));
        $this->assertSame($this->ejecucion()->total->completos(), $ejecucion->total->completos());
    }

    public function test_el_clasificador_deja_los_pares_cuenta_fuente_de_sus_rubros_de_captura(): void
    {
        $this->assertSame(['A 1', 'A 1.1', 'A 1.1.01', 'C 1.1.01.01 1.2.1 CSF 1', 'C 1.1.01.01 1.2.1 CSF 2'], array_keys(self::filas($this->ejecucion(['clasificador' => '7']))));
    }

    public function test_nombres_de_fuentes_y_dependencias(): void
    {
        $fila = array_values(array_filter($this->ejecucion()->filas, fn (FilaIngresos $fila): bool => $fila->tipo === 'C'))[0];

        $this->assertSame('ICLD', $fila->nombreFuente, 'El primer nombre de la fuente, como encontrarFuente() de la legacy.');
        $this->assertSame('ADMINISTRACION CENTRAL', $fila->nombreSeccion);
        $this->assertSame('Predial', $fila->nombre, 'El nombre de la última versión del catálogo.');
        $this->assertSame('16', $fila->unidad);
    }

    public function test_las_opciones_y_las_fuentes_de_la_vigencia(): void
    {
        $opciones = $this->query()->opciones();

        $this->assertSame([['codigo' => '16', 'nombre' => 'Alcaldía', 'secciones' => [['codigo' => '16', 'nombre' => 'ADMINISTRACION CENTRAL'], ['codigo' => '9', 'nombre' => 'CONCEJO']]]], $opciones['unidades']);
        $this->assertSame('16', $opciones['unidad']);
        $this->assertSame([['codigo' => '7', 'nombre' => 'Predial ICLD']], $opciones['clasificadores']);
        $this->assertSame(['1', '2', '3', '4', '5', '6', '7', '8', '9'], $opciones['niveles']);
        $this->assertSame(['2025'], $opciones['vigencias']);
        $this->assertSame([['codigo' => '1.2.1', 'nombre' => 'ICLD'], ['codigo' => '1.3.2', 'nombre' => 'SGP']], $this->query()->fuentes('2025'));
        $this->assertSame([['codigo' => '1.2.1', 'nombre' => 'ICLD']], $this->query()->fuentes('2026'), 'En 2026 solo el recibo de 2026.');
    }

    public function test_una_base_que_no_abre_queda_sin_leer(): void
    {
        $bases = [
            new SeccionRed('16', 'Alcaldía', fn (): Connection => $this->db),
            new SeccionRed('20', 'Hospital', fn (): Connection => throw new RuntimeException('sin conexión')),
        ];

        $ejecucion = $this->query($bases)->ejecucion(FiltrosIngresos::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31']));

        $this->assertSame(['20 - Hospital'], $ejecucion->sinLeer);
        $this->assertSame(1370.0, $ejecucion->total->recaudo);
    }

    public function test_suma_las_retenciones_de_industria_y_comercio(): void
    {
        $antes = $this->ejecucion()->total->recaudo;
        $this->db->statement('CREATE TABLE tesoindustriaretenciones_cab (id INT PRIMARY KEY, fecha DATE, estado VARCHAR(1))');
        $this->db->statement('CREATE TABLE tesoindustriaretencione_ppto (idrecibo INT, cuenta VARCHAR(45), fuente VARCHAR(45), seccion_presupuestal VARCHAR(45), medio_pago VARCHAR(3),
            vigencia_gasto VARCHAR(5), valor DOUBLE, vigencia VARCHAR(4), tipo VARCHAR(10), productoservicio VARCHAR(30))');
        $this->db->table('tesoindustriaretenciones_cab')->insert([['id' => 1, 'fecha' => '2025-06-10', 'estado' => 'S'], ['id' => 2, 'fecha' => '2025-06-10', 'estado' => 'N'], ['id' => 3, 'fecha' => '2024-06-10', 'estado' => 'S']]);
        $linea = fn (int $id, float $valor, string $tipo = ''): array => ['idrecibo' => $id, 'cuenta' => '1.1.01.01', 'fuente' => '1.2.9', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF',
            'vigencia_gasto' => '1', 'valor' => $valor, 'vigencia' => '2025', 'tipo' => $tipo, 'productoservicio' => ''];
        $this->db->table('tesoindustriaretencione_ppto')->insert([$linea(1, 60), $linea(2, 8), $linea(1, 9, 'R'), $linea(3, 5)]);

        $this->assertSame($antes + 60.0, $this->ejecucion()->total->recaudo);
        $this->assertContains('1.2.9', array_column($this->query()->fuentes('2025'), 'codigo'));
    }
}
