<?php

declare(strict_types=1);

namespace Modules\Presupuesto\CreacionRubros;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Lo que se elige al crear un rubro, una página a la vez, como lo buscaban
 * los modales de la pantalla legacy (HelperPaginacion): cuentas de gastos e
 * ingresos, fuentes, proyectos del banco, sus indicadores y sus metas; y
 * las listas de dependencias y vigencias del gasto.
 *
 * Se conserva de la legacy, cada cosa con su prueba:
 * - cuentas de gastos: de tipo C, de la última versión de `cuentasccpet`;
 * - cuentas de ingresos: las seleccionadas por la entidad
 *   (`cuentasingresosccpetseleccionadas`), de la última versión, de
 *   cualquier tipo;
 * - cuentas y proyectos se buscan por el comienzo del código o del nombre;
 *   las fuentes, en cualquier parte, y solo las de la versión 1;
 * - proyectos: los inscritos del banco, filtrados por sector y programa,
 *   el más reciente primero;
 * - indicadores: los del proyecto en `plan_banco_proyectos_det`, de
 *   cualquier vigencia (la legacy pedía la vigencia, pero por la
 *   precedencia de su OR no la aplicaba);
 * - metas: las del indicador en el proyecto inscrito, en la vigencia;
 * - dependencias: las activas de la vigencia.
 *
 * Diferencias deliberadas:
 * - los proyectos también se buscan por el comienzo del objeto (la legacy
 *   solo por BPIN);
 * - las cuentas de gastos son solo las marcadas para la dependencia en el
 *   catálogo de gastos (`cuentasgastosccpetseleccionadas`), con sus
 *   auxiliares de esa dependencia; la legacy listaba todas.
 *
 * @see docs/es/presupuesto/creacion-rubros.md
 */
