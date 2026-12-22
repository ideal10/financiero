<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ConsolidadoCdp;

use Modules\Presupuesto\ConsolidadoCdp\ConsolidadoCdp;
use Modules\Presupuesto\ConsolidadoCdp\ConsolidadoCdpQuery;
use Modules\Presupuesto\ConsolidadoCdp\FilaConsolidadoCdp;
use Modules\Presupuesto\ConsolidadoRp\ConsolidadoRpQuery;
use Modules\Presupuesto\ConsolidadoRp\FiltrosConsolidadoRp;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Presupuesto\ConsolidadoRp\ConsolidadoRpDatabase;

/**
 * Lo que lee el reporte de disponibilidades, sobre los RP de
 * ConsolidadoRpDatabase (el RP n es del CDP n + 10), con estos CDP de 2025:
 *
 * - 11 (enero): 700 y 500 en 2.1.1.01, reversado en 100 (junio, cabecera 401
 *   con línea 402), y 300 en 2.1.1.02, de la dependencia 160. Además del RP 1
 *   tiene el RP 4, de 120;
 * - 12 (febrero): 700 en 2.1.1.01;
 * - 13 (abril): inversión B1 con meta 5, 800;
 * - 14 (abril): anulado;
 * y el 11 de 2026, de 90.
 */
final class ConsolidadoCdpQueryTest extends TestCase
{
    use ConsolidadoRpDatabase;

    protected function setUp(): void
    {
        $this->consolidadoDatabase();
        $this->db->statement('CREATE TABLE ccpetcdp (id_cdp INT NOT NULL AUTO_INCREMENT PRIMARY KEY, consvigencia SMALLINT, vigencia SMALLINT, fecha DATE, estado VARCHAR(1), solicita VARCHAR(200), objeto VARCHAR(800), tipo_mov VARCHAR(3))');
        $this->db->statement('CREATE TABLE ccpetcdp_detalle LIKE ccpetrp_detalle');

        $cdp = fn (int $numero, string $fecha, string $estado = 'C', string $tipo = '201'): array => ['consvigencia' => $numero, 'vigencia' => substr($fecha, 0, 4), 'fecha' => $fecha,
            'estado' => $estado, 'solicita' => 'HACIENDA', 'objeto' => 'Objeto '.$numero, 'tipo_mov' => $tipo];
        foreach ([$cdp(11, '2025-01-15', 'R'), $cdp(11, '2025-06-02', 'R', '401'), $cdp(12, '2025-02-10'), $cdp(13, '2025-04-01'), $cdp(14, '2025-04-02', 'N'), $cdp(11, '2026-01-10')] as $fila) {
            $this->db->table('ccpetcdp')->insert($fila);
        }
        $this->linea('ccpetcdp_detalle', 11, 700);
        $this->linea('ccpetcdp_detalle', 11, 500);
        $this->linea('ccpetcdp_detalle', 11, 100, ['tipo_mov' => '402']);
        $this->linea('ccpetcdp_detalle', 11, 300, ['cuenta' => '2.1.1.02', 'seccion_presupuestal' => '160']);
        $this->linea('ccpetcdp_detalle', 12, 700);
        $this->linea('ccpetcdp_detalle', 13, 800, ['cuenta' => '2.3.2.02', 'bpim' => 'B1', 'indicador_producto' => '1702001000', 'meta' => '5']);
        $this->linea('ccpetcdp_detalle', 14, 60);
        $this->linea('ccpetcdp_detalle', 11, 90, ['vigencia' => '2026']);

        $this->db->table('ccpetrp')->insert(['consvigencia' => 4, 'vigencia' => '2025', 'fecha' => '2025-08-01', 'tipo_mov' => '201', 'idcdp' => 11, 'tercero' => '123', 'detalle' => '', 'contrato' => '']);
        $this->linea('ccpetrp_detalle', 4, 120);
    }

    /**
     * El CDP 11 suma sus RP 1 y 4 (la legacy dejaba el último), netos de lo
     * reversado, y su orden cuenta una vez aunque el RP 1 tenga una reversión.
     */
    public function test_una_fila_por_cdp_y_rubro_con_lo_de_sus_rp(): void
    {
        $this->assertSame(['2025/11 1100 1070 500 500', '2025/11 300 300 0 0', '2025/12 700 600 600 450', '2025/13 800 800 800 800'], $this->filas());
    }

