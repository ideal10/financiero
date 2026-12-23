<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\ActoAdministrativo;

use App\Pdf\Issuer;
use Modules\Planeacion\ActoAdministrativo\ActoPlaneacionRepository;
use Modules\Planeacion\ActoAdministrativo\ActoPlaneacionSearch;
use Modules\Planeacion\ActoAdministrativo\ActoPlaneacionSpreadsheet;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Presupuesto\Modificaciones\ModificacionDatabase;

final class ActoPlaneacionRepositoryTest extends TestCase
{
    use ModificacionDatabase;

    protected function setUp(): void
    {
        $this->modificacionDatabase();
        $this->acto(1, ['fecha' => '2025-05-01', 'vigencia' => '2025', 'numero_acuerdo' => 'Vías 100%', 'valoradicion' => 100, 'estado' => 'F'], planeacion: true);
        $this->acto(1, ['numero_acuerdo' => 'Salud', 'valoradicion' => 200, 'valortraslado' => 50], planeacion: true);
        $this->acto(2, ['numero_acuerdo' => 'Acueducto', 'valorreduccion' => 70, 'estado' => 'N'], planeacion: true);
    }

    public function test_el_numero_exacto_ignora_los_demas_filtros(): void
    {
        $this->assertSame([2, 1], $this->buscar(['numero' => '1', 'texto' => 'nada', 'estado' => 'N', 'fecha_inicial' => '2026-01-01']));
    }

    public function test_el_texto_ignora_las_fechas_y_no_usa_comodines(): void
    {
        $this->assertSame([1], $this->buscar(['texto' => '100%', 'fecha_inicial' => '2026-01-01']));
        $this->assertSame([], $this->buscar(['texto' => 'S%d']));
    }

    public function test_filtra_por_valor_total_modificacion_estado_y_fechas(): void
    {
        $this->assertSame([2], $this->buscar(['valor' => '250.00']));
        $this->assertSame([3], $this->buscar(['modificacion' => 'valorreduccion']));
        $this->assertSame([3, 2, 1], $this->buscar(['modificacion' => 'estado']));
        $this->assertSame([1], $this->buscar(['estado' => 'F']));
        $this->assertSame([3, 2], $this->buscar(['fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-12-31']));
    }

    public function test_cada_acto_lleva_su_documento(): void
    {
        $this->db->table('plan_acuerdos')->where('id_acuerdo', 2)->update(['archivo' => 'acta.pdf']);

        $rows = (new ActoPlaneacionRepository($this->db))->search(ActoPlaneacionSearch::fromInput([]))['rows'];

        $this->assertSame([3 => '', 2 => 'acta.pdf', 1 => ''], array_column($rows, 'file', 'id'));
    }

    public function test_los_estados_cuentan_sin_el_filtro_de_estado(): void
    {
        $this->assertSame(
            ['S' => ['count' => 1, 'amount' => 250.0], 'F' => ['count' => 1, 'amount' => 100.0], 'N' => ['count' => 1, 'amount' => 70.0]],
            (new ActoPlaneacionRepository($this->db))->statusTotals(ActoPlaneacionSearch::fromInput(['estado' => 'F'])),
        );
        $this->assertSame([['id' => 1], ['id' => 2], ['id' => 3]], (new ActoPlaneacionRepository($this->db))->ids());
    }

    public function test_el_excel_lleva_todos_y_no_suma_los_anulados(): void
    {
        $search = ActoPlaneacionSearch::fromInput(['por_pagina' => '']);
        $rows = (new ActoPlaneacionRepository($this->db))->search($search)['rows'];
        $texto = (string) json_encode((new ActoPlaneacionSpreadsheet(new Issuer('MUNICIPIO', '800'), $search, $rows, '23/12/2026 10:00'))->build()->getActiveSheet()->toArray(formatData: false), JSON_UNESCAPED_UNICODE);

        $this->assertStringContainsString('TOTAL SIN ANULADOS: 2', $texto);
        $this->assertStringContainsString('PENDIENTE DE FINALIZAR', $texto);
        $this->assertStringContainsString('Acueducto', $texto);
    }

    /**
     * @param  array<string, string>  $input
     * @return list<int>
     */
    private function buscar(array $input): array
    {
        return array_column((new ActoPlaneacionRepository($this->db))->search(ActoPlaneacionSearch::fromInput($input))['rows'], 'id');
    }
}
