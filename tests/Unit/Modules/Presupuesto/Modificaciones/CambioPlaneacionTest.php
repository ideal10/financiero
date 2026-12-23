<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Modificaciones;

use App\Audit\AuditContext;
use Modules\Presupuesto\Modificaciones\CambioPlaneacion;
use Modules\Presupuesto\Modificaciones\LineaModificacion;
use Modules\Presupuesto\Modificaciones\ModificacionDetalleQuery;
use Modules\Presupuesto\Modificaciones\ModificacionRecorder;
use Modules\Presupuesto\Modificaciones\NuevaModificacion;
use Modules\Presupuesto\Modificaciones\RevisionPlaneacion;
use Modules\Presupuesto\Modificaciones\RevisionPlaneacionRepository;
use Modules\Presupuesto\Modificaciones\TipoModificacion;
use PHPUnit\Framework\TestCase;

final class CambioPlaneacionTest extends TestCase
{
    use ModificacionDatabase;

    public function test_dice_lo_que_planeacion_agrego_cambio_y_quito_desde_la_revision(): void
    {
        $revision = RevisionPlaneacion::de([self::linea('A', 100), self::linea('B', 50), self::linea('C', 30)]);
        $lista = [self::linea('A', 100), self::linea('B', 50), self::linea('C', 30), self::linea('PROPIO', 7)];

        $this->assertSame([], self::cambios($revision, [self::linea('A', 100), self::linea('B', 50), self::linea('C', 30)], $lista));
        $this->assertSame(
            [['valor', 'A', 100.0, 120.0], ['nuevo', 'D', 0.0, 5.0], ['quitado', 'C', 30.0, 0.0]],
            self::cambios($revision, [self::linea('A', 120), self::linea('B', 50), self::linea('D', 5)], $lista),
        );
    }

    public function test_lo_que_cambio_presupuesto_o_ya_esta_al_dia_no_avisa(): void
    {
        $revision = RevisionPlaneacion::de([self::linea('A', 100), self::linea('B', 50)]);

        $this->assertSame([], self::cambios($revision, [self::linea('A', 100), self::linea('B', 50)], [self::linea('A', 80)]));
        $this->assertSame([], self::cambios($revision, [self::linea('A', 120), self::linea('D', 5)], [self::linea('A', 120), self::linea('D', 5)]));
    }

    public function test_un_rubro_que_pasa_al_otro_lado_del_traslado_se_quita_y_se_agrega(): void
    {
        $revision = RevisionPlaneacion::de([self::linea('A', 10, 'C')]);

        $this->assertSame([['nuevo', 'A', 0.0, 10.0], ['quitado', 'A', 10.0, 0.0]], self::cambios($revision, [self::linea('A', 10, 'R')], [self::linea('A', 10, 'C')]));
    }

    public function test_sin_revision_compara_con_planeacion_y_no_dice_que_se_quito(): void
    {
        $this->assertSame(
            [['valor', 'A', 100.0, 120.0], ['nuevo', 'D', 0.0, 5.0]],
            self::cambios(null, [self::linea('A', 120), self::linea('D', 5)], [self::linea('A', 100), self::linea('PROPIO', 7)]),
        );
    }

    public function test_la_huella_no_depende_del_orden_y_sobrevive_al_json(): void
    {
        $revision = RevisionPlaneacion::de([self::linea('A', 100), self::linea('B', 0.3)]);

        $this->assertSame($revision->huella(), RevisionPlaneacion::de([self::linea('B', 0.3), self::linea('A', 100)])->huella());
        $this->assertSame($revision->huella(), RevisionPlaneacion::fromJson($revision->toJson(), '')->huella());
        $this->assertNotSame($revision->huella(), RevisionPlaneacion::de([self::linea('A', 100), self::linea('B', 0.31)])->huella());
    }

