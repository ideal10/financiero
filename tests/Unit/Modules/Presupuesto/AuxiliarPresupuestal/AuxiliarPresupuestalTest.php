<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\AuxiliarPresupuestal;

use App\Pdf\Issuer;
use Modules\Presupuesto\AuxiliarPresupuestal\AuxiliarIngresosQuery;
use Modules\Presupuesto\AuxiliarPresupuestal\AuxiliarPresupuestal;
use Modules\Presupuesto\AuxiliarPresupuestal\AuxiliarPresupuestalPdf;
use Modules\Presupuesto\AuxiliarPresupuestal\AuxiliarPresupuestalSpreadsheet;
use Modules\Presupuesto\AuxiliarPresupuestal\FilaAuxiliar;
use Modules\Presupuesto\AuxiliarPresupuestal\FiltrosAuxiliar;
use Modules\Presupuesto\AuxiliarPresupuestal\InvalidAuxiliar;
use Modules\Presupuesto\AuxiliarPresupuestal\RubroAuxiliar;
use PHPUnit\Framework\TestCase;

/**
 * El rubro, los filtros, las filas y los archivos del auxiliar, sin base.
 */
final class AuxiliarPresupuestalTest extends TestCase
{
    /**
     * Los enlaces de los reportes de ejecución: la cuenta con `_` y, a veces,
     * el CPC al final, que no se usa.
     */
    public function test_lee_el_rubro_de_gastos_e_ingresos_de_un_enlace(): void
    {
        $gasto = RubroAuxiliar::desdeEnlace('2.1.1.01_01-1.2.1-16-1-csf-62151', 'rubro_gasto');
        $this->assertSame(['gasto', '2.1.1.01-01', '1.2.1', '16', '1', 'CSF'], [$gasto->clase, $gasto->cuenta, $gasto->fuente, $gasto->dependencia, $gasto->vigenciaGasto, $gasto->medioPago]);

        $ingreso = RubroAuxiliar::desdeEnlace('1.1.01-1.2.1-16-1-CSF', 'rubro_ingreso');
        $this->assertSame([RubroAuxiliar::INGRESO, '1.1.01'], [$ingreso->clase, $ingreso->cuenta]);
    }

    public function test_lee_el_rubro_de_inversion_con_y_sin_meta(): void
    {
        $sinMeta = RubroAuxiliar::desdeEnlace('1702001-B1-1.2.1-16-1-CSF', 'proyecto_bpin');
        $this->assertSame(['inversion', '', 'B1', '1702001', '', '1.2.1'], [$sinMeta->clase, $sinMeta->cuenta, $sinMeta->bpin, $sinMeta->indicador, $sinMeta->meta, $sinMeta->fuente]);

        $conMeta = RubroAuxiliar::desdeEnlace('1702001-B1-3-1.2.1-16-1-SSF', 'proyecto_bpin');
        $this->assertSame(['3', '1.2.1', 'SSF'], [$conMeta->meta, $conMeta->fuente, $conMeta->medioPago]);
    }

    public function test_un_enlace_que_no_se_puede_leer_no_da_rubro(): void
    {
        $this->assertNull(RubroAuxiliar::desdeEnlace('', 'rubro_gasto'));
        $this->assertNull(RubroAuxiliar::desdeEnlace('2.1.1.01-1.2.1-16', 'rubro_gasto'));
        $this->assertNull(RubroAuxiliar::desdeEnlace('1702001-B1-16-1-CSF', 'proyecto_bpin'));
        $this->assertNull(RubroAuxiliar::desdeEnlace('2.1.1.01-1.2.1-16-1-CSF', 'otro'));
    }

    /**
     * El enlace es el inverso de desdeEnlace(): la cuenta con `_`, y la meta
     * solo si la hay.
     */
    public function test_el_enlace_del_rubro_se_vuelve_a_leer(): void
    {
        $gasto = new RubroAuxiliar(RubroAuxiliar::GASTO, '2.1.1.01-01', '1.2.1', '16', '1', 'CSF');
        $this->assertSame(['rubro' => '2.1.1.01_01-1.2.1-16-1-CSF', 'tipo' => 'rubro_gasto'], $gasto->enlace());
        $this->assertEquals($gasto, RubroAuxiliar::desdeEnlace(...array_values($gasto->enlace())));

        $proyecto = new RubroAuxiliar(RubroAuxiliar::INVERSION, '', '1.2.1', '16', '1', 'SSF', 'B1', '1702001');
        $this->assertSame(['rubro' => '1702001-B1-1.2.1-16-1-SSF', 'tipo' => 'proyecto_bpin'], $proyecto->enlace());
        $conMeta = new RubroAuxiliar(RubroAuxiliar::INVERSION, '', '1.2.1', '16', '1', 'CSF', 'B1', '1702001', '3');
        $this->assertEquals($conMeta, RubroAuxiliar::desdeEnlace(...array_values($conMeta->enlace())));
        $this->assertSame('rubro_ingreso', (new RubroAuxiliar(RubroAuxiliar::INGRESO, '1.1.01', '1.2.1', '16', '1', 'CSF'))->enlace()['tipo']);
    }