final readonly class CatalogoCreacionQuery
{
    public const array LISTAS = ['cuentas_gastos', 'cuentas_ingresos', 'fuentes', 'proyectos', 'indicadores', 'metas'];

    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  array{sector?: string, programa?: string, proyecto?: int, indicador?: string, dependencia?: string}  $filtros
     *
     * @throws InvalidCreacionRubro si se buscan cuentas de gastos sin dependencia
     * @return array{filas: list<array<string, string>>, total: int, paginas: int}
     */
    public function buscar(string $lista, string $texto, array $filtros, string $vigencia, int $pagina, int $porPagina): array
    {
        $consulta = match ($lista) {
            'cuentas_gastos' => $this->cuentasGastos($texto, $filtros['dependencia'] ?? ''),
            'cuentas_ingresos' => $this->cuentasIngresos($texto),
            'fuentes' => $this->fuentes($texto),
            'proyectos' => $this->proyectos($texto, $filtros['sector'] ?? '', $filtros['programa'] ?? ''),
            'indicadores' => $this->indicadores((int) ($filtros['proyecto'] ?? 0), $texto),
            'metas' => $this->metas((int) ($filtros['proyecto'] ?? 0), $filtros['indicador'] ?? '', $texto, $vigencia),
            default => throw new InvalidCreacionRubro('Lista no válida.'),
        };

        $total = (int) ($this->db->query()->fromSub($consulta, 'lista')->count());
        $porPagina = max(1, $porPagina);
        $pagina = max(1, $pagina);
        $filas = $consulta->offset(($pagina - 1) * $porPagina)->limit($porPagina)->get()
            ->map(fn (object $fila): array => array_map(fn (mixed $valor): string => (string) $valor, (array) $fila))
            ->all();

        return ['filas' => $filas, 'total' => $total, 'paginas' => max(1, (int) ceil($total / $porPagina))];
    }

    /**
     * Las dependencias activas de la vigencia, las vigencias del gasto (de
     * su última versión) y los sectores y programas del banco de proyectos.
     *
     * @return array{dependencias: list<array{codigo: string, nombre: string}>, vigencias: list<array{codigo: string, nombre: string}>, sectores: list<array{codigo: string, nombre: string}>, programas: list<array{codigo: string, nombre: string, sector: string}>}
     */
    public function listas(string $vigencia): array
    {
        $pares = fn (iterable $filas): array => array_values(array_map(
            fn (object $fila): array => array_map(fn (mixed $valor): string => (string) $valor, (array) $fila),
            is_array($filas) ? $filas : iterator_to_array($filas),
        ));

        return [
            'dependencias' => $pares($this->db->select("SELECT id_seccion_presupuestal AS codigo, nombre FROM pptoseccion_presupuestal WHERE estado = 'S' AND vigencia = ? ORDER BY id_seccion_presupuestal", [$vigencia])),
            'vigencias' => $pares($this->db->select('SELECT codigo, nombre FROM ccpet_vigenciadelgasto WHERE version = (SELECT MAX(version) FROM ccpet_vigenciadelgasto) ORDER BY codigo')),
            'sectores' => $pares($this->db->select('SELECT cab.sector AS codigo, MAX(se.nombre) AS nombre FROM plan_banco_proyectos cab
                INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
                INNER JOIN ccpetsectores se ON cab.sector = se.codigo GROUP BY cab.sector ORDER BY cab.sector')),
            'programas' => $pares($this->db->select('SELECT MAX(cab.sector) AS sector, cab.programa AS codigo, MAX(pro.nombre) AS nombre FROM plan_banco_proyectos cab
                INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
                GROUP BY cab.programa ORDER BY MAX(cab.sector), cab.programa')),
        ];
    }

    private function cuentasGastos(string $texto, string $dependencia): Builder
    {
        if ($dependencia === '') {
            throw new InvalidCreacionRubro('Primero elija la dependencia: las cuentas son las que tiene marcadas.');
        }

        return self::cuentasGastosDe($this->db, $dependencia)
            ->selectRaw("IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.codigo, CONCAT(t1.codigo, '-', t1.codigo_auxiliar)) AS codigo")
            ->selectRaw("IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.nombre, CONCAT(t1.nombre, '-', t1.nombre_auxiliar)) AS nombre")
            ->where(fn (Builder $q) => $q->where('t1.nombre', 'like', $texto.'%')->orWhere('t1.codigo', 'like', $texto.'%'))
            ->orderBy('t1.codigo')->orderBy('t1.codigo_auxiliar');
    }

    /**
     * Las cuentas de gastos de captura (tipo C, última versión) que la
     * dependencia tiene marcadas en el catálogo de gastos; un auxiliar, solo
     * si es de esa dependencia o no es de ninguna. Alias `t1`. También la usa
     * CreacionRubrosRecorder para revisar la cuenta.
     */
    public static function cuentasGastosDe(Connection $db, string $dependencia): Builder
    {
        return $db->table('cuentasccpet as t1')
            ->join('cuentasgastosccpetseleccionadas as t2', fn ($join) => $join
                ->whereRaw("t2.codigo = IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.codigo, CONCAT(t1.codigo, '-', t1.codigo_auxiliar))")
                ->where('t2.dependencia', '=', $dependencia))
            ->whereRaw('t1.version = (SELECT MAX(version) FROM cuentasccpet)')
            ->where('t1.tipo', 'C')
            ->where(fn (Builder $q) => $q->whereNull('t1.codigo_auxiliar')->orWhere('t1.codigo_auxiliar', '')->orWhereIn('t1.dependencia', ['', $dependencia])->orWhereNull('t1.dependencia'));
    }

    private function cuentasIngresos(string $texto): Builder
    {
        return $this->db->table('cuentasingresosccpet as t1')
            ->join('cuentasingresosccpetseleccionadas as t2', 't1.codigo', '=', 't2.codigo')
            ->selectRaw("IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.codigo, CONCAT(t1.codigo, '-', t1.codigo_auxiliar)) AS codigo")
            ->selectRaw("IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.nombre, CONCAT(t1.nombre, '-', t1.nombre_auxiliar)) AS nombre")
            ->addSelect('t1.tipo')
            ->whereRaw('t1.version = (SELECT MAX(version) FROM cuentasingresosccpet)')
            ->where(fn (Builder $q) => $q->where('t1.nombre', 'like', $texto.'%')->orWhere('t1.codigo', 'like', $texto.'%'))
            ->orderBy('t1.codigo')->orderBy('t1.codigo_auxiliar');
    }

    private function fuentes(string $texto): Builder
    {
        return $this->db->table('ccpet_fuentes_cuipo')
            ->select(['codigo_fuente as codigo', 'nombre'])
            ->where('version', '1')
            ->where(fn (Builder $q) => $q->where('codigo_fuente', 'like', '%'.$texto.'%')->orWhere('nombre', 'like', '%'.$texto.'%'))
            ->orderBy('codigo_fuente');
    }

    private function proyectos(string $texto, string $sector, string $programa): Builder
    {
        return $this->db->table('plan_banco_proyectos as cab')
            ->join('plan_pdt as pdt', 'cab.pdt_id', '=', 'pdt.id')
            ->join('ccpetprogramas as pro', 'cab.programa', '=', 'pro.codigo')
            ->join('ccpetsectores as se', 'cab.sector', '=', 'se.codigo')
            ->selectRaw('MAX(cab.id) AS id, cab.bpin AS codigo, MAX(cab.objeto) AS nombre, cab.sector, MAX(se.nombre) AS nombre_sector, cab.programa, MAX(pro.nombre) AS nombre_programa')
            ->where('cab.inscrito', 1)
            ->where('cab.sector', 'like', $sector.'%')
            ->where('cab.programa', 'like', $programa.'%')
            ->where(fn (Builder $q) => $q->where('cab.bpin', 'like', $texto.'%')->orWhere('cab.objeto', 'like', $texto.'%'))
            ->groupBy(['cab.bpin', 'cab.seccion', 'cab.dependencia', 'cab.sector', 'cab.programa'])
            ->orderByDesc('id');
    }

    private function indicadores(int $proyecto, string $texto): Builder
    {
        return $this->db->table('plan_banco_proyectos_det as det')
            ->join('ccpetproductos as ind', 'ind.codigo_indicador', '=', 'det.indicador')
            ->selectRaw('det.indicador AS codigo, MAX(ind.indicador_producto) AS nombre')
            ->where('det.banco_proyecto_id', $proyecto)
            ->where(fn (Builder $q) => $q->where('det.indicador', 'like', $texto.'%')->orWhere('ind.indicador_producto', 'like', $texto.'%'))
            ->groupBy('det.indicador')
            ->orderBy('det.indicador');
    }

    private function metas(int $proyecto, string $indicador, string $texto, string $vigencia): Builder
    {
        return $this->db->table('plan_banco_proyectos_det as det')
            ->join('plan_inscripcion_proyectos as ins', 'det.banco_proyecto_id', '=', 'ins.banco_proyecto_id')
            ->join('plan_banco_proyectos as pro', 'pro.id', '=', 'det.banco_proyecto_id')
            ->leftJoin('plan_indicativo_cab as pic', 'pic.pdt_id', '=', 'pro.pdt_id')
            ->leftJoin('plan_indicativo_det_metas as m', fn ($join) => $join->on('m.plan_id', '=', 'pic.id')->on('m.indicador', '=', 'det.indicador')->on('m.codigo', '=', 'det.meta'))
            ->selectRaw("det.meta AS codigo, COALESCE(MAX(m.nombre), '') AS nombre")
            ->where('det.indicador', $indicador)
            ->where('det.banco_proyecto_id', $proyecto)
            ->where('det.meta', 'like', $texto.'%')
            ->where('det.vigencia', $vigencia)
            ->groupBy('det.meta')
            ->orderBy('det.meta');
    }
}