    public function test_guardar_recuerda_lo_revisado_y_audita_lo_que_se_hizo_con_los_cambios(): void
    {
        $this->modificacionDatabase();
        $acto = $this->acto(1, ['valoradicion' => 100]);
        $plan = $this->acto(8, ['valoradicion' => 100], planeacion: true);
        $this->filaDetalle($this->db, 'plan_adiciones', $plan, ['valor' => 100]);
        $this->guardar($acto, $plan, 100, $this->huella($plan));
        $this->assertSame([], $this->pendientes($acto, $plan));

        $this->db->table('plan_adiciones')->update(['valor' => 60]);
        $this->assertSame([['valor', '2.1.1.01', 100.0, 60.0]], $this->pendientes($acto, $plan));

        // Guardar sin revisar, o con lo que Planeación tenía antes, no apaga el aviso.
        $this->guardar($acto, $plan, 100, '');
        $this->guardar($acto, $plan, 100, 'vieja');
        $this->assertCount(1, $this->pendientes($acto, $plan));
        $this->assertStringNotContainsString('Cambios de Planeación', $this->detalle());

        $this->guardar($acto, $plan, 60, $this->huella($plan));
        $this->assertSame([], $this->pendientes($acto, $plan));
        $this->assertStringContainsString('Cambios de Planeación|Actualizados en la modificación (1)', $this->detalle());

        $this->db->table('plan_adiciones')->update(['valor' => 70]);
        $this->guardar($acto, $plan, 60, $this->huella($plan));
        $this->assertSame([], $this->pendientes($acto, $plan), 'Se dejó como estaba: no vuelve a avisar.');
        $this->assertStringContainsString('Cambios de Planeación|Revisados (1); quedaron sin actualizar 1', $this->detalle());

        $this->guardar($acto, $plan, 0, $this->huella($plan));
        $this->assertSame(0, $this->db->table('ccpet_modificacion_planeacion')->count());
    }

    /**
     * @return list<array{0: string, 1: string, 2: float, 3: float}>
     */
    private function pendientes(int $acto, int $plan): array
    {
        $consulta = new ModificacionDetalleQuery($this->secciones(), $this->catalogo());

        return self::cambios(
            (new RevisionPlaneacionRepository($this->db))->buscar($acto, TipoModificacion::Adicion, $plan),
            $consulta->leerPlaneacion($plan, TipoModificacion::Adicion)['lineas'],
            $consulta->leer($acto, TipoModificacion::Adicion)['lineas'],
        );
    }

    private function huella(int $plan): string
    {
        return RevisionPlaneacion::de((new ModificacionDetalleQuery($this->secciones(), $this->catalogo()))->leerPlaneacion($plan, TipoModificacion::Adicion)['lineas'])->huella();
    }

    private function detalle(): string
    {
        return (string) $this->db->table('auditoria')->orderByDesc('id')->value('detalle');
    }

    /** Una adición con un ingreso y un gasto de ese valor; con 0, sin rubros. */
    private function guardar(int $acto, int $plan, float $valor, string $huella): void
    {
        $linea = ['seccion' => '16', 'dependencia' => '16', 'vigencia_gasto' => '1', 'medio_pago' => 'CSF', 'fuente' => '1.2.1', 'valor' => (string) $valor];
        (new ModificacionRecorder($this->db, $this->secciones(), $this->catalogo()))->guardar(
            NuevaModificacion::fromInput([
                'modificacion' => '1', 'acto_id' => (string) $acto, 'acto_planeacion_id' => (string) $plan, 'planeacion_huella' => $huella,
                'detalle' => $valor > 0 ? [['tipo' => 'I', 'cuenta' => '1.1.01', ...$linea], ['tipo' => 'G', 'tipo_gasto' => '1', 'cuenta' => '2.1.1.01', ...$linea]] : [],
            ]),
            '2026',
            new AuditContext(5, 77, 3, '10.0.0.1', '2026-12-23 10:00:00'),
            'Modificacion',
        );
    }

    /**
     * @param  list<LineaModificacion>  $planeacion
     * @param  list<LineaModificacion>  $lista
     * @return list<array{0: string, 1: string, 2: float, 3: float}>
     */
    private static function cambios(?RevisionPlaneacion $revision, array $planeacion, array $lista): array
    {
        return array_map(
            static fn (CambioPlaneacion $cambio): array => [$cambio->cambio, $cambio->linea->cuenta, $cambio->valorActual, $cambio->valorPlaneacion],
            CambioPlaneacion::pendientes($revision, $planeacion, $lista),
        );
    }

    private static function linea(string $cuenta, float $valor, string $tipo = 'G'): LineaModificacion
    {
        return new LineaModificacion('16', $tipo, '1', '16', '1', 'CSF', $cuenta, '1.2.1', '', '', '', $valor);
    }
}
