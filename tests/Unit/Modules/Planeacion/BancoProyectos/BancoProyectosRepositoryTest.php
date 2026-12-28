<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\BancoProyectos;

use App\Pdf\Issuer;
use Modules\Planeacion\BancoProyectos\BancoProyectosRepository;
use Modules\Planeacion\BancoProyectos\BancoProyectosSearch;
use Modules\Planeacion\BancoProyectos\BancoProyectosSpreadsheet;
use Modules\Planeacion\BancoProyectos\CatalogoBanco;
use PHPUnit\Framework\TestCase;

final class BancoProyectosRepositoryTest extends TestCase
{
    use BancoDePrueba;

    private function repository(): BancoProyectosRepository
    {
        return new BancoProyectosRepository($this->db);
    }

    /**
     * @param  array<string, string>  $filtros
     * @return list<int>
     */
    private function buscar(array $filtros): array
    {
        return array_column($this->repository()->search(BancoProyectosSearch::fromInput($filtros + ['por_pagina' => '25']))['rows'], 'number');
    }

    public function test_el_proyecto_trae_sus_nombres_lo_certificado_y_la_inscripcion(): void
    {
        $this->catalogos();
        $id = $this->crear();
        $this->solicitar($id, 600, certificada: true);
        $ultima = $this->solicitar($id, 50);
        $this->db->table('plan_inscripcion_proyectos')->insert(['banco_proyecto_id' => $id, 'valor' => 900, 'vigencia' => 2026]);
        $this->db->table('plan_banco_proyectos')->update(['inscrito' => 1]);

        $proyecto = $this->repository()->documento($id);

        $this->assertSame(['I', 'Inscrito'], [$proyecto['estado'], $proyecto['nombre_estado']]);
        $this->assertSame(['Transporte', 'Seguridad vial', 'Intersubsectorial'], [$proyecto['programa']['nombre_sector'], $proyecto['programa']['nombre'], $proyecto['programa']['nombre_subprograma']]);
        $this->assertSame(['Central', 'Alcaldía', 'Obras'], [$proyecto['seccion']['name'], $proyecto['dependencia']['name'], $proyecto['responsable']['name']]);
        $this->assertSame(['id' => 1, 'valor' => 900.0, 'vigencia' => '2026'], $proyecto['inscripcion']);
        $this->assertSame(['24.1', 'Propios', $ultima - 1, 600.0], [$proyecto['recursos'][0]['meta'], $proyecto['recursos'][0]['nombre_fuente'], $proyecto['recursos'][0]['solicitud'], $proyecto['recursos'][0]['certificado']]);
        $this->assertNull($this->repository()->documento(99));
    }

    public function test_un_proyecto_cuyos_codigos_ya_no_existen_no_se_esconde(): void
    {
        $this->catalogos();
        $id = $this->crear();
        foreach (['ccpetprogramas', 'ccpetsectores', 'pptoseccion_presupuestal', 'plan_indicativo_cab', 'plan_pdt'] as $tabla) {
            $this->db->table($tabla)->delete();
        }

        $this->assertSame([$id], $this->buscar([]));
        $this->assertCount(1, $this->repository()->documento($id)['recursos']);
    }

