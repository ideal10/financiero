<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Contrato;

use Illuminate\Database\Connection;
use Modules\GestionHumana\Contrato\InvalidContrato;
use Modules\GestionHumana\Contrato\MotivoRetiroRepository;
use PHPUnit\Framework\TestCase;

final class MotivoRetiroRepositoryTest extends TestCase
{
    use TablasContrato;

    private Connection $db;

    private MotivoRetiroRepository $motivos;

    protected function setUp(): void
    {
        $this->db = $this->contratoDatabase();
        // El 1 está en un retiro; la renovación no cuenta.
        $this->db->table('hum_contratos_novedades')->insert([['contrato_id' => 1, 'tipo' => 2, 'motivo_id' => 1], ['contrato_id' => 1, 'tipo' => 1, 'motivo_id' => 2]]);
        $this->motivos = new MotivoRetiroRepository($this->db);
    }

    public function test_crea_corrige_y_elimina_con_su_auditoria(): void
    {
        $id = $this->motivos->guardar(0, '  Mutuo   acuerdo ', self::auditoria());
        $this->motivos->guardar($id, 'Muerte', self::auditoria());
        $this->motivos->guardar($id, 'Muerte', self::auditoria());
        $this->assertSame([['id' => $id, 'motivo' => 'Muerte', 'usos' => 0], ['id' => 2, 'motivo' => 'PENSION', 'usos' => 0], ['id' => 1, 'motivo' => 'RENUNCIA', 'usos' => 1]], $this->motivos->todos());
        $this->motivos->eliminar($id, self::auditoria());

        $this->assertCount(2, $this->motivos->todos());
        $auditoria = $this->db->table('auditoria')->orderBy('id')->get();
        $this->assertSame(['crear', 'editar', 'eliminar'], $auditoria->pluck('accion')->all());
        $this->assertSame([['Motivo|Mutuo acuerdo'], ['Motivo|Mutuo acuerdo → Muerte'], ['Motivo|Muerte']], $auditoria->map(static fn (object $fila): array => json_decode($fila->detalle, true)['cabecera'])->all());
    }

    public function test_no_repite_ni_elimina_uno_usado(): void
    {
        foreach ([
            'ya existe' => fn () => $this->motivos->guardar(0, 'renuncia', self::auditoria()),
            'Escriba el motivo' => fn () => $this->motivos->guardar(0, ' ', self::auditoria()),
            'no existe' => fn () => $this->motivos->guardar(9, 'Otro', self::auditoria()),
            'ya está en algún retiro' => fn () => $this->motivos->eliminar(1, self::auditoria()),
        ] as $mensaje => $accion) {
            try {
                $accion();
                $this->fail($mensaje);
            } catch (InvalidContrato $error) {
                $this->assertStringContainsString($mensaje, $error->getMessage());
            }
        }
        $this->assertCount(2, $this->motivos->todos());
    }
}
