<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Contrato;

use Modules\GestionHumana\Contrato\ContratoForm;
use Modules\GestionHumana\Contrato\DocumentoTrabajo;
use Modules\GestionHumana\Contrato\InvalidContrato;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ContratoFormTest extends TestCase
{
    use TablasContrato;

    public function test_lee_un_contrato_sin_contrato_de_trabajo(): void
    {
        $form = ContratoForm::fromInput(self::entrada(['documento' => self::documento()]));

        $this->assertSame(['10', 1, '2026-02-01'], [$form->tercero, $form->cargo, $form->ingreso]);
        $this->assertNull($form->documento, 'Un empleado público no tiene contrato de trabajo.');
        $this->assertSame([['unidad' => '16', 'seccion' => '01', 'centro' => '01', 'porcentaje' => 100.0]], $form->presupuesto->pagos);
        $this->assertSame('', $form->presupuesto->columnas['id_bpin']);
        // Con entidad y sin fecha queda la de ingreso; sin entidad, ninguna.
        $this->assertSame(['2026-02-01 00:00:00', '0000-00-00 00:00:00'], [$form->seguridad->columnas['fecha_eps'], $form->seguridad->columnas['fecha_arl']]);
    }

    public function test_el_documento_deja_lo_escrito_y_vuelve_igual_de_lo_guardado(): void
    {
        $documento = ContratoForm::fromInput(self::entrada(['tipo_vinculacion' => 'trabajador_oficial', 'tipo' => 1, 'documento' => self::documento()]))->documento;

        $this->assertSame(['Cumplir.'], $documento?->trabajador);
        $this->assertSame([['clausula' => 'Primera.', 'paragrafo' => 'Uno.']], $documento->clausulas);
        $fila = $documento->toRow();
        $this->assertEquals($documento, DocumentoTrabajo::fromJson($fila['jornada'], $fila['contrato']));
        $this->assertCount(2, $documento->horarios());
        $this->assertTrue(DocumentoTrabajo::vacio()->estaVacio());
        $this->assertFalse(DocumentoTrabajo::propuesto()->estaVacio());
    }

    public function test_la_meta_se_guarda_solo_si_la_entidad_la_maneja(): void
    {
        $entrada = self::entrada(['ptto_salario' => 'I', 'ptto_pago' => 'I', 'proyecto' => ['id' => 33, 'indicador' => '4501', 'meta' => '5'], 'fuente' => '1.2']);

        $this->assertSame(['1.2', '33', '4501', '5'], array_values(array_intersect_key(ContratoForm::fromInput($entrada)->presupuesto->columnas, array_flip(['fuente', 'id_bpin', 'indicador', 'meta']))));
        $this->assertSame('', ContratoForm::fromInput($entrada, false)->presupuesto->columnas['meta']);
    }

    /** @param  array<string, mixed>  $cambios */
    #[DataProvider('errores')]
    public function test_dice_en_que_campo_esta_el_error(array $cambios, string $campo): void
    {
        try {
            ContratoForm::fromInput(self::entrada($cambios));
            $this->fail('Debió rechazarlo.');
        } catch (InvalidContrato $error) {
            $this->assertSame($campo, $error->campo);
        }
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function errores(): iterable
    {
        $pago = static fn (string $centro, float $porcentaje): array => ['unidad' => '16', 'seccion' => '01', 'centro' => $centro, 'porcentaje' => $porcentaje];
        $oficial = static fn (array $documento): array => ['tipo_vinculacion' => 'trabajador_oficial', 'tipo' => 1, 'documento' => $documento + self::documento()];

        yield 'sin persona' => [['tercero' => ''], 'tercero'];
        yield 'sin cargo' => [['cargo' => '0'], 'cargo'];
        yield 'fecha que no existe' => [['fecha_ingreso' => '2026-02-30'], 'fecha_ingreso'];
        yield 'sin cuenta' => [['cuenta' => ''], 'cuenta'];
        yield 'funcionamiento con otros pagos de inversión' => [['ptto_pago' => 'I'], 'ptto_salario'];
        yield 'comercialización a medias' => [['ptto_salario' => 'I', 'ptto_para' => 'G'], 'ptto_salario'];
        yield 'inversión sin proyecto' => [['ptto_salario' => 'I'], 'proyecto'];
        yield 'inversión sin fuente' => [['ptto_salario' => 'I', 'proyecto' => ['id' => 33, 'indicador' => '4501']], 'fuente'];
        yield 'sin centro de costo' => [['centro' => ''], 'centro'];
        yield 'forma de pago que no suma 100' => [['forma_pago' => [$pago('01', 60), $pago('02', 30)]], 'forma_pago'];
        yield 'forma de pago repetida' => [['forma_pago' => [$pago('01', 50), $pago('01', 50)]], 'forma_pago'];
        yield 'sin forma de pago' => [['forma_pago' => []], 'forma_pago'];
        yield 'afiliación con fecha mala' => [['fecha_arl' => 'ayer'], 'fecha_arl'];
        yield 'sin nivel de riesgo' => [['riesgo' => ''], 'riesgo'];
        yield 'salud de más' => [['salud' => 101], 'salud'];
        yield 'jornada con un horario sin escribir' => [$oficial(['jornada' => 3]), 'horario'];
        yield 'sin obligaciones de una parte' => [$oficial(['trabajador' => [' ']]), 'obligaciones'];
    }
}
