<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\AuxiliarPresupuestal;

use Modules\Presupuesto\AuxiliarPresupuestal\AuxiliarGastosQuery;
use Modules\Presupuesto\AuxiliarPresupuestal\AuxiliarIngresosQuery;
use Modules\Presupuesto\AuxiliarPresupuestal\AuxiliarPresupuestal;
use Modules\Presupuesto\AuxiliarPresupuestal\FilaAuxiliar;
use Modules\Presupuesto\AuxiliarPresupuestal\FiltrosAuxiliar;
use Modules\Presupuesto\AuxiliarPresupuestal\RubroAuxiliar;
use Modules\Presupuesto\AuxiliarPresupuestal\TercerosAuxiliar;
use PHPUnit\Framework\TestCase;

/**
 * Lo que leen los auxiliares de gastos e ingresos (ver
 * AuxiliarPresupuestalDatabase).
 */
final class AuxiliarPresupuestalQueryTest extends TestCase
{
    use AuxiliarPresupuestalDatabase;

    protected function setUp(): void
    {
        $this->auxiliarDatabase();
    }

    private function filtros(RubroAuxiliar $rubro, string $desde = '2025-01-01', string $hasta = '2025-12-31'): FiltrosAuxiliar
    {
        return new FiltrosAuxiliar($desde, $hasta, $rubro);
    }

    private function gastos(RubroAuxiliar $rubro): AuxiliarPresupuestal
    {
        return (new AuxiliarGastosQuery($this->db, new TercerosAuxiliar($this->db)))->auxiliar($this->filtros($rubro));
    }

    private static function sueldo(): RubroAuxiliar
    {
        return new RubroAuxiliar(RubroAuxiliar::GASTO, '2.1.1.01', '1.2.1', '16', '1', 'CSF');
    }

    private static function proyecto(string $meta = ''): RubroAuxiliar
    {
        return new RubroAuxiliar(RubroAuxiliar::INVERSION, '', '1.2.1', '16', '1', 'CSF', 'B1', '1702001', $meta);
    }

    /**
     * Cada fila como "comprobante | consecutivo | tercero | estado | valor".
     *
     * @return list<string>
     */
    private static function filas(AuxiliarPresupuestal $auxiliar): array
    {
        return array_map(fn (FilaAuxiliar $fila): string => implode(' | ', [$fila->comprobante, $fila->consecutivo, $fila->tercero, $fila->estado, number_format($fila->valor, 2, '.', '')]), $auxiliar->filas);
    }

    /**
     * El orden de la legacy, con una fila por documento; la adición de la
     * cuenta 2.1.1.01.01 entra porque la cuenta se compara por el comienzo.
     */
    public function test_el_auxiliar_de_gastos_sigue_el_orden_de_la_legacy(): void
    {
        $this->assertSame([
            'Presupuesto inicial |  |  |  | 1000.00',
            'Adición | 1-Acuerdo:A-1 |  | Activo | 100.00',
            'Adición | 1-Acuerdo:A-1 |  | Activo | 7.00',
            'Total adición |  |  |  | 107.00',
            'Reducción | 3-Decreto:D-3 |  | Activo | 40.00',
            'Total reducción |  |  |  | 40.00',
            'Credito | 4-Resolucion:R-4 |  | Activo | 30.00',
            'Total creditos |  |  |  | 30.00',
            'Contra credito | 4-Resolucion:R-4 |  | Activo | 10.00',
            'Total contra creditos |  |  |  | 10.00',
            'Definitivo |  |  |  | 1087.00',
            'Disponibilidad | 2 | ALGUIEN | Activo | 200.00',
            'Disponibilidad | 1 | 123-JUAN PEREZ | Activo | 800.00',
            'Total disponibilidad |  |  |  | 1000.00',
            'Compromisos | 1 | 123-JUAN PEREZ | Activo | 700.00',
            'Compromisos | 5 | 999 | Anulado | 0.00',
            'Total compromisos |  |  |  | 700.00',
            'Obligacion | 1 | 456-TIENDA SAS | Activo | 300.00',
            'Obligacion nomina | 1 | 123-JUAN PEREZ | Activo | 700.00',
            'Total obligaciones |  |  |  | 1000.00',
            'Egresos | 1 | 456-TIENDA SAS | Activo | 300.00',
            'Egresos nomina | 1 | 123-JUAN PEREZ | Activo | 650.00',
            'Total egresos |  |  |  | 950.00',
            'Total saldo |  |  |  | 87.00',
        ], self::filas($this->gastos(self::sueldo())));
    }

