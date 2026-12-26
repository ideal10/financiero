<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\ModificacionProyecto;

use App\Audit\AuditContext;
use Modules\Planeacion\ModificacionProyecto\ModificacionProyectoRecorder;
use Modules\Planeacion\ModificacionProyecto\ModificacionProyectoRepository;
use Modules\Planeacion\ModificacionProyecto\NuevaModificacionProyecto;
use Modules\Planeacion\ModificacionProyecto\RubrosProyectoQuery;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Tests\Unit\Modules\Presupuesto\Modificaciones\ModificacionDatabase;

/**
 * Las bases de las modificaciones con dos rubros en el banco para 2026, del
 * proyecto 2026000001 (dependencia 16) y su indicador 4003017000: la fuente
 * 1.2.1 con 1.000 y la 1.3.2 con 500, los dos con la meta 7.
 */
trait ProyectosEnBanco
{
    use ModificacionDatabase;

    protected function setUp(): void
    {
        $this->modificacionDatabase();
        $this->db->statement("ALTER TABLE plan_banco_proyectos ADD estado VARCHAR(1) NOT NULL DEFAULT 'S', ADD inscrito INT NOT NULL DEFAULT 1, ADD dependencia VARCHAR(2) NOT NULL DEFAULT '16'");
        $this->db->statement('CREATE TABLE plan_banco_proyectos_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, banco_proyecto_id INT NOT NULL, valor DOUBLE NOT NULL, inicial DOUBLE NOT NULL DEFAULT 0, adicion DOUBLE NOT NULL DEFAULT 0, reduccion DOUBLE NOT NULL DEFAULT 0, credito DOUBLE NOT NULL DEFAULT 0, contracredito DOUBLE NOT NULL DEFAULT 0, indicador VARCHAR(20) NOT NULL,
            meta VARCHAR(200) NOT NULL, fuente VARCHAR(100) NOT NULL, medio_pago VARCHAR(3) NOT NULL, vigencia VARCHAR(4) NOT NULL)');
        $this->db->table('plan_banco_proyectos')->insert(['id' => 1, 'bpin' => '2026000001', 'objeto' => 'Acueducto rural']);
        foreach (['1.2.1' => 1000, '1.3.2' => 500] as $fuente => $valor) {
            $this->db->table('plan_banco_proyectos_det')->insert([
                'banco_proyecto_id' => 1, 'inicial' => $valor, 'valor' => $valor, 'indicador' => '4003017000', 'meta' => '7', 'fuente' => $fuente, 'medio_pago' => 'CSF', 'vigencia' => '2026',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>  un rubro como lo envía la pantalla
     */
    private static function rubro(float $valor, array $cambios = []): array
    {
        return ['tipo' => 'G', 'dependencia' => '16', 'medio_pago' => 'CSF', 'fuente' => '1.2.1', 'bpin' => '2026000001', 'indicador' => '4003017000', 'meta' => '7', 'valor' => $valor, ...$cambios];
    }

    /**
     * @param  list<array<string, mixed>>  $lineas
     */
    private function guardar(int $tipo, int $acto, array $lineas, bool $finalizar = false): void
    {
        $this->recorder()->guardar(NuevaModificacionProyecto::fromInput(['tipo' => $tipo, 'acto' => $acto, 'lineas' => $lineas, 'finalizar' => $finalizar]), self::auditoria(), 'guardar');
    }

    private function recorder(): ModificacionProyectoRecorder
    {
        return new ModificacionProyectoRecorder($this->db, $this->rubros());
    }

    private function rubros(): RubrosProyectoQuery
    {
        return new RubrosProyectoQuery($this->db, new CatalogoRubros($this->db));
    }

    private function repository(): ModificacionProyectoRepository
    {
        return new ModificacionProyectoRepository($this->db);
    }

    private static function auditoria(): AuditContext
    {
        return new AuditContext(13, 459, 7, '10.0.0.1', '2026-12-23 10:00:00');
    }
}
