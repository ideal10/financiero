<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ValorRpRubros;

use App\Pdf\Issuer;
use Modules\Presupuesto\ValorRpRubros\FilaValorRp;
use Modules\Presupuesto\ValorRpRubros\FiltrosValorRpRubros;
use Modules\Presupuesto\ValorRpRubros\ValorRpRubros;
use Modules\Presupuesto\ValorRpRubros\ValorRpRubrosQuery;
use Modules\Presupuesto\ValorRpRubros\ValorRpRubrosSpreadsheet;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Presupuesto\ConsolidadoRp\ConsolidadoRpDatabase;

/**
 * El valor de los RP de ConsolidadoRpDatabase por rubro.
 */
final class ValorRpRubrosQueryTest extends TestCase
{
    use ConsolidadoRpDatabase;

    protected function setUp(): void
    {
        $this->consolidadoDatabase();
        foreach ([
            'ALTER TABLE cuentasccpet ADD COLUMN version INT NOT NULL DEFAULT 7',
            'ALTER TABLE ccpproyectospresupuesto ADD COLUMN vigencia INT NOT NULL DEFAULT 2025',
            'CREATE TABLE ccpet_fuentes (id_fuente VARCHAR(11), fuente_financiacion VARCHAR(140))',
        ] as $sql) {
            $this->db->statement($sql);
        }
        $this->db->table('ccpetproductos')->insert(['codigo_indicador' => '1702001000', 'indicador_producto' => 'Vías mejoradas']);
        $this->db->table('ccpproyectospresupuesto')->insert(['codigo' => 'B1', 'nombre' => 'Vías de otro año', 'vigencia' => 2024]);
    }

    private function reporte(string $inicial = '2025-01-01', string $final = '2025-12-31'): ValorRpRubros
    {
        return (new ValorRpRubrosQuery($this->db))->reporte(new FiltrosValorRpRubros($inicial, $final));
    }

    /**
     * Cada fila como "vigencia/rp cuenta valor".
     *
     * @return list<string>
     */
    private static function filas(ValorRpRubros $reporte): array
    {
        return array_map(static fn (FilaValorRp $f): string => "{$f->vigencia}/{$f->rp} {$f->rubro} {$f->valor}", $reporte->filas);
    }

    public function test_una_fila_por_rp_y_rubro_sin_lo_reversado(): void
    {
        $reporte = $this->reporte();

        $this->assertSame(['2025/1 2.1.1.01-1.2.1 950', '2025/1 2.1.1.02-1.2.1 300', '2025/2 2.1.1.01-1.2.1 600', '2025/3 17.02.1100.001.000-B1-1.2.1 800'], self::filas($reporte));
        $this->assertSame([2650.0, 3], [$reporte->total(), $reporte->cantidadRp()]);
    }

    /**
     * El rubro sigue la configuración de rubros, sin la meta aunque la
     * entidad la maneje: una fila puede juntar varias.
     */
    public function test_el_rubro_se_escribe_segun_la_configuracion(): void
    {
        $this->configurarRubros();

        $this->assertSame(
            ['2025/1 2.1.1.01-16 950', '2025/1 2.1.1.02-160 300', '2025/2 2.1.1.01-16 600', '2025/3 B1-1.2.1-16-1-CSF 800'],
            self::filas($this->reporte()),
        );
    }

    /** La reversión es de junio: resta aunque el rango termine en febrero. */
    public function test_resta_las_reversiones_posteriores_al_rango(): void
    {
        $this->assertSame(['2025/1 2.1.1.01-1.2.1 950', '2025/1 2.1.1.02-1.2.1 300'], self::filas($this->reporte(final: '2025-02-28')));
    }

    public function test_el_cpc_no_separa_filas_y_un_rp_reversado_del_todo_sale_en_cero(): void
    {
        $linea = fn (int $rp, string $cuenta, float $valor, string $cpc, string $tipo): array => ['consvigencia' => $rp, 'vigencia' => '2025', 'cuenta' => $cuenta, 'valor' => $valor, 'productoservicio' => $cpc, 'tipo_mov' => $tipo,
            'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'codigo_vigenciag' => '1', 'medio_pago' => 'CSF'];
        $this->db->table('ccpetrp_detalle')->insert([$linea(2, '2.1.1.02', 10, '01', '201'), $linea(2, '2.1.1.02', 20, '02', '201'), $linea(2, '2.1.1.02', 30, '01', '401')]);

        $this->assertContains('2025/2 2.1.1.02-1.2.1 0', self::filas($this->reporte()));
    }

    public function test_los_rp_del_mismo_numero_de_dos_anios_no_se_juntan(): void
    {
        $filas = self::filas($this->reporte('', ''));

        $this->assertCount(5, $filas);
        $this->assertContains('2025/1 2.1.1.01-1.2.1 950', $filas);
        $this->assertContains('2026/1 2.1.1.01-1.2.1 90', $filas);
        $this->assertSame(['2026/1 2.1.1.01-1.2.1 90'], self::filas($this->reporte('2026-01-01', '')));
    }

    public function test_los_datos_del_rp_y_los_nombres(): void
    {
        $filas = $this->reporte()->filas;

        $this->assertSame([
            'fecha' => '01/02/2025', 'rubro' => '2.1.1.01-1.2.1', 'nombreRubro' => 'Sueldo', 'fuente' => '1.2.1', 'nombreFuente' => 'ICLD', 'rp' => '1', 'vigencia' => '2025', 'cdp' => '11',
            'tercero' => '123 - JUAN PEREZ', 'contrato' => 'C-1', 'objeto' => 'Objeto 1', 'valor' => 950.0,
        ], $filas[0]->toArray());
        $this->assertSame('999 - ', $filas[2]->tercero);
        $this->assertSame('Vías mejoradas - Vías - ICLD - Vigencia actual', $filas[3]->nombreRubro);
    }

    public function test_una_cuenta_con_un_espacio_al_final_es_la_misma(): void
    {
        $this->db->table('ccpetrp_detalle')->where(['cuenta' => '2.1.1.01', 'tipo_mov' => '201'])->update(['cuenta' => '2.1.1.01 ']);
        $fila = $this->reporte()->filas[0];

        $this->assertSame(['2.1.1.01-1.2.1', 'Sueldo', 950.0], [$fila->rubro, $fila->nombreRubro, $fila->valor]);
    }

    public function test_el_nombre_de_la_cuenta_es_el_de_su_ultima_version(): void
    {
        $this->db->table('cuentasccpet')->where('codigo', '2.1.1.02')->update(['version' => 5]);
        $this->db->table('cuentasccpet')->insert(['codigo' => '2.1.1.01', 'nombre' => 'Sueldo viejo', 'tipo' => 'C', 'version' => 3]);
        $filas = $this->reporte()->filas;

        $this->assertSame(['Sueldo', 'Prima'], [$filas[0]->nombreRubro, $filas[1]->nombreRubro]);
    }

    public function test_el_excel_trae_las_filas_y_el_total(): void
    {
        $hoja = (new ValorRpRubrosSpreadsheet(new Issuer('Municipio', '1'), $this->reporte(), '01/01/2026'))->build()->getActiveSheet();
        $filas = $hoja->toArray(null, false, false);

        $this->assertCount(4, array_filter($filas, fn (array $fila): bool => in_array('1.2.1', $fila, true)));
        $this->assertCount(1, array_filter($filas, fn (array $fila): bool => in_array('TOTAL', $fila, true)));
    }
}