    /**
     * Un CDP con dos líneas del rubro resta su reversión una vez (la legacy
     * la restaba en cada línea: 700); la reversión de 2026 queda fuera del
     * rango.
     */
    public function test_cada_documento_resta_sus_reversiones_del_rango_una_vez(): void
    {
        $disponibilidades = (new AuxiliarGastosQuery($this->db, new TercerosAuxiliar($this->db)))->disponibilidades($this->filtros(self::sueldo()));

        $this->assertSame(['2' => 200.0, '1' => 800.0], array_column(array_map(fn (FilaAuxiliar $fila): array => [$fila->consecutivo, $fila->valor], $disponibilidades), 1, 0));
        $this->assertSame('presupuesto/procesos/cdp/ver/1?vigencia=2025', $disponibilidades[1]->enlace);
    }

    /**
     * La obligación de nómina es lo del rubro en el RP (la legacy sumaba todo
     * el RP: 1.000).
     */
    public function test_la_obligacion_de_nomina_es_lo_del_rubro_en_el_rp(): void
    {
        $nomina = (new AuxiliarGastosQuery($this->db, new TercerosAuxiliar($this->db)))->nomina($this->filtros(self::sueldo()));

        $this->assertSame(700.0, $nomina[0]->valor);
        $this->assertSame('gestion-humana/procesos/nomina/aprobar/ver/1', $nomina[0]->enlace);
    }

    public function test_el_resumen_de_gastos(): void
    {
        $this->assertSame([
            'Definitivo' => 1087.0,
            'Disponibilidad' => 1000.0,
            'Compromisos' => 700.0,
            'Obligaciones' => 1000.0,
            'Egresos' => 950.0,
            'Saldo' => 87.0,
        ], array_column($this->gastos(self::sueldo())->resumen, 'valor', 'etiqueta'));
    }

    /**
     * El inicial suma CSF y SSF del indicador; sin meta no filtra por meta.
     * El compromiso de inversión resta su reversión (la legacy comparaba la
     * cuenta vacía exacta y no restaba nada).
     */
    public function test_inversion_lee_el_proyecto_y_resta_las_reversiones(): void
    {
        $auxiliar = $this->gastos(self::proyecto());

        $this->assertSame(520.0, $auxiliar->filas[0]->valor);
        $this->assertContains('Compromisos | 7 | 456-TIENDA SAS | Activo | 300.00', self::filas($auxiliar));
        $this->assertNotContains('Compromisos | 1 | 123-JUAN PEREZ | Activo | 700.00', self::filas($auxiliar));
    }

    /**
     * Con meta, el inicial toma las líneas de esa meta y las de meta 0, como
     * la legacy.
     */
    public function test_el_inicial_de_inversion_con_meta(): void
    {
        $this->db->table('ccpproyectospresupuesto_presupuesto')->insert([
            ['codproyecto' => 1, 'id_fuente' => '1.2.1', 'medio_pago' => 'CSF', 'indicador_producto' => '1702001', 'vigencia_gasto' => '1', 'valorcsf' => 3, 'valorssf' => 0, 'metas' => '0'],
            ['codproyecto' => 1, 'id_fuente' => '1.2.1', 'medio_pago' => 'CSF', 'indicador_producto' => '1702001', 'vigencia_gasto' => '1', 'valorcsf' => 9, 'valorssf' => 0, 'metas' => '2'],
        ]);
        $query = new AuxiliarGastosQuery($this->db, new TercerosAuxiliar($this->db));

        $this->assertSame(523.0, $query->inicial($this->filtros(self::proyecto('1')))->valor);
        $this->assertSame(532.0, $query->inicial($this->filtros(self::proyecto()))->valor);
    }