    /**
     * La URL de ccp-auxiliarGastosCuenta.php: gastos con sus parámetros, o
     * la llave del proyecto en `cuenta`. "Todos" (0) no es un rubro.
     */
    public function test_lee_el_rubro_de_la_url_vieja_del_auxiliar_por_cuenta(): void
    {
        $gasto = RubroAuxiliar::desdeAuxiliarCuenta(['vig' => '1', 'sec' => '16', 'cuenta' => '2.1.1.01', 'fuente' => '1.2.1', 'medio' => 'csf', 'fechaIni' => '01/01/2025']);
        $this->assertSame(['gasto', '2.1.1.01', '1.2.1', '16', '1', 'CSF'], [$gasto?->clase, $gasto?->cuenta, $gasto?->fuente, $gasto?->dependencia, $gasto?->vigenciaGasto, $gasto?->medioPago]);

        $proyecto = RubroAuxiliar::desdeAuxiliarCuenta(['vig' => '1', 'sec' => '16', 'cuenta' => '1702001-B1-1.2.1-16-1-CSF', 'fuente' => '1.2.1', 'medio' => 'CSF']);
        $this->assertSame(['inversion', 'B1', '1702001'], [$proyecto?->clase, $proyecto?->bpin, $proyecto?->indicador]);

        $this->assertNull(RubroAuxiliar::desdeAuxiliarCuenta(['vig' => '0', 'sec' => '16', 'cuenta' => '2.1.1.01', 'fuente' => '1.2.1', 'medio' => 'CSF']));
        $this->assertNull(RubroAuxiliar::desdeAuxiliarCuenta(['vig' => '1', 'sec' => '0', 'cuenta' => '2.1.1.01', 'fuente' => '1.2.1', 'medio' => 'CSF']));
        $this->assertNull(RubroAuxiliar::desdeAuxiliarCuenta(['vig' => '1', 'sec' => '16', 'cuenta' => '2.1.1.01', 'fuente' => '1.2.1', 'medio' => '0']));
        $this->assertNull(RubroAuxiliar::desdeAuxiliarCuenta([]));
    }

    public function test_los_filtros_del_formulario(): void
    {
        $filtros = FiltrosAuxiliar::desde(['fecha_inicial' => '01/12/2024', 'fecha_final' => '2025-03-31', 'clase' => 'inversion', 'cuenta' => '2.3', 'fuente' => '1.2.1',
            'dependencia' => '16', 'vigencia_gasto' => '1', 'medio_pago' => 'csf', 'bpin' => 'B1', 'indicador' => '1702001', 'meta' => '']);

        $this->assertSame(['2024-12-01', '2025-03-31', ['2024', '2025']], [$filtros->fechaInicial, $filtros->fechaFinal, $filtros->vigencias()]);
        $this->assertSame('', $filtros->rubro->cuenta, 'En inversión la cuenta no filtra.');
        $this->assertSame('01/12/2024 a 31/03/2025', $filtros->rango());
    }

    public function test_los_filtros_sin_fechas_ni_rubro_no_sirven(): void
    {
        try {
            FiltrosAuxiliar::desde(['fecha_inicial' => '2025-02-01', 'fecha_final' => '2025-01-01', 'clase' => 'gasto', 'medio_pago' => 'XX']);
            $this->fail('Debió rechazar los filtros.');
        } catch (InvalidAuxiliar $error) {
            $this->assertSame(['fecha_final', 'rubro'], array_keys($error->errors));
            $this->assertSame(['Seleccione el rubro.', 'El rubro no tiene fuente.', 'El medio de pago es CSF o SSF.'], $error->errors['rubro']);
        }
    }

