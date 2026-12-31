<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\PresupuestoInicial;

use Modules\Presupuesto\PresupuestoInicial\InvalidCapturaInicial;
use Modules\Presupuesto\PresupuestoInicial\ValorInversion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * El guardado de Inicial de inversión, como
 * InversionInicialController::saveAtributos() e InversionInicialModel, con
 * su auditoría.
 */
final class InversionInicialRecorderTest extends TestCase
{
    use InversionInicialDatabase;
    use VigenciaFinalizada;

    protected function setUp(): void
    {
        $this->inversionDatabase();
    }

    /**
     * @param  array<string, string>  $cambios
     */
    private static function valor(array $cambios = []): ValorInversion
    {
        return ValorInversion::fromInput([
            'pdt' => '1', 'vigencia' => '2026', 'bpin' => 'B2', 'indicador' => '459903100', 'meta' => '', 'fuente' => '1.2.1', 'medio_pago' => 'CSF',
            'valor' => '500', 'vigencia_gasto' => '1', 'politica_publica' => '8111', 'detalle_sectorial' => '0', 'sectorial_gasto' => '0', ...$cambios,
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function filas(int $proyecto): array
    {
        return array_map(fn (object $f): array => [
            'medio' => $f->medio_pago, 'csf' => (float) $f->valorcsf, 'ssf' => (float) $f->valorssf, 'indicador' => $f->indicador_producto, 'metas' => $f->metas,
        ], $this->db->table('ccpproyectospresupuesto_presupuesto')->where('codproyecto', $proyecto)->orderBy('id')->get()->all());
    }

    public function test_reemplaza_las_filas_de_la_situacion_por_indicador_o_producto_sin_meta(): void
    {
        $this->recorder()->guardar(self::valor(), self::auditoria(), 'Inicial de inversión');

        $this->assertSame([
            ['medio' => 'SSF', 'csf' => 0.0, 'ssf' => 30.0, 'indicador' => '459903100', 'metas' => ''],
            ['medio' => 'CSF', 'csf' => 999.0, 'ssf' => 0.0, 'indicador' => '459903100', 'metas' => 'X'],
            ['medio' => 'CSF', 'csf' => 77.0, 'ssf' => 0.0, 'indicador' => '459903100', 'metas' => 'M1'],
            ['medio' => 'CSF', 'csf' => 500.0, 'ssf' => 0.0, 'indicador' => '459903100', 'metas' => ''],
        ], $this->filas(1), 'Se borran las de meta 0 y la del producto 4599031; quedan la otra situación y las de otra meta.');
        $nueva = $this->db->table('ccpproyectospresupuesto_presupuesto')->orderByDesc('id')->first();
        $this->assertSame(['8111', '1', '0', '0', 'S'], [$nueva->politicas_publicas, $nueva->vigencia_gasto, $nueva->detalle_sectorial, $nueva->sectorial_gasto, $nueva->estado]);
        $this->assertSame(2, $this->db->table('ccpproyectospresupuesto')->count(), 'Usa el proyecto activo de la dependencia.');
        $this->assertSame([1000.0], array_column($this->filas(2), 'csf'), 'El proyecto inactivo no cambia.');
    }

    /** La legacy borraba el valor de la vigencia actual al guardar el de la vigencia futura. */
    public function test_cada_vigencia_del_gasto_conserva_su_valor(): void
    {
        $this->db->table('ccpet_vigenciadelgasto')->insert(['codigo' => '4', 'nombre' => 'VIGENCIAS FUTURAS']);
        $this->db->table('ccpproyectospresupuesto_presupuesto')->where('id', 1)->update(['vigencia_gasto' => '']);
        $valores = fn (): array => $this->db->table('ccpproyectospresupuesto_presupuesto')->where('codproyecto', 1)->where('medio_pago', 'CSF')->where('metas', '')
            ->orderBy('vigencia_gasto')->get()->map(fn (object $f): array => [$f->vigencia_gasto, (float) $f->valorcsf])->all();

        $this->recorder()->guardar(self::valor(['valor' => '357']), self::auditoria(), 'Inicial de inversión');
        $this->recorder()->guardar(self::valor(['valor' => '100', 'vigencia_gasto' => '4']), self::auditoria(), 'Inicial de inversión');
        $this->assertSame([['1', 357.0], ['4', 100.0]], $valores(), 'La guardada sin vigencia del gasto es de la actual y se reemplaza.');
        $this->assertSame(0, $this->db->table('ccpproyectospresupuesto_presupuesto')->where('id', 1)->count());

        $this->recorder()->guardar(self::valor(['valor' => '120', 'vigencia_gasto' => '4']), self::auditoria(), 'Inicial de inversión');
        $this->assertSame([['1', 357.0], ['4', 120.0]], $valores());
        $this->assertSame(['editar', 'crear', 'editar'], $this->db->table('auditoria')->orderBy('id')->pluck('accion')->all());
    }

    public function test_agrega_el_indicador_al_proyecto_una_sola_vez(): void
    {
        $this->recorder()->guardar(self::valor(), self::auditoria(), 'Inicial de inversión');
        $this->recorder()->guardar(self::valor(['valor' => '600']), self::auditoria(), 'Inicial de inversión');

        $productos = $this->db->table('ccpproyectospresupuesto_productos')->get()->all();
        $this->assertCount(1, $productos);
        $this->assertSame([1, '45', '4599', '1000', '4599031', '459903100', 'S'], [
            (int) $productos[0]->codproyecto, $productos[0]->sector, $productos[0]->programa, $productos[0]->subprograma, $productos[0]->producto, $productos[0]->indicador, $productos[0]->estado,
        ]);
    }

    public function test_sin_proyecto_de_presupuesto_lo_crea_para_la_dependencia_del_proyecto(): void
    {
        $this->recorder()->guardar(self::valor([
            'bpin' => 'B1', 'indicador' => '190500100', 'medio_pago' => 'SSF', 'valor' => '0', 'detalle_sectorial' => '19.01.17', 'sectorial_gasto' => '2', 'politica_publica' => '1',
        ]), self::auditoria(), 'Inicial de inversión');

        $proyecto = $this->db->table('ccpproyectospresupuesto')->where('codigo', 'B1')->first();
        $this->assertSame(['21', 2026, 'Proyecto salud', 'Proyecto salud', 'N', 'S'], [
            $proyecto->idunidadej, (int) $proyecto->vigencia, $proyecto->nombre, $proyecto->descripcion, $proyecto->aprobado, $proyecto->estado,
        ]);
        $this->assertSame([['medio' => 'SSF', 'csf' => 0.0, 'ssf' => 0.0, 'indicador' => '190500100', 'metas' => '']], $this->filas((int) $proyecto->id), 'Un valor cero también se guarda.');
        $auditoria = $this->db->table('auditoria')->first();
        $this->assertSame(['crear', '19.05.1000.001.00-B1-1.2.1-21-SSF-1'], [$auditoria->accion, $auditoria->consecutivo]);
        $this->assertStringContainsString('Valor|0.00', $auditoria->detalle);
        $this->assertStringContainsString('Detalle sectorial|19.01.17', $auditoria->detalle);
    }

    public function test_la_auditoria_de_una_edicion_guarda_lo_que_cambio(): void
    {
        $this->recorder()->guardar(self::valor(), self::auditoria(), 'Inicial de inversión');

        $auditoria = $this->db->table('auditoria')->first();
        $this->assertSame(['editar', 'Inicial de inversión', '45.99.1000.031.00-B2-1.2.1-16-CSF-1'], [$auditoria->accion, $auditoria->nombre_funcion, $auditoria->consecutivo]);
        $this->assertStringContainsString('Valor|255.00 → 500.00', $auditoria->detalle, 'Antes: lo que se borró (250 del indicador y 5 del producto).');
        $this->assertStringContainsString('Política pública|1000 → 8111', $auditoria->detalle);
        $this->assertStringContainsString('Proyecto|B2 Proyecto gobierno', $auditoria->detalle);
        $this->assertStringNotContainsString('Vigencia del gasto|', $auditoria->detalle, 'Lo que no cambió no se repite.');
    }

    public function test_con_metas_reemplaza_la_de_la_meta_y_las_sin_meta(): void
    {
        $this->db->table('configbasica')->update(['meta' => 1]);

        $this->recorder()->guardar(self::valor(['meta' => 'M1', 'valor' => '65']), self::auditoria(), 'Inicial de inversión');

        $this->assertSame(
            [['SSF', '', 30.0], ['CSF', 'X', 999.0], ['CSF', 'M1', 65.0]],
            array_map(fn (array $f): array => [$f['medio'], $f['metas'], $f['csf'] + $f['ssf']], $this->filas(1)),
            'Se borran la de la meta M1, la de meta 0 y la del producto; queda la de otra meta.',
        );
    }

    public function test_acepta_la_politica_sin_definir_de_la_legacy(): void
    {
        $this->recorder()->guardar(self::valor(['politica_publica' => '1']), self::auditoria(), 'Inicial de inversión');

        $this->assertSame('1', $this->db->table('ccpproyectospresupuesto_presupuesto')->orderByDesc('id')->value('politicas_publicas'));
    }

    public function test_sin_modulo_no_se_audita(): void
    {
        $this->recorder()->guardar(self::valor(), self::auditoria(0), 'Inicial de inversión');

        $this->assertSame(0, $this->db->table('auditoria')->count());
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function rechazos(): array
    {
        return [
            'vigencia cerrada' => [['vigencia' => '2025'], 'vigencia'],
            'fuente que no está en el plan' => [['fuente' => '1.3.2'], 'rubro'],
            'proyecto inactivo' => [['bpin' => 'B3'], 'rubro'],
            'otro plan de desarrollo' => [['pdt' => '2'], 'rubro'],
            'vigencia del gasto que no existe' => [['vigencia_gasto' => '9'], 'vigencia_gasto'],
            'política que no existe' => [['politica_publica' => '9999'], 'politica_publica'],
            'detalle sectorial de otro sector' => [['detalle_sectorial' => '19.01.17'], 'detalle_sectorial'],
            'sectorial del gasto fuera de salud' => [['sectorial_gasto' => '2'], 'sectorial_gasto'],
        ];
    }

    /**
     * @param  array<string, string>  $cambios
     */
    #[DataProvider('rechazos')]
    public function test_rechaza_y_no_cambia_nada(array $cambios, string $campo): void
    {
        try {
            $this->recorder()->guardar(self::valor($cambios), self::auditoria(), 'Inicial de inversión');
            $this->fail('Debía rechazarse.');
        } catch (InvalidCapturaInicial $error) {
            $this->assertArrayHasKey($campo, $error->errors);
        }

        $this->assertCount(5, $this->filas(1));
        $this->assertSame(0, $this->db->table('auditoria')->count());
        $this->assertSame(0, $this->db->table('ccpproyectospresupuesto_productos')->count());
    }

    public function test_no_deja_en_cero_un_rubro_con_ejecucion_en_esa_situacion(): void
    {
        $this->db->table('ccpetrp')->insert(['consvigencia' => 1, 'vigencia' => '2026', 'tipo_mov' => '201']);
        $this->db->table('ccpetrp_detalle')->insert([
            'consvigencia' => 1, 'vigencia' => '2026', 'tipo_mov' => '201', 'seccion_presupuestal' => '16', 'bpim' => 'B2', 'fuente' => '1.2.1',
            'indicador_producto' => '459903100', 'medio_pago' => 'CSF',
        ]);

        try {
            $this->recorder()->guardar(self::valor(['valor' => '0']), self::auditoria(), 'Inicial de inversión');
            $this->fail('Dejó en cero un rubro con ejecución.');
        } catch (InvalidCapturaInicial $error) {
            $this->assertArrayHasKey('valor', $error->errors);
            $this->assertStringContainsString('situación CSF y vigencia del gasto 1 porque ya registra ejecución presupuestal: Compromisos / RP (1).', $error->getMessage());
        }
        $this->assertCount(5, $this->filas(1));
        $this->assertSame(0, $this->db->table('auditoria')->count());

        $this->recorder()->guardar(self::valor(['valor' => '0', 'medio_pago' => 'SSF']), self::auditoria(), 'Inicial de inversión');
        $this->recorder()->guardar(self::valor(['valor' => '10']), self::auditoria(), 'Inicial de inversión');
        $this->assertSame(2, $this->db->table('auditoria')->count(), 'La otra situación y un valor distinto de cero sí se guardan.');
    }

    public function test_no_guarda_en_una_vigencia_con_el_presupuesto_inicial_finalizado(): void
    {
        $this->finalizarVigencia($this->db, '2026');

        try {
            $this->recorder()->guardar(self::valor(), self::auditoria(), 'Inicial de inversión');
            $this->fail('Guardó en una vigencia finalizada.');
        } catch (InvalidCapturaInicial $error) {
            $this->assertStringContainsString('quite el finalizado en Liquidación del presupuesto inicial', $error->getMessage());
        }
        $this->assertCount(5, $this->filas(1));
        $this->assertSame(0, $this->db->table('auditoria')->count());
    }
}
