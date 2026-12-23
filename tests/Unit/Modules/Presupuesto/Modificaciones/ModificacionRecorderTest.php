<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Modificaciones;

use App\Audit\AuditContext;
use Illuminate\Database\Connection;
use Modules\Presupuesto\Modificaciones\ActoModificacionQuery;
use Modules\Presupuesto\Modificaciones\InvalidModificacion;
use Modules\Presupuesto\Modificaciones\JustificacionFuentesRepository;
use Modules\Presupuesto\Modificaciones\ModificacionDetalleQuery;
use Modules\Presupuesto\Modificaciones\ModificacionRecorder;
use Modules\Presupuesto\Modificaciones\NuevaModificacion;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use Modules\Presupuesto\Modificaciones\TipoModificacion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ModificacionRecorderTest extends TestCase
{
    use ModificacionDatabase;

    private const string FUNCION = 'Modificacion a la programacion presupuestal';

    private static function auditoria(): AuditContext
    {
        return new AuditContext(5, 77, 3, '10.0.0.1', '2026-12-20 10:00:00');
    }

    /**
     * @param  array<string, string>  $cambios
     * @return array<string, string>
     */
    private static function linea(string $tipo, string $valor, array $cambios = []): array
    {
        return [
            'seccion' => '16', 'tipo' => $tipo, 'tipo_gasto' => $tipo === 'I' ? '' : '1', 'dependencia' => '16', 'vigencia_gasto' => '1',
            'medio_pago' => 'CSF', 'cuenta' => $tipo === 'I' ? '1.1.01' : '2.1.1.01', 'fuente' => '1.2.1', 'bpin' => '', 'indicador' => '',
            'meta' => '', 'valor' => $valor, ...$cambios,
        ];
    }

    /**
     * @param  list<array<string, string>>  $detalle
     */
    private function guardar(int $tipo, int $acto, array $detalle, bool $finalizar = false, ?int $actoPlaneacion = null, string $justificacion = ''): void
    {
        (new ModificacionRecorder($this->db, $this->secciones(), $this->catalogo()))->guardar(
            NuevaModificacion::fromInput(['modificacion' => (string) $tipo, 'acto_id' => (string) $acto, 'acto_planeacion_id' => $actoPlaneacion === null ? null : (string) $actoPlaneacion, 'finalizar' => $finalizar ? '1' : '0', 'justificacion_fuentes' => $justificacion, 'detalle' => $detalle]),
            '2026',
            self::auditoria(),
            self::FUNCION,
        );
    }

    private function mensaje(callable $accion): InvalidModificacion
    {
        try {
            $accion();
        } catch (InvalidModificacion $e) {
            return $e;
        }
        $this->fail('Se esperaba InvalidModificacion.');
    }

    public function test_crea_una_adicion_en_cada_seccion_y_audita_lo_guardado(): void
    {
        $this->modificacionDatabase();
        $otra = $this->otraSeccion();
        $acto = $this->acto(4, ['valoradicion' => 300]);

        $this->guardar(1, $acto, [
            self::linea('I', '300'),
            self::linea('G', '200'),
            self::linea('G', '100', ['seccion' => '21', 'dependencia' => '02']),
        ]);

        $propias = $this->db->table('ccpet_adiciones')->orderBy('id_adicion')->get();
        $this->assertCount(2, $propias);
        $this->assertSame(['I', 'Ingresos', '1.1.01', 'IN', '', '2026-03-10', '2026', 'S'], [
            $propias[0]->tipo_cuenta, $propias[0]->tipo_gasto, $propias[0]->cuenta, $propias[0]->origen, $propias[0]->clasificador,
            $propias[0]->fecha, $propias[0]->vigencia, $propias[0]->estado,
        ]);
        $this->assertSame(['G', 'Funcionamiento', '16'], [$propias[1]->tipo_cuenta, $propias[1]->tipo_gasto, $propias[1]->seccion_presupuestal]);
        $deLaOtra = $otra->table('ccpet_adiciones')->get();
        $this->assertCount(1, $deLaOtra);
        $this->assertSame(['02', 100.0], [$deLaOtra[0]->seccion_presupuestal, (float) $deLaOtra[0]->valor]);

        $auditoria = $this->db->table('auditoria')->first();
        $this->assertSame(['crear', '4', self::FUNCION, 5, 77, 3], [$auditoria->accion, $auditoria->consecutivo, $auditoria->nombre_funcion, (int) $auditoria->modulo_id, (int) $auditoria->opcion_id, (int) $auditoria->usuario_id]);
        $this->assertStringContainsString('Tipo de modificacion|Adición', $auditoria->detalle);
        $this->assertStringContainsString('2.1.1.01-Sueldo basico', $auditoria->detalle);
        $this->assertSame('S', $this->db->table('ccpetacuerdos')->value('estado'));
    }

    public function test_editar_reemplaza_las_lineas_y_audita_solo_los_cambios(): void
    {
        $this->modificacionDatabase();
        $acto = $this->acto(4, ['valoradicion' => 300]);
        $this->guardar(1, $acto, [self::linea('I', '300'), self::linea('G', '300')]);

        $this->guardar(1, $acto, [self::linea('I', '300'), self::linea('G', '250'), self::linea('G', '50', ['cuenta' => '2.1.2.02'])], finalizar: true);

        $this->assertSame([300.0, 250.0, 50.0], $this->db->table('ccpet_adiciones')->orderBy('id_adicion')->pluck('valor')->map(fn ($v): float => (float) $v)->all());
        $this->assertSame('F', $this->db->table('ccpetacuerdos')->value('estado'));
        $edicion = $this->db->table('auditoria')->orderByDesc('id')->first();
        $this->assertSame('editar', $edicion->accion);
        $this->assertStringContainsString('Finalizado', $edicion->detalle);
        $this->assertStringContainsString('2.1.2.02', $edicion->detalle);
        $this->assertStringNotContainsString('1.1.01-Predial', $edicion->detalle, 'La línea de ingreso no cambió.');
    }

    public function test_con_fuentes_descuadradas_justificadas_guarda_y_audita_el_motivo(): void
    {
        $this->modificacionDatabase();
        $acto = $this->acto(4, ['valoradicion' => 100]);

        $this->guardar(1, $acto, [self::linea('I', '100'), self::linea('G', '100', ['fuente' => '1.3.2'])], justificacion: 'Lo ordena el acuerdo municipal');

        $this->assertSame(2, $this->db->table('ccpet_adiciones')->count());
        $this->assertStringContainsString('Guardada con fuentes descuadradas|Lo ordena el acuerdo municipal', (string) $this->db->table('auditoria')->value('detalle'));
        $repositorio = new JustificacionFuentesRepository($this->db);
        $this->assertSame('Lo ordena el acuerdo municipal', $repositorio->buscar($acto, TipoModificacion::Adicion));
        $this->assertSame('', $repositorio->buscar($acto, TipoModificacion::Reduccion), 'El motivo es de la adición, no de otra modificación del acto.');
    }

    public function test_el_motivo_se_reemplaza_al_editar_y_se_borra_cuando_las_fuentes_cuadran(): void
    {
        $this->modificacionDatabase();
        $acto = $this->acto(4, ['valoradicion' => 100]);
        $descuadrada = [self::linea('I', '100'), self::linea('G', '100', ['fuente' => '1.3.2'])];
        $repositorio = new JustificacionFuentesRepository($this->db);

        $this->guardar(1, $acto, $descuadrada, justificacion: 'Primer motivo del descuadre');
        $this->guardar(1, $acto, $descuadrada, justificacion: 'Segundo motivo del descuadre');
        $this->assertSame('Segundo motivo del descuadre', $repositorio->buscar($acto, TipoModificacion::Adicion));
        $this->assertSame(1, $this->db->table('ccpet_modificacion_justificacion')->count());

        $this->guardar(1, $acto, [self::linea('I', '100'), self::linea('G', '100')], justificacion: 'Ya no hace falta');
        $this->assertSame('', $repositorio->buscar($acto, TipoModificacion::Adicion));
        $this->assertSame(0, $this->db->table('ccpet_modificacion_justificacion')->count());
    }

    public function test_solo_se_finaliza_si_los_rubros_suman_el_valor_del_acto(): void
    {
        $this->modificacionDatabase();
        $acto = $this->acto(4, ['valoradicion' => 300]);
        $incompleta = [self::linea('I', '200'), self::linea('G', '200')];

        $error = $this->mensaje(fn () => $this->guardar(1, $acto, $incompleta, finalizar: true));
        $this->assertSame(['Para finalizar el acto, los rubros deben sumar su valor ($300.00) tanto en ingresos como en gastos.'], $error->errors['finalizar']);
        $this->assertSame(0, $this->db->table('ccpet_adiciones')->count(), 'No se guarda nada.');

        $this->guardar(1, $acto, $incompleta);
        $this->assertSame('S', $this->db->table('ccpetacuerdos')->value('estado'), 'Sin finalizar sí se guarda.');

        $this->guardar(1, $acto, [self::linea('I', '300'), self::linea('G', '300')], finalizar: true);
        $this->assertSame('F', $this->db->table('ccpetacuerdos')->value('estado'));
    }

    public function test_un_traslado_se_finaliza_con_creditos_y_contracreditos_iguales_al_valor(): void
    {
        $this->modificacionDatabase();
        $this->db->table('ccpetinicialgastosfun')->insert(['cuenta' => '2.1.2.02', 'fuente' => '1.2.1', 'vigencia' => '2026', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'vigencia_gasto' => '1', 'producto_servicio' => '', 'valor' => 1000]);
        $acto = $this->acto(5, ['valortraslado' => 100]);

        $error = $this->mensaje(fn () => $this->guardar(3, $acto, [self::linea('C', '90'), self::linea('R', '90', ['cuenta' => '2.1.2.02'])], finalizar: true));
        $this->assertStringContainsString('créditos como en contracréditos', $error->errors['finalizar'][0]);

        $this->guardar(3, $acto, [self::linea('C', '100'), self::linea('R', '100', ['cuenta' => '2.1.2.02'])], finalizar: true);
        $this->assertSame('F', $this->db->table('ccpetacuerdos')->value('estado'));
    }

    private function reabrir(int $acto, string $motivo): void
    {
        (new ModificacionRecorder($this->db, $this->secciones(), $this->catalogo()))->reabrir($acto, $motivo, self::auditoria(), self::FUNCION);
    }

    public function test_quitar_el_finalizado_vuelve_el_acto_a_activo_y_audita_el_motivo(): void
    {
        $this->modificacionDatabase();
        $acto = $this->acto(4, ['valoradicion' => 300]);
        $this->guardar(1, $acto, [self::linea('I', '300'), self::linea('G', '300')], finalizar: true);
        $this->assertSame('F', $this->db->table('ccpetacuerdos')->value('estado'));

        $this->reabrir($acto, "  Falta   un rubro\n del acuerdo ");

        $this->assertSame('S', $this->db->table('ccpetacuerdos')->value('estado'));
        $auditoria = $this->db->table('auditoria')->orderByDesc('id')->first();
        $this->assertSame(['reabrir', '4'], [$auditoria->accion, (string) $auditoria->consecutivo]);
        $this->assertStringContainsString('Motivo para quitar el finalizado|Falta un rubro del acuerdo', $auditoria->detalle);
        $this->assertStringContainsString('Finalizado', $auditoria->detalle);
        $this->assertStringContainsString('Activo', $auditoria->detalle);

        $this->guardar(1, $acto, [self::linea('I', '300'), self::linea('G', '200'), self::linea('G', '100', ['cuenta' => '2.1.2.02'])]);
        $this->assertSame(3, $this->db->table('ccpet_adiciones')->count(), 'Reabierto, se le puede corregir la modificación.');
    }

    public function test_quitar_el_finalizado_exige_motivo_y_un_acto_finalizado(): void
    {
        $this->modificacionDatabase();
        $finalizado = $this->acto(4, ['valoradicion' => 300, 'estado' => 'F']);
        $activo = $this->acto(5, ['valoradicion' => 300]);
        $anulado = $this->acto(6, ['valoradicion' => 300, 'estado' => 'N']);

        $sinMotivo = $this->mensaje(fn () => $this->reabrir($finalizado, ' corto '));
        $this->assertArrayHasKey('motivo', $sinMotivo->errors);
        $this->assertSame('F', $this->db->table('ccpetacuerdos')->where('id_acuerdo', $finalizado)->value('estado'));
        $this->assertArrayHasKey('motivo', $this->mensaje(fn () => $this->reabrir($finalizado, str_repeat('x', 301)))->errors);

        $this->assertSame('Solo se puede quitar el finalizado de un acto finalizado; este está activo.', $this->mensaje(fn () => $this->reabrir($activo, 'Motivo suficiente'))->getMessage());
        $this->assertSame('Solo se puede quitar el finalizado de un acto finalizado; este está anulado.', $this->mensaje(fn () => $this->reabrir($anulado, 'Motivo suficiente'))->getMessage());
        $this->assertSame('El acto administrativo 99 no existe.', $this->mensaje(fn () => $this->reabrir(99, 'Motivo suficiente'))->getMessage());
        $this->assertSame(0, $this->db->table('auditoria')->count());
    }

    public function test_quitar_todos_los_rubros_los_borra_en_todas_las_secciones(): void
    {
        $this->modificacionDatabase();
        $this->otraSeccion();
        $acto = $this->acto(4, ['valoradicion' => 100]);
        $this->guardar(1, $acto, [self::linea('I', '100'), self::linea('G', '100', ['fuente' => '1.3.2'])], justificacion: 'Motivo del descuadre');
        $this->filaDetalle($this->otra, 'ccpet_adiciones', $acto, ['valor' => 5]);
        $this->tablasDeSaldo($this->otra);

        $this->guardar(1, $acto, []);

        $this->assertSame(0, $this->db->table('ccpet_adiciones')->count());
        $this->assertSame(0, $this->otra->table('ccpet_adiciones')->count(), 'También en la otra sección.');
        $this->assertSame(0, $this->db->table('ccpet_modificacion_justificacion')->count());
        $this->assertSame('S', $this->db->table('ccpetacuerdos')->value('estado'));
        $auditoria = $this->db->table('auditoria')->orderByDesc('id')->first();
        $this->assertSame('editar', $auditoria->accion);
        $this->assertStringContainsString('Se quitaron todos los rubros|Sí', $auditoria->detalle);
    }

    public function test_sin_rubros_no_se_guarda_si_el_acto_no_tenia(): void
    {
        $this->modificacionDatabase();
        $acto = $this->acto(4, ['valoradicion' => 100]);

        $error = $this->mensaje(fn () => $this->guardar(1, $acto, []));
        $this->assertSame(['Agregue al menos un rubro.'], $error->errors['detalle']);
        $this->assertArrayHasKey('finalizar', $this->mensaje(fn () => $this->guardar(1, $acto, [], finalizar: true))->errors);
        $this->assertSame(0, $this->db->table('auditoria')->count());
    }

    /** Las tablas con que se calcula el saldo de un gasto, en otra sección. */
    private function tablasDeSaldo(Connection $db): void
    {
        $db->statement("CREATE TABLE configbasica (estado VARCHAR(1) NOT NULL DEFAULT 'S', meta INT NOT NULL DEFAULT 0, area VARCHAR(1) NOT NULL DEFAULT 'S')");
        $db->statement('CREATE TABLE ccpetinicialgastosfun (cuenta VARCHAR(50), fuente VARCHAR(30), vigencia VARCHAR(4), seccion_presupuestal VARCHAR(5), medio_pago VARCHAR(3), vigencia_gasto VARCHAR(5), producto_servicio VARCHAR(20) NULL, valor DOUBLE)');
        $db->statement('CREATE TABLE ccpetcdp_detalle (cuenta VARCHAR(50), fuente VARCHAR(30), vigencia VARCHAR(4), seccion_presupuestal VARCHAR(5), medio_pago VARCHAR(3), codigo_vigenciag VARCHAR(5),
            bpim VARCHAR(20), indicador_producto VARCHAR(30), meta VARCHAR(20), productoservicio VARCHAR(20) NULL, tipo_mov VARCHAR(3), valor DOUBLE)');
        $db->table('configbasica')->insert(['meta' => 0, 'area' => 'S']);
    }

    private function cdp(float $valor, string $cuenta = '2.1.1.01'): void
    {
        $this->db->table('ccpetcdp_detalle')->insert(['cuenta' => $cuenta, 'fuente' => '1.2.1', 'vigencia' => '2026', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'codigo_vigenciag' => '1', 'bpim' => '', 'indicador_producto' => '', 'meta' => '', 'productoservicio' => '', 'tipo_mov' => '201', 'valor' => $valor]);
    }

    public function test_no_se_baja_ni_se_quita_una_adicion_cuyo_saldo_ya_se_uso(): void
    {
        $this->modificacionDatabase();
        $acto = $this->acto(4, ['valoradicion' => 300]);
        $this->guardar(1, $acto, [self::linea('I', '300'), self::linea('G', '300')]);
        $this->cdp(250);

        $bajar = $this->mensaje(fn () => $this->guardar(1, $acto, [self::linea('I', '200'), self::linea('G', '200')]));
        $this->assertSame(['El valor no puede ser menor a $250.00: el rubro ya usó ese saldo y quedaría en -$50.00.'], $bajar->errors['detalle.1']);
        $this->assertArrayNotHasKey('detalle.0', $bajar->errors, 'El ingreso no tiene CDP: se puede bajar.');

        $quitar = $this->mensaje(fn () => $this->guardar(1, $acto, [self::linea('I', '300'), self::linea('G', '300', ['cuenta' => '2.1.2.02'])]));
        $this->assertSame(
            ['quitado.16|G|16|1|CSF|1.2.1||||2.1.1.01' => ['No se puede quitar el rubro 2.1.1.01-1.2.1-16-1-CSF: su saldo quedaría en -$250.00.']],
            $quitar->errors,
            'El error lleva la llave de la línea guardada, para volver a ponerla en la pantalla.',
        );
        $this->assertSame(['El saldo de los rubros no permite el cambio: revise los campos.'], [$quitar->getMessage()]);
        $this->assertSame([300.0, 300.0], $this->db->table('ccpet_adiciones')->orderBy('id_adicion')->pluck('valor')->map(fn ($v): float => (float) $v)->all(), 'No cambió nada.');

        $this->guardar(1, $acto, [self::linea('I', '250'), self::linea('G', '250')]);
        $this->assertSame(500.0, (float) $this->db->table('ccpet_adiciones')->sum('valor'), 'Hasta lo usado sí se puede bajar.');
    }

    public function test_un_credito_quitado_revisa_su_saldo_y_un_contracredito_quitado_no(): void
    {
        $this->modificacionDatabase();
        $this->db->table('ccpetinicialgastosfun')->insert(['cuenta' => '2.1.2.02', 'fuente' => '1.2.1', 'vigencia' => '2026', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'vigencia_gasto' => '1', 'producto_servicio' => '', 'valor' => 100]);
        $acto = $this->acto(5, ['valortraslado' => 100]);
        $this->guardar(3, $acto, [self::linea('C', '100'), self::linea('R', '100', ['cuenta' => '2.1.2.02'])]);
        $this->cdp(80);

        $error = $this->mensaje(fn () => $this->guardar(3, $acto, []));
        $this->assertSame(['quitado.16|C|16|1|CSF|1.2.1||||2.1.1.01' => ['No se puede quitar el rubro 2.1.1.01-1.2.1-16-1-CSF: su saldo quedaría en -$80.00.']], $error->errors);

        $this->cdp(-80);
        $this->guardar(3, $acto, []);
        $this->assertSame(0, $this->db->table('ccpet_traslados')->count(), 'Sin CDP que lo use, se quita; el contracrédito devuelve saldo.');
    }

    public function test_el_credito_quitado_de_un_traslado_que_deja_su_contracredito_se_senala_como_quitado(): void
    {
        $this->modificacionDatabase();
        $this->db->table('ccpetinicialgastosfun')->insert(['cuenta' => '2.1.2.02', 'fuente' => '1.2.1', 'vigencia' => '2026', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'vigencia_gasto' => '1', 'producto_servicio' => '', 'valor' => 200]);
        $acto = $this->acto(5, ['valortraslado' => 100]);
        $otro = ['cuenta' => '2.1.2.02'];
        $this->guardar(3, $acto, [self::linea('C', '100'), self::linea('R', '50'), self::linea('R', '50', $otro)]);
        $this->cdp(30);

        $error = $this->mensaje(fn () => $this->guardar(3, $acto, [self::linea('R', '50'), self::linea('R', '50', $otro), self::linea('C', '100', $otro)]));

        $this->assertSame(['quitado.16|C|16|1|CSF|1.2.1||||2.1.1.01'], array_keys($error->errors), 'El error es del crédito quitado, no del contracrédito que quedó.');
        $this->assertStringStartsWith('No se puede quitar el rubro 2.1.1.01-1.2.1-16-1-CSF', $error->errors['quitado.16|C|16|1|CSF|1.2.1||||2.1.1.01'][0]);
        $this->assertSame(3, $this->db->table('ccpet_traslados')->count(), 'No cambió nada.');
    }

    public function test_el_acto_debe_estar_activo_y_tener_valor_para_la_modificacion(): void
    {
        $this->modificacionDatabase();
        $sinValor = $this->acto(1, ['valorreduccion' => 100]);
        $finalizado = $this->acto(2, ['valoradicion' => 100, 'estado' => 'F']);
        $detalle = [self::linea('I', '100'), self::linea('G', '100')];

        $this->assertSame('El acto administrativo no tiene valor de adición.', $this->mensaje(fn () => $this->guardar(1, $sinValor, $detalle))->getMessage());
        $this->assertSame('El acto administrativo está finalizado: no se le pueden registrar modificaciones.', $this->mensaje(fn () => $this->guardar(1, $finalizado, $detalle))->getMessage());
        $this->assertSame('El acto administrativo 99 no existe.', $this->mensaje(fn () => $this->guardar(1, 99, $detalle))->getMessage());
        $this->assertSame(0, $this->db->table('ccpet_adiciones')->count());
        $this->assertSame(0, $this->db->table('auditoria')->count());
    }

    public function test_una_seccion_que_no_esta_en_la_red_se_marca_en_su_linea(): void
    {
        $this->modificacionDatabase();
        $acto = $this->acto(1, ['valoradicion' => 100]);

        $error = $this->mensaje(fn () => $this->guardar(1, $acto, [self::linea('I', '100'), self::linea('G', '100', ['seccion' => '99'])]));

        $this->assertSame(['detalle.1' => ['La sección 99 no está en la red.']], $error->errors);
    }

    public function test_una_reduccion_no_puede_pasar_del_saldo_mas_lo_que_el_acto_ya_redujo(): void
    {
        $this->modificacionDatabase();
        $acto = $this->acto(1, ['valorreduccion' => 500]);
        $this->db->table('ccpetinicialing')->insert(['cuenta' => '1.1.01', 'fuente' => '1.2.1', 'vigencia' => '2026', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'vigencia_gasto' => '1', 'valor' => 1000]);
        $this->db->table('ccpetinicialgastosfun')->insert(['cuenta' => '2.1.1.01', 'fuente' => '1.2.1', 'vigencia' => '2026', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'vigencia_gasto' => '1', 'producto_servicio' => '', 'valor' => 400]);

        $error = $this->mensaje(fn () => $this->guardar(2, $acto, [self::linea('I', '450'), self::linea('G', '450')]));
        $this->assertSame(['detalle.1' => ['El valor no puede ser mayor al saldo ($400.00).']], $error->errors);

        $this->guardar(2, $acto, [self::linea('I', '400'), self::linea('G', '400')]);
        // Lo que el acto ya redujo vuelve a estar disponible al editarlo.
        $this->guardar(2, $acto, [self::linea('I', '400'), self::linea('G', '400')]);
        $this->assertSame(2, $this->db->table('ccpet_reducciones')->count());
    }

    public function test_un_traslado_revisa_el_saldo_solo_del_contracredito(): void
    {
        $this->modificacionDatabase();
        $acto = $this->acto(1, ['valortraslado' => 100]);
        $this->db->table('ccpetinicialgastosfun')->insert(['cuenta' => '2.1.2.02', 'fuente' => '1.2.1', 'vigencia' => '2026', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'vigencia_gasto' => '1', 'producto_servicio' => '', 'valor' => 100]);

        $this->guardar(3, $acto, [self::linea('C', '100'), self::linea('R', '100', ['cuenta' => '2.1.2.02'])]);

        $filas = $this->db->table('ccpet_traslados')->orderBy('id_traslado')->get();
        $this->assertSame(['C', 'R'], [$filas[0]->tipo, $filas[1]->tipo]);
        $this->assertSame('1', $filas[0]->tipo_gasto, 'El traslado guarda el código del tipo de gasto, como el legado.');
        $this->assertSame('', $filas[0]->producto_servicio);
    }

    public function test_si_falla_una_seccion_no_queda_nada_guardado_en_ninguna(): void
    {
        $this->modificacionDatabase();
        $otra = $this->otraSeccion();
        $acto = $this->acto(1, ['valoradicion' => 100]);
        $this->guardar(1, $acto, [self::linea('I', '100'), self::linea('G', '60'), self::linea('G', '40', ['seccion' => '21'])]);
        $otra->statement('ALTER TABLE ccpet_adiciones ADD COLUMN obligatoria INT NOT NULL');

        $error = $this->mensaje(fn () => $this->guardar(1, $acto, [self::linea('I', '100'), self::linea('G', '50'), self::linea('G', '50', ['seccion' => '21'])]));

        $this->assertSame('No se pudo guardar la modificación, intente de nuevo.', $error->getMessage());
        $this->assertSame([100.0, 60.0], $this->db->table('ccpet_adiciones')->orderBy('id_adicion')->pluck('valor')->map(fn ($v): float => (float) $v)->all());
        $this->assertSame([40.0], $otra->table('ccpet_adiciones')->pluck('valor')->map(fn ($v): float => (float) $v)->all());
        $this->assertSame(1, $this->db->table('auditoria')->count());
    }

    public function test_si_no_se_puede_abrir_una_seccion_no_se_guarda(): void
    {
        $this->modificacionDatabase();
        $acto = $this->acto(1, ['valoradicion' => 100]);
        $caida = new SeccionRed('21', 'Concejo', function (): Connection {
            throw new RuntimeException('Unknown database');
        });
        $recorder = new ModificacionRecorder($this->db, [...$this->secciones(), $caida], $this->catalogo());

        $error = $this->mensaje(fn () => $recorder->guardar(
            NuevaModificacion::fromInput(['modificacion' => '1', 'acto_id' => (string) $acto, 'detalle' => [self::linea('I', '100'), self::linea('G', '100')]]),
            '2026',
            self::auditoria(),
            self::FUNCION,
        ));

        $this->assertSame('No se pudo abrir la base de 21 - Concejo; no se guardó nada.', $error->getMessage());
        $this->assertSame(0, $this->db->table('ccpet_adiciones')->count());
    }

    public function test_enlaza_el_acto_de_planeacion_y_lee_lo_que_le_falta(): void
    {
        $this->modificacionDatabase();
        $acto = $this->acto(1, ['valoradicion' => 100]);
        $plan = $this->acto(8, ['valoradicion' => 100], planeacion: true);
        $this->filaDetalle($this->db, 'plan_adiciones', $plan, ['tipo_cuenta' => 'I', 'cuenta' => '1.1.01', 'tipo_gasto' => 'Ingresos']);
        $this->filaDetalle($this->db, 'plan_adiciones', $plan, ['cuenta' => '2.1.2.02']);

        $this->guardar(1, $acto, [self::linea('I', '100'), self::linea('G', '100')], actoPlaneacion: $plan);

        $this->assertSame($plan, (int) $this->db->table('ccpetacuerdos')->value('plan_acuerdo_id'));
        $consulta = new ModificacionDetalleQuery($this->secciones(), $this->catalogo());
        $lineas = $consulta->leer($acto, TipoModificacion::Adicion)['lineas'];
        $faltantes = $consulta->faltantesDePlaneacion($plan, TipoModificacion::Adicion, $lineas)['lineas'];
        $this->assertSame(['2.1.2.02'], array_map(fn ($linea): string => $linea->cuenta, $faltantes));
        // El nombre de la cuenta lleva la fuente, como Rubros::getRubro() del legado.
        $this->assertSame('Materiales  -1.2.1-Ingresos corrientes', $faltantes[0]->nombre('nombre_cuenta'));
    }

    /**
     * @return array<string, array{int, string, string, string, string}>
     */
    public static function tiposDeModificacion(): array
    {
        return [
            'adición' => [1, 'valoradicion', 'plan_adiciones', 'I', 'G'],
            'reducción' => [2, 'valorreduccion', 'plan_reducciones', 'I', 'G'],
            'traslado' => [3, 'valortraslado', 'plan_traslados', 'C', 'R'],
        ];
    }

    #[DataProvider('tiposDeModificacion')]
    public function test_cada_modificacion_ofrece_trae_y_enlaza_su_acto_de_planeacion(int $codigo, string $columna, string $tabla, string $credito, string $contracredito): void
    {
        $this->modificacionDatabase();
        $tipo = TipoModificacion::from($codigo);
        $columnaTipo = $tipo->columnaTipo();
        $acto = $this->acto(1, [$columna => 10]);
        $plan = $this->acto(8, [$columna => 10, 'estado' => 'F'], planeacion: true);
        $actos = new ActoModificacionQuery($this->db);
        $this->assertSame([$plan], array_map(fn ($a): int => $a->id, $actos->actosPlaneacion($tipo, '2026')));

        $this->filaDetalle($this->db, $tabla, $plan, [$columnaTipo => $contracredito, 'cuenta' => '2.1.2.02', 'tipo_gasto' => '3', 'valor' => 10]);
        $consulta = new ModificacionDetalleQuery($this->secciones(), $this->catalogo());
        $traidas = $consulta->faltantesDePlaneacion($plan, $tipo, []);
        $this->assertSame(1, $traidas['total']);
        $this->assertSame(['Inversion', $contracredito, 10.0], [$traidas['lineas'][0]->tipoGasto, $traidas['lineas'][0]->tipo, $traidas['lineas'][0]->valor]);

        // Saldo para poder reducir o contracreditar: una adición previa de otro acto.
        $previa = $this->acto(2, ['valoradicion' => 1000]);
        foreach ([['I', '1.1.01'], ['G', '2.1.2.02'], ['G', '2.1.1.01']] as [$lado, $cuenta]) {
            $this->filaDetalle($this->db, 'ccpet_adiciones', $previa, ['tipo_cuenta' => $lado, 'cuenta' => $cuenta, 'valor' => 1000, 'clasificador' => '1']);
        }
        $this->guardar($codigo, $acto, [
            self::linea($credito, '10', ['cuenta' => $credito === 'I' ? '1.1.01' : '2.1.1.01']),
            self::linea($contracredito, '10', ['cuenta' => '2.1.2.02', 'tipo_gasto' => $traidas['lineas'][0]->tipoGasto]),
        ], actoPlaneacion: $plan);

        $this->assertSame($plan, $actos->find($acto)?->actoPlaneacion);
        $guardadas = $consulta->leer($acto, $tipo)['lineas'];
        $this->assertCount(2, $guardadas);
        $this->assertSame([[], 1], [$consulta->faltantesDePlaneacion($plan, $tipo, $guardadas)['lineas'], $consulta->faltantesDePlaneacion($plan, $tipo, $guardadas)['total']]);
    }

    public function test_los_actos_de_planeacion_son_de_la_vigencia_con_valor_y_sin_anular_mas_el_enlazado(): void
    {
        $this->modificacionDatabase();
        $activo = $this->acto(1, ['valoradicion' => 5], planeacion: true);
        $finalizado = $this->acto(2, ['valoradicion' => 5, 'estado' => 'F'], planeacion: true);
        $anulado = $this->acto(3, ['valoradicion' => 5, 'estado' => 'N'], planeacion: true);
        $this->acto(4, ['valortraslado' => 5], planeacion: true);
        $this->acto(5, ['valoradicion' => 5, 'vigencia' => '2025'], planeacion: true);
        $ids = fn (int $enlazado): array => array_map(fn ($a): int => $a->id, (new ActoModificacionQuery($this->db))->actosPlaneacion(TipoModificacion::Adicion, '2026', $enlazado));

        $this->assertSame([$finalizado, $activo], $ids(0));
        $this->assertSame([$finalizado, $activo], $ids($activo));
        $this->assertSame([$finalizado, $activo, $anulado], $ids($anulado));
        $this->assertSame([$finalizado, $activo], $ids(999));
    }

    public function test_no_enlaza_un_acto_de_planeacion_anulado_sin_valor_o_inexistente(): void
    {
        $this->modificacionDatabase();
        $acto = $this->acto(1, ['valoradicion' => 100]);
        $anulado = $this->acto(8, ['valoradicion' => 100, 'estado' => 'N'], planeacion: true);
        $sinValor = $this->acto(9, ['valortraslado' => 100], planeacion: true);
        $lineas = [self::linea('I', '100'), self::linea('G', '100')];

        foreach ([[$anulado, 'El acto de Planeación está anulado: elija otro.'], [$sinValor, 'El acto de Planeación no tiene valor de adición: elija otro.'], [999, 'El acto de Planeación 999 no existe.']] as [$plan, $mensaje]) {
            $error = $this->mensaje(fn () => $this->guardar(1, $acto, $lineas, actoPlaneacion: $plan));
            $this->assertSame(['acto_planeacion_id' => [$mensaje]], $error->errors);
        }
        $this->assertSame(0, $this->db->table('ccpet_adiciones')->count());
        $this->assertSame(0, (int) $this->db->table('ccpetacuerdos')->value('plan_acuerdo_id'));
    }

    public function test_enlazar_planeacion_despues_de_guardar_queda_en_la_auditoria_y_se_puede_cambiar_o_quitar(): void
    {
        $this->modificacionDatabase();
        $acto = $this->acto(1, ['valoradicion' => 100]);
        $plan = $this->acto(8, ['valoradicion' => 100], planeacion: true);
        $otro = $this->acto(9, ['valoradicion' => 100], planeacion: true);
        $lineas = [self::linea('I', '100'), self::linea('G', '100')];
        $this->guardar(1, $acto, $lineas);

        $this->guardar(1, $acto, $lineas, actoPlaneacion: $plan);

        $this->assertSame($plan, (int) $this->db->table('ccpetacuerdos')->value('plan_acuerdo_id'));
        $this->assertStringContainsString('Acto de planeacion', (string) $this->db->table('auditoria')->orderByDesc('id')->value('detalle'));

        $this->guardar(1, $acto, $lineas, actoPlaneacion: $otro);
        $this->assertSame($otro, (int) $this->db->table('ccpetacuerdos')->value('plan_acuerdo_id'));
        $this->assertStringContainsString($plan.' → '.$otro, (string) $this->db->table('auditoria')->orderByDesc('id')->value('detalle'));

        // Que Planeación anule o borre el enlazado no impide corregir los rubros, y sin enviarlo se conserva.
        $this->db->table('plan_acuerdos')->where('id_acuerdo', $otro)->delete();
        $this->guardar(1, $acto, [self::linea('I', '50'), self::linea('G', '50')]);
        $this->assertSame(100.0, (float) $this->db->table('ccpet_adiciones')->sum('valor'));
        $this->assertSame($otro, (int) $this->db->table('ccpetacuerdos')->value('plan_acuerdo_id'));

        $this->guardar(1, $acto, $lineas, actoPlaneacion: 0);
        $this->assertSame(0, (int) $this->db->table('ccpetacuerdos')->value('plan_acuerdo_id'));
    }

    public function test_no_cambia_el_acto_de_planeacion_por_uno_anulado_ni_si_el_acto_esta_finalizado(): void
    {
        $this->modificacionDatabase();
        $acto = $this->acto(1, ['valoradicion' => 100]);
        $plan = $this->acto(8, ['valoradicion' => 100], planeacion: true);
        $anulado = $this->acto(9, ['valoradicion' => 100, 'estado' => 'N'], planeacion: true);
        $lineas = [self::linea('I', '100'), self::linea('G', '100')];
        $this->guardar(1, $acto, $lineas, actoPlaneacion: $plan);

        $this->assertArrayHasKey('acto_planeacion_id', $this->mensaje(fn () => $this->guardar(1, $acto, $lineas, actoPlaneacion: $anulado))->errors);
        $this->db->table('ccpetacuerdos')->update(['estado' => 'F']);
        $this->mensaje(fn () => $this->guardar(1, $acto, $lineas, actoPlaneacion: 0));
        $this->assertSame($plan, (int) $this->db->table('ccpetacuerdos')->value('plan_acuerdo_id'));
    }

    public function test_finalizar_el_acto_finaliza_tambien_el_de_planeacion_y_queda_en_la_auditoria(): void
    {
        $this->modificacionDatabase();
        $acto = $this->acto(1, ['valoradicion' => 100]);
        $plan = $this->acto(8, ['valoradicion' => 100], planeacion: true);
        $otro = $this->acto(9, ['valoradicion' => 100], planeacion: true);
        $lineas = [self::linea('I', '100'), self::linea('G', '100')];
        $estado = fn (int $id): string => (string) $this->db->table('plan_acuerdos')->where('id_acuerdo', $id)->value('estado');

        $this->guardar(1, $acto, $lineas, actoPlaneacion: $plan);
        $this->assertSame('S', $estado($plan), 'Guardar sin finalizar no lo toca.');

        $this->guardar(1, $acto, $lineas, finalizar: true, actoPlaneacion: $plan);
        $this->assertSame(['F', 'S'], [$estado($plan), $estado($otro)]);
        $this->assertStringContainsString('Estado del acto de planeacion', (string) $this->db->table('auditoria')->orderByDesc('id')->value('detalle'));
    }

    public function test_finalizar_no_revive_un_acto_de_planeacion_anulado(): void
    {
        $this->modificacionDatabase();
        $acto = $this->acto(1, ['valoradicion' => 100]);
        $plan = $this->acto(8, ['valoradicion' => 100], planeacion: true);
        $lineas = [self::linea('I', '100'), self::linea('G', '100')];
        $this->guardar(1, $acto, $lineas, actoPlaneacion: $plan);
        $this->db->table('plan_acuerdos')->update(['estado' => 'N']);

        $this->guardar(1, $acto, $lineas, finalizar: true, actoPlaneacion: $plan);

        $this->assertSame('F', $this->db->table('ccpetacuerdos')->value('estado'));
        $this->assertSame('N', $this->db->table('plan_acuerdos')->value('estado'));
    }

    public function test_quitar_el_finalizado_reabre_tambien_el_acto_de_planeacion_pero_no_uno_anulado(): void
    {
        $this->modificacionDatabase();
        $plan = $this->acto(8, ['valoradicion' => 100, 'estado' => 'F'], planeacion: true);
        $otro = $this->acto(9, ['valoradicion' => 100, 'estado' => 'F'], planeacion: true);
        $acto = $this->acto(1, ['valoradicion' => 100, 'estado' => 'F', 'plan_acuerdo_id' => $plan]);
        $reabrir = fn (): bool => (new ModificacionRecorder($this->db, $this->secciones(), $this->catalogo()))
            ->reabrir($acto, 'Corregir un rubro mal digitado', self::auditoria(), self::FUNCION);
        $estados = fn (): array => $this->db->table('plan_acuerdos')->orderBy('id_acuerdo')->pluck('estado', 'id_acuerdo')->all();

        $this->assertTrue($reabrir());
        $this->assertSame([$plan => 'S', $otro => 'F'], $estados());
        $this->assertSame('S', $this->db->table('ccpetacuerdos')->value('estado'));
        $this->assertStringContainsString('Estado del acto de planeacion', (string) $this->db->table('auditoria')->orderByDesc('id')->value('detalle'));

        $this->db->table('ccpetacuerdos')->update(['estado' => 'F']);
        $this->db->table('plan_acuerdos')->where('id_acuerdo', $plan)->update(['estado' => 'N']);
        $this->assertFalse($reabrir());
        $this->assertSame([$plan => 'N', $otro => 'F'], $estados());
    }
}
