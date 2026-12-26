<?php

declare(strict_types=1);

namespace Modules\Planeacion\BancoProyectos;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Planeacion\Documentos\Renglon;
use Modules\Planeacion\ModificacionProyecto\ModificacionProyectoRepository;
use Modules\Planeacion\ModificacionProyecto\NuevaModificacionProyecto;
use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;
use Modules\Presupuesto\Modificaciones\ActoModificable;
use Modules\Presupuesto\Modificaciones\LineaModificacion;
use Modules\Presupuesto\Modificaciones\TipoModificacion;

/**
 * Separa, una sola vez, los valores que el banco tenía en un solo número. Las
 * adiciones y los traslados se le sumaban a mano, y muchos recursos ya valen
 * lo mismo que su presupuesto definitivo: esos toman las partes de
 * Presupuesto. En los demás no se puede saber y todo queda como inicial, para
 * corregirlo en el banco.
 *
 * Después se aplican las modificaciones al proyecto que el valor no traía,
 * porque de ahí en adelante el banco las tiene todas (RecursosBanco).
 *
 * Presupuesto puede no guardar la meta: entonces se comparan juntas las metas
 * de una fuente, y las partes se reparten según el valor de cada una.
 */
final readonly class SeparacionValores
{
    /** El banco se escribía a mano, a veces sin centavos. */
    private const float TOLERANCIA = 1.0;

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array{separados: int, sin_separar: int}  recursos
     */
    public function separar(): array
    {
        return $this->db->transaction(function (): array {
            $this->db->table('plan_banco_proyectos_det')->update(['inicial' => $this->db->raw('valor')]);
            $recursos = $this->db->table('plan_banco_proyectos_det as d')->join('plan_banco_proyectos as b', 'b.id', '=', 'd.banco_proyecto_id')
                ->where('b.estado', 'S')->orderBy('d.id')->get(['d.*', 'b.bpin', 'b.dependencia'])->groupBy('vigencia');
            $enlazados = $this->db->table('ccpetacuerdos')->where('plan_acuerdo_id', '>', 0)->where('estado', '!=', ActoModificable::ANULADO)->pluck('plan_acuerdo_id', 'id_acuerdo')->all();
            $banco = new RecursosBanco($this->db);
            /** Los que ya traían los actos de Planeación que Presupuesto registró. */
            $conPlaneacion = [];
            $cuenta = ['separados' => 0, 'sin_separar' => 0];
            foreach ($recursos as $vigencia => $filas) {
                $propio = $this->presupuesto((string) $vigencia, array_keys($enlazados), false);
                $completo = $this->presupuesto((string) $vigencia, array_keys($enlazados), true);
                foreach ($filas->groupBy(static fn (\stdClass $fila): string => self::grupo($fila, $completo)) as $llave => $grupo) {
                    $total = round((float) $grupo->sum('valor'), 2);
                    $partes = null;
                    foreach ([$propio, $completo] as $n => $presupuesto) {
                        $candidato = $presupuesto[$llave] ?? new ValoresEjecucion();
                        if (abs($candidato->definitivo() - $total) < self::TOLERANCIA && ($total > 0 || count($grupo) === 1)) {
                            $partes = $candidato;
                            $conPlaneacion += $n === 1 ? array_fill_keys($grupo->pluck('id')->all(), true) : [];

                            break;
                        }
                    }
                    $cuenta[$partes === null ? 'sin_separar' : 'separados'] += count($grupo);
                    foreach ($partes === null ? [] : $grupo as $fila) {
                        $banco->guardar((int) $fila->id, self::parteDe($partes, $total > 0 ? (float) $fila->valor / $total : 1.0, (float) $fila->valor));
                    }
                }
            }
            $this->aplicarPlaneacion($banco, $recursos->map(static fn ($filas): array => $filas->all())->all(), array_values($enlazados), $conPlaneacion);

            return $cuenta;
        });
    }

    /**
     * @param  array<array-key, array<int, \stdClass>>  $recursos  por vigencia
     * @param  list<int>  $enlazados  actos de Planeación que Presupuesto registró
     * @param  array<int, true>  $conPlaneacion  recursos que ya traen los enlazados
     */
    private function aplicarPlaneacion(RecursosBanco $banco, array $recursos, array $enlazados, array $conPlaneacion): void
    {
        $repository = new ModificacionProyectoRepository($this->db);
        foreach ($this->db->table('plan_acuerdos')->where('estado', '!=', ActoModificable::ANULADO)->orderBy('id_acuerdo')->get(['id_acuerdo', 'vigencia']) as $acto) {
            foreach (TipoModificacion::cases() as $tipo) {
                $lineas = array_filter($repository->lineas($tipo, (int) $acto->id_acuerdo), static function (LineaModificacion $linea) use ($acto, $recursos, $enlazados, $conPlaneacion): bool {
                    $delProyecto = array_values(array_filter($recursos[$acto->vigencia] ?? [], static fn (\stdClass $fila): bool => (string) $fila->bpin === $linea->bpin && (string) $fila->dependencia === $linea->dependencia));
                    $recurso = RecursosBanco::recursoDe($linea, $delProyecto);

                    return $recurso === null || ! isset($conPlaneacion[$recurso->id]) || ! in_array((int) $acto->id_acuerdo, array_map(intval(...), $enlazados), true);
                });
                $banco->aplicar($tipo, array_values($lineas), (string) $acto->vigencia);
            }
        }
    }

    /**
     * El presupuesto de cada rubro de inversión, con y sin su meta.
     *
     * @param  list<int>  $enlazados  actos de Presupuesto que registran uno de Planeación
     * @return array<string, ValoresEjecucion>  "bpin|dependencia|" y Renglon::llaveRubro(); sin meta, la suma de todas
     */
    private function presupuesto(string $vigencia, array $enlazados, bool $conEnlazados): array
    {
        $valores = [];
        $sumar = static function (Builder $query, callable $columna) use (&$valores): void {
            foreach ($query->get() as $fila) {
                $rubro = Renglon::llaveRubro((string) $fila->indicador, (string) $fila->meta, (string) $fila->fuente, (string) $fila->medio_pago);
                foreach (array_unique([$rubro, Renglon::sinMeta($rubro)]) as $llave) {
                    $llave = "{$fila->bpin}|{$fila->dependencia}|{$llave}";
                    $valores[$llave] = ($valores[$llave] ?? new ValoresEjecucion())->con($columna($fila), (float) $fila->valor);
                }
            }
        };
        foreach (['CSF' => 'pp.valorcsf', 'SSF' => 'pp.valorssf'] as $medioPago => $columna) {
            $sumar($this->db->table('ccpproyectospresupuesto as p')->join('ccpproyectospresupuesto_presupuesto as pp', 'pp.codproyecto', '=', 'p.id')
                ->where('p.vigencia', $vigencia)->where('pp.vigencia_gasto', NuevaModificacionProyecto::VIGENCIA_GASTO)
                ->select('p.codigo as bpin', 'p.idunidadej as dependencia', 'pp.indicador_producto as indicador', 'pp.metas as meta', 'pp.id_fuente as fuente', $columna.' as valor')
                ->selectRaw('? as medio_pago', [$medioPago]), static fn (): string => 'inicial');
        }
        foreach (TipoModificacion::cases() as $tipo) {
            $sumar(
                $this->db->table($tipo->tabla())->where('vigencia', $vigencia)->where('codigo_vigenciag', NuevaModificacionProyecto::VIGENCIA_GASTO)->where('bpim', '!=', '')
                ->when(! $conEnlazados, static fn (Builder $query): Builder => $query->whereNotIn('id_acuerdo', $enlazados))
                ->select('bpim as bpin', 'seccion_presupuestal as dependencia', 'programatico as indicador', 'meta', 'fuente', 'medio_pago', 'valor', $tipo->columnaTipo().' as lado'),
                static fn (\stdClass $fila): string => RecursosBanco::columna($tipo, (string) $fila->lado)
            );
        }

        return $valores;
    }

    /**
     * El rubro de Presupuesto con el que se compara: con la meta, si allá la tiene.
     *
     * @param  array<string, ValoresEjecucion>  $presupuesto
     */
    private static function grupo(\stdClass $fila, array $presupuesto): string
    {
        $proyecto = "{$fila->bpin}|{$fila->dependencia}|";
        $rubro = Renglon::llaveRubro((string) $fila->indicador, (string) $fila->meta, (string) $fila->fuente, (string) $fila->medio_pago);

        return $proyecto.(isset($presupuesto[$proyecto.$rubro]) ? $rubro : Renglon::sinMeta($rubro));
    }

    /** La parte de un recurso; lo que falte para su valor, por redondeo, va a la mayor de las que suman. */
    private static function parteDe(ValoresEjecucion $partes, float $proporcion, float $valor): ValoresEjecucion
    {
        $suya = new ValoresEjecucion(...array_map(static fn (float $parte): float => round($parte * $proporcion, 2), RecursosBanco::partes($partes)));
        $suman = ['inicial' => $suya->inicial, 'adicion' => $suya->adicion, 'credito' => $suya->credito];
        arsort($suman);

        return $suya->con((string) array_key_first($suman), round($valor - $suya->definitivo(), 2));
    }
}
