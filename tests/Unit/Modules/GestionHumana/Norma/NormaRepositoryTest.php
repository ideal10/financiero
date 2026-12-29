<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Norma;

use Modules\GestionHumana\Norma\Cita;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\NormaRepository;
use PHPUnit\Framework\TestCase;

final class NormaRepositoryTest extends TestCase
{
    use NormasTables;

    /** Las que carga la migración cumplen lo que se le exige a las del usuario. */
    public function test_la_migracion_carga_una_norma_valida_para_cada_concepto_y_no_las_repite(): void
    {
        $con = $this->normasDatabase();
        $this->migrate($con, self::MIGRACION);

        $filas = $con->query('SELECT * FROM hum_normas ORDER BY id')->fetch_all(MYSQLI_ASSOC);

        $this->assertCount(12, $filas);
        $this->assertEqualsCanonicalizing(array_column(ConceptoNorma::cases(), 'value'), array_values(array_unique(array_column($filas, 'concepto'))));
        foreach ($filas as $fila) {
            $this->assertEquals(Cita::fromRow((object) $fila), Cita::fromInput($fila));
        }
    }

    public function test_el_boton_recibe_las_activas_primero_las_que_rigen_siempre(): void
    {
        $con = $this->normasDatabase();
        $con->query("UPDATE hum_normas SET estado = 'N' WHERE concepto = 'uvt'");

        $catalogo = $this->repository()->catalogo(ConceptoNorma::Transporte, ConceptoNorma::Uvt);

        $this->assertSame(['transporte', 'uvt'], array_keys($catalogo));
        $this->assertSame([[null, 'Ley 15 de 1959'], [2026, 'Decreto 1470 de 2025']], array_map(static fn (array $cita): array => [$cita['vigencia'], $cita['norma']], $catalogo['transporte']['citas']));
        $this->assertSame(['Unidad de Valor Tributario (UVT)', true, []], [$catalogo['uvt']['titulo'], $catalogo['uvt']['cambia_cada_anio'], $catalogo['uvt']['citas']]);
    }

    public function test_busca_por_texto_concepto_vigencia_y_estado(): void
    {
        $con = $this->normasDatabase();
        $con->query("UPDATE hum_normas SET estado = 'N' WHERE id = 1");
        $repository = $this->repository();
        $ids = static fn (array $resultado): array => array_column($resultado['filas'], 'id');

        $this->assertSame([12], $ids($repository->buscar('ICBF')));
        // Solo las que lo tienen escrito: no es un comodín.
        $this->assertSame([9, 12], $ids($repository->buscar('%')));
        $this->assertSame([5, 4], $ids($repository->buscar(concepto: 'transporte')));
        $this->assertSame([5], $ids($repository->buscar(concepto: 'transporte', vigencia: '2026')));
        $this->assertSame([1], $ids($repository->buscar(estado: 'N')));
        $pagina = $repository->buscar(porPagina: 5, pagina: 3);
        $this->assertSame([12, 3, 3], [$pagina['total'], $pagina['paginas'], $pagina['pagina']]);
        $this->assertCount(2, $pagina['filas']);
    }

    public function test_vecinas_y_una_que_no_existe(): void
    {
        $this->normasDatabase();

        $this->assertSame(['anterior' => 1, 'siguiente' => 3], $this->repository()->vecinos(2));
        $this->assertNull($this->repository()->encontrar(99));
    }

    private function repository(): NormaRepository
    {
        return new NormaRepository($this->throwawayConnection());
    }
}
