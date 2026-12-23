<?php

declare(strict_types=1);

namespace Modules\Planeacion\LineasEstrategicas;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Busca y lee líneas estratégicas, y dice en qué planes indicativos están.
 */
final readonly class LineasEstrategicasRepository
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * Una página de resultados: el plan más reciente primero y, en cada uno,
     * la prioridad mayor primero.
     *
     * @return array{filas: list<array<string, int|string>>, total: int, paginas: int, pagina: int}
     */
    public function buscar(FiltrosLineas $filtros): array
    {
        $consulta = $this->db->table('plan_eje_estrategico as e')
            ->join('plan_pdt as p', 'p.id', '=', 'e.pdt_id')
            ->join('para_periodos_gobierno as pg', 'pg.id', '=', 'p.periodo_gobierno_id')
            ->when($filtros->codigo !== '', static fn (Builder $q): Builder => $q->where('e.id', 'like', addcslashes($filtros->codigo, '\\%_').'%'))
            ->when($filtros->planId > 0, static fn (Builder $q): Builder => $q->where('e.pdt_id', $filtros->planId))
            ->when($filtros->texto !== '', static function (Builder $q) use ($filtros): void {
                $texto = '%'.addcslashes($filtros->texto, '\\%_').'%';
                $q->where(static fn (Builder $o): Builder => $o
                    ->where('e.nombre', 'like', $texto)
                    ->orWhere('e.descripcion', 'like', $texto)
                    ->orWhere('p.nombre_pdt', 'like', $texto));
            })
            ->when($filtros->estado !== '', static fn (Builder $q): Builder => $q->where('e.estado', $filtros->estado));

        $total = (clone $consulta)->count();
        $paginas = $filtros->porPagina === 0 ? 1 : max(1, (int) ceil($total / $filtros->porPagina));
        $pagina = min($filtros->pagina, $paginas);
        if ($filtros->porPagina > 0) {
            $consulta->forPage($pagina, $filtros->porPagina);
        }

        $filas = $consulta
            ->select(['e.*', 'p.nombre_pdt'])
            ->selectRaw("CONCAT(pg.vigencia_inicial, ' - ', pg.vigencia_final) AS periodo")
            ->orderByDesc('e.pdt_id')->orderBy('e.prioridad')->orderByDesc('e.id')
            ->get()->all();

        return [
            'filas' => array_map(static fn (object $fila): array => [
                'id' => (int) $fila->id,
                ...LineaEstrategica::fromRow($fila)->toArray(),
                'nombre_plan' => (string) $fila->nombre_pdt,
                'periodo' => (string) $fila->periodo,
            ], $filas),
            'total' => $total,
            'paginas' => $paginas,
            'pagina' => $pagina,
        ];
    }

    public function encontrar(int $id): ?LineaEstrategica
    {
        $fila = $this->db->table('plan_eje_estrategico')->where('id', $id)->first();

        return $fila === null ? null : LineaEstrategica::fromRow($fila);
    }

    /**
     * Los ids del anterior y el siguiente, activos o no; 0 si no hay.
     *
     * @return array{anterior: int, siguiente: int}
     */
    public function vecinos(int $id): array
    {
        return [
            'anterior' => (int) $this->db->table('plan_eje_estrategico')->where('id', '<', $id)->max('id'),
            'siguiente' => (int) $this->db->table('plan_eje_estrategico')->where('id', '>', $id)->min('id'),
        ];
    }

    /**
     * Los planes que se pueden elegir: los activos y, al editar, el que ya tiene.
     *
     * @return list<array{id: int, nombre: string}>
     */
    public function planes(int $actual = 0): array
    {
        return array_map(
            static fn (object $fila): array => ['id' => (int) $fila->id, 'nombre' => "{$fila->nombre_pdt} ({$fila->vigencia_inicial} - {$fila->vigencia_final})"],
            $this->db->table('plan_pdt as p')
                ->join('para_periodos_gobierno as pg', 'pg.id', '=', 'p.periodo_gobierno_id')
                ->where(static fn (Builder $q): Builder => $q->where('p.estado', 'S')->orWhere('p.id', $actual))
                ->orderByDesc('pg.vigencia_inicial')->orderByDesc('p.id')
                ->get(['p.id', 'p.nombre_pdt', 'pg.vigencia_inicial', 'pg.vigencia_final'])->all(),
        );
    }

    /**
     * Los planes indicativos que tienen la línea, activos o no.
     *
     * @return list<array{id: int, sector: string, programa: string, estado: string}>
     */
    public function planesIndicativos(int $id): array
    {
        return array_map(
            static fn (object $fila): array => [
                'id' => (int) $fila->id,
                'sector' => $fila->sector.' - '.$fila->nombre_sector,
                'programa' => $fila->programa.' - '.$fila->nombre_programa,
                'estado' => (string) $fila->estado,
            ],
            $this->db->table('plan_indicativo_cab as c')
                ->whereExists(static fn (Builder $q): Builder => $q->selectRaw('1')->from('plan_indicativo_det_lineas as dl')->whereColumn('dl.plan_id', 'c.id')->where('dl.linea_id', $id))
                ->select(['c.id', 'c.sector', 'c.programa', 'c.estado'])
                ->selectRaw('(SELECT s.nombre FROM ccpetsectores s WHERE s.codigo = c.sector LIMIT 1) AS nombre_sector')
                ->selectRaw('(SELECT g.nombre FROM ccpetprogramas g WHERE g.codigo = c.programa LIMIT 1) AS nombre_programa')
                ->orderByDesc('c.id')
                ->get()->all(),
        );
    }

    /**
     * Por qué la línea no puede pasar a otro plan de desarrollo, '' si puede:
     * los planes indicativos que la tienen son del plan actual.
     */
    public function motivoPlanFijo(int $id): string
    {
        $total = $this->db->table('plan_indicativo_det_lineas')->where('linea_id', $id)->distinct()->count('plan_id');

        return $total === 0 ? '' : "La línea no puede pasar a otro plan de desarrollo: ya está en {$total} plan(es) indicativo(s).";
    }
}
