<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Pago;

use Illuminate\Database\Connection;
use Modules\GestionHumana\Liquidacion\InvalidLiquidacion;
use Modules\GestionHumana\Pago\PagoReader;
use Modules\GestionHumana\Pago\PagoRecorder;
use Modules\GestionHumana\Pago\PropuestaPago;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PagoRecorderTest extends TestCase
{
    use TablasPago;

    private Connection $db;

    protected function setUp(): void
    {
        $this->db = $this->pagosDatabase();
    }

    public function test_guarda_cada_cargo_y_cada_contrato_con_lo_suyo(): void
    {
        $id = $this->crear();

        $this->assertEquals(['2026-06-30', 6, '2026', 'S', 60, 'NOMINA DE JUNIO', 0, 1, '01'], array_values((array) $this->db->table('humnomina')->where('id_nom', $id)->first(['fecha', 'mes', 'vigencia', 'estado', 'novedad_id', 'descripcion', 'retroactivo', 'tipo', 'cc'])));
        $this->assertEquals([
            ['1', '01', 3_000_000, 15, 1_500_000, '860', '1.2', 'F', ''],
            ['1', '01', 6_000_000, 15, 3_000_000, '860', '1.2', 'F', ''],
            ['2', '01', 3_000_000, 10, 1_000_000, '860', '1.2', 'F', ''],
            ['5', '01', 3_000_000, 20, 2_000_000, '899', '3.4', 'I', '2024-BPIN'],
            ['5', '05', 3_000_000, 20, 166_063, '899', '3.4', 'I', '2024-BPIN'],
        ], $this->detalle($id, 'idfuncionario', 'tipopago', 'salbas', 'diaslab', 'devendias', 'tercero_arl', 'fuente', 'ptto_salario', 'bpin'));
        // Salud y pensión del 4 %; el fondo mira lo que gana la persona en el mes.
        $this->assertEquals([180_000, 180_000, 0], [$this->suma($id, '10', 'salud'), $this->suma($id, '10', 'pension'), $this->suma($id, '10', 'fondosolid')]);
        $this->assertEquals([120_000, 120_000], [$this->suma($id, '20', 'salud'), $this->suma($id, '20', 'pension')]);
        $this->assertEquals([[$id, 0, 'S']], $this->filas('hum_nom_cdp_rp', 'nomina', 'solicitud', 'estado'));
        $this->assertEquals($id, $this->db->table('hum_novedadespagos_cab')->where('id', 60)->value('prenomina'));
        $this->assertEquals([[4, $id], [5, 0]], $this->filas('hum_retencionesfun_cab', 'id', 'id_nom'));
    }

    public function test_la_planilla_recibe_lo_descontado_en_todos_los_cargos(): void
    {
        $id = $this->crear();
        [$dos] = array_values(array_filter($this->db->select('SELECT cedulanit, idfuncionario, tipopago, detalle, COUNT(*) n, SUM(salud) salud, SUM(pension) pension FROM humnomina_det WHERE id_nom = ? GROUP BY 1, 2, 3, 4', [$id]), static fn (object $fila): bool => $fila->n > 1));

        $descontado = (new PagoReader($this->db))->descontado($id, (int) $dos->idfuncionario, $dos->cedulanit, $dos->tipopago, $dos->detalle);

        $this->assertEquals(['salud' => $dos->salud, 'pension' => $dos->pension, 'fondo' => 0], $descontado);
        $this->assertSame(0.0, (new PagoReader($this->db))->descontado($id, 1, 'nadie', '01', 'X')['salud']);
    }

    public function test_solo_guarda_los_descuentos_que_resta(): void
    {
        $id = $this->crear();

        $this->assertEquals([['20', 'LIBRANZA', 100_000, 'DE', 7], ['10', 'RETENCIÓN POR SALARIOS', 50_000, 'RE', 0]], $this->filas('humnomina_det_desc', 'tercero', 'descripcion', 'valor', 'tipo_descuento', 'id_descuento'));
        $this->assertEquals(100_000, $this->suma($id, '20', 'otrasdeduc'));
        $this->assertEquals(50_000, $this->suma($id, '10', 'retefte'));
        $this->assertSame(1, (new PropuestaPago($this->otraVez($id)))->de(60, false)['sin_descontar']);
    }

    public function test_audita_el_pago_y_lo_digitado(): void
    {
        $id = $this->crear(['valor_salud_empleado' => 70_000]);

        $this->assertEquals([70_000.0, 70_000.0], [$this->detalle($id, 'salud')[0][0], $this->detalle($id, 'valor_salud_empleado')[0][0]]);
        $detalle = $this->ultimaAuditoria('crear');
        foreach (["$id - NOMINA DE JUNIO", 'Preliquidación', 'Otros descuentos', 'Salud', '60,000', '70,000'] as $texto) {
            $this->assertStringContainsString($texto, $detalle);
        }
    }

    public function test_un_retroactivo_paga_la_diferencia_del_cargo_que_tenia(): void
    {
        $this->crear();
        $this->aumentar($this->db);
        $id = $this->crear([], true);

        // ANA: el 10 % de cada tramo, y no la diferencia de todo el mes con el cargo de hoy.
        $this->assertEquals([['1', '45', 150_000], ['1', '45', 300_000], ['2', '45', 100_000], ['5', '45', 200_000]], $this->detalle($id, 'idfuncionario', 'tipopago', 'devendias'));
        $this->assertSame('Retroactivos - NOMINA DE JUNIO', $this->db->table('humnomina')->where('id_nom', $id)->value('descripcion'));
        $this->assertNotEquals($id, $this->db->table('hum_novedadespagos_cab')->where('id', 60)->value('prenomina'));
        $this->assertSame(0, $this->db->table('humnomina_det_desc')->where('id_nom', $id)->count());
        // Lo que ya se pagó no se vuelve a pagar.
        $this->rechaza('la diferencia ya se pagó', fn (): array => (new PropuestaPago($this->db))->de(60, true));
    }

    public function test_no_paga_dos_veces_la_misma(): void
    {
        $this->rechaza('escoja otra', fn (): int => $this->recorder()->crear(60, true, '2026-06-30', [], $this->auditoria()));
        $this->crear();
        $this->rechaza('escoja otra', fn (): int => $this->recorder()->crear(60, false, '2026-06-30', [], $this->auditoria()));
        $this->assertSame(1, $this->db->table('humnomina')->count());
    }

    public function test_no_guarda_si_los_pagos_cambiaron_o_la_fecha_no_es_valida(): void
    {
        $filas = $this->propuestas(false);
        $this->rechaza('fecha', fn (): int => $this->recorder()->crear(60, false, '2026-06-31', $filas, $this->auditoria()));
        $this->db->table('hum_novedadespagos')->where('codigo', 60)->where('idfun', 2)->update(['valord' => 900_000]);
        $this->rechaza('revise los valores', fn (): int => $this->recorder()->crear(60, false, '2026-06-30', $filas, $this->auditoria()));
        $this->assertSame([0, 0], [$this->db->table('humnomina')->count(), $this->db->table('auditoria')->count()]);
    }

    public function test_editar_cambia_solo_los_aportes_y_los_audita(): void
    {
        $id = $this->crear();
        $filas = (new PagoReader($this->db))->filas($id);

        $this->assertFalse($this->recorder()->editar($id, $filas, $this->auditoria()));
        $filas[2]['valor_pension_empleado'] = 45_000;
        $this->assertTrue($this->recorder()->editar($id, $filas, $this->auditoria()));

        [$pension, $deducciones, $neto, $dePlanilla] = $this->detalle($id, 'pension', 'totaldeduc', 'netopagar', 'valor_pension_empleado')[2];
        $this->assertEquals([45_000, 45_000, 1_000_000], [$pension, $dePlanilla, $neto + $deducciones]);
        $this->assertStringContainsString('→', $this->ultimaAuditoria('editar'));
        $this->assertSame(2, $this->db->table('auditoria')->count());
    }

    public function test_anular_libera_todo_y_lo_audita(): void
    {
        $id = $this->crear();
        $this->recorder()->anular($id, $this->auditoria());

        $this->assertSame('N', $this->db->table('humnomina')->where('id_nom', $id)->value('estado'));
        $this->assertSame('N', $this->db->table('hum_nom_cdp_rp')->where('nomina', $id)->value('estado'));
        $this->assertSame(0, $this->db->table('humnomina_det_desc')->count());
        $this->assertEquals(0, $this->db->table('hum_novedadespagos_cab')->where('id', 60)->value('prenomina'));
        $this->assertEquals([[4, 0], [5, 0]], $this->filas('hum_retencionesfun_cab', 'id', 'id_nom'));
        $this->assertStringContainsString('Activa → Anulada', $this->ultimaAuditoria('anular'));
        $this->rechaza('ya está anulada', fn () => $this->recorder()->anular($id, $this->auditoria()));
        $this->assertGreaterThan($id, $this->crear());
    }

    public function test_un_pago_con_retroactivo_no_se_anula_antes_que_el_retroactivo(): void
    {
        $id = $this->crear();
        $this->aumentar($this->db);
        $retroactivo = $this->crear([], true);

        $this->rechaza("tiene después el retroactivo $retroactivo", fn () => $this->recorder()->anular($id, $this->auditoria()));
        $this->recorder()->anular($retroactivo, $this->auditoria());
        $this->assertEquals($id, $this->db->table('hum_novedadespagos_cab')->where('id', 60)->value('prenomina'));
        $this->recorder()->anular($id, $this->auditoria());
    }

    #[DataProvider('cierres')]
    public function test_cerrado_no_se_edita_ni_se_anula(string $sql, string $motivo): void
    {
        $id = $this->crear();
        $this->db->statement(str_replace('ID', (string) $id, $sql));

        $this->rechaza($motivo, fn (): bool => $this->recorder()->editar($id, [], $this->auditoria()));
        $this->rechaza($motivo, fn () => $this->recorder()->anular($id, $this->auditoria()));
    }

    /** @return array<string, array{string, string}> */
    public static function cierres(): array
    {
        return [
            'aprobado' => ["UPDATE humnomina SET estado = 'P' WHERE id_nom = ID", 'ya está aprobada'],
            'con solicitud' => ["INSERT INTO ccpet_solicitudnomina_cdp_cab (consecutivo, id_nom, estado) VALUES (12, ID, 'S')", 'solicitud de CDP 12'],
            'en planilla' => ['INSERT INTO humnomina_planilla_det (id_planilla, id_nom) VALUES (99, ID)', 'planilla 99'],
        ];
    }

    public function test_una_solicitud_o_una_planilla_anuladas_no_lo_cierran(): void
    {
        $id = $this->crear();
        $this->db->statement("INSERT INTO ccpet_solicitudnomina_cdp_cab (id_nom, estado) VALUES ($id, 'N')");
        $this->db->statement("INSERT INTO humnomina_planilla_det (id_planilla, id_nom, estado) VALUES (99, $id, 'N')");
        $this->recorder()->anular($id, $this->auditoria());

        $this->assertSame('N', $this->db->table('humnomina')->where('id_nom', $id)->value('estado'));
    }

    /** @param  array<string, float|int>  $digitado  en la primera fila */
    private function crear(array $digitado = [], bool $retroactivo = false): int
    {
        $filas = $this->propuestas($retroactivo);
        $filas[0] = [...$filas[0], ...$digitado];

        return $this->recorder()->crear(60, $retroactivo, '2026-06-30', $filas, $this->auditoria());
    }

    /** @return list<array<string, mixed>> */
    private function propuestas(bool $retroactivo): array
    {
        return (new PropuestaPago($this->db))->de(60, $retroactivo)['filas'];
    }

    private function recorder(): PagoRecorder
    {
        return new PagoRecorder($this->db);
    }

    /** La base, con el pago anulado. */
    private function otraVez(int $id): Connection
    {
        $this->recorder()->anular($id, $this->auditoria());

        return $this->db;
    }

    /** @return list<list<mixed>> */
    private function detalle(int $id, string ...$columnas): array
    {
        return array_values($this->db->table('humnomina_det')->where('id_nom', $id)->orderBy('id')->get($columnas)->map(static fn (object $fila): array => array_values((array) $fila))->all());
    }

    /** @return list<list<mixed>> */
    private function filas(string $tabla, string ...$columnas): array
    {
        return array_values($this->db->table($tabla)->orderBy('id')->get($columnas)->map(static fn (object $fila): array => array_values((array) $fila))->all());
    }

    private function suma(int $id, string $documento, string $columna): float
    {
        return (float) $this->db->table('humnomina_det')->where('id_nom', $id)->where('cedulanit', $documento)->sum($columna);
    }

    private function ultimaAuditoria(string $accion): string
    {
        $ultima = $this->db->table('auditoria')->orderByDesc('id')->first();
        $this->assertSame([$accion, 'Liquidaciones de nomina'], [$ultima->accion, $ultima->nombre_funcion]);

        return (string) $ultima->detalle;
    }

    private function rechaza(string $mensaje, callable $accion): void
    {
        try {
            $accion();
        } catch (InvalidLiquidacion $error) {
            $this->assertStringContainsString($mensaje, $error->getMessage());

            return;
        }
        $this->fail("No rechazó: $mensaje");
    }
}
