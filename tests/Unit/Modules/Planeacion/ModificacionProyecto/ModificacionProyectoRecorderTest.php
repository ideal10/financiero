<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\ModificacionProyecto;

use Closure;
use Modules\Presupuesto\Modificaciones\InvalidModificacion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ModificacionProyectoRecorderTest extends TestCase
{
    use ProyectosEnBanco;

    public function test_una_adicion_guarda_sus_rubros_con_la_meta_y_se_audita(): void
    {
        $acto = $this->acto(3, ['valoradicion' => 900], planeacion: true);

        $this->guardar(1, $acto, [self::rubro(600), self::rubro(300, ['fuente' => '1.3.2'])]);

        $fila = $this->db->table('plan_adiciones')->orderBy('id_adicion')->first();
        $this->assertSame(
            [$acto, '2026-03-10', '2026', 'G', 'Inversion', '16', 'CSF', '1', '2026000001', '4003017000', '', '1.2.1', 600.0, 'S', 'IN', '7'],
            [
                (int) $fila->id_acuerdo, $fila->fecha, $fila->vigencia, $fila->tipo_cuenta, $fila->tipo_gasto, $fila->seccion_presupuestal, $fila->medio_pago, $fila->codigo_vigenciag,
                $fila->bpim, $fila->programatico, $fila->cuenta, $fila->fuente, (float) $fila->valor, $fila->estado, $fila->origen, $fila->meta,
            ],
        );
        $this->assertSame('S', $this->db->table('plan_acuerdos')->value('estado'));
        $entrada = $this->db->table('auditoria')->sole();
        $this->assertSame(['crear', (string) $acto], [$entrada->accion, $entrada->consecutivo]);
        $this->assertStringContainsString('Acueducto rural', $entrada->detalle);
        $this->assertContains('Valor registrado|900.00', json_decode($entrada->detalle, true)['cabecera']);
    }

    public function test_guardar_de_nuevo_reemplaza_los_rubros_y_audita_solo_lo_que_cambio(): void
    {
        $acto = $this->acto(3, ['valoradicion' => 900], planeacion: true);
        $this->guardar(1, $acto, [self::rubro(600), self::rubro(200, ['fuente' => '1.3.2'])]);

        $this->guardar(1, $acto, [self::rubro(600), self::rubro(300, ['fuente' => '1.3.2'])]);

        $this->assertSame(900.0, (float) $this->db->table('plan_adiciones')->sum('valor'));
        $detalle = json_decode($this->db->table('auditoria')->where('accion', 'editar')->sole()->detalle, true);
        $this->assertContains('Valor registrado|800.00 → 900.00', $detalle['cabecera']);
        $this->assertCount(2, $detalle['detalle']['contenido']);
    }

    public function test_un_traslado_guarda_los_dos_lados_con_el_tipo_de_gasto_como_codigo(): void
    {
        $acto = $this->acto(3, ['valortraslado' => 400], planeacion: true);

        $this->guardar(3, $acto, [self::rubro(400, ['tipo' => 'R']), self::rubro(400, ['tipo' => 'C', 'fuente' => '1.3.2'])], finalizar: true);

        $this->assertSame([['R', '3'], ['C', '3']], $this->db->table('plan_traslados')->orderBy('id_traslado')->get()->map(static fn (object $fila): array => [$fila->tipo, $fila->tipo_gasto])->all());
        $this->assertSame('F', $this->db->table('plan_acuerdos')->value('estado'));
    }

    public function test_los_rubros_no_suman_mas_que_el_acto_en_ningun_lado(): void
    {
        $adicion = $this->acto(3, ['valoradicion' => 100], planeacion: true);
        $traslado = $this->acto(4, ['valortraslado' => 100], planeacion: true);

        $this->rechaza(fn () => $this->guardar(1, $adicion, [self::rubro(100.01)]), 'Los rubros suman $100.01 y el acto autoriza $100.00');
        $this->rechaza(fn () => $this->guardar(3, $traslado, [self::rubro(100, ['tipo' => 'R']), self::rubro(101, ['tipo' => 'C', 'fuente' => '1.3.2'])]), 'Los créditos suman $101.00');
        $this->assertSame(0, $this->db->table('plan_adiciones')->count() + $this->db->table('plan_traslados')->count() + $this->db->table('auditoria')->count());
    }

    public function test_solo_se_finaliza_cuando_cada_modificacion_del_acto_suma_su_valor(): void
    {
        $acto = $this->acto(3, ['valoradicion' => 100, 'valorreduccion' => 50], planeacion: true);

        $this->rechaza(fn () => $this->guardar(1, $acto, [self::rubro(99)], finalizar: true), 'en Adición');
        $this->rechaza(fn () => $this->guardar(1, $acto, [self::rubro(100)], finalizar: true), 'en Reducción');
        $this->assertSame(0, $this->db->table('plan_adiciones')->count());

        $this->guardar(1, $acto, [self::rubro(100)]);
        $this->guardar(2, $acto, [self::rubro(50, ['fuente' => '1.3.2'])], finalizar: true);
        $this->assertSame('F', $this->db->table('plan_acuerdos')->value('estado'));
    }

    /**
     * @param  array<string, mixed>  $valores
     */
    #[DataProvider('actosCerrados')]
    public function test_solo_se_registra_en_un_acto_activo_con_ese_valor(array $valores, string $mensaje): void
    {
        $acto = $this->acto(3, $valores, planeacion: true);

        $this->rechaza(fn () => $this->guardar(1, $acto, [self::rubro(10)]), $mensaje);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function actosCerrados(): iterable
    {
        yield 'finalizado' => [['valoradicion' => 100, 'estado' => 'F'], 'está finalizado'];
        yield 'anulado' => [['valoradicion' => 100, 'estado' => 'N'], 'está anulado'];
        yield 'sin valor de adición' => [['valorreduccion' => 100], 'no tiene valor de adición'];
    }

    public function test_un_rubro_nuevo_debe_estar_en_el_banco_pero_el_que_ya_tenia_se_conserva(): void
    {
        $acto = $this->acto(3, ['valoradicion' => 900], planeacion: true);
        $fuera = self::rubro(10, ['meta' => '99']);
        $this->rechaza(fn () => $this->guardar(1, $acto, [$fuera]), 'no está en el banco de proyectos de 2026', 'detalle.0');

        $this->filaDetalle($this->db, 'plan_adiciones', $acto, ['cuenta' => '', 'bpim' => '2026000001', 'programatico' => '4003017000', 'meta' => '99', 'valor' => 10]);
        $this->guardar(1, $acto, [$fuera, self::rubro(20)]);

        $this->assertSame(30.0, (float) $this->db->table('plan_adiciones')->sum('valor'));
    }

    public function test_una_reduccion_no_supera_el_saldo_del_banco_si_no_esta_en_el_presupuesto(): void
    {
        $acto = $this->acto(3, ['valorreduccion' => 5000], planeacion: true);

        $this->rechaza(fn () => $this->guardar(2, $acto, [self::rubro(1000.01)]), 'mayor al saldo ($1,000.00)', 'detalle.0');
        $this->guardar(2, $acto, [self::rubro(1000)]);

        $this->assertSame(1000.0, (float) $this->db->table('plan_reducciones')->sum('valor'));
    }

    public function test_con_presupuesto_el_saldo_es_el_de_presupuesto_y_solo_limita_lo_que_sube(): void
    {
        $this->db->table('ccpproyectospresupuesto_presupuesto')->insert([
            'codproyecto' => 1, 'id_fuente' => '1.2.1', 'medio_pago' => 'CSF', 'valorcsf' => 300, 'valorssf' => 0, 'indicador_producto' => '4003017000', 'metas' => '7', 'vigencia_gasto' => '1',
        ]);
        $acto = $this->acto(3, ['valortraslado' => 5000], planeacion: true);

        $this->rechaza(fn () => $this->guardar(3, $acto, [self::rubro(301, ['tipo' => 'R'])]), 'mayor al saldo ($300.00)', 'detalle.0');
        $this->guardar(3, $acto, [self::rubro(300, ['tipo' => 'R'])]);
        $this->db->table('ccpproyectospresupuesto_presupuesto')->update(['valorcsf' => 100]);
        $this->guardar(3, $acto, [self::rubro(250, ['tipo' => 'R'])]);

        $this->assertSame(250.0, (float) $this->db->table('plan_traslados')->sum('valor'));
    }

    public function test_se_pueden_quitar_todos_los_rubros_pero_no_guardar_un_acto_vacio(): void
    {
        $acto = $this->acto(3, ['valoradicion' => 100], planeacion: true);
        $this->rechaza(fn () => $this->guardar(1, $acto, []), 'Agregue al menos un rubro');
        $this->guardar(1, $acto, [self::rubro(100)]);

        $this->guardar(1, $acto, []);

        $this->assertSame(0, $this->db->table('plan_adiciones')->count());
        $this->assertStringContainsString('100.00 → 0.00', $this->db->table('auditoria')->where('accion', 'editar')->sole()->detalle);
    }

    public function test_quitar_el_finalizado_pide_un_motivo_y_lo_audita(): void
    {
        $acto = $this->acto(3, ['valoradicion' => 100, 'estado' => 'F'], planeacion: true);

        $this->rechaza(fn () => $this->recorder()->reabrir($acto, '  corto  ', self::auditoria(), 'reabrir'), 'Escriba el motivo');
        $this->recorder()->reabrir($acto, 'Falta un rubro de regalías', self::auditoria(), 'reabrir');

        $this->assertSame('S', $this->db->table('plan_acuerdos')->value('estado'));
        $entrada = $this->db->table('auditoria')->sole();
        $this->assertSame('editar', $entrada->accion);
        $this->assertStringContainsString('Falta un rubro de regal', $entrada->detalle);
        $this->rechaza(fn () => $this->recorder()->reabrir($acto, 'Falta un rubro de regalías', self::auditoria(), 'reabrir'), 'está activo');
    }

    public function test_no_se_abre_uno_que_ya_uso_un_acto_finalizado_de_presupuesto(): void
    {
        $acto = $this->acto(3, ['valoradicion' => 100, 'estado' => 'F'], planeacion: true);
        $this->acto(20, ['plan_acuerdo_id' => $acto, 'estado' => 'F']);

        $this->rechaza(fn () => $this->recorder()->reabrir($acto, 'Falta un rubro de regalías', self::auditoria(), 'reabrir'), 'El acto 20 de 2026 de Presupuesto');
    }

    private function rechaza(Closure $accion, string $mensaje, ?string $campo = null): void
    {
        try {
            $accion();
            $this->fail('Se esperaba un error.');
        } catch (InvalidModificacion $error) {
            $this->assertStringContainsString($mensaje, $error->getMessage());
            if ($campo !== null) {
                $this->assertArrayHasKey($campo, $error->errors);
            }
        }
    }
}
