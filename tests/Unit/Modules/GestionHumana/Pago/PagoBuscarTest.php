<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Pago;

use App\Pdf\Issuer;
use Illuminate\Database\Connection;
use Modules\GestionHumana\Pago\PagoFinder;
use Modules\GestionHumana\Pago\PagoPdf;
use Modules\GestionHumana\Pago\PagoReader;
use Modules\GestionHumana\Pago\PagoRecorder;
use Modules\GestionHumana\Pago\PagoSearch;
use Modules\GestionHumana\Pago\PagoSpreadsheet;
use Modules\GestionHumana\Pago\PagosSpreadsheet;
use Modules\GestionHumana\Pago\PersonaPagada;
use Modules\GestionHumana\Pago\PropuestaPago;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Leer, buscar y exportar los pagos: el 1, anulado; el 2, de junio; y el 3, su retroactivo. */
final class PagoBuscarTest extends TestCase
{
    use TablasPago;

    private Connection $db;

    protected function setUp(): void
    {
        $this->db = $this->pagosDatabase();
        $recorder = new PagoRecorder($this->db);
        $crear = fn (bool $retroactivo, string $fecha): int => $recorder->crear(60, $retroactivo, $fecha, (new PropuestaPago($this->db))->de(60, $retroactivo)['filas'], $this->auditoria());
        $recorder->anular($crear(false, '2026-06-29'), $this->auditoria());
        $crear(false, '2026-06-30');
        $this->aumentar($this->db);
        $crear(true, '2026-07-15');
        // Una planilla y una de la versión anterior no son pagos de empleados.
        $this->db->statement("INSERT INTO humnomina (id_nom, fecha, cc, vigencia, mes, estado, tipo) VALUES (70, '2026-07-01', '01', '2026', 6, 'S', 2), (71, '2019-07-01', '09', '2019', 6, 'S', 1)");
        $this->db->statement('INSERT INTO humnomina_planilla_det (id_planilla, id_nom) VALUES (70, 2)');
        $this->db->statement("INSERT INTO ccpet_solicitudnomina_cdp_cab (consecutivo, id_nom, estado) VALUES (12, 2, 'S')");
    }

    /**
     * @param  array<string, string>  $filtros
     * @param  list<int>  $numeros
     */
    #[DataProvider('busquedas')]
    public function test_encuentra(array $filtros, array $numeros): void
    {
        $this->assertSame($numeros, array_column((new PagoFinder($this->db))->buscar(PagoSearch::fromInput($filtros))['pagos'], 'id'));
    }

    /** @return array<string, array{array<string, string>, list<int>}> */
    public static function busquedas(): array
    {
        return [
            'todos' => [[], [3, 2, 1]],
            'el número no mira lo demás' => [['numero' => '1', 'estado' => 'aprobar', 'texto' => 'nada'], [1]],
            'por nombre, sin mirar las fechas' => [['texto' => 'paz luis', 'fecha_inicial' => '2026-07-01'], [3, 2, 1]],
            'por documento' => [['texto' => '10'], [3, 2, 1]],
            'por preliquidación' => [['preliquidacion' => '60'], [3, 2, 1]],
            'por planilla' => [['planilla' => '70'], [2]],
            'por solicitud' => [['solicitud' => '12', 'fecha_inicial' => '2027-01-01'], [2]],
            'por tipo' => [['tipo' => 'retroactivo'], [3]],
            'por mes' => [['mes' => '2026-05'], []],
            'por fechas' => [['fecha_inicial' => '2026-07-01', 'fecha_final' => '2026-07-31'], [3]],
            'por estado' => [['estado' => 'anulado'], [1]],
        ];
    }

    public function test_cuenta_los_estados_y_el_neto(): void
    {
        $busqueda = (new PagoFinder($this->db))->buscar(new PagoSearch(estado: 'solicitar'));

        $this->assertSame(1, $busqueda['total']);
        $this->assertSame(['solicitar' => 1, 'aprobar' => 1, 'anulado' => 1], array_map(static fn (array $estado): int => $estado['count'], $busqueda['estados']));
        // 7.666.063 menos salud, pensión, libranza y retención.
        $this->assertEquals(6_916_063, $busqueda['estados']['aprobar']['amount']);
        $this->assertSame([3], array_column((new PagoFinder($this->db))->buscar(new PagoSearch(valor: (string) $busqueda['pagos'][0]->neto))['pagos'], 'id'));
    }

