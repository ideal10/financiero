<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Rp;

use App\Audit\AuditContext;
use Modules\Presupuesto\Cdp\AuditoriaCdp;
use Modules\Presupuesto\Rp\AnulacionRpRecorder;
use Modules\Presupuesto\Rp\InvalidRpBasico;
use Modules\Presupuesto\Rp\SaldoRpQuery;
use PHPUnit\Framework\TestCase;

final class AnulacionRpRecorderTest extends TestCase
{
    use RpBasicoDatabase;

    public function test_it_annuls_every_row_zeroes_every_line_and_reopens_its_completed_cdp(): void
    {
        $this->scenario();
        $this->seedCdpHeader(['consvigencia' => 10, 'estado' => 'C']);
        $this->seedCdpHeader(['consvigencia' => 11, 'estado' => 'C']);
        $this->seed('ccpetrp_detalle', ['vigencia' => '2026', 'consvigencia' => 4, 'cuenta' => '2.2', 'valor' => 50, 'tipo_mov' => '201', 'medio_pago' => 'CSF', 'estado' => 'S']);

        $this->recorder()->annul('2026', 4, $this->audit());

        $this->assertSame(['N'], $this->db->table('ccpetrp')->where('consvigencia', 4)->pluck('estado')->unique()->values()->all());
        $this->assertSame([0.0, 0.0], $this->db->table('ccpetrp_detalle')->where('consvigencia', 4)->pluck('valor')->map(fn ($v): float => (float) $v)->all());
        $this->assertSame(['S', 'C'], [$this->db->table('ccpetcdp')->where('consvigencia', 10)->value('estado'), $this->db->table('ccpetcdp')->where('consvigencia', 11)->value('estado')]);
        $this->assertSame('S', $this->db->table('ccpetrp')->where('consvigencia', 5)->value('estado'));
    }

    public function test_it_writes_both_audit_logs_under_the_rp_function(): void
    {
        $this->scenario();

        $this->recorder()->annul('2026', 4, $this->audit());

        $this->assertSame([5, 'Anular', '4'], [(int) $this->db->table('ccpet_auditoria')->value('ccpet_funciones_id'), $this->db->table('ccpet_auditoria')->value('accion'), (string) $this->db->table('ccpet_auditoria')->value('consecutivo')]);
        $this->assertSame('anular', $this->db->table('auditoria')->value('accion'));
    }

    public function test_an_rp_with_an_active_purchase_destination_is_refused(): void
    {
        $this->scenario();
        $this->seed('ccpetdc', [
            'vigencia' => '2026', 'consvigencia' => 4, 'estado' => 'S', 'fecha' => '2026-03-01', 'tercero' => '', 'valor' => 0, 'saldo' => 0,
            'contrato' => '', 'idcdp' => '10', 'tipo_mov' => '201', 'detalle' => '', 'editable' => 0,
        ]);

        $this->assertRefused(4, 'El RP 4 no se puede anular: tiene un destino de compra radicado.');
    }

    public function test_only_an_active_rp_without_obligations_payroll_or_reversals_is_annulled(): void
    {
        $this->scenario();
        $this->seedRp(6, 10, '201', '2026-03-05', 300);
        $this->seedObligation(1, 6, '201', 'S', 100, ['cuenta' => '']);
        $this->seedRp(7, 10, '201', '2026-03-05', 300);
        $this->seedRp(7, 10, '402', '2026-03-06', 100);
        $this->seedRp(8, 10, '201', '2026-03-05', 300);
        $this->seed('hum_nom_cdp_rp', ['nomina' => 1, 'cdp' => 10, 'rp' => 8, 'codaprobado' => 0, 'vigencia' => 2026, 'estado' => 'S']);
        $this->seed('humnom_presupuestal', [
            'id_nom' => 1, 'cuenta' => '', 'valor' => 300, 'estado' => 'S', 'medio_pago' => 'CSF', 'producto' => '', 'indicador' => '', 'bpin' => '',
            'tipo_gasto' => '', 'seccion_presupuestal' => '', 'vigencia_gasto' => '', 'divipola' => '', 'chip' => '',
        ]);
        $this->seedRp(9, 10, '201', '2026-03-05', 300);
        $this->db->table('ccpetrp')->where('consvigencia', 9)->update(['estado' => 'R']);

        $this->seedRp(3, 10, '201', '2026-03-05', 300);
        $this->seed('hum_nom_cdp_rp', ['nomina' => 667, 'cdp' => 10, 'rp' => 3, 'codaprobado' => 0, 'vigencia' => 2026, 'estado' => 'S']);
        $this->seedRp(2, 10, '201', '2026-03-05', 300);
        $this->seed('hum_nom_cdp_rp', ['nomina' => 668, 'cdp' => 10, 'rp' => 2, 'codaprobado' => 0, 'vigencia' => 2026, 'estado' => 'N']);

        $this->assertRefused(3, 'El RP 3 no se puede anular: está ligado a la nómina 667.');
        foreach ([6, 7] as $number) {
            $this->assertRefused($number, "El RP {$number} no se puede anular: tiene obligaciones, nómina o reversiones.");
        }
        $this->assertRefused(8, 'El RP 8 no se puede anular: está ligado a la nómina 1.');
        $this->assertRefused(9, 'El RP 9 no se puede anular: solo se anula un RP activo.');
        $this->assertRefused(99, 'El RP 99 no existe en la vigencia 2026.');
        $this->assertSame(0, $this->db->table('ccpet_auditoria')->count());

        $this->recorder()->annul('2026', 2, $this->audit());
        $this->assertSame('N', $this->db->table('ccpetrp')->where('consvigencia', 2)->value('estado'));
    }

    public function test_the_screen_is_told_why_an_rp_cannot_be_annulled_without_changing_anything(): void
    {
        $this->scenario();
        $this->seedRp(6, 10, '201', '2026-03-05', 300);
        $this->seedRp(6, 10, '401', '2026-03-06', 300);

        $this->assertNull($this->recorder()->refusal('2026', 4));
        $this->assertSame('El RP 6 no se puede anular: tiene obligaciones, nómina o reversiones.', $this->recorder()->refusal('2026', 6));
        $this->assertSame('El RP 99 no existe en la vigencia 2026.', $this->recorder()->refusal('2026', 99));
        $this->assertSame(0, $this->db->table('ccpetrp')->where('estado', 'N')->count());
    }

    /**
     * RP 4 and RP 5 of CDP 10, each with one line of 300.
     */
    private function scenario(): void
    {
        $this->rpDatabase();
        $this->seed('ccpet_funciones', ['id' => 5, 'nombre' => 'Rp']);
        $this->seedRp(4, 10, '201', '2026-03-05', 300);
        $this->seedRp(5, 10, '201', '2026-03-05', 300);
    }

    private function recorder(): AnulacionRpRecorder
    {
        return new AnulacionRpRecorder($this->db, new SaldoRpQuery($this->db));
    }

    private function audit(): AuditoriaCdp
    {
        return new AuditoriaCdp(new AuditContext(11, 6700, 77, '10.0.0.1', '2026-03-15 10:00:00'), '1006856875', 'Carlos Vega', 'REGISTRO PRESUPUESTAL');
    }

    private function assertRefused(int $number, string $message): void
    {
        try {
            $this->recorder()->annul('2026', $number, $this->audit());
            $this->fail('The RP was annulled.');
        } catch (InvalidRpBasico $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }
}
