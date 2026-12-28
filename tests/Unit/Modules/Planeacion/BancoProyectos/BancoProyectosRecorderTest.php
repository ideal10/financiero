<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\BancoProyectos;

use Modules\Planeacion\BancoProyectos\BancoProyectosRecorder;
use Modules\Planeacion\BancoProyectos\InvalidProyecto;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Planeacion\PlaneacionTables;

final class BancoProyectosRecorderTest extends TestCase
{
    use PlaneacionTables;

    private function proyecto(string $estado = 'S'): int
    {
        return (int) $this->db->table('plan_banco_proyectos')->insertGetId(['pdt_id' => 1, 'bpin' => '2024506830001', 'objeto' => 'VÍAS', 'estado_proyecto' => 'viabilizado', 'estado' => $estado, 'inscrito' => 0]);
    }

    private function anular(int $id): void
    {
        (new BancoProyectosRecorder($this->db))->anular($id, self::auditoria(), 'anular');
    }

    private function rechazaAnular(int $id, string $mensaje): void
    {
        try {
            $this->anular($id);
            $this->fail('Se esperaba un error.');
        } catch (InvalidProyecto $error) {
            $this->assertStringContainsString($mensaje, $error->getMessage());
        }
        $this->assertSame(0, $this->db->table('auditoria')->count());
    }

    public function test_anula_y_deja_auditoria(): void
    {
        $id = $this->proyecto();

        $this->anular($id);

        $this->assertSame('N', $this->db->table('plan_banco_proyectos')->where('id', $id)->value('estado'));
        [$accion, $consecutivo, $detalle] = $this->auditado();
        $this->assertSame(['anular', (string) $id], [$accion, $consecutivo]);
        $this->assertStringContainsString('BPIN|2024506830001', $detalle);
        $this->assertStringContainsString('Estado|Activo → Anulado', $detalle);
    }

    public function test_primero_se_anula_su_inscripcion(): void
    {
        $id = $this->proyecto();
        $this->db->table('plan_inscripcion_proyectos')->insert(['banco_proyecto_id' => $id]);
        $this->rechazaAnular($id, 'la inscripción 1');

        $this->db->table('plan_inscripcion_proyectos')->update(['estado' => 'N']);
        $this->anular($id);
        $this->assertSame('N', $this->db->table('plan_banco_proyectos')->where('id', $id)->value('estado'));
    }

    public function test_no_se_anula_si_esta_en_una_solicitud_que_no_este_anulada(): void
    {
        $id = $this->proyecto();
        $this->db->table('plan_solicitud_proyectos_cab')->insert([['estado' => 'N'], ['estado' => 'A']]);
        $this->db->table('plan_solicitud_proyectos_det')->insert([['solicitud_id' => 1, 'banco_proyecto_id' => $id], ['solicitud_id' => 2, 'banco_proyecto_id' => $id]]);

        $this->rechazaAnular($id, 'la solicitud 2');
        $this->assertSame('S', $this->db->table('plan_banco_proyectos')->where('id', $id)->value('estado'));
    }

    public function test_rechaza_el_anulado_y_el_que_no_existe(): void
    {
        $this->rechazaAnular($this->proyecto('N'), 'ya está anulado');
        $this->rechazaAnular(99, 'no existe');
    }
}
