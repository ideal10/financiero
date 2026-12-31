<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion\ReporteContratos;

use Modules\Contratacion\ReporteContratos\ContratoReportado;
use Modules\Contratacion\ReporteContratos\ContratoSgp;
use Modules\Contratacion\ReporteContratos\FiltrosReporteContratos;
use Modules\Contratacion\ReporteContratos\ReporteContratos;
use Modules\Contratacion\ReporteContratos\ReporteContratosQuery;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Presupuesto\ConsolidadoRp\ConsolidadoRpDatabase;

/**
 * Lo que lee el reporte de contratos, sobre los RP de ConsolidadoRpDatabase:
 * el contrato 1 (CDP 11, RP 1 de 1.300 menos 50) con una adición sin marcar
 * (CDP 13, RP 3 de 800), un acto (CDP 12, RP 2 de nómina) y uno sin RP.
 */
final class ReporteContratosQueryTest extends TestCase
{
    use ConsolidadoRpDatabase;

    protected function setUp(): void
    {
        $this->consolidadoDatabase();
        foreach ([
            "ALTER TABLE ccpetrp ADD estado VARCHAR(1) NOT NULL DEFAULT 'S'",
            "ALTER TABLE tesoordenpago ADD conceptorden VARCHAR(300) NOT NULL DEFAULT ''",
            "CREATE TABLE ccp_registro_contrato (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo INT, contrato VARCHAR(100), fecha DATE, vigencia VARCHAR(5), cdp SMALLINT, tercero VARCHAR(50),
                tipo_contrato INT DEFAULT 4, valor DOUBLE, plazo VARCHAR(20) DEFAULT '', plazo_dias INT DEFAULT 0, objeto VARCHAR(800) DEFAULT '', estado ENUM('S','N','A') DEFAULT 'A', fecha_inicio DATE,
                fecha_terminacion DATE, secop_codigo VARCHAR(100), es_adicion TINYINT(1) DEFAULT 0, tipo_documento INT DEFAULT 1, supervisor INT DEFAULT 0, es_reserva TINYINT(1) DEFAULT 0)",
            "CREATE TABLE ccp_registro_contrato_adiciones (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, registro_id INT, registro_id_principal INT, estado ENUM('S','N') DEFAULT 'S')",
            'CREATE TABLE ccpet_solicitud_cdp (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_solicitud_cdp INT, vigencia VARCHAR(4), consecutivo INT)',
            'CREATE TABLE plan_solicitud_cdp (id INT NOT NULL PRIMARY KEY, id_paa INT)',
            'CREATE TABLE contraplancompras (id INT NOT NULL PRIMARY KEY, modalidad VARCHAR(2))',
            'CREATE TABLE plan_modalidad_seleccion (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo INT, nombre VARCHAR(200))',
        ] as $sql) {
            $this->db->statement($sql);
        }
        $registro = fn (int $id, array $datos): int => (int) $this->db->table('ccp_registro_contrato')->insertGetId($datos + [
            'id' => $id, 'codigo' => $id, 'contrato' => (string) $id, 'fecha' => '2025-01-20', 'vigencia' => '2025', 'cdp' => $id + 10, 'tercero' => '123', 'valor' => 1250,
            'fecha_inicio' => '2025-02-03', 'fecha_terminacion' => '2025-08-31', 'supervisor' => 123, 'secop_codigo' => 'CD 1',
        ]);
        $registro(1, []);
        $registro(2, ['contrato' => '', 'tipo_documento' => 2, 'tercero' => '999']);
        $registro(3, ['contrato' => 'ADICION 001', 'fecha' => '2025-04-01', 'valor' => 800, 'fecha_inicio' => '2025-09-01', 'fecha_terminacion' => '2025-10-31']);
        $registro(4, []);
        $registro(5, ['estado' => 'N']);
        $this->db->table('ccpet_solicitud_cdp')->insert(['id_solicitud_cdp' => 6, 'vigencia' => '2025', 'consecutivo' => 11]);
        $this->db->table('plan_solicitud_cdp')->insert(['id' => 6, 'id_paa' => 8]);
        $this->db->table('contraplancompras')->insert(['id' => 8, 'modalidad' => '12']);
        $this->db->table('plan_modalidad_seleccion')->insert(['codigo' => 12, 'nombre' => 'CONTRATACION_DIRECTA']);
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function reporte(array $filtros = []): ReporteContratos
    {
        return (new ReporteContratosQuery($this->db))->reporte(FiltrosReporteContratos::desde($filtros + ['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31']));
    }

    /**
     * @return list<string>
     */
    private static function numeros(ReporteContratos $reporte): array
    {
        return array_map(static fn (ContratoReportado $contrato): string => $contrato->numero(), $reporte->contratos);
    }

    public function test_junta_el_contrato_con_su_adicion_y_descuenta_lo_reversado(): void
    {
        $reporte = $this->reporte();
        $this->assertSame(['4', '1'], self::numeros($reporte), 'Del más nuevo al más viejo, sin actos ni anulados.');

        $contrato = $reporte->contratos[1];
        $this->assertSame(['valor' => 1250.0, 'adiciones' => 800.0, 'total' => 2050.0, 'compromiso' => 2050.0, 'obligacion' => 1300.0, 'saldo' => 750.0, 'pago' => 1300.0, 'por_pagar' => 0.0], $contrato->cifras());
        $this->assertSame(['JUAN PEREZ', 'JUAN PEREZ', 'Contratacion directa'], [$contrato->principal->contratista, $contrato->supervisor()->nombreSupervisor, $contrato->principal->nombreModalidad]);
        $this->assertSame(['Terminado con saldo', 'Sin RP'], [$contrato->estado()->value, $reporte->contratos[0]->estado()->value]);
    }

