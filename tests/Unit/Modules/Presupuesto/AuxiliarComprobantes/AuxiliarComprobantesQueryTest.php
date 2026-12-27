<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\AuxiliarComprobantes;

use Modules\Presupuesto\AuxiliarComprobantes\AuxiliarComprobantes;
use Modules\Presupuesto\AuxiliarComprobantes\AuxiliarComprobantesQuery;
use Modules\Presupuesto\AuxiliarComprobantes\Comprobante;
use Modules\Presupuesto\AuxiliarComprobantes\FiltrosComprobantes;
use PHPUnit\Framework\TestCase;

/**
 * Lo que lee el auxiliar por comprobante (ver AuxiliarComprobantesDatabase).
 */
final class AuxiliarComprobantesQueryTest extends TestCase
{
    use AuxiliarComprobantesDatabase;

    protected function setUp(): void
    {
        $this->comprobantesDatabase();
    }

    /**
     * @param  array<string, string>  $mas
     */
    private function auxiliar(string $tipo, array $mas = []): AuxiliarComprobantes
    {
        return (new AuxiliarComprobantesQuery($this->db))->auxiliar(FiltrosComprobantes::desde($mas + [
            'tipo_comprobante' => $tipo, 'fechaIni' => '01/01/2025', 'fechaFin' => '31/12/2025', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF',
            'vigencia_gasto' => '1', 'fuente' => '1.2.1', 'cuenta_f' => '2.1.1', 'bpim_inv' => '', 'programatico_inv' => '',
        ]));
    }

    /**
     * Cada fila como "número mov cuenta cpc valor/reversado".
     *
     * @return list<string>
     */
    private static function filas(AuxiliarComprobantes $auxiliar): array
    {
        return array_map(fn (Comprobante $c): string => trim("{$c->numero} {$c->tipoMovimiento} {$c->cuenta} {$c->cpc}").' '.$c->valor.'/'.$c->valorReversado, $auxiliar->comprobantes);
    }

    /**
     * Una fila por documento y movimiento, con la cuenta de la primera línea.
     * La reversión suma su línea 402 aunque la cabecera sea 401, y el CDP de
     * la dependencia 160 no entra.
     */
    public function test_las_disponibilidades_van_por_documento_y_movimiento(): void
    {
        $auxiliar = $this->auxiliar(FiltrosComprobantes::DISPONIBILIDAD);

        $this->assertSame(['1 201 2.1.1.01 900/0', '1 401 2.1.1.01 0/80'], self::filas($auxiliar));
        $this->assertSame([900.0, 80.0, 820.0], [$auxiliar->valor(), $auxiliar->valorReversado(), $auxiliar->neto()]);
        $this->assertSame(['Sueldos', 'Sueldo'], [$auxiliar->comprobantes[0]->objeto, $auxiliar->comprobantes[0]->nombreCuenta]);
    }

    /**
     * La cadena de un CDP: sus RP, las órdenes y egresos de esos RP (también
     * los anulados, como la legacy) y la nómina con su egreso.
     */
    public function test_la_cadena_de_un_cdp(): void
    {
        $cdp = $this->auxiliar(FiltrosComprobantes::DISPONIBILIDAD)->comprobantes[0];

        $this->assertSame([['1'], ['1', '2'], ['10', '11'], ['7'], ['20', '21'], ['30']], [$cdp->cdps, $cdp->rps, $cdp->obligaciones, $cdp->nominas, $cdp->egresos, $cdp->egresosNomina]);
    }

    public function test_con_detalle_por_cuenta_cada_cuenta_es_una_fila(): void
    {
        $this->assertSame(
            ['1 201 2.1.1.01 600/0', '1 201 2.1.1.02 300/0', '1 401 2.1.1.01 0/50', '1 401 2.1.1.02 0/30'],
            self::filas($this->auxiliar(FiltrosComprobantes::DISPONIBILIDAD, ['por_cuenta' => '1'])),
        );
    }

    /**
     * Sin un 201 del rubro en el rango, la ejecución de funcionamiento no
     * cuenta sus reversiones: el auxiliar tampoco.
     */
    public function test_en_funcionamiento_sin_documento_en_el_rango_no_hay_nada(): void
    {
        $this->assertSame([], $this->auxiliar(FiltrosComprobantes::DISPONIBILIDAD, ['fechaIni' => '2025-05-01'])->comprobantes);
    }

