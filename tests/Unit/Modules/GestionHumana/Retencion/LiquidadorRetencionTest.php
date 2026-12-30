<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Retencion;

use Modules\GestionHumana\Retencion\Deducciones;
use Modules\GestionHumana\Retencion\FilaRetencion;
use Modules\GestionHumana\Retencion\LiquidadorRetencion;
use Modules\GestionHumana\Retencion\OpcionesRetencion;
use Modules\GestionHumana\Retencion\PagosRepository;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/** Con una UVT de 1.000 pesos. */
final class LiquidadorRetencionTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_cuenta_las_otras_liquidaciones_del_mes_y_resta_lo_ya_retenido(): void
    {
        // El sueldo del mes ya se liquidó con 1.000 de retención; la 3 está anulada y la 4 es una planilla.
        $this->tablas("INSERT INTO humnomina (id_nom, mes, vigencia, estado, novedad_id, tipo) VALUES (1,5,'2026','S',10,1), (2,5,'2026','P',99,1), (3,5,'2026','N',11,1), (4,5,'2026','S',0,2);
            INSERT INTO humnomina_det (id_nom, cedulanit, tipopago, detalle, devendias, salud, retefte) VALUES (1,'7','01','SUELDO',110000,10000,1000), (1,'7','01','VACACIONES - SUELDO PERSONAL DE NOMINA',50000,0,0), (2,'7','48','BONIFICACION',100000,0,500), (3,'7','01','SUELDO',9,9,9), (4,'7','01','SUELDO',9,9,9)");

        $fila = $this->calcular([$this->pago('48', 100_000)], 5);

        // 210.000 - 10.000 = 200.000; menos 25 %, 150.000: 10.450 de la tabla menos 1.000.
        $this->assertSame(9_450, $fila->calculada);
        $this->assertSame(150_000.0, $fila->base);
        $this->assertSame(['Pagos del mes', 'Salud, pensión y fondo de solidaridad', 'Parte exenta del 25 %', 'Base de retención', 'Retención según la tabla', 'Ya retenido en el mes', 'Retención por descontar'], array_column($fila->pasos, 'texto'));
    }

    public function test_no_calcula_mas_de_lo_que_recibe(): void
    {
        $this->tablas("INSERT INTO humnomina (id_nom, mes, vigencia, estado, novedad_id) VALUES (1,5,'2026','S',10); INSERT INTO humnomina_det (id_nom, cedulanit, tipopago, detalle, devendias) VALUES (1,'7','01','SUELDO',400000)");

        $fila = $this->calcular([$this->pago('48', 5_000)], 5);

        $this->assertSame(5_000, $fila->calculada);
        $this->assertStringContainsString('más de lo que recibe', $fila->aviso);
    }

    public function test_un_pago_sin_retencion_no_carga_con_la_del_resto_del_mes(): void
    {
        $this->tablas("INSERT INTO humnomina (id_nom, mes, vigencia, estado, novedad_id) VALUES (1,5,'2026','S',10); INSERT INTO humnomina_det (id_nom, cedulanit, tipopago, detalle, devendias) VALUES (1,'7','01','SUELDO',400000)");

        $this->assertSame(0, $this->calcular([$this->pago('27', 100_000)], 5)->calculada);
    }

    public function test_los_dias_de_vacaciones_de_la_nomina_no_se_cuentan(): void
    {
        $this->tablas();
        $fila = $this->calcular([$this->pago('01', 100_000), ['novedad' => 2] + $this->pago('01', 300_000)], 5);

        $this->assertSame(75_000.0, $fila->base);
        $this->assertSame([['codigo' => '01', 'nombre' => 'Pago 01']], $fila->variables);
    }

    public function test_el_procedimiento_2_usa_los_meses_antes_del_calculo(): void
    {
        $datos = '';
        foreach (range(1, 5) as $mes) {
            $datos .= "INSERT INTO humnomina (id_nom, mes, vigencia, estado, novedad_id) VALUES ({$mes},{$mes},'2026','P',{$mes}); INSERT INTO humnomina_det (id_nom, cedulanit, tipopago, detalle, devendias) VALUES ({$mes},'7','01','SUELDO',240000);";
        }
        $this->tablas($datos);
        $opciones = new OpcionesRetencion(2);

        // Entró en enero: 5 meses de 240 menos 25 % = 180 al mes, 18,4 de impuesto.
        $fila = $this->calcular([$this->pago('01', 100_000)], 7, $opciones, '2026-01-15');
        $this->assertSame('', $fila->aviso);
        $this->assertSame((int) round(75_000 * 18.4 / 180), $fila->calculada);

        // Entró antes de que el sistema tuviera sus nóminas: no hay con qué calcularlo.
        $fila = $this->calcular([$this->pago('01', 100_000)], 7, $opciones, '2020-01-15');
        $this->assertSame(1, $fila->opciones->procedimiento);
        $this->assertStringContainsString('tiene 5 de los 12 meses', $fila->aviso);
    }

    public function test_quien_entro_despues_del_calculo_usa_el_porcentaje_del_mes(): void
    {
        $this->tablas();
        $fila = $this->calcular([$this->pago('01', 240_000)], 7, new OpcionesRetencion(2, new Deducciones()), '2026-07-01');

        $this->assertSame(18_400, $fila->calculada);
        $this->assertStringContainsString('Todavía no tiene porcentaje fijo', $fila->aviso);
    }

    private function tablas(string $datos = ''): void
    {
        RetencionTables::crear($this->throwawayDatabase(), $datos);
    }

    /** @param  list<array<string, mixed>>  $renglones */
    private function calcular(array $renglones, int $mes, ?OpcionesRetencion $opciones = null, string $ingreso = '2020-01-01'): FilaRetencion
    {
        $liquidador = new LiquidadorRetencion(new PagosRepository($this->throwawayConnection()), static fn (int $vigencia): float => 1000.0);

        return $liquidador->calcular([['documento' => '7', 'fecha_ingreso' => $ingreso, 'novedades' => $renglones]], 2026, $mes, 99, $opciones === null ? [] : ['d7' => $opciones])[0];
    }

    /** @return array<string, mixed> */
    private function pago(string $tipo, float $total): array
    {
        return ['tipo' => $tipo, 'nombre' => "Pago {$tipo}", 'total' => $total, 'valor_salud_empleado' => 0, 'valor_pension_empleado' => 0, 'valor_fondo' => 0, 'documento' => '7', 'nombre_tercero' => 'ANA', 'contrato_id' => 3];
    }
}
