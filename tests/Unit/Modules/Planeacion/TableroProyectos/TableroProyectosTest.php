<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\TableroProyectos;

use App\Pdf\Issuer;
use Modules\Planeacion\MetasPlan\ClasificacionIndicador;
use Modules\Planeacion\MetasPlan\MetaPlan;
use Modules\Planeacion\RadiografiaProyecto\EstadoCuadre;
use Modules\Planeacion\SeguimientoPdt\FuenteDeMeta;
use Modules\Planeacion\SeguimientoPdt\GrupoSeguimiento;
use Modules\Planeacion\SeguimientoPdt\MetaSeguida;
use Modules\Planeacion\SeguimientoPdt\ProyectoDeMeta;
use Modules\Planeacion\SeguimientoPdt\SeguimientoPdt;
use Modules\Planeacion\SeguimientoPdt\SeguimientoSearch;
use Modules\Planeacion\TableroProyectos\ProyectoTablero;
use Modules\Planeacion\TableroProyectos\TableroProyectos;
use Modules\Planeacion\TableroProyectos\TableroProyectosPdf;
use PHPUnit\Framework\TestCase;

/**
 * El proyecto 111 va en la meta 1.1 (50 %) y comparte la 1.2 (superada) con el
 * 222. La 2.1 no tiene programación en 2026, y nadie la tiene en 2025.
 */
final class TableroProyectosTest extends TestCase
{
    private const array PLAN = ['id' => 1, 'nombre' => 'PLAN', 'vigencias' => ['2025', '2026', '2027']];

    /** @param  array<string, string>  $filtros */
    private static function tablero(array $filtros = [], ?array $cuadres = ['111' => EstadoCuadre::Problemas, '222' => EstadoCuadre::Cuadrado, '999' => EstadoCuadre::Cuadrado]): TableroProyectos
    {
        $search = SeguimientoSearch::fromInput($filtros, [self::PLAN], '2026-12-29');
        $metas = [
            self::meta('1.1', '01', ['2026' => 10.0, '2027' => 10.0], ['2026' => ['111' => 5.0]], [self::proyecto('111', 100, 80, 40)], $search),
            self::meta('1.2', '01', ['2026' => 4.0], ['2026' => ['111' => 2.0, '222' => 6.0]], [self::proyecto('111', 300, 300, 200), self::proyecto('222', 600, 0, 0)], $search),
            self::meta('2.1', '02', ['2027' => 3.0], [], [], $search),
        ];

        return new TableroProyectos(new SeguimientoPdt($search, self::PLAN, $metas), $cuadres);
    }

    /**
     * @param  array<array-key, float>  $programado
     * @param  array<array-key, array<array-key, float>>  $certificado
     * @param  list<ProyectoDeMeta>  $proyectos
     */
    private static function meta(string $codigo, string $sector, array $programado, array $certificado, array $proyectos, SeguimientoSearch $search): MetaSeguida
    {
        return new MetaSeguida(
            new MetaPlan(1, "{$sector}0100", $codigo, "Meta {$codigo}", 'Número', true, true, 0.0, array_sum($programado), $programado, $certificado, ['1' => 'SOCIAL']),
            new ClasificacionIndicador($sector, "Sector {$sector}", "{$sector}01", 'Programa', '', '', '', ''),
            $search->vigencia,
            $proyectos,
        );
    }

    private static function proyecto(string $bpin, float $definitivo, float $comprometido, float $obligado): ProyectoDeMeta
    {
        $valores = ['banco' => $definitivo, 'definitivo' => $definitivo, 'certificado' => $comprometido, 'cdp' => $comprometido, 'rp' => $comprometido, 'cxp' => $obligado, 'egreso' => $obligado];

        return new ProyectoDeMeta($bpin, "PROYECTO {$bpin}", 'Obras', '2026', 0.0, false, $valores, [new FuenteDeMeta('1.2.4.3.03', 'SGP', 'CSF', false, $valores)]);
    }

    public function test_los_totales_son_los_del_seguimiento(): void
    {
        $tablero = self::tablero();
        $datos = $tablero->toArray();
        $valores = $tablero->seguimiento->total()->valores();

        $this->assertSame([1000.0, 240.0, 760.0, 0.24], [$datos['total']['definitivo'], $datos['total']['obligado'], $datos['total']['desvio'], $datos['total']['ejecucion']]);
        $this->assertSame([$valores['definitivo'], $valores['rp'], $valores['cxp']], [$datos['total']['definitivo'], $datos['total']['compromisos'], $datos['total']['obligado']]);
        $this->assertSame([$tablero->seguimiento->total()->avance(), 3, 2, 2], [$datos['total']['avance'], $datos['total']['metas'], $datos['total']['programadas'], $datos['total']['proyectos']]);
        // Cada parte suma lo mismo.
        foreach ([$datos['grupos']['linea'], $datos['grupos']['sector'], $datos['grupos']['responsable'], $datos['tipos'], $datos['proyectos']] as $filas) {
            $this->assertSame([1000.0, 760.0], [array_sum(array_column($filas, 'definitivo')), array_sum(array_column($filas, 'desvio'))]);
        }
    }