    public function test_los_compromisos_con_su_cdp_y_el_nombre_del_cpc(): void
    {
        $auxiliar = $this->auxiliar(FiltrosComprobantes::COMPROMISO);

        $this->assertSame(['1 201 2.1.1.01 700/0', '2 201 2.1.1.01 62151 100/0'], self::filas($auxiliar));
        $this->assertSame([['1'], ['7'], ['30']], [$auxiliar->comprobantes[0]->cdps, $auxiliar->comprobantes[0]->nominas, $auxiliar->comprobantes[0]->egresosNomina]);
        $this->assertSame('62151 - Comercio al por menor', $auxiliar->comprobantes[1]->cpcMostrado());
    }

    /**
     * Las órdenes sin la anulada, y la obligación de nómina: el RP de la
     * nómina aprobada, una vez aunque se aprobó dos veces, con el número de
     * la nómina.
     */
    public function test_las_obligaciones_son_las_ordenes_y_las_nominas(): void
    {
        $auxiliar = $this->auxiliar(FiltrosComprobantes::OBLIGACION);

        $this->assertSame(['10 201 2.1.1.01 62151 100/0', '7 201 2.1.1.01 700/0'], self::filas($auxiliar));
        [$orden, $nomina] = $auxiliar->comprobantes;
        $this->assertSame([['1'], ['2'], ['10'], ['20', '21']], [$orden->cdps, $orden->rps, $orden->obligaciones, $orden->egresos]);
        $this->assertTrue($nomina->esNomina());
        $this->assertSame([['1'], ['1'], ['7'], ['30'], 'Nómina de febrero'], [$nomina->cdps, $nomina->rps, $nomina->nominas, $nomina->egresosNomina, $nomina->objeto]);
    }

    /**
     * El egreso anulado no entra; el de nómina suma lo devengado sin los
     * descuentos (tipo SE).
     */
    public function test_los_egresos_y_los_egresos_de_nomina(): void
    {
        $auxiliar = $this->auxiliar(FiltrosComprobantes::EGRESO);

        $this->assertSame(['20 201 2.1.1.01 62151 100/0', '30 201 2.1.1.01 450/0'], self::filas($auxiliar));
        [$egreso, $nomina] = $auxiliar->comprobantes;
        $this->assertSame([['1'], ['2'], ['10'], ['20']], [$egreso->cdps, $egreso->rps, $egreso->obligaciones, $egreso->egresos]);
        $this->assertSame([['1'], ['1'], ['7'], ['30']], [$nomina->cdps, $nomina->rps, $nomina->nominas, $nomina->egresosNomina]);
    }

    /**
     * En inversión, sin cuenta se lee la 2.3, y solo entran los documentos
     * con su 201 en el rango: la reversión del CDP 4, de enero, no resta.
     */
    public function test_en_inversion_solo_entran_los_documentos_del_rango(): void
    {
        $auxiliar = $this->auxiliar(FiltrosComprobantes::DISPONIBILIDAD, ['fechaIni' => '2025-02-01', 'cuenta_f' => '', 'bpim_inv' => 'B1', 'programatico_inv' => '1702001']);

        $this->assertSame(['5 201 2.3.2.02 400/0'], self::filas($auxiliar));
        $this->assertSame('Indicador 1702001 · BPIN B1 · Cuenta 2.3', $auxiliar->rubro());

        $todoElAnio = $this->auxiliar(FiltrosComprobantes::DISPONIBILIDAD, ['cuenta_f' => '', 'bpim_inv' => 'B1', 'programatico_inv' => '1702001']);
        $this->assertSame(['4 201 2.3.2.02 250/0', '4 401 2.3.2.02 0/100', '5 201 2.3.2.02 400/0'], self::filas($todoElAnio));
    }

    /**
     * Las líneas sin BPIN son las de funcionamiento: el CDP de inversión no
     * entra en la cuenta 2.
     */
    public function test_sin_bpin_no_entran_las_lineas_de_inversion(): void
    {
        $this->assertSame(['1 201 2.1.1.01 900/0', '1 401 2.1.1.01 0/80'], self::filas($this->auxiliar(FiltrosComprobantes::DISPONIBILIDAD, ['cuenta_f' => '2'])));
    }

    public function test_los_nombres_del_encabezado(): void
    {
        $this->assertSame(
            'Fuente 1.2.1 ICLD · Dependencia 16 ADMINISTRACION CENTRAL · Vig. gasto 1 Vigencia actual · Medio CSF',
            $this->auxiliar(FiltrosComprobantes::DISPONIBILIDAD)->clasificadores(),
        );
    }

    public function test_un_pago_parcial_sale_por_lo_que_pago(): void
    {
        $this->pagoParcial($this->db, 20, 10, 0.4);

        $this->assertSame('20 201 2.1.1.01 62151 40/0', self::filas($this->auxiliar(FiltrosComprobantes::EGRESO))[0]);
    }
}
