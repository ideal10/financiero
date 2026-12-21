<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\LiquidacionPresupuesto;

use App\Audit\AuditContext;
use Illuminate\Database\Connection;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use Modules\Presupuesto\LiquidacionPresupuesto\CierrePresupuestoInicial;
use Modules\Presupuesto\LiquidacionPresupuesto\CierrePresupuestoInicialRecorder;
use Modules\Presupuesto\PresupuestoInicial\InvalidCapturaInicial;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Finalizar el presupuesto inicial con el acto que lo liquida y quitar el
 * finalizado.
 */
final class CierrePresupuestoInicialRecorderTest extends TestCase
{
    use LiquidacionDatabase;

    protected function setUp(): void
    {
        $this->liquidacionDatabase();
    }

    private function recorder(bool $conRed = false): CierrePresupuestoInicialRecorder
    {
        return new CierrePresupuestoInicialRecorder($this->db, $this->secciones($conRed));
    }

    private static function auditoria(): AuditContext
    {
        return new AuditContext(3, 40, 7, '10.0.0.1', '2026-12-20 10:00:00');
    }

    private function finalizar(int $acto = 10, string $vigencia = '2026', bool $conRed = false): void
    {
        $this->recorder($conRed)->finalizar($vigencia, $acto, self::auditoria(), 'Liquidación del presupuesto inicial');
    }

    public function test_finaliza_amarrando_el_acto_y_cierra_la_vigencia_en_cada_base_de_la_red(): void
    {
        $red = $this->baseDeLaRed(0);
        $this->finalizar(conRed: true);

        $this->assertSame('F', $this->db->table('ccpetacuerdos')->where('id_acuerdo', 10)->value('estado'));
        $esperado = [
            'vigencia' => '2026', 'id_acuerdo' => 10, 'acto' => 'N° 5 del 10/12/2025', 'base' => $this->db->getDatabaseName(),
            'ingresos' => 1000.0, 'gastos' => 1000.0, 'fecha' => '2026-12-20 10:00:00',
        ];
        $this->assertSame($esperado, (new CierrePresupuestoInicial($this->db))->de('2026'));
        $this->assertSame($esperado, (new CierrePresupuestoInicial($red))->de('2026'), 'La otra base también queda cerrada, con el acto de la que finalizó.');
        $this->assertSame('2026', (new CierrePresupuestoInicial($this->db))->vigenciaDelActo(10));
        $this->assertNull((new CierrePresupuestoInicial($red))->vigenciaDelActo(10), 'En la otra base el 10 no es un acto suyo.');

        $auditoria = $this->db->table('auditoria')->first();
        $this->assertSame(['cerrar', '2026', 7], [$auditoria->accion, $auditoria->consecutivo, (int) $auditoria->usuario_id]);
        $this->assertSame([
            'Vigencia|2026', 'Acto administrativo|N° 5 del 10/12/2025', 'Ingresos|1,000.00', 'Gastos|1,000.00',
            'Presupuesto inicial|Sin finalizar → Finalizado', 'Estado del acto|Activo → Finalizado',
        ], json_decode((string) $auditoria->detalle, true)['cabecera']);
    }

    /**
     * @return iterable<string, array{0: int, 1: string}>
     */
    public static function actosQueNoSirven(): iterable
    {
        yield 'no existe' => [99, 'Seleccione el acto administrativo'];
        yield 'de modificación' => [11, 'no es de presupuesto inicial'];
        yield 'anulado' => [12, 'no está activo (está anulado)'];
        yield 'de otra vigencia' => [13, 'debe ser de 2025 o 2026'];
        yield 'por otro valor' => [14, 'El valor inicial del acto ($900.00) no es el total del presupuesto ($1,000.00)'];
    }

    #[DataProvider('actosQueNoSirven')]
    public function test_el_acto_debe_ser_de_presupuesto_inicial_activo_de_la_vigencia_o_la_anterior_y_por_el_total(int $acto, string $mensaje): void
    {
        try {
            $this->finalizar($acto);
            $this->fail('Finalizó con un acto que no sirve.');
        } catch (InvalidCapturaInicial $error) {
            $this->assertStringContainsString($mensaje, $error->getMessage());
        }
        $this->assertNull((new CierrePresupuestoInicial($this->db))->de('2026'));
        $this->assertSame(0, $this->db->table('auditoria')->count());
    }

    public function test_no_finaliza_si_ingresos_y_gastos_no_son_iguales(): void
    {
        $this->expectExceptionMessage('Los ingresos ($1,000.00) y los gastos ($1,050.00) no son iguales: la diferencia es $-50.00.');
        $this->baseDeLaRed(50);
        $this->finalizar(conRed: true);
    }

