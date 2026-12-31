<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ProgramacionContable;

use Modules\Contabilidad\ProgramacionContable\MenuProgramacion;
use Modules\Contabilidad\ProgramacionContable\TipoConcepto;
use PHPUnit\Framework\TestCase;

final class TipoConceptoTest extends TestCase
{
    public function test_no_hay_dos_con_el_mismo_modulo_y_tipo(): void
    {
        $llaves = array_map(static fn (string $ruta): string => implode('-', TipoConcepto::fromRuta($ruta)->llave()), TipoConcepto::rutas());

        $this->assertCount(45, $llaves);
        $this->assertSame($llaves, array_unique($llaves));
    }

    /** CT es activos en tránsito en Almacén y personal temporal en Gestión Humana. */
    public function test_se_encuentra_por_su_ruta_o_por_modulo_y_tipo(): void
    {
        $this->assertSame(['modulo' => '4', 'tipo' => 'GB'], TipoConcepto::fromRuta('TESORERIA-notas-bancarias')->llave());
        $this->assertSame('activos-transito', TipoConcepto::de('5', 'CT')->ruta);
        $this->assertSame('comercializacion-temporal', TipoConcepto::deGasto('CT')->ruta);
        $this->assertSame('funcionamiento-pasivos', TipoConcepto::deGasto('f7')->ruta);
        $this->assertNull(TipoConcepto::deGasto('SD'));
        $this->assertNull(TipoConcepto::fromRuta('otro'));
    }

    public function test_que_lleva_cada_uno(): void
    {
        $reglas = static fn (string $ruta): array => [($tipo = TipoConcepto::fromRuta($ruta))->conDestino(), $tipo->isPresupuesto(), $tipo->exigeCuentas(), $tipo->conPorcentaje()];

        $this->assertSame([false, false, false, false], $reglas('tesoreria-ingresos'));
        $this->assertSame([false, false, false, true], $reglas('tesoreria-iva-generado'));
        $this->assertSame([false, false, true, false], $reglas('almacen-entradas'));
        $this->assertSame([true, false, true, false], $reglas('funcionamiento-permanente'));
        $this->assertSame([true, true, true, false], $reglas('inversion-bienes-servicios'));
    }

    public function test_los_de_presupuesto_no_pasan_el_nombre_a_mayusculas(): void
    {
        $this->assertSame('ÚTILES DE ASEO', TipoConcepto::fromRuta('almacen-entradas')->normalizar(' Útiles  de aseo '));
        $this->assertSame('Útiles de aseo', TipoConcepto::fromRuta('deuda-externa')->normalizar(' Útiles  de aseo '));
    }

    public function test_el_menu_tiene_todos_los_tipos(): void
    {
        $rutas = static fn (bool $descuentos, bool $servicios): array => array_merge(...array_map(static fn (array $grupo): array => array_column($grupo['opciones'], 'ruta'), MenuProgramacion::grupos($descuentos, $servicios)));
        $conceptos = array_map(static fn (string $ruta): string => MenuProgramacion::RUTA."/conceptos/{$ruta}/buscar", TipoConcepto::rutas());

        $this->assertSame([], array_values(array_diff($conceptos, $rutas(false, false))));
        $this->assertNotContains(MenuProgramacion::DESCUENTOS_NOMINA, $rutas(false, false));
        $this->assertNotContains(MenuProgramacion::SERVICIOS_PUBLICOS, $rutas(true, false));
        $this->assertContains(MenuProgramacion::DESCUENTOS_NOMINA, $rutas(true, true));
        $this->assertContains(MenuProgramacion::SERVICIOS_PUBLICOS, $rutas(true, true));
    }
}
