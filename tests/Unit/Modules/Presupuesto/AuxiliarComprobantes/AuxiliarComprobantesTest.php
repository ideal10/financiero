<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\AuxiliarComprobantes;

use App\Pdf\Issuer;
use Modules\Presupuesto\AuxiliarComprobantes\AuxiliarComprobantes;
use Modules\Presupuesto\AuxiliarComprobantes\AuxiliarComprobantesPdf;
use Modules\Presupuesto\AuxiliarComprobantes\AuxiliarComprobantesSpreadsheet;
use Modules\Presupuesto\AuxiliarComprobantes\Comprobante;
use Modules\Presupuesto\AuxiliarComprobantes\FiltrosComprobantes;
use Modules\Presupuesto\AuxiliarComprobantes\InvalidAuxiliarComprobantes;
use PHPUnit\Framework\TestCase;

/**
 * Los filtros, las filas y los archivos del auxiliar por comprobante, sin
 * base.
 */
final class AuxiliarComprobantesTest extends TestCase
{
    /**
     * Los parámetros de la legacy: fechas dd/mm/aaaa, y -1 o "todos" no
     * filtran.
     */
    public function test_lee_los_parametros_de_la_legacy(): void
    {
        $filtros = FiltrosComprobantes::desde(['tipo_comprobante' => 'compromiso', 'fechaIni' => '01/12/2024', 'fechaFin' => '2025-03-31', 'seccion_presupuestal' => '-1',
            'medio_pago' => 'todos', 'vigencia_gasto' => '1', 'fuente' => '1.2.1', 'cuenta_f' => '2.1', 'vigencia_fiscal' => '1999']);

        $this->assertSame(['compromiso', '2024-12-01', '2025-03-31', '', '', '1', '1.2.1', '2.1'], [$filtros->tipo, $filtros->fechaInicial, $filtros->fechaFinal, $filtros->dependencia,
            $filtros->medioPago, $filtros->vigenciaGasto, $filtros->fuente, $filtros->cuenta]);
        $this->assertSame(['2024', '2025'], $filtros->vigencias());
        $this->assertFalse($filtros->esInversion());
        $this->assertFalse($filtros->porCuenta);
    }

    public function test_un_proyecto_sin_cuenta_lee_la_inversion(): void
    {
        $filtros = FiltrosComprobantes::desde(['tipo_comprobante' => 'egreso', 'fechaIni' => '2025-01-01', 'fechaFin' => '2025-12-31', 'bpim_inv' => 'B1', 'programatico_inv' => '1702001', 'por_cuenta' => '1']);

        $this->assertSame(['2.3', true, true], [$filtros->cuenta, $filtros->esInversion(), $filtros->porCuenta]);
        $this->assertSame('2.3', FiltrosComprobantes::desde($filtros->toQuery())->cuenta);
    }

    public function test_rechaza_un_tipo_o_unas_fechas_que_no_sirven(): void
    {
        try {
            FiltrosComprobantes::desde(['tipo_comprobante' => 'recaudo', 'fechaIni' => '2025-02-01', 'fechaFin' => '2025-01-01']);
            $this->fail('Debió rechazar los filtros.');
        } catch (InvalidAuxiliarComprobantes $error) {
            $this->assertSame(['tipo_comprobante', 'fechaFin'], array_keys($error->errors));
        }
        $this->expectException(InvalidAuxiliarComprobantes::class);
        FiltrosComprobantes::desde(['tipo_comprobante' => 'egreso', 'fechaIni' => '31/02/2025', 'fechaFin' => '2025-03-01']);
    }

    /**
     * Las columnas CxP y Egreso: las órdenes y egresos o, si no hay, los de
     * nómina.
     */
    public function test_las_cuentas_por_pagar_y_los_pagos(): void
    {
        $orden = self::comprobante(obligaciones: ['10'], nominas: ['7'], egresos: [], egresosNomina: ['30']);

        $this->assertSame([['10'], ['30']], [$orden->cuentasPorPagar(), $orden->pagos()]);
        $this->assertSame(['05/03/2025', '2.1.1.01 - Sueldo', ''], [$orden->fechaMostrada(), $orden->cuentaMostrada(), $orden->cpcMostrado()]);
    }

    public function test_el_pdf_y_el_excel_se_arman(): void
    {
        $issuer = new Issuer('Municipio de prueba', '800.000.000-1');
        $auxiliar = new AuxiliarComprobantes(
            FiltrosComprobantes::desde(['tipo_comprobante' => 'disponibilidad', 'fechaIni' => '2025-01-01', 'fechaFin' => '2025-12-31', 'fuente' => '1.2.1', 'cuenta_f' => '2.1.1.01']),
            [self::comprobante(), self::comprobante(valor: 0.0, reversado: 50.0)],
            ['fuente' => 'ICLD'],
        );

        $this->assertSame('Auxiliar por comprobante - Disponibilidades', $auxiliar->titulo());
        $this->assertSame([['etiqueta' => 'Valor', 'valor' => 900.0], ['etiqueta' => 'Reversado', 'valor' => 50.0], ['etiqueta' => 'Neto', 'valor' => 850.0]], $auxiliar->resumen());
        $this->assertSame('auxiliar-comprobantes-disponibilidad-2025-01-01-2025-12-31.xlsx', $auxiliar->nombreArchivo('xlsx'));
        $this->assertStringStartsWith('%PDF', (new AuxiliarComprobantesPdf($issuer, $auxiliar))->build()->render()->Output('', 'S'));

        $hoja = (new AuxiliarComprobantesSpreadsheet($issuer, $auxiliar, '21/12/2026 10:00'))->build()->getActiveSheet();
        $filas = [];
        foreach ($hoja->getRowIterator() as $fila) {
            $indice = $fila->getRowIndex();
            $filas[] = array_map(fn (string $columna): mixed => $hoja->getCell($columna.$indice)->getValue(), ['A', 'G', 'H', 'I', 'K', 'L']);
        }
        $this->assertContains(['1', 900, 0, '1', '10', '30'], array_map(fn (array $f): array => [(string) $f[0], (int) $f[1], (int) $f[2], (string) $f[3], (string) $f[4], (string) $f[5]], $filas));
        $total = array_values(array_filter($filas, fn (array $f): bool => $f[0] === 'Total'))[0];
        $this->assertSame([900, 50], [(int) $total[1], (int) $total[2]]);
    }

    /**
     * @param  list<string>  $obligaciones
     * @param  list<string>  $nominas
     * @param  list<string>  $egresos
     * @param  list<string>  $egresosNomina
     */
    private static function comprobante(float $valor = 900.0, float $reversado = 0.0, array $obligaciones = ['10'], array $nominas = [], array $egresos = [], array $egresosNomina = ['30']): Comprobante
    {
        return new Comprobante(
            Comprobante::DOCUMENTO,
            '1',
            '2025',
            '2025-03-05',
            'Sueldos',
            '201',
            '2.1.1.01',
            'Sueldo',
            '',
            '',
            $valor,
            $reversado,
            ['1'],
            ['1'],
            $obligaciones,
            $nominas,
            $egresos,
            $egresosNomina
        );
    }
}
