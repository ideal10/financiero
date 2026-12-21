<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\SeleccionCuentas;

use App\Audit\AuditContext;
use Modules\Presupuesto\SeleccionCuentas\AuxiliaresCuenta;
use Modules\Presupuesto\SeleccionCuentas\CatalogoPresupuestal;
use Modules\Presupuesto\SeleccionCuentas\InvalidSeleccionCuentas;
use PHPUnit\Framework\TestCase;

/**
 * Marcar cuentas y guardar auxiliares como los modelos legacy, con la
 * revisión de uso y la auditoría que la legacy no tenía.
 */
final class SeleccionCuentasRecorderTest extends TestCase
{
    use SeleccionCuentasDatabase;

    protected function setUp(): void
    {
        $this->seleccionDatabase();
    }

    private function contexto(int $modulo = 3): AuditContext
    {
        return new AuditContext($modulo, 44, 7, '10.0.0.1', '2026-12-20 10:00:00');
    }

    private function marcar(string $rubro, bool $seleccionar, string $dependencia = '16'): void
    {
        $this->recorder()->marcar(CatalogoPresupuestal::Gastos, $dependencia, $rubro, $seleccionar, 'contador', $this->contexto(), 'Catálogo');
    }

    /**
     * @param  list<array{string, string}>  $auxiliares
     */
    private function guardar(string $codigo, array $auxiliares, bool $cpc = false, string $dependencia = '16'): void
    {
        $this->recorder()->guardarAuxiliares(CatalogoPresupuestal::Gastos, AuxiliaresCuenta::fromInput([
            'codigo' => $codigo, 'dependencia' => $dependencia, 'cpc' => $cpc ? '1' : '0',
            'auxiliares' => array_map(fn (array $a): array => ['codigo_auxiliar' => $a[0], 'nombre' => $a[1]], $auxiliares),
        ], CatalogoPresupuestal::Gastos), $this->contexto(), 'Catálogo');
    }

    public function test_marcar_guarda_la_cuenta_en_las_seleccionadas_de_la_dependencia(): void
    {
        $this->marcar('2.1.1.01-01', true);

        $fila = $this->db->table('cuentasgastosccpetseleccionadas')->first();
        self::assertSame(['2.1.1.01-01', 'Cuenta 2.1.1.01 - Planta', 'C', 4, 'contador', '16'], [$fila->codigo, $fila->nombre, $fila->tipo, (int) $fila->nivel, $fila->user, $fila->dependencia]);
        $auditoria = $this->db->table('auditoria')->first();
        self::assertSame(['editar', '2.1.1.01-01'], [$auditoria->accion, $auditoria->consecutivo]);
        self::assertStringContainsString('Para uso de la entidad', $auditoria->detalle);
    }

    public function test_marcar_dos_veces_no_duplica_ni_audita_de_nuevo(): void
    {
        $this->marcar('2.1.1.02', true);
        $this->marcar('2.1.1.02', true);

        self::assertSame(1, $this->db->table('cuentasgastosccpetseleccionadas')->count());
        self::assertSame(1, $this->db->table('auditoria')->count());
    }

    public function test_desmarcar_borra_solo_la_de_la_dependencia(): void
    {
        $this->marcar('2.1.1.01', true, '16');
        $this->marcar('2.1.1.01', true, '21');
        $this->marcar('2.1.1.01', false, '16');

        self::assertSame(['21'], $this->db->table('cuentasgastosccpetseleccionadas')->pluck('dependencia')->all());
    }

    public function test_no_marca_cuentas_de_agrupacion_ni_auxiliares_de_otra_dependencia(): void
    {
        foreach (['2.1.1', '2.9', '2.1.1.01-99'] as $rubro) {
            try {
                $this->marcar($rubro, true);
                self::fail("Marcó {$rubro}");
            } catch (InvalidSeleccionCuentas) {
            }
        }
        self::assertSame(0, $this->db->table('cuentasgastosccpetseleccionadas')->count());
    }

