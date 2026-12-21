<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Modificaciones;

use Modules\Presupuesto\Modificaciones\LineaModificacion;
use Modules\Presupuesto\Modificaciones\SaldoRubroModificacion;
use PHPUnit\Framework\TestCase;

/**
 * El saldo con el que se limitan reducciones y contracréditos, como lo
 * calculaban getEstadoRubro() y getEstadoRubroIngreso() de HelperPresupuesto.
 */
final class SaldoRubroModificacionTest extends TestCase
{
    use ModificacionDatabase;

    /**
     * @param  array<string, string>  $cambios
     */
    private static function linea(string $tipo, array $cambios = []): LineaModificacion
    {
        return LineaModificacion::fromInput([
            'seccion' => '16', 'tipo' => $tipo, 'tipo_gasto' => '1', 'dependencia' => '16', 'vigencia_gasto' => '1', 'medio_pago' => 'CSF',
            'cuenta' => $tipo === 'I' ? '1.1.01' : '2.1.1.01', 'fuente' => '1.2.1', 'bpin' => '', 'indicador' => '', 'meta' => '', 'valor' => '1', ...$cambios,
        ]);
    }

    private function inicialGasto(float $valor, ?string $cpc = ''): void
    {
        $this->db->table('ccpetinicialgastosfun')->insert(['cuenta' => '2.1.1.01', 'fuente' => '1.2.1', 'vigencia' => '2026', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'vigencia_gasto' => '1', 'producto_servicio' => $cpc, 'valor' => $valor]);
    }

    private function cdp(string $tipoMov, float $valor, ?string $cpc = ''): void
    {
        $this->db->table('ccpetcdp_detalle')->insert(['cuenta' => '2.1.1.01', 'fuente' => '1.2.1', 'vigencia' => '2026', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'codigo_vigenciag' => '1', 'bpim' => '', 'indicador_producto' => '', 'meta' => '', 'productoservicio' => $cpc, 'tipo_mov' => $tipoMov, 'valor' => $valor]);
    }

    public function test_gasto_suma_modificaciones_y_resta_cdps_netos(): void
    {
        $this->modificacionDatabase();
        $this->inicialGasto(1000);
        $this->filaDetalle($this->db, 'ccpet_adiciones', 1, ['valor' => 200]);
        $this->filaDetalle($this->db, 'ccpet_reducciones', 2, ['valor' => 50]);
        $this->filaDetalle($this->db, 'ccpet_traslados', 3, ['tipo' => 'C', 'valor' => 30]);
        $this->filaDetalle($this->db, 'ccpet_traslados', 3, ['tipo' => 'R', 'valor' => 80]);
        $this->cdp('201', 300);
        $this->cdp('401', 100);
        // Otra vigencia no cuenta.
        $this->filaDetalle($this->db, 'ccpet_adiciones', 4, ['vigencia' => '2025', 'valor' => 999]);

        $this->assertSame(900.0, (new SaldoRubroModificacion($this->db))->saldo(self::linea('G'), '2026'));
    }

    public function test_las_modificaciones_de_gasto_se_comparan_por_prefijo_de_cuenta(): void
    {
        $this->modificacionDatabase();
        // Quirk del legado: cuenta LIKE '2.1.1.01%' también suma la subcuenta 2.1.1.011.
        $this->filaDetalle($this->db, 'ccpet_adiciones', 1, ['cuenta' => '2.1.1.011', 'valor' => 70]);

        $this->assertSame(70.0, (new SaldoRubroModificacion($this->db))->saldo(self::linea('G'), '2026'));
    }

    public function test_sin_area_solo_cuentan_las_filas_con_cpc(): void
    {
        $this->modificacionDatabase(usaArea: false);
        $this->inicialGasto(1000);
        $this->inicialGasto(500, null);
        $this->cdp('201', 100, null);
        $this->filaDetalle($this->db, 'ccpet_reducciones', 2, ['valor' => 10, 'producto_servicio' => null]);
        $this->filaDetalle($this->db, 'ccpet_reducciones', 2, ['valor' => 20]);

        $this->assertSame(980.0, (new SaldoRubroModificacion($this->db))->saldo(self::linea('G'), '2026'));
    }

    public function test_con_area_cuentan_todas_las_filas(): void
    {
        $this->modificacionDatabase();
        $this->inicialGasto(1000);
        $this->inicialGasto(500, null);
        $this->cdp('201', 100, null);

        $this->assertSame(1400.0, (new SaldoRubroModificacion($this->db))->saldo(self::linea('G'), '2026'));
    }

    public function test_ingreso_suma_adiciones_y_resta_reducciones_de_ingreso(): void
    {
        $this->modificacionDatabase();
        $this->db->table('ccpetinicialing')->insert(['cuenta' => '1.1.01', 'fuente' => '1.2.1', 'vigencia' => '2026', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'vigencia_gasto' => '1', 'valor' => 500]);
        $this->filaDetalle($this->db, 'ccpet_adiciones', 1, ['tipo_cuenta' => 'I', 'cuenta' => '1.1.01', 'valor' => 100]);
        $this->filaDetalle($this->db, 'ccpet_reducciones', 2, ['tipo_cuenta' => 'I', 'cuenta' => '1.1.01', 'valor' => 40]);
        $this->filaDetalle($this->db, 'ccpet_reducciones', 2, ['tipo_cuenta' => 'G', 'cuenta' => '1.1.01', 'valor' => 999]);

        $this->assertSame(560.0, (new SaldoRubroModificacion($this->db))->saldo(self::linea('I'), '2026'));
    }

    public function test_inversion_usa_el_proyecto_y_si_la_meta_no_existe_la_ignora(): void
    {
        $this->modificacionDatabase();
        $this->db->table('ccpproyectospresupuesto_presupuesto')->insert(['codproyecto' => 1, 'id_fuente' => '1.2.1', 'medio_pago' => 'CSF', 'valorcsf' => 800, 'valorssf' => 5, 'indicador_producto' => '4003017000', 'metas' => '1', 'vigencia_gasto' => '1']);
        $linea = self::linea('G', ['tipo_gasto' => '3', 'cuenta' => '', 'bpin' => '2026000001', 'indicador' => '4003017000', 'meta' => '9']);

        $this->assertSame(800.0, (new SaldoRubroModificacion($this->db))->saldo($linea, '2026'));
    }
}
