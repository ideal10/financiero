<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\ModificacionProyecto;

use Modules\Planeacion\BancoProyectos\InvalidProyecto;
use Modules\Planeacion\BancoProyectos\NuevosRecursos;
use Modules\Planeacion\BancoProyectos\RecursosBanco;
use Modules\Presupuesto\Modificaciones\InvalidModificacion;
use Modules\Presupuesto\Modificaciones\TipoModificacion;
use PHPUnit\Framework\TestCase;

/**
 * Lo que las modificaciones al proyecto le hacen al banco (RecursosBanco).
 */
final class BancoModificadoTest extends TestCase
{
    use ProyectosEnBanco;

    /** @return list<float>  inicial, adición, reducción, crédito, contracrédito y vigente */
    private function partes(string $fuente = '1.2.1'): array
    {
        $fila = $this->db->table('plan_banco_proyectos_det')->where('fuente', $fuente)->sole();

        return array_map(floatval(...), [$fila->inicial, $fila->adicion, $fila->reduccion, $fila->credito, $fila->contracredito, $fila->valor]);
    }

    public function test_cada_modificacion_va_a_su_parte_y_el_inicial_no_cambia(): void
    {
        $this->guardar(1, $this->acto(3, ['valoradicion' => 900], planeacion: true), [self::rubro(600)]);
        $this->guardar(2, $this->acto(4, ['valorreduccion' => 100], planeacion: true), [self::rubro(100)]);
        $this->guardar(3, $this->acto(5, ['valortraslado' => 400], planeacion: true), [self::rubro(400, ['tipo' => 'R']), self::rubro(400, ['tipo' => 'C', 'fuente' => '1.3.2'])]);

        $this->assertSame([1000.0, 600.0, 100.0, 0.0, 400.0, 1100.0], $this->partes());
        $this->assertSame([500.0, 0.0, 0.0, 400.0, 0.0, 900.0], $this->partes('1.3.2'));
    }

    public function test_al_cambiar_o_quitar_los_rubros_el_banco_los_sigue_y_conserva_lo_escrito_a_mano(): void
    {
        $acto = $this->acto(3, ['valoradicion' => 900], planeacion: true);
        $this->db->table('plan_banco_proyectos_det')->where('fuente', '1.2.1')->update(['adicion' => 50, 'valor' => 1050]);
        $this->guardar(1, $acto, [self::rubro(600)]);
        $this->guardar(1, $acto, [self::rubro(200)]);
        $this->assertSame([1000.0, 250.0, 0.0, 0.0, 0.0, 1250.0], $this->partes());

        $this->guardar(1, $acto, []);
        $this->assertSame([1000.0, 50.0, 0.0, 0.0, 0.0, 1050.0], $this->partes());
    }

    public function test_un_rechazo_no_toca_el_banco(): void
    {
        $acto = $this->acto(3, ['valorreduccion' => 5000], planeacion: true);
        $this->guardar(2, $acto, [self::rubro(400)]);

        try {
            $this->guardar(2, $acto, [self::rubro(1000.01)]);
            $this->fail('Se esperaba un error.');
        } catch (InvalidModificacion $error) {
            $this->assertStringContainsString('mayor al saldo ($1,000.00)', $error->getMessage(), 'su propia reducción no cuenta en el saldo');
        }
        $this->assertSame([1000.0, 0.0, 400.0, 0.0, 0.0, 600.0], $this->partes());

        $this->guardar(2, $acto, [self::rubro(1000)]);
        $this->assertSame([1000.0, 0.0, 1000.0, 0.0, 0.0, 0.0], $this->partes());
    }

    public function test_un_rubro_guardado_sin_meta_va_al_unico_recurso_de_su_fuente(): void
    {
        $acto = $this->acto(3, ['valoradicion' => 900], planeacion: true);
        $this->filaDetalle($this->db, 'plan_adiciones', $acto, ['cuenta' => '', 'bpim' => '2026000001', 'programatico' => '4003017000', 'meta' => '', 'valor' => 10]);
        $linea = $this->repository()->lineas(TipoModificacion::Adicion, $acto);
        $banco = new RecursosBanco($this->db);

        $this->assertSame(0, $banco->aplicar(TipoModificacion::Adicion, $linea, '2026'));
        $this->assertSame(1010.0, $this->partes()[5]);

        $this->db->table('plan_banco_proyectos_det')->insert(['banco_proyecto_id' => 1, 'valor' => 0, 'indicador' => '4003017000', 'meta' => '8', 'fuente' => '1.2.1', 'medio_pago' => 'CSF', 'vigencia' => '2026']);
        $this->assertSame(1, $banco->aplicar(TipoModificacion::Adicion, $linea, '2026'), 'con dos metas no se sabe cuál');
    }

    public function test_el_banco_dice_que_acto_lo_modifica_y_no_deja_quitar_esa_fuente(): void
    {
        $acto = $this->acto(3, ['valoradicion' => 900], planeacion: true);
        $this->guardar(1, $acto, [self::rubro(600)]);
        $banco = new RecursosBanco($this->db);
        $this->assertSame([[1, $acto, 'adicion', 600.0, '1.2.1']], array_map(static fn (array $m): array => [$m['tipo'], $m['acto'], $m['columna'], $m['valor'], $m['fuente']], $banco->modificaciones(1)));

        $fuente = static fn (string $codigo, float $adicion = 0): array => ['indicador' => '4003017000', 'codigo_meta' => '7 ', 'codigo' => $codigo, 'medio_pago' => 'CSF', 'vigencia' => '2026', 'inicial' => 1000, 'adicion' => $adicion];
        $revisar = fn (array $rubros, string $bpin = '2026000001', ?string $huella = null) => $banco->revisar(1, $bpin, '16', NuevosRecursos::fromInput($rubros), $huella ?? $banco->huella(1));

        $revisar([$fuente('1.2.1', 700)]);
        $this->rechazaBanco(fn () => $revisar([$fuente('1.3.2')]), 'No se puede quitar ni cambiar la fuente 1.2.1');
        $this->rechazaBanco(fn () => $revisar([$fuente('1.2.1')], '2026000009'), 'No se puede cambiar el BPIN');
    }

    public function test_no_se_guarda_encima_de_una_modificacion_hecha_mientras_se_editaba(): void
    {
        $banco = new RecursosBanco($this->db);
        $huella = $banco->huella(1);
        $banco->revisar(1, '2026000001', '16', [], $huella);

        $this->guardar(1, $this->acto(3, ['valoradicion' => 900], planeacion: true), [self::rubro(600)]);

        $this->rechazaBanco(fn () => $banco->revisar(1, '2026000001', '16', [], $huella), 'cambiaron mientras lo editaba');
    }

    private function rechazaBanco(callable $accion, string $mensaje): void
    {
        try {
            $accion();
            $this->fail('Se esperaba un error.');
        } catch (InvalidProyecto $error) {
            $this->assertStringContainsString($mensaje, $error->getMessage());
        }
    }
}
