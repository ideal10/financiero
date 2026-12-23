<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\ActoAdministrativo;

use App\Audit\AuditContext;
use App\Storage;
use App\Storage\Zone;
use Closure;
use Modules\Presupuesto\ActoAdministrativo\ActoAdministrativoRecorder;
use Modules\Presupuesto\ActoAdministrativo\ActoAdministrativoRepository;
use Modules\Presupuesto\ActoAdministrativo\InvalidActoAdministrativo;
use Modules\Presupuesto\ActoAdministrativo\ModificacionesActoQuery;
use Modules\Presupuesto\ActoAdministrativo\NuevoActoAdministrativo;
use Modules\Presupuesto\ActoAdministrativo\OrigenActo;
use Modules\Presupuesto\Cdp\AuditoriaCdp;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Presupuesto\Modificaciones\ModificacionDatabase;

/**
 * Los actos de Planeación (`plan_acuerdos`) con las clases de Presupuesto y
 * OrigenActo::Planeacion.
 */
final class ActoPlaneacionRecorderTest extends TestCase
{
    use ModificacionDatabase;

    private const string TENANT = '01JBCD2V8Q4R7S9T1W3X5Y7Z9A';

    protected function setUp(): void
    {
        Storage::fake();
        $this->modificacionDatabase();
    }

    public function test_se_guarda_en_las_tablas_de_planeacion_y_se_audita_con_lo_guardado(): void
    {
        $id = $this->recorder()->create(self::nuevo(), null, self::autor());

        $fila = $this->db->table('plan_acuerdos')->sole();
        $this->assertSame([$id, 3, '2026', 'S', 'M', 1000.0], [(int) $fila->id_acuerdo, (int) $fila->consecutivo, $fila->vigencia, $fila->estado, $fila->tipo, (float) $fila->valoradicion]);
        $this->assertSame(0, $this->db->table('ccpetacuerdos')->count());
        $entrada = $this->db->table('auditoria')->sole();
        $this->assertSame(['crear', 'guardar', (string) $id], [$entrada->accion, $entrada->nombre_funcion, $entrada->consecutivo]);
        $this->assertContains('Adición|1,000.00', json_decode((string) $entrada->detalle, true)['cabecera']);
    }

    public function test_el_mismo_numero_puede_estar_en_presupuesto(): void
    {
        $this->acto(3);
        $this->assertGreaterThan(0, $this->recorder()->create(self::nuevo(), null, self::autor()));

        $this->rechaza(fn () => $this->recorder()->create(self::nuevo(), null, self::autor()), 'El número ya existe', 'number');
    }

    public function test_solo_es_una_modificacion_con_algun_valor(): void
    {
        $this->rechaza(fn () => $this->recorder()->create(self::nuevo(['agreement_type' => 'I', 'initial' => '5']), null, self::autor()), 'solo puede ser una modificación', 'agreement_type');
        $this->rechaza(fn () => $this->recorder()->create(self::nuevo(['addition' => '0']), null, self::autor()), 'Escriba el valor', 'addition');
        $this->assertSame(0, $this->db->table('plan_acuerdos')->count());
    }

    public function test_editar_audita_solo_lo_que_cambio(): void
    {
        $id = $this->acto(3, ['numero_acuerdo' => 'Adición de regalías', 'valoradicion' => 1000], planeacion: true);

        $this->recorder()->update($id, self::nuevo(['date' => '2026-03-10', 'addition' => '1200']), null, self::autor());

        $this->assertSame(1200.0, (float) $this->db->table('plan_acuerdos')->value('valoradicion'));
        $detalle = (string) $this->db->table('auditoria')->where('accion', 'editar')->sole()->detalle;
        $this->assertStringContainsString('1,000.00', $detalle);
        $this->assertStringContainsString('1,200.00', $detalle);
        $this->assertStringNotContainsString('regal', $detalle);
    }

    public function test_no_se_edita_uno_finalizado_ni_uno_anulado(): void
    {
        foreach (['F' => 'está finalizado', 'N' => 'está anulado'] as $estado => $mensaje) {
            $id = $this->acto(10, ['valoradicion' => 1000, 'estado' => $estado], planeacion: true);
            $this->rechaza(fn () => $this->recorder()->update($id, self::nuevo(), null, self::autor()), $mensaje);
        }
    }

