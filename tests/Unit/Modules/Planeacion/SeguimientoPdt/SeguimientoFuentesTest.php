<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\SeguimientoPdt;

use App\Pdf\Issuer;
use Modules\Planeacion\RadiografiaProyecto\RadiografiaQuery;
use Modules\Planeacion\SeguimientoPdt\FuentesSearch;
use Modules\Planeacion\SeguimientoPdt\RecursoSeguido;
use Modules\Planeacion\SeguimientoPdt\ResumenFuentes;
use Modules\Planeacion\SeguimientoPdt\SeguimientoFuentes;
use Modules\Planeacion\SeguimientoPdt\SeguimientoFuentesPdf;
use Modules\Planeacion\SeguimientoPdt\SeguimientoFuentesSpreadsheet;
use Modules\Planeacion\SeguimientoPdt\SeguimientoPdtQuery;
use Modules\Planeacion\SeguimientoPdt\SeguimientoSearch;
use Modules\Planeacion\SeguimientoPdt\TipoFuente;
use Modules\Presupuesto\EjecucionGastos\Movimiento;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Planeacion\CicloDeProyecto;

/** La meta 24.1 tiene $300 del SGP y $100 del balance, y 12 unidades certificadas. */
final class SeguimientoFuentesTest extends TestCase
{
    use CicloDeProyecto;

    private const string SGP = '1.2.4.3.03';

    private const string BALANCE = '1.3.3.1.00';

    private const array PLAN = ['id' => 1, 'nombre' => 'PLAN', 'vigencias' => ['2026']];

    private function preparar(): void
    {
        $this->proyecto();
        $this->db->statement("ALTER TABLE ccpetproductos ADD producto VARCHAR(200) NOT NULL DEFAULT 'Vías'");
        $this->db->table('plan_banco_proyectos')->update(['responsable' => 1]);
        $this->db->table('plan_banco_proyectos_det')->delete();
        $solicitud = $this->db->table('plan_solicitud_proyectos_det')->count();
        $this->assertSame(0, $solicitud);
        foreach ([self::SGP => 300, self::BALANCE => 100] as $fuente => $valor) {
            $this->db->table('plan_banco_proyectos_det')->insert(['banco_proyecto_id' => 1, 'indicador' => '240900100', 'meta' => '24.1', 'fuente' => $fuente, 'medio_pago' => 'CSF', 'vigencia' => '2026', 'valor' => $valor]);
        }
        $id = $this->db->table('contrasolicitudproyecto')->insertGetId(['estado' => 'CE', 'vigencia' => '2026']);
        $this->db->table('plan_certificado_metas')->insert(['cab_id' => $id, 'codigo' => '24.1', 'indicador' => '240900100', 'periodo' => '2026', 'cantidad' => 12, 'banco_proyecto_id' => 1]);
    }

    /** @param  array<string, mixed>  $filtros */
    private function fuentes(array $filtros = []): SeguimientoFuentes
    {
        $gasto = static fn (string $columna, float $valor, string $fuente): Movimiento => Movimiento::inversion($columna, $valor, '240900100', self::BPIN, $fuente, '01', '1', 'CSF');
        $proyectos = (new RadiografiaQuery($this->db))->conEjecucion([$gasto('inicial', 300, self::SGP), $gasto('rp', 200, self::SGP), $gasto('cxp', 150, self::SGP), $gasto('inicial', 120, self::BALANCE)], '2026', '2026-12-26');
        $search = SeguimientoSearch::fromInput($filtros, [self::PLAN], '2026-12-26');

        return new SeguimientoFuentes((new SeguimientoPdtQuery($this->db))->conProyectos($search, self::PLAN, ['2026' => $proyectos]), FuentesSearch::fromInput($filtros, $search));
    }

    public function test_cada_fuente_con_sus_valores(): void
    {
        $this->preparar();

        $fuentes = $this->fuentes();

        $this->assertSame([[self::SGP, 300.0, 200.0, 150.0, 'E'], [self::BALANCE, 120.0, 0.0, 0.0, 'N']], array_map(
            static fn (RecursoSeguido $recurso): array => [$recurso->fuente->codigo, $recurso->fuente->valores['definitivo'], $recurso->fuente->valores['rp'], $recurso->fuente->valores['cxp'], $recurso->estado()->value],
            $fuentes->recursos(),
        ));
        $this->assertSame([1, 1, 220.0], [$fuentes->total()->metas(), $fuentes->total()->proyectos(), $fuentes->total()->sinComprometer()]);
        $this->assertSame([['S', [self::SGP]], ['B', [self::BALANCE]]], array_map(static fn (array $tipo): array => [$tipo['tipo']->codigo, array_map(static fn (ResumenFuentes $fuente): string => $fuente->codigo, $tipo['fuentes'])], $fuentes->tipos()));
    }