    public function test_un_proyecto_junta_sus_metas(): void
    {
        $proyectos = self::tablero()->proyectos();

        // Primero el de más presupuesto. El 222 solo tiene la compartida, que va completa.
        $this->assertSame([['222', 1, 1, 1.0, 600.0, 100.0], ['111', 2, 1, 0.75, 400.0, 15.0]], array_map(static fn (ProyectoTablero $proyecto): array => [
            $proyecto->bpin, $proyecto->metas()->cantidad(), $proyecto->compartidas(), $proyecto->metas()->avance(), $proyecto->valores()['definitivo'], $proyecto->brecha(),
        ], $proyectos));
        $this->assertSame(['PROYECTO 111', 'Obras', '2026'], [$proyectos[1]->nombre(), $proyectos[1]->responsable(), $proyectos[1]->vigencia()]);
    }

    public function test_cada_vigencia_con_su_programacion(): void
    {
        $vigencias = self::tablero()->toArray()['vigencias'];

        // Sin programación no es 0 %, y 2027 todavía no empieza.
        $this->assertSame([['2025', true, 0, null, 'sin_programacion'], ['2026', true, 2, 0.75, 'satisfactorio'], ['2027', false, 2, 0.0, 'critico']], array_map(
            static fn (array $fila): array => [$fila['vigencia'], $fila['empezada'], $fila['programadas'], $fila['avance'], $fila['rango']],
            $vigencias,
        ));
    }

    public function test_cada_grupo_con_la_vigencia_y_el_cuatrienio(): void
    {
        $sectores = self::tablero()->toArray()['grupos']['sector'];

        // Del cuatrienio, la 1.1 lleva 5 de 20 y la 1.2 cuenta como 100 %.
        $this->assertSame([['01 - Sector 01', 0.75, 0.625], ['02 - Sector 02', null, 0.0]], array_map(static fn (array $fila): array => [$fila['nombre'], $fila['avance'], $fila['cuatrienio']], $sectores));
    }

    public function test_los_filtros_del_seguimiento_reducen_todo(): void
    {
        $filtrado = self::tablero(['texto' => 'Meta 1.1'])->toArray();
        $this->assertSame([100.0, 1, ['111']], [$filtrado['total']['definitivo'], $filtrado['total']['metas'], array_column($filtrado['proyectos'], 'bpin')]);
        $this->assertSame([1, 0, 0], array_column($filtrado['cuadre'], 'cantidad'));

        // El rango elegido es el de la vigencia, aunque en el cuatrienio la meta esté en otro.
        $bajo = self::tablero(['estado' => 'bajo']);
        $this->assertSame([1, 0.25], [$bajo->totalCuatrienio()->cantidad(), $bajo->totalCuatrienio()->avance()]);
        $this->assertSame([], self::tablero(['sector' => '99'])->proyectos());
    }

    public function test_el_estado_de_cuadre_solo_cuenta_los_proyectos_del_tablero(): void
    {
        $this->assertSame([['E', 1], ['D', 0], ['C', 1]], array_map(static fn (array $fila): array => [$fila['estado']->value, $fila['cantidad']], self::tablero()->cuadre()));
        $this->assertNull(self::tablero(['vigencia' => 'todas'], null)->toArray()['cuadre']);
    }

    public function test_cada_rango_tiene_su_color(): void
    {
        $colores = array_column(self::tablero()->toArray()['rangos'], 'color');

        $this->assertCount(6, array_unique($colores));
    }

    public function test_el_pdf(): void
    {
        $impreso = static function (TableroProyectos $tablero, array $meses, GrupoSeguimiento $grupo): string {
            $pdf = new TableroProyectosPdf(new Issuer('Municipio', '1'), $tablero, $meses, $grupo);
            $pdf->setCompression(false);

            return $pdf->render()->Output('', 'S');
        };
        $mes = ['mes' => 'Enero'] + TableroProyectos::valores(self::tablero()->total()->valores());

        $texto = $impreso(self::tablero(), [$mes, $mes], GrupoSeguimiento::Sector);
        foreach (['1,000.00', '760.00', '75.00 %', '222', 'Enero', 'Sector 02', 'Satisfactorio'] as $esperado) {
            $this->assertStringContainsString($esperado, $texto);
        }
        // El cuatrienio, sin meses ni cuadre, y un filtro que no deja nada.
        $this->assertStringNotContainsString('Enero', $impreso(self::tablero(['vigencia' => 'todas'], null), [], GrupoSeguimiento::Linea));
        $this->assertStringContainsString('%PDF', $impreso(self::tablero(['sector' => '99']), [], GrupoSeguimiento::Linea));
    }
}
