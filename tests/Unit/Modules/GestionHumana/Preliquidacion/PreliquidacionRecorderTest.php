<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Preliquidacion;

use Illuminate\Database\Connection;
use Modules\GestionHumana\Preliquidacion\InvalidPreliquidacion;
use Modules\GestionHumana\Preliquidacion\PreliquidacionForm;
use Modules\GestionHumana\Preliquidacion\PreliquidacionReader;
use Modules\GestionHumana\Preliquidacion\PreliquidacionRecorder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PreliquidacionRecorderTest extends TestCase
{
    use TablasPreliquidacion;

    public function test_crea_un_renglon_por_cargo_sin_los_auxilios_en_cero(): void
    {
        $db = $this->preliquidacionDatabase();
        $id = $this->crear($db, ['horas' => [['contrato' => 2, 'horas' => ['ordinaria_diurna' => 4]]], 'pagos' => [['variable' => '03', 'contrato' => 2, 'valor' => 90000]]]);

        $this->assertSame(51, $id);
        $this->assertSame(['2026-06-28', '6', '2026', 'S', 0, 230], array_values((array) $db->table('hum_novedadespagos_cab')->where('id', $id)->selectRaw('fecha_nueva, mes, vigencia, estado, CAST(prenomina AS SIGNED) p, horas_mensuales')->first()));
        $this->assertSame([
            ['01', 1, 10, 15, 1500000.0, 15, 'S'], ['05', 1, 10, 15, 124547.0, 15, 'N'], ['01', 1, 20, 15, 3000000.0, 15, 'S'],
            ['01', 2, 10, 30, 3000000.0, 30, 'S'], ['05', 2, 10, 30, 249095.0, 30, 'N'], ['02', 2, 10, 30, 65215.0, 0, 'S'], ['03', 2, null, 30, 90000.0, 0, 'N'],
        ], $this->renglones($db, $id));
        $this->assertEquals([[4, 65215.0, 0.0]], $db->table('hum_novedadextras')->where('cab_id', $id)->get(['ord_diurna', 'total', 'total_recargo'])->map(static fn (object $fila): array => array_values((array) $fila))->all());

        $auditoria = $db->table('auditoria')->first();
        $this->assertSame(['crear', 'Preliquidaciones de nomina', '51'], [$auditoria->accion, $auditoria->nombre_funcion, $auditoria->consecutivo]);
        $this->assertStringContainsString('NOMINA DE JUNIO', $auditoria->detalle);
    }

    public function test_editar_guarda_y_audita_solo_lo_que_cambio(): void
    {
        $db = $this->preliquidacionDatabase();
        $id = $this->crear($db);
        $ids = $db->table('hum_novedadespagos')->where('codigo', $id)->pluck('id')->all();

        $this->assertFalse($this->recorder($db)->editar($id, $this->form(), $this->auditoria()));
        $this->assertSame($ids, $db->table('hum_novedadespagos')->where('codigo', $id)->pluck('id')->all());

        $this->assertTrue($this->recorder($db)->editar($id, $this->form(['sueldos' => [['contrato' => 2, 'cargo' => 10, 'dias' => 20]]]), $this->auditoria()));
        $this->assertSame([['01', 2, 10, 20, 2000000.0, 20, 'S'], ['05', 2, 10, 20, 166063.0, 20, 'N']], $this->renglones($db, $id));
        $this->assertSame(2, $db->table('auditoria')->count());
        $this->assertSame('editar', $db->table('auditoria')->orderByDesc('id')->value('accion'));
    }

    /** Si un renglón falla, no queda la cabecera. */
    public function test_guarda_todo_o_nada(): void
    {
        $db = $this->preliquidacionDatabase();
        $db->statement('DROP TABLE hum_novedadextras');
        $db->statement('CREATE TABLE hum_novedadextras (cab_id INT, contrato_id INT, total DOUBLE) ENGINE=InnoDB');

        try {
            $this->crear($db, ['horas' => [['contrato' => 2, 'horas' => ['ordinaria_diurna' => 4]]]]);
            $this->fail('Debía fallar.');
        } catch (\Illuminate\Database\QueryException) {
            $this->assertSame([1, 2, 0], [$db->table('hum_novedadespagos_cab')->count(), $db->table('hum_novedadespagos')->count(), $db->table('auditoria')->count()]);
        }
    }

    public function test_anular_y_activar(): void
    {
        $db = $this->preliquidacionDatabase();
        $id = $this->crear($db);
        $this->recorder($db)->cambiarEstado($id, false, $this->auditoria());

        $this->assertSame('N', $db->table('hum_novedadespagos_cab')->where('id', $id)->value('estado'));
        $this->assertStringContainsString('Estado', (string) $db->table('auditoria')->orderByDesc('id')->value('detalle'));
        $this->assertNull((new PreliquidacionReader($db))->leer($id)['actual']);

        $this->recorder($db)->cambiarEstado($id, true, $this->auditoria());
        $this->assertSame('S', $db->table('hum_novedadespagos_cab')->where('id', $id)->value('estado'));
    }

    /** Antes se corrían todos los números, y los pagos quedaban apuntando a otra. */
    public function test_eliminar_no_cambia_el_numero_de_las_demas(): void
    {
        $db = $this->preliquidacionDatabase();
        [$una, $otra] = [$this->crear($db), $this->crear($db, ['mes' => '2026-07'])];

        $this->recorder($db)->eliminar($una, $this->auditoria());

        $this->assertEquals([50, $otra], $db->table('hum_novedadespagos_cab')->orderBy('id')->pluck('id')->all());
        $this->assertSame(0, $db->table('hum_novedadespagos')->where('codigo', $una)->count());
        $ultima = $db->table('auditoria')->orderByDesc('id')->first();
        $this->assertSame(['eliminar', (string) $una], [$ultima->accion, $ultima->consecutivo]);
        $this->assertStringContainsString('NOMINA DE JUNIO', $ultima->detalle);
        $this->assertSame($otra + 1, $this->crear($db));
    }

    #[DataProvider('bloqueos')]
    public function test_con_pago_o_retencion_no_se_anula_ni_elimina(string $accion, ?string $retencion, int $prenomina, string $mensaje): void
    {
        $db = $this->preliquidacionDatabase();
        $id = $this->crear($db);
        $db->table('hum_novedadespagos_cab')->where('id', $id)->update(['prenomina' => $prenomina]);
        if ($retencion !== null) {
            $db->table('hum_retencionesfun_cab')->insert(['id' => 7, 'novedad_id' => $id, 'estado' => $retencion]);
        }

        $this->expectException(InvalidPreliquidacion::class);
        $this->expectExceptionMessage($mensaje);
        match ($accion) {
            'anular' => $this->recorder($db)->cambiarEstado($id, false, $this->auditoria()),
            'eliminar' => $this->recorder($db)->eliminar($id, $this->auditoria()),
            default => $this->recorder($db)->editar($id, $this->form(), $this->auditoria()),
        };
    }

    /** @return iterable<string, array{string, string|null, int, string}> */
    public static function bloqueos(): iterable
    {
        yield 'anular pagada' => ['anular', null, 90, 'La preliquidación 51 ya está en la liquidación 90. No se puede anular.'];
        yield 'eliminar pagada' => ['eliminar', null, 90, 'No se puede eliminar.'];
        yield 'cambiar pagada' => ['editar', null, 90, 'No se puede cambiar.'];
        yield 'anular con retención' => ['anular', 'S', 0, 'La preliquidación 51 tiene la retención 7. Anule primero la retención.'];
        yield 'eliminar con retención inactiva' => ['eliminar', 'N', 0, 'Puede anularla, pero no eliminarla.'];
    }

    public function test_ver_dice_que_cambio_despues_de_guardarla(): void
    {
        $db = $this->preliquidacionDatabase();
        $id = $this->crear($db, ['mes' => '2026-05', 'sueldos' => [['contrato' => 1], ['contrato' => 2, 'cargo' => 10, 'dias' => 25]]]);

        $leida = (new PreliquidacionReader($db))->leer($id);
        $this->assertSame([[], null, null, '2026-05'], [$leida['cambios'], $leida['liquidacion'], $leida['retencion'], $leida['mes']]);
        $this->assertSame([25, 22], [$leida['actual']['sueldos'][1]['dias'], $leida['actual']['sueldos'][1]['laborados']]);
        $this->assertSame(['anterior' => 50, 'siguiente' => null], (new PreliquidacionReader($db))->vecinos($id));

        $db->statement("UPDATE hum_vacaciones_det SET dias_vaca = 5 WHERE num_vaca = 6");
        $db->statement("UPDATE hum_contratos_cargos SET desde = '2026-05-16' WHERE id = 2");
        $leida = (new PreliquidacionReader($db))->leer($id);
        $this->assertSame([
            'ANA RUÍZ: el sueldo y sus auxilios pasan de $3.249.095 a $4.624.547, porque cambió su salario o su cargo.',
            'LUIS PAZ: el sueldo y sus auxilios pasan de $2.382.670 a $2.166.063, porque sus novedades quitan 5 días y antes 3.',
        ], $leida['cambios']);
        $this->assertCount(3, $leida['actual']['sueldos']);
        $this->assertCount(2, $leida['sueldos']);
    }

    /** La calculada sigue al cálculo; la que se escribió con motivo, no; y la que ya no se calcula conserva su valor. */
    public function test_una_prestacion_calculada_cambia_si_cambia_de_donde_sale(): void
    {
        $db = $this->preliquidacionDatabase();
        $db->statement("INSERT INTO hum_contratos_cargos (id, contrato_id, cargo_id, motivo, desde) VALUES (9, 2, 20, 'ascenso', '2027-01-01')");
        $db->statement("UPDATE hum_contratos_cargos SET hasta = '2026-12-31' WHERE id = 3");
        $id = $this->crear($db, ['mes' => '2026-01', 'sueldos' => [], 'pagos' => [['variable' => '07', 'contrato' => 2], ['variable' => '07', 'contrato' => 1, 'valor' => 5, 'motivo' => 'Acuerdo']]]);
        $this->assertSame([], (new PreliquidacionReader($db))->leer($id)['cambios']);

        $db->statement("UPDATE hum_contratos_cargos SET cargo_id = 20 WHERE contrato_id IN (1, 2)");
        $leida = (new PreliquidacionReader($db))->leer($id);
        $this->assertSame(['LUIS PAZ: BONIFICACION pasa de $1.140.000 a $2.280.000.'], $leida['cambios']);
        $this->assertSame([[2280000.0, 2280000.0], [5.0, 1140000.0]], array_map(static fn (array $fila): array => [$fila['valor'], $fila['calculado']], $leida['actual']['pagos']));

        $db->statement("UPDATE hum_contratos SET tipo_vinculacion = 'trabajador_oficial' WHERE id = 2");
        $leida = (new PreliquidacionReader($db))->leer($id);
        $this->assertSame([[], 1140000.0], [$leida['cambios'], $leida['actual']['pagos'][0]['valor']]);
    }

    public function test_quien_pasa_los_topes_no_pierde_los_auxilios_al_abrirla(): void
    {
        $db = $this->preliquidacionDatabase();
        $id = $this->crear($db, ['mes' => '2026-07', 'sueldos' => [['contrato' => 1], ['contrato' => 2, 'auxilios' => false]]]);

        $this->assertSame([true, false], array_column((new PreliquidacionReader($db))->leer($id)['actual']['sueldos'], 'auxilios'));
    }

    public function test_sin_las_variables_del_anio_se_puede_ver(): void
    {
        $db = $this->preliquidacionDatabase();
        $id = $this->crear($db);
        $db->table('hum_novedadespagos_cab')->where('id', $id)->update(['vigencia' => '2030']);

        $leida = (new PreliquidacionReader($db))->leer($id);
        $this->assertSame([null, [], 3], [$leida['actual'], $leida['cambios'], count($leida['sueldos'])]);
        $this->assertStringContainsString('No existen las variables generales de 2030', $leida['sinCalcular']);
    }

    /** @param  array<string, mixed>  $cambios */
    private function crear(Connection $db, array $cambios = []): int
    {
        return $this->recorder($db)->crear($this->form($cambios), $this->auditoria());
    }

    /** @param  array<string, mixed>  $cambios */
    private function form(array $cambios = []): PreliquidacionForm
    {
        return PreliquidacionForm::fromInput(self::escrita($cambios));
    }

    private function recorder(Connection $db): PreliquidacionRecorder
    {
        return new PreliquidacionRecorder($db);
    }

    /** @return list<array{string, int, int|null, int, float, int, string}> */
    private function renglones(Connection $db, int $id): array
    {
        return $db->table('hum_novedadespagos')->where('codigo', $id)->orderBy('id')->get()
            ->map(static fn (object $fila): array => [$fila->tipo, (int) $fila->idfun, $fila->cargo_id, $fila->dias, (float) $fila->valord, $fila->dias_laborados, $fila->pse])->all();
    }
}