    public function test_los_avisos(): void
    {
        $this->preparar();

        $this->assertSame([
            'Fuentes con presupuesto y nada comprometido: 1.3.3.1.00 ($120.00).',
        ], $this->fuentes(['texto' => 'nada'])->avisos());
    }

    public function test_avisa_por_fuente_lo_que_no_esta_en_ninguna_meta(): void
    {
        $this->preparar();
        $this->db->table('plan_banco_proyectos_det')->where('fuente', self::BALANCE)->delete();
        $this->db->table('plan_banco_proyectos_det')->insert(['banco_proyecto_id' => 1, 'indicador' => '240900100', 'meta' => '24.1', 'fuente' => '1.1', 'medio_pago' => 'CSF', 'vigencia' => '2026', 'valor' => 1000]);
        $solicitud = $this->solicitar(['1.1' => 600]);
        $this->certificar($solicitud);
        $this->db->table('plan_solicitud_proyectos_det')->where('solicitud_id', $solicitud)->update(['fuente' => '1.2.4.2.01']);

        $avisos = $this->fuentes()->avisos();

        $this->assertContains('Presupuesto de inversión que no está en ninguna meta de este plan: 1.3.3.1.00 ($120.00).', $avisos);
        $this->assertContains('Certificado con una fuente que no está en ninguna meta de este plan: 1.2.4.2.01 ($600.00).', $avisos);
    }

    public function test_los_filtros(): void
    {
        $this->preparar();
        $cuantos = fn (array $filtros): int => count($this->fuentes($filtros)->recursos());

        $this->assertSame([1, 2, 1, 1, 0, 0, 2, 1], [
            $cuantos(['fuente' => [self::SGP]]), $cuantos(['fuente' => [self::SGP, self::BALANCE]]), $cuantos(['tipo' => 'B']), $cuantos(['estado' => 'N']),
            $cuantos(['responsable' => 'OTRO']), $cuantos(['sector' => '99']), $cuantos(['texto' => self::BPIN]), $cuantos(['texto' => self::SGP]),
        ]);
        $this->assertSame(['N' => 1, 'E' => 1, 'P' => 0], $this->fuentes(['estado' => 'N'])->estados());
        $this->assertStringContainsString('Tipo de fuente: Recursos del balance, sin el SGP', $this->fuentes(['tipo' => 'B'])->descripcion());
        $this->assertSame([self::SGP, self::BALANCE], array_column($this->fuentes()->opciones()['fuentes'], 'codigo'));
    }

    public function test_el_tipo_de_una_fuente_sale_de_su_codigo(): void
    {
        $this->assertSame(['L', 'E', 'E', 'S', 'S', 'S', 'S', 'C', 'C', 'B', 'O'], array_map(static fn (string $fuente): string => TipoFuente::de($fuente)->value, ['1.2.1.0.00', '1.2.2.0.00', '1.2.3.1.05', self::SGP, '1.3.2.2.08', '1.3.3.7.01', '1.3.3.8.05', '1.3.1.1.07', '1.3.2.3.01', self::BALANCE, '1.1']));
    }

    public function test_el_excel_y_el_pdf_llevan_los_dos_modos(): void
    {
        $this->preparar();
        $fuentes = $this->fuentes();
        $entidad = new Issuer('Municipio', '1');
        foreach ([false => 'Recursos del balance, sin el SGP', true => self::BPIN] as $porMeta => $texto) {
            $celdas = implode('|', array_map(strval(...), array_merge(...(new SeguimientoFuentesSpreadsheet($entidad, $fuentes, (bool) $porMeta, '26/12/2026'))->build()->getActiveSheet()->toArray(formatData: false))));
            $pdf = (new SeguimientoFuentesPdf($entidad, $fuentes, (bool) $porMeta))->build();
            $pdf->setCompression(false);
            $impreso = $pdf->render()->Output('', 'S');

            $this->assertStringContainsString($texto, $celdas);
            $this->assertStringContainsString(self::SGP, $celdas);
            $this->assertStringContainsString('420', $celdas);
            $this->assertStringContainsString($texto, $impreso);
            $this->assertStringContainsString('420.00', $impreso);
        }
    }
}