    public function test_con_rubros_el_valor_no_baja_de_lo_registrado_ni_cambia_de_vigencia(): void
    {
        $id = $this->acto(3, ['valoradicion' => 1000, 'valortraslado' => 500], planeacion: true);
        $this->filaDetalle($this->db, 'plan_adiciones', $id, ['valor' => 600]);
        $this->filaDetalle($this->db, 'plan_adiciones', $id, ['valor' => 200]);
        $this->filaDetalle($this->db, 'plan_traslados', $id, ['valor' => 500, 'tipo' => 'C']);
        $this->filaDetalle($this->db, 'plan_traslados', $id, ['valor' => 500, 'tipo' => 'R']);

        $this->rechaza(fn () => $this->recorder()->update($id, self::nuevo(['addition' => '799.99', 'transfer' => '500']), null, self::autor()), '800.00', 'addition');
        $this->rechaza(fn () => $this->recorder()->update($id, self::nuevo(['addition' => '800', 'transfer' => '499']), null, self::autor()), '500.00', 'transfer');
        $this->rechaza(fn () => $this->recorder()->update($id, self::nuevo(['date' => '2027-01-05', 'transfer' => '500']), null, self::autor()), 'debe ser de 2026', 'date');
        $this->recorder()->update($id, self::nuevo(['addition' => '800', 'transfer' => '500']), null, self::autor());

        $this->assertSame(800.0, (float) $this->db->table('plan_acuerdos')->value('valoradicion'));
    }

    public function test_no_se_anula_con_rubros_ni_enlazado_a_un_acto_de_presupuesto(): void
    {
        $conRubros = $this->acto(3, ['valoradicion' => 1000], planeacion: true);
        $this->filaDetalle($this->db, 'plan_adiciones', $conRubros);
        $enlazado = $this->acto(4, ['valoradicion' => 1000], planeacion: true);
        $presupuesto = $this->acto(9, ['plan_acuerdo_id' => $enlazado]);

        $this->rechaza(fn () => $this->recorder()->annul($conRubros, self::autor()), 'ya tiene modificaciones');
        $this->rechaza(fn () => $this->recorder()->annul($enlazado, self::autor()), 'acto administrativo 9 de 2026 de Presupuesto');

        $this->db->table('ccpetacuerdos')->where('id_acuerdo', $presupuesto)->update(['estado' => 'N']);
        $this->recorder()->annul($enlazado, self::autor());
        $this->assertSame('N', $this->db->table('plan_acuerdos')->where('id_acuerdo', $enlazado)->value('estado'));
        $this->assertStringContainsString('Anulado', (string) $this->db->table('auditoria')->where('accion', 'anular')->sole()->detalle);
    }

    public function test_los_rubros_de_presupuesto_no_cuentan_para_planeacion(): void
    {
        $id = $this->acto(3, ['valoradicion' => 1000], planeacion: true);
        $this->filaDetalle($this->db, 'ccpet_adiciones', $id);

        $this->assertNull($this->recorder()->annulRefusal($id));
    }

    public function test_se_lee_el_de_planeacion_y_no_el_de_presupuesto(): void
    {
        $id = $this->acto(3, ['numero_acuerdo' => 'De planeación'], planeacion: true);
        $this->acto(8, ['numero_acuerdo' => 'De presupuesto']);

        $this->assertSame('De planeación', (new ActoAdministrativoRepository($this->db, OrigenActo::Planeacion))->find($id)?->description);
        $this->assertSame('De presupuesto', (new ActoAdministrativoRepository($this->db))->find($id)?->description);
    }

    /**
     * @param  array<string, string>  $cambios
     */
    private static function nuevo(array $cambios = []): NuevoActoAdministrativo
    {
        return NuevoActoAdministrativo::fromInput([
            'date' => '2026-04-01', 'act_type' => '1', 'agreement_type' => 'M', 'number' => '3', 'description' => 'Adición de regalías', 'addition' => '1000', ...$cambios,
        ]);
    }

    private static function autor(): AuditoriaCdp
    {
        return new AuditoriaCdp(new AuditContext(13, 458, 7, '10.0.0.1', '2026-12-23 10:00:00'), '1006', 'ana', 'guardar');
    }

    private function recorder(): ActoAdministrativoRecorder
    {
        return new ActoAdministrativoRecorder(
            $this->db,
            Storage::forTenant(self::TENANT, Zone::Uploads),
            new ModificacionesActoQuery(['propia' => fn () => $this->con], OrigenActo::Planeacion),
            OrigenActo::Planeacion,
        );
    }

    private function rechaza(Closure $accion, string $mensaje, ?string $campo = null): void
    {
        try {
            $accion();
            $this->fail('Se esperaba un error.');
        } catch (InvalidActoAdministrativo $error) {
            $this->assertStringContainsString($mensaje, $error->getMessage());
            if ($campo !== null) {
                $this->assertArrayHasKey($campo, $error->errors);
            }
        }
    }
}
