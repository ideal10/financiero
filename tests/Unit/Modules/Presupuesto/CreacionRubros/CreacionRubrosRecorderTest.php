<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\CreacionRubros;

use App\Audit\AuditContext;
use Modules\Presupuesto\CreacionRubros\CreacionRubrosRecorder;
use Modules\Presupuesto\CreacionRubros\InvalidCreacionRubro;
use Modules\Presupuesto\CreacionRubros\NuevosRubros;
use PHPUnit\Framework\TestCase;

/**
 * Crear los rubros como CrearRubrosModel::insertDatos(), con la revisión y
 * la auditoría que la legacy no tenía.
 */
final class CreacionRubrosRecorderTest extends TestCase
{
    use CreacionRubrosDatabase;

    /**
     * @param  list<array<string, string>>  $rubros
     */
    private function crear(string $tipo, array $rubros, bool $usaMeta = false, int $modulo = 3): int
    {
        return (new CreacionRubrosRecorder($this->db, $this->existentes()))->crear(
            NuevosRubros::fromInput(['tipo' => $tipo, 'rubros' => $rubros], $usaMeta),
            '2026',
            $usaMeta,
            new AuditContext($modulo, 44, 7, '10.0.0.1', '2026-12-20 10:00:00'),
            'Creación de rubros',
        );
    }

    /**
     * @param  list<array<string, string>>  $rubros
     * @return array<string, list<string>>
     */
    private function errores(string $tipo, array $rubros, bool $usaMeta = false): array
    {
        try {
            $this->crear($tipo, $rubros, $usaMeta);
        } catch (InvalidCreacionRubro $error) {
            return $error->errors;
        }
        $this->fail('Se esperaba InvalidCreacionRubro.');
    }

    /**
     * @param  array<string, string>  $cambios
     * @return array<string, string>
     */
    private static function gasto(array $cambios = []): array
    {
        return ['cuenta' => '2.1.1.01', 'fuente' => '1.2.1', 'dependencia' => '16', 'vigencia_gasto' => '1', 'medio_pago' => 'CSF', ...$cambios];
    }

    /**
     * @param  array<string, string>  $cambios
     * @return array<string, string>
     */
    private static function inversion(array $cambios = []): array
    {
        return ['bpin' => '2026000001', 'indicador' => '400301700', 'meta' => 'M1', 'fuente' => '1.2.1', 'dependencia' => '16', 'vigencia_gasto' => '1', 'medio_pago' => 'CSF', ...$cambios];
    }

    public function test_funcionamiento_queda_en_el_inicial_con_valor_cero_sin_finalizar(): void
    {
        $this->creacionDatabase();

        $this->assertSame(2, $this->crear('G', [self::gasto(), self::gasto(['cuenta' => '2.1.1.01-01', 'medio_pago' => 'SSF'])]));

        $filas = $this->db->table('ccpetinicialgastosfun')->orderBy('id')->get(['cuenta', 'fuente', 'seccion_presupuestal', 'vigencia_gasto', 'medio_pago', 'vigencia', 'valor', 'finalizar'])
            ->map(fn (object $fila): array => (array) $fila)->all();
        $this->assertSame([
            ['cuenta' => '2.1.1.01', 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'vigencia_gasto' => '1', 'medio_pago' => 'CSF', 'vigencia' => '2026', 'valor' => 0.0, 'finalizar' => 'N'],
            ['cuenta' => '2.1.1.01-01', 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'vigencia_gasto' => '1', 'medio_pago' => 'SSF', 'vigencia' => '2026', 'valor' => 0.0, 'finalizar' => 'N'],
        ], $filas);
        $this->assertSame(0, $this->db->table('ccpetinicialing')->count());
    }

    public function test_ingresos_quedan_en_el_inicial_de_ingresos(): void
    {
        $this->creacionDatabase();

        $this->crear('I', [self::gasto(['cuenta' => '1.1.01'])]);

        $this->assertSame(['1.1.01'], $this->db->table('ccpetinicialing')->pluck('cuenta')->all());
    }

    public function test_inversion_crea_el_proyecto_su_presupuesto_y_su_producto(): void
    {
        $this->creacionDatabase(usaMeta: true);

        $this->crear('IN', [self::inversion()], usaMeta: true);

        $proyecto = $this->db->table('ccpproyectospresupuesto')->first();
        $this->assertSame(['16', '2026000001', 2026, 'Acueducto rural', 'Acueducto rural', 'N', 'S'], [$proyecto->idunidadej, $proyecto->codigo, $proyecto->vigencia, $proyecto->nombre, $proyecto->descripcion, $proyecto->aprobado, $proyecto->estado]);
        $presupuesto = $this->db->table('ccpproyectospresupuesto_presupuesto')->first();
        $this->assertSame([$proyecto->id, '1.2.1', 'CSF', 'S', '400301700', 'M1', '1'], [$presupuesto->codproyecto, $presupuesto->id_fuente, $presupuesto->medio_pago, $presupuesto->estado, $presupuesto->indicador_producto, $presupuesto->metas, $presupuesto->vigencia_gasto]);
        $producto = $this->db->table('ccpproyectospresupuesto_productos')->first();
        $this->assertSame([$proyecto->id, '40', '4003', '1400', '4003017', '400301700', 'S'], [$producto->codproyecto, $producto->sector, $producto->programa, $producto->subprograma, $producto->producto, $producto->indicador, $producto->estado]);
    }