    public function test_la_fila_muestra_la_fecha_en_dd_mm_aaaa(): void
    {
        $this->assertSame('05/03/2025', (new FilaAuxiliar(FilaAuxiliar::DOCUMENTO, 'Egresos', 1.0, fecha: '2025-03-05 10:00:00'))->fechaMostrada());
        $this->assertSame('2025', (new FilaAuxiliar(FilaAuxiliar::DOCUMENTO, 'Presupuesto inicial', 1.0, fecha: '2025'))->fechaMostrada());
    }

    public function test_el_pdf_y_el_excel_se_arman(): void
    {
        $issuer = new Issuer('Municipio de prueba', '800.000.000-1');
        $auxiliar = self::auxiliar();

        $this->assertSame('2.1.1.01-1.2.1-16-1-CSF Sueldo -1.2.1-ICLD', $auxiliar->nombreRubro());
        $this->assertSame('auxiliar-gastos-2025-01-01-2025-12-31.pdf', $auxiliar->nombreArchivo('pdf'));
        $this->assertSame('Fuente 1.2.1 ICLD · Dependencia 16 ADMINISTRACION · Vig. gasto 1 Vigencia actual · CSF', AuxiliarPresupuestalPdf::clasificadores($auxiliar));
        $this->assertStringStartsWith('%PDF', (new AuxiliarPresupuestalPdf($issuer, $auxiliar))->build()->render()->Output('', 'S'));

        $hoja = (new AuxiliarPresupuestalSpreadsheet($issuer, $auxiliar, '20/12/2026 10:00'))->build()->getActiveSheet();
        $this->assertSame('Auxiliar de gastos', $hoja->getTitle());
        $valores = [];
        foreach ($hoja->getRowIterator() as $fila) {
            $valores[(string) $hoja->getCell('A'.$fila->getRowIndex())->getValue()] = [$hoja->getCell('C'.$fila->getRowIndex())->getValue(), $hoja->getCell('G'.$fila->getRowIndex())->getValue()];
        }
        $this->assertSame(['123-JUAN PEREZ', 800], [$valores['Disponibilidad'][0], (int) $valores['Disponibilidad'][1]]);
        $this->assertSame(200, (int) $valores['Total saldo'][1]);
    }

    private static function auxiliar(): AuxiliarPresupuestal
    {
        return new AuxiliarPresupuestal(
            new FiltrosAuxiliar('2025-01-01', '2025-12-31', new RubroAuxiliar(RubroAuxiliar::GASTO, '2.1.1.01', '1.2.1', '16', '1', 'CSF')),
            [
                new FilaAuxiliar(FilaAuxiliar::DOCUMENTO, 'Presupuesto inicial', 1000.0, fecha: '2025'),
                FilaAuxiliar::total('Definitivo', 1000.0),
                new FilaAuxiliar(FilaAuxiliar::DOCUMENTO, 'Disponibilidad', 800.0, '1', '123-JUAN PEREZ', 'Sueldos', '2025-02-01', 'Activo', 'presupuesto/procesos/cdp/ver/1?vigencia=2025'),
                FilaAuxiliar::total('Total saldo', 200.0),
            ],
            [['etiqueta' => 'Definitivo', 'valor' => 1000.0], ['etiqueta' => 'Saldo', 'valor' => 200.0]],
            ['rubro' => '2.1.1.01-1.2.1-16-1-CSF', 'nombre_rubro' => 'Sueldo -1.2.1-ICLD', 'nombre_fuente' => 'ICLD', 'nombre_dependencia' => 'ADMINISTRACION', 'nombre_vigencia' => 'Vigencia actual'],
        );
    }

    /**
     * Cada recaudo abre su documento en una pantalla que existe: una ruta o,
     * si todavía no se ha migrado, su página.
     */
    public function test_los_enlaces_de_los_recaudos_abren_pantallas_que_existen(): void
    {
        $raiz = dirname(__DIR__, 5);
        $rutas = implode('', array_map(file_get_contents(...), glob($raiz.'/routes/*.php') ?: []));
        $enlaces = array_column(AuxiliarIngresosQuery::RECAUDOS, 'enlace', 'linea');

        $this->assertSame('tesoreria/recaudos/ingresos-internos/ver/{id}', $enlaces['pptosinrecibocajappto']);
        $this->assertSame('tesoreria/recaudos/bienes-servicios/ver/{id}', $enlaces['pptobienesyservicios']);
        foreach ($enlaces as $linea => $enlace) {
            if (str_contains($enlace, '/')) {
                $this->assertStringContainsString("'".str_replace('{id}', '{', $enlace), $rutas, $linea);
            } else {
                $this->assertFileExists($raiz.'/'.basename(explode('?', $enlace)[0], '.php').'.php', $linea);
            }
        }
    }
}
