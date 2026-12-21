<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\CreacionRubros;

use Modules\Presupuesto\CreacionRubros\InvalidCreacionRubro;
use Modules\Presupuesto\CreacionRubros\NuevosRubros;
use Modules\Presupuesto\CreacionRubros\TipoRubro;
use PHPUnit\Framework\TestCase;

/**
 * Lo que la pantalla envía al guardar, revisado antes de tocar la base.
 */
final class NuevosRubrosTest extends TestCase
{
    /**
     * @param  array<string, string>  $cambios
     * @return array<string, string>
     */
    private static function gasto(array $cambios = []): array
    {
        return ['cuenta' => '2.1.1.01', 'fuente' => '1.2.1', 'dependencia' => '16', 'vigencia_gasto' => '1', 'medio_pago' => 'CSF', ...$cambios];
    }

    /**
     * @param  array<string, string>  $cambios
     * @return array<string, string>
     */
    private static function inversion(array $cambios = []): array
    {
        return ['bpin' => '2026000001', 'indicador' => '400301700', 'meta' => 'M1', 'fuente' => '1.2.1', 'dependencia' => '16', 'vigencia_gasto' => '1', 'medio_pago' => 'CSF', ...$cambios];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, list<string>>
     */
    private static function errores(array $input, bool $usaMeta = false): array
    {
        try {
            NuevosRubros::fromInput($input, $usaMeta);
        } catch (InvalidCreacionRubro $error) {
            return $error->errors;
        }
        self::fail('Se esperaba InvalidCreacionRubro.');
    }

    public function test_lee_el_tipo_y_los_rubros_sin_espacios(): void
    {
        $nuevos = NuevosRubros::fromInput(['tipo' => ' g ', 'rubros' => [self::gasto(['cuenta' => ' 2.1.1.01 ', 'medio_pago' => 'csf'])]], false);

        $this->assertSame(TipoRubro::Funcionamiento, $nuevos->tipo);
        $this->assertSame('2.1.1.01', $nuevos->rubros[0]->cuenta);
        $this->assertSame('CSF', $nuevos->rubros[0]->medioPago);
    }

    public function test_pide_un_tipo_valido_y_al_menos_un_rubro(): void
    {
        $this->assertSame(['tipo' => ['Seleccione el tipo de cuenta.']], self::errores(['tipo' => 'X', 'rubros' => [self::gasto()]]));
        $this->assertSame(['rubros' => ['Agregue al menos un rubro.']], self::errores(['tipo' => 'I']));
    }

    public function test_revisa_lo_que_le_falta_a_cada_rubro_segun_el_tipo(): void
    {
        $this->assertSame(
            ['rubros.0' => ['Seleccione la cuenta.', 'Seleccione la fuente.', 'Seleccione la dependencia.', 'Seleccione la vigencia del gasto.', 'Seleccione el medio de pago (CSF o SSF).']],
            self::errores(['tipo' => 'G', 'rubros' => [['medio_pago' => 'XXX']]]),
        );
        $this->assertSame(
            ['rubros.1' => ['Seleccione el proyecto (BPIN).', 'Seleccione el indicador de producto.']],
            self::errores(['tipo' => 'IN', 'rubros' => [self::inversion(), self::inversion(['bpin' => '', 'indicador' => ''])]]),
        );
    }

    public function test_rechaza_un_rubro_repetido_en_la_lista(): void
    {
        $this->assertSame(['rubros.1' => ['El rubro está repetido.']], self::errores(['tipo' => 'I', 'rubros' => [self::gasto(), self::gasto()]]));
    }

    public function test_en_inversion_la_meta_solo_cuenta_si_la_entidad_la_maneja(): void
    {
        $dosMetas = ['tipo' => 'IN', 'rubros' => [self::inversion(), self::inversion(['meta' => 'M2'])]];

        $this->assertSame(['rubros.1' => ['El rubro está repetido.']], self::errores($dosMetas, usaMeta: false));
        $nuevos = NuevosRubros::fromInput($dosMetas, usaMeta: true);
        $this->assertSame(['M1', 'M2'], [$nuevos->rubros[0]->meta, $nuevos->rubros[1]->meta]);
        $this->assertSame('', NuevosRubros::fromInput(['tipo' => 'IN', 'rubros' => [self::inversion()]], false)->rubros[0]->meta);
    }

    public function test_guarda_solo_las_partes_del_tipo(): void
    {
        $gasto = NuevosRubros::fromInput(['tipo' => 'G', 'rubros' => [self::gasto(['bpin' => '2026000001', 'indicador' => '400301700'])]], false)->rubros[0];
        $inversion = NuevosRubros::fromInput(['tipo' => 'IN', 'rubros' => [self::inversion(['cuenta' => '2.1.1.01'])]], true)->rubros[0];

        $this->assertSame(['', ''], [$gasto->bpin, $gasto->indicador]);
        $this->assertSame('', $inversion->cuenta);
    }
}