    public function test_busca_por_codigo_texto_solicitud_valor_y_fechas(): void
    {
        $this->catalogos();
        $uno = $this->crear();
        $dos = $this->crear(['bpin' => '2024506830002', 'objeto' => 'Puente 100%', 'fecha' => '2026-06-01', 'viabilidad' => 'priorizado', 'recursos' => [self::recurso(['inicial' => 250.5])]]);
        $solicitud = $this->solicitar($uno);
        $this->db->table('plan_banco_proyectos')->where('id', $dos)->update(['inscrito' => 1]);

        $this->assertSame([$dos, $uno], $this->buscar([]));
        $this->assertSame([$uno], $this->buscar(['numero' => (string) $uno, 'texto' => 'puente', 'estado' => 'N']), 'el código exacto ignora lo demás');
        $this->assertSame([$dos], $this->buscar(['texto' => '100%', 'fecha_final' => '2026-01-01']), 'el texto ignora las fechas');
        $this->assertSame([$uno], $this->buscar(['texto' => '830001']));
        $this->assertSame([$uno], $this->buscar(['solicitud' => (string) $solicitud, 'fecha_inicial' => '2026-06-01']));
        $this->assertSame([$dos], $this->buscar(['valor' => '250.50']));
        $this->assertSame([$dos], $this->buscar(['fecha_inicial' => '2026-06-01']));
        $this->assertSame([$dos], $this->buscar(['viabilidad' => 'priorizado', 'programa' => '2409', 'dependencia' => '01']));
        $this->assertSame([$uno], $this->buscar(['estado' => 'P']));

        $this->db->table('plan_banco_proyectos')->where('id', $uno)->update(['estado' => 'N']);
        $this->assertSame([$uno], $this->buscar(['estado' => 'N']));
        $this->assertSame(
            ['P' => ['count' => 0, 'amount' => 0.0], 'I' => ['count' => 1, 'amount' => 250.5], 'N' => ['count' => 1, 'amount' => 1000.0]],
            $this->repository()->statusTotals(BancoProyectosSearch::fromInput(['estado' => 'N'])),
        );
        $this->assertSame([['code' => '2409', 'name' => 'Seguridad vial']], $this->repository()->programas());
        $this->assertSame([['code' => '01', 'name' => 'Alcaldía']], $this->repository()->dependencias());
    }

    public function test_el_excel_lleva_los_filtros_y_no_suma_los_anulados(): void
    {
        $this->catalogos();
        $this->crear();
        $this->crear(['bpin' => '2024506830002']);
        $this->db->table('plan_banco_proyectos')->where('id', 1)->update(['estado' => 'N']);
        $search = BancoProyectosSearch::fromInput(['texto' => 'vías', 'por_pagina' => '']);

        $libro = (new BancoProyectosSpreadsheet(new Issuer('MUNICIPIO', '800'), $search, $this->repository()->search($search)['rows'], '27/12/2026 10:00'))->build();

        $texto = implode('|', array_map(strval(...), array_merge(...$libro->getActiveSheet()->toArray(formatData: false))));
        foreach (['Buscar: vías', '2409 - Seguridad vial', '01 - Alcaldía', 'ANULADO', 'POR INSCRIBIR', 'TOTAL SIN ANULADOS: 1'] as $esperado) {
            $this->assertStringContainsString($esperado, $texto);
        }
    }

    public function test_el_catalogo_da_los_programas_sus_metas_y_la_ultima_version_de_las_fuentes(): void
    {
        $this->catalogos();
        $catalogo = new CatalogoBanco($this->db);

        $this->assertSame([['plan' => 1, 'codigo' => '2409', 'nombre' => 'Seguridad vial', 'sector' => '24', 'nombre_sector' => 'Transporte', 'subprograma' => '24090600', 'nombre_subprograma' => 'Intersubsectorial']], $catalogo->programas());
        $this->assertSame([['codigo' => '240900100', 'nombre' => 'Vías señalizadas', 'unidad' => 'Kilómetros', 'metas' => [['codigo' => '24.1', 'nombre' => 'Señalizar vías', 'programado' => [2026 => 30.0, 2027 => 0.0]]]]], $catalogo->indicadores(1, '2409'));
        $this->assertSame(['Propios', 'SGP'], array_column($catalogo->fuentes(), 'nombre'));
        $this->assertSame([['id' => 1, 'nombre' => 'PLAN UNO', 'desde' => 2024, 'hasta' => 2027]], $catalogo->planes());
        $this->assertSame([], $catalogo->dependencias('16', '2025'));
        $this->assertSame(['Obras'], array_column($catalogo->areas(), 'name'));
        $this->assertSame(['Archivo', 'Obras'], array_column($catalogo->areas(2), 'name'));
    }
}