    public function test_no_finaliza_si_una_fuente_no_cuadra_aunque_los_totales_si(): void
    {
        $this->db->table('ccpetinicialgastosfun')->where('fuente', '1.2.1')->update(['fuente' => '1.3.2']);
        $this->db->table('ccpproyectospresupuesto_presupuesto')->where('codproyecto', 2)->update(['id_fuente' => '1.2.1']);

        $this->expectExceptionMessage('2 fuentes no cuadran');
        $this->finalizar();
    }

    public function test_no_finaliza_si_una_base_de_la_red_no_se_puede_abrir(): void
    {
        $this->expectExceptionMessage('No se pudo abrir la base de 30 - Concejo');
        (new CierrePresupuestoInicialRecorder($this->db, [
            ...$this->secciones(),
            new SeccionRed('30', 'Concejo', fn (): Connection => throw new RuntimeException('sin acceso')),
        ]))->finalizar('2026', 10, self::auditoria(), 'Liquidación');
    }

    public function test_no_finaliza_una_vigencia_bloqueada_sin_captura_ni_dos_veces(): void
    {
        foreach ([['2024', 'está cerrada'], ['2025', 'No hay presupuesto inicial de ingresos capturado en 2025']] as [$vigencia, $mensaje]) {
            $this->db->table('ccpetinicialing')->where('vigencia', '2025')->delete();
            try {
                $this->finalizar(vigencia: $vigencia);
                $this->fail("Finalizó {$vigencia}.");
            } catch (InvalidCapturaInicial $error) {
                $this->assertStringContainsString($mensaje, $error->getMessage());
            }
        }

        $this->finalizar();
        $this->db->table('ccpetacuerdos')->where('id_acuerdo', 14)->update(['valorinicial' => 1000]);
        $this->expectExceptionMessage('ya está finalizado');
        $this->finalizar(14);
    }

    public function test_quitar_el_finalizado_pide_un_motivo_vuelve_el_acto_a_activo_y_abre_cada_base(): void
    {
        $red = $this->baseDeLaRed(0);
        $this->finalizar(conRed: true);

        try {
            $this->recorder(conRed: true)->reabrir('2026', '  corto ', self::auditoria(), 'Liquidación');
            $this->fail('Reabrió sin motivo.');
        } catch (InvalidCapturaInicial $error) {
            $this->assertSame(['motivo' => ['El motivo debe tener de 10 a 300 caracteres.']], $error->errors);
        }

        $this->recorder(conRed: true)->reabrir('2026', "Falta un   rubro\nde salud", self::auditoria(), 'Liquidación');

        $this->assertSame('S', $this->db->table('ccpetacuerdos')->where('id_acuerdo', 10)->value('estado'));
        $this->assertNull((new CierrePresupuestoInicial($this->db))->de('2026'));
        $this->assertNull((new CierrePresupuestoInicial($red))->de('2026'));
        $auditoria = $this->db->table('auditoria')->orderByDesc('id')->first();
        $this->assertSame('reabrir', $auditoria->accion);
        $this->assertStringContainsString('Falta un rubro de salud', (string) $auditoria->detalle);

        $this->expectExceptionMessage('no está finalizado');
        $this->recorder()->reabrir('2026', 'Otra vez sin cierre', self::auditoria(), 'Liquidación');
    }

    public function test_las_capturas_no_guardan_en_una_vigencia_finalizada(): void
    {
        $cierre = new CierrePresupuestoInicial($this->db);
        $cierre->exigirAbierto('2026');
        $this->assertNull($cierre->aviso('2026'));

        $this->finalizar();

        $this->assertSame(
            'El presupuesto inicial de 2026 está finalizado con el acto N° 5 del 10/12/2025: no se puede cambiar. Para corregirlo, quite el finalizado en Liquidación del presupuesto inicial.',
            $cierre->aviso('2026'),
        );
        $cierre->exigirAbierto('2025');
        $this->expectException(InvalidCapturaInicial::class);
        $cierre->exigirAbierto('2026');
    }

    public function test_una_base_sin_la_tabla_se_lee_como_sin_finalizar_y_no_deja_finalizar(): void
    {
        $this->db->statement('DROP TABLE ccpet_presupuesto_inicial_cierre');
        $cierre = new CierrePresupuestoInicial($this->db);

        $this->assertFalse($cierre->hayTabla());
        $this->assertNull($cierre->de('2026'));
        $this->assertNull($cierre->vigenciaDelActo(10));
        $this->expectExceptionMessage('Falta la tabla ccpet_presupuesto_inicial_cierre');
        $this->finalizar();
    }
}
