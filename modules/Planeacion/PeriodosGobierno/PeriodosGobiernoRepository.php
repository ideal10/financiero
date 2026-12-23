<?php

declare(strict_types=1);

namespace Modules\Planeacion\PeriodosGobierno;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Busca y lee periodos de gobierno, y dice dónde se usan.
 */
final readonly class PeriodosGobiernoRepository
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * Una página de resultados, el periodo más reciente primero.
     *
     * @return array{filas: list<array<string, int|string>>, total: int, paginas: int, pagina: int}
     */
    public function buscar(FiltrosPeriodos $filtros): array
    {
        $consulta = $this->db->table('para_periodos_gobierno as pg')
            ->when($filtros->codigo !== '', static fn (Builder $q): Builder => $q->where('pg.id', 'like', addcslashes($filtros->codigo, '\\%_').'%'))
            ->when($filtros->texto !== '', static fn (Builder $q): Builder => $q->whereRaw("CONCAT(pg.vigencia_inicial, ' - ', pg.vigencia_final) LIKE ?", ['%'.addcslashes($filtros->texto, '\\%_').'%']))
            ->when($filtros->estado !== '', static fn (Builder $q): Builder => $q->where('pg.estado', $filtros->estado));

        $total = (clone $consulta)->count();
        $paginas = $filtros->porPagina === 0 ? 1 : max(1, (int) ceil($total / $filtros->porPagina));
        $pagina = min($filtros->pagina, $paginas);
        if ($filtros->porPagina > 0) {
            $consulta->forPage($pagina, $filtros->porPagina);
        }

        $filas = $consulta
            ->select(['pg.id', 'pg.vigencia_inicial', 'pg.vigencia_final', 'pg.estado'])
            ->selectRaw("(SELECT COUNT(*) FROM plan_pdt p WHERE p.periodo_gobierno_id = pg.id AND p.estado = 'S') AS planes")
            ->orderByDesc('pg.vigencia_inicial')->orderByDesc('pg.id')
            ->get()->all();

        return [
            'filas' => array_map(static fn (object $fila): array => ['id' => (int) $fila->id, ...PeriodoGobierno::fromRow($fila)->toArray(), 'planes' => (int) $fila->planes], $filas),
            'total' => $total,
            'paginas' => $paginas,
            'pagina' => $pagina,
        ];
    }

    public function encontrar(int $id): ?PeriodoGobierno
    {
        $fila = $this->db->table('para_periodos_gobierno')->where('id', $id)->first();

        return $fila === null ? null : PeriodoGobierno::fromRow($fila);
    }

    /**
     * Los ids del anterior y el siguiente, activos o no; 0 si no hay.
     *
     * @return array{anterior: int, siguiente: int}
     */
    public function vecinos(int $id): array
    {
        return [
            'anterior' => (int) $this->db->table('para_periodos_gobierno')->where('id', '<', $id)->max('id'),
            'siguiente' => (int) $this->db->table('para_periodos_gobierno')->where('id', '>', $id)->min('id'),
        ];
    }

    /**
     * Los planes de desarrollo del periodo, con lo que ya se cargó en cada uno.
     *
     * @return list<array{id: int, nombre: string, estado: string, planes_indicativos: int, proyectos: int}>
     */
    public function planes(int $id): array
    {
        return array_map(
            static fn (object $fila): array => [
                'id' => (int) $fila->id,
                'nombre' => (string) $fila->nombre_pdt,
                'estado' => (string) $fila->estado,
                'planes_indicativos' => (int) $fila->planes_indicativos,
                'proyectos' => (int) $fila->proyectos,
            ],
            $this->db->table('plan_pdt as p')
                ->where('p.periodo_gobierno_id', $id)
                ->select(['p.id', 'p.nombre_pdt', 'p.estado'])
                ->selectRaw('(SELECT COUNT(*) FROM plan_indicativo_cab i WHERE i.pdt_id = p.id) AS planes_indicativos')
                ->selectRaw('(SELECT COUNT(*) FROM plan_banco_proyectos b WHERE b.pdt_id = p.id) AS proyectos')
                ->orderByDesc('p.id')
                ->get()->all(),
        );
    }

    /**
     * Por qué no se pueden cambiar los años, '' si se puede: las metas y los
     * proyectos guardan sus valores por año, y con otros años los reportes
     * dejan de encontrarlos. Cuentan también los inactivos.
     */
    public function motivoAniosFijos(int $id): string
    {
        $planes = $this->planes($id);
        $indicativos = array_sum(array_column($planes, 'planes_indicativos'));
        $proyectos = array_sum(array_column($planes, 'proyectos'));
        if ($indicativos + $proyectos === 0) {
            return '';
        }

        return "Los años no se pueden cambiar: ya hay {$indicativos} plan(es) indicativo(s) y {$proyectos} proyecto(s) programados en ellos.";
    }
}