    public function test_lee_uno_con_sus_vecinos(): void
    {
        $pagos = new PagoReader($this->db);
        $pago = $pagos->leer(2);

        $this->assertSame([12, 70, 'aprobar', '2026-06', 60], [$pago['solicitud'], $pago['planilla'], $pago['estado'], $pago['mes'], $pago['preliquidacion']]);
        $this->assertSame([['LIBRANZA', 'LIBRANZAS', true]], array_map(static fn (array $uno): array => [$uno['descripcion'], $uno['nombre_tipo'], $uno['restado']], $pago['descuentos']));
        $this->assertSame(['anterior' => 1, 'siguiente' => 3], $pagos->vecinos(2));
        $this->assertSame([null, false, false], [$pagos->leer(70), $pagos->existe(71), $pagos->existe(70)]);
        $this->assertSame([1 => 'AUXILIAR / JEFE', 2 => 'AUXILIAR', 5 => 'AUXILIAR'], $pagos->cargos(array_column($pago['filas'], 'contrato_id'), [$pago['preliquidacion']], $pago['mes']));
        // Sin el cargo guardado, el que tenía al terminar el mes.
        $this->db->statement('UPDATE hum_novedadespagos SET cargo_id = NULL');
        $this->assertSame('JEFE', $pagos->cargos(array_column($pago['filas'], 'contrato_id'), [$pago['preliquidacion']], $pago['mes'])[1]);
        $this->assertSame('AUXILIAR', $pagos->cargos([1], [60], '2026-05')[1]);
    }

    public function test_ofrece_las_que_faltan_y_para_retroactivo_las_pagadas(): void
    {
        $pagos = new PagoReader($this->db);

        $this->assertSame([], array_values(array_filter($pagos->disponibles(false), static fn (array $una): bool => $una['id'] === 60)));
        $this->assertContains(['id' => 60, 'mes' => '2026-06', 'descripcion' => 'NOMINA DE JUNIO'], $pagos->disponibles(true));
    }

    public function test_una_fila_por_persona(): void
    {
        [$ana, $luis] = $this->personas();

        $this->assertEquals(['10', 'AUXILIAR / JEFE', 'FUNCIONAMIENTO', 6_000_000, 30, 4_500_000, 50_000, 4_500_000 - $ana->totalDescuentos()], [$ana->documento, $ana->cargo, $ana->sector, $ana->salario, $ana->dias, $ana->devengado(), $ana->retencion, $ana->neto()]);
        $this->assertEquals([30, ['01' => 3_000_000.0, '05' => 166_063.0], 100_000], [$luis->dias, $luis->pagos, $luis->descuentos]);
    }

    /** Ya se pagaron: cotizan, pero no son un pago de este mes. */
    public function test_los_dias_de_vacaciones_no_van_en_la_fila(): void
    {
        $filas = (new PagoReader($this->db))->filas(2);
        $vacaciones = ['nombre' => 'VACACIONES - SUELDO PERSONAL DE NOMINA', 'total' => 700_000.0, 'dias' => 7] + $filas[0];

        $this->assertEquals(PersonaPagada::todas($filas, []), PersonaPagada::todas([$vacaciones, ...$filas], []));
    }

    public function test_el_excel_del_pago_tiene_sus_dos_hojas(): void
    {
        $pago = (new PagoReader($this->db))->leer(2);
        $libro = (new PagoSpreadsheet(new Issuer('ENTIDAD', '900'), $pago, $this->personas(), '01/07/2026'))->build();

        $this->assertSame(['Liquidación', 'Nómina'], $libro->getSheetNames());
        $titulos = array_merge(...$libro->getSheetByName('Nómina')->toArray());
        foreach (['SUELDO', 'TRANSPORTE', 'LIBRANZAS', 'Neto a pagar', 'AUXILIAR / JEFE'] as $texto) {
            $this->assertContains($texto, $titulos);
        }
        // Todos los descuentos tienen su columna.
        $this->assertNotContains('Otros descuentos', $titulos);
    }

    public function test_el_excel_de_la_busqueda_y_el_pdf(): void
    {
        $search = new PagoSearch(porPagina: null);
        $hoja = (new PagosSpreadsheet(new Issuer('ENTIDAD', '900'), $search, (new PagoFinder($this->db))->buscar($search)['pagos'], '01/07/2026'))->build()->getActiveSheet()->toArray();
        $this->assertContains('Pendiente de solicitud de CDP', array_merge(...$hoja));

        $pdf = new PagoPdf(new Issuer('ENTIDAD', '900'), (new PagoReader($this->db))->leer(2), $this->personas());
        $this->assertStringStartsWith('%PDF', $pdf->render()->Output('', 'S'));
    }

    /** @return list<PersonaPagada> */
    private function personas(): array
    {
        $pagos = new PagoReader($this->db);
        $pago = $pagos->leer(2);

        return PersonaPagada::todas($pago['filas'], $pagos->cargos(array_column($pago['filas'], 'contrato_id'), [$pago['preliquidacion']], $pago['mes']));
    }
}
