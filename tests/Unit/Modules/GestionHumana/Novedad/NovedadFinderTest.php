<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Novedad;

use App\Pdf\Issuer;
use Illuminate\Database\Connection;
use Modules\GestionHumana\Novedad\ClaseNovedad;
use Modules\GestionHumana\Novedad\NovedadesSpreadsheet;
use Modules\GestionHumana\Novedad\NovedadFinder;
use Modules\GestionHumana\Novedad\NovedadReader;
use Modules\GestionHumana\Novedad\NovedadSearch;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NovedadFinderTest extends TestCase
{
    use TablasNovedad;

    private Connection $db;

    protected function setUp(): void
    {
        $this->db = $this->novedadesDatabase();
        $this->db->table('hum_vacaciones')->insert(['num_vaca' => 7, 'fecha' => '2025-03-01', 'doc_funcionario' => '99', 'fecha_ini' => '2025-03-01', 'fecha_fin' => '2025-03-05', 'dias_total' => 5, 'estado' => 'N', 'cod_fun' => 9, 'modalidad' => 'compensadas']);
    }

    /**
     * @param  array<string, string>  $filtros
     * @param  list<int>  $esperadas
     */
    #[DataProvider('filtros')]
    public function test_encuentra_con_los_filtros(array $filtros, array $esperadas): void
    {
        $this->assertSame($esperadas, array_column($this->buscar($filtros)['novedades'], 'id'));
    }

    /** @return iterable<string, array{array<string, string>, list<int>}> */
    public static function filtros(): iterable
    {
        yield 'todas, la más reciente primero' => [[], [7, 6, 5]];
        yield 'el número no mira lo demás' => [['numero' => '7', 'estado' => 'S', 'fecha_inicial' => '2026-01-01'], [7]];
        yield 'el nombre no mira fechas ni tildes' => [['texto' => 'ruiz ana', 'fecha_inicial' => '2027-01-01'], [5]];
        yield 'la resolución' => [['texto' => '101'], [5]];
        yield 'el contrato' => [['contrato' => '2', 'fecha_inicial' => '2027-01-01'], [6]];
        yield 'la modalidad' => [['tipo' => 'compensadas'], [7]];
        yield 'un mes que tocan' => [['mes' => '2027-01'], [5]];
        yield 'el valor' => [['valor' => '300000'], [6]];
        yield 'registradas en esas fechas' => [['fecha_inicial' => '2026-05-01', 'fecha_final' => '2026-06-01'], [6]];
        yield 'el estado' => [['estado' => 'N'], [7]];
        yield 'las que la nómina descontó con otros días' => [['revisar' => '1'], [6]];
    }

    public function test_cuenta_los_estados_y_las_que_hay_que_revisar(): void
    {
        $busqueda = $this->buscar(['estado' => 'N']);

        $this->assertSame([1, ['N' => ['count' => 1], 'S' => ['count' => 2]], 1], [$busqueda['total'], $busqueda['estados'], $busqueda['revisar']]);
    }

    public function test_con_el_contrato_de_otro_no_se_compara_con_su_nomina(): void
    {
        $this->db->table('hum_vacaciones')->where('num_vaca', 6)->update(['doc_funcionario' => '99']);

        $this->assertSame(0, $this->buscar([])['revisar']);
    }

    public function test_el_excel_dice_los_filtros_y_lo_que_hay_que_revisar(): void
    {
        $search = NovedadSearch::fromInput(ClaseNovedad::Vacacion, ['revisar' => '1', 'por_pagina' => '']);
        $hoja = (new NovedadesSpreadsheet(new Issuer('ENTIDAD', '800'), $search, (new NovedadFinder($this->db))->buscar($search)['novedades'], '31/12/2026'))->build()->getActiveSheet();
        $texto = json_encode($hoja->toArray(), JSON_UNESCAPED_UNICODE);

        $this->assertStringContainsString('LUIS PAZ', (string) $texto);
        $this->assertSame(2, substr_count((string) $texto, 'La nómina descontó otros días'));
    }

    public function test_ver_dice_en_que_nomina_esta_cada_mes(): void
    {
        $novedades = new NovedadReader($this->db, ClaseNovedad::Vacacion);
        $vacacion = $novedades->leer(5);

        $this->assertSame([true, '1', 'ANA RUÍZ', '10', 6_000_000.0], [$vacacion['fijo'], $vacacion['contrato']['code'], $vacacion['contrato']['name'], $vacacion['contrato']['documento'], $vacacion['salario']]);
        $this->assertSame(['2026-12', '2027-01'], array_column($vacacion['lineas'], 'periodo'));
        $this->assertSame(['preliquidacion' => 50, 'liquidacion' => 90, 'descontados' => 17, 'registrados' => 17, 'tomado' => true, 'difiere' => false], $vacacion['nominas']['2026-12']);
        $this->assertSame([52, null, false], [$vacacion['nominas']['2027-01']['preliquidacion'], $vacacion['nominas']['2027-01']['liquidacion'], $vacacion['nominas']['2027-01']['tomado']]);
        $this->assertTrue($novedades->leer(6)['nominas']['2026-05']['difiere']);
        $this->assertFalse($novedades->leer(6)['fijo']);
        $this->assertSame([['anterior' => 5, 'siguiente' => 7], null, false], [$novedades->vecinos(6), $novedades->leer(99), $novedades->existe(99)]);
    }

    /**
     * @param  array<string, string>  $filtros
     * @return array<string, mixed>
     */
    private function buscar(array $filtros): array
    {
        return (new NovedadFinder($this->db))->buscar(NovedadSearch::fromInput(ClaseNovedad::Vacacion, $filtros));
    }
}
