<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastosDependencia;

use Modules\Presupuesto\EjecucionGastosDependencia\ClasificadorDependencia;
use Modules\Presupuesto\EjecucionGastosDependencia\RubroDependencia;
use PHPUnit\Framework\TestCase;

final class ClasificadorDependenciaTest extends TestCase
{
    public function test_compara_los_tres_formatos_de_rubro_de_la_legacy(): void
    {
        $clasificador = ClasificadorDependencia::desde([
            '2.1.1.01-1.2.1-16-1-CSF',
            '2.1.1.02-01-1.2.1-16-1-CSF',
            '459903100-B1-M1-1.2.1-16-1-CSF',
            '459903100-B2-1.3.2-16-1-SSF',
            'basura',
        ]);

        $this->assertTrue($clasificador->incluye(RubroDependencia::funcionamiento('2.1.1.01', '1.2.1', '16', '1', 'CSF')));
        $this->assertFalse($clasificador->incluye(RubroDependencia::funcionamiento('2.1.1.01', '1.2.1', '16', '1', 'SSF')));
        $this->assertTrue($clasificador->incluye(RubroDependencia::funcionamiento('2.1.1.02-01', '1.2.1', '16', '1', 'CSF')));
        $this->assertTrue($clasificador->incluye(RubroDependencia::inversion('459903100', 'B1', 'M1', '1.2.1', '16', '1', 'CSF')));
        $this->assertFalse($clasificador->incluye(RubroDependencia::inversion('459903100', 'B1', 'M2', '1.2.1', '16', '1', 'CSF')));
    }

    /**
     * El formato sin meta de la legacy no comparaba la meta.
     */
    public function test_el_rubro_sin_meta_incluye_cualquier_meta(): void
    {
        $clasificador = ClasificadorDependencia::desde(['459903100-B2-1.3.2-16-1-SSF']);

        $this->assertTrue($clasificador->incluye(RubroDependencia::inversion('459903100', 'B2', '', '1.3.2', '16', '1', 'SSF')));
        $this->assertTrue($clasificador->incluye(RubroDependencia::inversion('459903100', 'B2', 'M9', '1.3.2', '16', '1', 'SSF')));
    }

    public function test_el_rubro_original_y_el_codigo_del_rango(): void
    {
        $inversion = RubroDependencia::inversion('459903100', 'B1', '0', '1.2.1', '16', '1', 'CSF');

        $this->assertSame('459903100-B1-1.2.1-16-1-CSF', $inversion->original());
        $this->assertSame('45.99.031.00', $inversion->codigoRango());
        $this->assertSame('2.1.1.01', RubroDependencia::funcionamiento('2.1.1.01', '1.2.1', '16', '1', 'CSF')->codigoRango());
    }

    /**
     * Los códigos sin dependencia, vigencia ni medio, que la ejecución general ya leía.
     */
    public function test_los_codigos_viejos_valen_para_toda_dependencia_vigencia_y_medio(): void
    {
        $clasificador = ClasificadorDependencia::desde(['2.1.1.01-1.2.1', '459903100-B1-1.3.2']);

        $this->assertTrue($clasificador->incluye(RubroDependencia::funcionamiento('2.1.1.01', '1.2.1', '21', '2', 'SSF')));
        $this->assertFalse($clasificador->incluye(RubroDependencia::funcionamiento('2.1.1.01', '1.3.2', '21', '2', 'SSF')));
        $this->assertTrue($clasificador->incluye(RubroDependencia::inversion('459903100', 'B1', 'M9', '1.3.2', '16', '1', 'CSF')));
        $this->assertFalse($clasificador->incluye(RubroDependencia::inversion('459903100', 'B2', '', '1.3.2', '16', '1', 'CSF')));
    }

    public function test_un_codigo_se_lee_como_se_escribe(): void
    {
        foreach (['2.1.1.02-01-1.2.1-16-1-CSF', '459903100-B1-1.2.1-16-1-CSF', '459903100-B1-17-2-1.2.1-16-1-CSF'] as $codigo) {
            $this->assertSame($codigo, RubroDependencia::desdeCodigo($codigo)?->original());
        }
        $this->assertSame('17-2', RubroDependencia::desdeCodigo('459903100-B1-17-2-1.2.1-16-1-CSF')?->meta);
        $this->assertNull(RubroDependencia::desdeCodigo('2.1.1.01-1.2.1'));
    }
}
