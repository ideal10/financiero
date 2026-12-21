<?php

declare(strict_types=1);

namespace Modules\Presupuesto\PresupuestoInicial;

use Illuminate\Database\Connection;
use Modules\Presupuesto\Modificaciones\InvalidModificacion;
use Modules\Presupuesto\Modificaciones\SeccionRed;

/**
 * Lo capturado del presupuesto inicial de una vigencia, para la pantalla
 * Captura de presupuesto inicial: el total de ingresos, de gastos de
 * funcionamiento y deuda, de inversión y el cuadre por fuente, como lo
 * calculaba la Diferencia entre fuentes legacy (fuenteModel::dataFuentes()
 * de presupuesto_ccpet/diferenciaFuentes, borrado). Lo usan la Captura de
 * presupuesto inicial y la nueva Diferencia entre fuentes (ReporteDiferenciaFuentes).
 *
 * Se conserva de esa pantalla, cada cosa con su prueba:
 * - los ingresos son los de `ccpetinicialing` de la base propia;
 * - los gastos se suman en todas las bases de la red: `ccpetinicialgastosfun`
 *   y, de inversión, `valorcsf + valorssf` de
 *   `ccpproyectospresupuesto_presupuesto` de los proyectos de la vigencia en
 *   estado S;
 * - cada suma por fuente (de cada tabla y base) se redondea a dos
 *   decimales antes de acumularla, así la diferencia es la resta de lo que
 *   se muestra;
 * - la fuente es lo que va antes del primer "_" y su nombre, el de
 *   `ccpet_fuentes_cuipo`; las fuentes van ordenadas por código.
 *
 * Cada fuente trae además sus gastos separados en funcionamiento y deuda e
 * inversión (la legacy solo daba el total), para saber dónde corregirla.
 *
 * Una base de la red que no se puede abrir no detiene el resumen: queda en
 * `sin_leer` y la pantalla lo avisa.
 */
final readonly class ResumenPresupuestoInicialQuery
{
    /**
     * @param  list<SeccionRed>  $secciones  las bases de la red (la propia incluida)
     */
    public function __construct(private Connection $propia, private array $secciones)
    {
    }

    /**
     * @return list<string> las vigencias no bloqueadas, de la más reciente
     */
    public function vigencias(): array
    {
        return $this->propia->table('admbloqueoanio')->where('bloqueado', 'N')->orderByDesc('anio')->pluck('anio')
            ->map(fn ($anio): string => (string) $anio)->all();
    }

    /**
     * @return array{
     *     ingresos: float, funcionamiento: float, inversion: float, gastos: float, diferencia: float,
     *     fuentes: list<array{codigo: string, nombre: string, ingresos: float, funcionamiento: float, inversion: float, gastos: float, diferencia: float}>,
     *     fuentes_descuadradas: int, sin_leer: list<string>
     * }
     */
    public function resumen(string $vigencia): array
    {
        $fuentes = [];
        $sumar = function (string $fuente, string $lado, float $valor) use (&$fuentes): void {
            $codigo = explode('_', $fuente)[0];
            $fuentes[$codigo] ??= ['ingresos' => 0.0, 'funcionamiento' => 0.0, 'inversion' => 0.0];
            $fuentes[$codigo][$lado] += $valor;
        };

        $ingresos = 0.0;
        foreach ($this->propia->table('ccpetinicialing')->where('vigencia', $vigencia)->groupBy('fuente')->selectRaw('fuente, SUM(valor) AS valor')->get() as $fila) {
            $ingresos += round((float) $fila->valor, 2);
            $sumar((string) $fila->fuente, 'ingresos', round((float) $fila->valor, 2));
        }

        $funcionamiento = 0.0;
        $inversion = 0.0;
        $sinLeer = [];
        foreach ($this->secciones as $seccion) {
            try {
                $base = $seccion->conexion();
            } catch (InvalidModificacion) {
                $sinLeer[] = $seccion->codigo.' - '.$seccion->nombre;

                continue;
            }
            foreach ($base->table('ccpetinicialgastosfun')->where('vigencia', $vigencia)->groupBy('fuente')->selectRaw('fuente, SUM(valor) AS valor')->get() as $fila) {
                $funcionamiento += round((float) $fila->valor, 2);
                $sumar((string) $fila->fuente, 'funcionamiento', round((float) $fila->valor, 2));
            }
            $proyectos = $base->table('ccpproyectospresupuesto as cab')
                ->join('ccpproyectospresupuesto_presupuesto as det', 'cab.id', '=', 'det.codproyecto')
                ->where('cab.vigencia', $vigencia)->where('cab.estado', 'S')
                ->groupBy('det.id_fuente')->selectRaw('det.id_fuente AS fuente, SUM(det.valorcsf + det.valorssf) AS valor')->get();
            foreach ($proyectos as $fila) {
                $inversion += round((float) $fila->valor, 2);
                $sumar((string) $fila->fuente, 'inversion', round((float) $fila->valor, 2));
            }
        }

        ksort($fuentes, SORT_STRING);
        $nombres = $fuentes === [] ? [] : $this->propia->table('ccpet_fuentes_cuipo')->whereIn('codigo_fuente', array_map('strval', array_keys($fuentes)))
            ->orderBy('codigo_fuente')->get(['codigo_fuente', 'nombre'])
            ->reduce(fn (array $carry, object $f): array => $carry + [(string) $f->codigo_fuente => (string) $f->nombre], []);
        $lista = [];
        foreach ($fuentes as $codigo => $valores) {
            $lista[] = [
                'codigo' => (string) $codigo,
                'nombre' => $nombres[(string) $codigo] ?? '',
                'ingresos' => round($valores['ingresos'], 2),
                'funcionamiento' => round($valores['funcionamiento'], 2),
                'inversion' => round($valores['inversion'], 2),
                'gastos' => round($valores['funcionamiento'] + $valores['inversion'], 2),
                'diferencia' => round($valores['ingresos'] - $valores['funcionamiento'] - $valores['inversion'], 2),
            ];
        }

        return [
            'ingresos' => round($ingresos, 2),
            'funcionamiento' => round($funcionamiento, 2),
            'inversion' => round($inversion, 2),
            'gastos' => round($funcionamiento + $inversion, 2),
            'diferencia' => round($ingresos - $funcionamiento - $inversion, 2),
            'fuentes' => $lista,
            'fuentes_descuadradas' => count(array_filter($lista, fn (array $f): bool => abs($f['diferencia']) >= 0.005)),
            'sin_leer' => $sinLeer,
        ];
    }
}
