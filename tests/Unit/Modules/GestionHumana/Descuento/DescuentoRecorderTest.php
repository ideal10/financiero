<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Descuento;

use DateTimeImmutable;
use Illuminate\Database\Connection;
use Modules\GestionHumana\Descuento\CargaDescuentos;
use Modules\GestionHumana\Descuento\CatalogoDescuento;
use Modules\GestionHumana\Descuento\DescuentoForm;
use Modules\GestionHumana\Descuento\DescuentoRecorder;
use Modules\GestionHumana\Descuento\InvalidDescuento;
use Modules\GestionHumana\Descuento\PlantillaDescuentosSpreadsheet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DescuentoRecorderTest extends TestCase
{
    use TablasDescuento;

    private Connection $db;

    private DescuentoRecorder $descuentos;

    protected function setUp(): void
    {
        $this->db = $this->pantallaDatabase();
        $this->descuentos = new DescuentoRecorder($this->db);
    }

    public function test_crea_con_la_persona_del_contrato_y_deja_auditoria(): void
    {
        $id = $this->descuentos->crear($this->form(['valor' => 250.5, 'cuotas' => [$this->cuota('2026-12', 100), $this->cuota('2027-01', 150.5)]]), $this->auditoria());

        $fila = $this->db->table('humretenempleados')->where('id', $id)->first();
        $this->assertSame(['10', 250.5, 2, 'S', 'H', '01', 'CSF', '03'], [$fila->empleado, $fila->deuda, $fila->ncuotas, $fila->estado, $fila->habilitado, $fila->tipopago, $fila->modo_pago, $fila->id_retencion]);
        $this->assertSame([[1, '2026-12', 100.0, 'S'], [2, '2027-01', 150.5, 'S']], $this->cuotas($id));
        $auditoria = $this->db->table('auditoria')->first();
        $this->assertSame(['crear', DescuentoRecorder::FUNCION, (string) $id], [$auditoria->accion, $auditoria->nombre_funcion, $auditoria->consecutivo]);
        $this->assertStringContainsString('150.5', $auditoria->detalle);
    }

    /**
     * @param  array<string, mixed>  $cambios
     */
    #[DataProvider('rechazados')]
    public function test_no_guarda_nada_si_algo_no_sirve(array $cambios, string $campo, string $mensaje): void
    {
        $antes = $this->db->table('humretenempleados')->count();
        try {
            $this->descuentos->crear($this->form($cambios), $this->auditoria());
            $this->fail('Se guardó.');
        } catch (InvalidDescuento $error) {
            $this->assertSame($campo, $error->campo);
            $this->assertStringContainsString($mensaje, $error->getMessage());
        }
        $this->assertSame([$antes, 0], [$this->db->table('humretenempleados')->count(), $this->db->table('auditoria')->count()]);
    }

    /** @return iterable<string, array{array<string, mixed>, string, string}> */
    public static function rechazados(): iterable
    {
        yield 'sin fecha' => [['fecha' => '2026-02-30'], 'fecha', 'fecha'];
        yield 'sin descripción' => [['descripcion' => ' '], 'descripcion', 'descripción'];
        yield 'el valor no es la suma' => [['valor' => 90], 'cuotas', 'suman $100.00 y el valor es $90.00'];
        yield 'cuota en cero' => [['valor' => 0, 'cuotas' => [['mes' => '2026-12', 'valor' => 0, 'tipo_pago' => '01']]], 'cuotas', 'mayor que cero'];
        yield 'mes que no existe' => [['cuotas' => [['mes' => '2026-13', 'valor' => 100, 'tipo_pago' => '01']]], 'cuotas', 'mes de la cuota 1'];
        yield 'sin cuotas' => [['valor' => 0, 'cuotas' => []], 'cuotas', 'cuántas cuotas'];
        yield 'variable inactiva' => [['variable' => '09'], 'variable', 'inactiva'];
        yield 'modo desconocido' => [['modo' => 'X'], 'modo', 'CSF o SSF'];
        yield 'tipo de pago desconocido' => [['cuotas' => [['mes' => '2026-12', 'valor' => 100, 'tipo_pago' => '99']]], 'cuotas', '«99»'];
        yield 'contrato que no existe' => [['contrato' => '99'], 'contrato', 'no existe'];
        yield 'retirado antes de ese mes' => [['contrato' => '3'], 'cuotas', '15/11/2026'];
        yield 'terminado sin fecha de retiro' => [['contrato' => '4'], 'contrato', 'fecha de retiro'];
        yield 'libranza que no cabe' => [['variable' => '02', 'valor' => 1_500_000, 'cuotas' => [['mes' => '2026-12', 'valor' => 1_500_000, 'tipo_pago' => '01']]], '', 'solo hay cupo'];
    }

    public function test_un_retirado_puede_tener_descuentos_hasta_el_mes_en_que_se_fue(): void
    {
        $id = $this->descuentos->crear($this->form(['contrato' => '3', 'cuotas' => [$this->cuota('2026-11', 100)]]), $this->auditoria());

        $this->assertSame('30', $this->db->table('humretenempleados')->where('id', $id)->value('empleado'));
    }

    /** De lo que manda la pantalla sobre la pagada y la que está en nómina no se cree nada. */
    public function test_al_editar_solo_cambian_las_cuotas_pendientes(): void
    {
        $cuotas = [$this->cuota('2030-01', 1, 51), $this->cuota('2030-02', 2, 52), $this->cuota('2027-01', 250, 53)];

        $this->assertTrue($this->descuentos->editar(5, $this->form(['valor' => 253, 'cuotas' => $cuotas, 'contrato' => '2', 'variable' => '02', 'descripcion' => 'OTRA']), $this->auditoria()));

        $this->assertSame([[1, '2026-10', 100.0, 'P'], [2, '2026-11', 100.0, 'S'], [3, '2027-01', 250.0, 'S']], $this->cuotas(5));
        $fila = $this->db->table('humretenempleados')->where('id', 5)->first();
        $this->assertSame([450.0, '03', 1.0, 'OTRA', '10'], [$fila->deuda, $fila->id_retencion, (float) $fila->idfuncionario, $fila->descripcion, $fila->empleado]);
        $this->assertStringContainsString('300.00 → 450.00', (string) $this->db->table('auditoria')->value('detalle'));
    }

    public function test_sin_cambios_no_escribe_y_con_otras_cuotas_no_guarda(): void
    {
        $iguales = ['fecha' => '2026-10-05', 'descripcion' => 'DESCUENTO SINDICATO', 'valor' => 300, 'cuotas' => [$this->cuota('2026-10', 100, 51), $this->cuota('2026-11', 100, 52), $this->cuota('2026-12', 100, 53)]];
        $this->assertFalse($this->descuentos->editar(5, $this->form($iguales), $this->auditoria()));
        $this->assertSame(0, $this->db->table('auditoria')->count());

        $this->expectExceptionMessage('Recargue la página');
        $this->descuentos->editar(5, $this->form(['valor' => 200, 'cuotas' => array_slice($iguales['cuotas'], 0, 2)]), $this->auditoria());
    }

    public function test_inactiva_y_vuelve_a_activar(): void
    {
        $this->descuentos->cambiarEstado(5, false, $this->auditoria());
        $this->assertSame('N', $this->db->table('humretenempleados')->where('id', 5)->value('estado'));
        $this->descuentos->cambiarEstado(5, true, $this->auditoria());
        // Quedó pagado con su cuota sin pagar.
        $this->descuentos->cambiarEstado(7, true, $this->auditoria());

        $this->assertSame(['S', 'S'], $this->db->table('humretenempleados')->whereIn('id', [5, 7])->pluck('estado')->all());
        $this->assertStringContainsString('S → N', (string) $this->db->table('auditoria')->orderBy('id')->value('detalle'));
        $this->expectExceptionMessage('ya estaba activo');
        $this->descuentos->cambiarEstado(7, true, $this->auditoria());
    }

    public function test_uno_pagado_no_se_inactiva(): void
    {
        $this->expectExceptionMessage('ya está pagado');
        $this->descuentos->cambiarEstado(7, false, $this->auditoria());
    }

    public function test_la_ultima_cuota_lleva_lo_que_falta_por_el_redondeo(): void
    {
        $form = DescuentoForm::enCuotas('2026-11-30', 1, 'CSF', '03', 'X', 100, 3, '01');

        $this->assertSame([33.0, 33.0, 34.0], array_column($form->cuotas, 'valor'));
        $this->assertSame(['2026-11', '2026-12', '2027-01'], array_column($form->cuotas, 'mes'));
    }

    /** En la plantilla con su hoja de códigos. Excel deja "03" en 3; la fila vacía no cuenta. */
    public function test_la_carga_guarda_las_filas_que_sirven_y_dice_por_que_las_otras_no(): void
    {
        $hoy = new DateTimeImmutable('2026-12-31');
        $libro = (new PlantillaDescuentosSpreadsheet((new CatalogoDescuento($this->db))->listas($hoy)))->build();
        $this->assertSame(['3', 'EVA GIL'], [$libro->getSheet(1)->getCell('A2')->getValue(), $libro->getSheet(1)->getCell('B2')->getValue()]);
        $libro->getSheet(0)->fromArray([
            [1, 100, 3, 'csf', 3, 1, 'sindicato'],
            [],
            [2, 50, '', 'CSF', '03', '01', 'X'],
            [99, 50, 1, 'CSF', '03', '01', 'X'],
            ['uno', 50, 1, 'CSF', '03', '01', 'X'],
        ], null, 'A4');

        $carga = (new CargaDescuentos($this->db))->cargar($libro, $hoy, $this->auditoria());

        $this->assertSame(1, $carga['guardados']);
        $this->assertSame([[6, 'Falta: cuotas.'], [7, 'El contrato 99 no existe.'], [8, 'No es un número: contrato «uno».']], array_map(static fn (array $fila): array => [$fila['fila'], $fila['motivo']], $carga['rechazados']));
        $fila = $this->db->table('humretenempleados')->orderByDesc('id')->first();
        $this->assertSame(['SINDICATO', '03', 100.0], [$fila->descripcion, $fila->id_retencion, $fila->deuda]);
        $this->assertSame([[1, '2026-12', 33.0, 'S'], [2, '2027-01', 33.0, 'S'], [3, '2027-02', 34.0, 'S']], $this->cuotas((int) $fila->id));
    }

    public function test_un_archivo_vacio_se_dice(): void
    {
        $this->expectExceptionMessage('no tiene descuentos');
        (new CargaDescuentos($this->db))->cargar((new PlantillaDescuentosSpreadsheet((new CatalogoDescuento($this->db))->listas(new DateTimeImmutable('2026-12-31'))))->build(), new DateTimeImmutable('2026-12-31'), $this->auditoria());
    }

    /** @param  array<string, mixed>  $cambios */
    private function form(array $cambios = []): DescuentoForm
    {
        return DescuentoForm::fromInput($cambios + ['fecha' => '2026-12-31', 'contrato' => '1', 'modo' => 'CSF', 'variable' => '03', 'descripcion' => 'SINDICATO', 'valor' => 100, 'cuotas' => [$this->cuota('2026-12', 100)]]);
    }

    /** @return array{id: int, mes: string, valor: float, tipo_pago: string} */
    private function cuota(string $mes, float $valor, int $id = 0): array
    {
        return ['id' => $id, 'mes' => $mes, 'valor' => $valor, 'tipo_pago' => '01'];
    }

    /** @return list<array{int, string, float, string}> */
    private function cuotas(int $id): array
    {
        return array_values($this->db->table('humretenempleados_det')->where('cab_id', $id)->orderBy('cuota')->get()->map(static fn (object $cuota): array => [(int) $cuota->cuota, $cuota->mes, (float) $cuota->valor, $cuota->estado])->all());
    }
}
