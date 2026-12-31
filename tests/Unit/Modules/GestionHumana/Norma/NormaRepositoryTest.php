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

    /** Las primeras cumplen lo que se le exige a las de ideal-10.com. */
    public function test_la_migracion_carga_una_norma_valida_para_cada_concepto_y_no_las_repite(): void
    {
        $con = $this->normasDatabase();
        $this->migrate($con, '2026_12_29_000145_create_hum_normas');
        $this->migrate($con, '2026_12_29_000146_alter_hum_normas_copia');
        $this->migrate($con, '2026_12_29_000147_insert_hum_normas_aportes');
        $this->migrate($con, '2026_12_29_000149_insert_hum_normas_salario');
        $this->migrate($con, '2026_12_29_000149_insert_hum_normas_salario');
        $this->migrate($con, '2026_12_30_000152_insert_hum_normas_descuentos');
        $this->migrate($con, '2026_12_30_000152_insert_hum_normas_descuentos');
        $this->migrate($con, '2026_12_30_000153_insert_hum_normas_redondeo');
        $this->migrate($con, '2026_12_30_000153_insert_hum_normas_redondeo');
        $this->migrate($con, '2026_12_30_000156_insert_hum_normas_retencion');
        $this->migrate($con, '2026_12_30_000156_insert_hum_normas_retencion');
        $this->migrate($con, '2026_12_30_000157_insert_hum_normas_novedades');
        $this->migrate($con, '2026_12_30_000157_insert_hum_normas_novedades');
        $this->migrate($con, '2026_12_30_000159_insert_hum_normas_vinculacion');
        $this->migrate($con, '2026_12_30_000159_insert_hum_normas_vinculacion');
        $this->migrate($con, '2026_12_30_000161_insert_hum_normas_contrato');
        $this->migrate($con, '2026_12_30_000161_insert_hum_normas_contrato');
        $this->migrate($con, '2026_12_30_000163_insert_hum_normas_prestaciones');
        $this->migrate($con, '2026_12_30_000163_insert_hum_normas_prestaciones');
        $this->migrate($con, '2026_12_30_000165_insert_hum_normas_vacaciones');
        $this->migrate($con, '2026_12_30_000165_insert_hum_normas_vacaciones');
        $this->migrate($con, '2026_12_30_000167_insert_hum_normas_navidad');
        $this->migrate($con, '2026_12_30_000167_insert_hum_normas_navidad');
        $this->migrate($con, '2026_12_30_000169_insert_hum_normas_retiro');
        $this->migrate($con, '2026_12_30_000169_insert_hum_normas_retiro');

        $this->migrate($con, '2026_12_30_000172_insert_hum_normas_aprobacion');
        $this->migrate($con, '2026_12_30_000172_insert_hum_normas_aprobacion');
        $this->migrate($con, '2026_12_30_000170_insert_hum_normas_retroactivos');
        $this->migrate($con, '2026_12_30_000170_insert_hum_normas_retroactivos');
        $this->migrate($con, '2026_12_31_000184_insert_hum_normas_encargo');
        $this->migrate($con, '2026_12_31_000184_insert_hum_normas_encargo');

        $con->query('CREATE TABLE adm_firma (id INT AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(200), modulo_id INT, estado INT, fecha DATE, llave VARCHAR(80))');
        $this->migrate($con, '2026_12_30_000174_create_hum_certificados_laborales');
        $this->migrate($con, '2026_12_30_000174_create_hum_certificados_laborales');
        $this->assertSame([['gestion-humana.certificado-laboral']], $con->query('SELECT llave FROM adm_firma')->fetch_all());

        $filas = $con->query('SELECT * FROM hum_normas ORDER BY id')->fetch_all(MYSQLI_ASSOC);

        $this->assertCount(107, $filas);
        $this->assertEqualsCanonicalizing(array_column(ConceptoNorma::cases(), 'value'), array_values(array_unique(array_column($filas, 'concepto'))));
        foreach ($filas as $fila) {
            $this->assertEquals(Cita::fromRow((object) $fila), Cita::fromApi($fila));
        }
    }

    public function test_el_boton_recibe_primero_las_que_rigen_siempre(): void
    {
        $con = $this->normasDatabase();
        $con->query("DELETE FROM hum_normas WHERE concepto = 'uvt'");

        $catalogo = $this->repository()->catalogo(ConceptoNorma::Transporte, ConceptoNorma::Uvt);

        $this->assertSame(['transporte', 'uvt'], array_keys($catalogo));
        $this->assertSame([[null, 'Ley 15 de 1959'], [2026, 'Decreto 1470 de 2025']], array_map(static fn (array $cita): array => [$cita['vigencia'], $cita['norma']], $catalogo['transporte']['citas']));
        $this->assertSame(['Unidad de Valor Tributario (UVT)', true, []], [$catalogo['uvt']['titulo'], $catalogo['uvt']['cambia_cada_anio'], $catalogo['uvt']['citas']]);
    }

    public function test_busca_por_texto_concepto_y_vigencia(): void
    {
        $this->normasDatabase();
        $repository = $this->repository();
        $ids = static fn (array $resultado): array => array_column($resultado['filas'], 'id');

        $this->assertSame([12], $ids($repository->buscar('ICBF')));
        // Solo las que lo tienen escrito: no es un comodín.
        $this->assertSame([9, 12], $ids($repository->buscar('%')));
        $this->assertSame([5, 4], $ids($repository->buscar(concepto: 'transporte')));
        $this->assertSame([5], $ids($repository->buscar(concepto: 'transporte', vigencia: '2026')));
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
