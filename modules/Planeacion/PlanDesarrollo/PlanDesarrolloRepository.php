<?php

declare(strict_types=1);

namespace Modules\Planeacion\PlanDesarrollo;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Planeacion\LineasEstrategicas\LineaEstrategica;

/**
 * Busca y lee planes de desarrollo, con el resumen de lo que ya se cargó en
 * cada uno.
 */
final readonly class PlanDesarrolloRepository
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * Una página de resultados, el periodo más reciente primero.
     *
     * @return array{filas: list<array<string, int|string>>, total: int, paginas: int, pagina: int}
     */
    public function buscar(FiltrosPlanes $filtros): array
    {
        $consulta = $this->db->table('plan_pdt as p')
            ->join('para_periodos_gobierno as pg', 'pg.id', '=', 'p.periodo_gobierno_id')
            ->when($filtros->codigo !== '', static fn (Builder $q): Builder => $q->where('p.id', 'like', addcslashes($filtros->codigo, '\\%_').'%'))
            ->when($filtros->texto !== '', static function (Builder $q) use ($filtros): void {
                $texto = '%'.addcslashes($filtros->texto, '\\%_').'%';
                $q->where(static fn (Builder $o): Builder => $o
                    ->where('p.nombre_pdt', 'like', $texto)
                    ->orWhere('p.nombre_mandatario', 'like', $texto)
                    ->orWhereRaw("CONCAT(pg.vigencia_inicial, ' - ', pg.vigencia_final) LIKE ?", [$texto]));
            })
            ->when($filtros->estado !== '', static fn (Builder $q): Builder => $q->where('p.estado', $filtros->estado));

        $total = (clone $consulta)->count();
        $paginas = $filtros->porPagina === 0 ? 1 : max(1, (int) ceil($total / $filtros->porPagina));
        $pagina = min($filtros->pagina, $paginas);
        if ($filtros->porPagina > 0) {
            $consulta->forPage($pagina, $filtros->porPagina);
        }

        $filas = $consulta
            ->select(['p.id', 'p.nombre_pdt', 'p.nombre_mandatario', 'p.fecha_inicio', 'p.fecha_final', 'p.estado'])
            ->selectRaw("CONCAT(pg.vigencia_inicial, ' - ', pg.vigencia_final) AS periodo")
            ->selectRaw("(SELECT COUNT(*) FROM plan_eje_estrategico e WHERE e.pdt_id = p.id AND e.estado = 'S') AS lineas")
            ->selectRaw("(SELECT COUNT(*) FROM plan_banco_proyectos b WHERE b.pdt_id = p.id AND b.estado = 'S') AS proyectos")
            ->orderByDesc('pg.vigencia_inicial')->orderByDesc('p.id')
            ->get()->all();

        return [
            'filas' => array_map(static fn (object $fila): array => [
                'id' => (int) $fila->id,
                'nombre' => (string) $fila->nombre_pdt,
                'mandatario' => (string) $fila->nombre_mandatario,
                'periodo' => (string) $fila->periodo,
                'fecha_inicio' => (string) $fila->fecha_inicio,
                'fecha_final' => (string) $fila->fecha_final,
                'lineas' => (int) $fila->lineas,
                'proyectos' => (int) $fila->proyectos,
                'estado' => (string) $fila->estado,
            ], $filas),
            'total' => $total,
            'paginas' => $paginas,
            'pagina' => $pagina,
        ];
    }

    public function encontrar(int $id): ?PlanDesarrollo
    {
        $fila = $this->db->table('plan_pdt')->where('id', $id)->first();

        return $fila === null ? null : PlanDesarrollo::fromRow($fila);
    }

    /**
     * Los ids del anterior y el siguiente, activos o no; 0 si no hay.
     *
     * @return array{anterior: int, siguiente: int}
     */
    public function vecinos(int $id): array
    {
        return [
            'anterior' => (int) $this->db->table('plan_pdt')->where('id', '<', $id)->max('id'),
            'siguiente' => (int) $this->db->table('plan_pdt')->where('id', '>', $id)->min('id'),
        ];
    }

    /**
     * Los periodos que se pueden elegir: los activos y, al editar, el que ya tiene.
     *
     * @return list<array{id: int, nombre: string, vigencia_inicial: int, vigencia_final: int}>
     */
    public function periodos(int $actual = 0): array
    {
        return array_map(
            static fn (object $fila): array => [
                'id' => (int) $fila->id,
                'nombre' => $fila->vigencia_inicial.' - '.$fila->vigencia_final,
                'vigencia_inicial' => (int) $fila->vigencia_inicial,
                'vigencia_final' => (int) $fila->vigencia_final,
            ],
            $this->db->table('para_periodos_gobierno')
                ->where(static fn (Builder $q): Builder => $q->where('estado', 'S')->orWhere('id', $actual))
                ->orderByDesc('vigencia_inicial')->orderByDesc('id')
                ->get()->all(),
        );
    }

    /** El representante legal de la entidad, que se propone como mandatario. */
    public function representante(): string
    {
        return (string) $this->db->table('configbasica')->value('representante');
    }

    /**
     * Por qué no se puede cambiar el periodo, '' si se puede: las metas y los
     * proyectos se programaron en sus años. Cuentan también los inactivos.
     */
    public function motivoPeriodoFijo(int $id): string
    {
        $indicativos = $this->db->table('plan_indicativo_cab')->where('pdt_id', $id)->count();
        $proyectos = $this->db->table('plan_banco_proyectos')->where('pdt_id', $id)->count();
        if ($indicativos + $proyectos === 0) {
            return '';
        }

        return "El periodo no se puede cambiar: ya hay {$indicativos} plan(es) indicativo(s) y {$proyectos} proyecto(s) programados en sus años.";
    }

    /**
     * Lo activo que impide inactivar el plan, para el mensaje.
     *
     * @return list<string>
     */
    public function usosActivos(int $id): array
    {
        $usos = [];
        foreach ([
            'plan_eje_estrategico' => 'línea(s) estratégica(s)',
            'plan_indicativo_cab' => 'plan(es) indicativo(s)',
            'plan_banco_proyectos' => 'proyecto(s) en banco',
        ] as $tabla => $nombre) {
            $total = $this->db->table($tabla)->where('pdt_id', $id)->where('estado', 'S')->count();
            if ($total > 0) {
                $usos[] = "{$total} {$nombre}";
            }
        }

        return $usos;
    }

    /**
     * Lo activo que se cargó en el plan.
     *
     * @return array{totales: array<string, int|float>, lineas: list<array<string, int|string>>, planes_indicativos: list<array<string, int|string>>, proyectos: list<array<string, bool|float|int|string>>}
     */
    public function resumen(int $id): array
    {
        $lineas = array_map(static fn (object $fila): array => [
            'id' => (int) $fila->id,
            ...LineaEstrategica::fromRow($fila)->toArray(),
            'planes_indicativos' => (int) $fila->planes_indicativos,
        ], $this->db->table('plan_eje_estrategico as e')
            ->where('e.pdt_id', $id)->where('e.estado', 'S')
            ->select('e.*')
            ->selectRaw("(SELECT COUNT(DISTINCT dl.plan_id) FROM plan_indicativo_det_lineas dl INNER JOIN plan_indicativo_cab c ON c.id = dl.plan_id
                WHERE dl.linea_id = e.id AND c.estado = 'S') AS planes_indicativos")
            ->orderBy('e.prioridad')->orderBy('e.id')
            ->get()->all());

        $indicativos = array_map(static fn (object $fila): array => [
            'id' => (int) $fila->id,
            'sector' => $fila->sector.' - '.$fila->nombre_sector,
            'programa' => $fila->programa.' - '.$fila->nombre_programa,
            'indicadores' => (int) $fila->indicadores,
            'metas' => (int) $fila->metas,
        ], $this->db->table('plan_indicativo_cab as c')
            ->where('c.pdt_id', $id)->where('c.estado', 'S')
            ->select(['c.id', 'c.sector', 'c.programa'])
            // Subconsultas y no uniones: un código repetido en el catálogo repetiría el plan.
            ->selectRaw('(SELECT s.nombre FROM ccpetsectores s WHERE s.codigo = c.sector LIMIT 1) AS nombre_sector')
            ->selectRaw('(SELECT g.nombre FROM ccpetprogramas g WHERE g.codigo = c.programa LIMIT 1) AS nombre_programa')
            ->selectRaw('(SELECT COUNT(*) FROM plan_indicativo_det_indicadores i WHERE i.plan_id = c.id) AS indicadores')
            ->selectRaw('(SELECT COUNT(*) FROM plan_indicativo_det_metas m WHERE m.plan_id = c.id) AS metas')
            ->orderByDesc('c.id')
            ->get()->all());

        $proyectos = array_map(static fn (object $fila): array => [
            'id' => (int) $fila->id,
            'bpin' => (string) $fila->bpin,
            'nombre' => (string) $fila->objeto,
            'estado' => (string) $fila->estado_proyecto,
            'inscrito' => (int) $fila->inscrito === 1,
            'valor' => (float) $fila->valor,
        ], $this->db->table('plan_banco_proyectos as b')
            ->where('b.pdt_id', $id)->where('b.estado', 'S')
            ->select(['b.id', 'b.bpin', 'b.objeto', 'b.estado_proyecto', 'b.inscrito'])
            ->selectRaw('COALESCE((SELECT SUM(d.valor) FROM plan_banco_proyectos_det d WHERE d.banco_proyecto_id = b.id), 0) AS valor')
            ->orderByDesc('b.id')
            ->get()->all());

        return [
            'totales' => [
                'lineas' => count($lineas),
                'planes_indicativos' => count($indicativos),
                'indicadores' => array_sum(array_column($indicativos, 'indicadores')),
                'metas' => array_sum(array_column($indicativos, 'metas')),
                'proyectos' => count($proyectos),
                'inscritos' => count(array_filter(array_column($proyectos, 'inscrito'))),
                'valor' => array_sum(array_column($proyectos, 'valor')),
            ],
            'lineas' => $lineas,
            'planes_indicativos' => $indicativos,
            'proyectos' => $proyectos,
        ];
    }
}