    public function test_guardar_auxiliares_los_crea_con_los_datos_de_la_cuenta(): void
    {
        $this->guardar('2.1.1.02', [['01', 'Honorarios'], ['02', 'Viáticos']]);

        $filas = $this->db->table('cuentasccpet')->where('codigo', '2.1.1.02')->where('codigo_auxiliar', '<>', '')->orderBy('codigo_auxiliar')->get();
        self::assertSame(['01', '02'], $filas->pluck('codigo_auxiliar')->all());
        self::assertSame(['Cuenta 2.1.1.02', 'Honorarios', '16', 'S', 2, 'C', 4], [$filas[0]->nombre, $filas[0]->nombre_auxiliar, $filas[0]->dependencia, $filas[0]->utilizadas, (int) $filas[0]->version, $filas[0]->tipo, (int) $filas[0]->nivel]);
        $auditoria = $this->db->table('auditoria')->first();
        self::assertSame(['crear', '2.1.1.02'], [$auditoria->accion, $auditoria->consecutivo]);
        self::assertStringContainsString('Viáticos', $auditoria->detalle);
    }

    public function test_guardar_reemplaza_solo_los_de_la_dependencia_y_audita_el_cambio(): void
    {
        $this->guardar('2.1.1.01', [['01', 'Planta global'], ['02', 'Temporal']]);

        self::assertSame(['Del concejo'], $this->db->table('cuentasccpet')->where('dependencia', '21')->pluck('nombre_auxiliar')->all());
        self::assertSame(['Planta global', 'Temporal'], $this->db->table('cuentasccpet')->where('dependencia', '16')->orderBy('codigo_auxiliar')->pluck('nombre_auxiliar')->all());
        $auditoria = $this->db->table('auditoria')->first();
        self::assertSame('editar', $auditoria->accion);
        self::assertStringContainsString('Planta', $auditoria->detalle);
        self::assertStringContainsString('Temporal', $auditoria->detalle);
    }

    public function test_por_cpc_marca_todas_las_filas_de_la_cuenta_como_la_legacy(): void
    {
        $this->guardar('2.1.1.01', [['83111', 'Consultoría']], cpc: true);

        self::assertSame([1, 1, 1], $this->db->table('cuentasccpet')->where('codigo', '2.1.1.01')->orderBy('id')->pluck('cpc')->map(fn ($c): int => (int) $c)->all());
    }

    public function test_lista_vacia_deja_la_cuenta_sin_auxiliares(): void
    {
        $this->guardar('2.1.1.01', []);

        self::assertSame(0, $this->db->table('cuentasccpet')->where('codigo', '2.1.1.01')->where('dependencia', '16')->count());
    }

    public function test_no_quita_un_auxiliar_con_presupuesto(): void
    {
        $this->db->table('ccpet_adiciones')->insert(['cuenta' => '2.1.1.01-01', 'seccion_presupuestal' => '16']);

        try {
            $this->guardar('2.1.1.01', [['02', 'Otro']]);
            self::fail('Quitó un auxiliar en uso.');
        } catch (InvalidSeleccionCuentas $error) {
            self::assertStringContainsString('2.1.1.01-01', $error->getMessage());
        }
        self::assertSame(['01'], $this->db->table('cuentasccpet')->where('dependencia', '16')->pluck('codigo_auxiliar')->all());
        self::assertSame(0, $this->db->table('auditoria')->count());

        $this->guardar('2.1.1.01', [['01', 'Planta renombrada']]);
        self::assertSame(['Planta renombrada'], $this->db->table('cuentasccpet')->where('dependencia', '16')->pluck('nombre_auxiliar')->all());
    }

    public function test_solo_cuentas_de_captura_y_dependencias_activas(): void
    {
        foreach ([['2.1.1', '16'], ['2.9', '16'], ['2.1.1.02', '17']] as [$codigo, $dependencia]) {
            try {
                $this->guardar($codigo, [['01', 'X']], dependencia: $dependencia);
                self::fail("Guardó {$codigo} en {$dependencia}");
            } catch (InvalidSeleccionCuentas) {
            }
        }
        self::assertSame(0, $this->db->table('cuentasccpet')->where('codigo_auxiliar', 'X')->orWhere('nombre_auxiliar', 'X')->count());
    }

    public function test_sin_modulo_no_audita(): void
    {
        $this->recorder()->marcar(CatalogoPresupuestal::Gastos, '16', '2.1.1.02', true, 'u', $this->contexto(0), 'Catálogo');

        self::assertSame(0, $this->db->table('auditoria')->count());
    }
}
