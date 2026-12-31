<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\PlanillaAportes;

use App\Pdf\Issuer;
use Illuminate\Database\Connection;
use Modules\GestionHumana\Pago\PagoReader;
use Modules\GestionHumana\Pago\PagoRecorder;
use Modules\GestionHumana\Pago\PropuestaPago;
use Modules\GestionHumana\PlanillaAportes\PersonaCotizante;
use Modules\GestionHumana\PlanillaAportes\PlanillaFinder;
use Modules\GestionHumana\PlanillaAportes\PlanillaPdf;
use Modules\GestionHumana\PlanillaAportes\PlanillaReader;
use Modules\GestionHumana\PlanillaAportes\PlanillaRecorder;
use Modules\GestionHumana\PlanillaAportes\PlanillaSearch;
use Modules\GestionHumana\PlanillaAportes\PlanillaSpreadsheet;
use Modules\GestionHumana\PlanillaAportes\PlanillasSpreadsheet;
use Modules\GestionHumana\PlanillaAportes\PropuestaPlanilla;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\GestionHumana\Pago\TablasPago;

/** Leer, buscar y exportar las planillas del pago 1: la 2, anulada, y la 3, en la solicitud 12. */
final class PlanillaBuscarTest extends TestCase
{
    use TablasPago;

    private Connection $db;

    protected function setUp(): void
    {
        $this->db = $this->pagosDatabase();
        (new PagoRecorder($this->db))->crear(60, false, '2026-06-30', (new PropuestaPago($this->db))->de(60, false)['filas'], $this->auditoria());
        $planillas = new PlanillaRecorder($this->db);
        $crear = fn (string $fecha): int => $planillas->crear([1], $fecha, (new PropuestaPlanilla($this->db))->de([1])['filas'], $this->auditoria());
        $planillas->anular($crear('2026-06-30'), $this->auditoria());
        $this->db->statement("INSERT INTO ccpet_solicitudnomina_cdp_cab (consecutivo, id_nom, estado) VALUES (12, ?, 'S')", [$crear('2026-07-02')]);
    }

    /**
     * @param  array<string, string>  $filtros
     * @param  list<int>  $numeros
     */
    #[DataProvider('busquedas')]
    public function test_encuentra(array $filtros, array $numeros): void
    {
        $this->assertSame($numeros, array_column((new PlanillaFinder($this->db))->buscar(PlanillaSearch::fromInput($filtros))['planillas'], 'id'));
    }

    /** @return array<string, array{array<string, string>, list<int>}> */
    public static function busquedas(): array
    {
        return [
            'todas' => [[], [3, 2]],
            'el número no mira lo demás' => [['numero' => '2', 'estado' => 'aprobar', 'texto' => 'nada'], [2]],
            'el de un pago no es una planilla' => [['numero' => '1'], []],
            'por nombre, sin mirar las fechas' => [['texto' => 'paz luis', 'fecha_inicial' => '2027-07-01'], [3, 2]],
            'por pago' => [['pago' => '1', 'fecha_inicial' => '2027-07-01'], [3, 2]],
            'por otro pago' => [['pago' => '2'], []],
            'por solicitud' => [['solicitud' => '12'], [3]],
            'por mes' => [['mes' => '2026-06'], [2]],
            'por fechas' => [['fecha_inicial' => '2026-07-01', 'fecha_final' => '2026-07-31'], [3]],
            'por estado' => [['estado' => 'anulado'], [2]],
        ];
    }

    public function test_cuenta_los_estados_y_el_total(): void
    {
        $busqueda = (new PlanillaFinder($this->db))->buscar(new PlanillaSearch(estado: 'aprobar'));

        $this->assertSame([1, ['aprobar' => 1, 'anulado' => 1]], [$busqueda['total'], array_map(static fn (array $estado): int => $estado['count'], $busqueda['estados'])]);
        [$una] = $busqueda['planillas'];
        $this->assertSame([[1], 2, 12], [$una->pagos, $una->personas, $una->solicitud]);
        // Salud y pensión del empleado: 4 % de 4.500.000 y de 3.000.000 en cada una.
        $this->assertEquals(600_000, $una->total - $una->entidad);
        $this->assertCount(2, (new PlanillaFinder($this->db))->buscar(new PlanillaSearch(valor: (string) $una->total))['planillas']);
    }

    public function test_lee_una_con_sus_pagos_y_sus_vecinas(): void
    {
        $planillas = new PlanillaReader($this->db);
        $planilla = $planillas->leer(3);

        $this->assertSame([12, 'aprobar', '2026-07', [[1, '2026-06']]], [$planilla['solicitud'], $planilla['estado'], $planilla['mes'], array_map(static fn (array $pago): array => [$pago['id'], $pago['mes']], $planilla['pagos'])]);
        $this->assertSame([['anterior' => null, 'siguiente' => 3], ['anterior' => 2, 'siguiente' => null]], [$planillas->vecinos(2), $planillas->vecinos(3)]);
        $this->assertSame([null, false, true], [$planillas->leer(1), $planillas->existe(1), $planillas->existe(2)]);
    }

    public function test_una_fila_por_persona_en_el_pdf_y_en_el_excel(): void
    {
        $planilla = (new PlanillaReader($this->db))->leer(3);
        $personas = PersonaCotizante::todas($planilla['filas'], (new PagoReader($this->db))->cargos(array_column($planilla['filas'], 'contrato_id'), [60], '2026-06'));
        [$ana, $luis] = $personas;
        $this->assertSame(['10', 'AUXILIAR / JEFE', 30, '20', 30], [$ana->documento, $ana->cargo, $ana->dias, $luis->documento, $luis->dias]);
        $this->assertEquals(PersonaCotizante::sumas($planilla['filas']), array_map(static fn (float $una, float $otra): float => $una + $otra, $ana->valores, $luis->valores));

        $libro = (new PlanillaSpreadsheet(new Issuer('ENTIDAD', '900'), $planilla, $personas, '01/07/2026'))->build();
        $this->assertSame(['Pagos', 'Personas'], $libro->getSheetNames());
        foreach (['AUXILIAR / JEFE', 'Aporta la entidad', 'Inst. técnico'] as $texto) {
            $this->assertContains($texto, array_merge(...$libro->getSheetByName('Personas')->toArray()));
        }
        $this->assertStringStartsWith('%PDF', (new PlanillaPdf(new Issuer('ENTIDAD', '900'), $planilla, $personas))->render()->Output('', 'S'));
    }

    public function test_el_excel_de_la_busqueda(): void
    {
        $search = new PlanillaSearch(porPagina: null);
        $hoja = (new PlanillasSpreadsheet(new Issuer('ENTIDAD', '900'), $search, (new PlanillaFinder($this->db))->buscar($search)['planillas'], '01/07/2026'))->build()->getActiveSheet()->toArray();

        $this->assertContains('Pendiente de aprobar', array_merge(...$hoja));
    }
}
