<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Novedad;

use Illuminate\Database\Connection;
use Modules\GestionHumana\Novedad\CalculoNovedad;
use Modules\GestionHumana\Novedad\ClaseNovedad;
use Modules\GestionHumana\Novedad\InvalidNovedad;
use Modules\GestionHumana\Novedad\NovedadForm;
use Modules\GestionHumana\Novedad\NovedadReader;
use Modules\GestionHumana\Novedad\NovedadRecorder;
use Modules\GestionHumana\Novedad\ResultadoNovedad;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NovedadRecorderTest extends TestCase
{
    use TablasNovedad;

    private const array LA_5 = ['contrato' => '1', 'desde' => '2026-12-14', 'hasta' => '2027-01-05', 'num_resolucion' => '101'];

    private Connection $db;

    protected function setUp(): void
    {
        $this->db = $this->novedadesDatabase();
    }

    public function test_crea_con_la_persona_y_el_salario_del_contrato_y_deja_auditoria(): void
    {
        $id = $this->crear(['lineas' => [$this->linea('2026-08', 20, 100_000)], 'salario' => 1]);

        $fila = $this->db->table('hum_vacaciones')->where('num_vaca', $id)->first();
        $this->assertSame(['20', 2.0, 3_000_000.0, 20, 2_000_000.0, 'Agosto', 'S', 'N', 'S', 'S', '2026', '2026-12-29'], [$fila->doc_funcionario, (float) $fila->cod_fun, $fila->salario, $fila->dias_total, $fila->valor_total, $fila->meses, $fila->paga_ibc, $fila->paga_arl, $fila->paga_para, $fila->estado, $fila->vigencia, $fila->fecha]);
        $this->assertSame([['2026', '8', 20, 2_000_000.0]], $this->meses($id));
        $auditoria = $this->db->table('auditoria')->first();
        $this->assertSame(['crear', 'Novedad de vacaciones', (string) $id], [$auditoria->accion, $auditoria->nombre_funcion, $auditoria->consecutivo]);
        $this->assertStringContainsString('2,000,000.00', $auditoria->detalle);
    }

    public function test_el_salario_es_el_del_cargo_que_tenia_al_empezar(): void
    {
        $de = fn (string $desde, string $hasta): ResultadoNovedad => $this->calculo(['contrato' => '1', 'desde' => $desde, 'hasta' => $hasta]);

        $this->assertSame([3_000_000.0, 6_000_000.0, 2_700_000.0], [$de('2026-05-04', '2026-05-22')->salario, $de('2026-06-16', '2026-07-03')->salario, $de('2025-05-04', '2025-05-22')->salario]);
        $this->assertSame([], $de('2026-05-04', '2026-05-22')->avisos);
        $this->assertStringContainsString('cambió de cargo el 16/06/2026', implode(' ', $de('2026-06-10', '2026-06-20')->avisos));
    }

    /** @param  array<string, mixed>  $cambios */
    #[DataProvider('rechazadas')]
    public function test_no_guarda_nada_si_algo_no_sirve(array $cambios, string $campo, string $mensaje): void
    {
        try {
            $this->crear($cambios);
            $this->fail('Se guardó.');
        } catch (InvalidNovedad $error) {
            $this->assertSame($campo, $error->campo);
            $this->assertStringContainsString($mensaje, $error->getMessage());
        }
        $this->assertSame([2, 3, 0], [$this->db->table('hum_vacaciones')->count(), $this->db->table('hum_vacaciones_det')->count(), $this->db->table('auditoria')->count()]);
    }

    /** @return iterable<string, array{array<string, mixed>, string, string}> */
    public static function rechazadas(): iterable
    {
        yield 'sin contrato' => [['contrato' => ''], 'contrato', 'contrato'];
        yield 'contrato que no existe' => [['contrato' => '99'], 'contrato', 'no existe'];
        yield 'fecha que no existe' => [['desde' => '2026-02-30'], 'desde', 'fecha inicial'];
        yield 'al revés' => [['hasta' => '2026-08-01'], 'hasta', 'anterior a la inicial'];
        yield 'un año mal escrito' => [['hasta' => '2036-08-31'], 'hasta', 'dos años'];
        yield 'otra modalidad' => [['tipo' => 'x'], 'tipo', 'disfrutadas o compensadas'];
        yield 'antes de ingresar' => [['desde' => '2023-08-10', 'hasta' => '2023-08-12'], 'desde', 'empezó el 02/01/2024'];
        yield 'después del retiro' => [['contrato' => '3', 'desde' => '2026-11-10', 'hasta' => '2026-11-16'], 'hasta', '15/11/2026'];
        yield 'terminado sin fecha de retiro' => [['contrato' => '4'], 'contrato', 'fecha de retiro'];
        yield 'se cruza con otras' => [['contrato' => '1', 'desde' => '2027-01-05', 'hasta' => '2027-01-20'], 'desde', 'Las vacaciones 5 de esta persona ya tienen esos días'];
        yield 'otro mes' => [['lineas' => [['periodo' => '2026-09', 'porcentaje' => 100, 'dias' => 21, 'valor_dia' => 1]]], 'lineas', 'Recargue'];
        yield 'sin meses' => [['lineas' => []], 'lineas', 'Recargue'];
        yield 'más de 30 días' => [['lineas' => [['periodo' => '2026-08', 'porcentaje' => 100, 'dias' => 31, 'valor_dia' => 1]]], 'lineas', 'Agosto de 2026 tiene 31 días'];
        yield 'días negativos' => [['lineas' => [['periodo' => '2026-08', 'porcentaje' => 100, 'dias' => -1, 'valor_dia' => 1]]], 'lineas', 'sin negativos'];
    }

    public function test_un_retirado_puede_tenerlas_hasta_el_dia_en_que_se_fue(): void
    {
        $id = $this->crear(['contrato' => '3', 'desde' => '2026-11-10', 'hasta' => '2026-11-15', 'lineas' => [$this->linea('2026-11', 6, 100_000)]]);

        $this->assertSame('30', $this->db->table('hum_vacaciones')->where('num_vaca', $id)->value('doc_funcionario'));
    }

    /** Los días son los que habría descansado: pueden cruzarse con otras y pasar del retiro. */
    public function test_las_compensadas_no_guardan_meses(): void
    {
        $id = $this->crear(['contrato' => '3', 'desde' => '2026-11-10', 'hasta' => '2026-12-01', 'tipo' => 'compensadas', 'lineas' => []]);
        $this->crear(['contrato' => '1', 'desde' => '2026-12-14', 'hasta' => '2027-01-05', 'tipo' => 'compensadas', 'lineas' => []]);

        $fila = $this->db->table('hum_vacaciones')->where('num_vaca', $id)->first();
        $this->assertSame([22, 0.0, '', 'compensadas'], [$fila->dias_total, $fila->valor_total, $fila->meses, $fila->modalidad]);
        $this->assertSame([], $this->meses($id));
    }

    public function test_una_incapacidad_avisa_lo_que_hay_que_saber(): void
    {
        $larga = $this->calculo(['contrato' => '1', 'desde' => '2026-07-10', 'hasta' => '2027-01-20', 'tipo' => 'LM'], ClaseNovedad::Incapacidad);
        $avisos = implode(' ', $larga->avisos);
        $this->assertStringContainsString('Son 195 días del calendario y 191 días de sueldo', $avisos);
        $this->assertStringContainsString('Las vacaciones 5 tienen días en estas fechas', $avisos);

        $primera = $this->crear(['desde' => '2026-02-02', 'hasta' => '2026-02-03', 'tipo' => 'EG', 'cod_inca_n' => 'z370', 'lineas' => [$this->linea('2026-02', 2, 100_000)]], ClaseNovedad::Incapacidad);
        $this->assertSame(['Z370', 'EG'], [$this->db->table('hum_incapacidades')->value('cod_inca_n'), $this->db->table('hum_incapacidades_det')->value('tipo_inca')]);
        $prorroga = $this->calculo(['desde' => '2026-02-04', 'hasta' => '2026-02-05', 'tipo' => 'EG'], ClaseNovedad::Incapacidad);
        $this->assertStringContainsString("Es prórroga de la incapacidad $primera: la cuenta sigue desde el día 3.", implode(' ', $prorroga->avisos));
        $this->assertSame([66.67, 66_667.0], [$prorroga->lineas[0]->porcentaje, $prorroga->lineas[0]->valorDia]);
    }

    public function test_sin_las_variables_del_anio_dice_cual_falta(): void
    {
        $this->expectExceptionObject(new InvalidNovedad('No existen las variables generales de 2027. Créelas en Parametrización > Nómina > Variables generales.', 'desde'));

        $this->calculo(['desde' => '2027-02-04', 'hasta' => '2027-02-10', 'tipo' => 'EG'], ClaseNovedad::Incapacidad);
    }

    /** Diciembre está en la liquidación 90; la 92, de enero, se anuló. */
    public function test_un_mes_liquidado_no_se_cambia_y_los_demas_si(): void
    {
        $largas = ['hasta' => '2027-01-08'] + self::LA_5;
        $this->assertSame([['2026-12', 17], ['2027-01', 8]], array_map(static fn ($linea): array => [$linea->periodo(), $linea->dias], $this->calculo($largas, guardada: 5)->lineas));
        $this->assertTrue($this->editar(5, $largas + ['lineas' => [$this->linea('2026-12', 17, 200_000), $this->linea('2027-01', 8, 200_000)]]));

        $this->assertSame([['2026', '12', 17, 3_400_000.0], ['2027', '1', 8, 1_600_000.0]], $this->meses(5));
        $this->assertSame([25, 'Diciembre - Enero'], [$this->db->table('hum_vacaciones')->where('num_vaca', 5)->value('dias_total'), $this->db->table('hum_vacaciones')->where('num_vaca', 5)->value('meses')]);
        $this->assertStringContainsString('2027-01-05 → 2027-01-08', (string) $this->db->table('auditoria')->value('detalle'));
    }

    /** @param  array<string, mixed>  $cambios */
    #[DataProvider('liquidadas')]
    public function test_lo_que_ya_esta_en_una_nomina_dice_en_cual(array $cambios): void
    {
        $this->expectException(InvalidNovedad::class);
        $this->expectExceptionMessage('Diciembre de 2026 ya está en la liquidación 90');

        $this->editar(5, $cambios + self::LA_5 + ['lineas' => [$this->linea('2026-12', 17, 200_000), $this->linea('2027-01', 5, 200_000)]]);
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function liquidadas(): iterable
    {
        $enero = ['periodo' => '2027-01', 'porcentaje' => 100, 'dias' => 5, 'valor_dia' => 200_000];
        yield 'empieza otro día' => [['desde' => '2026-12-15']];
        yield 'termina antes' => [['hasta' => '2026-12-20', 'lineas' => []]];
        yield 'otra modalidad' => [['tipo' => 'compensadas', 'lineas' => []]];
        yield 'otros días' => [['lineas' => [['periodo' => '2026-12', 'porcentaje' => 100, 'dias' => 16, 'valor_dia' => 200_000], $enero]]];
        yield 'otro valor' => [['lineas' => [['periodo' => '2026-12', 'porcentaje' => 100, 'dias' => 17, 'valor_dia' => 1], $enero]]];
        yield 'otros aportes' => [['riesgos' => true]];
    }

    public function test_la_resolucion_se_puede_cambiar_y_sin_cambios_no_escribe(): void
    {
        $lineas = ['lineas' => [$this->linea('2026-12', 17, 200_000), $this->linea('2027-01', 5, 200_000)]];
        $this->assertFalse($this->editar(5, self::LA_5 + $lineas));
        $this->assertSame(0, $this->db->table('auditoria')->count());

        $this->assertTrue($this->editar(5, ['num_resolucion' => '102'] + self::LA_5 + $lineas));
        $this->assertSame('102', $this->db->table('hum_vacaciones')->where('num_vaca', 5)->value('num_resolucion'));
    }

    /** La liquidación 91 descontó 2 y hay 3: se puede dejar igual. */
    public function test_si_la_nomina_desconto_otros_dias_se_puede_corregir(): void
    {
        $la6 = ['contrato' => '2', 'desde' => '2026-05-29', 'hasta' => '2026-05-31', 'num_resolucion' => ''];

        $this->assertTrue($this->editar(6, $la6 + ['lineas' => [$this->linea('2026-05', 2, 100_000)]]));
        $this->expectExceptionMessage('Mayo de 2026 ya está en la liquidación 91');
        $this->editar(6, $la6 + ['lineas' => [$this->linea('2026-05', 3, 100_000)]]);
    }

    /** Las de 2025 guardaron un número de contrato que hoy es de otra persona. */
    public function test_con_un_contrato_que_hoy_es_de_otro_no_cambian_las_fechas(): void
    {
        $this->db->table('hum_vacaciones')->where('num_vaca', 5)->update(['doc_funcionario' => '99']);
        $lineas = ['lineas' => [$this->linea('2026-12', 16, 200_000), $this->linea('2027-01', 5, 200_000)]];

        $leida = (new NovedadReader($this->db, ClaseNovedad::Vacacion))->leer(5);
        $this->assertSame([true, false, []], [$leida['contratoAjeno'], $leida['fijo'], $leida['nominas']]);
        $this->assertTrue($this->editar(5, self::LA_5 + $lineas));
        $this->assertSame('99', $this->db->table('hum_vacaciones_det')->where('num_vaca', 5)->value('doc_funcionario'));

        $this->expectExceptionMessage('El contrato 1 hoy es de otra persona');
        $this->editar(5, ['hasta' => '2027-01-08'] + self::LA_5 + $lineas);
    }

    public function test_inactiva_y_vuelve_a_activar_si_no_se_cruza(): void
    {
        $this->recorder()->cambiarEstado(6, false, $this->auditoria());
        $this->assertStringContainsString('S → N', (string) $this->db->table('auditoria')->value('detalle'));
        $otra = $this->crear(['desde' => '2026-05-30', 'hasta' => '2026-05-30', 'lineas' => [$this->linea('2026-05', 1, 100_000)]]);

        try {
            $this->recorder()->cambiarEstado(6, true, $this->auditoria());
            $this->fail('Se activó.');
        } catch (InvalidNovedad $error) {
            $this->assertStringContainsString("Las vacaciones $otra", $error->getMessage());
        }
        $this->recorder()->cambiarEstado($otra, false, $this->auditoria());
        $this->recorder()->cambiarEstado(6, true, $this->auditoria());
        $this->assertSame('S', $this->db->table('hum_vacaciones')->where('num_vaca', 6)->value('estado'));

        $this->expectExceptionMessage('Diciembre de 2026 ya está en la liquidación 90');
        $this->recorder()->cambiarEstado(5, false, $this->auditoria());
    }

    private function recorder(ClaseNovedad $clase = ClaseNovedad::Vacacion): NovedadRecorder
    {
        return new NovedadRecorder($this->db, $clase);
    }

    /** @param  array<string, mixed>  $cambios */
    private function crear(array $cambios, ClaseNovedad $clase = ClaseNovedad::Vacacion): int
    {
        return $this->recorder($clase)->crear(NovedadForm::fromInput($clase, $this->entrada($cambios)), $this->auditoria());
    }

    /** @param  array<string, mixed>  $cambios */
    private function editar(int $id, array $cambios): bool
    {
        return $this->recorder()->editar($id, NovedadForm::fromInput(ClaseNovedad::Vacacion, $this->entrada($cambios)), $this->auditoria());
    }

    /** @param  array<string, mixed>  $cambios */
    private function calculo(array $cambios, ClaseNovedad $clase = ClaseNovedad::Vacacion, int $guardada = 0): ResultadoNovedad
    {
        return (new CalculoNovedad($this->db))->de(NovedadForm::fromInput($clase, $this->entrada($cambios)), (new NovedadReader($this->db, $clase))->guardada($guardada));
    }

    /** @return list<array{string, string, int, float}> */
    private function meses(int $id): array
    {
        return array_values($this->db->table('hum_vacaciones_det')->where('num_vaca', $id)->orderBy('id_det')->get()->map(static fn (object $mes): array => [$mes->vigencia, $mes->mes, $mes->dias_vaca, $mes->valor_total])->all());
    }
}
