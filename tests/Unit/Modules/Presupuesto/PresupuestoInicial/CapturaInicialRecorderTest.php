<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\PresupuestoInicial;

use Modules\Presupuesto\PresupuestoInicial\InvalidCapturaInicial;
use Modules\Presupuesto\PresupuestoInicial\ValorInicial;
use Modules\Presupuesto\SeleccionCuentas\CatalogoPresupuestal;
use PHPUnit\Framework\TestCase;

/**
 * El guardado de Inicial de ingresos y de gastos, como
 * IngresosInicialModel::insertIngresoInicial() e insertAtributos() y
 * GastosInicialModel::inserGastosInicial(), con su auditoría.
 */
final class CapturaInicialRecorderTest extends TestCase
{
    use CapturaInicialDatabase;
    use VigenciaFinalizada;

    /**
     * @param  array<string, string|int>  $cambios
     */
    private static function valor(array $cambios = []): ValorInicial
    {
        return ValorInicial::fromInput([
            'dependencia' => '16', 'vigencia' => '2026', 'vigencia_gasto' => '1', 'medio_pago' => 'CSF',
            'cuenta' => '1.1.01.01', 'fuente' => '1.2.1', 'valor' => '1500', 'destinacion_especifica' => 'N',
            'detalle_sectorial' => '0', 'politica_publica' => '1', 'id_entidad' => '0', ...$cambios,
        ], true);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function filas(string $cuenta, string $fuente = '1.2.1', string $medioPago = 'CSF'): array
    {
        return array_map(fn (object $fila): array => (array) $fila, $this->db->table('ccpetinicialing')
            ->where('cuenta', $cuenta)->where('fuente', $fuente)->where('seccion_presupuestal', '16')->where('medio_pago', $medioPago)->where('vigencia', '2026')
            ->get(['cuenta', 'producto_servicio', 'valor', 'finalizar'])->all());
    }

    public function test_un_valor_nuevo_se_guarda_con_sus_atributos_y_se_audita_lo_creado(): void
    {
        $this->capturaDatabase();

        $this->recorder()->guardar(self::valor(['fuente' => '1.3.2', 'cuenta' => '1.1.01.02-01', 'valor' => '250.5']), self::auditoria(), 'Inicial de ingresos');

        $this->assertSame([['cuenta' => '1.1.01.02-01', 'producto_servicio' => '', 'valor' => 250.5, 'finalizar' => 'N']], $this->filas('1.1.01.02-01', '1.3.2'));
        $atributos = (array) $this->db->table('ccpet_destinoespecifico')->first();
        $this->assertSame(['1.1.01.02-01', '1.3.2', '16', 'N', '', '0000-00-00', '0', '1', 0], [
            $atributos['cuenta'], $atributos['fuente'], $atributos['seccion'], $atributos['destinacion_especifica'], $atributos['tiponorma'],
            $atributos['fechanorma'], $atributos['detalle_sectorial'], $atributos['politica_publica'], $atributos['id_entidad'],
        ], 'Sin fecha de norma se guarda 0000-00-00, como la legacy.');
        $auditoria = $this->db->table('auditoria')->first();
        $this->assertSame(['crear', '1.1.01.02-01-1.3.2-16-CSF-1', 'Inicial de ingresos'], [$auditoria->accion, $auditoria->consecutivo, $auditoria->nombre_funcion]);
        $this->assertStringContainsString('Valor|250.50', $auditoria->detalle);
        $this->assertStringContainsString('Industria - Avisos', $auditoria->detalle);
    }

    public function test_un_valor_existente_se_reemplaza_y_se_audita_el_cambio(): void
    {
        $this->capturaDatabase();

        $this->recorder()->guardar(self::valor(['destinacion_especifica' => 'S', 'tipo_norma' => '2', 'numero_norma' => '015', 'fecha_norma' => '2025-11-30', 'id_entidad' => '7']), self::auditoria(), 'Inicial de ingresos');

        $this->assertSame([['cuenta' => '1.1.01.01', 'producto_servicio' => '', 'valor' => 1500.0, 'finalizar' => 'N']], $this->filas('1.1.01.01'));
        $this->assertSame([70.0], array_column($this->filas('1.1.01.01', '1.2.1', 'SSF'), 'valor'), 'La otra situación de fondos no cambia.');
        $atributos = $this->db->table('ccpet_destinoespecifico')->first();
        $this->assertSame(['S', '2', '015', '2025-11-30', 7], [$atributos->destinacion_especifica, $atributos->tiponorma, $atributos->numeronorma, $atributos->fechanorma, $atributos->id_entidad]);
        $auditoria = $this->db->table('auditoria')->first();
        $this->assertSame('editar', $auditoria->accion);
        $this->assertStringContainsString('Valor|1,000.00 → 1,500.00', $auditoria->detalle);
        $this->assertStringContainsString('Destinación específica|No → Sí', $auditoria->detalle);
        $this->assertStringContainsString('Tercero oficial|(vacío) → 899999 Ministerio de Salud', $auditoria->detalle);
    }

    public function test_los_atributos_reemplazan_los_de_la_cuenta_la_fuente_y_la_dependencia(): void
    {
        $this->capturaDatabase();
        $this->recorder()->guardar(self::valor(['detalle_sectorial' => '10']), self::auditoria(), 'Inicial de ingresos');

        $this->recorder()->guardar(self::valor(['medio_pago' => 'SSF', 'politica_publica' => '8111']), self::auditoria(), 'Inicial de ingresos');

        $this->assertSame(1, $this->db->table('ccpet_destinoespecifico')->count(), 'Son los mismos para las dos situaciones de fondos.');
        $this->assertSame(['0', '8111'], [(string) $this->db->table('ccpet_destinoespecifico')->value('detalle_sectorial'), (string) $this->db->table('ccpet_destinoespecifico')->value('politica_publica')]);
    }

    public function test_un_auxiliar_por_cpc_se_guarda_como_la_cuenta_base_con_su_producto(): void
    {
        $this->capturaDatabase();

        $this->recorder()->guardar(self::valor(['cuenta' => '1.1.02.01-83111', 'valor' => '350']), self::auditoria(), 'Inicial de ingresos');

        $this->assertSame([['cuenta' => '1.1.02.01', 'producto_servicio' => '83111', 'valor' => 350.0, 'finalizar' => 'N']], $this->filas('1.1.02.01'));
        $this->assertSame('1.1.02.01-83111', $this->db->table('ccpet_destinoespecifico')->value('cuenta'), 'Los atributos llevan la cuenta con el auxiliar.');
        $this->assertSame('editar', $this->db->table('auditoria')->value('accion'));
    }

    public function test_la_politica_publica_por_defecto_de_la_legacy_se_acepta(): void
    {
        $this->capturaDatabase();

        $this->recorder()->guardar(self::valor(['politica_publica' => '1']), self::auditoria(), 'Inicial de ingresos');

        $this->assertSame('1', (string) $this->db->table('ccpet_destinoespecifico')->value('politica_publica'), 'No está en el catálogo, pero es la de la legacy.');
    }

    public function test_un_valor_cero_tambien_se_guarda(): void
    {
        $this->capturaDatabase();

        $this->recorder()->guardar(self::valor(['valor' => '0']), self::auditoria(), 'Inicial de ingresos');

        $this->assertSame([0.0], array_column($this->filas('1.1.01.01'), 'valor'));
    }

    public function test_gastos_guarda_solo_el_valor_en_su_tabla(): void
    {
        $this->capturaDatabase();
        $valor = ValorInicial::fromInput(['dependencia' => '16', 'vigencia' => '2026', 'vigencia_gasto' => '1', 'medio_pago' => 'CSF', 'cuenta' => '2.1.1.01', 'fuente' => '1.2.1', 'valor' => '950'], false);

        $this->recorder(CatalogoPresupuestal::Gastos)->guardar($valor, self::auditoria(), 'Inicial de gastos');

        $this->assertSame([950.0], $this->db->table('ccpetinicialgastosfun')->where('cuenta', '2.1.1.01')->pluck('valor')->all());
        $this->assertSame(0, $this->db->table('ccpet_destinoespecifico')->count());
        $this->assertSame([1000.0], array_column($this->filas('1.1.01.01'), 'valor'), 'Los ingresos no cambian.');
        $auditoria = $this->db->table('auditoria')->first();
        $this->assertSame(['editar', 'Inicial de gastos'], [$auditoria->accion, $auditoria->nombre_funcion]);
        $this->assertStringContainsString('Valor|800.00 → 950.00', $auditoria->detalle);
        $this->assertStringNotContainsString('Destinación', $auditoria->detalle);
    }

    public function test_gastos_no_guarda_una_cuenta_que_no_es_de_su_catalogo(): void
    {
        $this->capturaDatabase();

        $this->expectException(InvalidCapturaInicial::class);
        $this->recorder(CatalogoPresupuestal::Gastos)->guardar(self::valor(), self::auditoria(), 'Inicial de gastos');
    }

    public function test_sin_modulo_no_se_audita(): void
    {
        $this->capturaDatabase();

        $this->recorder()->guardar(self::valor(), self::auditoria(0), 'Inicial de ingresos');

        $this->assertSame(0, $this->db->table('auditoria')->count());
        $this->assertSame([1500.0], array_column($this->filas('1.1.01.01'), 'valor'));
    }

    /**
     * @return iterable<string, array{0: array<string, string>, 1: string}>
     */
    public static function rechazos(): iterable
    {
        yield 'vigencia cerrada' => [['vigencia' => '2025'], 'vigencia'];
        yield 'dependencia inactiva' => [['dependencia' => '17'], 'dependencia'];
        yield 'vigencia del gasto que no existe' => [['vigencia_gasto' => '9'], 'vigencia_gasto'];
        yield 'cuenta que la dependencia no tiene' => [['dependencia' => '21', 'cuenta' => '1.1.01.02-01'], 'cuenta'];
        yield 'cuenta de agrupación' => [['cuenta' => '1.1.01'], 'cuenta'];
        yield 'fuente que no existe' => [['fuente' => '9.9'], 'fuente'];
        yield 'detalle sectorial inactivo' => [['detalle_sectorial' => '3'], 'detalle_sectorial'];
        yield 'tipo de norma que no existe' => [['destinacion_especifica' => 'S', 'tipo_norma' => '7', 'numero_norma' => '1', 'fecha_norma' => '2026-01-01'], 'tipo_norma'];
        yield 'política pública que no existe' => [['politica_publica' => '99'], 'politica_publica'];
        yield 'tercero que no existe' => [['id_entidad' => '55'], 'id_entidad'];
    }

    /**
     * @param  array<string, string>  $cambios
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('rechazos')]
    public function test_no_se_guarda_lo_que_no_cumple(array $cambios, string $campo): void
    {
        $this->capturaDatabase();

        try {
            $this->recorder()->guardar(self::valor($cambios), self::auditoria(), 'Inicial de ingresos');
            $this->fail('Debía rechazarse.');
        } catch (InvalidCapturaInicial $error) {
            $this->assertArrayHasKey($campo, $error->errors);
        }
        $this->assertSame([1000.0], array_column($this->filas('1.1.01.01'), 'valor'));
        $this->assertSame(0, $this->db->table('ccpet_destinoespecifico')->count());
        $this->assertSame(0, $this->db->table('auditoria')->count());
    }

    public function test_no_guarda_en_una_vigencia_con_el_presupuesto_inicial_finalizado(): void
    {
        $this->capturaDatabase();
        $this->finalizarVigencia($this->db, '2026');

        try {
            $this->recorder()->guardar(self::valor(['valor' => '1']), self::auditoria(), 'Inicial de ingresos');
            $this->fail('Guardó en una vigencia finalizada.');
        } catch (InvalidCapturaInicial $error) {
            $this->assertStringContainsString('El presupuesto inicial de 2026 está finalizado con el acto N° 1 del 10/12/2025', $error->getMessage());
        }
        $this->assertSame([1000.0], array_column($this->filas('1.1.01.01'), 'valor'));
        $this->assertSame(0, $this->db->table('auditoria')->count());
    }
}
