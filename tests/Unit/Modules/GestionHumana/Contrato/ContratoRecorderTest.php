<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Contrato;

use Illuminate\Database\Connection;
use Modules\GestionHumana\Contrato\ContratoForm;
use Modules\GestionHumana\Contrato\ContratoReader;
use Modules\GestionHumana\Contrato\ContratoRecorder;
use Modules\GestionHumana\Contrato\InvalidContrato;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ContratoRecorderTest extends TestCase
{
    use TablasContrato;

    private Connection $db;

    protected function setUp(): void
    {
        $this->db = $this->contratoDatabase();
    }

    public function test_crea_el_contrato_con_todo_lo_suyo(): void
    {
        $id = $this->crear([], 'firmado.pdf');

        $this->assertSame(['10', 'ACTIVO', 'empleado_publico', 1, '0000-00-00 00:00:00'], array_values((array) $this->db->table('hum_contratos')->where('id', $id)->first(['tercero', 'estado', 'tipo_vinculacion', 'cargo_id', 'fecha_final'])));
        $this->assertSame([1, 1, 1], [$this->cuantos('hum_contratos_ptto'), $this->cuantos('hum_contratos_ptto_pagos'), $this->cuantos('hum_contratos_seguridad')]);
        $this->assertSame(['CONTRATO', $id, 'firmado.pdf'], array_values((array) $this->db->table('hum_contratos_anexos')->first(['tipo', 'documento_id', 'ruta'])));
        $auditoria = $this->ultimaAuditoria();
        $this->assertSame(['crear', 'Contratos laborales', (string) $id], [$auditoria['accion'], $auditoria['nombre_funcion'], $auditoria['consecutivo']]);
        $this->assertContains('Tercero|10', $auditoria['cabecera']);
        $this->assertContains('Contrato firmado|firmado.pdf', $auditoria['cabecera']);
    }

    public function test_se_puede_volver_a_contratar_si_el_anterior_termino(): void
    {
        $primero = $this->crear();
        try {
            $this->crear();
            $this->fail('Ya tiene uno vigente en ese cargo.');
        } catch (InvalidContrato $error) {
            $this->assertStringContainsString("contrato $primero", $error->getMessage());
        }
        $this->db->table('hum_contratos')->where('id', $primero)->update(['estado' => 'TERMINADO']);

        $this->assertSame($primero + 1, $this->crear());
        $this->assertSame(2, $this->cuantos('hum_contratos'));
    }

    public function test_solo_agrega_renglones_de_lo_que_cambio(): void
    {
        $id = $this->crear();

        $this->assertFalse($this->editar($id), 'Sin cambios no escribe nada.');
        $this->assertSame([1, 1, 1, 1], [$this->cuantos('hum_contratos_ptto'), $this->cuantos('hum_contratos_ptto_pagos'), $this->cuantos('hum_contratos_seguridad'), $this->cuantos('auditoria')]);

        $this->db->table('hum_contratos_seguridad')->update(['tercero_arl' => '0']);
        $this->assertFalse($this->editar($id), 'Una entidad en 0 es lo mismo que ninguna.');
        $this->db->table('hum_contratos_seguridad')->update(['tercero_arl' => '']);

        $this->assertTrue($this->editar($id, ['salud' => 0, 'cuenta' => '222']));
        $this->assertSame([1, 2], [$this->cuantos('hum_contratos_ptto'), $this->cuantos('hum_contratos_seguridad')]);
        $this->assertSame(['Tercero|10', 'Cuenta bancaria|111 → 222', 'Salud del empleado|4.00 → 0.00'], $this->ultimaAuditoria()['cabecera']);
    }

    public function test_al_repartir_la_forma_de_pago_la_anterior_queda_inactiva(): void
    {
        $id = $this->crear();
        $this->editar($id, ['forma_pago' => [['unidad' => '16', 'seccion' => '01', 'centro' => '01', 'porcentaje' => 60], ['unidad' => '18', 'seccion' => '02', 'centro' => '02', 'porcentaje' => 40]]]);

        $this->assertSame(['N', 'S', 'S'], $this->db->table('hum_contratos_ptto_pagos')->orderBy('id')->pluck('estado')->all());
        $this->assertCount(3, $this->ultimaAuditoria()['lineas']);
    }

    public function test_uno_renovado_se_corrige_en_su_ultima_renovacion(): void
    {
        $id = $this->crear([], 'inicial.pdf');
        $this->renovar($id, '2026-06-01');
        $ultima = $this->renovar($id, '2026-09-01');

        $this->editar($id, ['periodo' => 2, 'fecha_ingreso' => '2026-09-15', 'cuenta' => '222'], 'renovado.pdf');

        $this->assertSame([1, '2026-02-01 00:00:00', '222'], array_values((array) $this->db->table('hum_contratos')->where('id', $id)->first(['periodo', 'fecha_inicial', 'cuenta'])));
        $this->assertSame([[1, '2026-06-01 00:00:00', '111'], [2, '2026-09-15 00:00:00', '222']], $this->db->table('hum_contratos_renovacion')->orderBy('id')->get(['periodo', 'fecha_inicial', 'cuenta'])->map(static fn (object $fila): array => array_values((array) $fila))->all());
        // Cada firmado es del suyo, aunque los números coincidan.
        $this->assertSame(['CONTRATO' => 'inicial.pdf', 'RENOVADO' => 'renovado.pdf'], $this->db->table('hum_contratos_anexos')->pluck('ruta', 'tipo')->all());
        $contrato = (new ContratoReader($this->db))->leer($id, 2026);
        $this->assertSame([true, '2026-02-01', '2026-09-15', 'renovado.pdf'], [$contrato['renovado'], $contrato['ingreso'], $contrato['form']['fecha_ingreso'], $contrato['anexo']]);
        $this->assertSame($ultima, $this->db->table('hum_contratos_anexos')->where('tipo', 'RENOVADO')->value('documento_id'));
    }

    public function test_por_definir_se_puede_editar_y_conserva_el_tipo_y_la_terminacion(): void
    {
        $id = $this->crear();
        $this->db->table('hum_contratos')->where('id', $id)->update(['tipo_vinculacion' => '', 'tipo' => 2, 'fecha_final' => '2026-12-31']);

        $this->editar($id, ['tipo_vinculacion' => '', 'periodo' => 2]);

        $this->assertSame([2, 2, '2026-12-31 00:00:00'], array_values((array) $this->db->table('hum_contratos')->where('id', $id)->first(['periodo', 'tipo', 'fecha_final'])));
    }

    public function test_lo_guardado_que_quedo_inactivo_no_impide_otra_correccion(): void
    {
        $id = $this->crear();
        $this->db->table('teso_cuentas_terceros')->delete();
        $this->db->table('terceros')->update(['estado' => 'N']);

        $this->assertTrue($this->editar($id, ['salud' => 0]));
        $this->expectExceptionMessage('La cuenta bancaria no es de esta persona');
        $this->editar($id, ['cuenta' => '222']);
    }

    public function test_uno_terminado_no_se_edita_pero_si_se_clasifica(): void
    {
        $id = $this->crear();
        $this->db->table('hum_contratos')->where('id', $id)->update(['estado' => 'TERMINADO', 'tipo_vinculacion' => '']);

        (new ContratoRecorder($this->db))->clasificar($id, 'empleado_publico', self::auditoria());
        $this->assertContains('Tipo de vinculación|Por definir → Empleado público', $this->ultimaAuditoria()['cabecera']);

        $this->expectExceptionMessage('El contrato está terminado');
        $this->editar($id, ['salud' => 0]);
    }

    public function test_la_persona_y_el_cargo_no_se_cambian(): void
    {
        $id = $this->crear();

        $this->expectExceptionMessage('La persona y el cargo de un contrato no se cambian aquí.');
        $this->editar($id, ['cargo' => '2']);
    }

    /** @param  array<string, mixed>  $cambios */
    #[DataProvider('noExiste')]
    public function test_no_guarda_nada_si_algo_no_sirve(array $cambios, string $campo): void
    {
        try {
            $this->crear($cambios);
            $this->fail('Debió rechazarlo.');
        } catch (InvalidContrato $error) {
            $this->assertSame($campo, $error->campo);
        }
        foreach (['hum_contratos', 'hum_contratos_ptto', 'hum_contratos_seguridad', 'auditoria'] as $tabla) {
            $this->assertSame(0, $this->cuantos($tabla), $tabla);
        }
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function noExiste(): iterable
    {
        yield 'por definir al crear' => [['tipo_vinculacion' => ''], 'tipo_vinculacion'];
        yield 'oficial sin tipo de contrato' => [['tipo_vinculacion' => 'trabajador_oficial', 'documento' => self::documento()], 'tipo'];
        yield 'fijo sin terminación' => [['tipo_vinculacion' => 'trabajador_oficial', 'tipo' => 2, 'documento' => self::documento()], 'fecha_terminacion'];
        yield 'persona inactiva' => [['tercero' => '50'], 'tercero'];
        yield 'cargo' => [['cargo' => '9'], 'cargo'];
        yield 'periodo' => [['periodo' => 9], 'periodo'];
        yield 'cuenta de otra persona' => [['cuenta' => '333'], 'cuenta'];
        yield 'centro de costo de otra sección' => [['centro' => '02'], 'unidad'];
        yield 'forma de pago de otra sección' => [['forma_pago' => [['unidad' => '16', 'seccion' => '02', 'centro' => '02', 'porcentaje' => 100]]], 'forma_pago'];
        yield 'proyecto' => [['ptto_salario' => 'I', 'proyecto' => ['id' => 33, 'indicador' => '99'], 'fuente' => '1.2'], 'proyecto'];
        yield 'EPS' => [['eps' => '901'], 'eps'];
        yield 'riesgo' => [['riesgo' => 8], 'riesgo'];
    }

    public function test_si_falla_a_la_mitad_no_queda_un_contrato_incompleto(): void
    {
        $this->db->statement('DROP TABLE hum_contratos_seguridad');
        try {
            $this->crear();
            $this->fail('Falta una tabla.');
        } catch (\Illuminate\Database\QueryException) {
            $this->assertSame([0, 0], [$this->cuantos('hum_contratos'), $this->cuantos('hum_contratos_ptto')]);
        }
    }

    /** @param  array<string, mixed>  $cambios */
    private function crear(array $cambios = [], string $anexo = ''): int
    {
        return (new ContratoRecorder($this->db))->crear(ContratoForm::fromInput(self::entrada($cambios)), $anexo, self::auditoria());
    }

    /** @param  array<string, mixed>  $cambios */
    private function editar(int $id, array $cambios = [], string $anexo = ''): bool
    {
        return (new ContratoRecorder($this->db))->editar($id, ContratoForm::fromInput(self::entrada($cambios)), $anexo, self::auditoria());
    }

    /** @return int  el número de la novedad, con el que se guarda su firmado */
    private function renovar(int $id, string $desde): int
    {
        $this->db->table('hum_contratos')->where('id', $id)->update(['estado' => 'RENOVADO']);
        $novedad = (int) $this->db->table('hum_contratos_novedades')->insertGetId(['contrato_id' => $id, 'tipo' => 1]);
        $contrato = (array) $this->db->table('hum_contratos')->where('id', $id)->first(['tercero', 'tipo', 'periodo', 'fecha_final', 'banco', 'cuenta', 'cargo_id', 'jornada', 'contrato']);
        $this->db->table('hum_contratos_renovacion')->insert(['novedad_id' => $novedad, 'fecha_inicial' => $desde] + $contrato);

        return $novedad;
    }

    private function cuantos(string $tabla): int
    {
        return $this->db->table($tabla)->count();
    }

    /** @return array{accion: string, nombre_funcion: string, consecutivo: string, cabecera: list<string>, lineas: list<string>} */
    private function ultimaAuditoria(): array
    {
        $fila = (array) $this->db->table('auditoria')->orderByDesc('id')->first(['accion', 'nombre_funcion', 'consecutivo', 'detalle']);
        $detalle = json_decode($fila['detalle'], true);

        return $fila + ['cabecera' => $detalle['cabecera'], 'lineas' => $detalle['detalle']['contenido']];
    }
}