    public function test_los_datos_del_cdp_y_del_rubro(): void
    {
        $fila = $this->consolidado()->filas[3];

        $this->assertSame(
            ['13', '01/04/2025', '17.02.1100.001.000-B1-1.2.1', 'Vías -1.2.1-ICLD', 'HACIENDA', 'Objeto 13'],
            [$fila->cdp, $fila->fechaMostrada(), $fila->rubro, $fila->descripcion, $fila->solicitante, $fila->objeto],
        );
    }

    /**
     * Las reversiones, RP, órdenes y egresos posteriores al rango no cuentan.
     */
    public function test_cada_documento_cuenta_por_su_fecha(): void
    {
        $this->assertSame(['2025/11 1200 1000 0 0', '2025/11 300 300 0 0', '2025/12 700 700 700 450'], $this->filas(['fecha_final' => '2025-03-31']));
    }

    /**
     * En un rango de dos años, el CDP 11 de cada uno es otro.
     */
    public function test_la_vigencia_identifica_al_cdp(): void
    {
        $this->assertSame(['2026/11 90 90 30 0'], array_slice($this->filas(['fecha_final' => '2026-12-31']), -1));
    }

    public function test_los_filtros_de_rubro(): void
    {
        $this->assertSame(['2025/11 1100 1070 500 500', '2025/12 700 600 600 450', '2025/13 800 800 800 800'], $this->filas(['dependencia' => '16']));
        $this->assertSame(['2025/13 800 800 800 800'], $this->filas(['tipo' => '2.3']));
        $this->assertSame([], $this->filas(['vigencia' => '2']));
        $this->assertSame($this->filas([]), $this->filas(['dependencia' => ['16', '160'], 'vigencia' => ['1', '2']]));
    }

    /**
     * El RP 4 compromete un CPC que no está en su CDP: suma en el rubro del CDP.
     */
    public function test_un_compromiso_con_otro_rubro_va_a_su_cdp(): void
    {
        $this->db->table('ccpetrp_detalle')->where('consvigencia', 4)->update(['productoservicio' => '91122']);

        $this->assertSame('2025/11 1100 1070 500 500', $this->filas()[0]);
    }

    public function test_los_totales_son_los_del_reporte_de_compromisos(): void
    {
        $filtros = FiltrosConsolidadoRp::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31']);
        $rp = (new ConsolidadoRpQuery($this->db))->consolidado($filtros)->totales();
        $cdp = $this->consolidado()->totales();

        $this->assertSame([$rp['compromiso'], $rp['obligacion'], $rp['pago']], [$cdp['compromiso'], $cdp['obligacion'], $cdp['pago']]);
    }

    /**
     * Las gráficas cuentan cada CDP una vez y por lo expedido, sin reversiones.
     */
    public function test_los_cdp_expedidos_por_mes(): void
    {
        $meses = array_values(array_filter($this->consolidado()->meses(), fn (array $mes): bool => $mes['cantidad'] > 0));

        $this->assertSame([
            ['mes' => 'Enero', 'cantidad' => 1, 'valor' => 1500.0],
            ['mes' => 'Febrero', 'cantidad' => 1, 'valor' => 700.0],
            ['mes' => 'Abril', 'cantidad' => 1, 'valor' => 800.0],
        ], $meses);
    }

    /**
     * @param  array<string, mixed>  $mas
     */
    private function linea(string $tabla, int $numero, float $valor, array $mas = []): void
    {
        $this->db->table($tabla)->insert($mas + ['consvigencia' => $numero, 'vigencia' => '2025', 'cuenta' => '2.1.1.01', 'valor' => $valor, 'tipo_mov' => '201',
            'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'codigo_vigenciag' => '1', 'medio_pago' => 'CSF']);
    }

    /**
     * @param  array<string, string>  $filtros
     */
    private function consolidado(array $filtros = []): ConsolidadoCdp
    {
        return (new ConsolidadoCdpQuery($this->db))->consolidado(FiltrosConsolidadoRp::desde($filtros + ['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31']));
    }

    /**
     * Cada fila como "vigencia/cdp disponibilidad compromiso obligación pago".
     *
     * @param  array<string, string>  $filtros
     * @return list<string>
     */
    private function filas(array $filtros = []): array
    {
        return array_map(
            fn (FilaConsolidadoCdp $f): string => "{$f->vigencia}/{$f->cdp} {$f->disponibilidad} {$f->compromiso} {$f->obligacion} {$f->pago}",
            $this->consolidado($filtros)->filas,
        );
    }
}
