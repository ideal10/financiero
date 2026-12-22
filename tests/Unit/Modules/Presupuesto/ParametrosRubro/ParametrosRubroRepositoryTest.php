<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ParametrosRubro;

use App\Audit\AuditContext;
use Illuminate\Database\QueryException;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\ParametrosRubro\ParametrosRubro;
use Modules\Presupuesto\ParametrosRubro\ParametrosRubroRepository;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Presupuesto\CreacionRubros\CreacionRubrosDatabase;

final class ParametrosRubroRepositoryTest extends TestCase
{
    use CreacionRubrosDatabase;

    protected function setUp(): void
    {
        $this->creacionDatabase();
        $this->db->table('ccpet_parametros_rubro')->delete();
    }

    private function repositorio(): ParametrosRubroRepository
    {
        return new ParametrosRubroRepository($this->db);
    }

    /**
     * @param  list<string>  $apagadas
     */
    private function guardar(array $apagadas = [], string $usaMeta = '0'): bool
    {
        return $this->repositorio()->guardar(
            ParametrosRubro::fromInput(ParametrosRubroTest::envio($apagadas, $usaMeta)),
            new AuditContext(13, 967, 7, '10.0.0.1', '2026-12-22 10:00:00'),
            'Parámetros: configuración de rubros',
        );
    }

    private function fila(string $tipo, int $dependencia): void
    {
        $this->db->table('ccpet_parametros_rubro')->insert(['tipo' => $tipo, 'cuenta' => 1, 'fuente' => 1, 'dependencia' => $dependencia, 'vigencia' => 0,
            'medio_pago' => 0, 'indicador' => 0, 'bpin' => 0, 'meta' => 0, 'subprograma' => 0]);
    }

    public function test_sin_filas_rige_la_configuracion_por_defecto(): void
    {
        $clases = $this->repositorio()->leer()->clases;

        $this->assertSame(['cuenta' => true, 'fuente' => true, 'dependencia' => false, 'vigencia' => false, 'medio_pago' => false], $clases['ingreso']);
        $this->assertTrue($clases['inversion']['subprograma']);
    }

    /** La legacy no leía la fila de ingresos: la pantalla mostraba siempre cuenta y fuente. */
    public function test_lee_la_fila_de_ingresos_y_sin_ella_la_de_funcionamiento(): void
    {
        $this->fila('funcionamiento', 1);
        $this->assertTrue($this->repositorio()->leer()->clases['ingreso']['dependencia'], 'como CatalogoRubros');

        $this->fila('ingreso', 0);
        $this->assertFalse($this->repositorio()->leer()->clases['ingreso']['dependencia']);
    }

    public function test_guarda_las_tres_clases_y_el_catalogo_las_usa(): void
    {
        $this->fila('funcionamiento', 1);
        $this->fila('funcionamiento', 1);

        $this->assertTrue($this->guardar(['ingreso.vigencia', 'ingreso.medio_pago', 'funcionamiento.dependencia'], '1'));

        $this->assertSame(['ingreso', 'funcionamiento', 'inversion'], $this->db->table('ccpet_parametros_rubro')->orderBy('id')->pluck('tipo')->all());
        $this->assertSame(1, (int) $this->db->table('configbasica')->value('meta'));
        $this->assertSame(
            ['gasto' => 'cuenta-fuente-vigencia-medio', 'ingreso' => 'cuenta-fuente-dependencia', 'inversion' => 'indicador-bpin-meta-fuente-dependencia-vigencia-medio'],
            (new CatalogoRubros($this->db))->formatos(),
        );
        $this->assertTrue($this->repositorio()->leer()->usaMeta);
    }

    public function test_la_auditoria_dice_solo_lo_que_cambio_y_guardar_igual_no_escribe(): void
    {
        $this->guardar();
        $this->db->table('auditoria')->delete();

        $this->assertFalse($this->guardar());
        $this->assertSame(0, $this->db->table('auditoria')->count());

        $this->assertTrue($this->guardar(['ingreso.dependencia'], '1'));
        $entrada = $this->db->table('auditoria')->first();
        $this->assertSame([13, 967, 7, 'editar', '1'], [(int) $entrada->modulo_id, (int) $entrada->opcion_id, (int) $entrada->usuario_id, $entrada->accion, $entrada->consecutivo]);
        $this->assertSame(
            ['Parámetro|Configuración de rubros', 'Proyectos hasta la meta|No → Sí', 'Ingresos: Dependencia|Sí → No'],
            json_decode((string) $entrada->detalle, true)['cabecera'],
        );
    }

    /** El TRUNCATE de la legacy confirmaba solo: un fallo dejaba a la entidad sin configuración. */
    public function test_si_algo_falla_queda_la_configuracion_de_antes(): void
    {
        $this->guardar();
        $this->db->statement('DROP TABLE auditoria');

        try {
            $this->guardar(['ingreso.dependencia'], '1');
            $this->fail('Se esperaba un error de la base.');
        } catch (QueryException) {
        }

        $antes = $this->repositorio()->leer();
        $this->assertFalse($antes->usaMeta);
        $this->assertTrue($antes->clases['ingreso']['dependencia']);
    }
}
