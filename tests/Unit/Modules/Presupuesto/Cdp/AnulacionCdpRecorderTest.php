<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use App\Audit\AuditContext;
use Modules\Presupuesto\Cdp\AnulacionCdpRecorder;
use Modules\Presupuesto\Cdp\AuditoriaCdp;
use Modules\Presupuesto\Cdp\BusquedaCdpQuery;
use Modules\Presupuesto\Cdp\InvalidCdpBasico;
use PHPUnit\Framework\TestCase;

final class AnulacionCdpRecorderTest extends TestCase
{
    use CdpBasicoDatabase;

    public function test_it_annuls_every_row_zeroes_the_line_values_unlinks_payroll_and_reopens_the_request(): void
    {
        $this->seedAnnullableCdp();

        $this->recorder()->annul('2026', 7, $this->audit());

        $this->assertSame(['N'], $this->db->table('ccpetcdp')->where('consvigencia', 7)->distinct()->pluck('estado')->all());
        $this->assertSame([[0.0, 600.0], [0.0, 400.0]], $this->db->table('ccpetcdp_detalle')->orderBy('id_cdpdetalle')->get()
            ->map(fn (object $row): array => [(float) $row->valor, (float) $row->saldo])->all());
        $this->assertSame([0, 7], $this->db->table('hum_nom_cdp_rp')->orderBy('id')->pluck('cdp')->map(fn ($cdp): int => (int) $cdp)->all());
        $this->assertSame('S', $this->db->table('plan_solicitud_cdp')->where('id', 11)->value('estado'));
        $this->assertSame(['Anular', '7', '900', 'Ana'], array_values((array) $this->db->table('ccpet_auditoria')->first(['accion', 'consecutivo', 'cedula', 'usuario'])));
        $this->assertSame(['anular', 'Gestion cdp'], array_values((array) $this->db->table('auditoria')->first(['accion', 'nombre_funcion'])));
        $this->assertContains('Estado|S → N', json_decode((string) $this->db->table('auditoria')->value('detalle'), true)['cabecera']);
    }

    public function test_the_second_request_update_of_the_legacy_controller_is_not_made(): void
    {
        $this->seedAnnullableCdp();

        $this->recorder()->annul('2026', 7, $this->audit());

        $this->assertSame('A', $this->db->table('plan_solicitud_cdp')->where('consecutivo', 11)->value('estado'));
    }

    public function test_only_an_active_cdp_with_its_whole_value_left_is_annulled(): void
    {
        $this->seedAnnullableCdp();
        $this->seedRp(1, 7, '201', '2026-04-01', 0.01);
        $this->seedCdpHeader(['consvigencia' => 8, 'valor' => 50, 'estado' => 'C']);
        $this->seedCdpLine(['consvigencia' => 8, 'valor' => 50]);

        foreach ([[7, 'no se puede anular'], [8, 'no se puede anular'], [9, 'no existe']] as [$number, $message]) {
            try {
                $this->recorder()->annul('2026', $number, $this->audit());
                $this->fail("CDP {$number} was annulled.");
            } catch (InvalidCdpBasico $e) {
                $this->assertStringContainsString($message, $e->getMessage());
            }
        }
        $this->assertSame(0, $this->db->table('ccpetcdp')->where('estado', 'N')->count());
        $this->assertSame(0, $this->db->table('ccpet_auditoria')->count());
    }

    public function test_the_screen_is_told_why_a_cdp_cannot_be_annulled_without_changing_anything(): void
    {
        $this->seedAnnullableCdp();
        $this->seedCdpHeader(['consvigencia' => 8, 'valor' => 50, 'estado' => 'C']);
        $this->seedCdpLine(['consvigencia' => 8, 'valor' => 50]);

        $this->assertNull($this->recorder()->refusal('2026', 7));
        $this->assertSame('El CDP 8 no se puede anular: solo se anula un CDP activo que no tenga RP ni reversiones.', $this->recorder()->refusal('2026', 8));
        $this->assertSame('El CDP 9 no existe en la vigencia 2026.', $this->recorder()->refusal('2026', 9));
        $this->assertSame(0, $this->db->table('ccpetcdp')->where('estado', 'N')->count());
    }

    private function seedAnnullableCdp(): void
    {
        $this->cdpDatabase();
        $this->seed('ccpet_funciones', ['id' => 4, 'nombre' => 'Cdp']);
        $this->seedCdpHeader(['consvigencia' => 7, 'valor' => 1000, 'saldo' => 1000]);
        $this->seedCdpLine(['consvigencia' => 7, 'valor' => 600, 'saldo' => 600]);
        $this->seedCdpLine(['consvigencia' => 7, 'valor' => 400, 'saldo' => 400]);
        $this->seed('hum_nom_cdp_rp', ['nomina' => 1, 'cdp' => 7, 'rp' => 0, 'codaprobado' => 0, 'vigencia' => 2026, 'estado' => 'S']);
        $this->seed('hum_nom_cdp_rp', ['nomina' => 2, 'cdp' => 7, 'rp' => 0, 'codaprobado' => 0, 'vigencia' => 2025, 'estado' => 'S']);
        $this->seed('ccpet_solicitud_cdp', ['id_solicitud_cdp' => 11, 'vigencia' => '2026', 'consecutivo' => 7]);
        $this->seed('plan_solicitud_cdp', ['id' => 10, 'vigencia' => '2026', 'consecutivo' => 11, 'estado' => 'A']);
        $this->seed('plan_solicitud_cdp', ['id' => 11, 'vigencia' => '2026', 'consecutivo' => 10, 'estado' => 'A']);
    }

    private function recorder(): AnulacionCdpRecorder
    {
        return new AnulacionCdpRecorder($this->db, new BusquedaCdpQuery($this->db));
    }

    private function audit(): AuditoriaCdp
    {
        return new AuditoriaCdp(new AuditContext(11, 6593, 1, '10.0.0.1', '2026-12-17 10:00:00'), '900', 'Ana', 'GESTION CDP');
    }
}