    /**
     * El inicial suma las vigencias de las dos fechas y muestra cuáles.
     */
    public function test_el_inicial_suma_las_vigencias_del_rango(): void
    {
        $inicial = (new AuxiliarGastosQuery($this->db, new TercerosAuxiliar($this->db)))->inicial($this->filtros(self::sueldo(), '2024-06-01'));

        $this->assertSame(1999.0, $inicial->valor);
        $this->assertSame('2024,2025', $inicial->fecha);
    }

    /**
     * El recibo de caja va en una fila, con el tercero de su recaudo; no
     * entran el anulado ni la línea tipo R. La reserva suma su línea (no el
     * valor de la reserva) y la retención del egreso no se repite como pago
     * de vigencias anteriores. El acto finalizado es Activo.
     */
    public function test_el_auxiliar_de_ingresos(): void
    {
        $rubro = new RubroAuxiliar(RubroAuxiliar::INGRESO, '1.1.01', '1.2.1', '16', '1', 'CSF');
        $auxiliar = (new AuxiliarIngresosQuery($this->db, new TercerosAuxiliar($this->db)))->auxiliar($this->filtros($rubro));

        $this->assertSame([
            'Presupuesto inicial |  |  |  | 2000.00',
            'Adición | 5-Acuerdo:A-5 |  | Activo | 100.00',
            'Total adición |  |  |  | 100.00',
            'Total reducción |  |  |  | 0.00',
            'Definitivo |  |  |  | 2100.00',
            'Reservas | 1 |  | Activo | 30.00',
            'Recibo de caja | 1 | 123-JUAN PEREZ |  | 100.00',
            'Egresos | 1 | 456-TIENDA SAS |  | 15.00',
            'Total recaudos |  |  |  | 145.00',
            'Saldo por recaudar |  |  |  | 1955.00',
        ], self::filas($auxiliar));
        $this->assertSame('tesoreria/recaudos/recibos-caja/ver/1', $auxiliar->filas[6]->enlace);
        $this->assertSame(['Definitivo' => 2100.0, 'Recaudos' => 145.0, 'Saldo por recaudar' => 1955.0], array_column($auxiliar->resumen, 'valor', 'etiqueta'));
    }

    /**
     * Si falta la tabla de la que sale el tercero, el recibo se lee igual,
     * sin tercero.
     */
    public function test_sin_la_tabla_del_tercero_el_recibo_se_lee_sin_tercero(): void
    {
        $this->db->statement('DROP TABLE tesorecaudos');
        $rubro = new RubroAuxiliar(RubroAuxiliar::INGRESO, '1.1.01', '1.2.1', '16', '1', 'CSF');
        $recaudos = (new AuxiliarIngresosQuery($this->db, new TercerosAuxiliar($this->db)))->recaudos($this->filtros($rubro));

        $recibo = array_values(array_filter($recaudos, fn (FilaAuxiliar $fila): bool => $fila->comprobante === 'Recibo de caja'))[0];
        $this->assertSame([100.0, '', 'Impuesto'], [$recibo->valor, $recibo->tercero, $recibo->objeto]);
    }

    public function test_un_pago_parcial_sale_por_lo_que_pago(): void
    {
        $this->pagoParcial($this->db, 1, 1, 0.4);
        $filas = self::filas($this->gastos(self::sueldo()));

        $this->assertContains('Egresos | 1 | 456-TIENDA SAS | Activo | 120.00', $filas);
        $this->assertContains('Total egresos |  |  |  | 770.00', $filas);
    }
}
