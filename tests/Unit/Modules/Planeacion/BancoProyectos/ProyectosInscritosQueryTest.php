<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\BancoProyectos;

use Modules\Planeacion\BancoProyectos\ProyectosInscritosQuery;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Planeacion\CicloDeProyecto;

final class ProyectosInscritosQueryTest extends TestCase
{
    use CicloDeProyecto;

    public function test_busca_por_bpin_nombre_o_programa_los_que_tienen_recursos_ese_ano(): void
    {
        $this->proyecto();
        $esperado = ['rows' => [['id' => 1, 'bpin' => self::BPIN, 'objeto' => 'VÍAS SEGURAS', 'programa' => '2409 - Seguridad vial']], 'total' => 1];

        foreach (['', '0683', 'seguras', '2409'] as $texto) {
            $this->assertSame($esperado, $this->buscar($texto), $texto);
        }
        $this->assertSame([0, 0, 0], [$this->buscar('240')['total'], $this->buscar('%x')['total'], $this->buscar('', '2027')['total']]);
        $this->assertSame(['rows' => [], 'total' => 1], $this->buscar('', pagina: 2));
    }

    public function test_deja_por_fuera_los_inactivos_y_los_que_no_estan_inscritos(): void
    {
        $this->proyecto();
        $this->db->table('plan_banco_proyectos')->update(['inscrito' => 0]);
        $this->assertSame(0, $this->buscar('')['total']);

        $this->db->table('plan_banco_proyectos')->update(['inscrito' => 1, 'estado' => 'N']);
        $this->assertSame(0, $this->buscar('')['total']);
    }

    /**
     * @return array{rows: list<array{id: int, bpin: string, objeto: string, programa: string}>, total: int}
     */
    private function buscar(string $texto, string $vigencia = '2026', int $pagina = 1): array
    {
        return (new ProyectosInscritosQuery($this->db))->buscar($texto, $vigencia, $pagina, 25);
    }
}