    public function test_todo_es_el_de_la_fecha_de_corte(): void
    {
        $contrato = $this->reporte(['fecha_final' => '2025-03-31'])->contratos[1];

        $this->assertSame([], $contrato->adiciones, 'La adición es de abril.');
        $this->assertSame([1300.0, 0.0], [$contrato->compromiso(), $contrato->obligacion()]);
        $this->assertSame('En ejecución', $contrato->estado()->value);
    }

    public function test_el_acto_sale_aparte_y_un_rp_anulado_no_cuenta(): void
    {
        $this->assertSame(['Registro 2'], self::numeros($this->reporte(['clase' => 'actos'])));
        $this->assertSame(600.0, $this->reporte(['clase' => 'actos'])->contratos[0]->compromiso());

        $this->db->table('ccpetrp')->where('consvigencia', 2)->update(['estado' => 'N']);
        $this->assertSame('Sin RP', $this->reporte(['clase' => 'actos'])->contratos[0]->estado()->value);
    }

    public function test_filtra_por_la_dependencia_de_sus_rubros(): void
    {
        $this->assertSame(['1'], self::numeros($this->reporte(['dependencia' => ['160']])));
        $this->assertSame([], self::numeros($this->reporte(['dependencia' => ['17']])));
        $this->assertSame([], self::numeros($this->reporte(['fecha_inicial' => '2025-02-01'])), 'Cuenta la fecha del contrato, no la de su adición.');
    }

    public function test_la_seccion_sgp_lee_la_fuente_de_los_rubros_del_rp(): void
    {
        $query = new ReporteContratosQuery($this->db);
        $this->assertSame([], $query->sgp($this->reporte())->contratos, 'Sus rubros son de ingresos corrientes.');

        foreach (['ccpetrp_detalle', 'tesoordenpago_det'] as $tabla) {
            $this->db->table($tabla)->update(['fuente' => '1.2.4.3.03']);
        }
        $this->db->table('ccpet_fuentes_cuipo')->insert(['codigo_fuente' => '1.2.4.3.03', 'nombre' => 'Libre inversión']);
        $sgp = $query->sgp($this->reporte());
        $this->assertSame(['1'], array_map(static fn (ContratoSgp $contrato): string => $contrato->contrato->numero(), $sgp->contratos));
        $this->assertSame(['Libre inversión', 2050.0, 1300.0, 1300.0], [$sgp->contratos[0]->fuentes[0]->nombre, $sgp->totales()['compromiso'], $sgp->totales()['obligacion'], $sgp->totales()['pago']]);
        $this->assertSame(1, $sgp->sinRp());
    }

    public function test_los_movimientos_son_las_ordenes_y_los_egresos_vigentes(): void
    {
        $query = new ReporteContratosQuery($this->db);
        $movimientos = array_map(static fn (array $fila): array => [$fila['clase'], $fila['numero'], $fila['rp'], $fila['fecha'], $fila['valor']], $query->movimientos(['2025|1', '2025|3', "2025|1' OR 1=1"], '2025-05-10'));

        $this->assertSame([
            ['Orden de pago', '10', '1', '01/05/2025', 500.0],
            ['Orden de pago', '13', '3', '03/05/2025', 800.0],
            ['Egreso', '20', '1', '10/05/2025', 500.0],
        ], $movimientos);
        $this->assertSame([], $query->movimientos([], '2025-12-31'));
    }

    public function test_los_de_un_tercero_vienen_con_sus_adiciones_y_sin_sus_rp(): void
    {
        $query = new ReporteContratosQuery($this->db);
        $contratos = array_column(array_map(static fn (ContratoReportado $uno): array => [$uno->principal->id, $uno], $query->delTercero('123', '2025-12-31')), 1, 0);

        $this->assertEqualsCanonicalizing([1, 4], array_keys($contratos), 'Sin el anulado ni el de otro tercero.');
        $this->assertSame(['2025-10-31', []], [$contratos[1]->terminacion(), $contratos[1]->rps]);
        $this->assertSame([], $query->delTercero('900633164', '2025-12-31'));
    }

    public function test_las_opciones(): void
    {
        $opciones = (new ReporteContratosQuery($this->db))->opciones();

        $this->assertSame(['tipo', 'modalidad', 'estado', 'alerta', 'supervisor', 'dependencia'], array_keys($opciones));
        $this->assertSame([['codigo' => '123', 'nombre' => 'JUAN PEREZ']], $opciones['supervisor']);
        $this->assertSame(['16', '160'], array_column($opciones['dependencia'], 'codigo'));
    }

    /**
     * Cada entidad tiene `terceros` con la collation que traía. Compararla con un CAST
     * fallaba ("Illegal mix of collations"): la pantalla quedaba sin listas ni fechas
     * y Generar respondía "La fecha inicial no es válida.".
     */
    public function test_lee_con_cualquier_collation_de_los_terceros(): void
    {
        $this->db->statement('ALTER TABLE terceros CONVERT TO CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish2_ci');

        $this->assertSame([['codigo' => '123', 'nombre' => 'JUAN PEREZ']], (new ReporteContratosQuery($this->db))->opciones()['supervisor']);
        $contrato = $this->reporte()->contratos[1];
        $this->assertSame(['JUAN PEREZ', 'JUAN PEREZ'], [$contrato->principal->contratista, $contrato->supervisor()->nombreSupervisor]);
    }

    public function test_un_pago_parcial_sale_por_lo_que_pago(): void
    {
        $this->pagoParcial($this->db, 20, 10, 0.4);
        $movimientos = (new ReporteContratosQuery($this->db))->movimientos(['2025|1'], '2025-05-10');

        $this->assertSame([500.0, 200.0], array_column($movimientos, 'valor'));
    }
}
