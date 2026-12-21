<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\SeleccionCuentas;

use Modules\Presupuesto\SeleccionCuentas\AuxiliaresCuenta;
use Modules\Presupuesto\SeleccionCuentas\CatalogoPresupuestal;
use Modules\Presupuesto\SeleccionCuentas\InvalidSeleccionCuentas;
use PHPUnit\Framework\TestCase;

final class AuxiliaresCuentaTest extends TestCase
{
    /**
     * @param  list<array<string, string>>  $auxiliares
     * @return array<string, list<string>>
     */
    private function errores(array $auxiliares, string $cpc = '0', CatalogoPresupuestal $catalogo = CatalogoPresupuestal::Gastos): array
    {
        try {
            AuxiliaresCuenta::fromInput(['codigo' => '2.1', 'dependencia' => '16', 'cpc' => $cpc, 'auxiliares' => $auxiliares], $catalogo);
        } catch (InvalidSeleccionCuentas $error) {
            return $error->errors;
        }

        return [];
    }

    public function test_lee_y_limpia_los_auxiliares(): void
    {
        $auxiliares = AuxiliaresCuenta::fromInput(['codigo' => ' 2.1 ', 'dependencia' => '16', 'cpc' => '1', 'auxiliares' => [['codigo_auxiliar' => '83111', 'nombre' => "  Consultoría \n general "]]], CatalogoPresupuestal::Gastos);

        self::assertSame('2.1', $auxiliares->codigo);
        self::assertTrue($auxiliares->conCpc);
        self::assertSame([['codigo_auxiliar' => '83111', 'nombre' => 'Consultoría general']], $auxiliares->auxiliares);
    }

    public function test_sin_auxiliares_es_valido(): void
    {
        self::assertSame([], AuxiliaresCuenta::fromInput(['codigo' => '2.1', 'dependencia' => '16'], CatalogoPresupuestal::Gastos)->auxiliares);
    }

    public function test_cuenta_y_dependencia_obligatorias(): void
    {
        $this->expectException(InvalidSeleccionCuentas::class);
        AuxiliaresCuenta::fromInput(['codigo' => '2.1'], CatalogoPresupuestal::Gastos);
    }

    public function test_revisa_cada_nombre_no_solo_el_ultimo(): void
    {
        self::assertSame(['auxiliares.0' => ['El nombre es obligatorio.']], $this->errores([['codigo_auxiliar' => '01', 'nombre' => ' '], ['codigo_auxiliar' => '02', 'nombre' => 'Bien']]));
    }

    public function test_codigos_validos_y_sin_repetir(): void
    {
        self::assertSame([
            'auxiliares.1' => ['El código está repetido.'],
            'auxiliares.2' => ['El código solo lleva letras y números (hasta 20).'],
        ], $this->errores([['codigo_auxiliar' => '01', 'nombre' => 'A'], ['codigo_auxiliar' => '01', 'nombre' => 'B'], ['codigo_auxiliar' => '0-1', 'nombre' => 'C']]));
    }

    public function test_con_cpc_el_codigo_es_un_grupo_de_cinco_digitos(): void
    {
        self::assertSame(['auxiliares.0' => ['El código debe ser un grupo CPC de 5 dígitos.']], $this->errores([['codigo_auxiliar' => '01', 'nombre' => 'A']], '1'));
    }

    public function test_largo_del_nombre_segun_el_catalogo(): void
    {
        $largo = [['codigo_auxiliar' => '01', 'nombre' => str_repeat('a', 101)]];

        self::assertSame(['auxiliares.0' => ['El nombre no puede tener más de 100 caracteres.']], $this->errores($largo));
        self::assertSame([], $this->errores($largo, catalogo: CatalogoPresupuestal::Ingresos));
    }
}