    public function test_inversion_usa_el_proyecto_que_ya_existe_en_la_vigencia(): void
    {
        $this->creacionDatabase();
        $id = $this->proyectoPresupuesto();

        $this->crear('IN', [self::inversion(['fuente' => '1.3.2'])]);

        $this->assertSame(1, $this->db->table('ccpproyectospresupuesto')->count());
        $this->assertSame([$id, $id], $this->db->table('ccpproyectospresupuesto_presupuesto')->pluck('codproyecto')->all());
    }

    public function test_la_meta_no_se_guarda_si_la_entidad_no_la_maneja(): void
    {
        $this->creacionDatabase();

        $this->crear('IN', [self::inversion()]);

        $this->assertSame('', $this->db->table('ccpproyectospresupuesto_presupuesto')->value('metas'));
    }

    public function test_rechaza_lo_que_no_existe_en_los_catalogos(): void
    {
        $this->creacionDatabase();

        $this->assertSame(
            ['rubros.0' => ['La cuenta no existe o no se puede usar.', 'La fuente no existe.', 'La dependencia no está activa en la vigencia.', 'La vigencia del gasto no existe.']],
            $this->errores('G', [self::gasto(['cuenta' => '2.1.1', 'fuente' => '7.7', 'dependencia' => '18', 'vigencia_gasto' => '9'])]),
        );
        $this->assertSame(['rubros.0' => ['La cuenta no existe o no se puede usar.']], $this->errores('I', [self::gasto(['cuenta' => '1.1.02'])]));
        $this->assertSame(
            ['rubros.0' => ['La cuenta no está marcada para la dependencia 16 en el catálogo de gastos.']],
            $this->errores('G', [self::gasto(['cuenta' => '2.1.1.02'])]),
        );
        $this->assertSame(['rubros.0' => ['El proyecto no está inscrito en el banco de proyectos.']], $this->errores('IN', [self::inversion(['bpin' => '2026000002'])]));
        $this->assertSame(['rubros.0' => ['El indicador no es del proyecto.']], $this->errores('IN', [self::inversion(['indicador' => '220100100'])]));
    }

    public function test_rechaza_un_rubro_que_ya_existe_y_no_crea_ninguno(): void
    {
        $this->creacionDatabase();
        $this->rubroInicial('ccpetinicialgastosfun');

        $this->assertSame(
            ['rubros.1' => ['El rubro ya existe en la vigencia.']],
            $this->errores('G', [self::gasto(['fuente' => '1.3.2']), self::gasto()]),
        );
        $this->assertSame(1, $this->db->table('ccpetinicialgastosfun')->count());
        $this->assertSame(0, $this->db->table('auditoria')->count());
    }

    public function test_rechaza_un_rubro_de_inversion_que_ya_existe(): void
    {
        $this->creacionDatabase();
        $this->proyectoPresupuesto();

        $this->assertSame(['rubros.0' => ['El rubro ya existe en la vigencia.']], $this->errores('IN', [self::inversion()]));
    }

    public function test_deja_la_auditoria_con_los_rubros_creados(): void
    {
        $this->creacionDatabase();

        $this->crear('G', [self::gasto(), self::gasto(['fuente' => '1.3.2'])]);

        $auditoria = $this->db->table('auditoria')->first();
        $this->assertSame(['crear', 3, 44, 7, 'Creación de rubros', 'Funcionamiento 2026'], [$auditoria->accion, $auditoria->modulo_id, $auditoria->opcion_id, $auditoria->usuario_id, $auditoria->nombre_funcion, $auditoria->consecutivo]);
        $detalle = json_decode($auditoria->detalle, true);
        $this->assertStringContainsString('Funcionamiento', $auditoria->detalle);
        $this->assertStringContainsString('2.1.1.01|1.3.2|16|1|CSF', $auditoria->detalle);
        $this->assertNotEmpty($detalle);
    }

    public function test_sin_modulo_no_deja_auditoria(): void
    {
        $this->creacionDatabase();

        $this->crear('G', [self::gasto()], modulo: 0);

        $this->assertSame(0, $this->db->table('auditoria')->count());
        $this->assertSame(1, $this->db->table('ccpetinicialgastosfun')->count());
    }
}
